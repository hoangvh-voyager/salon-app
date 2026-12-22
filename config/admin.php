<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public registration
    |--------------------------------------------------------------------------
    |
    | An admin panel usually has no public sign up: admins create accounts
    | from the Users page. Set ADMIN_REGISTRATION=true to turn the
    | register page back on. New sign ups get the default role below.
    |
    */

    'registration' => (bool) env('ADMIN_REGISTRATION', false),

    'default_role' => env('ADMIN_DEFAULT_ROLE', 'user'),

    /*
    |--------------------------------------------------------------------------
    | First super admin
    |--------------------------------------------------------------------------
    |
    | Used by `php artisan db:seed`. Change the password right after the
    | first login, or set these values in .env before seeding.
    |
    */

    'seed' => [
        'name' => env('ADMIN_NAME', 'Super Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo data on a production server
    |--------------------------------------------------------------------------
    |
    | DemoSeeder makes accounts whose password is written in this public
    | repo. On a server with APP_ENV=production it refuses to run unless
    | ADMIN_DEMO_DATA=true, which only a staging server should set.
    |
    */

    'demo_data' => (bool) env('ADMIN_DEMO_DATA', false),

    'per_page' => 10,

];
