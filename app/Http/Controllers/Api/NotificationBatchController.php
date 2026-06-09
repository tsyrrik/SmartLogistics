<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\IdempotencyConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNotificationBatchRequest;
use App\Services\Notifications\CreateNotificationBatchService;
use Illuminate\Http\JsonResponse;

final class NotificationBatchController extends Controller
{
    public function store(
        StoreNotificationBatchRequest $request,
        CreateNotificationBatchService $service,
    ): JsonResponse {
        try {
            $batch = $service->create(
                $request->validated(),
                $request->header('Idempotency-Key'),
            );
        } catch (IdempotencyConflictException $idempotencyConflictException) {
            return response()->json([
                'message' => $idempotencyConflictException->getMessage(),
            ], 409);
        }

        return response()->json([
            'data' => [
                'id' => $batch->id,
                'channel' => $batch->channel->value,
                'priority' => $batch->priority->value,
                'recipients_count' => $batch->recipients_count,
                'notifications' => $batch->notifications->map(fn ($notification): array => [
                    'id' => $notification->id,
                    'subscriber_id' => $notification->subscriber_id,
                    'status' => $notification->status->value,
                ])->values()->all(),
            ],
        ], 202);
    }
}
