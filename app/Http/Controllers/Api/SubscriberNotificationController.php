<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;

final class SubscriberNotificationController extends Controller
{
    public function index(string $subscriberId): JsonResponse
    {
        $notifications = Notification::query()
            ->with(['events' => fn ($query) => $query->orderBy('created_at')])
            ->where('subscriber_id', $subscriberId)
            ->latest()
            ->get();

        return response()->json([
            'data' => $notifications->map(fn (Notification $notification): array => [
                'id' => $notification->id,
                'batch_id' => $notification->batch_id,
                'subscriber_id' => $notification->subscriber_id,
                'channel' => $notification->channel->value,
                'priority' => $notification->priority->value,
                'message' => $notification->message,
                'status' => $notification->status->value,
                'attempts' => $notification->attempts,
                'last_error' => $notification->last_error,
                'sent_at' => $notification->sent_at?->toISOString(),
                'delivered_at' => $notification->delivered_at?->toISOString(),
                'discarded_at' => $notification->discarded_at?->toISOString(),
                'history' => $notification->events->map(fn ($event): array => [
                    'status' => $event->status->value,
                    'meta' => $event->meta,
                    'created_at' => $event->created_at->toISOString(),
                ])->values()->all(),
            ])->values()->all(),
        ]);
    }
}
