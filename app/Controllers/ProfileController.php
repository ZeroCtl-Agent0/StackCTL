<?php

namespace Controllers;

use Core\App;

class ProfileController extends BaseController
{
    public function index()
    {
        return $this->view('app.profile', [
            'title' => 'My Profile',
            'user'  => auth()
        ], 'layouts.app');
    }

    public function update()
    {
        $db = App::get('db');

        $id = auth('id');

        $first = trim($_POST['first_name'] ?? '');
        $last  = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (!$first || !$last || !$email) {
            flash('error', 'All fields are required.');
            header('Location: /profile');
            exit;
        }

        $stmt = $db->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, email = ?
            WHERE id = ?
        ");

        $stmt->execute([$first, $last, $email, $id]);

        // Update session
        $_SESSION['user']['name'] = $first . ' ' . $last;
        $_SESSION['user']['email'] = $email;

        flash('success', 'Profile updated successfully.');

        header('Location: /profile');
        exit;
    }

    public function updatePassword()
    {
        $db = \Core\App::get('db');
        $id = auth('id');

        $data = $_POST;

        $rules = [
            'current_password' => 'required',
            'password' => 'required|min:6|confirmed',
            'password_confirmation' => 'required'
        ];

        $validator = new \Core\Validator($data, $rules);

        if (!$validator->passes()) {
            flash('errors', $validator->errors());
            $_SESSION['_old'] = $data;
            header('Location: /profile');
            exit;
        }


        // Verify current password
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$id]);

        $user = $stmt->fetch();

        if (!$user || !password_verify($data['current_password'], $user['password'])) {
            flash('error', 'Current password is incorrect.');
            header('Location: /profile');
            exit;
        }

        // Update password
        $hashed = password_hash($data['password'], PASSWORD_DEFAULT);

        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed, $id]);

        flash('success', 'Password updated successfully.');

        header('Location: /profile');
        exit;
    }
}