<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PeopleSphere - Shift Management</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}?v={{ hash_file('sha256', public_path('css/peoplesphere.css')) }}">
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
    <script src="{{ asset('js/time-picker.js') }}?v={{ hash_file('sha256', public_path('js/time-picker.js')) }}" defer></script>
    <script src="{{ asset('js/shift-management.js') }}?v={{ hash_file('sha256', public_path('js/shift-management.js')) }}" defer></script>
</head>
<body class="admin-shift-management-page">
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => $workspaceBaseUrl,
        'workspaceDepartment' => $workspaceDepartment,
        'activeSection' => $activeSection,
    ])

    <main class="main">
        <header class="topbar">
            <div>
                <h1>Shift Management</h1>
                <p class="subtitle">Assign single shifts or monthly schedules with clear work periods and break times.</p>
            </div>
        </header>

        @if (session('status'))
            <p class="roster-status" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="roster-error-summary" role="alert">
                <p>Please review the roster details and try again.</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="roster-workspace">
            <section class="employee-form-card roster-assignment-card" aria-labelledby="assignShiftTitle">
                <h2 id="assignShiftTitle">Assign a monthly schedule</h2>
                <p class="account-description">Set a department employee or staff member’s monthly schedule with separate morning and afternoon work periods. Weekends are skipped automatically.</p>
                <form class="staff-entry-form staff-recurring-form" method="POST" action="{{ route('admin.roster.recurring') }}" data-shift-assignment-form>
                    @csrf
                    <fieldset class="staff-recurring-group staff-recurring-assignment">
                        <legend>Assignment</legend>
                        <div class="staff-recurring-fields">
                            <label>
                                Department
                                <select name="department" required>
                                    <option value="">Select department</option>
                                    @foreach ($departments as $department)
                                        <option value="{{ $department->name }}" @selected(old('department') === $department->name)>{{ $department->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>
                                Employee or staff account
                                <select name="user_id" required disabled>
                                    <option value="">Select a department first</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}" data-department="{{ $employee->department }}" @selected((string) old('user_id') === (string) $employee->id)>{{ $employee->name }} · {{ $employee->role === 'staff' ? 'Staff' : ($employee->employee_number ?: 'No ID') }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>
                                Work / task
                                <input name="work" type="text" value="{{ old('work') }}" maxlength="160" placeholder="e.g., Front desk support" required>
                            </label>
                        </div>
                    </fieldset>
                    <fieldset class="staff-recurring-group staff-recurring-dates">
                        <legend>Schedule dates</legend>
                        <div class="staff-recurring-fields">
                            <label>Start date<input name="start_date" type="date" min="{{ now('Asia/Manila')->toDateString() }}" value="{{ old('start_date', now('Asia/Manila')->toDateString()) }}" required></label>
                            <label>End date<input name="end_date" type="date" min="{{ now('Asia/Manila')->toDateString() }}" value="{{ old('end_date', now('Asia/Manila')->toDateString()) }}" required></label>
                        </div>
                        <p class="account-description">Schedules repeat Monday through Friday. Each day records one attendance session; the midday break is excluded from work hours.</p>
                    </fieldset>
                    <div class="staff-recurring-periods">
                        <fieldset class="staff-recurring-group">
                            <legend>Morning work period</legend>
                            <div class="staff-recurring-fields">
                                @include('staff.partials.time-picker', ['id' => 'adminRecurringMorningStart', 'name' => 'morning_start', 'label' => 'Starts', 'defaultHour' => '07', 'defaultPeriod' => 'AM', 'value' => old('morning_start', '07:00 AM'), 'required' => true])
                                @include('staff.partials.time-picker', ['id' => 'adminRecurringMorningEnd', 'name' => 'morning_end', 'label' => 'Ends', 'defaultHour' => '11', 'defaultMinute' => '30', 'defaultPeriod' => 'AM', 'value' => old('morning_end', '11:30 AM'), 'required' => true])
                            </div>
                        </fieldset>
                        <fieldset class="staff-recurring-group">
                            <legend>Afternoon work period</legend>
                            <div class="staff-recurring-fields">
                                @include('staff.partials.time-picker', ['id' => 'adminRecurringAfternoonStart', 'name' => 'afternoon_start', 'label' => 'Starts', 'defaultHour' => '01', 'defaultPeriod' => 'PM', 'value' => old('afternoon_start', '01:00 PM'), 'required' => true])
                                @include('staff.partials.time-picker', ['id' => 'adminRecurringAfternoonEnd', 'name' => 'afternoon_end', 'label' => 'Ends', 'defaultHour' => '04', 'defaultMinute' => '30', 'defaultPeriod' => 'PM', 'value' => old('afternoon_end', '04:30 PM'), 'required' => true])
                            </div>
                        </fieldset>
                    </div>
                    <label class="staff-recurring-notes">Notes<input name="notes" type="text" value="{{ old('notes') }}" maxlength="120" placeholder="Optional shift details"></label>
                    <div class="staff-recurring-actions">
                        <button class="primary" type="submit">Assign monthly schedule</button>
                        <button class="secondary" type="reset">Clear</button>
                    </div>
                </form>

                <details class="staff-single-shift">
                    <summary>Assign a single-day shift</summary>
                    <form class="staff-entry-form" method="POST" action="{{ route('admin.roster.store') }}" data-shift-assignment-form>
                        @csrf
                        <label>
                            Department
                            <select name="department" required>
                                <option value="">Select department</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->name }}" @selected(old('department') === $department->name)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Employee or staff account
                            <select name="user_id" required disabled>
                                <option value="">Select a department first</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}" data-department="{{ $employee->department }}" @selected((string) old('user_id') === (string) $employee->id)>{{ $employee->name }} · {{ $employee->role === 'staff' ? 'Staff' : ($employee->employee_number ?: 'No ID') }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Date<input name="shift_date" type="date" min="{{ now('Asia/Manila')->toDateString() }}" value="{{ old('shift_date', now('Asia/Manila')->toDateString()) }}" required></label>
                        <label class="staff-wide">Work / task<input name="work" type="text" value="{{ old('work') }}" maxlength="160" placeholder="e.g., Front desk support" required></label>
                        @include('staff.partials.time-picker', ['id' => 'adminSingleShiftStart', 'name' => 'start_time', 'label' => 'Start time', 'defaultHour' => '08', 'defaultPeriod' => 'AM', 'value' => old('start_time', '08:00 AM'), 'required' => true])
                        @include('staff.partials.time-picker', ['id' => 'adminSingleShiftEnd', 'name' => 'end_time', 'label' => 'End time', 'defaultHour' => '04', 'defaultPeriod' => 'PM', 'value' => old('end_time', '04:00 PM'), 'required' => true])
                        @include('staff.partials.time-picker', ['id' => 'adminSingleShiftBreakStart', 'name' => 'break_start_time', 'label' => 'Break starts (optional)', 'defaultHour' => '12', 'defaultPeriod' => 'PM', 'value' => old('break_start_time')])
                        @include('staff.partials.time-picker', ['id' => 'adminSingleShiftBreakEnd', 'name' => 'break_end_time', 'label' => 'Break ends (optional)', 'defaultHour' => '01', 'defaultPeriod' => 'PM', 'value' => old('break_end_time')])
                        <label class="staff-wide">Notes<input name="notes" type="text" value="{{ old('notes') }}" maxlength="120" placeholder="Optional shift details"></label>
                        <button class="primary" type="submit">Assign single shift</button>
                        <button class="secondary" type="reset">Clear</button>
                    </form>
                </details>
            </section>

            <section class="employee-form-card" aria-labelledby="upcomingRosterTitle">
                <div class="roster-list-heading">
                    <div>
                        <h2 id="upcomingRosterTitle">Upcoming shifts</h2>
                        <p class="account-description">Scheduled work assignments for each department and employee.</p>
                    </div>
                    <span class="roster-count">{{ number_format($shifts->total()) }} {{ \Illuminate\Support\Str::plural('shift', $shifts->total()) }}</span>
                </div>

                <form class="workspace-filter-bar roster-search-filter" method="GET" action="{{ route('admin.roster.manage', absolute: false) }}">
                    <label class="workspace-filter-search">
                        <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                        <input type="search" name="search" value="{{ $search }}" placeholder="Search employee, department, task, or date" aria-label="Search upcoming shifts">
                    </label>
                    <button class="primary roster-search-submit" type="submit">Search</button>
                    @if ($search !== '')
                        <a class="secondary roster-search-clear" href="{{ route('admin.roster.manage', absolute: false) }}">Clear search</a>
                    @endif
                    <span class="roster-pagination-summary" aria-live="polite">
                        Showing {{ $shifts->firstItem() ?? 0 }}–{{ $shifts->lastItem() ?? 0 }} of {{ number_format($shifts->total()) }} records
                    </span>
                </form>

                <div class="roster-table-wrap">
                    <table class="roster-table">
                        <thead>
                            <tr>
                                <th scope="col">Employee</th>
                                <th scope="col">Department</th>
                                <th scope="col">Work / task</th>
                                <th scope="col">Date</th>
                                <th scope="col">Hours</th>
                                <th scope="col">Notes</th>
                                <th scope="col">Manage</th>
                            </tr>
                        </thead>
                        <tbody id="adminUpcomingShiftRows">
                            @forelse ($shifts as $shift)
                                <tr>
                                    <td>
                                        <strong>{{ $shift->user->name }}</strong>
                                        <small>{{ $shift->user->employee_number ?: 'No ID' }}</small>
                                    </td>
                                    <td>{{ $shift->user->department ?: 'Not assigned' }}</td>
                                    <td>{{ $shift->work }}</td>
                                    <td>{{ $shift->shift_date->format('M j, Y') }}</td>
                                    <td>{{ $shift->formattedSchedule() }}</td>
                                    <td class="roster-notes-cell"><span title="{{ $shift->notes ?: '—' }}">{{ $shift->notes ?: '—' }}</span></td>
                                    <td>
                                        <button class="roster-edit-trigger" type="button" data-open-roster-edit="rosterEditDialog{{ $shift->id }}" aria-haspopup="dialog" aria-controls="rosterEditDialog{{ $shift->id }}">Edit</button>
                                        <dialog id="rosterEditDialog{{ $shift->id }}" class="roster-edit-dialog" data-roster-edit-dialog aria-labelledby="rosterEditTitle{{ $shift->id }}">
                                            <div class="roster-edit-dialog-header">
                                                <div>
                                                    <h2 id="rosterEditTitle{{ $shift->id }}">Edit shift</h2>
                                                    <p>{{ $shift->user->name }} · {{ $shift->shift_date->format('M j, Y') }}</p>
                                                </div>
                                                <button class="roster-edit-dialog-close" type="button" data-close-roster-edit aria-label="Close edit shift dialog">&times;</button>
                                            </div>
                                            <form class="roster-edit-form" method="POST" action="{{ route('admin.roster.update', $shift) }}" data-shift-assignment-form>
                                                @csrf
                                                @method('PATCH')
                                                <label class="roster-edit-wide">
                                                    Department
                                                    <select name="department" required>
                                                        <option value="">Select department</option>
                                                        @foreach ($departments as $department)
                                                            <option value="{{ $department->name }}" @selected($department->name === $shift->user->department)>
                                                                {{ $department->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </label>
                                                <label class="roster-edit-wide">
                                                    Employee
                                                    <select name="user_id" required>
                                                        <option value="">Select employee</option>
                                                        @foreach ($employees as $employee)
                                                            <option value="{{ $employee->id }}" data-department="{{ $employee->department }}" @selected($employee->id === $shift->user_id)>
                                                                {{ $employee->name }} · {{ $employee->employee_number ?: 'No ID' }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </label>
                                                <label>
                                                    Work / task
                                                    <input name="work" type="text" value="{{ $shift->work }}" maxlength="160" required>
                                                </label>
                                                <label>
                                                    Date
                                                    <input name="shift_date" type="date" min="{{ now('Asia/Manila')->toDateString() }}" value="{{ $shift->shift_date->toDateString() }}" required>
                                                </label>
                                                <div class="roster-edit-hours roster-edit-wide">
                                                    <label>Start<input name="start_time" type="text" inputmode="text" placeholder="08:00 AM" pattern="(0[1-9]|1[0-2]):[0-5][0-9] ([Aa][Mm]|[Pp][Mm])" title="Use 12-hour time, such as 08:00 AM or 01:00 PM." value="{{ \Illuminate\Support\Carbon::parse($shift->start_time)->format('h:i A') }}" required></label>
                                                    <label>End<input name="end_time" type="text" inputmode="text" placeholder="04:00 PM" pattern="(0[1-9]|1[0-2]):[0-5][0-9] ([Aa][Mm]|[Pp][Mm])" title="Use 12-hour time, such as 08:00 AM or 01:00 PM." value="{{ \Illuminate\Support\Carbon::parse($shift->end_time)->format('h:i A') }}" required></label>
                                                </div>
                                                <div class="roster-edit-hours roster-edit-wide">
                                                    <label>Break starts (optional)<input name="break_start_time" type="text" inputmode="text" placeholder="11:30 AM" value="{{ $shift->break_start_time ? \Illuminate\Support\Carbon::parse($shift->break_start_time)->format('h:i A') : '' }}"></label>
                                                    <label>Break ends (optional)<input name="break_end_time" type="text" inputmode="text" placeholder="01:00 PM" value="{{ $shift->break_end_time ? \Illuminate\Support\Carbon::parse($shift->break_end_time)->format('h:i A') : '' }}"></label>
                                                </div>
                                                <label class="roster-edit-wide">
                                                    Notes
                                                    <input name="notes" type="text" value="{{ $shift->notes }}" maxlength="120">
                                                </label>
                                                <button class="secondary roster-save-edit" type="submit">Save changes</button>
                                            </form>
                                        </dialog>
                                        <form class="roster-delete-form" method="POST" action="{{ route('admin.roster.destroy', $shift) }}" onsubmit="return confirm('Remove this shift from the roster?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="roster-delete-button" type="submit">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7">{{ $search !== '' ? 'No upcoming shifts match your search.' : 'No upcoming shifts are scheduled.' }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($shifts->hasPages())
                    @php
                        $startPage = max(1, $shifts->currentPage() - 2);
                        $endPage = min($shifts->lastPage(), $shifts->currentPage() + 2);
                    @endphp
                    <nav class="roster-pagination" aria-label="Upcoming shift pages">
                        @if ($shifts->onFirstPage())
                            <span class="is-disabled" aria-disabled="true">Previous</span>
                        @else
                            <a href="{{ $shifts->previousPageUrl() }}" rel="prev">Previous</a>
                        @endif
                        @if ($startPage > 1)
                            <a href="{{ $shifts->url(1) }}">1</a>
                            @if ($startPage > 2)<span class="roster-pagination-ellipsis" aria-hidden="true">...</span>@endif
                        @endif
                        @for ($page = $startPage; $page <= $endPage; $page++)
                            @if ($page === $shifts->currentPage())
                                <span class="is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $shifts->url($page) }}">{{ $page }}</a>
                            @endif
                        @endfor
                        @if ($endPage < $shifts->lastPage())
                            @if ($endPage < $shifts->lastPage() - 1)<span class="roster-pagination-ellipsis" aria-hidden="true">...</span>@endif
                            <a href="{{ $shifts->url($shifts->lastPage()) }}">{{ $shifts->lastPage() }}</a>
                        @endif
                        @if ($shifts->hasMorePages())
                            <a href="{{ $shifts->nextPageUrl() }}" rel="next">Next</a>
                        @else
                            <span class="is-disabled" aria-disabled="true">Next</span>
                        @endif
                    </nav>
                @endif
            </section>
        </div>
    </main>
</div>
</body>
</html>
