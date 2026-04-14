<?php

/**
 * ------------------------------------------------------------
 * File: Router.php
 * ------------------------------------------------------------
 * Description:
 *   Handles HTTP route registration, middleware execution,
 *   grouping, and request dispatching.
 *
 * Purpose:
 *   Maps incoming HTTP requests to controller actions
 *   with optional middleware protection.
 *
 * Usage:
 *
 *   // Basic route
 *   $router->get('/dashboard', 'DashboardController@index');
 *
 *   // Route-level middleware
 *   $router->get('/dashboard', 'DashboardController@index')
 *          ->middleware('auth');
 *
 *   // Register middleware
 *   $router->middleware('auth', function () {
 *       if (!auth()) {
 *           header('Location: /login');
 *           exit;
 *       }
 *   });
 *
 *   // Grouped middleware
 *   $router->group('auth', function ($router) {
 *       $router->get('/dashboard', 'DashboardController@index');
 *       $router->get('/profile', 'ProfileController@index');
 *   });
 *
 *   // Nested middleware groups
 *   $router->group('auth', function ($router) {
 *       $router->group('admin', function ($router) {
 *           $router->get('/admin', 'AdminController@index');
 *       });
 *   });
 *
 * Notes:
 *   - Middleware is intentionally simple (no pipelines or classes).
 *   - Middleware can be applied per-route or via grouping.
 *   - Middleware execution order follows stacking (outer → inner).
 *   - Designed for clarity, minimalism, and predictable flow.
 *   - Avoid over-engineering — keep logic easy to trace.
 * ------------------------------------------------------------
 */

namespace Core;

class Router
{
    /**
     * Registered routes
     * Format:
     * [
     *   'GET' => [
     *      '/uri' => [
     *          'action' => 'Controller@method',
     *          'middleware' => []
     *      ]
     *   ]
     * ]
     */
    protected array $routes = [];

    /**
     * Registered middleware callbacks
     * Format:
     * [
     *   'auth' => callable
     * ]
     */
    protected array $middlewares = [];
    protected array $middlewareStack = [];

    /**
     * Register a GET route
     */
    public function get($uri, $action)
    {
        return $this->addRoute('GET', $uri, $action);
    }

    /**
     * Register a POST route
     */
    public function post($uri, $action)
    {
        return $this->addRoute('POST', $uri, $action);
    }

    /**
     * Core route registration
     */
    protected function addRoute($method, $uri, $action)
    {
        $this->routes[$method][$uri] = [
            'action' => $action,
            'middleware' => $this->middlewareStack
        ];

        // Return a chainable object for middleware assignment
        return new class($this->routes[$method][$uri]) {

            protected $route;

            public function __construct(&$route)
            {
                $this->route = &$route;
            }

            /**
             * Attach middleware to route
             */
            public function middleware($names)
            {
                $names = (array) $names;

                foreach ($names as $name) {
                    $this->route['middleware'][] = $name;
                }

                return $this;
            }

        };
    }
    public function group($middleware, $callback)
    {
        $this->middlewareStack[] = $middleware;

        $callback($this);

        array_pop($this->middlewareStack);
    }

    /**
     * Register a middleware
     */
    public function middleware(string $name, callable $callback)
    {
        $this->middlewares[$name] = $callback;
    }

    /**
     * Dispatch incoming request
     */
    public function dispatch()
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);


        $route = $this->routes[$method][$uri] ?? null;

        if (!$route) {
            http_response_code(404);
            echo "404 Not Found";
            return;
        }

        // 🔐 Run middleware
        foreach ($route['middleware'] as $mw) {

            if (isset($this->middlewares[$mw])) {
                $response = call_user_func($this->middlewares[$mw]);

                // Allow middleware to stop execution
                if ($response === false) {
                    return;
                }
            }
        }

        return $this->runAction($route['action']);
    }

    /**
     * Execute controller action
     */
    protected function runAction($action)
    {
        [$controller, $method] = explode('@', $action);

        $controller = "Controllers\\$controller";

        if (!class_exists($controller)) {
            throw new \Exception("Controller {$controller} not found");
        }

        $instance = new $controller;

        if (!method_exists($instance, $method)) {
            throw new \Exception("Method {$method} not found in {$controller}");
        }

        return $instance->$method();
    }
}