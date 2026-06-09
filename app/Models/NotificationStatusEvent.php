<?php

namespace App\Models;

use App\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $notification_id
 * @property NotificationStatus $status
 * @property array<string, mixed>|null $meta
 * @property Carbon $created_at
 * @property-read Notification $notification
 */
final class NotificationStatusEvent extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    #[\Override]
    protected function casts(): array
    {
        return [
            'status' => NotificationStatus::class,
            'meta' => 'array',
            'created_at' => 'datetime',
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
