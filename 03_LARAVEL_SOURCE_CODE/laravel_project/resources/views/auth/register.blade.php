<x-guest-layout>
    <x-auth-session-status class="login-status" :status="session('status')" />

    <h1 class="auth-title">Register an admin account</h1>
    @if (! $canRegister)
        <p class="auth-intro">Sign in as an existing admin to register another admin account.</p>
        <p class="auth-switch"><a href="{{ route('login') }}">Sign in</a></p>
    @elseif ($adminExists)
        <p class="auth-intro">Create another administrator account for PeopleSphere.</p>
    @else
        <p class="auth-intro">Create the first administrator account to manage PeopleSphere.</p>
    @endif

    <form class="auth-form" method="POST" action="{{ route('register') }}">
        @csrf

        <div class="field">
            <label for="name">Full name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Your full name" required autofocus autocomplete="name" maxlength="255" @disabled(! $canRegister)>
            @error('name')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@gmail.com" required autocomplete="email" maxlength="255" @disabled(! $canRegister)>
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="At least 12 characters" required autocomplete="new-password" minlength="12" @disabled(! $canRegister)>
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Re-enter your password" required autocomplete="new-password" minlength="12" @disabled(! $canRegister)>
            @error('password_confirmation')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <button class="login-submit primary" type="submit" @disabled(! $canRegister)>Create admin account</button>
    </form>

    <p class="auth-switch">Only an administrator can create admin accounts.</p>
</x-guest-layout>
