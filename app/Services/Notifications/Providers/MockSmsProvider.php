<?php

namespace App\Services\Notifications\Providers;

use App\Exceptions\PermanentDeliveryException;
use App\Exceptions\TransientDeliveryException;
use App\Models\Notification;

final class MockSmsProvider implements NotificationProvider
{
    public function send(Notification $notification, int $attempt): GatewayResult
    {
        if (str_starts_with($notification->subscriber_id, 'invalid-')) {
            throw new PermanentDeliveryException('Phone number does not exist.');
        }

        if (str_starts_with($notification->subscriber_id, 'transient-') && $attempt === 1) {
            throw new TransientDeliveryException('SMS gateway is temporarily unavailable.');
        }

        return new GatewayResult(
            provider: 'mock-sms',
            providerMessageId: 'sms-'.$notification->id,
        );
    }
}
