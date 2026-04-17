<?php
// NOTE: This will NOT run if "'mfa_enabled' => false"  /config/auth.php, set it to true first.

return [
    'up' => function ($db) {

        $config = require __DIR__ . '/../../config/auth.php';

        if (empty($config['mfa_enabled'])) {
            echo "Skipping: mfa_challenges (MFA disabled)\n";
            return;
        }

        $db->exec("
    CREATE TABLE mfa_challenges (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,

        user_id BIGINT NOT NULL,
        method_id BIGINT NOT NULL,

        code VARCHAR(20) NOT NULL,

        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,

        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

        INDEX idx_user_id (user_id),
        INDEX idx_method_id (method_id),
        INDEX idx_code (code),
        INDEX idx_expires (expires_at)

        -- Optional FK constraints
        -- FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        -- FOREIGN KEY (method_id) REFERENCES mfa_methods(id) ON DELETE CASCADE
    )
");
    },

    'down' => function ($db) {
        $db->exec("DROP TABLE IF EXISTS mfa_challenges");
    }
];