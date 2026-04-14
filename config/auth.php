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
    // MFA / Two-Factor Authentication
    // --------------------------------------------------
    //
    // Overview:
    //   Enables optional multi-factor authentication for users.
    //   Required: composer require robthree/twofactorauth (see composer.json _notes → security.totp)
    // Behavior:
    //   - When enabled, users must complete a second verification step after login
    //   - Default driver is email (one-time code)
    //   - App (TOTP) support can be enabled separately
    //
    // Drivers:
    //   email → sends a temporary code (stored in mfa_challenges)
    //   app   → uses authenticator apps (no DB challenge required)
    //
    // Notes:
    //   - Codes expire based on mfa_expiration_minutes
    //   - Expired/used codes should be periodically cleaned up:
    //
    //     DELETE FROM mfa_challenges
    //     WHERE expires_at < NOW()
    //        OR used_at IS NOT NULL;
    //
    //   - Recommended cleanup interval: every 5–15 minutes (cron job)
    //
    // --------------------------------------------------
    'mfa_enabled' => false,
    'mfa_driver' => 'email', // email | app
    'mfa_expiration_minutes' => 5,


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