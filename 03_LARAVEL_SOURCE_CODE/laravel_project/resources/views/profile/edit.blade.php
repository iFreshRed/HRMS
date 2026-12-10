@php
    $nameParts = array_values(array_filter(explode(' ', trim($user->name))));
    $profileFirstName = $user->first_name ?: ($nameParts[0] ?? '');
    $profileLastName = $user->last_name ?: (count($nameParts) > 1 ? $nameParts[count($nameParts) - 1] : '');
    $profileMiddleName = $user->middle_name ?: (count($nameParts) > 2 ? implode(' ', array_slice($nameParts, 1, -1)) : '');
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
                    <p class="account-description">Update your personal information and email address.</p>

                    @if (session('status') === 'profile-updated')
                        <p class="account-alert" role="status">Profile information saved.</p>
                    @elseif (session('status') === 'secondary-email-verification-sent')
                        <p class="account-alert" role="status">A verification link was sent to your secondary email.</p>
                    @elseif (session('status') === 'secondary-email-already-verified')
                        <p class="account-alert" role="status">Your secondary email is already verified.</p>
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

                        @if ($isEmployee)
                            <div class="field">
                                <label for="first_name">First name</label>
                                <input id="first_name" name="first_name" type="text" value="{{ old('first_name', $profileFirstName) }}" maxlength="120" autocomplete="given-name" required>
                                @error('first_name') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="field">
                                <label for="middle_name">Middle name</label>
                                <input id="middle_name" name="middle_name" type="text" value="{{ old('middle_name', $profileMiddleName) }}" maxlength="120" autocomplete="additional-name">
                                @error('middle_name') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="field">
                                <label for="last_name">Last name</label>
                                <input id="last_name" name="last_name" type="text" value="{{ old('last_name', $profileLastName) }}" maxlength="120" autocomplete="family-name">
                                @error('last_name') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="field">
                                <label for="contact_number">Contact number</label>
                                <input id="contact_number" name="contact_number" type="tel" value="{{ old('contact_number', $user->contact_number) }}" maxlength="40" autocomplete="tel">
                                @error('contact_number') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="field">
                                <label for="gender">Gender</label>
                                <select id="gender" name="gender">
                                    <option value="">Select gender</option>
                                    @foreach (['Female', 'Male', 'Other', 'Prefer not to say'] as $gender)
                                        <option value="{{ $gender }}" @selected(old('gender', $user->gender) === $gender)>{{ $gender }}</option>
                                    @endforeach
                                </select>
                                @error('gender') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="field">
                                <label for="address">Address</label>
                                <textarea id="address" name="address" rows="3" maxlength="2000">{{ old('address', $user->address) }}</textarea>
                                @error('address') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        @else
                            <div class="field">
                                <label for="name">Name</label>
                                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="255" autocomplete="name" required>
                                @error('name') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        @endif

                        <div class="field">
                            <label class="account-provider-label" for="email">
                                <img src="{{ asset('assets/peoplesphere-mark.svg') }}" alt="" aria-hidden="true">
                                <span>PeopleSphere email address</span>
                            </label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email" required>
                            @error('email')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($isEmployee)
                            <div class="field secondary-email-field">
                                <label class="account-provider-label" for="secondary_email">
                                    <img src="{{ asset('assets/icons/gmail.svg') }}" alt="" aria-hidden="true">
                                    <span>Secondary sign-in Gmail</span>
                                </label>
                                <input id="secondary_email" name="secondary_email" type="email" value="{{ old('secondary_email', $user->secondary_email) }}" maxlength="255" autocomplete="email" placeholder="name@gmail.com">
                                <small class="account-photo-help">Use this address as an alternate sign-in and password-reset address. You’ll need to verify it first.</small>
                                @if ($user->secondary_email)
                                    <small class="account-photo-help">{{ $user->secondary_email_verified_at ? 'Secondary email verified.' : 'Secondary email not verified yet.' }}</small>
                                @endif
                                @error('secondary_email')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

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

                    @if ($isEmployee && $user->secondary_email && ! $user->secondary_email_verified_at)
                        <form class="account-actions" method="POST" action="{{ route('profile.secondary-email.verification.send') }}">
                            @csrf
                            <button class="secondary" type="submit">Resend verification email</button>
                        </form>
                    @endif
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
