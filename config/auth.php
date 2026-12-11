<?php

use App\Models\Admin;

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
|
| The public site has NO authentication. The only authenticated area is the
| admin panel, served by the "admin" guard below. Laravel's framework
| defaults (the "web" guard, "users" provider and password broker) are
| removed at boot in AppServiceProvider::register() so that no other guard
| can be used by accident.
|
| There is no password reset broker: a super-admin creates and resets admin
| accounts from the panel.
|
*/

return [

    'defaults' => [
        'guard' => 'admin',
        'passwords' => null,
    ],

    'guards' => [
        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
    ],

    'providers' => [
        'admins' => [
            'driver' => 'eloquent',
            'model' => Admin::class,
        ],
    ],

    'passwords' => [],

    // Seconds a password confirmation stays valid before sensitive actions.
    'password_timeout' => (int) env('ADMIN_PASSWORD_CONFIRM_TIMEOUT', 900),

];
