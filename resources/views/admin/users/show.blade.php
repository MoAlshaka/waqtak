@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $start = \Carbon\CarbonImmutable::parse($week['start'], $week['timezone']);
    $end = \Carbon\CarbonImmutable::parse($week['end'], $week['timezone']);
    $now = \Carbon\CarbonImmutable::now();
@endphp

@section('title', $user->name)
@section('topbar', __('Read-only schedule'))

@section('content')
    <div class="page-head">
        <div class="row" style="gap:14px;align-items:center">
            <span class="avatar" style="width:52px;height:52px;flex-basis:52px;font-size:20px">{{ mb_substr($user->name, 0, 1) }}</span>
            <div>
                <h1 class="page-title">{{ $user->name }}</h1>
                <p class="page-sub">{{ $user->email }} · {{ $user->timezone }} · {{ ucfirst($user->plan) }}</p>
            </div>
        </div>
        <div class="page-head-actions">
            <a class="btn btn-sm" href="{{ route('admin.users.index') }}">{{ __('Back to users') }}</a>
            <span class="badge {{ $user->status }}">{{ $user->status === 'active' ? __('Active') : __('Suspended') }}</span>
        </div>
    </div>

    <div class="stat-row">
        <div class="stat"><span class="stat-label"><x-icon name="grid" />{{ __('Blocks') }}</span><span class="stat-value">{{ $counts['blocks'] }}</span></div>
        <div class="stat"><span class="stat-label"><x-icon name="tasks" />{{ __('Tasks') }}</span><span class="stat-value">{{ $counts['tasks'] }}</span></div>
        <div class="stat"><span class="stat-label"><x-icon name="check" />{{ __('Open tasks') }}</span><span class="stat-value">{{ $counts['open_tasks'] }}</span></div>
        <div class="stat good"><span class="stat-label"><x-icon name="bell" />{{ __('Reminders sent') }}</span><span class="stat-value">{{ $counts['reminders_sent'] }}</span></div>
    </div>

    <div class="week-head">
        <span class="week-range">
            {{ __('Week of') }} {{ \App\Support\Dates::medium($start, $locale) }} — {{ \App\Support\Dates::medium($end, $locale) }}
        </span>
        <div class="page-head-actions">
            <a class="btn btn-sm" href="{{ route('admin.users.show', ['user' => $user, 'start' => $start->subWeek()->format('Y-m-d')]) }}">‹</a>
            <a class="btn btn-sm" href="{{ route('admin.users.show', $user) }}">{{ __('This week') }}</a>
            <a class="btn btn-sm" href="{{ route('admin.users.show', ['user' => $user, 'start' => $start->addWeek()->format('Y-m-d')]) }}">›</a>
        </div>
    </div>

    <div class="week-grid">
        @foreach ($week['days'] as $day)
            @php($dayDate = \Carbon\CarbonImmutable::parse($day['date'], $week['timezone']))
            <div class="week-col {{ $day['is_today'] ? 'is-today' : '' }}">
                <div class="week-day-head">
                    <span class="week-day-name">{{ \App\Support\Dates::weekday($dayDate, $locale) }}</span>
                    <span class="week-day-date">{{ \App\Support\Dates::medium($dayDate, $locale) }}</span>
                </div>
                <div class="week-body">
                    @forelse ($day['blocks'] as $block)
                        <div class="week-card {{ $block->isNow($now) ? 'is-now' : '' }}"
                             style="--block-color: {{ $block->category?->color ?? '#5B8CFF' }}">
                            <span class="t">{{ $block->title }}</span>
                            <span class="h tnum">{{ \App\Support\WallClock::shortTime($block->start_time) }}–{{ \App\Support\WallClock::shortTime($block->end_time) }}</span>
                        </div>
                    @empty
                        <div class="week-empty">{{ __('Free') }}</div>
                    @endforelse
                    @foreach ($day['tasks'] as $task)
                        <div class="week-task {{ $task->done ? 'done' : '' }}">
                            <span class="priority {{ $task->priority }}"></span>
                            <span>{{ $task->title }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <p class="hint" style="margin-top:16px">{{ __('This view is read-only. Nothing here can be edited by an administrator.') }}</p>
@endsection
