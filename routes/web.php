<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'service' => 'notification-service',
    'status' => 'ok',
    'docs' => url('/openapi.yaml'),
    'api' => [
        'create_batch' => url('/api/v1/notification-batches'),
        'subscriber_history' => url('/api/v1/subscribers/{subscriberId}/notifications'),
    ],
]));
