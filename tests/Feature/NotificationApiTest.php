<?php

namespace Tests\Feature;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\NotificationBatch;
use App\Models\NotificationOutboxMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_batch_notifications_and_outbox_messages(): void
    {
        $response = $this->postJson('/api/v1/notification-batches', [
            'channel' => 'sms',
            'priority' => 'marketing',
            'message' => 'June promo',
            'recipient_ids' => ['user-1', 'user-2'],
            'idempotency_key' => 'promo-june',
        ]);

        $response
            ->assertAccepted()
            ->assertJsonPath('data.channel', 'sms')
            ->assertJsonPath('data.priority', 'marketing')
            ->assertJsonPath('data.recipients_count', 2)
            ->assertJsonCount(2, 'data.notifications');

        $this->assertDatabaseCount(NotificationBatch::class, 1);
        $this->assertDatabaseCount(Notification::class, 2);
        $this->assertDatabaseCount(NotificationOutboxMessage::class, 2);
        $this->assertDatabaseHas(Notification::class, [
            'subscriber_id' => 'user-1',
            'status' => NotificationStatus::Queued->value,
        ]);
    }

    public function test_it_deduplicates_repeated_batch_request_by_idempotency_key(): void
    {
        $payload = [
            'channel' => 'email',
            'priority' => 'transactional',
            'message' => 'Route changed',
            'recipient_ids' => ['driver-1', 'driver-2'],
        ];

        $first = $this->postJson('/api/v1/notification-batches', $payload, [
            'Idempotency-Key' => 'route-change-42',
        ])->assertAccepted();

        $second = $this->postJson('/api/v1/notification-batches', $payload, [
            'Idempotency-Key' => 'route-change-42',
        ])->assertAccepted();

        $this->assertSame(
            $first->json('data.id'),
            $second->json('data.id'),
        );
        $this->assertDatabaseCount(NotificationBatch::class, 1);
        $this->assertDatabaseCount(Notification::class, 2);
        $this->assertDatabaseCount(NotificationOutboxMessage::class, 2);
    }

    public function test_it_rejects_idempotency_key_reuse_with_different_body(): void
    {
        $this->postJson('/api/v1/notification-batches', [
            'channel' => 'email',
            'priority' => 'transactional',
            'message' => 'Access code: 1111',
            'recipient_ids' => ['user-1'],
        ], [
            'Idempotency-Key' => 'access-code-user-1',
        ])->assertAccepted();

        $this->postJson('/api/v1/notification-batches', [
            'channel' => 'email',
            'priority' => 'transactional',
            'message' => 'Access code: 2222',
            'recipient_ids' => ['user-1'],
        ], [
            'Idempotency-Key' => 'access-code-user-1',
        ])->assertConflict();
    }
}
