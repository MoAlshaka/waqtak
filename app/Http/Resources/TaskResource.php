<?php

namespace App\Http\Resources;

use App\Support\WallClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'notes' => $this->notes,
            'due_date' => $this->due_date->format('Y-m-d'),
            'due_time' => WallClock::shortTime($this->due_time),
            'due_timezone' => $this->due_timezone,
            'due_at' => $this->due_at->utc()->toIso8601String(),
            'local_due' => $this->localDue()->toIso8601String(),
            'priority' => $this->priority,
            'done' => $this->done,
            'completed_at' => $this->completed_at?->utc()->toIso8601String(),
            'completion_note' => $this->completion_note,
            'is_overdue' => $this->isOverdue(CarbonImmutable::now('UTC')),
            'reminder_lead_minutes' => $this->reminder_lead_minutes,
            'recurrence' => $this->recurrence,
            'recurrence_days' => $this->recurrence_days,
            'series_id' => $this->series_id,
            'category' => $this->whenLoaded('category', fn () => $this->category
                ? new CategoryResource($this->category)
                : null),
        ];
    }
}
