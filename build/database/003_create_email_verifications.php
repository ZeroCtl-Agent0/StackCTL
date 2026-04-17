<?php
// NOTE: This will NOT run if "'verify_email' => false"  /config/auth.php, set it to true first. (True by default)

return [
    'up' => function ($db) {

        $config = require __DIR__ . '/../../config/auth.php';

        if (empty($config['verify_email'])) {
            echo "Skipping: email_verifications (auth.verify_email = false)\n";
            return;
        }

        $db->exec("
            CREATE TABLE email_verifications (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

                user_id BIGINT UNSIGNED NOT NULL,
                token VARCHAR(255) NOT NULL,

                expires_at DATETIME NOT NULL,

                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

                INDEX (token)
            )
        ");
    },

    'down' => function ($db) {
        $db->exec("DROP TABLE IF EXISTS email_verifications");
    }
];