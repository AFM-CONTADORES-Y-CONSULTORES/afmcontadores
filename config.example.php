<?php
return [
    'debug'    => true,                                   // false en producción
    'timezone' => 'America/Mexico_City',
    'db_path'  => __DIR__ . '/data/sitio.sqlite',
    'sitio'    => [
        'nombre' => 'AFM Contadores',
    ],
    'login' => [
	    'driver'      => 'auto',
	    'max_cuenta'  => 5,
	    'max_ip'      => 5,
	    'ventana_seg' => 900,
	    'bloqueo_seg' => 900,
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
