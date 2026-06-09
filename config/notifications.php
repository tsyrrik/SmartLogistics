<?php

declare(strict_types=1);

return [
    'idempotency_ttl' => (int) env('NOTIFICATION_IDEMPOTENCY_TTL', 86400),
    'max_attempts' => (int) env('NOTIFICATION_MAX_ATTEMPTS', 3),
    'rabbitmq_tests_enabled' => (bool) env('RUN_RABBITMQ_TESTS', false),

    'rabbitmq' => [
        'host' => env('RABBITMQ_HOST', '127.0.0.1'),
        'port' => (int) env('RABBITMQ_PORT', 5672),
        'user' => env('RABBITMQ_USER', 'guest'),
        'password' => env('RABBITMQ_PASSWORD', 'guest'),
        'vhost' => env('RABBITMQ_VHOST', '/'),
        'exchange' => env('RABBITMQ_EXCHANGE', 'notifications.exchange'),
        'retry_delay_ms' => (int) env('RABBITMQ_RETRY_DELAY_MS', 5000),
        'queues' => [
            'high' => env('RABBITMQ_HIGH_QUEUE', 'notifications.high'),
            'normal' => env('RABBITMQ_NORMAL_QUEUE', 'notifications.normal'),
            'retry_high' => env('RABBITMQ_RETRY_HIGH_QUEUE', 'notifications.retry.high'),
            'retry_normal' => env('RABBITMQ_RETRY_NORMAL_QUEUE', 'notifications.retry.normal'),
        ],
    ],
];
