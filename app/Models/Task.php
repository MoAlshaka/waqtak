<?php

namespace App\Models;

use App\Casts\UtcInstant;

use App\Support\WallClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasFactory;

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    protected $fillable = [
        'user_id', 'category_id', 'title', 'notes', 'due_date', 'due_time', 'due_timezone',
        'priority', 'done', 'completed_at', 'completion_note', 'reminder_lead_minutes',
        'recurrence', 'recurrence_days', 'series_id',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
            'due_at' => UtcInstant::class,
            'done' => 'boolean',
            'completed_at' => UtcInstant::class,
            'recurrence_days' => 'array',
            'reminder_lead_minutes' => 'integer',
            'created_at' => UtcInstant::class,
            'updated_at' => UtcInstant::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Task $task) {
            $timezone = WallClock::safeTimezone($task->due_timezone);
            $task->due_timezone = $timezone;

            $date = $task->due_date instanceof \DateTimeInterface
                ? $task->due_date->format('Y-m-d')
                : (string) $task->due_date;

            $task->due_at = WallClock::toUtc($date, (string) $task->due_time, $timezone);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('done', false);
    }

    public function scopeDueBetween(Builder $query, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return $query->where('due_at', '>=', $from)->where('due_at', '<', $to);
    }

    public function localDue(): CarbonImmutable
    {
        return WallClock::fromUtc($this->due_at, $this->due_timezone);
    }

    public function isOverdue(?CarbonImmutable $now = null): bool
    {
        return ! $this->done && $this->due_at->lessThan($now ?? CarbonImmutable::now('UTC'));
    }
}
