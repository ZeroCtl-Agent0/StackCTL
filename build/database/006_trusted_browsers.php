<?php
// NOTE: This will NOT run if "'mfa_enabled' => false"  /config/auth.php, set it to true first.
/**
 * Migration: trusted_browsers
 * --------------------------------------------------------
 * up()   → runs when db:apply is called
 * down() → runs when db:rollback is called
 *
 * Add your schema changes in up().
 * Always reverse them cleanly in down().
 * --------------------------------------------------------
 */
return [
    'up' => function ($db) {

        $config = require __DIR__ . '/../../config/auth.php';

        if (empty($config['mfa_enabled'])) {
            echo "Skipping: mfa_methods (MFA disabled)\n";
            return;
        }

        $db->exec("
            CREATE TABLE trusted_browsers (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

                user_id BIGINT UNSIGNED NOT NULL,
                token_hash VARCHAR(64) NOT NULL UNIQUE,

                user_agent VARCHAR(255) NULL,
                ip_address VARCHAR(45) NULL,

                expires_at DATETIME NOT NULL,

                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

                INDEX idx_user_id (user_id),
                INDEX idx_token_hash (token_hash)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

    },

    'down' => function (PDO $db) {

        $db->exec("DROP TABLE IF EXISTS trusted_browsers");

    }

];