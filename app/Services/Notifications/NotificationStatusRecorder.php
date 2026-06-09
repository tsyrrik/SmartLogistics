<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\NotificationStatusEvent;

final class NotificationStatusRecorder
{
    public function record(Notification $notification, NotificationStatus $status, array $meta = []): void
    {
        NotificationStatusEvent::query()->create([
            'notification_id' => $notification->id,
            'subscriber_id' => $notification->subscriber_id,
            'status' => $status,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }
}
