<?php

/**
 * ============================================================
 * StackCTL Framework - Bootstrap Initialization
 * ============================================================
 *
 * Purpose:
 *   This file initializes the application environment.
 *   It is responsible for preparing everything required
 *   before handling a request.
 *
 * Responsibilities:
 *   - Start session
 *   - Load helper functions
 *   - Load configuration files
 *   - Initialize database connection
 *   - Bind core services to the App container
 *   - Handle global security checks (CSRF)
 *   - Restore user session via "Remember Me"
 *
 * Execution Order Matters:
 *   This file must run BEFORE routing and controllers.
 *
 * ============================================================
 */

use Core\App;
use Core\Database;

/**
 * ------------------------------------------------------------
 * SESSION START
 * ------------------------------------------------------------
 * Required for:
 *   - Authentication (login state)
 *   - Flash messages
 *   - CSRF tokens
 */
session_start();


/**
 * ------------------------------------------------------------
 * LOAD HELPERS
 * ------------------------------------------------------------
 * Global helper functions and CSRF utilities
 */
require_once __DIR__ . '/../app/Helpers/functions.php';
require_once __DIR__ . '/../app/Helpers/csrf.php';


/**
 * ------------------------------------------------------------
 * LOAD CONFIGURATION
 * ------------------------------------------------------------
 * All configuration files are loaded into a single array
 * and bound to the application container.
 */
$config = [
    'app' => require __DIR__ . '/../config/app.php',
    'database' => require __DIR__ . '/../config/database.php',
    'auth' => require __DIR__ . '/../config/auth.php',
    'mail' => require __DIR__ . '/../config/mail.php',
];

App::bind('config', $config);

date_default_timezone_set(config('app.timezone'));

/**
 * ------------------------------------------------------------
 * DATABASE CONNECTION
 * ------------------------------------------------------------
 * Establish connection and bind to container
 */
$db = Database::connect($config['database']);
App::bind('db', $db);


/**
 * ------------------------------------------------------------
 * CSRF PROTECTION
 * ------------------------------------------------------------
 * Verifies POST requests contain a valid CSRF token.
 * Safe to call globally (no effect on GET requests).
 */
csrf_verify();


/**
 * ------------------------------------------------------------
 * REMEMBER ME AUTO-LOGIN
 * ------------------------------------------------------------
 * Automatically restores a user session if:
 *   - Feature is enabled
 *   - No active session exists
 *   - A valid remember_token cookie is present
 *
 * Flow:
 *   1. Read token from cookie
 *   2. Validate against database
 *   3. Check expiration
 *   4. Restore session
 *
 * Notes:
 *   - Does NOT override existing session
 *   - Invalid tokens are cleaned up automatically
 */
if (
    config('auth.remember_me') &&
    empty($_SESSION['user']) &&
    !empty($_COOKIE['remember_token'])
) {
    $stmt = $db->prepare("
        SELECT * FROM users 
        WHERE remember_token = ?
        AND remember_token_expires_at > NOW()
        LIMIT 1
    ");
    $stmt->execute([$_COOKIE['remember_token']]);

    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['first_name'] . ' ' . $user['last_name'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        // Update last login timestamp
        $stmt = $db->prepare("
            UPDATE users 
            SET last_login_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$user['id']]);
    } else {
        // Invalid token → remove cookie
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
}

/**
 * ============================================================
 * BOOTSTRAP COMPLETE
 * ============================================================
 * Application is now ready for routing and request handling.
 * ============================================================
 */