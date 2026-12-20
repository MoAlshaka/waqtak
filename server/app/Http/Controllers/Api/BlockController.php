<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBlockRequest;
use App\Http\Requests\UpdateBlockRequest;
use App\Http\Resources\BlockResource;
use App\Models\Category;
use App\Models\TimeBlock;
use App\Models\User;
use App\Services\RecurrenceService;
use App\Support\WallClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BlockController extends Controller
{
    public function __construct(private RecurrenceService $recurrence) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $timezone = $user->timezoneName();

        $query = TimeBlock::forUser($user->id)->with('category');

        if ($date = $request->query('date')) {
            $start = CarbonImmutable::parse($date, $timezone)->startOfDay();
            $query->overlappingUtc($start->utc(), $start->addDay()->utc());
        } elseif ($request->query('from') || $request->query('to')) {
            $from = CarbonImmutable::parse($request->query('from') ?? $request->query('to'), $timezone)->startOfDay();
            $to = CarbonImmutable::parse($request->query('to') ?? $request->query('from'), $timezone)->startOfDay()->addDay();
            $query->overlappingUtc($from->utc(), $to->utc());
        } else {
            $start = CarbonImmutable::now($timezone)->startOfDay();
            $query->overlappingUtc($start->utc(), $start->addDay()->utc());
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', (int) $categoryId);
        }

        return response()->json([
            'blocks' => BlockResource::collection($query->orderBy('starts_at')->get()),
        ]);
    }

    public function store(StoreBlockRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (isset($data['category_id'])) {
            $this->assertCategory($request, $data['category_id']);
        }

        $block = $this->recurrence->createBlock($this->attributes($data, $user), $user);

        return response()->json([
            'block' => new BlockResource($block->load('category')),
            'created_count' => $block->series_id
                ? TimeBlock::where('series_id', $block->series_id)->count()
                : 1,
        ], 201);
    }

    public function show(Request $request, TimeBlock $block): JsonResponse
    {
        $this->guard($request, $block);

        return response()->json(['block' => new BlockResource($block->load('category'))]);
    }

    public function update(UpdateBlockRequest $request, TimeBlock $block): JsonResponse
    {
        $this->guard($request, $block);

        $data = $request->validated();
        $scope = $data['scope'] ?? 'single';
        unset($data['scope']);

        if (isset($data['category_id'])) {
            $this->assertCategory($request, $data['category_id']);
        }

        if ($scope === 'series' && $block->series_id) {
            $this->updateSeries($block, $data);
        } else {
            $block->update($this->attributes($data, $request->user(), $block, partial: true));
        }

        return response()->json(['block' => new BlockResource($block->fresh()->load('category'))]);
    }

    public function destroy(Request $request, TimeBlock $block): JsonResponse
    {
        $this->guard($request, $block);

        $scope = $request->query('scope', 'single');

        if ($scope === 'series' && $block->series_id) {
            $deleted = TimeBlock::where('series_id', $block->series_id)->delete();

            return response()->json(['message' => 'Series deleted.', 'deleted_count' => $deleted]);
        }

        $block->delete();

        return response()->json(['message' => 'Block deleted.', 'deleted_count' => 1]);
    }

    private function updateSeries(TimeBlock $block, array $data): void
    {
        $instances = TimeBlock::where('series_id', $block->series_id)
            ->where('date', '>=', $block->date->format('Y-m-d'))
            ->get();

        foreach ($instances as $instance) {
            $instance->update($this->attributes($data, $instance->user, $instance, partial: true));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(array $data, User $user, ?TimeBlock $existing = null, bool $partial = false): array
    {
        $timezone = WallClock::safeTimezone($data['timezone'] ?? $existing?->timezone ?? $user->timezoneName());

        $attributes = [
            'category_id' => $data['category_id'] ?? $existing?->category_id,
            'title' => $data['title'] ?? $existing?->title,
            'notes' => $data['notes'] ?? $existing?->notes,
            'date' => $data['date'] ?? $existing?->date?->format('Y-m-d') ?? $user->localToday(),
            'start_time' => $data['start_time'] ?? $existing?->start_time ?? '09:00',
            'end_time' => $data['end_time'] ?? $existing?->end_time ?? '10:00',
            'timezone' => $timezone,
            'reminder_lead_minutes' => $data['reminder_lead_minutes'] ?? $existing?->reminder_lead_minutes ?? 10,
            'recurrence' => $data['recurrence'] ?? $existing?->recurrence ?? 'none',
            'recurrence_days' => $data['recurrence_days'] ?? $existing?->recurrence_days,
        ];

        if ($partial) {
            // Only touch what the client actually sent, so a 0 lead time or an
            // emptied note is applied instead of being filtered away.
            $touched = [];

            foreach (array_keys($data) as $key) {
                if ($key === 'timezone') {
                    $touched['timezone'] = $attributes['timezone'];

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

    private function guard(Request $request, TimeBlock $block): void
    {
        abort_unless($block->user_id === $request->user()->id, 404);
    }
}
