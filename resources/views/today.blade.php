@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $date = \Carbon\CarbonImmutable::parse($day['date'], $day['timezone']);
    $prev = $date->subDay()->format('Y-m-d');
    $next = $date->addDay()->format('Y-m-d');
    $now = $day['now'];
    $current = $day['blocks']->first(fn ($block) => $block->isNow($now));
    $nextBlock = $day['blocks']->first(fn ($block) => $block->starts_at->greaterThan($now));
    $plannedHours = round($day['summary']['planned_minutes'] / 60, 1);
@endphp

@section('title', __('Today'))
@section('topbar', \App\Support\Dates::long($date, $locale))
@section('topbar-actions')
    <a class="btn btn-sm" href="{{ route('week') }}"><x-icon name="week" />{{ __('Week') }}</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">{{ __('Your day') }}</h1>
            <p class="page-sub">
                {{ \App\Support\Dates::long($date, $locale) }}
                · {{ $day['summary']['block_count'] }} {{ __('blocks') }}
                · {{ $now->setTimezone($day['timezone'])->format('H:i') }} {{ __('in') }} {{ str_replace('_', ' ', $day['timezone']) }}
            </p>
        </div>
        <div class="page-head-actions">
            <a class="btn btn-sm" href="{{ route('dashboard', ['date' => $prev]) }}" title="{{ __('Previous day') }}">
                <x-icon name="chevron-left" class="flip" />
            </a>
            <a class="btn btn-sm" href="{{ route('dashboard') }}">{{ __('Today') }}</a>
            <a class="btn btn-sm" href="{{ route('dashboard', ['date' => $next]) }}" title="{{ __('Next day') }}">
                <x-icon name="chevron-right" class="flip" />
            </a>
            <button class="btn btn-primary" type="button" data-open-block>
                <x-icon name="plus" />{{ __('Add block') }}
            </button>
        </div>
    </div>

    <div class="now-bar">
        <span class="pulse"></span>
        <span class="clock">{{ $now->setTimezone($day['timezone'])->format('H:i') }}</span>
        @if ($current)
            <span>{{ __('Now:') }} <strong>{{ $current->title }}</strong></span>
            <span class="dim">·</span>
            <span class="dim tnum">
                {{ \App\Support\WallClock::shortTime($current->start_time) }}–{{ \App\Support\WallClock::shortTime($current->end_time) }}
            </span>
        @elseif ($nextBlock)
            <span>{{ __('You are free right now. Up next:') }} <strong>{{ $nextBlock->title }}</strong>
                <span class="dim">· {{ \App\Support\Dates::relative($nextBlock->starts_at, $locale) }}</span>
            </span>
        @else
            <span>{{ __('Nothing left on the timeline today.') }}</span>
        @endif
    </div>

    <div class="stat-row">
        <div class="stat accent">
            <span class="stat-label"><x-icon name="grid" />{{ __('Blocks today') }}</span>
            <span class="stat-value">{{ $day['summary']['block_count'] }}</span>
        </div>
        <div class="stat">
            <span class="stat-label"><x-icon name="clock" />{{ __('Planned') }}</span>
            <span class="stat-value">{{ $plannedHours }}<small>{{ __('h') }}</small></span>
        </div>
        <div class="stat good">
            <span class="stat-label"><x-icon name="tasks" />{{ __('Done tasks') }}</span>
            <span class="stat-value">{{ $day['summary']['done_tasks'] }}</span>
        </div>
        <div class="stat {{ $day['summary']['overdue_tasks'] > 0 ? 'warn' : '' }}">
            <span class="stat-label"><x-icon name="alert" />{{ __('Overdue') }}</span>
            <span class="stat-value">{{ $day['summary']['overdue_tasks'] }}</span>
        </div>
    </div>

    <div class="grid grid-today">
        <section class="card">
            <div class="card-head">
                <h2 class="card-title"><x-icon name="today" />{{ __('Timeline') }}</h2>
                <span class="card-sub">{{ __('Blocks you planned for this day') }}</span>
            </div>
            <div class="card-body">
                @if ($day['blocks']->isEmpty())
                    <div class="empty">
                        <span class="empty-art"><x-icon name="calendar" /></span>
                        <h3>{{ __('Nothing planned yet') }}</h3>
                        <p>{{ __('Start with one block: pick a start and an end, and give it a name. The day gets easier from there.') }}</p>
                        <button class="btn btn-primary" type="button" data-open-block><x-icon name="plus" />{{ __('Add your first block') }}</button>
                    </div>
                @else
                    <div class="timeline">
                        @foreach ($day['blocks'] as $block)
                            <div class="tl-item">
                                <div class="tl-time">
                                    <b>{{ \App\Support\WallClock::shortTime($block->start_time) }}</b>
                                    <span>{{ \App\Support\WallClock::shortTime($block->end_time) }}</span>
                                </div>
                                <x-block-card :block="$block" :locale="$locale" :show-actions="true" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <aside class="stack">
            <section class="card">
                <div class="card-head">
                    <h2 class="card-title"><x-icon name="tasks" />{{ __('Tasks due today') }}</h2>
                    <a class="btn btn-sm btn-ghost" href="{{ route('tasks.index') }}">{{ __('All') }}</a>
                </div>
                <div class="card-body" style="padding-top:12px">
                    @if ($day['tasks']->isEmpty())
                        <div class="empty" style="padding:24px 8px">
                            <span class="empty-art" style="width:56px;height:56px;border-radius:16px"><x-icon name="check" /></span>
                            <h3>{{ __('No tasks due today') }}</h3>
                            <p>{{ __('Add one below and it will remind you before the deadline.') }}</p>
                        </div>
                    @else
                        <div class="task-list">
                            @foreach ($day['tasks'] as $task)
                                <x-task-row :task="$task" :locale="$locale" />
                            @endforeach
                        </div>
                    @endif

                    <div class="divider"></div>

                    <form method="POST" action="{{ route('tasks.store') }}" class="stack" style="gap:10px">
                        @csrf
                        <input type="hidden" name="due_date" value="{{ $day['date'] }}">
                        <div class="field">
                            <input class="input" name="title" required maxlength="160" placeholder="{{ __('Add a task for today…') }}">
                        </div>
                        <div class="field-row">
                            <input class="input" type="time" name="due_time" value="18:00" style="max-width:120px">
                            <select class="select" name="priority">
                                <option value="normal">{{ __('Normal') }}</option>
                                <option value="high">{{ __('High') }}</option>
                                <option value="urgent">{{ __('Urgent') }}</option>
                                <option value="low">{{ __('Low') }}</option>
                            </select>
                            <button class="btn btn-primary" type="submit"><x-icon name="plus" /></button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="card">
                <div class="card-body stack" style="gap:10px">
                    <h2 class="card-title"><x-icon name="sparkle" />{{ __('This week') }}</h2>
                    <div class="row between small">
                        <span class="muted">{{ __('Blocks') }}</span>
                        <span class="mono">{{ $day['summary']['block_count'] }}</span>
                    </div>
                    <div class="row between small">
                        <span class="muted">{{ __('Open tasks') }}</span>
                        <span class="mono">{{ $day['summary']['open_tasks'] }}</span>
                    </div>
                    <a class="btn btn-sm" href="{{ route('week', ['start' => $date->startOfWeek()->format('Y-m-d')]) }}">
                        <x-icon name="week" />{{ __('Open the week view') }}
                    </a>
                </div>
            </section>
        </aside>
    </div>

    <details class="drawer" style="margin-top:24px" id="block-drawer">
        <summary>
            <span class="row" style="gap:8px"><x-icon name="plus" /><span data-drawer-title>{{ __('New block') }}</span></span>
            <span class="xs dim">{{ __('Title, time, category, reminder, repeat') }}</span>
        </summary>
        <div class="drawer-body">
            @include('partials.block-form', ['block' => null, 'defaultDate' => $day['date']])
        </div>
    </details>
@endsection
