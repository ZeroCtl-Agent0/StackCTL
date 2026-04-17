<?php

/**
 * ============================================================
 * StackCTL — Global Helper Functions
 * ============================================================
 *
 * File: /app/Helpers/functions.php
 *
 * Loaded automatically via Composer's autoload.files in
 * composer.json — available everywhere in the application.
 *
 * Sections:
 *   - Config
 *   - Output & Escaping
 *   - Routing (redirect, abort, route)
 *   - Flash Messaging
 *   - Form Handling (errors, old input)
 *   - Authentication (auth, is_auth, user, has_role, can)
 *   - UI Utilities (initials)
 *   - Database Utilities (generate_slug)
 *
 * Guidelines:
 *   - Keep helpers small and focused
 *   - No business logic here
 *   - No duplication
 *   - Every helper must have a docblock with usage example
 *
 * ============================================================
 */

use Core\App;


// ============================================================
// CONFIG
// ============================================================

/**
 * Retrieve a config value using dot notation.
 *
 * Reads from the config array bound to the App container
 * during bootstrap. Returns null if the key doesn't exist.
 *
 * Usage:
 *   config('app.name')
 *   config('app.env')
 *   config('database.host')
 *
 * @param  string  $key  Dot-notation config key.
 * @return mixed         The config value, or null if not found.
 */
function config(string $key): mixed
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


// ============================================================
// OUTPUT & ESCAPING
// ============================================================

/**
 * Escape a string for safe HTML output.
 *
 * Always use this when rendering user-supplied data in views.
 * Prevents XSS attacks.
 *
 * Usage:
 *   <?= e($user['name']) ?>
 *   <?= e($article->title) ?>
 *
 * @param  mixed   $string  The value to escape.
 * @return string           HTML-safe string.
 */
function e(mixed $string): string
{
    return htmlspecialchars((string) $string, ENT_QUOTES, 'UTF-8');
}


// ============================================================
// ROUTING
// ============================================================

/**
 * Redirect the user to a URL and stop execution.
 *
 * Always terminates the current request via exit.
 *
 * Usage:
 *   redirect('/dashboard');
 *   redirect('/login');
 *   redirect($_SERVER['HTTP_REFERER'] ?? '/');
 *
 * @param  string  $url  The URL to redirect to.
 * @return never         Always exits.
 */
function redirect(string $url): never
{
    header("Location: {$url}");
    exit;
}

/**
 * Redirect back to the previous page.
 *
 * Falls back to '/' if no referrer is available.
 * Useful after form submissions that fail validation.
 *
 * Usage:
 *   redirect_back();
 *   redirect_back('/fallback');
 *
 * @param  string  $fallback  URL to use if no referrer exists.
 * @return never              Always exits.
 */
function redirect_back(string $fallback = '/'): never
{
    $url = $_SERVER['HTTP_REFERER'] ?? $fallback;
    redirect($url);
}

/**
 * Abort the current request with an HTTP error code.
 *
 * Renders the matching error view from resources/views/errors/.
 * All error pages are standalone (no layout dependency) so they
 * render correctly even if the framework itself has crashed.
 *
 * Supported codes:
 *   403 → Forbidden
 *   404 → Not Found
 *   500 → Internal Server Error (also shown on unhandled exceptions)
 *   419 → CSRF token mismatch
 *
 * Usage:
 *   abort(404);
 *   abort(403);
 *
 * @param  int   $code  HTTP status code.
 * @return never        Always exits.
 */
function abort(int $code, string $message = null, \Throwable $exception = null): never
{
    http_response_code($code);

    $view = __DIR__ . '/../../resources/views/errors/' . $code . '.php';

    if (!file_exists($view)) {
        $view = __DIR__ . '/../../resources/views/errors/500.php';
    }

    // Make variables available inside the view
    $reason    = $message;
    $exception = $exception;

    if (file_exists($view)) {
        require $view;
    } else {
        echo "<h1>Error {$code}</h1>";
        if (config('app.env') === 'local' && $message) {
            echo "<p>{$message}</p>";
        }
    }

    exit;
}

/**
 * Get the URL for a named route.
 *
 * Named routes are defined with ->name() in web.php.
 * Use this in views instead of hardcoding URLs — if a route
 * URI changes, you only update it in one place.
 *
 * Usage:
 *   // In web.php:
 *   $router->get('/dashboard', 'DashboardController@index')->name('dashboard');
 *
 *   // In views or controllers:
 *   route('dashboard')          // → '/dashboard'
 *   route('articles.show', [5]) // → '/articles/5'
 *
 * @param  string  $name    The route name.
 * @param  array   $params  Optional parameters to substitute into the URI.
 * @return string           The resolved URI.
 */
function route(string $name, array $params = []): string
{
    $router = App::get('router');

    if (!$router) {
        return '/';
    }

    $uri = $router->getNamedRoute($name);

    if (!$uri) {
        if (config('app.env') === 'local') {
            throw new \RuntimeException("Named route '{$name}' not found.");
        }
        return '/';
    }

    // Substitute {param} placeholders with provided values
    foreach ($params as $value) {
        $uri = preg_replace('/\{[^}]+\}/', $value, $uri, 1);
    }

    return $uri;
}


// ============================================================
// FLASH MESSAGING
// ============================================================

/**
 * Store a flash message in the session.
 *
 * Flash messages survive exactly one redirect and are then
 * cleared. Used for success/error notifications and form errors.
 *
 * Usage:
 *   flash('success', 'Article saved!');
 *   flash('error', 'Something went wrong.');
 *   flash('errors', ['email' => ['Invalid email address']]);
 *
 * @param  string  $type     Message type (success, error, info, errors).
 * @param  mixed   $message  The message or error array.
 */
function flash(string $type, mixed $message): void
{
    $_SESSION['_flash'][$type] = $message;
}

/**
 * Retrieve a single flash value by key, then clear it.
 *
 * Used internally to pull form errors out of the flash store.
 *
 * @param  string  $key  The flash key to retrieve.
 * @return mixed         The stored value, or null if not set.
 */
function get_flash(string $key): mixed
{
    if (!isset($_SESSION['_flash'][$key])) {
        return null;
    }

    $value = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);

    return $value;
}

/**
 * Retrieve all flash notifications (excludes form errors).
 *
 * Called in the base layout to render notification toasts.
 * Clears all flash messages after retrieval.
 *
 * Usage (in base.php layout):
 *   $flashes = get_flash_all();
 *   foreach ($flashes as $flash) {
 *       echo $flash['type'];    // 'success', 'error', 'info'
 *       echo $flash['message']; // the message string
 *   }
 *
 * @return array  Array of ['type' => ..., 'message' => ...] entries.
 */
function get_flash_all(): array
{
    if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
        return [];
    }

    $messages = [];

    foreach ($_SESSION['_flash'] as $type => $message) {
        // 'errors' is handled separately by the errors() helper
        if ($type === 'errors') continue;

        $messages[] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    unset($_SESSION['_flash']);

    return $messages;
}


// ============================================================
// FORM HANDLING
// ============================================================

/**
 * Retrieve form validation errors from the flash store.
 *
 * Cached statically so the session is only read once per request,
 * even if errors() is called multiple times in a view.
 *
 * Usage:
 *   $errors = errors();
 *   <?= error($errors, 'email') ?>
 *
 * @return array  Associative array of field => [messages].
 */
function errors(): array
{
    static $errors = null;

    if ($errors === null) {
        $errors = get_flash('errors') ?? [];
    }

    return $errors;
}

/**
 * Render a validation error message for a specific field.
 *
 * Returns an empty string if no error exists for the field,
 * so it's always safe to echo without an if check.
 *
 * Usage:
 *   <?= error(errors(), 'email') ?>
 *   <?= error(errors(), 'password') ?>
 *
 * @param  array   $errors  The errors array from errors().
 * @param  string  $field   The field name to check.
 * @return string           HTML error message, or empty string.
 */
function error(array $errors, string $field): string
{
    if (!empty($errors[$field])) {
        return '<div class="text-red-500 text-sm mt-1">' . e($errors[$field][0]) . '</div>';
    }

    return '';
}

/**
 * Check if a field has a validation error and return a CSS class.
 *
 * Used to apply the input-error class to form inputs when
 * validation fails, triggering the red border styling.
 *
 * Usage:
 *   <input class="input <?= has_error(errors(), 'email') ?>">
 *
 * @param  array   $errors  The errors array from errors().
 * @param  string  $field   The field name to check.
 * @return string           'input-error' if error exists, '' otherwise.
 */
function has_error(array $errors, string $field): string
{
    return !empty($errors[$field]) ? 'input-error' : '';
}

/**
 * Retrieve a previously submitted form value.
 *
 * Used to repopulate form fields after a failed validation,
 * so the user doesn't have to retype everything.
 *
 * Usage:
 *   <input value="<?= e(old('email')) ?>">
 *   <input value="<?= e(old('name')) ?>">
 *
 * @param  string  $key      The form field name.
 * @param  string  $default  Value to return if no old input exists.
 * @return string            The previous input value.
 */
function old(string $key, string $default = ''): string
{
    if (!isset($_SESSION['_old']) || !is_array($_SESSION['_old'])) {
        return $default;
    }

    return $_SESSION['_old'][$key] ?? $default;
}


// ============================================================
// AUTHENTICATION
// ============================================================

/**
 * Get the authenticated user's session data.
 *
 * Returns the full session array or a specific field.
 * Use this for quick access to session-stored values like
 * name, email, and role. For database-fresh values, use user().
 *
 * Usage:
 *   auth()           → full session array or null
 *   auth('name')     → the user's display name
 *   auth('email')    → the user's email
 *   auth('role')     → the user's role
 *
 * @param  string|null  $key  Optional field to retrieve.
 * @return mixed              Field value, full array, or null.
 */
function auth(string $key = null): mixed
{
    $user = $_SESSION['user'] ?? null;

    if (!$user) return null;

    return $key ? ($user[$key] ?? null) : $user;
}

/**
 * Check if the current user is authenticated.
 *
 * Usage:
 *   if (is_auth()) { ... }
 *   <?php if (is_auth()): ?>
 *
 * @return bool  True if a user session exists.
 */
function is_auth(): bool
{
    return isset($_SESSION['user']);
}

/**
 * Get the authenticated user's full database record.
 *
 * Fetches directly from the database on first call, then caches
 * the result for the rest of the request. Use this when you need
 * accurate, up-to-date field values that may not be in the session.
 *
 * Usage:
 *   user()            → full user record array
 *   user('email')     → specific field
 *   user('role')      → the user's role
 *
 * Performance:
 *   Only ONE database query per request regardless of how many
 *   times user() is called.
 *
 * @param  string|null  $key  Optional field to retrieve.
 * @return mixed              Field value, full array, or null.
 */
function user(string $key = null): mixed
{
    if (empty($_SESSION['user']['id'])) {
        return null;
    }

    static $cachedUser = null;

    if (!$cachedUser) {
        $cachedUser = \App\Support\Query::table('users')
            ->find($_SESSION['user']['id']);
    }

    return $key ? ($cachedUser->$key ?? null) : $cachedUser;
}

/**
 * Check if the authenticated user has one or more roles.
 *
 * Pass a string to check a single role, or an array to check
 * if the user has ANY of the listed roles.
 *
 * Usage:
 *   has_role('admin')                     // single role
 *   has_role(['admin', 'developer'])      // any of these roles
 *
 * @param  string|array  $roles  Role name or array of role names.
 * @return bool                  True if user has a matching role.
 */
function has_role(string|array $roles): bool
{
    if (!is_auth()) return false;

    $userRole = user('role');

    return is_array($roles)
        ? in_array($userRole, $roles, true)
        : $userRole === $roles;
}

/**
 * Check if the authenticated user can perform an action.
 *
 * Used by the 'can:' middleware and directly in views/controllers
 * to gate access to specific actions on specific resources.
 *
 * The permission logic lives in config/auth.php under 'permissions'.
 * If no permission is defined for the action/resource pair, access
 * is denied by default.
 *
 * Usage:
 *   can('edit', 'article')     // can this user edit articles?
 *   can('approve', 'article')  // can this user approve articles?
 *   can('delete', 'user')      // can this user delete users?
 *
 *   // In views:
 *   <?php if (can('edit', 'article')): ?>
 *       <a href="/articles/form/<?= $article->id ?>">Edit</a>
 *   <?php endif; ?>
 *
 * @param  string  $action    The action to check (edit, approve, delete...).
 * @param  string  $resource  The resource type (article, user...).
 * @return bool               True if the user is permitted.
 */

function can(string $action, string $resource = ''): bool
{
    if (!is_auth()) return false;

    // Role check shortcut — can('role', 'admin') or can('role', 'admin,developer')
    if ($action === 'role') {
        $allowed = array_map('trim', explode(',', $resource));
        return in_array(user('role'), $allowed, true);
    }

    $role        = user('role');
    $permissions = config("auth.permissions.{$action}.{$resource}") ?? [];

    return in_array($role, (array) $permissions, true);
}


// ============================================================
// UI UTILITIES
// ============================================================

/**
 * Generate initials from a full name for avatar display.
 *
 * Used as a text-based avatar fallback when no profile image exists.
 * Returns up to 2 uppercase characters.
 *
 * Usage:
 *   <?= initials(auth('name')) ?>   // → 'JD' for 'John Doe'
 *   <?= initials('Mary Ann Smith') ?> // → 'MA'
 *   <?= initials('Chris') ?>          // → 'C'
 *
 * @param  string  $name  The full name to generate initials from.
 * @return string         1-2 uppercase characters.
 */
function initials(string $name): string
{
    $parts   = explode(' ', trim($name));
    $letters = '';

    foreach ($parts as $part) {
        if (!empty($part)) {
            $letters .= strtoupper($part[0]);
        }
    }

    return substr($letters, 0, 2);
}


// ============================================================
// DATABASE UTILITIES
// ============================================================

/**
 * Generate a unique URL slug from a string value.
 *
 * Converts a title or name into a URL-safe slug, then checks
 * the database to ensure it's unique. If a duplicate exists,
 * appends an incrementing suffix (-1, -2, -3...).
 *
 * Uses the shared DB connection from the App container —
 * no need to pass a PDO instance manually.
 *
 * Usage:
 *   $slug = generate_slug('Hello World', 'articles');
 *   // → 'hello-world' (or 'hello-world-1' if taken)
 *
 *   $slug = generate_slug($title, 'articles', 'slug');
 *
 * Notes:
 *   - Slugs are capped at 100 characters
 *   - Non-alphanumeric characters become hyphens
 *   - Empty strings fall back to 'n-a'
 *   - Only call this on CREATE, not on UPDATE (slugs don't change)
 *
 * @param  string  $value   The string to slugify (e.g. article title).
 * @param  string  $table   The table to check for uniqueness.
 * @param  string  $column  The column to check (default: 'slug').
 * @return string           A unique slug.
 */
function generate_slug(string $value, string $table, string $column = 'slug'): string
{
    $db = App::get('db');

    // Build base slug
    $slug = strtolower($value);
    $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
    $slug = trim($slug, '-');
    $slug = substr($slug, 0, 100);

    if (!$slug) {
        $slug = 'n-a';
    }

    $base = $slug;
    $i    = 1;

    // Increment until unique
    while (true) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?");
        $stmt->execute([$slug]);

        if ($stmt->fetchColumn() == 0) {
            return $slug;
        }

        $slug = $base . '-' . $i;
        $i++;
    }
}

// Side Nav Link Active helper
function is_active(string $path, bool $strict = true): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $match = $strict ? $uri === $path : str_starts_with($uri, $path);
    return $match ? 'bg-gray-100 dark:bg-gray-700 font-semibold' : '';
}


/**
 * Render pagination links for a paginate() result.
 *
 * Usage:
 *   <?= paginate($results) ?>
 *
 * @param  object  $pagination  Result from Query::paginate()
 * @param  string  $class       Optional extra classes on the wrapper
 * @return string               HTML pagination links
 */
function paginate(object $pagination, string $class = ''): string
{
    if ($pagination->lastPage <= 1) return '';

    $current = $pagination->currentPage;
    $last    = $pagination->lastPage;
    $html    = "<div class=\"flex items-center gap-2 text-sm {$class}\">";

    // Previous
    if ($pagination->hasPrev) {
        $html .= "<a href=\"?page=" . ($current - 1) . "\" class=\"btn btn-secondary\">
                    &larr; Prev
                  </a>";
    } else {
        $html .= "<span class=\"btn btn-secondary opacity-40 cursor-not-allowed\">&larr; Prev</span>";
    }

    // Page numbers
    for ($i = 1; $i <= $last; $i++) {
        if ($i === $current) {
            $html .= "<span class=\"btn btn-primary\">{$i}</span>";
        } elseif ($i === 1 || $i === $last || abs($i - $current) <= 2) {
            $html .= "<a href=\"?page={$i}\" class=\"btn btn-secondary\">{$i}</a>";
        } elseif (abs($i - $current) === 3) {
            $html .= "<span class=\"text-muted px-1\">...</span>";
        }
    }

    // Next
    if ($pagination->hasNext) {
        $html .= "<a href=\"?page=" . ($current + 1) . "\" class=\"btn btn-secondary\">
                    Next &rarr;
                  </a>";
    } else {
        $html .= "<span class=\"btn btn-secondary opacity-40 cursor-not-allowed\">Next &rarr;</span>";
    }

    $html .= "</div>";
    return $html;
}