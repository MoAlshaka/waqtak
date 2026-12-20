<?php

namespace Tests\Feature\Web;

use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebTest extends TestCase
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

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/today')->assertRedirect('/login');
    }

    public function test_a_user_can_sign_in_and_see_their_day(): void
    {
        $user = $this->user(['password' => 'secret123']);

        TimeBlock::create([
            'user_id' => $user->id,
            'title' => 'بلوك تجريبي',
            'date' => now()->setTimezone('Africa/Cairo')->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '10:00',
            'timezone' => 'Africa/Cairo',
        ]);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)->get('/today')
            ->assertOk()
            ->assertSee('بلوك تجريبي')
            ->assertSee('يومك');
    }

    public function test_a_user_can_add_a_block_from_the_web_form(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/blocks', [
            'title' => 'مراجعة',
            'date' => '2026-12-21',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'recurrence' => 'none',
        ])->assertRedirect();

        $this->assertSame(1, TimeBlock::count());
        $this->assertSame('2026-12-21 06:00:00', TimeBlock::firstOrFail()->starts_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_a_user_can_mark_a_task_done_from_the_web(): void
    {
        $user = $this->user();
        $task = Task::create([
            'user_id' => $user->id,
            'title' => 'مهمة',
            'due_date' => '2026-12-21',
            'due_time' => '10:00',
            'due_timezone' => 'Africa/Cairo',
        ]);

        $this->actingAs($user)->post('/tasks/'.$task->id.'/complete')->assertRedirect();

        $this->assertTrue($task->fresh()->done);
    }

    public function test_a_suspended_user_cannot_sign_in(): void
    {
        $user = $this->user(['password' => 'secret123', 'status' => 'suspended']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_the_admin_panel_is_closed_to_normal_users(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
    }

    public function test_an_admin_can_list_users_change_a_plan_and_suspend_an_account(): void
    {
        $admin = $this->user(['role' => 'admin', 'email' => 'admin@example.test']);
        $member = $this->user(['email' => 'member@example.test']);

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('member@example.test')
            ->assertSee('المستخدمين');

        $this->actingAs($admin)->patch('/admin/users/'.$member->id.'/plan', ['plan' => 'pro'])->assertRedirect();
        $this->assertSame('pro', $member->fresh()->plan);

        $this->actingAs($admin)->patch('/admin/users/'.$member->id.'/status', ['status' => 'suspended'])->assertRedirect();
        $this->assertSame('suspended', $member->fresh()->status);

        // A suspended member can no longer reach the app.
        $this->actingAs($member->refresh())->get('/today')->assertRedirect('/login');
    }

    public function test_an_admin_can_open_a_users_schedule_read_only(): void
    {
        $admin = $this->user(['role' => 'admin']);
        $member = $this->user(['email' => 'member@example.test']);

        TimeBlock::create([
            'user_id' => $member->id,
            'title' => 'بلوك المستخدم',
            'date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'timezone' => 'Africa/Cairo',
        ]);

        $this->actingAs($admin)
            ->get('/admin/users/'.$member->id.'?start=2026-12-20')
            ->assertOk()
            ->assertSee('بلوك المستخدم')
            ->assertSee('للقراءة فقط');
    }

    public function test_the_language_switcher_changes_the_interface_language(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/locale', ['locale' => 'en'])->assertRedirect();

        $this->actingAs($user)->get('/today')->assertOk()->assertSee('Your day');
    }
}
