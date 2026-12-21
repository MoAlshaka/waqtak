<?php

namespace App\Models;

use App\Casts\UtcInstant;

use App\Support\WallClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeBlock extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'category_id', 'title', 'notes', 'date', 'start_time', 'end_time',
        'timezone', 'reminder_lead_minutes', 'recurrence', 'recurrence_days', 'series_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'starts_at' => UtcInstant::class,
            'ends_at' => UtcInstant::class,
            'recurrence_days' => 'array',
            'reminder_lead_minutes' => 'integer',
            'created_at' => UtcInstant::class,
            'updated_at' => UtcInstant::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (TimeBlock $block) {
            $timezone = WallClock::safeTimezone($block->timezone);
            $block->timezone = $timezone;

            $date = $block->date instanceof \DateTimeInterface
                ? $block->date->format('Y-m-d')
                : (string) $block->date;

            $start = WallClock::toUtc($date, (string) $block->start_time, $timezone);
            $end = WallClock::toUtc($date, (string) $block->end_time, $timezone);

            if ($end->lessThanOrEqualTo($start)) {
                $end = $end->addDay();
            }

            $block->starts_at = $start;
            $block->ends_at = $end;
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

    /** @param  CarbonImmutable  $from  UTC instant */
    public function scopeOverlappingUtc(Builder $query, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return $query->where('starts_at', '<', $to)->where('ends_at', '>', $from);
    }

    public function localStart(): CarbonImmutable
    {
        return WallClock::fromUtc($this->starts_at, $this->timezone);
    }

    public function localEnd(): CarbonImmutable
    {
        return WallClock::fromUtc($this->ends_at, $this->timezone);
    }

    public function durationMinutes(): int
    {
        return (int) round($this->starts_at->diffInMinutes($this->ends_at));
    }

    public function isNow(?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now('UTC');

        return $this->starts_at->lessThanOrEqualTo($now) && $this->ends_at->greaterThan($now);
    }
}
