@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Create an account') }} · {{ __('Waqtak') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="auth-shell">
    <section class="auth-panel">
        <x-brand />
        <div class="auth-copy">
            <h1>{{ __('Build your week') }}<br><em>{{ __('one block at a time.') }}</em></h1>
            <p>{{ __('Start with the hours you already know. The rest of the day fills in around them.') }}</p>
        </div>
        <div class="auth-points">
            <div class="auth-point"><span class="tick"><x-icon name="check" /></span><span>{{ __('Free to start, no credit card') }}</span></div>
            <div class="auth-point"><span class="tick"><x-icon name="check" /></span><span>{{ __('Your data stays on your own server') }}</span></div>
        </div>
    </section>

    <section class="auth-form-wrap">
        <div class="auth-card">
            <h2>{{ __('Create an account') }}</h2>
            <p class="lead">{{ __('Takes a minute. Then plan your first block.') }}</p>

            @if ($errors->any())
                <div class="flash error"><x-icon name="alert" />{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('register.attempt') }}">
                @csrf
                <div class="field">
                    <label for="name">{{ __('Name') }}</label>
                    <input class="input" id="name" name="name" value="{{ old('name') }}" required autofocus maxlength="120">
                </div>
                <div class="field">
                    <label for="email">{{ __('Email') }}</label>
                    <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                </div>
                <div class="field">
                    <label for="timezone">{{ __('Timezone') }}</label>
                    <select class="select" id="timezone" name="timezone">
                        @foreach (['Africa/Cairo', 'Asia/Riyadh', 'Asia/Dubai', 'Asia/Amman', 'Europe/London', 'Europe/Paris', 'America/New_York', 'UTC'] as $zone)
                            <option value="{{ $zone }}" @selected(old('timezone', 'Africa/Cairo') === $zone)>{{ $zone }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="password">{{ __('Password') }}</label>
                    <input class="input" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                </div>
                <div class="field">
                    <label for="password_confirmation">{{ __('Confirm password') }}</label>
                    <input class="input" type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">
                </div>
                <button class="btn btn-primary" type="submit" style="width:100%">{{ __('Create account') }}</button>
            </form>

            <p class="auth-foot">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a></p>
        </div>
    </section>
</div>
</body>
</html>
