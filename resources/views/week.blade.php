@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $start = \Carbon\CarbonImmutable::parse($week['start'], $week['timezone']);
    $end = \Carbon\CarbonImmutable::parse($week['end'], $week['timezone']);
    $prev = $start->subWeek()->format('Y-m-d');
    $next = $start->addWeek()->format('Y-m-d');
    $now = \Carbon\CarbonImmutable::now();
@endphp

@section('title', __('Week'))
@section('topbar', __('Week of').' '.\App\Support\Dates::medium($start, $locale))

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">{{ __('Your week') }}</h1>
            <p class="page-sub">
                {{ \App\Support\Dates::medium($start, $locale) }} — {{ \App\Support\Dates::medium($end, $locale) }}
                · {{ $week['summary']['block_count'] }} {{ __('blocks') }}
                · {{ $week['summary']['open_tasks'] }} {{ __('open tasks') }}
            </p>
        </div>
        <div class="page-head-actions">
            <a class="btn btn-sm" href="{{ route('week', ['start' => $prev]) }}"><x-icon name="chevron-left" class="flip" /></a>
            <a class="btn btn-sm" href="{{ route('week') }}">{{ __('This week') }}</a>
            <a class="btn btn-sm" href="{{ route('week', ['start' => $next]) }}"><x-icon name="chevron-right" class="flip" /></a>
        </div>
    </div>

    <div class="week-grid">
        @foreach ($week['days'] as $day)
            @php
                $dayDate = \Carbon\CarbonImmutable::parse($day['date'], $week['timezone']);
                $planned = $day['blocks']->sum(fn ($block) => $block->durationMinutes());
            @endphp
            <div class="week-col {{ $day['is_today'] ? 'is-today' : '' }}">
                <div class="week-day-head">
                    <span class="week-day-name">{{ \App\Support\Dates::weekday($dayDate, $locale) }}</span>
                    <span class="week-day-date">
                        {{ \App\Support\Dates::medium($dayDate, $locale) }}
                        @if ($planned > 0)
                            · {{ round($planned / 60, 1) }}{{ __('h') }}
                        @endif
                    </span>
                </div>
                <div class="week-body">
                    @forelse ($day['blocks'] as $block)
                        <a class="week-card {{ $block->isNow($now) ? 'is-now' : '' }}"
                           href="{{ route('dashboard', ['date' => $day['date']]) }}"
                           style="--block-color: {{ $block->category?->color ?? '#5B8CFF' }}">
                            <span class="t">{{ $block->title }}</span>
                            <span class="h tnum">{{ \App\Support\WallClock::shortTime($block->start_time) }}–{{ \App\Support\WallClock::shortTime($block->end_time) }}</span>
                        </a>
                    @empty
                        @if ($day['tasks']->isEmpty())
                            <div class="week-empty">{{ __('Free') }}</div>
                        @endif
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

    <div class="grid grid-2" style="margin-top:24px">
        <section class="card">
            <div class="card-body stack" style="gap:10px">
                <h2 class="card-title"><x-icon name="grid" />{{ __('Week at a glance') }}</h2>
                <div class="row between small"><span class="muted">{{ __('Planned time') }}</span><span class="mono">{{ round($week['summary']['planned_minutes'] / 60, 1) }} {{ __('h') }}</span></div>
                <div class="row between small"><span class="muted">{{ __('Open tasks') }}</span><span class="mono">{{ $week['summary']['open_tasks'] }}</span></div>
                <div class="row between small"><span class="muted">{{ __('Overdue') }}</span><span class="mono">{{ $week['summary']['overdue_tasks'] }}</span></div>
            </div>
        </section>
        <section class="card">
            <div class="card-body stack" style="gap:10px">
                <h2 class="card-title"><x-icon name="sparkle" />{{ __('Make the week real') }}</h2>
                <p class="small muted">{{ __('Blocks that repeat save you the most time. A weekly planning block on Sunday and a review block on Thursday keep the rest honest.') }}</p>
                <a class="btn btn-sm btn-primary" href="{{ route('dashboard') }}"><x-icon name="plus" />{{ __('Add a block') }}</a>
            </div>
        </section>
    </div>
@endsection
