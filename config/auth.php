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
    'mfa_enabled'            => false,
    'mfa_driver'             => 'both',
    'mfa_expiration_minutes' => 5,

    // --------------------------------------------------
    // Remember Me
    // --------------------------------------------------
    //
    // When enabled:
    //   - A secure token is stored in the database
    //   - A cookie is set in the user's browser
    //   - The user can remain logged in across sessions
    //
    'remember_me' => false,

    // --------------------------------------------------
    // Permissions
    // --------------------------------------------------
    //
    // Maps actions and resources to the roles that can perform them.
    // Used by the can() helper and can: middleware.
    //
    // Structure:
    //   'action' => [
    //       'resource' => ['role1', 'role2'],
    //   ],
    //
    // Usage in routes:
    //   ->middleware('can:edit,post')
    //
    // Usage in views/controllers:
    //   if (can('edit', 'post')) { ... }
    //
    // Add your project's actions and resources below.
    //
    'permissions' => [
        // 'edit'   => ['post' => ['admin', 'editor']],
        // 'delete' => ['post' => ['admin']],
        // 'manage' => ['user' => ['admin']],
    ],

];