<?php

declare(strict_types=1);

namespace App\Services\Notifications\Providers;

use App\Models\Notification;

interface NotificationProvider
{
    public function send(Notification $notification, int $attempt): GatewayResult;
}
