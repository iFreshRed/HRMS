<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PeopleSphere - {{ request()->routeIs('login') ? 'Sign in' : 'Account' }}</title>
    @if (request()->routeIs('login'))
        <script>document.documentElement.classList.add('login-loading-enabled');</script>
    @endif
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}">
</head>
<body>
    @if (request()->routeIs('login'))
        <div class="login-loading-screen" data-login-loading-screen role="status" aria-label="Loading PeopleSphere">
            <div class="login-loading-content">
                <img class="login-loading-mark" src="{{ asset('assets/peoplesphere-mark.svg') }}" alt="">
                <span>PeopleSphere</span>
                <span class="login-loading-spinner" aria-hidden="true"></span>
            </div>
        </div>
    @endif

    @if (request()->routeIs('login', 'register'))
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
            <section class="login-form-panel" aria-label="{{ request()->routeIs('register') ? 'First administrator registration' : 'Sign in' }}">
                <div class="login-card {{ request()->routeIs('register') ? 'register-card' : '' }}">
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

    @if (request()->routeIs('login'))
        <script>
            (() => {
                const dismissLoadingScreen = () => window.setTimeout(() => {
                    document.documentElement.classList.remove('login-loading-enabled');
                }, 1000);

                if (document.readyState === 'complete') {
                    dismissLoadingScreen();
                } else {
                    window.addEventListener('load', dismissLoadingScreen, { once: true });
                }
            })();
        </script>
    @endif
</body>
</html>
