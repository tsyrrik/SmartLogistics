<?php

namespace App\Services\Notifications\Providers;

use App\Exceptions\PermanentDeliveryException;
use App\Exceptions\TransientDeliveryException;
use App\Models\Notification;

final class MockEmailProvider implements NotificationProvider
{
    public function send(Notification $notification, int $attempt): GatewayResult
    {
        if (str_starts_with($notification->subscriber_id, 'invalid-')) {
            throw new PermanentDeliveryException('Email address does not exist.');
        }

        if (str_starts_with($notification->subscriber_id, 'transient-') && $attempt === 1) {
            throw new TransientDeliveryException('Email gateway is temporarily unavailable.');
        }

        return new GatewayResult(
            provider: 'mock-email',
            providerMessageId: 'email-'.$notification->id,
        );
    }
}
