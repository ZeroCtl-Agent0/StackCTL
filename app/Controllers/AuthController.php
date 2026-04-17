<?php

namespace Controllers;

use App\Support\Query;
use Services\MailService;
use Core\Validator;

class AuthController extends BaseController
{
    /**
     * ============================================================
     * AUTH CONTROLLER
     * ============================================================
     *
     * Handles all authentication-related actions:
     *  - Registration
     *  - Login / Logout
     *  - Password Reset
     *  - Email Verification (optional)
     *  - OTP / MFA (optional)
     *
     * Features are controlled via /config/auth.php
     * ============================================================
     */


    // ============================================================
    // REGISTRATION
    // ============================================================

    public function showRegister()
    {
        if (!config('auth.allow_registration')) {
            return redirect('/login');
        }

        return $this->render('auth/register', [
            'title' => 'Register'
        ]);
    }

    public function register()
    {
        if (!config('auth.allow_registration')) {
            flash('error', 'Registration is currently disabled.');
            return redirect('/login');
        }

        $validator = new Validator($_POST);

        if (!$validator->validate([
            'first_name' => 'required|string',
            'last_name'  => 'required|string',
            'email'      => 'required|email',
            'password'   => 'required|min:6|confirmed',
        ])) {
            $_SESSION['_old'] = $_POST;
            flash('errors', $validator->errors());
            return redirect('/register');
        }

        // Clean values AFTER validation
        $firstName = trim($_POST['first_name']);
        $lastName  = trim($_POST['last_name']);
        $email     = trim($_POST['email']);
        $password  = $_POST['password'];

        // Check if email already exists
        if (Query::table('users')->where('email', $email)->first()) {
            $_SESSION['_old'] = $_POST;
            flash('errors', [
                'email' => ['Email already registered.']
            ]);
            return redirect('/register');
        }

        $token = null;

        try {
            Query::begin();

            $userId = Query::table('users')->insert([
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'email'      => $email,
                'password'   => password_hash($password, PASSWORD_DEFAULT),
            ]);

            // Create the verification token inside the transaction so
            // no user can exist without one when verification is required
            if (config('auth.verify_email')) {
                $token   = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                Query::table('email_verifications')->insert([
                    'user_id'    => $userId,
                    'token'      => $token,
                    'expires_at' => $expires,
                ]);
            }

            Query::commit();

        } catch (\Throwable $e) {
            Query::rollback();
            error_log('[Register Error] ' . $e->getMessage());
            flash('error', 'Failed to create account. Please try again.');
            return redirect('/register');
        }

        // Send verification email OUTSIDE the transaction — email failure
        // should not roll back a successfully created account
        if (config('auth.verify_email')) {
            $this->sendVerificationEmail($userId, $token, $email);
            flash('success', 'Account created! Please check your email to verify your account.');
            return redirect('/login');
        }

        // Auto-login (verification not required)
        $this->loginUserById($userId);
        return redirect('/dashboard');
    }


    // ============================================================
    // LOGIN / LOGOUT
    // ============================================================

    public function showLogin()
    {
        return $this->render('auth/login', [
            'title' => 'Login'
        ]);
    }

    public function login()
    {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $_SESSION['_old'] = $_POST;
            flash('errors', [
                'email'    => ['Email is required.'],
                'password' => ['Password is required.'],
            ]);
            return redirect('/login');
        }

        $user = Query::table('users')
            ->where('email', $email)
            ->first();

        if (!$user || !password_verify($password, $user->password)) {
            $_SESSION['_old'] = $_POST;
            flash('errors', [
                'email' => ['Invalid email or password.']
            ]);
            return redirect('/login');
        }

        // Email verification gate
        if (config('auth.verify_email') && !$user->email_verified_at) {
            flash('error', 'Please verify your email before logging in.');
            return redirect('/login');
        }

        // --------------------------------------------------
        // MFA Check
        // --------------------------------------------------
        if (config('auth.mfa_enabled')) {

            $mfa = Query::table('mfa_methods')
                ->where('user_id', $user->id)
                ->where('is_enabled', '!=', 0)
                ->where('verified_at', '!=', null)
                ->first();

            if ($mfa) {

                // Check for trusted browser
                $trusted = false;

                if (!empty($_COOKIE['trusted_device'])) {
                    $hash = hash('sha256', $_COOKIE['trusted_device']);

                    $device = Query::table('trusted_browsers')
                        ->where('user_id', $user->id)
                        ->where('token_hash', $hash)
                        ->where('expires_at', '>', date('Y-m-d H:i:s'))
                        ->first();

                    if ($device) {
                        $trusted = true;
                    }
                }

                // If not trusted -> require MFA
                if (!$trusted) {

                    $code    = random_int(100000, 999999);
                    $expires = date('Y-m-d H:i:s', strtotime('+' . config('auth.mfa_expiration_minutes') . ' minutes'));

                    Query::table('mfa_challenges')->insert([
                        'user_id'    => $user->id,
                        'method_id'  => $mfa->id,
                        'code'       => $code,
                        'expires_at' => $expires,
                    ]);

                    MailService::send(
                        $user->email,
                        'Your Login Code',
                        "
                        <h2>Security Code</h2>
                        <p>Your one-time login code is:</p>
                        <h1>{$code}</h1>
                        <p>This code will expire in " . config('auth.mfa_expiration_minutes') . " minutes.</p>
                        "
                    );

                    $_SESSION['mfa_pending'] = [
                        'user_id'   => $user->id,
                        'method_id' => $mfa->id,
                    ];

                    return redirect('/otp');
                }
            }
        }

        // --------------------------------------------------
        // Normal login (no MFA or trusted device)
        // --------------------------------------------------
        $this->loginUser($user);

        // Remember Me
        if (config('auth.remember_me') && !empty($_POST['remember'])) {

            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

            Query::table('users')
                ->where('id', $user->id)
                ->update([
                    'remember_token'            => $token,
                    'remember_token_expires_at' => $expires,
                ]);

            setcookie('remember_token', $token, time() + (60 * 60 * 24 * 30), '/', '', false, true);
        }

        return redirect('/dashboard');
    }

    public function logout()
    {
        // Remove Remember Me token if enabled
        if (config('auth.remember_me') && !empty($_SESSION['user']['id'])) {

            try {
                Query::table('users')
                    ->where('id', $_SESSION['user']['id'])
                    ->update([
                        'remember_token'            => null,
                        'remember_token_expires_at' => null,
                    ]);
            } catch (\Throwable $e) {
                error_log('[Logout Error] ' . $e->getMessage());
            }

            setcookie('remember_token', '', time() - 3600, '/', '', false, true);
        }

        $_SESSION = [];
        session_destroy();

        return redirect('/');
    }


    // ============================================================
    // PASSWORD RESET
    // ============================================================

    public function showForgot()
    {
        return $this->render('auth/forgot', [
            'title' => 'Forgot Password'
        ]);
    }

    public function sendReset()
    {
        $email = trim($_POST['email'] ?? '');

        if (!$email) {
            flash('errors', ['email' => ['Email is required.']]);
            return redirect('/forgot');
        }

        $user = Query::table('users')->where('email', $email)->first();

        // Only send if user exists — but show same message either way (prevents email enumeration)
        if ($user) {
            try {
                $token   = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                Query::table('password_resets')->insert([
                    'email'      => $email,
                    'token'      => $token,
                    'expires_at' => $expires,
                ]);

                $link = rtrim(config('app.url'), '/') . '/reset?token=' . $token;

                MailService::send(
                    $email,
                    'Password Reset Request',
                    "
                    <h2>Password Reset</h2>
                    <p>Click the link below to reset your password:</p>
                    <p><a href='{$link}'>{$link}</a></p>
                    <p>This link expires in 1 hour.</p>
                    "
                );

            } catch (\Throwable $e) {
                error_log('[Password Reset Error] ' . $e->getMessage());
                flash('error', 'Unable to send reset email. Please try again.');
                return redirect('/forgot');
            }
        }

        flash('success', 'If that email is registered, you will receive a reset link shortly.');
        return redirect('/forgot');
    }

    public function showReset()
    {
        $token = $_GET['token'] ?? '';

        if (!$token) {
            flash('error', 'Invalid or missing reset token.');
            return redirect('/forgot');
        }

        try {
            $reset = Query::table('password_resets')
                ->where('token', $token)
                ->where('expires_at', '>', date('Y-m-d H:i:s'))
                ->first();

        } catch (\Throwable $e) {
            error_log('[Show Reset Error] ' . $e->getMessage());
            abort(500);
        }

        if (!$reset) {
            flash('error', 'This reset link has expired or is invalid. Please request a new one.');
            return redirect('/forgot');
        }

        return $this->render('auth/reset', [
            'title' => 'Reset Password',
            'token' => $token,
        ]);
    }

    public function resetPassword()
    {
        $token    = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!$token || !$password) {
            flash('error', 'Invalid request.');
            return redirect('/forgot');
        }

        try {
            $reset = Query::table('password_resets')
                ->where('token', $token)
                ->where('expires_at', '>', date('Y-m-d H:i:s'))
                ->first();

            if (!$reset) {
                flash('error', 'This reset link has expired or is invalid. Please request a new one.');
                return redirect('/forgot');
            }

            Query::begin();

            Query::table('users')
                ->where('email', $reset->email)
                ->update([
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                ]);

            Query::table('password_resets')
                ->where('token', $token)
                ->delete();

            Query::commit();

        } catch (\Throwable $e) {
            Query::rollback();
            error_log('[Reset Password Error] ' . $e->getMessage());
            abort(500);
        }

        flash('success', 'Password reset successfully. You can now log in.');
        return redirect('/login');
    }


    // ============================================================
    // EMAIL VERIFICATION
    // ============================================================

    public function verifyEmail()
    {
        $token = $_GET['token'] ?? '';

        if (!$token) {
            flash('error', 'Invalid or missing verification token.');
            return redirect('/login');
        }

        try {
            $record = Query::table('email_verifications')
                ->where('token', $token)
                ->where('expires_at', '>', date('Y-m-d H:i:s'))
                ->first();

            if (!$record) {
                flash('error', 'This verification link has expired or is invalid.');
                return redirect('/login');
            }

            Query::begin();

            Query::table('users')
                ->where('id', $record->user_id)
                ->update([
                    'email_verified_at' => date('Y-m-d H:i:s'),
                ]);

            Query::table('email_verifications')
                ->where('token', $token)
                ->delete();

            Query::commit();

        } catch (\Throwable $e) {
            Query::rollback();
            error_log('[Verify Email Error] ' . $e->getMessage());
            abort(500);
        }

        flash('success', 'Email verified! You can now log in.');
        return redirect('/login');
    }


    // ============================================================
    // OTP (MFA)
    // ============================================================

    public function showOtp()
    {
        $pending = $_SESSION['mfa_pending'] ?? null;

        if (!$pending) {
            return redirect('/login');
        }

        $method = Query::table('mfa_methods')
            ->where('id', $pending['method_id'])
            ->first();

        return $this->render('auth/otp', [
            'method' => $method?->type ?? 'email',
        ]);
    }

    public function verifyOtp()
    {
        $code    = $_POST['code'] ?? '';
        $pending = $_SESSION['mfa_pending'] ?? null;

        if (!$pending) {
            flash('error', 'Session expired. Please log in again.');
            return redirect('/login');
        }

        if (!$code) {
            flash('errors', ['code' => ['Verification code is required.']]);
            return redirect('/otp');
        }

        try {
            $challenge = Query::table('mfa_challenges')
                ->where('user_id', $pending['user_id'])
                ->where('method_id', $pending['method_id'])
                ->where('code', $code)
                ->where('used_at', '=', null)
                ->where('expires_at', '>', date('Y-m-d H:i:s'))
                ->orderBy('id', 'desc')
                ->first();

            if (!$challenge) {
                flash('errors', ['code' => ['Invalid or expired code. Please try again.']]);
                return redirect('/otp');
            }

            Query::begin();

            // Mark challenge as used
            Query::table('mfa_challenges')
                ->where('id', $challenge->id)
                ->update(['used_at' => date('Y-m-d H:i:s')]);

            // Trusted device (optional)
            if (!empty($_POST['trust_device'])) {

                $token     = bin2hex(random_bytes(32));
                $hash      = hash('sha256', $token);
                $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));

                Query::table('trusted_browsers')->insert([
                    'user_id'    => $pending['user_id'],
                    'token_hash' => $hash,
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                    'expires_at' => $expiresAt,
                ]);
            }

            Query::commit();

            // Set cookie outside transaction — not a DB operation
            if (!empty($_POST['trust_device']) && isset($token)) {
                setcookie('trusted_device', $token, time() + (60 * 60 * 24 * 30), '/', '', false, true);
            }

            $this->loginUserById($pending['user_id']);

            unset($_SESSION['mfa_pending']);

            return redirect('/dashboard');

        } catch (\Throwable $e) {
            Query::rollback();
            error_log('[Verify MFA OTP] ' . $e->getMessage());
            abort(500);
        }
    }


    // ============================================================
    // INTERNAL HELPERS
    // ============================================================

    /**
     * Set the user session and update last_login timestamp.
     */
    private function loginUser(object $user): void
    {
        $now = date('Y-m-d H:i:s');

        $_SESSION['user'] = [
            'id'         => $user->id,
            'name'       => $user->first_name . ' ' . $user->last_name,
            'email'      => $user->email,
            'role'       => $user->role,
            'last_login' => $now,
        ];

        Query::table('users')
            ->where('id', $user->id)
            ->update(['last_login' => $now]);
    }

    /**
     * Load a user by ID and call loginUser().
     * Used after registration and MFA verification.
     */
    private function loginUserById(int $userId): void
    {
        $user = Query::table('users')->where('id', $userId)->first();

        if (!$user) {
            error_log("[LoginUserById] User not found: {$userId}");
            abort(500);
        }

        $this->loginUser($user);
    }

    /**
     * Send the verification email for a newly created account.
     * Called after the transaction commits — email failure should
     * not roll back a successfully created account.
     */
    private function sendVerificationEmail(int $userId, string $token, string $email): void
    {
        try {
            $link = rtrim(config('app.url'), '/') . '/verify?token=' . $token;

            MailService::send(
                $email,
                'Verify Your Email',
                "
                <h2>Verify Your Email</h2>
                <p>Please click the link below to verify your account:</p>
                <p><a href='{$link}'>{$link}</a></p>
                <p>This link expires in 1 hour.</p>
                "
            );

        } catch (\Throwable $e) {
            error_log('[Email Verification Error] ' . $e->getMessage());
            // Silent fail — the token is already in the DB, user can request a resend
        }
    }
}