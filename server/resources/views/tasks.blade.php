@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $filters = [
        'open' => __('Open'),
        'overdue' => __('Overdue'),
        'done' => __('Done'),
        'all' => __('All'),
    ];
@endphp

@section('title', __('Tasks'))
@section('topbar', __('Tasks'))

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">{{ __('Tasks') }}</h1>
            <p class="page-sub">{{ __('Every task has a deadline, and it reminds you before it arrives.') }}</p>
        </div>
        <div class="page-head-actions">
            <div class="segmented">
                @foreach ($filters as $key => $label)
                    <a href="{{ route('tasks.index', ['filter' => $key]) }}" class="{{ $filter === $key ? 'is-active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>
            <button class="btn btn-primary" type="button" data-open-task><x-icon name="plus" />{{ __('Add task') }}</button>
        </div>
    </div>

    <div class="grid grid-today">
        <section class="card">
            <div class="card-head">
                <h2 class="card-title"><x-icon name="tasks" />{{ $filters[$filter] ?? __('Open') }}</h2>
                <span class="card-sub">{{ $tasks->count() }} {{ __('tasks') }}</span>
            </div>
            <div class="card-body" style="padding-top:10px">
                @if ($tasks->isEmpty())
                    <div class="empty">
                        <span class="empty-art"><x-icon name="inbox" /></span>
                        <h3>{{ __('Nothing here') }}</h3>
                        <p>{{ __('Add a task with a deadline and it will show up here with a reminder.') }}</p>
                    </div>
                @else
                    <div class="task-list">
                        @foreach ($tasks as $task)
                            <x-task-row :task="$task" :locale="$locale" />
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <aside class="card">
            <div class="card-head">
                <h2 class="card-title"><x-icon name="plus" />{{ __('New task') }}</h2>
            </div>
            <div class="card-body">
                @include('partials.task-form', ['task' => null, 'defaultDate' => auth()->user()->localToday()])
            </div>
        </aside>
    </div>
@endsection
