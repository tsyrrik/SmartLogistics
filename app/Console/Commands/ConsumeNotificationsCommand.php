<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Services\Notifications\NotificationDeliveryService;
use App\Services\Notifications\RabbitMqConnectionFactory;
use App\Services\Notifications\RabbitMqPublisher;
use App\Services\Notifications\RabbitMqTopology;
use Illuminate\Console\Command;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

final class ConsumeNotificationsCommand extends Command
{
    protected $signature = 'notifications:consume
        {--once : Consume available messages and exit when the queues are empty}
        {--limit=0 : Max messages to process before exit, 0 means unlimited}
        {--sleep=1 : Delay between polling attempts in seconds}';

    protected $description = 'Consume notification messages from RabbitMQ and deliver them via mock providers.';

    public function handle(
        RabbitMqConnectionFactory $connectionFactory,
        RabbitMqTopology $topology,
        NotificationDeliveryService $deliveryService,
        RabbitMqPublisher $publisher,
    ): int {
        $connection = $connectionFactory->make();
        $channel = $connection->channel();
        $topology->declare($channel);
        $channel->basic_qos(0, 1, false);

        $processed = 0;
        $limit = (int) $this->option('limit');

        try {
            while ($limit === 0 || $processed < $limit) {
                $message = $this->nextMessage($channel);

                if (! $message instanceof AMQPMessage) {
                    if ($this->option('once')) {
                        return self::SUCCESS;
                    }

                    sleep((int) $this->option('sleep'));

                    continue;
                }

                $this->processMessage($message, $deliveryService, $publisher);
                $processed++;
            }

            return self::SUCCESS;
        } finally {
            $channel->close();
            $connection->close();
        }
    }

    private function nextMessage(AMQPChannel $channel): ?AMQPMessage
    {
        $queues = config('notifications.rabbitmq.queues');

        return $channel->basic_get($queues['high'], false)
            ?: $channel->basic_get($queues['normal'], false)
            ?: null;
    }

    private function processMessage(
        AMQPMessage $message,
        NotificationDeliveryService $deliveryService,
        RabbitMqPublisher $publisher,
    ): void {
        try {
            $payload = json_decode($message->getBody(), true, flags: JSON_THROW_ON_ERROR);

            if (! is_array($payload) || ! isset($payload['notification_id'])) {
                $message->ack();

                return;
            }

            $result = $deliveryService->deliver($payload['notification_id']);

            if ($result->state === 'retry') {
                $notification = Notification::query()->findOrFail($payload['notification_id']);
                $publisher->publishToRetryQueue($notification->priority->routingKey(), $payload);
            }

            $message->ack();
        } catch (Throwable $throwable) {
            $this->error('Notification message failed: '.$throwable->getMessage());
            $message->nack(false, true);
        }
    }
}
