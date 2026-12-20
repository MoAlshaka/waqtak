@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Sign in') }} · {{ __('Waqtak') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="auth-shell">
    <section class="auth-panel">
        <x-brand />
        <div class="auth-copy">
            <h1>{{ __('Your day,') }}<br><em>{{ __('in blocks.') }}</em></h1>
            <p>{{ __('Plan the day as time blocks, keep the week in one view, and let every task and block remind you before it starts.') }}</p>
        </div>
        <div class="auth-points">
            <div class="auth-point"><span class="tick"><x-icon name="check" /></span><span>{{ __('Blocks, tasks and deadlines in one timeline') }}</span></div>
            <div class="auth-point"><span class="tick"><x-icon name="check" /></span><span>{{ __('Reminders that arrive on time, in your own timezone') }}</span></div>
            <div class="auth-point"><span class="tick"><x-icon name="check" /></span><span>{{ __('Arabic and English, right to left done properly') }}</span></div>
        </div>
    </section>

    <section class="auth-form-wrap">
        <div class="auth-card">
            <h2>{{ __('Welcome back') }}</h2>
            <p class="lead">{{ __('Sign in to see your day.') }}</p>

            @if ($errors->any())
                <div class="flash error"><x-icon name="alert" />{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}">
                @csrf
                <div class="field">
                    <label for="email">{{ __('Email') }}</label>
                    <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                </div>
                <div class="field">
                    <label for="password">{{ __('Password') }}</label>
                    <input class="input" type="password" id="password" name="password" required autocomplete="current-password">
                </div>
                <label class="checkbox-row">
                    <input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}
                </label>
                <button class="btn btn-primary" type="submit" style="width:100%">{{ __('Sign in') }}</button>
            </form>

            <p class="auth-foot">{{ __('New here?') }} <a href="{{ route('register') }}">{{ __('Create an account') }}</a></p>

            <div class="auth-demo">
                <strong>{{ __('Demo accounts') }}</strong><br>
                <span>{{ __('Admin') }}</span>
                <span class="tnum" dir="ltr"><code>admin@waqtak.test</code> · <code>password</code></span><br>
                <span>{{ __('User') }}</span>
                <span class="tnum" dir="ltr"><code>mo@waqtak.test</code> · <code>password</code></span>
            </div>
        </div>
    </section>
</div>
</body>
</html>
