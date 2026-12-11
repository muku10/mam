<?php

/*
| CORS is locked down: the site exposes no API, so no path receives CORS
| headers. If a path is ever added here, only the application's own origin
| is allowed.
*/

return [

    'paths' => [],

    'allowed_methods' => ['GET', 'POST'],

    'allowed_origins' => [rtrim((string) env('APP_URL', 'http://localhost'), '/')],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'X-Requested-With', 'X-CSRF-TOKEN'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
