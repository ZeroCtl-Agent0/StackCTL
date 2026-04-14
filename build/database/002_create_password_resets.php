<?php

return [
    'up' => function ($db) {

        $db->exec("
            CREATE TABLE password_resets (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

                email VARCHAR(255) NOT NULL,
                token VARCHAR(255) NOT NULL,

                expires_at DATETIME NOT NULL,

                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

                INDEX (token)
            )
        ");

    },

    'down' => function ($db) {
        $db->exec("DROP TABLE password_resets");
    }
];