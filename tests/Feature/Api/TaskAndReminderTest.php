<?php

namespace Tests\Feature\Api;

use App\Models\DeviceToken;
use App\Models\Reminder;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskAndReminderTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create([
            'timezone' => 'Africa/Cairo',
            'locale' => 'ar',
            'role' => 'user',
            'status' => 'active',
        ]);
    }

    public function test_a_task_stores_its_deadline_in_utc_and_a_reminder_before_it(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:00:00', 'Africa/Cairo'));

        $this->postJson('/api/v1/tasks', [
            'title' => 'Send the invoice',
            'due_date' => '2026-12-20',
            'due_time' => '18:00',
            'reminder_lead_minutes' => 60,
            'priority' => 'high',
        ])->assertCreated();

        $task = Task::firstOrFail();
        $this->assertSame('2026-12-20 16:00:00', $task->due_at->utc()->format('Y-m-d H:i:s'));

        $reminder = Reminder::firstOrFail();
        $this->assertSame('task', $reminder->type);
        $this->assertSame('2026-12-20 15:00:00', $reminder->fire_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(Reminder::STATUS_PENDING, $reminder->status);
    }

    public function test_completing_a_task_records_the_note_and_cancels_its_reminder(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:00:00', 'Africa/Cairo'));

        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'Call Ahmed',
            'due_date' => '2026-12-20',
            'due_time' => '18:00',
            'due_timezone' => 'Africa/Cairo',
            'reminder_lead_minutes' => 30,
        ]);

        $this->assertSame(1, Reminder::count());

        $this->postJson('/api/v1/tasks/'.$task->id.'/complete', ['note' => 'اتكلمنا وخلصنا'])
            ->assertOk()
            ->assertJsonPath('task.done', true)
            ->assertJsonPath('task.completion_note', 'اتكلمنا وخلصنا');

        $this->assertNotNull($task->fresh()->completed_at);
        $this->assertSame(0, Reminder::where('status', Reminder::STATUS_PENDING)->count());
    }

    public function test_the_dispatcher_sends_a_due_reminder_once(): void
    {
        $user = $this->user();
        DeviceToken::create(['user_id' => $user->id, 'token' => 'test-token', 'platform' => 'android']);

        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:00:00', 'Africa/Cairo'));

        Task::create([
            'user_id' => $user->id,
            'title' => 'Ping',
            'due_date' => '2026-12-20',
            'due_time' => '09:00',
            'due_timezone' => 'Africa/Cairo',
            'reminder_lead_minutes' => 30,
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:31:00', 'Africa/Cairo'));

        $this->artisan('reminders:dispatch')->assertSuccessful();

        $reminder = Reminder::firstOrFail();
        $this->assertSame(Reminder::STATUS_SENT, $reminder->status);
        $this->assertNotNull($reminder->sent_at);

        // A second run has nothing left to do.
        $this->artisan('reminders:dispatch')->expectsOutputToContain('Due: 0')->assertSuccessful();
    }

    public function test_a_long_overdue_reminder_is_cancelled_as_stale_instead_of_fired(): void
    {
        $user = $this->user();
        DeviceToken::create(['user_id' => $user->id, 'token' => 'test-token', 'platform' => 'android']);

        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:00:00', 'Africa/Cairo'));

        Task::create([
            'user_id' => $user->id,
            'title' => 'Old ping',
            'due_date' => '2026-12-20',
            'due_time' => '09:00',
            'due_timezone' => 'Africa/Cairo',
            'reminder_lead_minutes' => 30,
        ]);

        // The server was off for three hours.
        $this->travelTo(CarbonImmutable::parse('2026-12-20 12:00:00', 'Africa/Cairo'));

        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertSame(Reminder::STATUS_CANCELLED, Reminder::firstOrFail()->status);
    }

    public function test_a_reminder_without_a_device_is_marked_failed_and_keeps_the_reason(): void
    {
        $user = $this->user();
        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:00:00', 'Africa/Cairo'));

        Task::create([
            'user_id' => $user->id,
            'title' => 'No device',
            'due_date' => '2026-12-20',
            'due_time' => '09:00',
            'due_timezone' => 'Africa/Cairo',
            'reminder_lead_minutes' => 30,
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:31:00', 'Africa/Cairo'));

        $this->artisan('reminders:dispatch')->assertSuccessful();

        $reminder = Reminder::firstOrFail();
        $this->assertSame(Reminder::STATUS_FAILED, $reminder->status);
        $this->assertSame('no_device_tokens', $reminder->error);
    }

    public function test_a_repeating_task_generates_future_instances(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:00:00', 'Africa/Cairo'));

        $this->postJson('/api/v1/tasks', [
            'title' => 'Weekly review',
            'due_date' => '2026-12-20',
            'due_time' => '17:00',
            'recurrence' => 'weekly',
            'recurrence_days' => [4],
        ])->assertCreated();

        // The horizon is filled up front, so the series lands on Thursdays only.
        $this->assertGreaterThan(1, Task::count());
        $this->assertSame('2026-12-24', Task::orderBy('due_date')->firstOrFail()->due_date->format('Y-m-d'));
        $this->assertSame(4, Task::orderBy('due_date')->firstOrFail()->due_at->setTimezone('Africa/Cairo')->dayOfWeekIso);

        $before = Task::count();
        $this->artisan('schedule:extend')->assertSuccessful();
        $this->assertSame($before, Task::count());
    }

    public function test_the_task_list_filters_by_status_and_overdue(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->travelTo(CarbonImmutable::parse('2026-12-20 12:00:00', 'Africa/Cairo'));

        Task::create(['user_id' => $user->id, 'title' => 'Late', 'due_date' => '2026-12-19', 'due_time' => '10:00', 'due_timezone' => 'Africa/Cairo']);
        Task::create(['user_id' => $user->id, 'title' => 'Later', 'due_date' => '2026-12-22', 'due_time' => '10:00', 'due_timezone' => 'Africa/Cairo']);
        Task::create(['user_id' => $user->id, 'title' => 'Done', 'due_date' => '2026-12-20', 'due_time' => '09:00', 'due_timezone' => 'Africa/Cairo', 'done' => true]);

        $this->assertCount(2, $this->getJson('/api/v1/tasks')->json('tasks'));
        $this->assertCount(1, $this->getJson('/api/v1/tasks?status=done')->json('tasks'));
        $this->assertCount(1, $this->getJson('/api/v1/tasks?overdue=1')->json('tasks'));
        $this->assertSame('Late', $this->getJson('/api/v1/tasks?overdue=1')->json('tasks.0.title'));
    }

    public function test_a_device_token_is_registered_once_per_token(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/devices', ['token' => 'abc123', 'platform' => 'android'])->assertCreated();
        $this->postJson('/api/v1/devices', ['token' => 'abc123', 'platform' => 'android'])->assertCreated();

        $this->assertSame(1, DeviceToken::count());
    }

    public function test_a_lead_of_zero_fires_exactly_at_the_items_own_time(): void
    {
        $user = $this->user();
        DeviceToken::create(['user_id' => $user->id, 'token' => 'test-token', 'platform' => 'android']);
        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:00:00', 'Africa/Cairo'));

        Task::create([
            'user_id' => $user->id,
            'title' => 'Right on time',
            'due_date' => '2026-12-20',
            'due_time' => '09:00',
            'due_timezone' => 'Africa/Cairo',
            'reminder_lead_minutes' => 0,
        ]);

        $reminder = Reminder::firstOrFail();

        // 09:00 in Cairo is 07:00 UTC, and a zero lead must land on that instant.
        $this->assertSame('2026-12-20 07:00:00', $reminder->fire_at->utc()->format('Y-m-d H:i:s'));

        $this->travelTo(CarbonImmutable::parse('2026-12-20 09:00:30', 'Africa/Cairo'));
        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertSame(Reminder::STATUS_SENT, $reminder->fresh()->status);
    }

    public function test_a_lead_of_minus_one_creates_no_reminder_at_all(): void
    {
        $user = $this->user();
        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:00:00', 'Africa/Cairo'));

        Task::create([
            'user_id' => $user->id,
            'title' => 'Quiet task',
            'due_date' => '2026-12-20',
            'due_time' => '09:00',
            'due_timezone' => 'Africa/Cairo',
            'reminder_lead_minutes' => -1,
        ]);

        TimeBlock::create([
            'user_id' => $user->id,
            'title' => 'Quiet block',
            'date' => '2026-12-20',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'timezone' => 'Africa/Cairo',
            'reminder_lead_minutes' => -1,
        ]);

        $this->assertSame(0, Reminder::count());
    }
}
