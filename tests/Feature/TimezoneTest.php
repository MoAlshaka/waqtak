<?php

namespace Tests\Feature;

use App\Models\Reminder;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The app timezone is Africa/Cairo (config/app.php) while every instant is stored
 * in UTC. These tests pin that contract down: if anything starts reading a stored
 * value as though it were in the app timezone, the clock shifts by two hours and
 * these assertions fail.
 */
class TimezoneTest extends TestCase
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

    public function test_the_application_timezone_is_cairo_and_now_is_cairo_wall_time(): void
    {
        $this->assertSame('Africa/Cairo', config('app.timezone'));

        $this->travelTo(CarbonImmutable::parse('2026-12-21 21:00:00', 'UTC'));

        // The ambient clock is Cairo...
        $this->assertSame('23:00', now()->format('H:i'));
        $this->assertSame('Africa/Cairo', now()->timezoneName);
        // ...and asking for UTC still gives the same instant.
        $this->assertSame('21:00', CarbonImmutable::now('UTC')->format('H:i'));
    }

    public function test_a_block_at_nine_pm_cairo_is_stored_at_seven_pm_utc_and_reads_back_as_cairo(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/blocks', [
            'title' => 'وضع الخطة',
            'date' => '2026-12-21',
            'start_time' => '21:00',
            'end_time' => '22:00',
        ])->assertCreated()
            ->assertJsonPath('block.start_time', '21:00')
            ->assertJsonPath('block.starts_at', '2026-12-21T19:00:00+00:00')
            ->assertJsonPath('block.local_start', '2026-12-21T21:00:00+02:00');

        // What is actually on disk: UTC, not Cairo wall time.
        $stored = DB::table('time_blocks')->first();
        $this->assertSame('2026-12-21 19:00:00', $stored->starts_at);
        $this->assertSame('2026-12-21 20:00:00', $stored->ends_at);

        // And the model hands back the same instant, not one shifted by two hours.
        $block = TimeBlock::firstOrFail();
        $this->assertSame('2026-12-21 19:00', $block->starts_at->utc()->format('Y-m-d H:i'));
        $this->assertSame('2026-12-21 21:00', $block->localStart()->format('Y-m-d H:i'));
        $this->assertSame('+02:00', $block->localStart()->format('P'));
    }

    public function test_the_dispatcher_queues_a_reminder_at_the_right_minute_not_two_hours_early(): void
    {
        $user = $this->user();
        $user->deviceTokens()->create(['token' => 'test-token', 'platform' => 'android']);

        $this->travelTo(CarbonImmutable::parse('2026-12-21 08:00:00', 'Africa/Cairo'));

        // 21:00 in Cairo, ten minutes of lead: the reminder belongs at 20:50 Cairo
        // = 18:50 UTC. A two-hour shift would put it at 16:50 UTC and the stale
        // check would then cancel it instead of sending it.
        TimeBlock::create([
            'user_id' => $user->id,
            'title' => 'وضع الخطة',
            'date' => '2026-12-21',
            'start_time' => '21:00',
            'end_time' => '22:00',
            'timezone' => 'Africa/Cairo',
            'reminder_lead_minutes' => 10,
        ]);

        $reminder = Reminder::firstOrFail();
        $this->assertSame('2026-12-21 18:50:00', $reminder->fire_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-21 20:50', $reminder->fire_at->setTimezone('Africa/Cairo')->format('Y-m-d H:i'));

        // One minute early: nothing to send yet.
        $this->travelTo(CarbonImmutable::parse('2026-12-21 18:49:00', 'UTC'));
        $this->artisan('reminders:dispatch')->assertSuccessful();
        $this->assertSame(Reminder::STATUS_PENDING, $reminder->fresh()->status);

        // The minute it is due: sent, and not mistaken for stale.
        $this->travelTo(CarbonImmutable::parse('2026-12-21 18:50:00', 'UTC'));
        $this->artisan('reminders:dispatch')->assertSuccessful();

        $sent = $reminder->fresh();
        $this->assertSame(Reminder::STATUS_SENT, $sent->status);
        $this->assertSame('2026-12-21 18:50:00', $sent->sent_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_a_zero_lead_fires_at_the_items_own_time_in_the_app_timezone(): void
    {
        $user = $this->user();
        $user->deviceTokens()->create(['token' => 'test-token', 'platform' => 'android']);

        $this->travelTo(CarbonImmutable::parse('2026-12-21 08:00:00', 'Africa/Cairo'));

        Task::create([
            'user_id' => $user->id,
            'title' => 'على الموعد',
            'due_date' => '2026-12-21',
            'due_time' => '21:00',
            'due_timezone' => 'Africa/Cairo',
            'reminder_lead_minutes' => 0,
        ]);

        $reminder = Reminder::firstOrFail();
        $this->assertSame('2026-12-21 19:00:00', $reminder->fire_at->utc()->format('Y-m-d H:i:s'));

        $this->travelTo(CarbonImmutable::parse('2026-12-21 21:00:30', 'Africa/Cairo'));
        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertSame(Reminder::STATUS_SENT, $reminder->fresh()->status);
    }

    public function test_timestamps_written_by_eloquent_are_utc_too(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-21 21:00:00', 'Africa/Cairo'));

        $user = $this->user();

        $this->assertSame('2026-12-21 19:00:00', DB::table('users')->where('id', $user->id)->value('created_at'));
        $this->assertSame('2026-12-21 19:00', $user->fresh()->created_at->utc()->format('Y-m-d H:i'));
    }
}
