<?php

return [

    // --------------------------------------------------
    // Core Driver
    // --------------------------------------------------
    'driver' => 'local',

    // --------------------------------------------------
    // Allow Registration
    // --------------------------------------------------
    'allow_registration' => true,

    // --------------------------------------------------
    // Email Verification
    // --------------------------------------------------
    'verify_email' => true,


    // --------------------------------------------------
    // OTP / Two-Factor Authentication
    // --------------------------------------------------
    'otp_enabled' => false,
    'otp_driver' => 'email', // email | app
    'otp_expiration_minutes' => 5,


    // --------------------------------------------------
    // Remember Me
    // --------------------------------------------------
    'remember_me' => false,

];


/**
 * ------------------------------------------------------------
 * REMEMBER ME (PERSISTENT LOGIN)
 * ------------------------------------------------------------
 * 'remember_me' => false
 *
 * Enables "remember me" functionality during login.
 *
 * When enabled:
 *   - A secure token is stored in the database
 *   - A cookie is set in the user's browser
 *   - The user can remain logged in across sessions
 *
 * Notes:
 *   - Disabled by default for simplicity
 *   - Requires additional login + cookie handling logic
 *   - Can be safely enabled per project when needed
 */