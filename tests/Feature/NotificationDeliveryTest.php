<?php

namespace Tests\Feature;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\ProviderCall;
use App\Services\Notifications\CreateNotificationBatchService;
use App\Services\Notifications\NotificationDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class NotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_marks_notification_as_sent_and_delivered_after_provider_call(): void
    {
        $notification = $this->createNotification('user-1');

        $result = app(NotificationDeliveryService::class)->deliver($notification->id);

        $this->assertSame('delivered', $result->state);
        $this->assertDatabaseHas(Notification::class, [
            'id' => $notification->id,
            'status' => NotificationStatus::Delivered->value,
            'attempts' => 1,
        ]);
        $this->assertDatabaseHas(ProviderCall::class, [
            'notification_id' => $notification->id,
            'provider' => 'mock-sms',
            'status' => NotificationStatus::Delivered->value,
        ]);
        $this->assertSame(
            [NotificationStatus::Queued->value, NotificationStatus::Sent->value, NotificationStatus::Delivered->value],
            $notification->refresh()
                ->events()
                ->orderBy('id')
                ->get()
                ->map(fn ($event): string => $event->status->value)
                ->all(),
        );
    }

    public function test_it_retries_transient_provider_error_and_delivers_next_attempt(): void
    {
        $notification = $this->createNotification('transient-user-1');

        $first = app(NotificationDeliveryService::class)->deliver($notification->id);
        $second = app(NotificationDeliveryService::class)->deliver($notification->id);

        $this->assertSame('retry', $first->state);
        $this->assertSame('delivered', $second->state);
        $this->assertDatabaseHas(Notification::class, [
            'id' => $notification->id,
            'status' => NotificationStatus::Delivered->value,
            'attempts' => 2,
        ]);
        $this->assertDatabaseCount(ProviderCall::class, 2);
    }

    public function test_it_discards_permanent_provider_error(): void
    {
        $notification = $this->createNotification('invalid-user-1');

        $result = app(NotificationDeliveryService::class)->deliver($notification->id);

        $this->assertSame('discarded', $result->state);
        $this->assertDatabaseHas(Notification::class, [
            'id' => $notification->id,
            'status' => NotificationStatus::Discarded->value,
            'attempts' => 1,
        ]);
        $this->assertDatabaseHas(ProviderCall::class, [
            'notification_id' => $notification->id,
            'status' => NotificationStatus::Discarded->value,
        ]);
    }

    public function test_subscriber_history_endpoint_returns_current_status_and_events(): void
    {
        $notification = $this->createNotification('user-history');
        app(NotificationDeliveryService::class)->deliver($notification->id);

        $this->getJson('/api/v1/subscribers/user-history/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.status', NotificationStatus::Delivered->value)
            ->assertJsonPath('data.0.history.0.status', NotificationStatus::Queued->value)
            ->assertJsonPath('data.0.history.1.status', NotificationStatus::Sent->value)
            ->assertJsonPath('data.0.history.2.status', NotificationStatus::Delivered->value);
    }

    private function createNotification(string $subscriberId): Notification
    {
        $batch = app(CreateNotificationBatchService::class)->create([
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'Access code: 1234',
            'recipient_ids' => [$subscriberId],
            'idempotency_key' => 'batch-'.$subscriberId,
        ]);

        return $batch->notifications()->firstOrFail();
    }
}
