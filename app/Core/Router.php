<?php

namespace Core;

/**
 * ============================================================
 * StackCTL — Router
 * ============================================================
 *
 * File: /app/Core/Router.php
 *
 * Handles route registration, middleware, grouping,
 * prefixing, named routes, and request dispatching.
 *
 * ── QUICK REFERENCE ─────────────────────────────────────────
 *
 * Basic routes:
 *   $router->get('/dashboard', 'DashboardController@index');
 *   $router->post('/save', 'ArticlesController@save');
 *
 * Middleware on a single route:
 *   $router->get('/dashboard', 'DashboardController@index')
 *          ->middleware('auth');
 *
 * Multiple middleware:
 *   $router->get('/admin', 'AdminController@index')
 *          ->middleware(['auth', 'role:admin']);
 *
 * Named route:
 *   $router->get('/dashboard', 'DashboardController@index')
 *          ->name('dashboard');
 *
 *   // In views or controllers:
 *   route('dashboard') // → '/dashboard'
 *
 * Groups (shared middleware + optional prefix):
 *   $router->group(['middleware' => 'auth'], function($router) {
 *       $router->get('/dashboard', 'DashboardController@index');
 *       $router->get('/profile',   'ProfileController@index');
 *   });
 *
 *   $router->group(['prefix' => '/admin', 'middleware' => 'role:admin'], function($router) {
 *       $router->get('/users',    'AdminController@users');
 *       $router->get('/settings', 'AdminController@settings');
 *       // resolves to /admin/users, /admin/settings
 *   });
 *
 * Nested groups:
 *   $router->group(['middleware' => 'auth'], function($router) {
 *       $router->group(['middleware' => 'role:admin'], function($router) {
 *           $router->get('/admin', 'AdminController@index');
 *       });
 *   });
 *
 * Custom middleware (project-specific):
 *   $router->define('subscribed', function() {
 *       if (!user('is_subscribed')) {
 *           redirect('/upgrade');
 *       }
 *   });
 *
 * ── BUILT-IN MIDDLEWARE ──────────────────────────────────────
 *
 *   auth              Must be logged in → redirects to /login
 *   guest             Must NOT be logged in → redirects to /dashboard
 *   role:admin        Must have role 'admin'
 *   role:admin,editor Must have ANY of the listed roles
 *   can:edit,post     Must pass can('edit', 'post') check
 *
 * ── NOTES ───────────────────────────────────────────────────
 *
 *   - Middleware runs in order: group (outer→inner), then route-level
 *   - role: and can: failures abort with 403
 *   - All built-in middleware is registered automatically
 *   - Use define() to add custom project middleware
 *
 * ============================================================
 */
class Router
{
    // ─────────────────────────────────────────────────────────
    // Internal State
    // ─────────────────────────────────────────────────────────

    /**
     * All registered routes.
     *
     * Structure:
     * [
     *   'GET' => [
     *     '/uri' => [
     *       'action'     => 'Controller@method',
     *       'middleware' => ['auth', 'role:admin'],
     *       'name'       => 'dashboard',
     *     ]
     *   ]
     * ]
     */
    protected array $routes = [];

    /**
     * Registered middleware callbacks.
     * Built-in middleware is registered in __construct().
     * Custom middleware is added via define().
     *
     * Structure: ['name' => callable]
     */
    protected array $middlewares = [];

    /**
     * Active middleware stack during group registration.
     * Middleware from nested groups is stacked and merged.
     */
    protected array $middlewareStack = [];

    /**
     * Active prefix stack during group registration.
     * Prefixes from nested groups are concatenated.
     */
    protected array $prefixStack = [];

    /**
     * Named route map for the route() helper.
     * Structure: ['name' => '/uri']
     */
    protected array $namedRoutes = [];


    // ─────────────────────────────────────────────────────────
    // Constructor — Register Built-in Middleware
    // ─────────────────────────────────────────────────────────

    /**
     * Boot the router and register all built-in middleware.
     *
     * Built-in middleware covers the most common use cases so
     * you never have to define them manually in web.php.
     * Use define() only for custom project-specific middleware.
     */
    public function __construct()
    {
        $this->registerBuiltinMiddleware();
    }

    /**
     * Register all built-in middleware definitions.
     *
     * These are always available — no setup required in web.php.
     */
    protected function registerBuiltinMiddleware(): void
    {
        /**
         * auth — User must be logged in.
         * Redirects to /login if not authenticated.
         *
         * Usage: ->middleware('auth')
         */
        $this->middlewares['auth'] = function () {
            if (!is_auth()) {
                redirect('/login');
            }

            /**
             * redirect — Immediately redirects to another URI.
             * Used internally by $router->redirect().
             *
             * Usage:
             *   $router->redirect('/old', '/new');
             *   $router->redirect('/old', '/new', 301);
             */
            $this->middlewares['redirect'] = function (string $params) {
                $parts  = explode(',', $params);
                $to     = $parts[0];
                $status = isset($parts[1]) ? (int)$parts[1] : 302;

                http_response_code($status);
                header("Location: {$to}");
                exit;
            };
        };

        /**
         * guest — User must NOT be logged in.
         * Redirects to /dashboard if already authenticated.
         * Use on login/register pages.
         *
         * Usage: ->middleware('guest')
         */
        $this->middlewares['guest'] = function () {
            if (is_auth()) {
                redirect('/dashboard');
            }
        };

        /**
         * role — User must have one of the specified roles.
         * Multiple roles are comma-separated (ANY match passes).
         * Aborts with 403 if the user's role doesn't match.
         *
         * Usage:
         *   ->middleware('role:admin')
         *   ->middleware('role:admin,developer,editor')
         */
        $this->middlewares['role'] = function (string $roles) {
            $allowed = array_map('trim', explode(',', $roles));

            if (!is_auth() || !in_array(user('role'), $allowed, true)) {
                abort(403);
            }
        };

        /**
         * can — User must pass a can() permission check.
         * Parameters: action and resource (comma-separated).
         * Aborts with 403 if the check fails.
         *
         * Usage:
         *   ->middleware('can:edit,article')
         *   ->middleware('can:approve,article')
         */
        $this->middlewares['can'] = function (string $action, string $resource = '') {
            if (!is_auth() || !can($action, $resource)) {
                abort(403);
            }
        };
    }


    // ─────────────────────────────────────────────────────────
    // Route Registration
    // ─────────────────────────────────────────────────────────

    /**
     * Register a GET route.
     *
     * Usage:
     *   $router->get('/dashboard', 'DashboardController@index');
     *   $router->get('/dashboard', 'DashboardController@index')->middleware('auth');
     *
     * @param  string  $uri     The URI pattern (supports {params}).
     * @param  string  $action  Controller@method string.
     * @return RouteEntry       Chainable entry for ->middleware() and ->name().
     */
    public function get(string $uri, string $action): RouteEntry
    {
        return $this->addRoute('GET', $uri, $action);
    }

    /**
     * Register a POST route.
     *
     * Usage:
     *   $router->post('/save', 'ArticlesController@save');
     *
     * @param  string  $uri     The URI pattern.
     * @param  string  $action  Controller@method string.
     * @return RouteEntry       Chainable entry for ->middleware() and ->name().
     */
    public function post(string $uri, string $action): RouteEntry
    {
        return $this->addRoute('POST', $uri, $action);
    }

    /**
     * Register a PUT route.
     *
     * Usage:
     *   $router->put('/articles/{id}', 'ArticlesController@update');
     *
     * @param  string  $uri     The URI pattern.
     * @param  string  $action  Controller@method string.
     * @return RouteEntry       Chainable entry for ->middleware() and ->name().
     */
    public function put(string $uri, string $action): RouteEntry
    {
        return $this->addRoute('PUT', $uri, $action);
    }

    /**
     * Register a DELETE route.
     *
     * Usage:
     *   $router->delete('/articles/{id}', 'ArticlesController@destroy');
     *
     * @param  string  $uri     The URI pattern.
     * @param  string  $action  Controller@method string.
     * @return RouteEntry       Chainable entry for ->middleware() and ->name().
     */
    public function delete(string $uri, string $action): RouteEntry
    {
        return $this->addRoute('DELETE', $uri, $action);
    }

    /**
     * Core route registration — used by get(), post(), put(), delete().
     *
     * Merges the active prefix stack into the URI and captures
     * any middleware from the active group stack.
     *
     * @param  string  $method  HTTP method (GET, POST, PUT, DELETE).
     * @param  string  $uri     The URI pattern.
     * @param  string  $action  Controller@method string.
     * @return RouteEntry       Chainable route entry.
     */
    protected function addRoute(string $method, string $uri, string $action): RouteEntry
    {
        // Apply any active prefix from group() calls
        $prefix    = implode('', $this->prefixStack);
        $fullUri   = rtrim($prefix . '/' . ltrim($uri, '/'), '/') ?: '/';

        $routeData = [
            'action'     => $action,
            'middleware' => $this->middlewareStack, // copy current group middleware
            'name'       => null,
        ];

        $this->routes[$method][$fullUri] = $routeData;

        // Return a chainable RouteEntry so the caller can add
        // ->middleware() or ->name() after registration
        return new RouteEntry(
            $this->routes[$method][$fullUri],
            $this->namedRoutes
        );
    }


    // ─────────────────────────────────────────────────────────
    // Grouping
    // ─────────────────────────────────────────────────────────

    /**
     * Group routes under shared middleware and/or a URI prefix.
     *
     * Options:
     *   middleware  string|array  Middleware to apply to all routes in the group
     *   prefix      string        URI prefix prepended to all routes in the group
     *
     * Usage:
     *   // Middleware only
     *   $router->group(['middleware' => 'auth'], function($router) {
     *       $router->get('/dashboard', 'DashboardController@index');
     *   });
     *
     *   // Prefix + middleware
     *   $router->group(['prefix' => '/admin', 'middleware' => 'role:admin'], function($router) {
     *       $router->get('/users', 'AdminController@users'); // → /admin/users
     *   });
     *
     *   // Nested groups stack cleanly
     *   $router->group(['middleware' => 'auth'], function($router) {
     *       $router->group(['middleware' => 'role:admin'], function($router) {
     *           $router->get('/admin', 'AdminController@index');
     *       });
     *   });
     *
     * @param  array     $options   Group options (middleware, prefix).
     * @param  callable  $callback  Routes registered inside this group.
     */
    public function group(array $options, callable $callback): void
    {
        // Push middleware onto the stack
        $middleware = $options['middleware'] ?? null;

        if ($middleware) {
            foreach ((array) $middleware as $mw) {
                $this->middlewareStack[] = $mw;
            }
        }

        // Push prefix onto the stack
        $prefix = $options['prefix'] ?? null;

        if ($prefix) {
            $this->prefixStack[] = '/' . trim($prefix, '/');
        }

        // Register routes inside the group
        $callback($this);

        // Pop middleware back off (restore previous state)
        if ($middleware) {
            foreach ((array) $middleware as $mw) {
                array_pop($this->middlewareStack);
            }
        }

        // Pop prefix back off
        if ($prefix) {
            array_pop($this->prefixStack);
        }
    }


    // ─────────────────────────────────────────────────────────
    // Custom Middleware
    // ─────────────────────────────────────────────────────────

    /**
     * Define a custom middleware for use in this project.
     *
     * Built-in middleware (auth, guest, role, can) is always available.
     * Use define() for anything project-specific.
     *
     * Usage:
     *   $router->define('subscribed', function() {
     *       if (!user('is_subscribed')) {
     *           redirect('/upgrade');
     *       }
     *   });
     *
     *   // Then use it like any other middleware:
     *   $router->get('/premium', 'PremiumController@index')
     *          ->middleware('subscribed');
     *
     * @param  string    $name      The middleware name used in ->middleware().
     * @param  callable  $callback  The function to run when middleware is applied.
     */
    public function define(string $name, callable $callback): void
    {
        $this->middlewares[$name] = $callback;
    }


    // ─────────────────────────────────────────────────────────
    // Dispatching
    // ─────────────────────────────────────────────────────────

    /**
     * Match the incoming request to a route and execute it.
     *
     * Flow:
     *   1. Normalize the URI
     *   2. Sort routes (static first, dynamic last)
     *   3. Match URI against registered patterns
     *   4. Run middleware in order
     *   5. Execute the controller action
     *
     * Called once from public/index.php after routes are registered.
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Support PUT/DELETE via POST + _method field
        // (HTML forms only support GET/POST)
        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper($_POST['_method']);
            if (in_array($override, ['PUT', 'DELETE'], true)) {
                $method = $override;
            }
        }

        // Normalize trailing slash (except root /)
        if ($uri !== '/') {
            $uri = rtrim($uri, '/');
        }

        [$route, $params] = $this->matchRoute($method, $uri);

        if (!$route) {
            abort(404);
        }

        $this->runMiddleware($route['middleware']);
        $this->runAction($route['action'], $params);
    }

    /**
     * Match the incoming URI against all registered routes.
     *
     * Static routes are matched before dynamic ones to prevent
     * /articles/create being caught by /articles/{id}.
     *
     * @param  string  $method  HTTP method.
     * @param  string  $uri     Normalized request URI.
     * @return array            [routeData|null, params]
     */
    protected function matchRoute(string $method, string $uri): array
    {
        $routes = $this->routes[$method] ?? [];

        // Static routes first, dynamic routes last
        uksort($routes, function ($a, $b) {
            $aIsDynamic = str_contains($a, '{');
            $bIsDynamic = str_contains($b, '{');

            if ($aIsDynamic === $bIsDynamic) return 0;
            return $aIsDynamic ? 1 : -1;
        });

        foreach ($routes as $routeUri => $routeData) {
            $pattern = preg_replace('#\{[^/]+\}#', '([^/]+)', $routeUri);
            $pattern = "#^{$pattern}$#";

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches); // remove full match, keep param captures
                return [$routeData, $matches];
            }
        }

        return [null, []];
    }

    /**
     * Register a redirect route.
     *
     * Usage:
     *   $router->redirect('/doc', '/docs');
     *   $router->redirect('/old', '/new', 301);
     *
     * @param  string  $from    The URI to redirect from.
     * @param  string  $to      The URI to redirect to.
     * @param  int     $status  HTTP status code. Defaults to 302.
     */
    public function redirect(string $from, string $to, int $status = 302): void
    {
        $this->addRoute('GET', $from, '__redirect__')->middleware("redirect:{$to},{$status}");
    }



    /**
     * Run all middleware for the matched route.
     *
     * Middleware names can carry parameters after a colon:
     *   'role:admin'           → calls middlewares['role']('admin')
     *   'role:admin,editor'    → calls middlewares['role']('admin,editor') — role handles comma parsing
     *   'can:edit,article'     → calls middlewares['can']('edit,article')  — can handles comma parsing
     *
     * @param  array  $middleware  List of middleware names to run.
     */
    protected function runMiddleware(array $middleware): void
    {
        foreach ($middleware as $mw) {
            $name   = $mw;
            $params = [];

            if (str_contains($mw, ':')) {
                [$name, $paramString] = explode(':', $mw, 2);
                $params = [$paramString]; // pass whole string, middleware handles its own parsing
            }

            if (!isset($this->middlewares[$name])) {
                if (config('app.env') === 'local') {
                    throw new \RuntimeException(
                        "Middleware '{$name}' is not defined. " .
                        "Register it with \$router->define('{$name}', fn() => ...);"
                    );
                }
                continue;
            }

            call_user_func_array($this->middlewares[$name], $params);
        }
    }

    /**
     * Instantiate the controller and call the action method.
     *
     * @param  string  $action  'Controller@method' string.
     * @param  array   $params  URL parameters extracted from the URI pattern.
     */
    protected function runAction(string $action, array $params = []): void
    {
        // Internal redirect routes never reach action
        if ($action === '__redirect__') return;

        [$controllerName, $method] = explode('@', $action);

        $class = "Controllers\\{$controllerName}";

        if (!class_exists($class)) {
            throw new \RuntimeException(
                "Controller '{$class}' not found. " .
                "Create it with: php stack create:controller {$controllerName}"
            );
        }

        $controller = new $class();

        if (!method_exists($controller, $method)) {
            throw new \RuntimeException(
                "Method '{$method}' not found on {$class}."
            );
        }

        call_user_func_array([$controller, $method], $params);
    }


    // ─────────────────────────────────────────────────────────
    // Named Routes
    // ─────────────────────────────────────────────────────────

    /**
     * Get the URI for a named route.
     * Used internally by the route() global helper.
     *
     * @param  string  $name  The route name.
     * @return string|null    The URI, or null if not found.
     */
    public function getNamedRoute(string $name): ?string
    {
        return $this->namedRoutes[$name] ?? null;
    }
}


// ============================================================
// RouteEntry — Chainable Route Object
// ============================================================

/**
 * Returned by get(), post(), put(), delete() to allow
 * chaining ->middleware() and ->name() after registration.
 *
 * Usage:
 *   $router->get('/dashboard', 'DashboardController@index')
 *          ->middleware('auth')
 *          ->name('dashboard');
 */
class RouteEntry
{
    /**
     * @param  array  $route       Reference to the route data array.
     * @param  array  $namedRoutes Reference to the router's named route map.
     */
    public function __construct(
        protected array &$route,
        protected array &$namedRoutes
    ) {}

    /**
     * Attach middleware to this specific route.
     *
     * Accepts a single name or an array of names.
     * Middleware added here runs AFTER any group middleware.
     *
     * Usage:
     *   ->middleware('auth')
     *   ->middleware(['auth', 'role:admin'])
     *
     * @param  string|array  $names  Middleware name(s).
     * @return static                For continued chaining.
     */
    public function middleware(string|array $names): static
    {
        foreach ((array) $names as $name) {
            $this->route['middleware'][] = $name;
        }
        return $this;
    }

    /**
     * Assign a name to this route for use with the route() helper.
     *
     * Usage:
     *   ->name('dashboard')
     *
     *   // Anywhere in the app:
     *   route('dashboard') // → '/dashboard'
     *
     * @param  string  $name  A unique name for this route.
     * @return static         For continued chaining.
     */
    public function name(string $name): static
    {
        $this->route['name']      = $name;
        $this->namedRoutes[$name] = $this->route['uri'] ?? '';
        return $this;
    }
}