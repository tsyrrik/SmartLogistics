<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string|null $idempotency_key
 * @property string $request_hash
 * @property NotificationChannel $channel
 * @property NotificationPriority $priority
 * @property string $message
 * @property int $recipients_count
 * @property-read Collection<int, Notification> $notifications
 */
final class NotificationBatch extends Model
{
    use HasUuids;

    protected $guarded = [];

    #[\Override]
    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'priority' => NotificationPriority::class,
            'recipients_count' => 'integer',
        ];
    }

    /**
     * @return HasMany<Notification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'batch_id');
    }
}
