<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PeopleSphere - Employee Workspace</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}?v={{ hash_file('sha256', public_path('css/peoplesphere.css')) }}">
    <script>window.employeeCalendarEvents = @js($calendarEvents);</script>
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
    <script src="{{ asset('js/employee-workspace.js') }}?v={{ hash_file('sha256', public_path('js/employee-workspace.js')) }}" defer></script>
</head>
<body data-initial-section="{{ $errors->any() ? 'leave-request' : 'profile' }}">
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => route('employee.workspace', absolute: false),
        'activeSection' => 'profile',
    ])

    <main class="main">
        <header class="topbar">
            <div>
                <h1 id="employeePageTitle">My profile</h1>
                <p class="subtitle" id="employeePageSubtitle">Your personal PeopleSphere workspace.</p>
            </div>
        </header>

        <div class="employee-portal-content">
            <section class="employee-portal-section" id="profile" data-employee-section="profile">
                <article class="employee-portal-card">
                    <div class="employee-account-heading">
                        <p class="preview-eyebrow">Account details</p>
                        <a class="secondary employee-profile-edit" href="{{ route('profile.edit') }}">Edit profile</a>
                    </div>
                    <div class="employee-account-summary">
                        <span class="employee-account-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        <div class="employee-account-identity">
                            <h2>
                                <span
                                    class="employee-account-name-birthday"
                                    tabindex="0"
                                    aria-describedby="employeeBirthdayTooltip"
                                >
                                    {{ auth()->user()->name }}
                                    <span class="employee-account-birthday-bubble" id="employeeBirthdayTooltip" role="tooltip">
                                        {{ auth()->user()->date_of_birth?->format('F j') ?? 'Add your birthday in Edit profile' }}
                                    </span>
                                </span>
                            </h2>
                            <p>{{ auth()->user()->email }}</p>
                            <small class="employee-account-id">ID: <strong>{{ auth()->user()->employee_number ?: 'Not assigned' }}</strong></small>
                            @if (auth()->user()->department)
                                <small class="employee-account-id">Department: <strong>{{ auth()->user()->department }}</strong></small>
                            @endif
                        </div>
                        <span class="employee-email-status {{ auth()->user()->hasVerifiedEmail() ? 'verified' : 'unverified' }}" role="status">
                            {{ auth()->user()->hasVerifiedEmail() ? 'Email verified' : 'Email not verified' }}
                        </span>
                    </div>
                </article>

                <section class="employee-leave-summary" data-leave-summary aria-label="Leave balance summary">
                    <article class="employee-leave-card total">
                        <div class="employee-leave-card-heading">
                            <span>Total Leave</span>
                            <span class="employee-leave-caption">Annual allowance</span>
                        </div>
                        <strong class="employee-leave-value" data-leave-count="20" aria-label="20 days">20</strong>
                        <span class="employee-leave-unit">days per year</span>
                        <div class="employee-leave-track" aria-hidden="true"><span class="employee-leave-fill" data-leave-progress="100" style="width:100%"></span></div>
                    </article>
                    <article class="employee-leave-card used">
                        <div class="employee-leave-card-heading">
                            <span>Used Leave</span>
                            <span class="employee-leave-caption">Sample usage</span>
                        </div>
                        <strong class="employee-leave-value" data-leave-count="5" aria-label="5 days">5</strong>
                        <span class="employee-leave-unit">days used</span>
                        <div class="employee-leave-track" aria-hidden="true"><span class="employee-leave-fill" data-leave-progress="25" style="width:25%"></span></div>
                    </article>
                    <article class="employee-leave-card remaining">
                        <div class="employee-leave-card-heading">
                            <span>Remaining Leave</span>
                            <span class="employee-leave-caption">Available</span>
                        </div>
                        <strong class="employee-leave-value" data-leave-count="15" aria-label="15 days">15</strong>
                        <span class="employee-leave-unit">days remaining</span>
                        <div class="employee-leave-track" aria-hidden="true"><span class="employee-leave-fill" data-leave-progress="75" style="width:75%"></span></div>
                    </article>
                </section>
                <p class="employee-leave-note">Sample leave balance only — not yet linked to leave requests.</p>

                <div class="employee-home-panels">
                    <section class="employee-home-panel employee-calendar-panel" aria-labelledby="employeeCalendarTitle">
                        <div class="employee-home-panel-heading">
                            <div>
                                <p class="preview-eyebrow">Plan ahead</p>
                                <h2 id="employeeCalendarTitle">Calendar</h2>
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

                    <section class="employee-home-panel" aria-labelledby="employeeHolidaysTitle">
                        <div class="employee-home-panel-heading">
                            <div>
                                <p class="preview-eyebrow">Philippines</p>
                                <h2 id="employeeHolidaysTitle">Upcoming holidays</h2>
                            </div>
                        </div>
                        <p class="employee-home-panel-note">Regular national holidays; special dates may vary by proclamation.</p>
                        @if ($upcomingHolidays->isEmpty())
                            <p class="employee-home-empty">No upcoming holidays to show.</p>
                        @else
                            <ul class="employee-upcoming-list">
                                @foreach ($upcomingHolidays as $holiday)
                                    <li>
                                        <strong>{{ $holiday['name'] }}</strong>
                                        <time datetime="{{ $holiday['date'] }}">{{ $holiday['display_date'] }}</time>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>

                    <section class="employee-home-panel" aria-labelledby="employeeBirthdaysTitle">
                        <div class="employee-home-panel-heading">
                            <div>
                                <p class="preview-eyebrow">Your coworkers</p>
                                <h2 id="employeeBirthdaysTitle">Upcoming birthdays</h2>
                            </div>
                        </div>
                        <p class="employee-home-panel-note">Hover over a name to see the birthday.</p>
                        @if ($upcomingBirthdays->isEmpty())
                            <p class="employee-home-empty">No birthdays on file yet. Employees can add their birthday in Edit profile.</p>
                        @else
                            <ul class="employee-upcoming-list">
                                @foreach ($upcomingBirthdays as $birthday)
                                    <li>
                                        <strong>
                                            <span
                                                class="employee-birthday-name"
                                                title="Birthday: {{ $birthday['tooltip_date'] }}"
                                                tabindex="0"
                                            >{{ $birthday['name'] }}</span>
                                        </strong>
                                        <time datetime="{{ $birthday['date'] }}">{{ $birthday['display_date'] }}</time>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                </div>
            </section>

            <section class="employee-portal-section" id="roster" data-employee-section="roster" hidden>
                <article class="employee-portal-card">
                    <p class="preview-eyebrow">My schedule</p>
                    <h2>Roster / Shifts</h2>
                    @if ($shifts->isEmpty())
                        <div class="employee-portal-empty">
                            <strong>No roster published yet</strong>
                            <p>Your roster and shift schedule will appear here when an administrator assigns shifts.</p>
                        </div>
                    @else
                        <div class="employee-roster-list">
                            @foreach ($shifts as $shift)
                                <article class="employee-roster-shift">
                                    <div>
                                        <time datetime="{{ $shift->shift_date->toDateString() }}">{{ $shift->shift_date->format('D, M j, Y') }}</time>
                                        <strong>{{ \Illuminate\Support\Carbon::parse($shift->start_time)->format('g:i A') }} – {{ \Illuminate\Support\Carbon::parse($shift->end_time)->format('g:i A') }}</strong>
                                    </div>
                                    @if ($shift->notes)
                                        <p>{{ $shift->notes }}</p>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @endif
                </article>
            </section>

            <section class="employee-portal-section" id="documents" data-employee-section="documents" hidden>
                <article class="employee-portal-card">
                    <p class="preview-eyebrow">My files</p>
                    <h2>Documents / Payslips</h2>
                    <div class="employee-portal-empty">
                        <strong>No documents available yet</strong>
                        <p>Payslips and other documents shared with you will appear here.</p>
                    </div>
                </article>
            </section>

            <section class="employee-portal-section" id="leave-request" data-employee-section="leave-request" hidden>
                <article class="employee-portal-card">
                    <div class="employee-leave-request-heading">
                        <div>
                            <p class="preview-eyebrow">Time away</p>
                            <h2>Leave Request</h2>
                        </div>
                        <button class="primary employee-create-button" type="button" data-open-leave-dialog>Create request</button>
                        <dialog
                            class="employee-leave-dialog"
                            aria-labelledby="employeeLeaveDialogTitle"
                            @if ($errors->any()) data-open-on-load="true" @endif
                        >
                            <div class="employee-leave-dialog-header">
                                <div>
                                    <p class="preview-eyebrow">Time away</p>
                                    <h2 id="employeeLeaveDialogTitle" data-leave-form-title>{{ old('draft_id') ? 'Continue draft' : 'Create leave request' }}</h2>
                                </div>
                                <button class="employee-leave-dialog-close" type="button" aria-label="Close dialog" data-close-leave-dialog>&times;</button>
                            </div>
                            <form class="employee-leave-form" method="POST" action="{{ route('employee.leave-requests.store') }}">
                                @csrf
                                <input type="hidden" name="draft_id" value="{{ old('draft_id') }}">
                                <div class="employee-leave-form-grid">
                                    <div class="field">
                                        <label for="leave_type">Leave type</label>
                                        <select id="leave_type" name="leave_type" required>
                                            <option value="">Select a leave type</option>
                                            @foreach (['Vacation', 'Sick leave', 'Personal'] as $leaveType)
                                                <option value="{{ $leaveType }}" @selected(old('leave_type') === $leaveType)>{{ $leaveType }}</option>
                                            @endforeach
                                        </select>
                                        @error('leave_type')
                                            <p class="field-error">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="field">
                                        <label for="start_date">Start date</label>
                                        <input id="start_date" name="start_date" type="date" value="{{ old('start_date') }}" required>
                                        @error('start_date')
                                            <p class="field-error">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="field">
                                        <label for="end_date">End date</label>
                                        <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}" required>
                                        @error('end_date')
                                            <p class="field-error">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="field full">
                                        <label for="reason">Reason</label>
                                        <textarea id="reason" name="reason" rows="4" maxlength="2000" required>{{ old('reason') }}</textarea>
                                        @error('reason')
                                            <p class="field-error">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                                <p class="employee-leave-form-help">Requested days are counted as calendar days, including weekends.</p>
                                <div class="employee-leave-form-actions">
                                    <button class="secondary employee-leave-cancel" type="button" data-cancel-leave-request>Cancel</button>
                                    <button class="secondary employee-leave-save-draft" type="submit" name="intent" value="draft" formnovalidate data-save-leave-draft>{{ old('draft_id') ? 'Update draft' : 'Save draft' }}</button>
                                    <button class="primary" type="submit" name="intent" value="submit">Send to admin</button>
                                </div>
                            </form>
                        </dialog>
                    </div>

                    @if (session('status') === 'leave-draft-saved')
                        <p class="employee-leave-success" role="status">Draft saved. You can continue it anytime.</p>
                    @endif
                    @if (session('status') === 'leave-request-submitted')
                        <p class="employee-leave-success" role="status">Your leave request was sent to the admin for review.</p>
                    @endif

                    @if ($leaveRequests->isEmpty())
                        <div class="employee-portal-empty">
                            <strong>No leave requests to show</strong>
                            <p>Your submitted requests and their review status will appear here.</p>
                        </div>
                    @else
                        <div class="employee-leave-history" aria-label="Your leave request history">
                            @foreach ($leaveRequests as $leaveRequest)
                                <article class="employee-leave-history-item">
                                    <div class="employee-leave-history-heading">
                                        <div>
                                            <strong>{{ $leaveRequest->leave_type }}</strong>
                                            <span>
                                                @if ($leaveRequest->start_date || $leaveRequest->end_date)
                                                    {{ $leaveRequest->start_date ? $leaveRequest->start_date->format('M j, Y') : 'Start date not set' }}
                                                    –
                                                    {{ $leaveRequest->end_date ? $leaveRequest->end_date->format('M j, Y') : 'End date not set' }}
                                                @else
                                                    Dates not set
                                                @endif
                                            </span>
                                        </div>
                                        <span class="employee-request-status {{ strtolower($leaveRequest->status) }}">{{ $leaveRequest->status }}</span>
                                    </div>
                                    <p>{{ $leaveRequest->reason ?: 'No reason added yet.' }}</p>
                                    @if ($leaveRequest->days_requested !== null)
                                        <small>{{ $leaveRequest->days_requested }} {{ $leaveRequest->days_requested === 1 ? 'day' : 'days' }} requested</small>
                                    @else
                                        <small>Dates needed to calculate requested days</small>
                                    @endif
                                    @if ($leaveRequest->status === 'Draft')
                                        <div class="employee-leave-history-actions">
                                            <button
                                                class="secondary employee-continue-draft"
                                                type="button"
                                                data-edit-leave-draft
                                                data-draft-id="{{ $leaveRequest->id }}"
                                                data-leave-type="{{ $leaveRequest->leave_type }}"
                                                data-start-date="{{ $leaveRequest->start_date ? $leaveRequest->start_date->format('Y-m-d') : '' }}"
                                                data-end-date="{{ $leaveRequest->end_date ? $leaveRequest->end_date->format('Y-m-d') : '' }}"
                                                data-reason="{{ $leaveRequest->reason }}"
                                            >Continue draft</button>
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @endif
                </article>
            </section>
        </div>
    </main>
</div>
</body>
</html>
