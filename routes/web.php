<?php

/**
 * ============================================================
 * StackCTL — Route Definitions
 * ============================================================
 *
 * File: /routes/web.php
 *
 * Define all application routes here.
 *
 * ── PATTERNS ────────────────────────────────────────────────
 *
 * Basic route:
 *   $router->get('/page', 'Controller@method');
 *
 * With middleware:
 *   $router->get('/page', 'Controller@method')->middleware('auth');
 *
 * With multiple middleware:
 *   $router->get('/page', 'Controller@method')
 *          ->middleware(['auth', 'role:admin']);
 *
 * Named route (use route() helper in views):
 *   $router->get('/dashboard', 'DashboardController@index')
 *          ->name('dashboard');
 *
 * Group (shared middleware):
 *   $router->group(['middleware' => 'auth'], function($router) {
 *       $router->get('/dashboard', 'DashboardController@index');
 *   });
 *
 * Group (prefix + middleware):
 *   $router->group(['prefix' => '/admin', 'middleware' => 'role:admin'], function($router) {
 *       $router->get('/users', 'AdminController@users'); // → /admin/users
 *   });
 *
 * Custom middleware (define once, use anywhere):
 *   $router->define('subscribed', function() {
 *       if (!user('is_subscribed')) redirect('/upgrade');
 *   });
 *
 * ── BUILT-IN MIDDLEWARE ──────────────────────────────────────
 *
 *   auth              Must be logged in
 *   guest             Must NOT be logged in
 *   role:admin        Must have role — supports multiple: role:admin,editor
 *   can:edit,article  Must pass can() check
 *
 * ── NOTES ───────────────────────────────────────────────────
 *
 *   - Static routes always match before dynamic ones
 *   - Route params use {name} syntax: /articles/{id}
 *   - POST forms can use PUT/DELETE via hidden _method field
 *   - Add new resource routes inside the auth group below
 *
 * ============================================================
 */


// ============================================================
// PUBLIC ROUTES
// No middleware — accessible to everyone
// ============================================================

$router->get('/', 'HomeController@index');


// ============================================================
// GUEST ROUTES
// Only accessible when NOT logged in
// Redirects to /dashboard if already authenticated
// ============================================================

$router->group(['middleware' => 'guest'], function ($router) {

    // Registration
    $router->get('/register',  'AuthController@showRegister');
    $router->post('/register', 'AuthController@register');

    // Login
    $router->get('/login',  'AuthController@showLogin');
    $router->post('/login', 'AuthController@login');

    // Password reset
    $router->get('/forgot',  'AuthController@showForgot');
    $router->post('/forgot', 'AuthController@sendReset');
    $router->get('/reset',   'AuthController@showReset');
    $router->post('/reset',  'AuthController@resetPassword');

});


// ============================================================
// MIXED AUTH ROUTES
// Accessible to everyone, but auth-aware
// ============================================================

// Email verification (token in URL — no session needed)
$router->get('/verify', 'AuthController@verifyEmail');

// Logout (always available to logged-in users)
$router->get('/logout', 'AuthController@logout');

// OTP (login verification) --------------------------------
$router->get('/otp', 'AuthController@showOtp');
$router->post('/otp', 'AuthController@verifyOtp');
# MFA User Configuration
$router->group(['middleware' => 'auth'], function ($router) {
    $router->post('/profile/mfa/enable', 'ProfileController@enableMfa');
    $router->post('/profile/mfa/verify', 'ProfileController@verifyMfa');
    $router->post('/profile/mfa/disable', 'ProfileController@disableMfa');
});
// OTP (login verification) --------------------------------


// ============================================================
// AUTHENTICATED ROUTES
// All routes below require the user to be logged in
// ============================================================

$router->group(['middleware' => 'auth'], function ($router) {

    // ── Core ──────────────────────────────────────────────
    $router->get('/dashboard', 'DashboardController@index')->name('dashboard');

    // ── Profile ───────────────────────────────────────────
    $router->get('/profile',           'ProfileController@index');
    $router->post('/profile',          'ProfileController@update');
    $router->post('/profile/password', 'ProfileController@updatePassword');

    // ── Admin (role-protected) ────────────────────────────
    // Uncomment and expand as needed
    // $router->group(['prefix' => '/admin', 'middleware' => 'role:admin'], function ($router) {
    //     $router->get('/users', 'AdminController@users')->name('admin.users');
    // });


    // ── ADD YOUR RESOURCE ROUTES BELOW ────────────────────
    // Example (generated by: php stack create:resource articles):
    //
    // $router->get('/articles',              'ArticlesController@index');
    // $router->get('/articles/form',         'ArticlesController@form');
    // $router->get('/articles/form/{id}',    'ArticlesController@form');
    // $router->post('/articles/save',        'ArticlesController@save');
    // $router->post('/articles/delete/{id}', 'ArticlesController@delete');

    // [STACKCTL_ROUTES]

});