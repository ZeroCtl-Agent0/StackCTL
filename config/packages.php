<?php

return [

    'mfa' => [
        'package' => 'robthree/twofactorauth',
        'description' => 'TOTP (Authenticator App) support',
        'group' => 'security'
    ],

    'mailer' => [
        'package' => 'phpmailer/phpmailer',
        'description' => 'Send email via SMTP (PHPMailer)',
        'group' => 'email'
    ],

    'test_data' => [
        'package' => 'fakerphp/faker',
        'description' => 'Generate fake data for testing and development',
        'group' => 'utilities'
    ],

    'stripe' => [
        'package' => 'stripe/stripe-php',
        'description' => 'Stripe payment processing',
        'group' => 'payments'
    ],

    'twilio' => [
        'package' => 'twilio/sdk',
        'description' => 'SMS and communication services',
        'group' => 'communication'
    ],

    'pdf' => [
        'package' => 'dompdf/dompdf',
        'description' => 'Generate PDFs from HTML',
        'group' => 'documents'
    ],

    'ffmpeg' => [
        'package' => 'php-ffmpeg/php-ffmpeg',
        'description' => 'Media processing (requires system FFmpeg)',
        'group' => 'media'
    ],

    'http' => [
        'package' => 'guzzlehttp/guzzle',
        'description' => 'HTTP client for APIs and external requests',
        'group' => 'http'
    ],

    'uuid' => [
        'package' => 'ramsey/uuid',
        'description' => 'Generate UUIDs',
        'group' => 'utilities'
    ],

    'dotenv' => [
        'package' => 'vlucas/phpdotenv',
        'description' => 'Environment variable management (.env support)',
        'group' => 'env'
    ],

    'logger' => [
        'package' => 'monolog/monolog',
        'description' => 'Advanced logging system',
        'group' => 'logging'
    ],

];