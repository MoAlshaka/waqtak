<?php

namespace App\Services;

use App\Jobs\SendReminderPush;
use App\Models\Reminder;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Support\WallClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

class ReminderService
{
    /** Anything older than this when the dispatcher reaches it is stale, not late. */
    public const STALE_AFTER_MINUTES = 60;

    public function syncBlock(TimeBlock $block): void
    {
        $this->cancelPending($block);

        $lead = (int) $block->reminder_lead_minutes;

        // -1 means "no reminder". 0 is a real reminder that fires at the block's
        // own start time, which is what "remind me exactly on time" means.
        if ($lead < 0) {
            return;
        }

        $fireAt = $block->starts_at->copy()->subMinutes($lead);

        if ($fireAt->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) {
            return;
        }

        $local = WallClock::fromUtc($block->starts_at, $block->timezone);
        $arabic = ($block->user?->locale ?? 'ar') === 'ar';
        $time = $local->format('H:i');
        $minutes = $block->durationMinutes();

        Reminder::create([
            'user_id' => $block->user_id,
            'type' => 'block',
            'subject_type' => $block->getMorphClass(),
            'subject_id' => $block->id,
            'fire_at' => $fireAt,
            'status' => Reminder::STATUS_PENDING,
            'channel' => 'push',
            'title' => $block->title,
            'body' => $arabic
                ? "يبدأ {$time} · {$minutes} دقيقة"
                : "Starts at {$time} · {$minutes} min",
            'payload' => [
                'kind' => 'block',
                'id' => $block->id,
                'series_id' => $block->series_id,
                'screen' => 'block',
                'date' => $local->format('Y-m-d'),
                'start_time' => WallClock::shortTime($block->start_time),
                'local_start' => $local->toIso8601String(),
            ],
        ]);
    }

    public function syncTask(Task $task): void
    {
        $this->cancelPending($task);

        if ($task->done) {
            return;
        }

        $lead = (int) $task->reminder_lead_minutes;

        // -1 means "no reminder". 0 fires at the task's own due time.
        if ($lead < 0) {
            return;
        }

        $fireAt = $task->due_at->copy()->subMinutes($lead);

        if ($fireAt->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) {
            return;
        }

        $local = WallClock::fromUtc($task->due_at, $task->due_timezone);
        $arabic = ($task->user?->locale ?? 'ar') === 'ar';
        $time = $local->format('H:i');

        Reminder::create([
            'user_id' => $task->user_id,
            'type' => 'task',
            'subject_type' => $task->getMorphClass(),
            'subject_id' => $task->id,
            'fire_at' => $fireAt,
            'status' => Reminder::STATUS_PENDING,
            'channel' => 'push',
            'title' => $task->title,
            'body' => $arabic ? "مستحقة {$time}" : "Due at {$time}",
            'payload' => [
                'kind' => 'task',
                'id' => $task->id,
                'series_id' => $task->series_id,
                'screen' => 'task',
                'date' => $local->format('Y-m-d'),
                'due_time' => WallClock::shortTime($task->due_time),
                'local_due' => $local->toIso8601String(),
            ],
        ]);
    }

    public function cancelPending(Model $subject): int
    {
        return Reminder::where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->where('status', Reminder::STATUS_PENDING)
            ->delete();
    }

    /**
     * Queue every reminder that is due. Returns a small report so the command and
     * the admin panel can say what actually happened.
     *
     * @return array{due:int,queued:int,stale:int}
     */
    public function dispatchDue(?CarbonImmutable $now = null, int $limit = 200): array
    {
        $now ??= CarbonImmutable::now('UTC');
        $staleBefore = $now->subMinutes(self::STALE_AFTER_MINUTES);

        $due = Reminder::due($now)->orderBy('fire_at')->limit($limit)->get();

        $queued = 0;
        $stale = 0;

        foreach ($due as $reminder) {
            if ($reminder->fire_at->lessThan($staleBefore)) {
                $reminder->forceFill([
                    'status' => Reminder::STATUS_CANCELLED,
                    'error' => 'stale: fire time passed by more than '.self::STALE_AFTER_MINUTES.' minutes',
                ])->save();
                $stale++;

                continue;
            }

            SendReminderPush::dispatch($reminder->id);
            $queued++;
        }

        return ['due' => $due->count(), 'queued' => $queued, 'stale' => $stale];
    }
}
