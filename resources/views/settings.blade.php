@extends('layouts.app')

@php($locale = app()->getLocale())

@section('title', __('Settings'))
@section('topbar', __('Settings'))

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">{{ __('Settings') }}</h1>
            <p class="page-sub">{{ __('Your timezone decides when every reminder fires. Set it once and forget it.') }}</p>
        </div>
    </div>

    <div class="grid grid-2">
        <section class="card">
            <div class="card-head"><h2 class="card-title"><x-icon name="user" />{{ __('Profile') }}</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('settings.update') }}" class="stack" style="gap:14px">
                    @csrf
                    @method('PATCH')

                    <div class="field">
                        <label for="name">{{ __('Name') }}</label>
                        <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120">
                    </div>

                    <div class="field">
                        <label for="timezone">{{ __('Timezone') }}</label>
                        <select class="select" id="timezone" name="timezone" required>
                            @foreach ($timezones as $zone => $label)
                                <option value="{{ $zone }}" @selected($user->timezone === $zone)>{{ $label }}</option>
                            @endforeach
                            @if (! array_key_exists($user->timezone, $timezones))
                                <option value="{{ $user->timezone }}" selected>{{ $user->timezone }}</option>
                            @endif
                        </select>
                        <span class="hint">{{ __('Currently') }}: {{ $user->timezone }} · {{ now()->setTimezone($user->timezone)->format('H:i') }}</span>
                    </div>

                    <div class="field">
                        <label for="locale">{{ __('Language') }}</label>
                        <select class="select" id="locale" name="locale" required>
                            <option value="ar" @selected($user->locale === 'ar')>العربية</option>
                            <option value="en" @selected($user->locale === 'en')>English</option>
                        </select>
                    </div>

                    <button class="btn btn-primary" type="submit"><x-icon name="check" />{{ __('Save') }}</button>
                </form>
            </div>
        </section>

        <div class="stack">
            <section class="card">
                <div class="card-head"><h2 class="card-title"><x-icon name="lock" />{{ __('Password') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('settings.password') }}" class="stack" style="gap:14px">
                        @csrf
                        @method('PATCH')

                        <div class="field">
                            <label for="current_password">{{ __('Current password') }}</label>
                            <input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password">
                        </div>
                        <div class="field">
                            <label for="password">{{ __('New password') }}</label>
                            <input class="input" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                        </div>
                        <div class="field">
                            <label for="password_confirmation">{{ __('Confirm new password') }}</label>
                            <input class="input" type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">
                        </div>

                        <button class="btn" type="submit"><x-icon name="lock" />{{ __('Change password') }}</button>
                    </form>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2 class="card-title"><x-icon name="tag" />{{ __('Categories') }}</h2></div>
                <div class="card-body stack" style="gap:10px">
                    @foreach ($categories as $category)
                        <div class="row between">
                            <span class="chip category" style="--chip-color: {{ $category->color }}">
                                <span class="dot"></span>{{ $category->name }}
                            </span>
                            <span class="xs dim mono">{{ $category->timeBlocks()->count() }} {{ __('blocks') }}</span>
                        </div>
                    @endforeach
                    <div class="divider"></div>
                    <span class="hint">{{ __('Categories are created from the mobile app in this version.') }}</span>
                </div>
            </section>
        </div>
    </div>
@endsection
