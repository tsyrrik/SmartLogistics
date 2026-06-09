<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $notification_id
 * @property string $exchange
 * @property string $routing_key
 * @property array<string, mixed> $payload
 * @property int $attempts
 * @property Carbon|null $published_at
 * @property-read Notification $notification
 */
final class NotificationOutboxMessage extends Model
{
    use HasUuids;

    protected $guarded = [];

    #[\Override]
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Notification, $this>
     */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }
}
