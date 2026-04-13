<?php

return [

    // --------------------------------------------------
    // Core Application Settings
    // --------------------------------------------------
    'name' => 'StackCTL',
    'env' => 'local',
    'timezone' => 'America/Chicago', // or UTC
    'logo' => [
        'main' => '/public/assets/img/stackctl-logo.svg',
        'icon' => '/public/assets/img/stackctl-icon.svg',
    ],

    // Base URL (used for links, emails, redirects)
    'url' => 'http://stackctl.test',


    // --------------------------------------------------
    // UI Settings
    // --------------------------------------------------
    'ui' => [
        'tailwind_cdn' => true,
    ],

];



/**
 * ============================================================
 * StackCTL - Application Configuration Notes
 * ============================================================
 *
 * This file contains general application-level settings.
 *
 * Philosophy:
 * - Keep configuration simple and centralized
 * - Avoid hardcoding values in controllers or services
 * - Use config() helper to access values anywhere
 *
 * ------------------------------------------------------------
 * CORE SETTINGS
 * ------------------------------------------------------------
 * 'name':
 *   The name of the application (used in titles, branding, etc.)
 *
 * 'env':
 *   The current environment.
 *   Common values:
 *     - local
 *     - staging
 *     - production
 *
 * 'url':
 *   The base URL of the application.
 *
 *   This is used for:
 *     - Password reset links
 *     - Email verification links
 *     - Absolute URL generation
 *
 *   Example:
 *     http://localhost
 *     https://yourdomain.com
 *
 *   IMPORTANT:
 *   This must be set correctly in production environments.
 *
 * ------------------------------------------------------------
 * UI SETTINGS
 * ------------------------------------------------------------
 * 'ui.tailwind_cdn':
 *   Enables Tailwind via CDN.
 *
 *   Recommended:
 *     - true  for development
 *     - false for production (use compiled assets instead)
 *
 * ============================================================
 */