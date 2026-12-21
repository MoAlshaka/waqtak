<?php

namespace App\Models;

use App\Casts\UtcInstant;
use Carbon\CarbonImmutable;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Reminder extends Model
{
    use HasFactory;

    public const TYPES = ['block', 'task', 'bill'];

    public const STATUS_PENDING = 'pending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id', 'type', 'subject_type', 'subject_id', 'fire_at', 'status',
        'channel', 'title', 'body', 'payload', 'sent_at', 'attempts', 'error',
    ];

    protected function casts(): array
    {
        return [
            'fire_at' => UtcInstant::class,
            'sent_at' => UtcInstant::class,
            'payload' => 'array',
            'attempts' => 'integer',
            'created_at' => UtcInstant::class,
            'updated_at' => UtcInstant::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeDue(Builder $query, ?\DateTimeInterface $now = null): Builder
    {
        // Query bindings bypass casts, so the value must already be UTC.
        return $query->pending()->where('fire_at', '<=', $now ?? CarbonImmutable::now('UTC'));
    }
}
