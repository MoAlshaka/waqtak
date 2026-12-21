<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\TimeBlock;
use App\Services\RecurrenceService;
use App\Services\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private ScheduleService $schedule,
        private RecurrenceService $recurrence,
    ) {}

    public function today(Request $request): View
    {
        $user = $request->user();
        $day = $this->schedule->day($user, $request->query('date'));

        return view('today', [
            'day' => $day,
            'categories' => $this->categories($request),
            'locale' => app()->getLocale(),
        ]);
    }

    public function week(Request $request): View
    {
        $user = $request->user();
        $week = $this->schedule->week($user, $request->query('start'));

        return view('week', [
            'week' => $week,
            'categories' => $this->categories($request),
            'locale' => app()->getLocale(),
        ]);
    }

    public function storeBlock(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $this->recurrence->createBlock(
            $this->attributes($data, $request),
            $request->user(),
        );

        return back()->with('status', __('Block added.'));
    }

    public function updateBlock(Request $request, TimeBlock $block): RedirectResponse
    {
        abort_unless($block->user_id === $request->user()->id, 404);

        $data = $this->validated($request, updating: true);
        $scope = $data['scope'] ?? 'single';
        unset($data['scope']);

        $attributes = $this->attributes($data, $request, $block);

        if ($scope === 'series' && $block->series_id) {
            // Each instance keeps its own date; the rest of the shape is shared.
            unset($attributes['date']);

            foreach (TimeBlock::where('series_id', $block->series_id)->get() as $instance) {
                $instance->update($attributes);
            }
        } else {
            $block->update($attributes);
        }

        return back()->with('status', __('Block updated.'));
    }

    public function destroyBlock(Request $request, TimeBlock $block): RedirectResponse
    {
        abort_unless($block->user_id === $request->user()->id, 404);

        if ($request->query('scope') === 'series' && $block->series_id) {
            TimeBlock::where('series_id', $block->series_id)->delete();
        } else {
            $block->delete();
        }

        return back()->with('status', __('Block deleted.'));
    }

    private function validated(Request $request, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return $request->validate([
            'title' => [$required, 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'date' => [$required, 'date_format:Y-m-d'],
            'start_time' => [$required, 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'end_time' => [$required, 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'category_id' => ['nullable', 'integer'],
            'reminder_lead_minutes' => ['nullable', 'integer', 'min:-1', 'max:1440'],
            'recurrence' => ['nullable', 'in:none,daily,weekly'],
            'recurrence_days' => ['nullable', 'array'],
            'recurrence_days.*' => ['integer', 'min:1', 'max:7'],
            'scope' => ['nullable', 'in:single,series'],
        ]);
    }

    private function attributes(array $data, Request $request, ?TimeBlock $existing = null): array
    {
        $categoryId = $data['category_id'] ?? $existing?->category_id;

        if ($categoryId && ! Category::where('user_id', $request->user()->id)->whereKey($categoryId)->exists()) {
            $categoryId = null;
        }

        $recurrence = $data['recurrence'] ?? $existing?->recurrence ?? 'none';

        return [
            'category_id' => $categoryId,
            'title' => $data['title'] ?? $existing?->title,
            'notes' => $data['notes'] ?? $existing?->notes,
            'date' => $data['date'] ?? $existing?->date?->format('Y-m-d') ?? $request->user()->localToday(),
            'start_time' => $data['start_time'] ?? $existing?->start_time ?? '09:00',
            'end_time' => $data['end_time'] ?? $existing?->end_time ?? '10:00',
            'timezone' => $request->user()->timezoneName(),
            'reminder_lead_minutes' => $data['reminder_lead_minutes'] ?? $existing?->reminder_lead_minutes ?? 10,
            'recurrence' => $recurrence,
            'recurrence_days' => $recurrence === 'weekly' ? ($data['recurrence_days'] ?? []) : null,
        ];
    }

    private function categories(Request $request)
    {
        return Category::where('user_id', $request->user()->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
