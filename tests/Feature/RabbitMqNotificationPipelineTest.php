<?php

namespace Tests\Feature;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\ProviderCall;
use App\Services\Notifications\RabbitMqConnectionFactory;
use App\Services\Notifications\RabbitMqTopology;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RabbitMqNotificationPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_consumes_transactional_notifications_before_marketing_notifications(): void
    {
        $this->skipWhenBrokerTestsDisabled();
        $this->purgeRabbitQueues();

        $this->postJson('/api/v1/notification-batches', [
            'channel' => 'sms',
            'priority' => 'marketing',
            'message' => 'Promo',
            'recipient_ids' => ['promo-user'],
            'idempotency_key' => 'rabbit-promo',
        ])->assertAccepted();

        $this->postJson('/api/v1/notification-batches', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'Urgent route change',
            'recipient_ids' => ['urgent-driver'],
            'idempotency_key' => 'rabbit-urgent',
        ])->assertAccepted();

        $this->artisan('notifications:publish-outbox', ['--once' => true])->assertSuccessful();
        $this->artisan('notifications:consume', ['--once' => true])->assertSuccessful();

        $this->assertSame(
            ['urgent-driver', 'promo-user'],
            ProviderCall::query()->orderBy('id')->pluck('subscriber_id')->all(),
        );
    }

    public function test_worker_retries_transient_gateway_failure_through_rabbitmq_retry_queue(): void
    {
        $this->skipWhenBrokerTestsDisabled();
        $this->purgeRabbitQueues();

        $this->postJson('/api/v1/notification-batches', [
            'channel' => 'email',
            'priority' => 'transactional',
            'message' => 'Access code: 1234',
            'recipient_ids' => ['transient-user-rabbit'],
            'idempotency_key' => 'rabbit-transient',
        ])->assertAccepted();

        $this->artisan('notifications:publish-outbox', ['--once' => true])->assertSuccessful();
        $this->artisan('notifications:consume', ['--once' => true])->assertSuccessful();

        $notification = Notification::query()->firstOrFail();
        $this->assertSame(NotificationStatus::Queued, $notification->status);
        $this->assertSame(1, $notification->attempts);

        usleep(((int) config('notifications.rabbitmq.retry_delay_ms') + 200) * 1000);

        $this->artisan('notifications:consume', ['--once' => true])->assertSuccessful();

        $notification->refresh();
        $this->assertSame(NotificationStatus::Delivered, $notification->status);
        $this->assertSame(2, $notification->attempts);
        $this->assertDatabaseCount(ProviderCall::class, 2);
    }

    private function skipWhenBrokerTestsDisabled(): void
    {
        if (! filter_var(env('RUN_RABBITMQ_TESTS', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->markTestSkipped('RabbitMQ pipeline tests are enabled only with RUN_RABBITMQ_TESTS=true.');
        }
    }

    private function purgeRabbitQueues(): void
    {
        $connection = app(RabbitMqConnectionFactory::class)->make();
        $channel = $connection->channel();

        try {
            app(RabbitMqTopology::class)->declare($channel);

            foreach (config('notifications.rabbitmq.queues') as $queue) {
                $channel->queue_purge($queue);
            }
        } finally {
            $channel->close();
            $connection->close();
        }
    }
}
