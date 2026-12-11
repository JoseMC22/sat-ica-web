<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Rate Limiter Configuration
    |--------------------------------------------------------------------------
    |
    | Define rate limiting rules for different parts of the application.
    | Each rule has a limit (requests) and decay (minutes).
    |
    */

    'login' => [
        'limit'   => env('RATE_LIMIT_LOGIN', 5),
        'decay'   => 1,
        'message' => 'Demasiados intentos de login. Intente en 1 minuto.',
        'prefix'  => 'login',
    ],

    'admin' => [
        'limit'   => env('RATE_LIMIT_ADMIN', 30),
        'decay'   => 1,
        'message' => 'Demasiadas solicitudes al panel de administración.',
        'prefix'  => 'admin',
    ],

    'api' => [
        'limit'   => env('RATE_LIMIT_API', 60),
        'decay'   => 1,
        'message' => 'Límite de API excedido.',
        'prefix'  => 'api',
    ],

    // Public debt consultation: every submission costs one call to the BiPay
    // service, and a seven-character code plus the contributor name is cheap to
    // enumerate, so this limit is deliberately tight.
    'deudas' => [
        'limit'   => env('RATE_LIMIT_DEUDAS', 10),
        'decay'   => 1,
        'message' => 'Hiciste demasiadas consultas seguidas. Esperá un minuto y volvé a intentar.',
        'prefix'  => 'deudas',
    ],

    'public' => [
        'limit'   => env('RATE_LIMIT_PUBLIC', 120),
        'decay'   => 1,
        'message' => 'Demasiadas solicitudes. Intente más tarde.',
        'prefix'  => 'public',
    ],

    'password_reset' => [
        'limit'   => env('RATE_LIMIT_PASSWORD_RESET', 3),
        'decay'   => 60,
        'message' => 'Demasiadas solicitudes de restablecimiento. Intente en 1 hora.',
        'prefix'  => 'password_reset',
    ],

    'two_factor' => [
        'limit'   => 5,
        'decay'   => 5,
        'message' => 'Demasiados códigos 2FA incorrectos. Intente en 5 minutos.',
        'prefix'  => 'two_factor',
    ],

    /*
    | Banner click tracking (S8): unauthenticated but bounded, so a script
    | cannot inflate the anonymized click counter. Keyed in the cache only for
    | the duration of the window; no click data is ever attributed to an IP.
    */
    'banner_click' => [
        'limit'   => env('RATE_LIMIT_BANNER_CLICK', 30),
        'decay'   => 1,
        'message' => 'Demasiadas solicitudes. Intente más tarde.',
        'prefix'  => 'banner_click',
    ],

    'contact_form' => [
        'limit'   => 3,
        'decay'   => 60,
        'message' => 'Demasiados envíos de formulario. Intente en 1 hora.',
        'prefix'  => 'contact',
    ],
];
