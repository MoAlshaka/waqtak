@php
    $isEdit = isset($task) && $task;
    $action = $isEdit ? route('tasks.update', $task) : route('tasks.store');
    $weekdays = [1 => __('Mon'), 2 => __('Tue'), 3 => __('Wed'), 4 => __('Thu'), 5 => __('Fri'), 6 => __('Sat'), 7 => __('Sun')];
@endphp

<form method="POST" action="{{ $action }}" class="stack" style="gap:14px" id="task-form">
    @csrf
    @if ($isEdit)
        @method('PATCH')
    @endif

    <div class="field">
        <label for="task-title">{{ __('Task') }}</label>
        <input class="input" id="task-title" name="title" required maxlength="160"
               placeholder="{{ __('Send the invoice to Ahmed') }}"
               value="{{ old('title', $isEdit ? $task->title : '') }}">
    </div>

    <div class="form-grid" style="gap:12px">
        <div class="field">
            <label for="task-date">{{ __('Due date') }}</label>
            <input class="input" type="date" id="task-date" name="due_date" required
                   value="{{ old('due_date', $isEdit ? $task->due_date->format('Y-m-d') : $defaultDate) }}">
        </div>
        <div class="field">
            <label for="task-time">{{ __('Due time') }}</label>
            <input class="input" type="time" id="task-time" name="due_time"
                   value="{{ old('due_time', $isEdit ? \App\Support\WallClock::shortTime($task->due_time) : '18:00') }}">
        </div>
        <div class="field">
            <label for="task-priority">{{ __('Priority') }}</label>
            <select class="select" id="task-priority" name="priority">
                @foreach (['low' => __('Low'), 'normal' => __('Normal'), 'high' => __('High'), 'urgent' => __('Urgent')] as $value => $label)
                    <option value="{{ $value }}" @selected(old('priority', $isEdit ? $task->priority : 'normal') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="task-category">{{ __('Category') }}</label>
            <select class="select" id="task-category" name="category_id">
                <option value="">{{ __('No category') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $isEdit ? $task->category_id : null) == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="task-lead">{{ __('Reminder') }}</label>
            <select class="select" id="task-lead" name="reminder_lead_minutes">
                @foreach ([-1, 0, 10, 30, 60, 180, 1440] as $lead)
                    <option value="{{ $lead }}" @selected(old('reminder_lead_minutes', $isEdit ? $task->reminder_lead_minutes : 30) == $lead)>
                        {{ $lead < 0 ? __('No reminder') : ($lead === 0 ? __('On time') : ($lead === 1440 ? __('A day before') : $lead.' '.__('min before'))) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="task-recurrence">{{ __('Repeat') }}</label>
            <select class="select" id="task-recurrence" name="recurrence" data-recurrence>
                <option value="none" @selected(old('recurrence', $isEdit ? $task->recurrence : 'none') === 'none')>{{ __('Never') }}</option>
                <option value="daily" @selected(old('recurrence', $isEdit ? $task->recurrence : 'none') === 'daily')>{{ __('Daily') }}</option>
                <option value="weekly" @selected(old('recurrence', $isEdit ? $task->recurrence : 'none') === 'weekly')>{{ __('Weekly') }}</option>
            </select>
        </div>
        <div class="field span-2" data-recurrence-days
             @if (old('recurrence', $isEdit ? $task->recurrence : 'none') !== 'weekly') hidden @endif>
            <label>{{ __('Which days?') }}</label>
            <div class="days-picker">
                @foreach ($weekdays as $iso => $label)
                    <label>
                        <input type="checkbox" name="recurrence_days[]" value="{{ $iso }}"
                            @checked(in_array($iso, old('recurrence_days', $isEdit ? ($task->recurrence_days ?? []) : [1])))>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        <div class="field span-2">
            <label for="task-notes">{{ __('Notes') }}</label>
            <textarea class="textarea" id="task-notes" name="notes" maxlength="2000"
                      placeholder="{{ __('Optional') }}">{{ old('notes', $isEdit ? $task->notes : '') }}</textarea>
        </div>
    </div>

    <button class="btn btn-primary" type="submit" style="width:100%">
        <x-icon name="check" />{{ $isEdit ? __('Save changes') : __('Add task') }}
    </button>
</form>
