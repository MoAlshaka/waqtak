<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Services\ScheduleService;
use App\Support\WallClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private ScheduleService $schedule) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->withCount([
                'timeBlocks',
                'tasks',
                'tasks as done_tasks_count' => fn ($query) => $query->where('done', true),
            ])
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'stats' => [
                'total' => User::count(),
                'active' => User::where('status', 'active')->count(),
                'suspended' => User::where('status', 'suspended')->count(),
                'blocks' => TimeBlock::count(),
                'tasks' => Task::count(),
            ],
            'locale' => app()->getLocale(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'plan' => ['required', 'in:free,pro,team'],
            'timezone' => ['nullable', 'string', 'timezone'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'timezone' => WallClock::safeTimezone($data['timezone'] ?? WallClock::DEFAULT_TIMEZONE),
            'locale' => 'ar',
            'role' => 'user',
            'status' => 'active',
            'plan' => $data['plan'],
        ]);

        return back()->with('status', __('User created.'));
    }

    public function show(Request $request, User $user): View
    {
        $week = $this->schedule->week($user, $request->query('start'));

        return view('admin.users.show', [
            'user' => $user,
            'week' => $week,
            'locale' => app()->getLocale(),
            'counts' => [
                'blocks' => $user->timeBlocks()->count(),
                'tasks' => $user->tasks()->count(),
                'open_tasks' => $user->tasks()->where('done', false)->count(),
                'reminders_sent' => $user->reminders()->where('status', 'sent')->count(),
            ],
        ]);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,suspended'],
        ]);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['status' => __('You cannot suspend your own account.')]);
        }

        $user->update(['status' => $data['status']]);

        return back()->with('status', $data['status'] === 'active'
            ? __('User activated.')
            : __('User suspended.'));
    }

    public function updatePlan(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['required', 'in:free,pro,team'],
        ]);

        $user->update(['plan' => $data['plan']]);

        return back()->with('status', __('Plan updated.'));
    }
}
