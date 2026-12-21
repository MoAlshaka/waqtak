<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use App\Services\RecurrenceService;
use App\Support\WallClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    public function __construct(private RecurrenceService $recurrence) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $timezone = $user->timezoneName();
        $query = Task::forUser($user->id)->with('category');

        $status = $request->query('status', 'open');

        if ($status === 'open') {
            $query->where('done', false);
        } elseif ($status === 'done') {
            $query->where('done', true);
        }

        if ($date = $request->query('date')) {
            $start = CarbonImmutable::parse($date, $timezone)->startOfDay();
            $query->dueBetween($start->utc(), $start->addDay()->utc());
        } elseif ($request->query('from') || $request->query('to')) {
            $from = CarbonImmutable::parse($request->query('from') ?? $request->query('to'), $timezone)->startOfDay();
            $to = CarbonImmutable::parse($request->query('to') ?? $request->query('from'), $timezone)->startOfDay()->addDay();
            $query->dueBetween($from->utc(), $to->utc());
        }

        if ($request->boolean('overdue')) {
            $query->where('done', false)->where('due_at', '<', CarbonImmutable::now('UTC'));
        }

        if ($priority = $request->query('priority')) {
            $query->where('priority', $priority);
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', (int) $categoryId);
        }

        $tasks = $query->orderBy('due_at')->limit((int) $request->query('limit', 200))->get();

        return response()->json(['tasks' => TaskResource::collection($tasks)]);
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (isset($data['category_id'])) {
            $this->assertCategory($request, $data['category_id']);
        }

        $task = $this->recurrence->createTask($this->attributes($data, $user), $user);

        return response()->json([
            'task' => new TaskResource($task->load('category')),
            'created_count' => $task->series_id ? Task::where('series_id', $task->series_id)->count() : 1,
        ], 201);
    }

    public function show(Request $request, Task $task): JsonResponse
    {
        $this->guard($request, $task);

        return response()->json(['task' => new TaskResource($task->load('category'))]);
    }

    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $this->guard($request, $task);

        $data = $request->validated();
        $scope = $data['scope'] ?? 'single';
        unset($data['scope']);

        if (isset($data['category_id'])) {
            $this->assertCategory($request, $data['category_id']);
        }

        if ($scope === 'series' && $task->series_id) {
            $instances = Task::where('series_id', $task->series_id)
                ->where('due_date', '>=', $task->due_date->format('Y-m-d'))
                ->get();

            foreach ($instances as $instance) {
                $instance->update($this->attributes($data, $instance->user, $instance, partial: true));
            }
        } else {
            $task->update($this->attributes($data, $request->user(), $task, partial: true));
        }

        return response()->json(['task' => new TaskResource($task->fresh()->load('category'))]);
    }

    public function complete(Request $request, Task $task): JsonResponse
    {
        $this->guard($request, $task);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $task->forceFill([
            'done' => true,
            'completed_at' => now(),
            'completion_note' => $data['note'] ?? null,
        ])->save();

        return response()->json(['task' => new TaskResource($task->fresh()->load('category'))]);
    }

    public function reopen(Request $request, Task $task): JsonResponse
    {
        $this->guard($request, $task);

        $task->forceFill([
            'done' => false,
            'completed_at' => null,
            'completion_note' => null,
        ])->save();

        return response()->json(['task' => new TaskResource($task->fresh()->load('category'))]);
    }

    public function destroy(Request $request, Task $task): JsonResponse
    {
        $this->guard($request, $task);

        $scope = $request->query('scope', 'single');

        if ($scope === 'series' && $task->series_id) {
            $deleted = Task::where('series_id', $task->series_id)->delete();

            return response()->json(['message' => 'Series deleted.', 'deleted_count' => $deleted]);
        }

        $task->delete();

        return response()->json(['message' => 'Task deleted.', 'deleted_count' => 1]);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(array $data, User $user, ?Task $existing = null, bool $partial = false): array
    {
        $timezone = WallClock::safeTimezone($data['timezone'] ?? $existing?->due_timezone ?? $user->timezoneName());

        $attributes = [
            'category_id' => $data['category_id'] ?? $existing?->category_id,
            'title' => $data['title'] ?? $existing?->title,
            'notes' => $data['notes'] ?? $existing?->notes,
            'due_date' => $data['due_date'] ?? $existing?->due_date?->format('Y-m-d') ?? $user->localToday(),
            'due_time' => $data['due_time'] ?? $existing?->due_time ?? '18:00',
            'due_timezone' => $timezone,
            'priority' => $data['priority'] ?? $existing?->priority ?? 'normal',
            'reminder_lead_minutes' => $data['reminder_lead_minutes'] ?? $existing?->reminder_lead_minutes ?? 30,
            'recurrence' => $data['recurrence'] ?? $existing?->recurrence ?? 'none',
            'recurrence_days' => $data['recurrence_days'] ?? $existing?->recurrence_days,
        ];

        if ($partial) {
            $touched = [];

            foreach (array_keys($data) as $key) {
                if ($key === 'timezone') {
                    $touched['due_timezone'] = $attributes['due_timezone'];

                    continue;
                }

                if (array_key_exists($key, $attributes)) {
                    $touched[$key] = $attributes[$key];
                }
            }

            return $touched;
        }

        return $attributes;
    }

    private function assertCategory(Request $request, ?int $categoryId): void
    {
        if ($categoryId === null) {
            return;
        }

        $exists = Category::where('user_id', $request->user()->id)->whereKey($categoryId)->exists();

        if (! $exists) {
            throw ValidationException::withMessages(['category_id' => ['Unknown category.']]);
        }
    }

    private function guard(Request $request, Task $task): void
    {
        abort_unless($task->user_id === $request->user()->id, 404);
    }
}
