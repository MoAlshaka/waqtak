@php
    $isEdit = isset($block) && $block;
    $action = $isEdit ? route('blocks.update', $block) : route('blocks.store');
    $locale = app()->getLocale();
    $weekdays = [1 => __('Mon'), 2 => __('Tue'), 3 => __('Wed'), 4 => __('Thu'), 5 => __('Fri'), 6 => __('Sat'), 7 => __('Sun')];
@endphp

<form method="POST" action="{{ $action }}" class="stack" id="block-form">
    @csrf
    @if ($isEdit)
        @method('PATCH')
    @endif

    <div class="form-grid">
        <div class="field span-2">
            <label for="block-title">{{ __('What are you doing?') }}</label>
            <input class="input" id="block-title" name="title" required maxlength="160"
                   placeholder="{{ __('Deep work on the client deck') }}"
                   value="{{ old('title', $isEdit ? $block->title : '') }}">
        </div>

        <div class="field">
            <label for="block-date">{{ __('Date') }}</label>
            <input class="input" type="date" id="block-date" name="date" required
                   value="{{ old('date', $isEdit ? $block->date->format('Y-m-d') : $defaultDate) }}">
        </div>

        <div class="field">
            <label for="block-category">{{ __('Category') }}</label>
            <select class="select" id="block-category" name="category_id">
                <option value="">{{ __('No category') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}"
                        @selected(old('category_id', $isEdit ? $block->category_id : null) == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="block-start">{{ __('From') }}</label>
            <input class="input" type="time" id="block-start" name="start_time" required
                   value="{{ old('start_time', $isEdit ? \App\Support\WallClock::shortTime($block->start_time) : '09:00') }}">
        </div>

        <div class="field">
            <label for="block-end">{{ __('To') }}</label>
            <input class="input" type="time" id="block-end" name="end_time" required
                   value="{{ old('end_time', $isEdit ? \App\Support\WallClock::shortTime($block->end_time) : '10:30') }}">
        </div>

        <div class="field">
            <label for="block-lead">{{ __('Reminder') }}</label>
            <select class="select" id="block-lead" name="reminder_lead_minutes">
                @foreach ([-1, 0, 5, 10, 15, 30, 60] as $lead)
                    <option value="{{ $lead }}" @selected(old('reminder_lead_minutes', $isEdit ? $block->reminder_lead_minutes : 10) == $lead)>
                        {{ $lead < 0 ? __('No reminder') : ($lead === 0 ? __('On time') : $lead.' '.__('min before')) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="block-recurrence">{{ __('Repeat') }}</label>
            <select class="select" id="block-recurrence" name="recurrence" data-recurrence>
                <option value="none" @selected(old('recurrence', $isEdit ? $block->recurrence : 'none') === 'none')>{{ __('Never') }}</option>
                <option value="daily" @selected(old('recurrence', $isEdit ? $block->recurrence : 'none') === 'daily')>{{ __('Daily') }}</option>
                <option value="weekly" @selected(old('recurrence', $isEdit ? $block->recurrence : 'none') === 'weekly')>{{ __('Weekly') }}</option>
            </select>
        </div>

        <div class="field span-2" data-recurrence-days
             @if (old('recurrence', $isEdit ? $block->recurrence : 'none') !== 'weekly') hidden @endif>
            <label>{{ __('Which days?') }}</label>
            <div class="days-picker">
                @foreach ($weekdays as $iso => $label)
                    <label>
                        <input type="checkbox" name="recurrence_days[]" value="{{ $iso }}"
                            @checked(in_array($iso, old('recurrence_days', $isEdit ? ($block->recurrence_days ?? []) : [1, 3, 5])))>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="field span-2">
            <label for="block-notes">{{ __('Notes') }}</label>
            <textarea class="textarea" id="block-notes" name="notes" maxlength="2000"
                      placeholder="{{ __('Optional') }}">{{ old('notes', $isEdit ? $block->notes : '') }}</textarea>
        </div>
    </div>

    <div class="field" data-scope-field @if (! ($isEdit && $block->series_id)) hidden @endif>
        <label>{{ __('This block repeats') }}</label>
        <select class="select" name="scope">
            <option value="single">{{ __('Only this one') }}</option>
            <option value="series">{{ __('The whole series') }}</option>
        </select>
    </div>

    <div class="row" style="justify-content:flex-end;gap:8px">
        @if ($isEdit)
            <a class="btn btn-ghost" href="{{ route('dashboard') }}">{{ __('Cancel') }}</a>
        @endif
        <button class="btn btn-primary" type="submit">
            <x-icon name="check" />{{ $isEdit ? __('Save changes') : __('Add block') }}
        </button>
    </div>
</form>
