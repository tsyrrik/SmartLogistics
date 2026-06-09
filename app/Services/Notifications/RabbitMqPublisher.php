<?php

namespace App\Services\Notifications;

use App\Models\NotificationOutboxMessage;
use PhpAmqpLib\Message\AMQPMessage;

final readonly class RabbitMqPublisher
{
    public function __construct(
        private RabbitMqConnectionFactory $connectionFactory,
        private RabbitMqTopology $topology,
    ) {
    }

    public function publishOutbox(NotificationOutboxMessage $outboxMessage): void
    {
        $connection = $this->connectionFactory->make();
        $channel = $connection->channel();

        try {
            $this->topology->declare($channel);

            $channel->basic_publish(
                $this->message($outboxMessage->payload),
                $outboxMessage->exchange,
                $outboxMessage->routing_key,
            );
        } finally {
            $channel->close();
            $connection->close();
        }
    }

    public function publishToRetryQueue(string $routingKey, array $payload): void
    {
        $connection = $this->connectionFactory->make();
        $channel = $connection->channel();

        try {
            $this->topology->declare($channel);
            $retryQueue = match ($routingKey) {
                'high' => config('notifications.rabbitmq.queues.retry_high'),
                default => config('notifications.rabbitmq.queues.retry_normal'),
            };

            $channel->basic_publish($this->message($payload), '', $retryQueue);
        } finally {
            $channel->close();
            $connection->close();
        }
    }

    private function message(array $payload): AMQPMessage
    {
        return new AMQPMessage(
            json_encode($payload, JSON_THROW_ON_ERROR),
            [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            ],
        );
    }
}
