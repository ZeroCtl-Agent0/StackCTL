<?php

/**
 * ------------------------------------------------------------
 * File: mail.php
 * Description:
 *   Mail configuration settings for SMTP and email delivery.
 *
 * Notes:
 *   - Replace values with your mail provider settings.
 *   - This file should not be publicly accessible.
 * ------------------------------------------------------------
 */

return [

    // Mail driver (currently only SMTP supported)
    'driver' => 'smtp',

    // SMTP server hostname (e.g., smtp.gmail.com, mail.yourdomain.com)
    'host' => 'mail.yourdomain.com',

    // SMTP port:
    // 587 = TLS (recommended)
    // 465 = SSL
    // 25  = unencrypted (not recommended)
    'port' => 587,

    // SMTP authentication credentials
    'username' => 'your-username',
    'password' => '',

    // Encryption method:
    // 'tls'       = recommended (most providers)
    // 'ssl'       = older providers
    // '' or null  = no encryption (avoid if possible)
    'encryption' => 'tls',

    // Default "From" address for outgoing mail
    'from' => [
        'address' => 'noreply@yourdomain.tdl',
        'name' => 'StackCTL'
    ]

];