<?php

declare(strict_types=1);

namespace App\Services\Notifications\Providers;

use App\Enums\NotificationChannel;

final readonly class NotificationProviderManager
{
    public function __construct(
        private MockEmailProvider $emailProvider,
        private MockSmsProvider $smsProvider,
    ) {}

    public function forChannel(NotificationChannel $channel): NotificationProvider
    {
        return match ($channel) {
            NotificationChannel::Email => $this->emailProvider,
            NotificationChannel::Sms => $this->smsProvider,
        };
    }
}
