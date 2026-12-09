<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | First administrative account (deploy bootstrap)
    |--------------------------------------------------------------------------
    |
    | Values `php artisan admin:create` falls back to when the flags are not
    | passed. The password never lives in git: it arrives from the deploy
    | environment and is stored only as a bcrypt hash. Read through config
    | (not env) so the command keeps working with a cached configuration.
    |
    */

    'admin' => [
        'email'    => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
        'name'     => env('ADMIN_NAME'),
        'role'     => env('ADMIN_ROLE'),
    ],

];
