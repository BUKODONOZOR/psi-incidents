<?php

// ============================================================
// CONFIG MAIL — MAPEADA pero NO funcional por defecto.
// Para activar el envío real, configure las variables MAIL_*
// en su .env y cambie MAIL_MAILER a 'smtp'.
// ============================================================
return [
    'default' => env('MAIL_MAILER', 'log'),
    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],
        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],
        'array' => ['transport' => 'array'],
        'failover' => ['transport' => 'failover', 'mailers' => ['smtp', 'log']],
        'roundrobin' => ['transport' => 'roundrobin', 'mailers' => ['smtp', 'log']],
    ],
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'no-reply@psicol.co'),
        'name'    => env('MAIL_FROM_NAME', 'Psicol Incidents'),
    ],
];
