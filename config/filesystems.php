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
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        /*
         * Disk foto menu (UC-02, keputusan K-03).
         * Lokal: disk `local` berbasis storage/app/public.
         * Produksi: disk `azure` berbasis Azure Blob Storage (S3 protocol).
         */
        'menu_image' => match (strtolower(env('MENU_IMAGE_DISK', 'local'))) {
            'azure' => [
                'driver' => 's3',
                'key' => env('AZURE_STORAGE_NAME'),
                'secret' => env('AZURE_STORAGE_KEY'),
                'region' => env('AZURE_STORAGE_REGION', 'southeastasia'),
                'bucket' => env('AZURE_STORAGE_CONTAINER', 'menu-images'),
                'endpoint' => env('AZURE_STORAGE_NAME')
                    ? sprintf('https://%s.blob.core.windows.net', env('AZURE_STORAGE_NAME'))
                    : null,
                'use_path_style_endpoint' => true,
                'url' => env('AZURE_STORAGE_NAME')
                    ? sprintf('https://%s.blob.core.windows.net/%s', env('AZURE_STORAGE_NAME'), env('AZURE_STORAGE_CONTAINER', 'menu-images'))
                    : null,
                'visibility' => 'public',
                'throw' => true,
                'report' => false,
            ],
            default => [
                'driver' => 'local',
                'root' => storage_path('app/public'),
                'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
                'visibility' => 'public',
                'throw' => true,
                'report' => false,
            ],
        },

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
