<?php

namespace Controllers;

use App\Support\Query;
use Core\Validator;
use Services\MailService;

class ProfileController extends BaseController
{
    public function index()
    {
        return $this->render('app.profile', [
            'title' => 'My Profile',
            'user'  => auth()
        ], 'layouts.app');
    }

    public function update()
    {
        $id = auth('id');

        $validator = new Validator($_POST);

        if (!$validator->validate([
            'first_name'   => 'required|string',
            'last_name'    => 'required|string',
            'email'        => 'required|email',
            'display_name' => 'required',
        ])) {
            $_SESSION['_old'] = $_POST;
            flash('errors', $validator->errors());
            return redirect('/profile');
        }

        $first   = trim($_POST['first_name']);
        $last    = trim($_POST['last_name']);
        $display = trim($_POST['display_name']);
        $email   = trim($_POST['email']);

        try {
            Query::table('users')
                ->where('id', $id)
                ->update([
                    'first_name'   => $first,
                    'last_name'    => $last,
                    'email'        => $email,
                    'display_name' => $display,
                ]);

        } catch (\Throwable $e) {
            error_log("[Profile Update Error] " . $e->getMessage());
            flash('error', 'Something went wrong while updating.');
            return redirect('/profile');
        }

        // Update session
        $_SESSION['user']['name']  = $first . ' ' . $last;
        $_SESSION['user']['email'] = $email;

        flash('success', 'Profile updated successfully.');

        return redirect('/profile');
    }

    public function updatePassword()
    {
        $id = auth('id');
        $data = $_POST;

        $validator = new Validator($_POST);

        if (!$validator->validate([
            'current_password'      => 'required',
            'password'              => 'required|min:6|confirmed',
            'password_confirmation'=> 'required'
        ])) {
            $_SESSION['_old'] = $_POST;
            flash('errors', $validator->errors());
            return redirect('/profile');
        }

        try {
            // Get current user
            $user = Query::table('users')
                ->where('id', $id)
                ->first();

            if (!$user || !password_verify($data['current_password'], $user->password)) {
                flash('error', 'Current password is incorrect.');
                return redirect('/profile');
            }

            // Update password
            Query::table('users')
                ->where('id', $id)
                ->update([
                    'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                ]);

        } catch (\Throwable $e) {
            error_log("[Password Update Error] " . $e->getMessage());
            flash('error', 'Failed to update password.');
            return redirect('/profile');
        }

        flash('success', 'Password updated successfully.');

        return redirect('/profile');
    }

    //MFA USER CONFIG
    public function enableMfa()
    {
        $userId = auth('id');

        try {
            $existing = Query::table('mfa_methods')
                ->where('user_id', $userId)
                ->first();

            // If already verified → block
            if ($existing && $existing->verified_at) {
                flash('error', 'MFA is already enabled.');
                return redirect('/profile');
            }

            // If no record → create it
            if (!$existing) {
                $methodId = Query::table('mfa_methods')->insert([
                    'user_id'    => $userId,
                    'type'       => 'email',
                    'identifier' => auth('email'),
                    'is_primary' => 1,
                    'is_enabled' => 1,
                    'verified_at'=> null, // ← key
                ]);
            } else {
                // reuse existing unverified method
                $methodId = $existing->id;
            }

            // Generate code
            $code = random_int(100000, 999999);
            $expires = date('Y-m-d H:i:s', strtotime('+' . config('auth.mfa_expiration_minutes') . ' minutes'));

            Query::table('mfa_challenges')->insert([
                'user_id'    => $userId,
                'method_id'  => $methodId,
                'code'       => $code,
                'expires_at' => $expires,
            ]);

            MailService::send(
                auth('email'),
                'Verify MFA Setup',
                "<h2>Your verification code</h2><h1>{$code}</h1>"
            );

            flash('success', 'Verification code sent.');

        } catch (\Throwable $e) {
            error_log("[Enable MFA] " . $e->getMessage());
            flash('error', 'Failed to start MFA setup.');
        }

        return redirect('/profile');
    }
    public function verifyMfa()
    {
        $userId = auth('id');
        $code = $_POST['code'] ?? '';

        if (!$code) {
            flash('error', 'Code is required.');
            return redirect('/profile');
        }

        try {
            $method = Query::table('mfa_methods')
                ->where('user_id', $userId)
                ->where('is_enabled', 1)
                ->first();

            if (!$method) {
                flash('error', 'MFA method not found.');
                return redirect('/profile');
            }

            $challenge = Query::table('mfa_challenges')
                ->where('user_id', $userId)
                ->where('method_id', $method->id)
                ->where('code', $code)
                ->where('expires_at', '>', date('Y-m-d H:i:s'))
                ->orderBy('id', 'desc')
                ->first();

            if (!$challenge || $challenge->used_at) {
                flash('error', 'Invalid or expired code.');
                return redirect('/profile');
            }

            Query::table('mfa_methods')
                ->where('id', $method->id)
                ->update([
                    'verified_at' => date('Y-m-d H:i:s')
                ]);

            Query::table('mfa_challenges')
                ->where('id', $challenge->id)
                ->update([
                    'used_at' => date('Y-m-d H:i:s')
                ]);

            flash('success', 'MFA enabled successfully.');

        } catch (\Throwable $e) {
            error_log("[Verify MFA] " . $e->getMessage());
            flash('error', 'Verification failed.');
        }

        return redirect('/profile');
    }
    public function disableMfa()
    {
        $userId = auth('id');

        try {
            Query::table('mfa_methods')
                ->where('user_id', $userId)
                ->delete();

            // Optional cleanup
            Query::table('mfa_challenges')
                ->where('user_id', $userId)
                ->delete();

            flash('success', 'MFA disabled.');

        } catch (\Throwable $e) {
            error_log("[Disable MFA] " . $e->getMessage());
            flash('error', 'Failed to disable MFA.');
        }

        return redirect('/profile');
    }
}