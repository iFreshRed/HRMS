<x-guest-layout>
    <h1 class="auth-title">Create your account</h1>
    <p class="auth-intro">Start managing your people with PeopleSphere.</p>

    <section class="role-preview" data-role-preview aria-labelledby="role-preview-title">
        <div class="role-preview-heading">
            <div>
                <p class="preview-eyebrow">Workspace preview</p>
                <h2 id="role-preview-title">Preview as</h2>
            </div>
            <div class="preview-switch" role="group" aria-label="Choose a workspace preview">
                <button class="preview-option" type="button" data-preview-option="employee" aria-pressed="true" aria-controls="employee-preview">Employee</button>
                <button class="preview-option" type="button" data-preview-option="admin" aria-pressed="false" aria-controls="admin-preview">Admin</button>
            </div>
        </div>

        <div class="preview-panels" aria-live="polite">
            <article class="preview-panel" id="employee-preview" data-preview-panel="employee">
                <h3>Employee workspace</h3>
                <p>Your personal day-to-day hub.</p>
                <div class="preview-features">
                    <span>Attendance</span>
                    <span>Leave requests</span>
                    <span>My profile</span>
                </div>
            </article>
            <article class="preview-panel" id="admin-preview" data-preview-panel="admin" hidden>
                <h3>Admin workspace</h3>
                <p>Manage people and company operations.</p>
                <div class="preview-features">
                    <span>Employees</span>
                    <span>Approvals</span>
                    <span>Payroll &amp; reports</span>
                </div>
            </article>
        </div>
        <p class="preview-note">Preview only. Account permissions are assigned separately.</p>
    </section>

    <form class="auth-form" method="POST" action="{{ route('register') }}">
        @csrf

        <div class="field">
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Your full name" required autofocus autocomplete="name">
            @error('name')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@gmail.com" required autocomplete="username">
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="At least 4 characters" minlength="4" required autocomplete="new-password">
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Re-enter your password" minlength="4" required autocomplete="new-password">
            @error('password_confirmation')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <button class="primary login-submit" type="submit">Create account</button>
    </form>

    <p class="auth-switch">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
</x-guest-layout>
