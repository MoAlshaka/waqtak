<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use App\Services\RecurrenceService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@waqtak.test'],
            [
                'name' => 'مدير وقتك',
                'password' => Hash::make('password'),
                'timezone' => 'Africa/Cairo',
                'locale' => 'ar',
                'role' => 'admin',
                'status' => 'active',
                'plan' => 'team',
                'last_active_at' => now(),
            ],
        );

        $mo = User::firstOrCreate(
            ['email' => 'mo@waqtak.test'],
            [
                'name' => 'محمد',
                'password' => Hash::make('password'),
                'timezone' => 'Africa/Cairo',
                'locale' => 'ar',
                'role' => 'user',
                'status' => 'active',
                'plan' => 'pro',
                'last_active_at' => now()->subMinutes(12),
            ],
        );

        $categories = $this->categories($mo);
        $this->weekFor($mo, $categories);
        $this->tasksFor($mo, $categories);

        $sara = User::firstOrCreate(
            ['email' => 'sara@waqtak.test'],
            [
                'name' => 'سارة',
                'password' => Hash::make('password'),
                'timezone' => 'Africa/Cairo',
                'locale' => 'ar',
                'role' => 'user',
                'status' => 'active',
                'plan' => 'free',
                'last_active_at' => now()->subDays(3),
            ],
        );

        $saraCategories = $this->categories($sara);
        $this->lightWeekFor($sara, $saraCategories);

        $this->command?->info('Seeded: admin@waqtak.test, mo@waqtak.test, sara@waqtak.test — password: password');
    }

    /** @return array<string, Category> */
    private function categories(User $user): array
    {
        $definitions = [
            'work' => ['name' => 'عمل', 'color' => '#5B8CFF', 'icon' => 'briefcase'],
            'personal' => ['name' => 'شخصي', 'color' => '#A78BFA', 'icon' => 'heart'],
            'study' => ['name' => 'دراسة', 'color' => '#35D0A5', 'icon' => 'book'],
            'health' => ['name' => 'صحة', 'color' => '#F5B544', 'icon' => 'activity'],
            'family' => ['name' => 'عيلة', 'color' => '#F2708A', 'icon' => 'heart'],
        ];

        $categories = [];

        foreach ($definitions as $key => $definition) {
            $categories[$key] = Category::firstOrCreate(
                ['user_id' => $user->id, 'name' => $definition['name']],
                [
                    'color' => $definition['color'],
                    'icon' => $definition['icon'],
                    'sort_order' => array_search($key, array_keys($definitions), true),
                ],
            );
        }

        return $categories;
    }

    /** @param  array<string, Category>  $categories */
    private function weekFor(User $user, array $categories): void
    {
        $recurrence = app(RecurrenceService::class);
        $today = CarbonImmutable::now($user->timezoneName())->startOfDay();
        $date = $today->format('Y-m-d');

        $base = [
            'user_id' => $user->id,
            'timezone' => $user->timezoneName(),
            'reminder_lead_minutes' => 10,
        ];

        // Recurring shape of the week.
        $recurrence->createBlock($base + [
            'title' => 'رياضة الصبح',
            'category_id' => $categories['health']->id,
            'date' => $date,
            'start_time' => '06:30',
            'end_time' => '07:15',
            'reminder_lead_minutes' => 5,
            'recurrence' => 'daily',
        ], $user);

        $recurrence->createBlock($base + [
            'title' => 'قراءة قبل النوم',
            'category_id' => $categories['personal']->id,
            'date' => $date,
            'start_time' => '22:00',
            'end_time' => '22:45',
            'reminder_lead_minutes' => 15,
            'recurrence' => 'daily',
        ], $user);

        $recurrence->createBlock($base + [
            'title' => 'شغل مركّز: مشروع العملاء',
            'category_id' => $categories['work']->id,
            'notes' => 'الموبايل على الصامت، والإيميل مقفول.',
            'date' => $date,
            'start_time' => '09:30',
            'end_time' => '12:00',
            'recurrence' => 'weekly',
            'recurrence_days' => [1, 3, 5],
        ], $user);

        $recurrence->createBlock($base + [
            'title' => 'اجتماع الفريق',
            'category_id' => $categories['work']->id,
            'date' => $date,
            'start_time' => '11:00',
            'end_time' => '12:00',
            'recurrence' => 'weekly',
            'recurrence_days' => [2, 4],
        ], $user);

        $recurrence->createBlock($base + [
            'title' => 'مراجعة الأسبوع',
            'category_id' => $categories['personal']->id,
            'notes' => 'إيه اللي خلص، وإيه اللي اتأجل، وإيه اللي الأسبوع الجاي.',
            'date' => $date,
            'start_time' => '16:00',
            'end_time' => '17:00',
            'recurrence' => 'weekly',
            'recurrence_days' => [4],
        ], $user);

        $recurrence->createBlock($base + [
            'title' => 'وقت العيلة',
            'category_id' => $categories['family']->id,
            'date' => $date,
            'start_time' => '15:00',
            'end_time' => '18:00',
            'reminder_lead_minutes' => 30,
            'recurrence' => 'weekly',
            'recurrence_days' => [5],
        ], $user);

        // Today specifically: something that is running right now, so the first
        // screen the user opens shows the live state of the product.
        $now = CarbonImmutable::now($user->timezoneName());
        $currentStart = $now->subMinutes(40);
        $currentEnd = $now->addMinutes(80);

        $recurrence->createBlock($base + [
            'title' => 'شغل مركّز على عرض العميل',
            'category_id' => $categories['work']->id,
            'notes' => 'الشريحة الأولى: المشكلة، الحل، والأرقام.',
            'date' => $date,
            'start_time' => $currentStart->format('H:i'),
            'end_time' => $currentEnd->format('H:i'),
            'reminder_lead_minutes' => 10,
        ], $user);

        $recurrence->createBlock($base + [
            'title' => 'متابعة الإيميلات والردود',
            'category_id' => $categories['work']->id,
            'date' => $date,
            'start_time' => '08:30',
            'end_time' => '09:15',
        ], $user);

        $recurrence->createBlock($base + [
            'title' => 'تخطيط الأسبوع',
            'category_id' => $categories['personal']->id,
            'date' => $date,
            'start_time' => '20:00',
            'end_time' => '21:00',
            'reminder_lead_minutes' => 30,
        ], $user);

        // Tomorrow: a study block so the week view is not empty.
        $recurrence->createBlock($base + [
            'title' => 'دراسة: فصل قواعد البيانات',
            'category_id' => $categories['study']->id,
            'date' => $today->addDay()->format('Y-m-d'),
            'start_time' => '19:00',
            'end_time' => '20:30',
        ], $user);
    }

    /** @param  array<string, Category>  $categories */
    private function tasksFor(User $user, array $categories): void
    {
        $recurrence = app(RecurrenceService::class);
        $today = CarbonImmutable::now($user->timezoneName())->startOfDay();

        $tasks = [
            ['راجع عرض العميل قبل الاجتماع', 'today', '16:00', 'urgent', 'work', 30, null],
            ['ابعت فاتورة نوفمبر لأحمد', 'today', '18:00', 'high', 'work', 60, null],
            ['اقرأ 20 صفحة', 'today', '22:30', 'low', 'personal', 15, null],
            ['ادفع اشتراك الإنترنت', 'tomorrow', '12:00', 'normal', 'personal', 1440, null],
            ['رتّب ملفات المشروع', 'yesterday', '18:00', 'high', 'work', 0, null],
            ['احجز تذكرة القطر', 'in3', '10:00', 'normal', 'personal', 60, null],
            ['مراجعة ميزانية الشهر', 'in7', '11:00', 'high', 'personal', 120, null],
            ['رد على إيميل الشركة', 'yesterday', '11:00', 'normal', 'work', 0, 'done'],
        ];

        foreach ($tasks as [$title, $when, $time, $priority, $categoryKey, $lead, $state]) {
            $date = match ($when) {
                'today' => $today,
                'tomorrow' => $today->addDay(),
                'yesterday' => $today->subDay(),
                'in3' => $today->addDays(3),
                'in7' => $today->addDays(7),
                default => $today,
            };

            $task = $recurrence->createTask([
                'user_id' => $user->id,
                'category_id' => $categories[$categoryKey]->id,
                'title' => $title,
                'due_date' => $date->format('Y-m-d'),
                'due_time' => $time,
                'due_timezone' => $user->timezoneName(),
                'priority' => $priority,
                'reminder_lead_minutes' => $lead,
            ], $user);

            if ($state === 'done') {
                $task->forceFill([
                    'done' => true,
                    'completed_at' => $date->setTime(11, 20),
                    'completion_note' => 'اترد عليه وخلص.',
                ])->save();
            }
        }

        // One repeating task: the weekly review is a habit, not a one-off.
        $recurrence->createTask([
            'user_id' => $user->id,
            'category_id' => $categories['personal']->id,
            'title' => 'راجع أهداف الأسبوع',
            'due_date' => $today->format('Y-m-d'),
            'due_time' => '17:00',
            'due_timezone' => $user->timezoneName(),
            'priority' => 'normal',
            'reminder_lead_minutes' => 30,
            'recurrence' => 'weekly',
            'recurrence_days' => [4],
        ], $user);
    }

    /** @param  array<string, Category>  $categories */
    private function lightWeekFor(User $user, array $categories): void
    {
        $recurrence = app(RecurrenceService::class);
        $today = CarbonImmutable::now($user->timezoneName())->startOfDay();

        foreach ([0, 1, 2] as $offset) {
            $recurrence->createBlock([
                'user_id' => $user->id,
                'title' => 'مذاكرة',
                'category_id' => $categories['study']->id,
                'date' => $today->addDays($offset)->format('Y-m-d'),
                'start_time' => '17:00',
                'end_time' => '18:30',
                'timezone' => $user->timezoneName(),
                'reminder_lead_minutes' => 10,
            ], $user);
        }

        $recurrence->createTask([
            'user_id' => $user->id,
            'category_id' => $categories['study']->id,
            'title' => 'سلّم الواجب',
            'due_date' => $today->addDay()->format('Y-m-d'),
            'due_time' => '20:00',
            'due_timezone' => $user->timezoneName(),
            'priority' => 'high',
            'reminder_lead_minutes' => 60,
        ], $user);
    }
}
