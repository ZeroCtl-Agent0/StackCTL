<?php

/**
 * ------------------------------------------------------------
 * File: functions.php
 * Description:
 *   Global helper functions used throughout StackCTL.
 *
 * Purpose:
 *   Provide simple, predictable helpers for:
 *     - Config access
 *     - Output escaping
 *     - Flash messaging (global + form errors)
 *     - Form handling (errors, old input)
 *
 * Guidelines:
 *   - Keep helpers small and focused
 *   - Avoid duplication
 *   - No business logic here
 * ------------------------------------------------------------
 */

use Core\App;

/**
 * ------------------------------------------------------------
 * CONFIG ACCESS
 * ------------------------------------------------------------
 * Retrieve config values using dot notation.
 *
 * Example:
 *   config('app.name')
 */
function config($key)
{
    $config = App::get('config');

    foreach (explode('.', $key) as $segment) {
        if (!is_array($config) || !array_key_exists($segment, $config)) {
            return null;
        }
        $config = $config[$segment];
    }

    return $config;
}

/**
 * ------------------------------------------------------------
 * ESCAPE OUTPUT
 * ------------------------------------------------------------
 * Prevent XSS when rendering user input.
 */
function e($string)
{
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

/**
 * ------------------------------------------------------------
 * FLASH MESSAGING SYSTEM
 * ------------------------------------------------------------
 * Used for global notifications AND form errors.
 *
 * Usage:
 *   flash('success', 'Saved!');
 *   flash('error', 'Something failed');
 *   flash('errors', ['email' => ['Invalid email']]);
 *
 * Lifecycle:
 *   flash() → stored in session
 *   get_flash() / get_flash_all() → retrieved + cleared
 */

/**
 * Store flash message
 */
function flash($type, $message)
{
    $_SESSION['_flash'][$type] = $message;
}

/**
 * Get one flash value (used for errors)
 */
function get_flash($key)
{
    if (!isset($_SESSION['_flash'][$key])) {
        return null;
    }

    $value = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);

    return $value;
}

/**
 * Get all flash messages (used for global notifications)
 */
function get_flash_all(): array
{
    if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
        return [];
    }

    $messages = [];

    foreach ($_SESSION['_flash'] as $type => $message) {
        // Skip form errors (handled separately)
        if ($type === 'errors') {
            continue;
        }

        $messages[] = [
            'type' => $type,
            'message' => $message
        ];
    }

    unset($_SESSION['_flash']);

    return $messages;
}

/**
 * ------------------------------------------------------------
 * FORM ERROR HANDLING
 * ------------------------------------------------------------
 * Access validation errors stored in flash.
 *
 * Usage:
 *   <?= error(errors(), 'email') ?>
 */

/**
 * Retrieve errors once per request
 */
function errors()
{
    static $errors = null;

    if ($errors === null) {
        $errors = get_flash('errors') ?? [];
    }

    return $errors;
}

/**
 * Render a field error message
 */
function error($errors, $field)
{
    if (!empty($errors[$field])) {
        return '<div class="text-red-500 text-sm">' . e($errors[$field][0]) . '</div>';
    }

    return '';
}

/**
 * ------------------------------------------------------------
 * OLD INPUT HANDLING
 * ------------------------------------------------------------
 * Keeps previous form input after validation failure.
 *
 * Usage:
 *   value="<?= e(old('email')) ?>"
 */

/**
 * Get old input value safely
 */
function old($key)
{
    if (!isset($_SESSION['_old']) || !is_array($_SESSION['_old'])) {
        return '';
    }

    return $_SESSION['_old'][$key] ?? '';
}

/**
 * ------------------------------------------------------------
 * INITIALS AVATAR HELPER
 * ------------------------------------------------------------
 * Generates user initials from a full name.
 *
 * Purpose:
 *   Provides a fallback "avatar" when no profile image exists.
 *
 * Behavior:
 *   - Splits name by spaces
 *   - Takes first letter of each part
 *   - Returns up to 2 uppercase characters
 *
 * Examples:
 *   "John Doe"        → "JD"
 *   "Chris"           → "C"
 *   "Mary Ann Smith"  → "MA"
 *
 * Usage:
 *   <?= initials($_SESSION['user']['name']) ?>
 *
 * Notes:
 *   - Used for UI display only (no persistence)
 *   - Can be replaced later with real avatar images
 * ------------------------------------------------------------
 */
function initials($name)
{
    $parts = explode(' ', trim($name));
    $letters = '';

    foreach ($parts as $part) {
        if (!empty($part)) {
            $letters .= strtoupper($part[0]);
        }
    }

    return substr($letters, 0, 2);
}


/**
 * ------------------------------------------------------------
 * Helper: auth()
 * ------------------------------------------------------------
 * Description:
 *   Provides access to the authenticated user session.
 *
 * Usage:
 *   auth()               → returns full user array or null
 *   auth('first_name')  → returns specific field or null
 *
 * Notes:
 *   - Keeps session access centralized
 *   - Prevents direct $_SESSION usage in views
 *   - Safe fallback if user is not logged in
 * ------------------------------------------------------------
 */
function auth($key = null)
{
    $user = $_SESSION['user'] ?? null;

    if (!$user) {
        return null;
    }

    return $key ? ($user[$key] ?? null) : $user;
}

function is_auth()
{
    return isset($_SESSION['user']);
}

/**
 * ------------------------------------------------------------
 * USER HELPER
 * ------------------------------------------------------------
 * Description:
 *   Retrieves the currently authenticated user's full database record.
 *
 * Purpose:
 *   Provides access to the most up-to-date user data directly
 *   from the database, avoiding stale session data.
 *
 * Usage:
 *   user()              → returns full user array
 *   user('email')       → returns specific field
 *
 * Examples:
 *   <?= e(user('email')) ?>
 *   <?= e(user('first_name')) ?>
 *
 * Behavior:
 *   - Uses the authenticated user's ID from session
 *   - Fetches user from database on first call
 *   - Caches result for the remainder of the request
 *
 * Performance:
 *   - Only ONE database query per request (cached via static variable)
 *
 * Returns:
 *   array|null
 *   - Full user record if authenticated
 *   - null if no user is logged in
 *
 * Notes:
 *   - Prefer auth() for quick UI access (name, email, etc.)
 *   - Use user() when you need accurate or additional fields
 *   - Do NOT use inside loops unnecessarily (even though cached)
 * ------------------------------------------------------------
 */
function user($key = null)
{
    // Not logged in
    if (empty($_SESSION['user']['id'])) {
        return null;
    }

    static $cachedUser = null;

    // Fetch once per request
    if (!$cachedUser) {
        $db = \Core\App::get('db');

        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user']['id']]);

        $cachedUser = $stmt->fetch();
    }

    // Return specific key or full user
    return $key ? ($cachedUser[$key] ?? null) : $cachedUser;
}