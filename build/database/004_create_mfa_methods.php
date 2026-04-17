<?php
// NOTE: This will NOT run if "'mfa_enabled' => false"  /config/auth.php, set it to true first.

return [
    'up' => function ($db) {

        $config = require __DIR__ . '/../../config/auth.php';

        if (empty($config['mfa_enabled'])) {
            echo "Skipping: mfa_methods (MFA disabled)\n";
            return;
        }

        $db->exec("
            CREATE TABLE mfa_methods (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,

                user_id BIGINT NOT NULL,

                type VARCHAR(20) NOT NULL,
                identifier VARCHAR(255) NULL,
                secret VARCHAR(255) NULL,

                is_primary TINYINT(1) DEFAULT 0,
                is_enabled TINYINT(1) DEFAULT 1,

                verified_at DATETIME NULL,

                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

                INDEX idx_user_id (user_id),
                INDEX idx_type (type),

                -- Prevent duplicate method types per user (optional but recommended)
                UNIQUE KEY uniq_user_type (user_id, type)

                -- Optional FK (uncomment if you want strict integrity)
                -- ,FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ");
    },

    'down' => function ($db) {
        $db->exec("DROP TABLE IF EXISTS mfa_methods");
    }
];