<?php

$router->get('/', 'HomeController@index');


//AUTHENTICATION ROUTES
/* registration */
$router->get('/register', 'AuthController@showRegister');
$router->post('/register', 'AuthController@register');

/* Login / Logout Handler */
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/logout', 'AuthController@logout');
$router->get('/verify', 'AuthController@verifyEmail');

/* Forgot/Reset Handler */
$router->get('/forgot', 'AuthController@showForgot');
$router->post('/forgot', 'AuthController@sendReset');
$router->get('/reset', 'AuthController@showReset');
$router->post('/reset', 'AuthController@resetPassword');

/* Logged In User - Required Pages: */
$router->middleware('auth', function () {
    if (!is_auth()) {
        header('Location: /login');
        exit;
    }
});

$router->group('auth', function ($router) {

    $router->get('/dashboard', 'DashboardController@index');

    $router->get('/profile', 'ProfileController@index');
    $router->post('/profile', 'ProfileController@update');

    $router->post('/profile/password', 'ProfileController@updatePassword');

});


// [STACKCTL_ROUTES]
$router->get('/privatepage', 'PrivatepageController@index')->middleware('auth');







