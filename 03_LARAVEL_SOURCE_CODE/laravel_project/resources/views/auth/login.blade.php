<x-guest-layout>
    <x-auth-session-status class="login-status" :status="session('status')" />

    <div class="login-heading">
        <h1 class="auth-title">Welcome back</h1>
        <a class="auth-forgot login-register-link" href="{{ route('register') }}" aria-label="Register an admin account">Register admin</a>
    </div>
    <p class="auth-intro">Sign in to continue to your dashboard.</p>

    <form class="auth-form" method="POST" action="{{ route('login') }}">
        @csrf

        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" placeholder="you@gmail.com" required autofocus autocomplete="username">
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

    <div class="google-signin-divider"><span>or</span></div>

    @error('google')
        <p class="google-signin-error" role="alert">{{ $message }}</p>
    @enderror

    <a class="google-signin-button" href="{{ route('google.redirect') }}">
        <img src="{{ asset('assets/icons/google.svg') }}" alt="" aria-hidden="true">
        <span>Sign in with Google</span>
    </a>

    <div class="login-account-contact">
        <span>Need an account?</span>
        <button type="button">Contact administrator</button>
    </div>
</x-guest-layout>
