<x-guest-layout>
    <x-auth-session-status class="login-status" :status="session('status')" />

    <h1 class="auth-title">Register an admin account</h1>
    @if ($adminExists)
        <p class="auth-intro">Create another administrator account for PeopleSphere.</p>
    @else
        <p class="auth-intro">Create the first administrator account to manage PeopleSphere.</p>
    @endif

    <form class="auth-form" method="POST" action="{{ route('register') }}">
        @csrf

        <div class="field">
            <label for="name">Full name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Your full name" required autofocus autocomplete="name" maxlength="255">
            @error('name')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@gmail.com" required autocomplete="email" maxlength="255">
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="At least 4 characters" required autocomplete="new-password" minlength="4">
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Re-enter your password" required autocomplete="new-password" minlength="4">
            @error('password_confirmation')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <button class="login-submit primary" type="submit">Create admin account</button>
    </form>

    @if ($adminExists)
        <p class="auth-switch">Only a signed-in administrator can create another admin account.</p>
    @else
        <p class="auth-switch">Only an administrator can create admin accounts.</p>
    @endif
</x-guest-layout>
