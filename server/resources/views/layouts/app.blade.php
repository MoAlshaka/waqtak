@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#060a12">
    <title>@yield('title', __('Today')) · {{ __('Waqtak') }}</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%235B8CFF'/%3E%3Cg stroke='white' stroke-width='2.4' stroke-linecap='round'%3E%3Cpath d='M9 11h10'/%3E%3Cpath d='M9 16h14' opacity='.75'/%3E%3Cpath d='M9 21h6' opacity='.5'/%3E%3C/g%3E%3C/svg%3E">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <x-brand />

        <nav class="nav">
            <span class="nav-label">{{ __('Planning') }}</span>
            <a class="nav-item {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">
                <x-icon name="today" />{{ __('Today') }}
            </a>
            <a class="nav-item {{ request()->routeIs('week') ? 'is-active' : '' }}" href="{{ route('week') }}">
                <x-icon name="week" />{{ __('Week') }}
            </a>
            <a class="nav-item {{ request()->routeIs('tasks.*') ? 'is-active' : '' }}" href="{{ route('tasks.index') }}">
                <x-icon name="tasks" />{{ __('Tasks') }}
            </a>
            <a class="nav-item {{ request()->routeIs('settings.*') ? 'is-active' : '' }}" href="{{ route('settings.edit') }}">
                <x-icon name="settings" />{{ __('Settings') }}
            </a>

            @if (auth()->user()->isAdmin())
                <span class="nav-label" style="margin-top:16px">{{ __('Administration') }}</span>
                <a class="nav-item {{ request()->routeIs('admin.*') ? 'is-active' : '' }}" href="{{ route('admin.users.index') }}">
                    <x-icon name="admin" />{{ __('Users') }}
                </a>
            @endif
        </nav>

        <div class="sidebar-foot">
            <form method="POST" action="{{ route('locale.switch') }}" class="segmented" style="width:100%;justify-content:center">
                @csrf
                <button type="submit" name="locale" value="ar" class="{{ $locale === 'ar' ? 'is-active' : '' }}">العربية</button>
                <button type="submit" name="locale" value="en" class="{{ $locale === 'en' ? 'is-active' : '' }}">English</button>
            </form>

            <div class="user-chip">
                <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                <span class="meta">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>{{ auth()->user()->isAdmin() ? __('Administrator') : __('Member') }} · {{ ucfirst(auth()->user()->plan) }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}" style="margin-inline-start:auto">
                    @csrf
                    <button type="submit" class="icon-btn" title="{{ __('Sign out') }}"><x-icon name="logout" /></button>
                </form>
            </div>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="topbar-title">@yield('topbar', __('Today'))</div>
            <div class="topbar-actions">@yield('topbar-actions')</div>
        </header>

        <main class="content">
            @if (session('status'))
                <div class="flash"><x-icon name="check" />{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="flash error"><x-icon name="alert" />{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<nav class="mobile-nav">
    <a class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}"><x-icon name="today" />{{ __('Today') }}</a>
    <a class="{{ request()->routeIs('week') ? 'is-active' : '' }}" href="{{ route('week') }}"><x-icon name="week" />{{ __('Week') }}</a>
    <a class="{{ request()->routeIs('tasks.*') ? 'is-active' : '' }}" href="{{ route('tasks.index') }}"><x-icon name="tasks" />{{ __('Tasks') }}</a>
    <a class="{{ request()->routeIs('settings.*') ? 'is-active' : '' }}" href="{{ route('settings.edit') }}"><x-icon name="settings" />{{ __('Settings') }}</a>
    @if (auth()->user()->isAdmin())
        <a class="{{ request()->routeIs('admin.*') ? 'is-active' : '' }}" href="{{ route('admin.users.index') }}"><x-icon name="admin" />{{ __('Users') }}</a>
    @endif
</nav>

<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
