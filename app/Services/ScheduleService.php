<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Support\WallClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * One source of truth for "what does this person's day look like".
 * The web views and the mobile API both read through here.
 */
class ScheduleService
{
    /** @return array<string, mixed> */
    public function day(User $user, ?string $date = null): array
    {
        $timezone = $user->timezoneName();
        $date = $this->normaliseDate($date, $timezone);
        $startLocal = CarbonImmutable::parse($date, $timezone)->startOfDay();
        $endLocal = $startLocal->addDay();
        $now = CarbonImmutable::now('UTC');

        $blocks = TimeBlock::forUser($user->id)
            ->overlappingUtc($startLocal->utc(), $endLocal->utc())
            ->with('category')
            ->orderBy('starts_at')
            ->get();

        $tasks = Task::forUser($user->id)
            ->where('due_at', '>=', $startLocal->utc())
            ->where('due_at', '<', $endLocal->utc())
            ->with('category')
            ->orderBy('due_at')
            ->get();

        return [
            'date' => $date,
            'timezone' => $timezone,
            'starts_at' => $startLocal,
            'ends_at' => $endLocal,
            'blocks' => $blocks,
            'tasks' => $tasks,
            'summary' => $this->summary($blocks, $tasks, $now),
            'now' => $now,
        ];
    }

    /** @return array<string, mixed> */
    public function week(User $user, ?string $start = null): array
    {
        $timezone = $user->timezoneName();
        $start = $this->normaliseDate($start, $timezone);
        $first = CarbonImmutable::parse($start, $timezone)->startOfDay();
        $last = $first->addDays(7);
        $now = CarbonImmutable::now('UTC');

        $blocks = TimeBlock::forUser($user->id)
            ->overlappingUtc($first->utc(), $last->utc())
            ->with('category')
            ->orderBy('starts_at')
            ->get();

        $tasks = Task::forUser($user->id)
            ->where('due_at', '>=', $first->utc())
            ->where('due_at', '<', $last->utc())
            ->with('category')
            ->orderBy('due_at')
            ->get();

        $days = [];

        for ($i = 0; $i < 7; $i++) {
            $day = $first->addDays($i);
            $key = $day->format('Y-m-d');
            $dayEnd = $day->addDay();

            $days[] = [
                'date' => $key,
                'day_of_week' => $day->dayOfWeekIso,
                'is_today' => $day->format('Y-m-d') === CarbonImmutable::now($timezone)->format('Y-m-d'),
                'blocks' => $blocks->filter(fn (TimeBlock $block) => $block->starts_at->lessThan($dayEnd->utc())
                    && $block->ends_at->greaterThan($day->utc()))->values(),
                'tasks' => $tasks->filter(fn (Task $task) => $task->due_at->greaterThanOrEqualTo($day->utc())
                    && $task->due_at->lessThan($dayEnd->utc()))->values(),
            ];
        }

        return [
            'start' => $first->format('Y-m-d'),
            'end' => $last->subDay()->format('Y-m-d'),
            'timezone' => $timezone,
            'days' => $days,
            'summary' => $this->summary($blocks, $tasks, $now),
        ];
    }

    public function today(User $user): array
    {
        return $this->day($user, $user->localToday());
    }

    /** @return array<string, mixed> */
    private function summary(Collection $blocks, Collection $tasks, CarbonImmutable $now): array
    {
        $current = $blocks->first(fn (TimeBlock $block) => $block->isNow($now));
        $next = $blocks->first(fn (TimeBlock $block) => $block->starts_at->greaterThan($now));

        return [
            'block_count' => $blocks->count(),
            'planned_minutes' => (int) $blocks->sum(fn (TimeBlock $block) => $block->durationMinutes()),
            'open_tasks' => $tasks->where('done', false)->count(),
            'done_tasks' => $tasks->where('done', true)->count(),
            'overdue_tasks' => $tasks->filter(fn (Task $task) => $task->isOverdue($now))->count(),
            'current_block_id' => $current?->id,
            'next_block_id' => $next?->id,
            'next_block_at' => $next?->starts_at?->toIso8601String(),
        ];
    }

    private function normaliseDate(?string $date, string $timezone): string
    {
        if (! $date) {
            return CarbonImmutable::now($timezone)->format('Y-m-d');
        }

        try {
            return CarbonImmutable::parse($date, $timezone)->format('Y-m-d');
        } catch (\Throwable) {
            return CarbonImmutable::now($timezone)->format('Y-m-d');
        }
    }

    public function weekdayLabels(string $locale): array
    {
        return $locale === 'ar'
            ? ['الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت', 'الأحد']
            : ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    }

    public function shortWeekdayLabels(string $locale): array
    {
        return $locale === 'ar'
            ? ['اثن', 'ثلا', 'أرب', 'خمي', 'جمع', 'سبت', 'أحد']
            : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    }

    public function formatTime(string $time, string $locale): string
    {
        $short = WallClock::shortTime($time);
        [$h, $m] = explode(':', $short);

        if ($locale === 'ar') {
            return $short;
        }

        $hour = (int) $h;
        $suffix = $hour >= 12 ? 'PM' : 'AM';
        $hour12 = $hour % 12 === 0 ? 12 : $hour % 12;

        return sprintf('%d:%s %s', $hour12, $m, $suffix);
    }
}
