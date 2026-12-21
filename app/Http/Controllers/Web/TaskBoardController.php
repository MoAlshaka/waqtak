<?php

namespace App\Http\Controllers\Web;

use Carbon\CarbonImmutable;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Task;
use App\Services\RecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskBoardController extends Controller
{
    public function __construct(private RecurrenceService $recurrence) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->query('filter', 'open');

        $query = Task::forUser($user->id)->with('category');

        match ($filter) {
            'done' => $query->where('done', true)->orderByDesc('completed_at'),
            'all' => $query->orderBy('due_at'),
            'overdue' => $query->where('done', false)->where('due_at', '<', CarbonImmutable::now('UTC'))->orderBy('due_at'),
            default => $query->where('done', false)->orderBy('due_at'),
        };

        return view('tasks', [
            'tasks' => $query->limit(200)->get(),
            'filter' => $filter,
            'categories' => Category::where('user_id', $user->id)->orderBy('sort_order')->get(),
            'locale' => app()->getLocale(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $user = $request->user();

        $this->recurrence->createTask([
            'category_id' => $this->categoryId($request, $data['category_id'] ?? null),
            'title' => $data['title'],
            'notes' => $data['notes'] ?? null,
            'due_date' => $data['due_date'],
            'due_time' => $data['due_time'] ?? '18:00',
            'due_timezone' => $user->timezoneName(),
            'priority' => $data['priority'] ?? 'normal',
            'reminder_lead_minutes' => $data['reminder_lead_minutes'] ?? 30,
            'recurrence' => $data['recurrence'] ?? 'none',
            'recurrence_days' => ($data['recurrence'] ?? 'none') === 'weekly' ? ($data['recurrence_days'] ?? []) : null,
        ], $user);

        return back()->with('status', __('Task added.'));
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        abort_unless($task->user_id === $request->user()->id, 404);

        $data = $this->validated($request, updating: true);

        $attributes = array_filter([
            'title' => $data['title'] ?? null,
            'notes' => $data['notes'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'due_time' => $data['due_time'] ?? null,
            'priority' => $data['priority'] ?? null,
            'reminder_lead_minutes' => $data['reminder_lead_minutes'] ?? null,
            'category_id' => array_key_exists('category_id', $data)
                ? $this->categoryId($request, $data['category_id'])
                : null,
        ], fn ($value) => $value !== null);

        $task->update($attributes);

        return back()->with('status', __('Task updated.'));
    }

    public function complete(Request $request, Task $task): RedirectResponse
    {
        abort_unless($task->user_id === $request->user()->id, 404);

        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        $task->forceFill([
            'done' => true,
            'completed_at' => now(),
            'completion_note' => $data['note'] ?? null,
        ])->save();

        return back()->with('status', __('Nice. Task marked done.'));
    }

    public function reopen(Request $request, Task $task): RedirectResponse
    {
        abort_unless($task->user_id === $request->user()->id, 404);

        $task->forceFill(['done' => false, 'completed_at' => null, 'completion_note' => null])->save();

        return back()->with('status', __('Task reopened.'));
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        abort_unless($task->user_id === $request->user()->id, 404);

        if ($request->query('scope') === 'series' && $task->series_id) {
            Task::where('series_id', $task->series_id)->delete();
        } else {
            $task->delete();
        }

        return back()->with('status', __('Task deleted.'));
    }

    private function validated(Request $request, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return $request->validate([
            'title' => [$required, 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'due_date' => [$required, 'date_format:Y-m-d'],
            'due_time' => ['nullable', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'category_id' => ['nullable', 'integer'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'reminder_lead_minutes' => ['nullable', 'integer', 'min:-1', 'max:10080'],
            'recurrence' => ['nullable', 'in:none,daily,weekly'],
            'recurrence_days' => ['nullable', 'array'],
            'recurrence_days.*' => ['integer', 'min:1', 'max:7'],
        ]);
    }

    private function categoryId(Request $request, ?int $categoryId): ?int
    {
        if (! $categoryId) {
            return null;
        }

        return Category::where('user_id', $request->user()->id)->whereKey($categoryId)->exists()
            ? $categoryId
            : null;
    }
}
