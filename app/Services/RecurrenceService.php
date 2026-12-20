<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Recurrence is materialised: a series owns concrete rows for a rolling horizon.
 * That keeps every instance independently queryable, editable and remindable, and
 * keeps the app working offline because the phone can cache real rows.
 */
class RecurrenceService
{
    public const HORIZON_DAYS = 120;

    public const MAX_INSTANCES_PER_RUN = 800;

    public function horizonEnd(User $user): CarbonImmutable
    {
        return CarbonImmutable::now($user->timezoneName())->startOfDay()->addDays(self::HORIZON_DAYS);
    }

    public function matches(?string $recurrence, ?array $days, CarbonImmutable $date): bool
    {
        return match ($recurrence) {
            'daily' => true,
            'weekly' => in_array($date->dayOfWeekIso, array_map('intval', $days ?? []), true),
            default => false,
        };
    }

    public function createBlock(array $attributes, User $user): TimeBlock
    {
        $attributes['user_id'] = $user->id;
        $recurrence = $attributes['recurrence'] ?? 'none';

        if ($recurrence === 'none') {
            $attributes['series_id'] = null;

            return TimeBlock::create($attributes);
        }

        $attributes['series_id'] = (string) Str::uuid();
        $timezone = $user->timezoneName();
        $start = CarbonImmutable::parse((string) $attributes['date'], $timezone)->startOfDay();
        $last = $this->horizonEnd($user);

        $first = null;
        $created = 0;

        for ($day = $start; $day->lessThanOrEqualTo($last) && $created < self::MAX_INSTANCES_PER_RUN; $day = $day->addDay()) {
            if (! $this->matches($recurrence, $attributes['recurrence_days'] ?? null, $day)) {
                continue;
            }

            $row = $attributes;
            $row['date'] = $day->format('Y-m-d');

            $block = TimeBlock::create($row);
            $first ??= $block;
            $created++;
        }

        if ($first === null) {
            $attributes['date'] = $start->format('Y-m-d');
            $first = TimeBlock::create($attributes);
        }

        return $first;
    }

    public function createTask(array $attributes, User $user): Task
    {
        $attributes['user_id'] = $user->id;
        $recurrence = $attributes['recurrence'] ?? 'none';

        if ($recurrence === 'none') {
            $attributes['series_id'] = null;

            return Task::create($attributes);
        }

        $attributes['series_id'] = (string) Str::uuid();
        $timezone = $user->timezoneName();
        $start = CarbonImmutable::parse((string) $attributes['due_date'], $timezone)->startOfDay();
        $last = $this->horizonEnd($user);

        $first = null;
        $created = 0;

        for ($day = $start; $day->lessThanOrEqualTo($last) && $created < self::MAX_INSTANCES_PER_RUN; $day = $day->addDay()) {
            if (! $this->matches($recurrence, $attributes['recurrence_days'] ?? null, $day)) {
                continue;
            }

            $row = $attributes;
            $row['due_date'] = $day->format('Y-m-d');

            $task = Task::create($row);
            $first ??= $task;
            $created++;
        }

        if ($first === null) {
            $attributes['due_date'] = $start->format('Y-m-d');
            $first = Task::create($attributes);
        }

        return $first;
    }

    /** Top up a block series so the rolling horizon never runs dry. */
    public function extendBlockSeries(string $seriesId): int
    {
        $latest = TimeBlock::where('series_id', $seriesId)->orderByDesc('date')->first();

        if (! $latest || ! $latest->user) {
            return 0;
        }

        $user = $latest->user;
        $timezone = $user->timezoneName();
        $horizon = $this->horizonEnd($user);
        $cursor = CarbonImmutable::parse($latest->date->format('Y-m-d'), $timezone)->addDay();

        if ($cursor->greaterThan($horizon)) {
            return 0;
        }

        $template = $latest->only([
            'user_id', 'category_id', 'title', 'notes', 'start_time', 'end_time',
            'timezone', 'reminder_lead_minutes', 'recurrence', 'recurrence_days',
        ]);
        $template['recurrence_days'] = $latest->recurrence_days;

        $created = 0;

        for ($day = $cursor; $day->lessThanOrEqualTo($horizon) && $created < self::MAX_INSTANCES_PER_RUN; $day = $day->addDay()) {
            if (! $this->matches($latest->recurrence, $latest->recurrence_days, $day)) {
                continue;
            }

            $row = $template;
            $row['date'] = $day->format('Y-m-d');
            $row['series_id'] = $seriesId;

            TimeBlock::create($row);
            $created++;
        }

        return $created;
    }

    public function extendTaskSeries(string $seriesId): int
    {
        $latest = Task::where('series_id', $seriesId)->orderByDesc('due_date')->first();

        if (! $latest || ! $latest->user) {
            return 0;
        }

        $user = $latest->user;
        $timezone = $user->timezoneName();
        $horizon = $this->horizonEnd($user);
        $cursor = CarbonImmutable::parse($latest->due_date->format('Y-m-d'), $timezone)->addDay();

        if ($cursor->greaterThan($horizon)) {
            return 0;
        }

        $template = $latest->only([
            'user_id', 'category_id', 'title', 'notes', 'due_time', 'due_timezone',
            'priority', 'reminder_lead_minutes', 'recurrence', 'recurrence_days',
        ]);
        $template['recurrence_days'] = $latest->recurrence_days;

        $created = 0;

        for ($day = $cursor; $day->lessThanOrEqualTo($horizon) && $created < self::MAX_INSTANCES_PER_RUN; $day = $day->addDay()) {
            if (! $this->matches($latest->recurrence, $latest->recurrence_days, $day)) {
                continue;
            }

            $row = $template;
            $row['due_date'] = $day->format('Y-m-d');
            $row['series_id'] = $seriesId;
            $row['done'] = false;

            Task::create($row);
            $created++;
        }

        return $created;
    }

    /** @return array{blocks:int,tasks:int} */
    public function extendAll(): array
    {
        $blocks = 0;
        $tasks = 0;

        foreach (TimeBlock::whereNotNull('series_id')->distinct()->pluck('series_id') as $seriesId) {
            $blocks += $this->extendBlockSeries($seriesId);
        }

        foreach (Task::whereNotNull('series_id')->distinct()->pluck('series_id') as $seriesId) {
            $tasks += $this->extendTaskSeries($seriesId);
        }

        return ['blocks' => $blocks, 'tasks' => $tasks];
    }
}
