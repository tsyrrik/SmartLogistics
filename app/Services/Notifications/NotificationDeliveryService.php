<?php

namespace App\Services\Notifications;

use App\Enums\NotificationStatus;
use App\Exceptions\PermanentDeliveryException;
use App\Exceptions\TransientDeliveryException;
use App\Models\Notification;
use App\Models\ProviderCall;
use App\Services\Notifications\Providers\NotificationProviderManager;
use Illuminate\Support\Facades\Cache;

final readonly class NotificationDeliveryService
{
    public function __construct(
        private NotificationProviderManager $providerManager,
        private NotificationStatusRecorder $statusRecorder,
    ) {}

    public function deliver(string $notificationId): DeliveryResult
    {
        return Cache::lock('notification:delivery:'.$notificationId, 30)
            ->block(5, fn (): DeliveryResult => $this->deliverLocked($notificationId));
    }

    private function deliverLocked(string $notificationId): DeliveryResult
    {
        $notification = Notification::query()->findOrFail($notificationId);

        if ($notification->status->isTerminal()) {
            return DeliveryResult::skipped();
        }

        $attempt = $notification->attempts + 1;
        $notification->forceFill([
            'attempts' => $attempt,
            'last_error' => null,
        ])->save();

        try {
            $result = $this->providerManager
                ->forChannel($notification->channel)
                ->send($notification, $attempt);

            ProviderCall::query()->create([
                'notification_id' => $notification->id,
                'provider' => $result->provider,
                'channel' => $notification->channel->value,
                'subscriber_id' => $notification->subscriber_id,
                'attempt' => $attempt,
                'status' => NotificationStatus::Delivered->value,
                'provider_message_id' => $result->providerMessageId,
            ]);

            $this->markSent($notification, $result->providerMessageId);
            $this->markDelivered($notification);

            return DeliveryResult::delivered();
        } catch (PermanentDeliveryException $exception) {
            ProviderCall::query()->create([
                'notification_id' => $notification->id,
                'provider' => 'mock-'.$notification->channel->value,
                'channel' => $notification->channel->value,
                'subscriber_id' => $notification->subscriber_id,
                'attempt' => $attempt,
                'status' => NotificationStatus::Discarded->value,
                'error' => $exception->getMessage(),
            ]);

            $this->markDiscarded($notification, $exception->getMessage());

            return DeliveryResult::discarded($exception->getMessage());
        } catch (TransientDeliveryException $exception) {
            ProviderCall::query()->create([
                'notification_id' => $notification->id,
                'provider' => 'mock-'.$notification->channel->value,
                'channel' => $notification->channel->value,
                'subscriber_id' => $notification->subscriber_id,
                'attempt' => $attempt,
                'status' => 'temporary_failed',
                'error' => $exception->getMessage(),
            ]);

            if ($attempt >= config('notifications.max_attempts')) {
                $this->markDiscarded($notification, $exception->getMessage());

                return DeliveryResult::discarded($exception->getMessage());
            }

            $notification->forceFill([
                'status' => NotificationStatus::Queued,
                'last_error' => $exception->getMessage(),
            ])->save();

            return DeliveryResult::retry($exception->getMessage());
        }
    }

    private function markSent(Notification $notification, string $providerMessageId): void
    {
        $notification->forceFill([
            'status' => NotificationStatus::Sent,
            'provider_message_id' => $providerMessageId,
            'sent_at' => now(),
            'last_error' => null,
        ])->save();

        $this->statusRecorder->record($notification, NotificationStatus::Sent, [
            'provider_message_id' => $providerMessageId,
            'attempt' => $notification->attempts,
        ]);
    }

    private function markDelivered(Notification $notification): void
    {
        $notification->forceFill([
            'status' => NotificationStatus::Delivered,
            'delivered_at' => now(),
        ])->save();

        $this->statusRecorder->record($notification, NotificationStatus::Delivered, [
            'provider_message_id' => $notification->provider_message_id,
            'attempt' => $notification->attempts,
        ]);
    }

    private function markDiscarded(Notification $notification, string $reason): void
    {
        $notification->forceFill([
            'status' => NotificationStatus::Discarded,
            'last_error' => $reason,
            'discarded_at' => now(),
        ])->save();

        $this->statusRecorder->record($notification, NotificationStatus::Discarded, [
            'reason' => $reason,
            'attempt' => $notification->attempts,
        ]);
    }
}
