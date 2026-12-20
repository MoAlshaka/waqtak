<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\TimeBlock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BlockAndScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'timezone' => 'Africa/Cairo',
            'locale' => 'ar',
            'role' => 'user',
            'status' => 'active',
        ], $attributes));
    }

    public function test_a_block_is_stored_in_utc_and_returned_in_local_time(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/blocks', [
            'title' => 'Deep work',
            'date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '11:30',
        ])->assertCreated();

        $block = TimeBlock::firstOrFail();

        // Cairo is UTC+2 in December, so 09:00 local is 07:00 UTC.
        $this->assertSame('2026-12-20 07:00:00', $block->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-20 09:30:00', $block->ends_at->utc()->format('Y-m-d H:i:s'));

        $response->assertJsonPath('block.start_time', '09:00')
            ->assertJsonPath('block.local_start', '2026-12-20T09:00:00+02:00')
            ->assertJsonPath('block.duration_minutes', 150);
    }

    public function test_a_block_that_ends_after_midnight_rolls_to_the_next_day(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/blocks', [
            'title' => 'Late shift',
            'date' => '2026-12-20',
            'start_time' => '23:00',
            'end_time' => '01:00',
        ])->assertCreated();

        $block = TimeBlock::firstOrFail();

        $this->assertSame('2026-12-20 21:00:00', $block->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-20 23:00:00', $block->ends_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(120, $block->durationMinutes());
    }

    public function test_a_non_utc_timezone_is_converted_correctly(): void
    {
        $user = $this->user(['timezone' => 'Asia/Tokyo']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/blocks', [
            'title' => 'Morning',
            'date' => '2026-07-01',
            'start_time' => '09:00',
            'end_time' => '10:00',
        ])->assertCreated();

        // Tokyo is UTC+9, so 09:00 local is 00:00 UTC the same day.
        $this->assertSame('2026-07-01 00:00:00', TimeBlock::firstOrFail()->starts_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_a_repeating_block_keeps_its_wall_clock_time_across_a_dst_change(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $this->travelTo(CarbonImmutable::parse('2026-04-20 08:00:00', 'Africa/Cairo'));

        $this->postJson('/api/v1/blocks', [
            'title' => 'Standup',
            'date' => '2026-04-22',
            'start_time' => '09:00',
            'end_time' => '09:15',
            'recurrence' => 'daily',
        ])->assertCreated();

        $byDate = TimeBlock::orderBy('date')->get()->keyBy(fn (TimeBlock $block) => $block->date->format('Y-m-d'));

        // Egypt switches to UTC+3 at midnight on 2026-04-24.
        $this->assertSame('07:00', $byDate['2026-04-22']->starts_at->utc()->format('H:i'));
        $this->assertSame('07:00', $byDate['2026-04-23']->starts_at->utc()->format('H:i'));
        $this->assertSame('06:00', $byDate['2026-04-24']->starts_at->utc()->format('H:i'));
        $this->assertSame('09:00', $byDate['2026-04-24']->localStart()->format('H:i'));
    }

    public function test_a_weekly_block_only_lands_on_the_chosen_weekdays(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:00:00', 'Africa/Cairo'));

        $this->postJson('/api/v1/blocks', [
            'title' => 'Gym',
            'date' => '2026-12-20',
            'start_time' => '18:00',
            'end_time' => '19:00',
            'recurrence' => 'weekly',
            'recurrence_days' => [1, 4],
        ])->assertCreated();

        $dates = TimeBlock::orderBy('date')->pluck('date')->map(fn ($date) => $date->format('Y-m-d'))->all();

        $this->assertSame(['2026-12-21', '2026-12-24'], array_slice($dates, 0, 2));
        $this->assertContains('2026-12-28', $dates);
        $this->assertNotContains('2026-12-22', $dates);
    }

    public function test_a_block_belongs_to_one_user_only(): void
    {
        $owner = $this->user();
        $other = $this->user(['email' => 'other@example.test']);

        $block = TimeBlock::create([
            'user_id' => $owner->id,
            'title' => 'Private',
            'date' => '2026-12-20',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'timezone' => 'Africa/Cairo',
        ]);

        Sanctum::actingAs($other);

        $this->getJson('/api/v1/blocks/'.$block->id)->assertNotFound();
        $this->patchJson('/api/v1/blocks/'.$block->id, ['title' => 'Hijacked'])->assertNotFound();
        $this->deleteJson('/api/v1/blocks/'.$block->id)->assertNotFound();
    }

    public function test_the_day_endpoint_sorts_blocks_and_marks_the_current_one(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $this->travelTo(CarbonImmutable::parse('2026-12-20 10:30:00', 'Africa/Cairo'));

        foreach ([['09:00', '10:00', 'Past'], ['10:00', '11:00', 'Now'], ['12:00', '13:00', 'Later']] as [$start, $end, $title]) {
            TimeBlock::create([
                'user_id' => $user->id,
                'title' => $title,
                'date' => '2026-12-20',
                'start_time' => $start,
                'end_time' => $end,
                'timezone' => 'Africa/Cairo',
            ]);
        }

        $response = $this->getJson('/api/v1/day?date=2026-12-20')->assertOk();

        $titles = collect($response->json('blocks'))->pluck('title')->all();
        $this->assertSame(['Past', 'Now', 'Later'], $titles);
        $response->assertJsonPath('current_block.title', 'Now')
            ->assertJsonPath('summary.block_count', 3)
            ->assertJsonPath('summary.planned_minutes', 180);
    }

    public function test_the_week_endpoint_returns_seven_days_keyed_by_local_date(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        TimeBlock::create([
            'user_id' => $user->id,
            'title' => 'Late night',
            'date' => '2026-12-22',
            'start_time' => '23:00',
            'end_time' => '23:30',
            'timezone' => 'Africa/Cairo',
        ]);

        $response = $this->getJson('/api/v1/week?start=2026-12-20')->assertOk();

        $this->assertCount(7, $response->json('days'));
        $this->assertSame('2026-12-20', $response->json('days.0.date'));
        $this->assertSame('2026-12-22', $response->json('days.2.date'));
        $this->assertSame('Late night', $response->json('days.2.blocks.0.title'));
    }

    public function test_a_block_can_be_deleted_with_its_whole_series(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);
        $this->travelTo(CarbonImmutable::parse('2026-12-20 08:00:00', 'Africa/Cairo'));

        $this->postJson('/api/v1/blocks', [
            'title' => 'Daily review',
            'date' => '2026-12-20',
            'start_time' => '21:00',
            'end_time' => '21:20',
            'recurrence' => 'daily',
        ])->assertCreated();

        $total = TimeBlock::count();
        $this->assertGreaterThan(5, $total);

        $first = TimeBlock::orderBy('date')->firstOrFail();
        $this->deleteJson('/api/v1/blocks/'.$first->id.'?scope=series')
            ->assertOk()
            ->assertJsonPath('deleted_count', $total);

        $this->assertSame(0, TimeBlock::count());
    }

    public function test_a_category_from_another_user_is_rejected(): void
    {
        $user = $this->user();
        $other = $this->user(['email' => 'other@example.test']);
        $foreign = Category::create(['user_id' => $other->id, 'name' => 'Theirs', 'color' => '#fff000']);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/blocks', [
            'title' => 'Sneaky',
            'date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'category_id' => $foreign->id,
        ])->assertStatus(422)->assertJsonValidationErrors('category_id');
    }
}
