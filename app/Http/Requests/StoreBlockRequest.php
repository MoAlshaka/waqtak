<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlockRequest extends FormRequest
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
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['required', 'regex:/^\d{1,2}:\d{2}(:\d{2})?$/'],
            'category_id' => ['nullable', 'integer'],
            'reminder_lead_minutes' => ['nullable', 'integer', 'min:-1', 'max:1440'],
            'recurrence' => ['nullable', Rule::in(['none', 'daily', 'weekly'])],
            'recurrence_days' => ['nullable', 'array', 'max:7'],
            'recurrence_days.*' => ['integer', 'min:1', 'max:7'],
            'timezone' => ['nullable', 'string', 'timezone'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_time.regex' => 'Time must look like 15:00 or 15:00:00.',
            'end_time.regex' => 'Time must look like 17:00 or 17:00:00.',
            'recurrence.in' => 'Recurrence must be none, daily or weekly.',
        ];
    }
}
