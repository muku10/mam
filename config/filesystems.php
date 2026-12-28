<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            // Private disk: never served directly (no /storage/{path} route).
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // Uploaded site images, when UPLOADS_DISK=wasabi. Private: pages use signed links.
        'wasabi' => [
            'driver' => 's3',
            'key' => env('WASABI_ACCESS_KEY_ID'),
            'secret' => env('WASABI_SECRET_ACCESS_KEY'),
            'region' => env('WASABI_REGION', 'ap-southeast-1'),
            'bucket' => env('WASABI_BUCKET', 'schooldeeds-mam'),
            'endpoint' => 'https://s3.'.env('WASABI_REGION', 'ap-southeast-1').'.wasabisys.com',
            // One folder per environment: the CMS deletes images its own database
            // does not use, so a local copy must never share the live folder.
            'root' => env('WASABI_FOLDER') ?: env('APP_ENV', 'production'),
            'visibility' => 'private',
            // Uploads never change; a replaced design photo shows once its signed link changes (3 days at most).
            'options' => ['CacheControl' => 'public, max-age=31536000, immutable'],
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
            'throw' => false,
            'report' => true,
        ],

        // Resumes and admission documents, when DOCUMENTS_DISK=wasabi. Personal data:
        // never linked, only sent to signed-in admins through this website.
        'wasabi_documents' => [
            'driver' => 's3',
            'key' => env('WASABI_ACCESS_KEY_ID'),
            'secret' => env('WASABI_SECRET_ACCESS_KEY'),
            'region' => env('WASABI_REGION', 'ap-southeast-1'),
            'bucket' => env('WASABI_BUCKET', 'schooldeeds-mam'),
            'endpoint' => 'https://s3.'.env('WASABI_REGION', 'ap-southeast-1').'.wasabisys.com',
            'root' => (env('WASABI_FOLDER') ?: env('APP_ENV', 'production')).'/documents',
            'visibility' => 'private',
            'options' => ['CacheControl' => 'private, no-store'],
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
            'throw' => false,
            'report' => true,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
