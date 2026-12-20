@extends('layouts.app')

@php($locale = app()->getLocale())

@section('title', __('Users'))
@section('topbar', __('Administration'))

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">{{ __('Users') }}</h1>
            <p class="page-sub">{{ __('Every account, its plan, and how much it is actually using.') }}</p>
        </div>
        <div class="page-head-actions">
            <form method="GET" action="{{ route('admin.users.index') }}" class="field-row">
                <input class="input" name="q" value="{{ $search }}" placeholder="{{ __('Search name or email') }}" style="min-width:220px">
                <button class="btn" type="submit"><x-icon name="filter" /></button>
            </form>
        </div>
    </div>

    <div class="stat-row">
        <div class="stat accent">
            <span class="stat-label"><x-icon name="users" />{{ __('Total users') }}</span>
            <span class="stat-value">{{ $stats['total'] }}</span>
        </div>
        <div class="stat good">
            <span class="stat-label"><x-icon name="check" />{{ __('Active') }}</span>
            <span class="stat-value">{{ $stats['active'] }}</span>
        </div>
        <div class="stat {{ $stats['suspended'] > 0 ? 'warn' : '' }}">
            <span class="stat-label"><x-icon name="alert" />{{ __('Suspended') }}</span>
            <span class="stat-value">{{ $stats['suspended'] }}</span>
        </div>
        <div class="stat">
            <span class="stat-label"><x-icon name="grid" />{{ __('Blocks / tasks') }}</span>
            <span class="stat-value tnum">{{ $stats['blocks'] }}<small>/ {{ $stats['tasks'] }}</small></span>
        </div>
    </div>

    <section class="card">
        <div class="card-head">
            <h2 class="card-title"><x-icon name="users" />{{ __('Accounts') }}</h2>
            <span class="card-sub">{{ $users->total() }} {{ __('total') }}</span>
        </div>
        <div class="card-body" style="padding-top:12px">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Plan') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="num">{{ __('Blocks') }}</th>
                            <th class="num">{{ __('Tasks') }}</th>
                            <th>{{ __('Last activity') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>
                                    <div class="who">
                                        <span class="avatar sm">{{ mb_substr($user->name, 0, 1) }}</span>
                                        <span>
                                            <span class="name">{{ $user->name }}
                                                @if ($user->isAdmin())<span class="badge admin">{{ __('Admin') }}</span>@endif
                                            </span>
                                            <span class="mail">{{ $user->email }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.users.plan', $user) }}" class="inline-form">
                                        @csrf @method('PATCH')
                                        <select class="select" name="plan" onchange="this.form.submit()" style="padding:4px 8px;font-size:12px;min-width:88px">
                                            @foreach (['free', 'pro', 'team'] as $plan)
                                                <option value="{{ $plan }}" @selected($user->plan === $plan)>{{ ucfirst($plan) }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td><span class="badge {{ $user->status }}">{{ $user->status === 'active' ? __('Active') : __('Suspended') }}</span></td>
                                <td class="num">{{ $user->time_blocks_count }}</td>
                                <td class="num">{{ $user->tasks_count }} <span class="dim xs">({{ $user->done_tasks_count }})</span></td>
                                <td class="xs dim">{{ $user->last_active_at?->diffForHumans() ?? __('Never') }}</td>
                                <td>
                                    <div class="row-actions">
                                        <a class="btn btn-sm btn-ghost" href="{{ route('admin.users.show', $user) }}">{{ __('Schedule') }}</a>
                                        <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $user->status === 'active' ? 'suspended' : 'active' }}">
                                            <button class="btn btn-sm {{ $user->status === 'active' ? 'btn-danger' : '' }}" type="submit">
                                                {{ $user->status === 'active' ? __('Suspend') : __('Activate') }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="pagination">
                    @if ($users->onFirstPage())
                        <span>‹</span>
                    @else
                        <a href="{{ $users->previousPageUrl() }}">‹</a>
                    @endif
                    @foreach ($users->getUrlRange(max(1, $users->currentPage() - 2), min($users->lastPage(), $users->currentPage() + 2)) as $page => $url)
                        @if ($page === $users->currentPage())
                            <span class="current">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                    @if ($users->hasMorePages())
                        <a href="{{ $users->nextPageUrl() }}">›</a>
                    @else
                        <span>›</span>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <details class="drawer" style="margin-top:24px">
        <summary>
            <span class="row" style="gap:8px"><x-icon name="plus" />{{ __('Create a user') }}</span>
            <span class="xs dim">{{ __('Name, email, password, plan') }}</span>
        </summary>
        <div class="drawer-body">
            <form method="POST" action="{{ route('admin.users.store') }}" class="form-grid">
                @csrf
                <div class="field">
                    <label for="new-name">{{ __('Name') }}</label>
                    <input class="input" id="new-name" name="name" required maxlength="120">
                </div>
                <div class="field">
                    <label for="new-email">{{ __('Email') }}</label>
                    <input class="input" type="email" id="new-email" name="email" required>
                </div>
                <div class="field">
                    <label for="new-password">{{ __('Password') }}</label>
                    <input class="input" type="text" id="new-password" name="password" required minlength="8" value="{{ \Illuminate\Support\Str::password(10, symbols: false) }}">
                </div>
                <div class="field">
                    <label for="new-plan">{{ __('Plan') }}</label>
                    <select class="select" id="new-plan" name="plan">
                        <option value="free">{{ __('Free') }}</option>
                        <option value="pro">{{ __('Pro') }}</option>
                        <option value="team">{{ __('Team') }}</option>
                    </select>
                </div>
                <div class="span-2">
                    <button class="btn btn-primary" type="submit"><x-icon name="plus" />{{ __('Create user') }}</button>
                </div>
            </form>
        </div>
    </details>
@endsection
