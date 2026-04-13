<?php

/**
 * ------------------------------------------------------------
 * File: BaseController.php
 * Description:
 *   Base controller providing shared functionality for all controllers.
 *
 * Purpose:
 *   Reduces duplication and standardizes controller behavior.
 *
 * Usage:
 *   Extend this class in all controllers.
 *
 * Notes:
 *   - Keep this lightweight.
 *   - Do NOT add business logic here.
 * ------------------------------------------------------------
 */

namespace Controllers;

use Core\View;

class BaseController
{
    protected function view($view, $data = [], $layout = 'layouts.public')
    {
        return View::render($view, $data, $layout);
    }
}