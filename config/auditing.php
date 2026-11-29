<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Auditing Configuration
    |--------------------------------------------------------------------------
    */

    'enabled' => env('AUDITING_ENABLED', true),

    'strict' => true,

    'user_resolver' => \App\Models\User::class,

    'auditable_type' => 'auditable_type',
    'auditable_id' => 'auditable_id',
    'user_id' => 'user_id',
    'user_type' => 'user_type',
    'tags' => 'tags',

    'timestamps' => true,
    'soft_deletes' => true,

    'serialize' => true,
    'serialize_array' => false,

    'exclude_guarded' => true,

    /*
    |--------------------------------------------------------------------------
    | Fields to exclude from auditing
    |--------------------------------------------------------------------------
    */
    'exclude' => [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'email_verified_at',
    ],

    'include' => [],

    'threshold' => 0,

    'drivers' => [
        'database' => [
            'table' => 'audits',
            'connection' => 'mysql',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom transformers
    |--------------------------------------------------------------------------
    */
    'transformers' => [
        \App\Models\Article::class => \App\AuditTransformers\ArticleAuditTransformer::class,
    ],
];