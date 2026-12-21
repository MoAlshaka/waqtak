<?php

namespace App\Http\Resources;

use App\Support\WallClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BlockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $now = CarbonImmutable::now('UTC');

        return [
            'id' => $this->id,
            'title' => $this->title,
            'notes' => $this->notes,
            'date' => $this->date->format('Y-m-d'),
            'start_time' => WallClock::shortTime($this->start_time),
            'end_time' => WallClock::shortTime($this->end_time),
            'timezone' => $this->timezone,
            'starts_at' => $this->starts_at->utc()->toIso8601String(),
            'ends_at' => $this->ends_at->utc()->toIso8601String(),
            'local_start' => $this->localStart()->toIso8601String(),
            'local_end' => $this->localEnd()->toIso8601String(),
            'duration_minutes' => $this->durationMinutes(),
            'reminder_lead_minutes' => $this->reminder_lead_minutes,
            'recurrence' => $this->recurrence,
            'recurrence_days' => $this->recurrence_days,
            'series_id' => $this->series_id,
            'is_now' => $this->isNow($now),
            'is_past' => $this->ends_at->lessThan($now),
            'category' => $this->whenLoaded('category', fn () => $this->category
                ? new CategoryResource($this->category)
                : null),
        ];
    }
}
