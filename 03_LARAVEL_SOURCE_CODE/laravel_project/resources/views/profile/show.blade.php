@php
    $nameParts = array_values(array_filter(explode(' ', trim($user->name))));
    $profileInitials = strtoupper(substr($nameParts[0] ?? 'U', 0, 1));
    $isEmployee = $user->role === 'employee';
    $isAdmin = $user->role === 'admin';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>My profile - PeopleSphere</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}?v={{ hash_file('sha256', public_path('css/peoplesphere.css')) }}">
</head>
<body class="profile-overview-page">
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => $isEmployee ? route('employee.workspace', absolute: false) : route('home', absolute: false),
        'activeSection' => 'profile',
    ])

    <main class="main">
        <header class="topbar">
            <div class="profile-topbar-copy">
                <h1>My profile</h1>
                <p class="subtitle">Manage your personal information and workplace details.</p>
            </div>
            <div class="profile-notifications" data-profile-notifications>
                <button
                    class="profile-notification-toggle"
                    type="button"
                    data-notification-toggle
                    aria-label="Notifications{{ $unreadNotificationCount > 0 ? ', '.$unreadNotificationCount.' unread' : '' }}"
                    aria-controls="profileNotificationsPanel"
                    aria-expanded="false"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" />
                    </svg>
                    <span class="profile-notification-count" data-notification-count {{ $unreadNotificationCount === 0 ? 'hidden' : '' }}>
                        {{ min($unreadNotificationCount, 99) }}{{ $unreadNotificationCount > 99 ? '+' : '' }}
                    </span>
                </button>
                <section class="profile-notification-panel" id="profileNotificationsPanel" data-notification-panel hidden aria-label="Notifications">
                    <div class="profile-notification-panel-heading">
                        <div>
                            <p class="preview-eyebrow">Updates</p>
                            <h2>Notifications</h2>
                        </div>
                        <button
                            type="button"
                            class="profile-notification-mark-all"
                            data-notification-mark-all
                            data-url="{{ route('profile.notifications.read-all', absolute: false) }}"
                            {{ $unreadNotificationCount === 0 ? 'disabled' : '' }}
                        >Mark all as read</button>
                    </div>
                    <p class="profile-notification-feedback" data-notification-feedback role="status" hidden></p>
                    @if ($profileNotifications->isEmpty())
                        <p class="profile-notification-empty">You're all caught up.</p>
                    @else
                        <ul class="profile-notification-list" data-notification-list>
                            @foreach ($profileNotifications as $notification)
                                @php($notificationData = $notification->data)
                                <li class="profile-notification-item {{ $notification->read_at ? '' : 'unread' }}" data-notification-item data-notification-read="{{ $notification->read_at ? 'true' : 'false' }}">
                                    <span class="profile-notification-icon" data-category="{{ $notificationData['category'] ?? 'general' }}" aria-hidden="true"></span>
                                    <div class="profile-notification-content">
                                        <div class="profile-notification-item-heading">
                                            <strong>{{ $notificationData['title'] ?? 'Notification' }}</strong>
                                            <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time>
                                        </div>
                                        <p>{{ $notificationData['message'] ?? '' }}</p>
                                        <div class="profile-notification-item-actions">
                                            @if (! empty($notificationData['url']))
                                                <a href="{{ $notificationData['url'] }}">View</a>
                                            @endif
                                            @if (! $notification->read_at)
                                                <button
                                                    type="button"
                                                    data-notification-mark-read
                                                    data-url="{{ route('profile.notifications.read', ['notification' => $notification->id], absolute: false) }}"
                                                >Mark as read</button>
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </header>

        <div class="profile-overview-content">
            @if (session('status') === 'profile-updated')
                <p class="account-alert" role="status">Profile information saved.</p>
            @elseif (session('status') === 'secondary-email-verification-sent')
                <p class="account-alert" role="status">
                    A verification link was sent to your secondary email.
                    <a href="{{ route('profile.edit', absolute: false) }}">Return to profile settings</a> to resend it if needed.
                </p>
            @endif

            <article class="employee-portal-card">
                <div class="employee-account-heading">
                    <div>
                        <p class="preview-eyebrow">Your account</p>
                        <h2>Profile information</h2>
                    </div>
                    <a class="secondary employee-profile-edit" href="{{ route('profile.edit', absolute: false) }}">Edit profile</a>
                </div>
                <div class="employee-account-summary">
                    @if ($user->profile_photo_path)
                        <img class="employee-account-avatar" src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }} profile picture">
                    @else
                        <span class="employee-account-avatar" aria-hidden="true">{{ $profileInitials }}</span>
                    @endif
                    <div class="employee-account-identity">
                        <h2>
                            <span class="employee-account-name-birthday" tabindex="0" aria-describedby="employeeBirthdayTooltip">
                                {{ $user->name }}
                                <span class="employee-account-birthday-bubble" id="employeeBirthdayTooltip" role="tooltip">
                                    {{ $user->date_of_birth?->format('F j') ?? 'Add your birthday in Edit profile' }}
                                </span>
                            </span>
                            <span class="account-role-badge" data-role="{{ $user->role }}">{{ ucfirst($user->role) }}</span>
                        </h2>
                        <p>{{ $user->email }}</p>
                    </div>
                    <span class="employee-email-status {{ $user->hasVerifiedEmail() ? 'verified' : 'unverified' }}" role="status">
                        {{ $user->hasVerifiedEmail() ? 'Email verified' : 'Email not verified' }}
                    </span>
                </div>
                <div class="profile-details-heading">
                    <div>
                        <p class="preview-eyebrow">Account details</p>
                        <h3>{{ $isAdmin ? 'Personal information' : 'Workplace & personal information' }}</h3>
                    </div>
                </div>
                <div class="employee-profile-details {{ $isAdmin ? 'admin-profile-details' : '' }}">
                    @unless ($isAdmin)
                        <div><span>Employee ID</span><strong>{{ $user->employee_number ?: 'Not assigned' }}</strong></div>
                        <div><span>Department:</span><strong>{{ $user->department ?: 'Not assigned' }}</strong></div>
                        <div><span>Position</span><strong>{{ $user->position?->name ?: $user->job_title ?: 'Not specified' }}</strong></div>
                        <div><span>Hire date</span><strong>{{ $user->hire_date?->format('M j, Y') ?? 'Not recorded' }}</strong></div>
                        <div><span>Payroll group</span><strong>{{ $user->payrollGroup?->name ?? 'Not assigned' }}</strong></div>
                        <div><span>Monthly salary rate</span><strong>{{ $user->salary_rate !== null ? '₱'.number_format((float) $user->salary_rate, 2) : 'Not recorded' }}</strong></div>
                    @endunless
                    <div><span>Contact number</span><strong>{{ $user->contact_number ?: 'Not provided' }}</strong></div>
                    <div><span>Gender</span><strong>{{ $user->gender ?: 'Not provided' }}</strong></div>
                    <div class="employee-profile-address"><span>Address</span><strong>{{ $user->address ?: 'Not provided' }}</strong></div>
                </div>
            </article>

            @if (session('status') === 'birthday-reminder-added')
                <p class="profile-calendar-notice" role="status">Birthday reminder added to your private list.</p>
            @elseif (session('status') === 'birthday-reminder-deleted')
                <p class="profile-calendar-notice" role="status">Birthday reminder removed.</p>
            @endif

            <div class="profile-calendar-panels">
                <section class="employee-home-panel employee-calendar-panel" aria-labelledby="profileCalendarTitle">
                    <div class="employee-home-panel-heading">
                        <div>
                            <p class="preview-eyebrow">Plan ahead</p>
                            <h2 id="profileCalendarTitle">Calendar</h2>
                        </div>
                        <div class="employee-calendar-controls">
                            <button type="button" aria-label="Previous month" data-calendar-previous>&lsaquo;</button>
                            <span data-calendar-month></span>
                            <button type="button" aria-label="Next month" data-calendar-next>&rsaquo;</button>
                        </div>
                    </div>
                    <table class="employee-calendar-table" aria-label="Monthly calendar">
                        <thead>
                            <tr>
                                <th scope="col" aria-label="Sunday">Su</th><th scope="col" aria-label="Monday">Mo</th><th scope="col" aria-label="Tuesday">Tu</th><th scope="col" aria-label="Wednesday">We</th><th scope="col" aria-label="Thursday">Th</th><th scope="col" aria-label="Friday">Fr</th><th scope="col" aria-label="Saturday">Sa</th>
                            </tr>
                        </thead>
                        <tbody data-calendar-grid></tbody>
                    </table>
                    <div class="employee-calendar-legend" aria-label="Calendar event legend">
                        <span><i class="holiday-dot"></i>Holiday</span>
                        <span><i class="birthday-dot"></i>Birthday</span>
                    </div>
                </section>

                <section class="employee-home-panel" aria-labelledby="profileHolidaysTitle">
                    <div class="employee-home-panel-heading">
                        <div>
                            <p class="preview-eyebrow">National &amp; company</p>
                            <h2 id="profileHolidaysTitle">Upcoming holidays</h2>
                        </div>
                    </div>
                    <p class="employee-home-panel-note">National holidays and company-designated days off.</p>
                    @if ($upcomingHolidays->isEmpty())
                        <p class="employee-home-empty">No upcoming holidays to show.</p>
                    @else
                        <ul class="employee-upcoming-list">
                            @foreach ($upcomingHolidays as $holiday)
                                <li>
                                    <strong>{{ $holiday['name'] }}</strong>
                                    <time datetime="{{ $holiday['date'] }}">{{ $holiday['display_date'] }}{{ isset($holiday['source']) ? ' · '.$holiday['source'] : '' }}</time>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="employee-home-panel" aria-labelledby="profileBirthdaysTitle">
                    <div class="employee-home-panel-heading">
                        <div>
                            <p class="preview-eyebrow">People to remember</p>
                            <h2 id="profileBirthdaysTitle">Upcoming birthdays</h2>
                        </div>
                        <button class="profile-add-birthday" type="button" data-open-birthday-dialog>+ Remember</button>
                    </div>
                    <p class="employee-home-panel-note">Employee birthdays and your private reminders.</p>
                    @if ($upcomingBirthdays->isEmpty())
                        <p class="employee-home-empty">No upcoming birthdays to show.</p>
                    @else
                        <ul class="employee-upcoming-list profile-birthday-list">
                            @foreach ($upcomingBirthdays as $birthday)
                                <li class="profile-birthday-item">
                                    <div class="profile-birthday-name">
                                        <strong><span title="Birthday: {{ $birthday['tooltip_date'] }}">{{ $birthday['name'] }}</span></strong>
                                        @if (isset($birthday['remembered_id']))
                                            <span class="profile-reminder-tag">Private</span>
                                        @endif
                                    </div>
                                    <div class="profile-birthday-actions">
                                        <time datetime="{{ $birthday['date'] }}">{{ $birthday['display_date'] }}</time>
                                        @if (isset($birthday['remembered_id']))
                                            <form method="POST" action="{{ route('profile.remembered-birthdays.destroy', ['rememberedBirthday' => $birthday['remembered_id']], absolute: false) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="profile-birthday-remove" type="submit" aria-label="Remove reminder for {{ $birthday['name'] }}">Remove</button>
                                            </form>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>
        <script>window.profileCalendarEvents = @js($calendarEvents);</script>
        <script src="{{ asset('js/month-calendar.js') }}?v={{ hash_file('sha256', public_path('js/month-calendar.js')) }}" defer></script>
        <script src="{{ asset('js/profile-calendar.js') }}?v={{ hash_file('sha256', public_path('js/profile-calendar.js')) }}" defer></script>
        <script src="{{ asset('js/profile-notifications.js') }}?v={{ hash_file('sha256', public_path('js/profile-notifications.js')) }}" defer></script>
    </main>
</div>
<dialog class="profile-birthday-dialog" aria-labelledby="rememberedBirthdayDialogTitle" data-birthday-dialog data-open-on-load="{{ $errors->has('name') || $errors->has('birthday_date') ? 'true' : 'false' }}">
    <form method="POST" action="{{ route('profile.remembered-birthdays.store', absolute: false) }}">
        @csrf
        <div class="profile-birthday-dialog-heading">
            <div>
                <p class="preview-eyebrow">Private reminder</p>
                <h2 id="rememberedBirthdayDialogTitle">Remember a birthday</h2>
            </div>
            <button type="button" class="profile-birthday-dialog-close" data-close-birthday-dialog aria-label="Close">×</button>
        </div>
        <div class="field">
            <label for="rememberedBirthdayName">Name</label>
            <input id="rememberedBirthdayName" name="name" type="text" value="{{ old('name') }}" maxlength="120" autocomplete="off" required>
            @error('name') <span class="field-error">{{ $message }}</span> @enderror
        </div>
        <div class="field">
            <label for="rememberedBirthdayDate">Birthday</label>
            <input id="rememberedBirthdayDate" name="birthday_date" type="date" value="{{ old('birthday_date') }}" required>
            @error('birthday_date') <span class="field-error">{{ $message }}</span> @enderror
        </div>
        <p class="profile-birthday-privacy">Only you can see reminders you add here. They repeat annually.</p>
        <div class="profile-birthday-dialog-actions">
            <button class="secondary" type="button" data-close-birthday-dialog>Cancel</button>
            <button class="primary" type="submit">Save birthday</button>
        </div>
    </form>
</dialog>
</body>
</html>
