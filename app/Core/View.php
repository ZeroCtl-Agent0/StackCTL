<?php

/**
 * ------------------------------------------------------------
 * File: View.php
 * ------------------------------------------------------------
 * Description:
 *   Handles view rendering and layout wrapping.
 *
 * Purpose:
 *   Loads a view file, captures its output, and injects it
 *   into the main layout.
 *
 * Usage:
 *   View::render('app.dashboard', ['user' => $user]);
 *
 * Notes:
 *   - Supports dot notation (e.g. "app.dashboard").
 *   - Automatically wraps views in layouts/main.php.
 *   - Designed to stay simple (no templating engine).
 * ------------------------------------------------------------
 */

namespace Core;

class View
{
    public static function render($view, $data = [], $layout = 'layouts.public')
    {
        $view = str_replace('.', '/', $view);
        $layout = str_replace('.', '/', $layout);

        extract($data);

        // 1. Render view
        ob_start();
        require __DIR__ . "/../../resources/views/{$view}.php";
        $content = ob_get_clean();

        // 2. Render layout (app/public)
        ob_start();
        require __DIR__ . "/../../resources/views/{$layout}.php";
        $content = ob_get_clean();

        // 3. Inject into base
        require __DIR__ . "/../../resources/views/layouts/base.php";
    }
}