<?php

return [

    /*
    | URL prefix of the admin panel. Must be non-guessable and is never linked
    | from the public site. Rotate it by changing ADMIN_PATH (see README).
    */
    'path' => trim((string) env('ADMIN_PATH', 'panel-x7k2'), '/'),

    // Session cookie used only by the admin panel (SameSite=Strict, path-scoped).
    'session_cookie' => env('ADMIN_SESSION_COOKIE', 'mam_admin_session'),

    // Idle timeout in minutes.
    'idle_timeout' => (int) env('ADMIN_IDLE_TIMEOUT', 30),

    // Failed password/2FA attempts before the account is locked.
    'lockout_threshold' => (int) env('ADMIN_LOCKOUT_THRESHOLD', 10),

    // Minutes a password-verified (but not yet 2FA-verified) login stays pending.
    'pending_login_ttl' => 10,

    // Number of previous passwords that may not be reused.
    'password_history' => 5,

    // Number of single-use 2FA recovery codes.
    'recovery_codes' => 8,

    // Long-lived cookie used to recognise known devices for new-device alerts.
    'device_cookie' => env('ADMIN_DEVICE_COOKIE', 'mam_admin_device'),

    // Add "Disallow: /<admin path>" to robots.txt. Note: robots.txt is public,
    // so this discloses the path. X-Robots-Tag: noindex is always sent.
    'robots_disallow' => (bool) env('ADMIN_ROBOTS_DISALLOW', true),

    // First super-admin created by the seeder.
    'seed' => [
        'email' => env('ADMIN_SEED_EMAIL'),
        'name' => env('ADMIN_SEED_NAME', 'Super Admin'),
    ],

];
