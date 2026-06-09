<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use App\Exceptions\IdempotencyConflictException;
use App\Models\Notification;
use App\Models\NotificationBatch;
use App\Models\NotificationOutboxMessage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final readonly class CreateNotificationBatchService
{
    public function __construct(
        private NotificationStatusRecorder $statusRecorder,
    ) {
    }

    public function create(array $data, ?string $headerIdempotencyKey = null): NotificationBatch
    {
        $channel = NotificationChannel::from($data['channel']);
        $priority = NotificationPriority::from($data['priority']);
        $recipients = array_values($data['recipient_ids']);
        $requestHash = $this->requestHash($channel, $priority, $data['message'], $recipients);
        $idempotencyKey = $data['idempotency_key'] ?? $headerIdempotencyKey ?? $requestHash;
        $cacheKey = 'notification-batch:idempotency:'.$idempotencyKey;

        if ($cachedBatchId = Cache::get($cacheKey)) {
            $batch = NotificationBatch::query()->find($cachedBatchId);

            if ($batch !== null) {
                $this->ensureSameRequest($batch, $requestHash);

                return $batch->load('notifications');
            }
        }

        if ($batch = NotificationBatch::query()->where('idempotency_key', $idempotencyKey)->first()) {
            $this->ensureSameRequest($batch, $requestHash);
            Cache::put($cacheKey, $batch->id, config('notifications.idempotency_ttl'));

            return $batch->load('notifications');
        }

        $batch = DB::transaction(function () use ($channel, $priority, $data, $recipients, $requestHash, $idempotencyKey): NotificationBatch {
            $batch = NotificationBatch::query()->create([
                'idempotency_key' => $idempotencyKey,
                'request_hash' => $requestHash,
                'channel' => $channel,
                'priority' => $priority,
                'message' => $data['message'],
                'recipients_count' => count($recipients),
            ]);

            foreach ($recipients as $subscriberId) {
                $notification = Notification::query()->create([
                    'batch_id' => $batch->id,
                    'subscriber_id' => $subscriberId,
                    'channel' => $channel,
                    'priority' => $priority,
                    'message' => $data['message'],
                    'status' => NotificationStatus::Queued,
                ]);

                $this->statusRecorder->record($notification, NotificationStatus::Queued, [
                    'batch_id' => $batch->id,
                ]);

                NotificationOutboxMessage::query()->create([
                    'notification_id' => $notification->id,
                    'exchange' => config('notifications.rabbitmq.exchange'),
                    'routing_key' => $priority->routingKey(),
                    'payload' => [
                        'notification_id' => $notification->id,
                        'batch_id' => $batch->id,
                    ],
                ]);
            }

            return $batch;
        });

        Cache::put($cacheKey, $batch->id, config('notifications.idempotency_ttl'));

        return $batch->load('notifications');
    }

    private function requestHash(
        NotificationChannel $channel,
        NotificationPriority $priority,
        string $message,
        array $recipients,
    ): string {
        $normalizedRecipients = $recipients;
        sort($normalizedRecipients, SORT_STRING);

        return hash('sha256', json_encode([
            'channel' => $channel->value,
            'priority' => $priority->value,
            'message' => $message,
            'recipient_ids' => $normalizedRecipients,
        ], JSON_THROW_ON_ERROR));
    }

    private function ensureSameRequest(NotificationBatch $batch, string $requestHash): void
    {
        if ($batch->request_hash !== $requestHash) {
            throw new IdempotencyConflictException('The same idempotency key was used with another request body.');
        }
    }
}
