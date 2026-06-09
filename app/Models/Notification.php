<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $batch_id
 * @property string $subscriber_id
 * @property NotificationChannel $channel
 * @property NotificationPriority $priority
 * @property string $message
 * @property NotificationStatus $status
 * @property int $attempts
 * @property string|null $last_error
 * @property string|null $provider_message_id
 * @property Carbon|null $sent_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $discarded_at
 * @property-read NotificationBatch $batch
 * @property-read Collection<int, NotificationStatusEvent> $events
 * @property-read Collection<int, ProviderCall> $providerCalls
 */
final class Notification extends Model
{
    use HasUuids;

    protected $guarded = [];

    #[\Override]
    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'priority' => NotificationPriority::class,
            'status' => NotificationStatus::class,
            'attempts' => 'integer',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'discarded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<NotificationBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(NotificationBatch::class, 'batch_id');
    }

    /**
     * @return HasMany<NotificationStatusEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(NotificationStatusEvent::class);
    }

    /**
     * @return HasMany<ProviderCall, $this>
     */
    public function providerCalls(): HasMany
    {
        return $this->hasMany(ProviderCall::class);
    }
}
