<?php

/**
 * ============================================================
 * StackCTL — CSRF Protection
 * ============================================================
 *
 * File: /app/Helpers/csrf.php
 *
 * Provides CSRF token generation, form field output,
 * and request verification.
 *
 * Loaded automatically via bootstrap/init.php.
 * csrf_verify() runs on every POST request globally.
 *
 * Usage in forms:
 *   <form method="POST" action="/save">
 *       <?= csrf_field() ?>
 *       ...
 *   </form>
 *
 * ============================================================
 */

/**
 * Generate (or retrieve) the CSRF token for the current session.
 *
 * Creates a new token if one doesn't exist. The token is stored
 * in the session and validated on every POST request.
 *
 * Usage:
 *   $token = csrf_token();
 *
 * @return string  The 64-character hex CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

/**
 * Render a hidden CSRF input field for use inside forms.
 *
 * Always include this in every POST form. The Router will
 * reject any POST request that doesn't include a valid token.
 *
 * Usage:
 *   <form method="POST" action="/save">
 *       <?= csrf_field() ?>
 *   </form>
 *
 * @return string  HTML hidden input element.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

/**
 * Verify the CSRF token on POST requests.
 *
 * Called automatically in bootstrap/init.php before routing.
 * Aborts with 419 if the token is missing or invalid.
 *
 * A 419 response means "Page Expired" — the standard response
 * for a CSRF token mismatch.
 *
 * @return void
 */
function csrf_verify(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $token   = $_POST['_csrf'] ?? '';
    $session = $_SESSION['_csrf'] ?? '';

    if (!$token || !hash_equals($session, $token)) {
        abort(419);
    }
}