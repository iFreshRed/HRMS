<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PeopleSphere - Employee Workspace</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}?v={{ hash_file('sha256', public_path('css/peoplesphere.css')) }}">
    <script>
        window.employeeAttendanceEndpoints = @js([
            'timeIn' => route('employee.attendance.time-in', ['shift' => '__ID__'], absolute: false),
            'timeOut' => route('employee.attendance.time-out', ['shift' => '__ID__'], absolute: false),
        ]);
    </script>
    <script>window.employeeCalendarEvents = @js($calendarEvents);</script>
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
    <script src="{{ asset('js/month-calendar.js') }}?v={{ hash_file('sha256', public_path('js/month-calendar.js')) }}" defer></script>
    <script src="{{ asset('js/workspace-filters.js') }}" defer></script>
    <script src="{{ asset('js/count-up.js') }}?v={{ hash_file('sha256', public_path('js/count-up.js')) }}" defer></script>
    <script src="{{ asset('js/employee-workspace.js') }}?v={{ hash_file('sha256', public_path('js/employee-workspace.js')) }}" defer></script>
</head>
<body class="employee-workspace-page" data-initial-section="{{ $errors->any() ? 'leave-request' : 'dashboard' }}">
<x-login-success-popup />
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => route('employee.workspace', absolute: false),
        'activeSection' => 'dashboard',
    ])

    <main class="main">
        <header class="topbar">
            <div>
                <h1 id="employeePageTitle">Dashboard</h1>
                <p class="subtitle" id="employeePageSubtitle">Your schedule, attendance, and requests at a glance.</p>
            </div>
        </header>

        <div class="employee-portal-content">
            <section class="employee-portal-section" id="dashboard" data-employee-section="dashboard">
                <article class="employee-portal-card employee-dashboard-hero">
                    <div>
                        <p class="preview-eyebrow">{{ $today->format('l, F j, Y') }} · {{ auth()->user()->department ?: 'PeopleSphere' }}</p>
                        <h2>Welcome back, {{ auth()->user()->name }}</h2>
                        <p>Keep track of your upcoming shifts, attendance, and time away.</p>
                    </div>
                </article>

                <section class="employee-dashboard-stats" aria-label="Your workspace summary">
                    <a href="{{ route('employee.workspace', absolute: false) }}#roster"><span>Upcoming shifts</span><strong data-count-up>{{ $shifts->count() }}</strong><small>Assigned to you</small></a>
                    <a href="{{ route('employee.workspace', absolute: false) }}#leave-request"><span>Pending leave</span><strong data-count-up>{{ $pendingLeaveCount }}</strong><small>Awaiting review</small></a>
                    <a href="{{ route('employee.workspace', absolute: false) }}#leave-request"><span>Saved drafts</span><strong data-count-up>{{ $draftLeaveCount }}</strong><small>Continue anytime</small></a>
                    <a href="{{ route('employee.workspace', absolute: false) }}#attendance"><span>Attendance records</span><strong data-count-up>{{ $attendanceCount }}</strong><small>Saved time records</small></a>
                </section>

                <div class="employee-dashboard-overview">
                    <section class="employee-home-panel">
                        <div class="employee-home-panel-heading">
                            <div><p class="preview-eyebrow">On your schedule</p><h2>Upcoming shifts</h2></div>
                            <a href="{{ route('employee.workspace', absolute: false) }}#roster">View all <span aria-hidden="true">→</span></a>
                        </div>
                        @forelse ($shifts->take(3) as $shift)
                            <article class="employee-dashboard-list-item">
                                <time datetime="{{ $shift->shift_date->toDateString() }}"><strong>{{ $shift->shift_date->format('M j') }}</strong><span>{{ $shift->shift_date->format('D') }}</span></time>
                                <div><strong>{{ $shift->work }}</strong><span>{{ $shift->formattedSchedule() }}</span></div>
                            </article>
                        @empty
                            <div class="employee-portal-empty"><strong>No upcoming shifts</strong><p>Your department staff will add your schedule here.</p></div>
                        @endforelse
                    </section>

                    <section class="employee-home-panel">
                        <div class="employee-home-panel-heading">
                            <div><p class="preview-eyebrow">Time away</p><h2>Recent leave requests</h2></div>
                            <a href="{{ route('employee.workspace', absolute: false) }}#leave-request">View requests <span aria-hidden="true">→</span></a>
                        </div>
                        @forelse ($dashboardLeaveRequests as $leaveRequest)
                            <article class="employee-dashboard-leave-item">
                                <div><strong>{{ $leaveRequest->leave_type }}</strong><span>{{ $leaveRequest->start_date?->format('M j') ?? 'Dates needed' }}{{ $leaveRequest->end_date ? ' – '.$leaveRequest->end_date->format('M j, Y') : '' }}</span></div>
                                <span class="employee-request-status {{ strtolower($leaveRequest->status) }}">{{ $leaveRequest->status }}</span>
                            </article>
                        @empty
                            <div class="employee-portal-empty"><strong>No leave requests yet</strong><p>Start a request or save a draft for later.</p><a href="{{ route('employee.workspace', absolute: false) }}#leave-request">Create a request</a></div>
                        @endforelse
                    </section>
                </div>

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
                                <p class="preview-eyebrow">National &amp; company</p>
                                <h2 id="employeeHolidaysTitle">Upcoming holidays</h2>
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
                    <h2>My Shifts</h2>
                    @if ($shifts->isEmpty())
                        <div class="employee-portal-empty">
                            <strong>No roster published yet</strong>
                            <p>Your roster and shift schedule will appear here when an administrator assigns shifts.</p>
                        </div>
                    @else
                        <div class="workspace-filter-bar" data-workspace-filter="employeeRosterList">
                            <label class="workspace-filter-search">
                                <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                                <input type="search" data-filter-search placeholder="Search work or date" aria-label="Search your shifts">
                            </label>
                            <label class="workspace-filter-date">
                                <span>From</span>
                                <input type="date" data-filter-date-from aria-label="Filter shifts from date">
                            </label>
                            <label class="workspace-filter-date">
                                <span>To</span>
                                <input type="date" data-filter-date-to aria-label="Filter shifts to date">
                            </label>
                            <button class="primary workspace-filter-submit" type="button" data-filter-submit>Search</button>
                            <span class="workspace-filter-count" data-filter-count aria-live="polite"></span>
                            <button class="workspace-filter-clear" type="button" data-filter-clear hidden>Clear</button>
                        </div>
                        <div class="employee-roster-list" id="employeeRosterList">
                            @foreach ($shifts as $shift)
                                <article class="employee-roster-shift" data-filter-row data-date="{{ $shift->shift_date->toDateString() }}">
                                    <div>
                                        <time datetime="{{ $shift->shift_date->toDateString() }}">{{ $shift->shift_date->format('D, M j, Y') }}</time>
                                        <strong>{{ $shift->formattedSchedule() }}</strong>
                                    </div>
                                    <p><strong>Work:</strong> {{ $shift->work }}</p>
                                    @if ($shift->notes)
                                        <p>{{ $shift->notes }}</p>
                                    @endif
                                </article>
                            @endforeach
                            <div class="employee-filter-empty" data-filter-no-results hidden>No shifts match your search.</div>
                        </div>
                    @endif
                </article>
            </section>

            <section class="employee-portal-section" id="attendance" data-employee-section="attendance" hidden>
                <article class="employee-portal-card">
                    @php($attendanceClockNow = \Illuminate\Support\Carbon::now('Asia/Manila'))
                    <div class="employee-attendance-heading">
                        <div>
                            <p class="preview-eyebrow">Time records</p>
                            <h2>Attendance</h2>
                        </div>
                        <div class="employee-attendance-clock" aria-label="Current time in Philippine Standard Time">
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 7v5l3 2"></path>
                            </svg>
                            <div>
                                <time
                                    data-attendance-clock
                                    data-server-now="{{ $attendanceClockNow->toIso8601String() }}"
                                    data-timezone="Asia/Manila"
                                    datetime="{{ $attendanceClockNow->toIso8601String() }}"
                                >{{ $attendanceClockNow->format('g:i:s A') }}</time>
                                <span>PHT · Asia/Manila</span>
                            </div>
                        </div>
                    </div>
                    <p class="employee-home-panel-note">Save your time in and time out for shifts scheduled today. Your department staff will see updates in their Attendance workspace.</p>
                    <p id="employeeAttendanceFeedback" class="employee-attendance-feedback" role="status" aria-live="polite"></p>

                    @if ($todayShifts->isEmpty())
                        <div class="employee-portal-empty">
                            <strong>No shift scheduled today</strong>
                            <p>Attendance becomes available here after your department staff assigns your shift.</p>
                        </div>
                    @else
                        <div id="employeeAttendanceShifts" class="employee-attendance-shifts">
                            @foreach ($todayShifts as $shift)
                                @php($attendance = $shift->attendanceRecord)
                                <article class="employee-attendance-shift">
                                    <div>
                                        <p class="employee-attendance-work">{{ $shift->work }}</p>
                                        <time datetime="{{ $shift->shift_date->toDateString() }}">{{ $shift->shift_date->format('D, M j, Y') }}</time>
                                        <strong>Scheduled: {{ $shift->formattedSchedule() }}</strong>
                                    </div>
                                    @if ($attendance?->time_in)
                                        <p>Time in: <strong>{{ \Illuminate\Support\Carbon::parse($attendance->time_in)->format('g:i A') }}</strong> · {{ $attendance->status }}</p>
                                    @endif
                                    @if ($attendance?->time_out)
                                        <p>Time out: <strong>{{ \Illuminate\Support\Carbon::parse($attendance->time_out)->format('g:i A') }}</strong></p>
                                        <span class="employee-attendance-complete">Attendance saved</span>
                                    @elseif ($attendance?->time_in)
                                        <button class="primary" type="button" data-attendance-action="time-out" data-shift-id="{{ $shift->id }}">Time out</button>
                                    @else
                                        <button class="primary" type="button" data-attendance-action="time-in" data-shift-id="{{ $shift->id }}">Time in</button>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @endif

                    <h3 class="employee-attendance-history-title">Recent attendance</h3>
                    <div class="workspace-filter-bar" data-workspace-filter="employeeAttendanceRows">
                        <label class="workspace-filter-search">
                            <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                            <input type="search" data-filter-search placeholder="Search task, date, or status" aria-label="Search your attendance">
                        </label>
                        <label class="workspace-filter-date">
                            <span>From</span>
                            <input type="date" data-filter-date-from aria-label="Filter attendance from date">
                        </label>
                        <label class="workspace-filter-date">
                            <span>To</span>
                            <input type="date" data-filter-date-to aria-label="Filter attendance to date">
                        </label>
                        <label class="workspace-filter-select">
                            <span>Status</span>
                            <select data-filter-attribute="status" aria-label="Filter attendance by status">
                                <option value="">All statuses</option>
                                @foreach ($attendanceRecords->pluck('status')->unique() as $status)
                                    <option value="{{ strtolower($status) }}">{{ $status }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="primary workspace-filter-submit" type="button" data-filter-submit>Search</button>
                        <span class="workspace-filter-count" data-filter-count aria-live="polite"></span>
                        <button class="workspace-filter-clear" type="button" data-filter-clear hidden>Clear</button>
                    </div>
                    <div class="employee-attendance-table-wrap">
                        <table class="employee-attendance-table">
                            <thead><tr><th>Date</th><th>Work / task</th><th>Scheduled hours</th><th>Time in</th><th>Time out</th><th>Status</th></tr></thead>
                            <tbody id="employeeAttendanceRows">
                            @forelse ($attendanceRecords as $record)
                                <tr data-filter-row data-status="{{ strtolower($record->status) }}" data-date="{{ $record->attendance_date->toDateString() }}">
                                    <td>{{ $record->attendance_date->format('M j, Y') }}</td>
                                    <td>{{ $record->shift?->work ?: 'No linked schedule' }}</td>
                                    <td>{{ $record->shift?->formattedSchedule() ?? '—' }}</td>
                                    <td>{{ $record->time_in ? \Illuminate\Support\Carbon::parse($record->time_in)->format('g:i A') : '—' }}</td>
                                    <td>{{ $record->time_out ? \Illuminate\Support\Carbon::parse($record->time_out)->format('g:i A') : '—' }}</td>
                                    <td>{{ $record->status }}</td>
                                </tr>
                            @empty
                                <tr data-filter-empty><td colspan="6">No attendance records yet.</td></tr>
                            @endforelse
                            <tr data-filter-no-results hidden><td colspan="6">No attendance records match those filters.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>

            <section class="employee-portal-section" id="documents" data-employee-section="documents" hidden>
                <article class="employee-portal-card">
                    <p class="preview-eyebrow">My files</p>
                    <h2>Documents</h2>
                    @if ($employeeDocuments->isEmpty())
                        <div class="employee-portal-empty">
                            <strong>No documents available yet</strong>
                            <p>Documents shared with you will appear here.</p>
                        </div>
                    @else
                        <div class="staff-table-wrap">
                            <table class="staff-data-table employee-document-table">
                                <thead>
                                <tr><th>Title</th><th>Category</th><th>File name</th><th>Uploaded</th><th>Action</th></tr>
                                </thead>
                                <tbody>
                                @foreach ($employeeDocuments as $document)
                                    <tr>
                                        <td>{{ $document->title }}</td>
                                        <td>{{ $document->category ?: '—' }}</td>
                                        <td>{{ $document->original_name }}</td>
                                        <td><time datetime="{{ $document->created_at->toIso8601String() }}">{{ $document->created_at->format('M j, Y') }}</time></td>
                                        <td>
                                            <a
                                                class="account-position-trigger"
                                                href="{{ route('employee-documents.download', ['document' => $document->id], absolute: false) }}"
                                            >Download</a>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </article>
            </section>

            <section class="employee-portal-section" id="payslips" data-employee-section="payslips" hidden>
                <article class="employee-portal-card">
                    <p class="preview-eyebrow">My pay</p>
                    <h2>Payslips</h2>
                    <p class="employee-home-panel-note">Only finalized payslips for your employee account are shown here.</p>
                    <div class="staff-table-wrap">
                        <table class="staff-data-table" aria-label="Your paid payslips">
                            <thead><tr><th>Employee</th><th>Pay period</th><th>Gross pay</th><th>Other deductions</th><th>PHIC</th><th>HDM</th><th>Net pay</th><th>Status</th></tr></thead>
                            <tbody>
                            @forelse ($payslips as $payslip)
                                <tr>
                                    <td><strong>{{ auth()->user()?->name }}</strong><small class="staff-payroll-department">{{ auth()->user()?->department ?: 'Unassigned' }}</small></td>
                                    <td>{{ $payslip->period_start->format('M j') }} – {{ $payslip->period_end->format('M j, Y') }}</td>
                                    <td>₱{{ number_format((float) $payslip->basic_pay, 2) }}</td>
                                    <td>₱{{ number_format((float) $payslip->deductions, 2) }}</td>
                                    <td>₱{{ number_format((float) $payslip->phic, 2) }}</td>
                                    <td>₱{{ number_format((float) $payslip->hdmf, 2) }}</td>
                                    <td><strong>₱{{ number_format((float) $payslip->net_pay, 2) }}</strong></td>
                                    <td>{{ $payslip->status }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8">No finalized payslips are available yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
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
                                    <button class="primary" type="submit" name="intent" value="submit">Send</button>
                                </div>
                            </form>
                        </dialog>
                    </div>

                    @if (session('status') === 'leave-draft-saved')
                        <p class="employee-leave-success" role="status">Draft saved. You can continue it anytime.</p>
                    @endif
                    @if (session('status') === 'leave-request-submitted')
                        <p class="employee-leave-success" role="status">Your leave request was sent to your department staff and the admin for review.</p>
                    @endif

                    @if ($leaveRequests->isEmpty())
                        <div class="employee-portal-empty">
                            <strong>No leave requests to show</strong>
                            <p>Your submitted requests and their review status will appear here.</p>
                        </div>
                    @else
                        <div class="workspace-filter-bar" data-workspace-filter="employeeLeaveHistory" data-range-start-attribute="startDate" data-range-end-attribute="endDate">
                            <label class="workspace-filter-search">
                                <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                                <input type="search" data-filter-search placeholder="Search leave type or reason" aria-label="Search your leave requests">
                            </label>
                            <label class="workspace-filter-date">
                                <span>From</span>
                                <input type="date" data-filter-date-from aria-label="Filter leave requests from date">
                            </label>
                            <label class="workspace-filter-date">
                                <span>To</span>
                                <input type="date" data-filter-date-to aria-label="Filter leave requests to date">
                            </label>
                            <label class="workspace-filter-select">
                                <span>Status</span>
                                <select data-filter-attribute="status" aria-label="Filter leave requests by status">
                                    <option value="">All statuses</option>
                                    @foreach ($leaveRequests->pluck('status')->unique() as $status)
                                        <option value="{{ strtolower($status) }}">{{ $status }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <button class="primary workspace-filter-submit" type="button" data-filter-submit>Search</button>
                            <span class="workspace-filter-count" data-filter-count aria-live="polite"></span>
                            <button class="workspace-filter-clear" type="button" data-filter-clear hidden>Clear</button>
                        </div>
                        <div class="employee-leave-history" id="employeeLeaveHistory" aria-label="Your leave request history">
                            @foreach ($leaveRequests as $leaveRequest)
                                <article class="employee-leave-history-item" data-filter-row data-status="{{ strtolower($leaveRequest->status) }}" data-start-date="{{ $leaveRequest->start_date?->toDateString() }}" data-end-date="{{ $leaveRequest->end_date?->toDateString() }}">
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
                            <div class="employee-filter-empty" data-filter-no-results hidden>No requests match your filters.</div>
                        </div>
                    @endif
                </article>
            </section>
        </div>
    </main>
</div>
</body>
</html>
