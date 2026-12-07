<x-guest-layout>
    <x-auth-session-status class="login-status" :status="session('status')" />

    <h1 class="auth-title">Welcome back</h1>
    <p class="auth-intro">Sign in to continue to your dashboard.</p>

    <form class="auth-form" method="POST" action="{{ route('login') }}">
        @csrf

        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@gmail.com" required autofocus autocomplete="username">
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="login-options">
            <label class="auth-remember" for="remember_me">
                <input id="remember_me" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <a class="auth-forgot" href="{{ route('password.request') }}">
                    Forgot password?
                </a>
            @endif
        </div>

        <button class="primary login-submit" type="submit">Sign in</button>
    </form>

    @if (Route::has('register'))
        <p class="login-register">New to PeopleSphere? <a href="{{ route('register') }}">Create an account</a></p>
    @endif
</x-guest-layout>
