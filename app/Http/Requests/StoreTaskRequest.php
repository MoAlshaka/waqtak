<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'due_time' => ['nullable', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'category_id' => ['nullable', 'integer'],
            'priority' => ['nullable', Rule::in(Task::PRIORITIES)],
            'reminder_lead_minutes' => ['nullable', 'integer', 'min:-1', 'max:10080'],
            'recurrence' => ['nullable', Rule::in(['none', 'daily', 'weekly'])],
            'recurrence_days' => ['nullable', 'array', 'max:7'],
            'recurrence_days.*' => ['integer', 'min:1', 'max:7'],
            'timezone' => ['nullable', 'string', 'timezone'],
        ];
    }
}
