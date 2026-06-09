<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $notification_id
 * @property string $provider
 * @property string $channel
 * @property string $subscriber_id
 * @property int $attempt
 * @property string $status
 * @property string|null $provider_message_id
 * @property string|null $error
 * @property Carbon $created_at
 * @property-read Notification $notification
 */
final class ProviderCall extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    #[\Override]
    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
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
