<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    <link rel="stylesheet" href="{{ asset('assets-dashboard/css/login.css') }}">
</head>
<body class="estate-login" style="--estate-slate: {{ config('theme.color_primary') }}; --estate-orange: {{ config('theme.color_accent') }}; --estate-on-slate: {{ config('theme.color_primary_text_light') }}; --estate-on-orange: {{ config('theme.color_primary_text_dark') }};">
    <div class="estate-login__shell">
        <aside class="estate-login__showcase" aria-label="{{ __('ZESCO real estate workspace') }}">
            <div class="estate-login__brand">
                <img src="{{ asset('assets-dashboard/img/logo.png') }}" alt="{{ __('ZESCO') }}" width="52" height="52">
                <div>
                    <strong>{{ config('app.name') }}</strong>
                    <span>{{ __('ZESCO Real Estate Management System') }}</span>
                </div>
            </div>

            <div class="estate-login__intro">
                <p class="estate-login__eyebrow">{{ __('Real estate workspace') }}</p>
                <h2>{{ __('Manage buildings and what goes inside them.') }}</h2>
                <p>{{ __('Keep property and furniture records in one place, from office buildings to the desks and chairs inside them.') }}</p>
            </div>

            <div class="estate-login__scene">
                @include('pages.auth.partials.estate-illustration')
                <label class="estate-login__motion-control">
                    <input type="checkbox">
                    {{ __('Pause window lights') }}
                </label>
            </div>
        </aside>

        <main class="estate-login__main" aria-labelledby="estate-login-title">
            <div class="estate-login__card">
                <div class="estate-login__heading">
                    <p class="estate-login__eyebrow">{{ __('Staff workspace') }}</p>
                    <h1 id="estate-login-title">{{ __('Log in') }}</h1>
                    <p>{{ __('Use your Man Number to access the real estate workspace.') }}</p>
                </div>
                {{ $slot }}
            </div>
        </main>
    </div>

    @fluxScripts
</body>
</html>
