<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PeopleSphere - {{ request()->routeIs('login') ? 'Sign in' : (request()->routeIs('register') ? 'Create account' : 'Account') }}</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}">
</head>
<body>
    @if (request()->routeIs('login') || request()->routeIs('register'))
        <main class="login-layout">
            <section class="login-brand-panel">
                <a class="login-brand-logo" href="{{ route('home') }}">
                    <img class="brand-mark" src="{{ asset('assets/peoplesphere-mark.svg') }}" alt="">
                    <span>PeopleSphere</span>
                </a>
                <div class="login-brand-message">
                    <h1>A calm home for<br class="login-desktop-break"> your people.</h1>
                    <p>Employees, attendance, leave and payroll records in one quiet place.</p>
                </div>
                <div class="login-palette" aria-hidden="true">
                    <span class="palette-mint"></span>
                    <span class="palette-sand"></span>
                    <span class="palette-lavender"></span>
                    <span class="palette-rust"></span>
                </div>
            </section>
            <section class="login-form-panel" aria-label="{{ request()->routeIs('login') ? 'Sign in' : 'Create account' }}">
                <div class="login-card{{ request()->routeIs('register') ? ' register-card' : '' }}">
                    {{ $slot }}
                </div>
            </section>
        </main>
    @else
        <main class="auth-page">
            <section class="auth-card">
                <a class="auth-brand" href="{{ route('home') }}">
                    <img class="brand-mark" src="{{ asset('assets/peoplesphere-mark.svg') }}" alt="">
                    <span>PeopleSphere</span>
                </a>
                {{ $slot }}
            </section>
        </main>
    @endif
    @if (request()->routeIs('register'))
        <script src="{{ asset('js/register-preview.js') }}" defer></script>
    @endif
</body>
</html>
