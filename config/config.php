<?php

declare(strict_types=1);

return [
    // Ajusta estos valores según tu MySQL (phpMyAdmin).
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'app_envio_deuda',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],

    // Carpeta donde se guardan imágenes subidas/pegadas (relativa a este proyecto).
    'uploads_dir' => __DIR__ . '/../uploads',
    'uploads_public_path' => 'uploads',
];

