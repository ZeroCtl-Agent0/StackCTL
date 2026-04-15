<?php

/**
 * ------------------------------------------------------------
 * File: App.php
 * Description:
 *   Lightweight service container used to store and retrieve
 *   shared instances (config, database, etc).
 *
 * Purpose:
 *   Provides a centralized way to access core services without
 *   relying on global variables.
 *
 * Usage:
 *   App::bind('config', $config);
 *   $config = App::get('config');
 *
 * Notes:
 *   - Keep usage limited to shared services only.
 *   - Do NOT turn this into a full dependency injection container.
 * ------------------------------------------------------------
 */

namespace Core;

class App
{
    protected static array $container = [];

    public static function bind($key, $value)
    {
        static::$container[$key] = $value;
    }

    public static function get($key)
    {
        return static::$container[$key] ?? null;
    }
}
