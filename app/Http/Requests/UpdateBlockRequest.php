<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateBlockRequest extends StoreBlockRequest
{
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'date' => ['sometimes', 'date_format:Y-m-d'],
            'start_time' => ['sometimes', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['sometimes', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'category_id' => ['nullable', 'integer'],
            'reminder_lead_minutes' => ['sometimes', 'integer', 'min:-1', 'max:1440'],
            'recurrence' => ['sometimes', Rule::in(['none', 'daily', 'weekly'])],
            'recurrence_days' => ['nullable', 'array', 'max:7'],
            'recurrence_days.*' => ['integer', 'min:1', 'max:7'],
            'scope' => ['nullable', Rule::in(['single', 'series'])],
        ];
    }
}
