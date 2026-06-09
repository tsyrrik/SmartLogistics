<?php

namespace App\Console\Commands;

use App\Models\NotificationOutboxMessage;
use App\Services\Notifications\RabbitMqPublisher;
use Illuminate\Console\Command;
use Throwable;

final class PublishNotificationOutboxCommand extends Command
{
    protected $signature = 'notifications:publish-outbox
        {--once : Publish the current pending outbox batch and exit}
        {--sleep=2 : Delay between polling attempts in seconds}
        {--limit=100 : Max messages to publish per polling attempt}';

    protected $description = 'Publish persisted notification outbox messages to RabbitMQ.';

    public function handle(RabbitMqPublisher $publisher): int
    {
        do {
            $this->publishPending($publisher, (int) $this->option('limit'));

            if ($this->option('once')) {
                return self::SUCCESS;
            }

            sleep((int) $this->option('sleep'));
        } while (true);
    }

    private function publishPending(RabbitMqPublisher $publisher, int $limit): void
    {
        NotificationOutboxMessage::query()
            ->whereNull('published_at')
            ->orderBy('created_at')
            ->limit($limit)
            ->get()
            ->each(function (NotificationOutboxMessage $message) use ($publisher): void {
                try {
                    $publisher->publishOutbox($message);

                    $message->forceFill([
                        'attempts' => $message->attempts + 1,
                        'published_at' => now(),
                        'last_error' => null,
                    ])->save();
                } catch (Throwable $exception) {
                    $message->forceFill([
                        'attempts' => $message->attempts + 1,
                        'last_error' => $exception->getMessage(),
                    ])->save();

                    $this->warn(sprintf(
                        'Failed to publish outbox message %s: %s',
                        $message->id,
                        $exception->getMessage(),
                    ));
                }
            });
    }
}
