<?php

/**
 * ============================================================
 * StackCTL Framework - Front Controller
 * ============================================================
 *
 * File: /public/index.php
 *
 * Description:
 *   Single entry point for all HTTP requests.
 *
 * Responsibilities:
 *   - Load Composer autoloader
 *   - Initialize application (bootstrap)
 *   - Register routes
 *   - Dispatch request via router
 *   - Catch and handle all runtime errors
 *
 * Design Philosophy:
 *   - No business logic here
 *   - Keep flow simple and predictable
 *   - Fail gracefully with controlled output
 *
 * Error Handling:
 *   - All uncaught exceptions are captured
 *   - Local environment shows detailed debug info
 *   - Production environment shows safe error page
 *
 * ============================================================
 */

use Core\App;
use Core\Router;

try {

    /**
     * --------------------------------------------------------
     * AUTOLOADER
     * --------------------------------------------------------
     * Loads Composer dependencies and PSR-4 classes.
     */
    require_once __DIR__ . '/../vendor/autoload.php';


    /**
     * --------------------------------------------------------
     * BOOTSTRAP
     * --------------------------------------------------------
     * Initializes:
     *   - Session
     *   - Config
     *   - Database
     *   - Helpers
     *   - Global middleware (CSRF, Remember Me)
     */
    require_once __DIR__ . '/../bootstrap/init.php';


    /**
     * --------------------------------------------------------
     * ROUTER INITIALIZATION
     * --------------------------------------------------------
     * Creates router instance and loads route definitions.
     */
    $router = new Router();

    App::bind('router', $router);

    require_once __DIR__ . '/../routes/web.php';


    /**
     * --------------------------------------------------------
     * DISPATCH REQUEST
     * --------------------------------------------------------
     * Matches incoming request to a route and executes it.
     */
    $router->dispatch();

} catch (Throwable $exception) {

    /**
     * --------------------------------------------------------
     * GLOBAL ERROR HANDLER
     * --------------------------------------------------------
     * Catches all uncaught errors and exceptions.
     *
     * Behavior:
     *   - Sets HTTP status code to 500
     *   - Loads error view
     *   - Passes exception to view for debugging (local only)
     */

    http_response_code(500);

    // Make $exception available to the error view
    require __DIR__ . '/../resources/views/errors/500.php';
}