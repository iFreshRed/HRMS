@php
    $nameParts = array_values(array_filter(explode(' ', trim($user->name))));
    $profileInitials = strtoupper(substr($nameParts[0] ?? 'U', 0, 1).substr($nameParts[1] ?? '', 0, 1));
    $isEmployee = $user->role === 'employee';
    $profileReturnUrl = $isEmployee ? route('employee.workspace', absolute: false).'#profile' : route('home');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My profile - PeopleSphere</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}">
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
</head>
<body>
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => $isEmployee ? route('employee.workspace', absolute: false) : route('home'),
        'activeSection' => $isEmployee ? 'profile' : '',
    ])

    <main class="main">
        <header class="topbar">
            <div>
                <h1>My profile</h1>
                <p class="subtitle">Manage your personal information and account security.</p>
            </div>
            <a class="secondary profile-back" href="{{ $profileReturnUrl }}">{{ $isEmployee ? 'Back to profile' : 'Back to dashboard' }}</a>
        </header>

        <div class="account-page">
            <section class="account-overview" aria-label="Your account">
                @if ($user->profile_photo_path)
                    <img class="account-avatar" src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }} profile picture">
                @else
                    <div class="account-avatar" aria-hidden="true">{{ $profileInitials }}</div>
                @endif
                <div class="account-overview-details">
                    <h2>{{ $user->name }}</h2>
                    <p>{{ $user->email }}</p>
                </div>
                <span class="account-status">{{ $user->email_verified_at ? 'Verified account' : 'Email not verified' }}</span>
            </section>

            <div class="account-grid">
                <section class="account-card">
                    <h2>Profile information</h2>
                    <p class="account-description">Update the name and email address associated with your account.</p>

                    @if (session('status') === 'profile-updated')
                        <p class="account-alert" role="status">Profile information saved.</p>
                    @endif

                    <form class="account-form" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('patch')

                        <div class="account-photo-controls">
                            <button class="secondary profile-photo-button" id="editProfilePhoto" type="button">Edit profile picture</button>
                            <input id="profile_photo" name="profile_photo" type="file" accept=".png,image/png" hidden>
                            <p class="account-photo-help" id="profilePhotoName">PNG only, up to 2 MB.</p>
                            @error('profile_photo')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="name">Name</label>
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="255" autocomplete="name" required>
                            @error('name')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="email">Email address</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email" required>
                            @error('email')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="date_of_birth">Date of birth</label>
                            <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth', $user->date_of_birth ? $user->date_of_birth->format('Y-m-d') : '') }}" max="{{ now('Asia/Manila')->toDateString() }}" autocomplete="bday">
                            <small class="account-photo-help">Your name and birthday month/day appear to coworkers in the upcoming birthdays list.</small>
                            @error('date_of_birth')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="account-actions">
                            <button class="primary" type="submit">Save profile</button>
                        </div>
                    </form>
                </section>

                <section class="account-card">
                    <h2>Update password</h2>
                    <p class="account-description">Choose a strong password to keep your account secure.</p>

                    @if (session('status') === 'password-updated')
                        <p class="account-alert" role="status">Password updated.</p>
                    @endif

                    <form class="account-form" method="POST" action="{{ route('password.update') }}">
                        @csrf
                        @method('put')

                        <div class="field">
                            <label for="current_password">Current password</label>
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                            @error('current_password', 'updatePassword')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="password">New password</label>
                            <input id="password" name="password" type="password" autocomplete="new-password" required>
                            @error('password', 'updatePassword')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="password_confirmation">Confirm new password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                            @error('password_confirmation', 'updatePassword')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="account-actions">
                            <button class="primary" type="submit">Update password</button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </main>
</div>
</body>
</html>
