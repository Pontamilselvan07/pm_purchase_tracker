<?php

return [
    'app' => [
        'name' => 'Purchase Tracker',
        'base_url' => '',
        'debug' => true,
    ],

    'database' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'dbname' => 'purchase_tracker',
        'username' => 'root',
        'password' => 'T@mil007',
        'charset' => 'utf8mb4',
    ],

    'paths' => [
        'pdf_storage' => __DIR__ . '/../storage/pdfs',
        'pdf_temp' => __DIR__ . '/../storage/tmp',
    ],

    'session' => [
        'name' => 'purchase_tracker_session',
        'lifetime' => 7200, // 2 hours
    ],
];