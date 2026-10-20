<?php
return [
    'debug'    => true,                                   // false en producción
    'timezone' => 'America/Mexico_City',
    'db_path'  => __DIR__ . '/data/sitio.sqlite',
    'sitio'    => [
        'nombre' => 'AFM Contadores',
    ],
    'smtp' => [
        'host' => 'localhost',
        'port' => 465,
        'user' => '',
        'pass' => '',
        'from' => '',
        'to'   => '',
    ],
];