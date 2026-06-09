<?php

namespace App\Services\Notifications\Providers;

use App\Enums\NotificationChannel;
use InvalidArgumentException;

final readonly class NotificationProviderManager
{
    public function __construct(
        private MockEmailProvider $emailProvider,
        private MockSmsProvider $smsProvider,
    ) {
    }

    public function forChannel(NotificationChannel $channel): NotificationProvider
    {
        return match ($channel) {
            NotificationChannel::Email => $this->emailProvider,
            NotificationChannel::Sms => $this->smsProvider,
            default => throw new InvalidArgumentException('Unsupported notification channel.'),
        };
    }
}
