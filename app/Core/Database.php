<?php

/**
 * ------------------------------------------------------------
 * File: Database.php
 * Description:
 *   Creates and returns a PDO database connection.
 *
 * Purpose:
 *   Centralizes database connection logic for reuse.
 *
 * Usage:
 *   $db = Database::connect($config);
 *
 * Notes:
 *   - Uses PDO with exceptions enabled.
 *   - No query builder or ORM included by design.
 * ------------------------------------------------------------
 */

namespace Core;

use PDO;

class Database
{
    public static function connect(array $config)
    {
        $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4";

        return new PDO(
            $dsn,
            $config['user'],
            $config['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );
    }
}