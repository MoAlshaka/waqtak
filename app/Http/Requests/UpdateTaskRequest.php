<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends StoreTaskRequest
{
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['sometimes', 'date_format:Y-m-d'],
            'due_time' => ['sometimes', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'category_id' => ['nullable', 'integer'],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'reminder_lead_minutes' => ['sometimes', 'integer', 'min:-1', 'max:10080'],
            'recurrence' => ['sometimes', Rule::in(['none', 'daily', 'weekly'])],
            'recurrence_days' => ['nullable', 'array', 'max:7'],
            'recurrence_days.*' => ['integer', 'min:1', 'max:7'],
            'scope' => ['nullable', Rule::in(['single', 'series'])],
        ];
    }
}
