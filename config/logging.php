<?php

declare(strict_types=1);

use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Processor\PsrLogMessageProcessor;
use Monolog\Processor\WebProcessor;

return [
    'default' => env('LOG_CHANNEL', 'stack'),

    'channels' => [
        'stack' => [
            'driver'            => 'stack',
            'channels'          => explode(',', env('LOG_STACK', 'single,security,audit')),
            'ignore_exceptions' => false,
        ],

        'single' => [
            'driver'               => 'daily',
            'path'                 => storage_path('logs/laravel.log'),
            'level'                => env('LOG_LEVEL', 'debug'),
            'days'                 => (int) env('LOG_MAX_FILES', 30),
            'permission'           => 0640,
            'replace_placeholders' => true,
        ],

        'security' => [
            'driver'         => 'daily',
            'path'           => storage_path('logs/security.log'),
            'level'          => 'warning',
            'days'           => 90,
            'permission'     => 0640,
            'formatter'      => JsonFormatter::class,
            'formatter_with' => [
                'date_format'           => 'c',
                'json_encoding_options' => JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            ],
            'processors' => [
                PsrLogMessageProcessor::class,
                WebProcessor::class,
            ],
        ],

        'audit' => [
            'driver'         => 'daily',
            'path'           => storage_path('logs/audit.log'),
            'level'          => 'info',
            'days'           => 365,
            'permission'     => 0640,
            'formatter'      => JsonFormatter::class,
            'formatter_with' => [
                'date_format'           => 'c',
                'json_encoding_options' => JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            ],
        ],

        'backup' => [
            'driver'     => 'daily',
            'path'       => storage_path('logs/backup.log'),
            'level'      => 'info',
            'days'       => 90,
            'permission' => 0640,
        ],

        'slack' => [
            'driver'   => 'slack',
            'url'      => env('LOG_SLACK_WEBHOOK_URL'),
            'username' => 'SAT Ica Logs',
            'emoji'    => ':sat:',
            'level'    => 'critical',
        ],

        'stderr' => [
            'driver'    => 'monolog',
            'handler'   => StreamHandler::class,
            'formatter' => env('LOG_STDERR_FORMATTER'),
            'with'      => [
                'stream' => 'php://stderr',
            ],
        ],

        'syslog' => [
            'driver'   => 'syslog',
            'level'    => env('LOG_LEVEL', 'debug'),
            'facility' => LOG_USER,
        ],

        'errorlog' => [
            'driver' => 'errorlog',
            'level'  => env('LOG_LEVEL', 'debug'),
        ],

        'null' => [
            'driver'  => 'monolog',
            'handler' => NullHandler::class,
        ],

        'emergency' => [
            'path' => storage_path('logs/laravel.log'),
        ],
    ],
];
