<?php

return [
    'backup' => [
        'name' => 'backup',
        'source' => [
            'files' => [
                'include' => [storage_path('app/public'), storage_path('app/private/catalog-pdfs')],
                'exclude' => [],
                'relative_path' => realpath(storage_path('app')) ?: storage_path('app'),
            ],
            'databases' => [env('DB_CONNECTION', 'mysql')],
        ],
        'destination' => ['disks' => ['local']],
        'temporary_directory' => storage_path('app/private/.backup-temp'),
        'verify_backup' => true,
    ],
];
