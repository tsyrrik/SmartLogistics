<?php

declare(strict_types=1);

use App\Http\Controllers\Api\NotificationBatchController;
use App\Http\Controllers\Api\SubscriberNotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/notification-batches', [NotificationBatchController::class, 'store']);
    Route::get('/subscribers/{subscriberId}/notifications', [SubscriberNotificationController::class, 'index']);
});
