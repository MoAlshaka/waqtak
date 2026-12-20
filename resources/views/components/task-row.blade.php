@props(['task', 'locale' => 'ar'])

@php
    $overdue = $task->isOverdue();
@endphp

<div class="task-item {{ $task->done ? 'is-done' : '' }}">
    <form method="POST" action="{{ $task->done ? route('tasks.reopen', $task) : route('tasks.complete', $task) }}">
        @csrf
        <button type="submit" class="task-check" title="{{ $task->done ? __('Reopen') : __('Mark done') }}">
            <x-icon name="check" />
        </button>
    </form>

    <div class="task-main">
        <div class="task-title">{{ $task->title }}</div>
        <div class="task-meta">
            <span class="priority {{ $task->priority }}"></span>
            <span class="{{ $overdue ? 'late' : '' }}">
                {{ \App\Support\Dates::weekdayShort($task->localDue(), $locale) }}
                {{ \App\Support\Dates::medium($task->localDue(), $locale) }} ·
                {{ \App\Support\WallClock::shortTime($task->due_time) }}
            </span>
            @if (! $task->done)
                <span class="{{ $overdue ? 'late' : 'dim' }}">{{ \App\Support\Dates::relative($task->due_at, $locale) }}</span>
            @endif
            @if ($task->category)
                <span class="chip category" style="--chip-color: {{ $task->category->color }}">
                    <span class="dot"></span>{{ $task->category->name }}
                </span>
            @endif
        </div>
        @if ($task->completion_note)
            <div class="task-note">{{ $task->completion_note }}</div>
        @endif
    </div>
</div>
