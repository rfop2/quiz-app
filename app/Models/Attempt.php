<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'quiz_id',
    'status',
    'score',
    'notification_status',
    'notification_error',
    'notification_sent_at',
])]
class Attempt extends Model
{
    use HasFactory;

    public const string STATUS_IN_PROGRESS = 'in_progress';

    public const string STATUS_FINISHED = 'finished';

    public const string NOTIFICATION_PENDING = 'pending';

    public const string NOTIFICATION_SENT = 'sent';

    public const string NOTIFICATION_FAILED = 'failed';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class);
    }

    public function notificationDelivery(): HasOne
    {
        return $this->hasOne(NotificationDelivery::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'notification_sent_at' => 'datetime',
        ];
    }
}
