<?php

namespace Controllers;

use Core\App;
use Services\MailService;
use Core\Validator;
class AuthController extends BaseController
{
    /**
     * ============================================================
     * AUTH CONTROLLER
     * ============================================================
     *
     *
     * Handles all authentication-related actions:
     *  - Registration
     *  - Login / Logout
     *  - Password Reset
     *  - Email Verification (optional)
     *  - OTP / 2FA (optional)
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
            header('Location: /login');
            exit;
        }
        return $this->view('auth/register', [
            'title' => 'Register'
        ]);
    }

    public function register()
    {
        //Allow Registration:
        if (!config('auth.allow_registration')) {
            flash('error', 'Registration is currently disabled.');
            header('Location: /login');
            exit;
        }

        $validator = new Validator($_POST);

        if (!$validator->validate([
            'first_name' => 'required|string',
            'last_name'  => 'required|string',
            'email'      => 'required|email',
            'password' => 'required|min:6|confirmed'
        ])) {
            $_SESSION['_old'] = $_POST;
            flash('errors', $validator->errors());

            header('Location: /register');
            exit;
        }

// Clean values AFTER validation
        $firstName = trim($_POST['first_name']);
        $lastName  = trim($_POST['last_name']);
        $email     = trim($_POST['email']);
        $password  = $_POST['password'];

        $db = App::get('db');

        // Check if email exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $_SESSION['_old'] = $_POST;

            flash('errors', [
                'email' => ['Email already registered.']
            ]);

            header('Location: /register');
            exit;
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert user
        $stmt = $db->prepare("
            INSERT INTO users (first_name, last_name, email, password)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$firstName, $lastName, $email, $hashedPassword]);

        $userId = $db->lastInsertId();

        // Optional: Email Verification
        if (config('auth.verify_email')) {
            $this->createEmailVerification($userId);

            // Stop login + redirect
            echo "Please check your email to verify your account.";
            exit;
        }

        // Auto login (if verification not required)
        $this->loginUserById($userId);

        header('Location: /');
        exit;
    }


    // ============================================================
    // LOGIN / LOGOUT
    // ============================================================

    public function showLogin()
    {
        return $this->view('auth/login', [
            'title' => 'Login'
        ]);
    }

    public function login()
    {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Basic validation
        if (!$email || !$password) {
            $_SESSION['_old'] = $_POST;

            flash('errors', [
                'email' => ['Email is required.'],
                'password' => ['Password is required.']
            ]);

            header('Location: /login');
            exit;
        }

        $db = App::get('db');

        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);

        $user = $stmt->fetch();

        // Invalid credentials
        if (!$user || !password_verify($password, $user['password'])) {
            $_SESSION['_old'] = $_POST;

            flash('errors', [
                'email' => ['Invalid email or password.']
            ]);

            header('Location: /login');
            exit;
        }

        // Email verification check
        if (config('auth.verify_email') && !$user['email_verified_at']) {
            flash('error', 'Please verify your email before logging in.');
            header('Location: /login');
            exit;
        }

        // OTP check
        if (config('auth.otp_enabled') && $user['otp_enabled']) {

            $code = $this->createOtpSession($user['id']);

            MailService::send(
                $user['email'],
                'Your Login Code',
                "
            <h2>Security Code</h2>
            <p>Your one-time login code is:</p>
            <h1>{$code}</h1>
            <p>This code will expire in " . config('auth.otp_expiration_minutes') . " minutes.</p>
            "
            );

            header('Location: /otp');
            exit;
        }

        // Login user (session)
        $this->loginUser($user);


        // --------------------------------------------------
        // Remember Me
        // --------------------------------------------------
        if (config('auth.remember_me') && !empty($_POST['remember'])) {

            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

            $stmt = $db->prepare("
            UPDATE users 
            SET remember_token = ?, remember_token_expires_at = ?
            WHERE id = ?
        ");
            $stmt->execute([$token, $expires, $user['id']]);

            setcookie(
                'remember_token',
                $token,
                time() + (60 * 60 * 24 * 30),
                '/',
                '',
                false, // set true if HTTPS
                true   // HTTP only
            );
        }

        // Success
        header('Location: /');
        exit;
    }

    public function logout()
    {
        $db = \Core\App::get('db');

        // --------------------------------------------------
        // Remove Remember Me token (if enabled)
        // --------------------------------------------------
        if (config('auth.remember_me') && !empty($_SESSION['user']['id'])) {

            $stmt = $db->prepare("
            UPDATE users 
            SET remember_token = NULL, remember_token_expires_at = NULL
            WHERE id = ?
        ");
            $stmt->execute([$_SESSION['user']['id']]);

            // Remove cookie
            setcookie(
                'remember_token',
                '',
                time() - 3600,
                '/',
                '',
                false,
                true
            );
        }

        // --------------------------------------------------
        // Destroy session
        // --------------------------------------------------
        $_SESSION = [];
        session_destroy();

        // --------------------------------------------------
        // Redirect
        // --------------------------------------------------
        header('Location: /');
        exit;
    }


    // ============================================================
    // PASSWORD RESET
    // ============================================================

    public function showForgot()
    {
        return $this->view('auth/forgot', [
            'title' => 'Forgot Password'
        ]);
    }

    public function sendReset()
    {
        $email = trim($_POST['email'] ?? '');

        if (!$email) {
            die('Email is required.');
        }

        $db = App::get('db');

        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if (!$stmt->fetch()) {
            header('Location: /forgot');
            exit;
        }

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $db->prepare("
            INSERT INTO password_resets (email, token, expires_at)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$email, $token, $expires]);

        $link = rtrim(config('app.url'), '/') . "/reset?token=" . $token;

        MailService::send(
            $email,
            'Password Reset Request',
            "
                    <h2>Password Reset</h2>
                    <p>Click the link below to reset your password:</p>
                    <p><a href='{$link}'>{$link}</a></p>
                   "
        );
        exit;
    }

    public function showReset()
    {
        $token = $_GET['token'] ?? '';

        if (!$token) {
            die('Invalid token.');
        }

        $db = App::get('db');

        $stmt = $db->prepare("
            SELECT * FROM password_resets 
            WHERE token = ? AND expires_at > NOW()
        ");
        $stmt->execute([$token]);

        if (!$stmt->fetch()) {
            die('Token expired or invalid.');
        }

        return $this->view('auth/reset', [
            'title' => 'Reset Password',
            'token' => $token
        ]);
    }

    public function resetPassword()
    {
        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!$token || !$password) {
            die('Invalid request.');
        }

        $db = App::get('db');

        $stmt = $db->prepare("
            SELECT * FROM password_resets 
            WHERE token = ? AND expires_at > NOW()
        ");
        $stmt->execute([$token]);

        $reset = $stmt->fetch();

        if (!$reset) {
            die('Token expired or invalid.');
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $db->prepare("
            UPDATE users SET password = ? WHERE email = ?
        ");
        $stmt->execute([$hashed, $reset['email']]);

        $stmt = $db->prepare("DELETE FROM password_resets WHERE token = ?");
        $stmt->execute([$token]);

        header('Location: /login');
        exit;
    }


    // ============================================================
    // EMAIL VERIFICATION
    // ============================================================

    public function verifyEmail()
    {
        $token = $_GET['token'] ?? '';

        if (!$token) {
            die('Invalid token.');
        }

        $db = App::get('db');

        $stmt = $db->prepare("
            SELECT * FROM email_verifications
            WHERE token = ? AND expires_at > NOW()
        ");
        $stmt->execute([$token]);

        $record = $stmt->fetch();

        if (!$record) {
            die('Token expired or invalid.');
        }

        $stmt = $db->prepare("
            UPDATE users SET email_verified_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$record['user_id']]);

        $stmt = $db->prepare("DELETE FROM email_verifications WHERE token = ?");
        $stmt->execute([$token]);

        header('Location: /login');
        exit;
    }


    // ============================================================
    // OTP (2FA)
    // ============================================================

    public function showOtp()
    {
        return $this->view('auth/otp', [
            'title' => 'OTP Verification'
        ]);
    }

    public function verifyOtp()
    {
        $input = $_POST['code'] ?? '';
        $otp = $_SESSION['otp'] ?? null;

        if (!$otp || $otp['expires'] < time()) {
            unset($_SESSION['otp']);
            die('Code expired.');
        }

        if ($input != $otp['code']) {
            die('Invalid code.');
        }

        $this->loginUserById($otp['user_id']);

        unset($_SESSION['otp']);

        header('Location: /');
        exit;
    }


    // ============================================================
    // INTERNAL HELPERS (keeps main methods clean)
    // ============================================================

    private function loginUser($user)
    {
        $now = date('Y-m-d H:i:s');

        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['first_name'] . ' ' . $user['last_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'last_login' => $now
        ];
        //Update last login.
        App::get('db')->prepare("
        UPDATE users SET last_login = NOW() WHERE id = ?
    ")->execute([$user['id']]);
    }

    private function loginUserById($userId)
    {
        $db = App::get('db');

        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);

        $this->loginUser($stmt->fetch());
    }

    private function createEmailVerification($userId)
    {
        $db = App::get('db');

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $db->prepare("
        INSERT INTO email_verifications (user_id, token, expires_at)
        VALUES (?, ?, ?)
    ");
        $stmt->execute([$userId, $token, $expires]);

        $link = rtrim(config('app.url'), '/') . "/verify?token=" . $token;

        $email = $this->getUserEmail($userId);

        MailService::send(
            $email,
            'Verify Your Email',
            "
        <h2>Verify Your Email</h2>
        <p>Please click the link below to verify your account:</p>
        <p><a href='{$link}'>{$link}</a></p>
        "
        );
    }

    private function createOtpSession($userId)
    {
        $code = random_int(100000, 999999);

        $_SESSION['otp'] = [
            'user_id' => $userId,
            'code' => $code,
            'expires' => time() + (config('auth.otp_expiration_minutes') * 60)
        ];

        return $code;
    }


    private function getUserEmail($userId)
    {
        $db = App::get('db');

        $stmt = $db->prepare("SELECT email FROM users WHERE id = ?");
        $stmt->execute([$userId]);

        return $stmt->fetchColumn();
    }
}