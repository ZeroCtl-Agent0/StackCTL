-- ============================================================
-- StackCTL Framework - Database Schema
-- ============================================================
-- This file contains the base authentication tables required
-- for a standard StackCTL installation.
--
-- These tables are intentionally minimal but expandable.
-- Features such as email verification and OTP are supported
-- but disabled by default via config.
--
-- Tables Included:
--   - users
--   - password_resets
--   - email_verifications
--
-- Notes:
--   - All timestamps use DATETIME for compatibility
--   - No foreign keys enforced (by design for portability)
--   - All features controlled via /config/auth.php
-- ============================================================


-- ============================================================
-- USERS TABLE
-- ============================================================
-- Stores all application users.
-- This is the core authentication table.
--
-- Features supported:
--   - Email/password authentication
--   - Optional email verification
--   - Optional OTP (2FA)
--   - Login tracking
--
-- Extend this table as needed per project.
-- ============================================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- User identity
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,

    -- Access level control (optional)
    role VARCHAR(20) DEFAULT 'user',

    -- Authentication
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,

    -- Remember Me (disabled by default)
    remember_token VARCHAR(255) NULL,
    remember_token_expires_at DATETIME NULL,

    -- Email verification (NULL = not verified)
    email_verified_at DATETIME NULL,

    -- OTP (2FA) support (disabled by default)
    otp_enabled TINYINT(1) DEFAULT 0,
    otp_secret VARCHAR(255) NULL,

    -- Tracking
    last_login DATETIME NULL,

    -- Timestamps
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- INDEXES
    INDEX (email),
    INDEX (remember_token)
);


-- ============================================================
-- PASSWORD RESETS TABLE
-- ============================================================
-- Stores temporary tokens for password reset requests.
--
-- Flow:
--   1. User requests reset
--   2. Token is generated and stored here
--   3. Token is emailed to user
--   4. Token is verified before allowing password change
--
-- Notes:
--   - Tokens should expire (see expires_at)
--   - Cleanup of expired tokens is recommended (cron job)
-- ============================================================
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE password_resets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,

    expires_at DATETIME NOT NULL,

    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    -- INDEXES
    INDEX (token)
);


-- ============================================================
-- EMAIL VERIFICATIONS TABLE
-- ============================================================
-- Stores tokens for verifying a user's email address.
--
-- Used only if:
--   config('auth.verify_email') = true
--
-- Flow:
--   1. User registers
--   2. Token is generated and stored here
--   3. Verification link is emailed
--   4. Token is validated and email_verified_at is set
--
-- Notes:
--   - Tokens should expire
--   - Can be cleaned up periodically
-- ============================================================
DROP TABLE IF EXISTS `email_verifications`;
CREATE TABLE email_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    user_id BIGINT UNSIGNED NOT NULL,
    token VARCHAR(255) NOT NULL,

    expires_at DATETIME NOT NULL,

    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    -- INDEXES
    INDEX (token)
);


-- ============================================================
-- EXTENDING STACKCTL
-- ============================================================
-- Additional tables should be added based on project needs.
--
-- Common additions:
--   - user_profiles (extended user data, avatars, preferences)
--   - activity_logs (audit trails)
--   - api_tokens (for API authentication)
--   - sessions (if moving to DB session handling)
--
-- Keep core schema minimal. Extend per application.
-- ============================================================