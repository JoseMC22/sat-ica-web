<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Backup Configuration (spatie/laravel-backup)
    |--------------------------------------------------------------------------
    */

    'backup' => [
        'name' => env('APP_NAME', 'sat-ica'),

        'source' => [
            'files' => [
                'include' => [
                    base_path(),
                ],
                'exclude' => [
                    base_path('vendor'),
                    base_path('node_modules'),
                    base_path('storage/logs'),
                    base_path('storage/framework/cache'),
                    base_path('storage/framework/sessions'),
                    base_path('storage/framework/views'),
                    base_path('bootstrap/cache'),
                    base_path('.git'),
                    base_path('.github'),
                    base_path('tests'),
                    base_path('docker'),
                    base_path('*.log'),
                ],
                'follow_links' => false,
            ],

            'databases' => [
                'mysql',
            ],
        ],

        'destination' => [
            'disks' => [
                env('BACKUP_DISK', 's3'),
            ],
        ],

        'compression' => [
            'enabled' => env('BACKUP_COMPRESS', true),
            'algorithm' => 'gzip',
        ],

        'encryption' => [
            'enabled' => env('BACKUP_ENCRYPT', true),
            'key' => env('BACKUP_ENCRYPTION_KEY'),
        ],

        'temporary_directory' => storage_path('app/backup-temp'),
    ],

    'notifications' => [
        'notifications' => [
            \Spatie\Backup\Notifications\Notifications\BackupHasFailed::class => ['mail'],
            \Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFound::class => ['mail'],
            \Spatie\Backup\Notifications\Notifications\CleanupHasFailed::class => ['mail'],
            \Spatie\Backup\Notifications\Notifications\BackupWasSuccessful::class => ['mail'],
            \Spatie\Backup\Notifications\Notifications\HealthyBackupWasFound::class => ['mail'],
        ],

        'mail' => [
            'to' => explode(',', env('BACKUP_NOTIFICATION_EMAIL', 'alertas@sat-ica.gob.pe')),
            'from' => [
                'address' => env('MAIL_FROM_ADDRESS', 'alertas@sat-ica.gob.pe'),
                'name' => env('MAIL_FROM_NAME', 'SAT Ica Backup'),
            ],
        ],

        'slack' => [
            'webhook_url' => env('BACKUP_SLACK_WEBHOOK_URL'),
            'channel' => env('BACKUP_SLACK_CHANNEL', '#alerts'),
            'username' => 'SAT Ica Backup',
        ],
    ],

    'monitor_health' => [
        'enabled' => env('BACKUP_MONITOR_ENABLED', true),
        'health_check_url' => env('BACKUP_MONITOR_HEALTHCHECK_IO_URL'),
    ],

    'cleanup' => [
        'strategy' => \Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy::class,
        'default_strategy' => [
            'keep_all_backups_for_days' => 7,
            'keep_daily_backups_for_days' => 16,
            'keep_weekly_backups_for_weeks' => 8,
            'keep_monthly_backups_for_months' => 12,
            'keep_yearly_backups_for_years' => 3,
            'delete_oldest_backups_when_using_more_megabytes_than' => 5000,
        ],
    ],
];