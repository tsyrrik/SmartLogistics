<?php

namespace App\Services\Notifications;

use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Wire\AMQPTable;

final class RabbitMqTopology
{
    public function declare(AMQPChannel $channel): void
    {
        $config = config('notifications.rabbitmq');
        $exchange = $config['exchange'];

        $channel->exchange_declare($exchange, 'direct', false, true, false);

        $channel->queue_declare($config['queues']['high'], false, true, false, false);
        $channel->queue_bind($config['queues']['high'], $exchange, 'high');

        $channel->queue_declare($config['queues']['normal'], false, true, false, false);
        $channel->queue_bind($config['queues']['normal'], $exchange, 'normal');

        $channel->queue_declare(
            $config['queues']['retry_high'],
            false,
            true,
            false,
            false,
            false,
            new AMQPTable([
                'x-message-ttl' => $config['retry_delay_ms'],
                'x-dead-letter-exchange' => $exchange,
                'x-dead-letter-routing-key' => 'high',
            ]),
        );

        $channel->queue_declare(
            $config['queues']['retry_normal'],
            false,
            true,
            false,
            false,
            false,
            new AMQPTable([
                'x-message-ttl' => $config['retry_delay_ms'],
                'x-dead-letter-exchange' => $exchange,
                'x-dead-letter-routing-key' => 'normal',
            ]),
        );
    }
}
