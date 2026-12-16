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
        'activity' => [
            'driver' => 'local',
            'root' => storage_path('app/activity'),
            'throw' => true,
        ],

        'search-console' => [
            'driver' => 'local',
            'root' => storage_path('app/search-console'),
            'throw' => true,
        ],

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        // Mantener el nombre y las rutas relativas de las imágenes existentes.
        'public' => env('ERA_R2_ENABLED', false) ? [
            'driver' => 's3',
            'key' => env('ERA_R2_KEY'),
            'secret' => env('ERA_R2_SECRET'),
            'region' => 'auto',
            'bucket' => env('ERA_R2_BUCKET', 'erarealty-media'),
            'endpoint' => env('ERA_R2_ENDPOINT'),
            'url' => env('ERA_R2_URL'),
            'use_path_style_endpoint' => true,
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
            'throw' => true,
        ] : [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            /*
             * URL RELATIVA al host, no absoluta desde APP_URL.
             *
             * Con la absoluta, cualquier entorno cuyo host no coincida con
             * APP_URL sirve las imagenes desde un dominio que no resuelve y
             * salen todas rotas: pasa al abrir el sitio por 127.0.0.1, por
             * localhost o desde otro equipo de la red.
             *
             * Relativa funciona en los tres casos y en produccion sin tocar
             * nada. Si algun dia las imagenes van a un CDN, se pone aqui su
             * dominio a proposito.
             */
            'url' => '/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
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
