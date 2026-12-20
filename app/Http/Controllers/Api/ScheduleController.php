<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BlockResource;
use App\Http\Resources\TaskResource;
use App\Models\TimeBlock;
use App\Services\ScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __construct(private ScheduleService $schedule) {}

    public function today(Request $request): JsonResponse
    {
        return $this->day($request);
    }

    public function day(Request $request): JsonResponse
    {
        $user = $request->user();
        $day = $this->schedule->day($user, $request->query('date'));

        return response()->json($this->payload($day));
    }

    public function week(Request $request): JsonResponse
    {
        $user = $request->user();
        $week = $this->schedule->week($user, $request->query('start'));

        return response()->json([
            'start' => $week['start'],
            'end' => $week['end'],
            'timezone' => $week['timezone'],
            'summary' => $week['summary'],
            'days' => array_map(fn (array $day) => [
                'date' => $day['date'],
                'day_of_week' => $day['day_of_week'],
                'is_today' => $day['is_today'],
                'blocks' => BlockResource::collection($day['blocks']),
                'tasks' => TaskResource::collection($day['tasks']),
            ], $week['days']),
        ]);
    }

    private function payload(array $day): array
    {
        $blocks = BlockResource::collection($day['blocks'])->resolve();
        $currentId = $day['summary']['current_block_id'];

        $current = collect($blocks)->firstWhere('id', $currentId);

        return [
            'date' => $day['date'],
            'timezone' => $day['timezone'],
            'now' => CarbonImmutable::now()->utc()->toIso8601String(),
            'summary' => $day['summary'],
            'current_block' => $current,
            'blocks' => $blocks,
            'tasks' => TaskResource::collection($day['tasks'])->resolve(),
        ];
    }
}
