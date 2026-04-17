<?php

return [
    'up' => function ($db) {

        $db->exec("
            CREATE TABLE users (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

                first_name VARCHAR(100) NOT NULL,
                last_name VARCHAR(100) NOT NULL,

                role VARCHAR(20) DEFAULT 'user',

                email VARCHAR(255) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,

                remember_token VARCHAR(255) NULL,
                remember_token_expires_at DATETIME NULL,

                email_verified_at DATETIME NULL,

                otp_enabled TINYINT(1) DEFAULT 0,
                otp_secret VARCHAR(255) NULL,

                last_login DATETIME NULL,

                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

                INDEX (email),
                INDEX (remember_token)
            )
        ");

    },

    'down' => function ($db) {
        $db->exec("DROP TABLE users");
    }
];