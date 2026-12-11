<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PeopleSphere - {{ $department->name }} {{ $sectionTitle }}</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}?v={{ hash_file('sha256', public_path('css/peoplesphere.css')) }}">
    <script>
        window.departmentStaffData = @js([
            'department' => ['name' => $department->name, 'code' => $department->code],
            'employees' => $employees->map(fn ($employee) => ['id' => $employee->id, 'name' => $employee->name]),
            'leaveRequests' => $leaveRequests->map(fn ($leave) => [
                'id' => $leave->id,
                'employee' => $leave->user->name,
                'type' => $leave->leave_type,
                'start' => $leave->start_date?->toDateString(),
                'end' => $leave->end_date?->toDateString(),
                'days' => $leave->days_requested,
                'status' => $leave->status,
                'reason' => $leave->reason,
            ]),
            'attendance' => $attendanceRows,
            'shifts' => $shifts->map(fn ($shift) => [
                'id' => $shift->id,
                'user_id' => $shift->user_id,
                'employee' => $shift->user->name,
                'date' => $shift->shift_date->toDateString(),
                'start_time' => \Illuminate\Support\Carbon::parse($shift->start_time)->format('h:i A'),
                'end_time' => \Illuminate\Support\Carbon::parse($shift->end_time)->format('h:i A'),
                'break_start_time' => $shift->break_start_time
                    ? \Illuminate\Support\Carbon::parse($shift->break_start_time)->format('h:i A')
                    : null,
                'break_end_time' => $shift->break_end_time
                    ? \Illuminate\Support\Carbon::parse($shift->break_end_time)->format('h:i A')
                    : null,
                'work' => $shift->work,
                'notes' => $shift->notes,
            ]),
            'transactions' => $financeTransactions->map(fn ($transaction) => [
                'id' => $transaction->id,
                'date' => $transaction->transaction_date->toDateString(),
                'type' => $transaction->type,
                'category' => $transaction->category,
                'payee' => $transaction->payee,
                'amount' => $transaction->amount,
                'reference' => $transaction->reference,
                'notes' => $transaction->notes,
                'status' => $transaction->status,
            ]),
            'payrollRecords' => $payrollRecords->map(fn ($record) => [
                'id' => $record->id,
                'employeeId' => $record->user_id,
                'employee' => $record->user->name,
                'department' => $record->user->department ?? 'Unassigned',
                'periodStart' => $record->period_start->toDateString(),
                'periodEnd' => $record->period_end->toDateString(),
                'basic' => $record->basic_pay,
                'deductions' => $record->deductions,
                'phic' => $record->phic,
                'hdmf' => $record->hdmf,
                'net' => $record->net_pay,
                'status' => $record->status,
            ]),
        ]);
        window.departmentStaffEndpoints = @js([
            'leaveUpdate' => route('admin.leave-requests.update', ['leaveRequest' => '__ID__'], absolute: false),
            'attendanceUpdates' => route('staff.attendance.updates', absolute: false),
            'attendanceTimeIn' => route('employee.attendance.time-in', ['shift' => '__ID__'], absolute: false),
            'attendanceTimeOut' => route('employee.attendance.time-out', ['shift' => '__ID__'], absolute: false),
            'shiftStore' => route('admin.roster.store', absolute: false),
            'recurringShiftStore' => route('staff.shift-schedules.store', absolute: false),
            'shiftUpdate' => route('admin.roster.update', ['shift' => '__ID__'], absolute: false),
            'shiftDelete' => route('admin.roster.destroy', ['shift' => '__ID__'], absolute: false),
            'transactionStore' => route('staff.finance-transactions.store', absolute: false),
            'transactionUpdate' => route('staff.finance-transactions.update', ['financeTransaction' => '__ID__'], absolute: false),
            'transactionDelete' => route('staff.finance-transactions.destroy', ['financeTransaction' => '__ID__'], absolute: false),
            'payrollStore' => route('staff.payroll.store', absolute: false),
            'payrollUpdate' => route('staff.payroll.update', ['payrollRecord' => '__ID__'], absolute: false),
            'payrollDelete' => route('staff.payroll.destroy', ['payrollRecord' => '__ID__'], absolute: false),
        ]);
        window.departmentStaffReports = @js($staffReports);
    </script>
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
    <script src="{{ asset('js/workspace-filters.js') }}" defer></script>
    <script src="{{ asset('js/time-picker.js') }}?v={{ hash_file('sha256', public_path('js/time-picker.js')) }}" defer></script>
    <script src="{{ asset('js/count-up.js') }}?v={{ hash_file('sha256', public_path('js/count-up.js')) }}" defer></script>
    <script src="{{ asset('js/pagination.js') }}?v={{ hash_file('sha256', public_path('js/pagination.js')) }}" defer></script>
    <script src="{{ asset('js/staff-workspace.js') }}?v={{ hash_file('sha256', public_path('js/staff-workspace.js')) }}" defer></script>
    <script src="{{ asset('js/department-transfer.js') }}?v={{ hash_file('sha256', public_path('js/department-transfer.js')) }}" defer></script>
</head>
<body class="staff-workspace-page">
<x-login-success-popup />
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => route('staff.workspace', absolute: false),
        'workspaceDepartment' => $department,
        'activeSection' => $section,
    ])

    <main class="main">
        <header class="topbar">
            <div>
                <h1>{{ $department->name }} {{ $sectionTitle }}</h1>
                <p class="subtitle">{{ $sectionDescription }}</p>
            </div>
        </header>

        <div class="staff-workspace-content">
            @if ($section === 'dashboard')
            <section id="overview" class="employee-portal-card staff-overview">
                <div class="staff-dashboard-intro">
                    <div>
                        <p class="preview-eyebrow">{{ $currentDateLabel }} · {{ $department->name }}</p>
                        <h2>{{ $greeting }}, {{ auth()->user()->name }}</h2>
                        <p>{{ $department->description ?: 'Here is a snapshot of your department’s people and daily operations.' }}</p>
                    </div>
                </div>
                <div class="staff-summary">
                    <a href="{{ route('staff.workspace', ['section' => 'employees'], absolute: false) }}"><strong data-count-up>{{ $employeeCount }}</strong><span>Department employees</span></a>
                    <a href="{{ route('staff.workspace', ['section' => 'leave-requests'], absolute: false) }}"><strong data-count-up>{{ $pendingLeaveCount }}</strong><span>Pending leave</span></a>
                    <a href="{{ route('staff.workspace', ['section' => 'shifts'], absolute: false) }}"><strong data-count-up>{{ $upcomingShiftCount }}</strong><span>Upcoming shifts</span></a>
                    <a href="{{ route('staff.workspace', ['section' => 'attendance'], absolute: false) }}"><strong data-count-up>{{ $recentAttendanceCount }}</strong><span>Recent attendance</span></a>
                </div>
            </section>

            <div class="staff-dashboard-grid">
                <section class="employee-portal-card staff-dashboard-panel">
                    <header class="staff-dashboard-panel-heading">
                        <div>
                            <p class="preview-eyebrow">On the schedule</p>
                            <h2>Upcoming shifts</h2>
                        </div>
                        <button class="staff-dashboard-view-all" type="button" aria-haspopup="dialog" aria-controls="staffUpcomingShiftsDialog" data-open-upcoming-shifts>
                            View all <span aria-hidden="true">→</span>
                        </button>
                    </header>
                    @forelse ($dashboardShifts->take(5) as $shift)
                        <article class="staff-dashboard-list-item">
                            <time datetime="{{ $shift->shift_date->toDateString() }}">
                                <strong>{{ $shift->shift_date->format('M j') }}</strong>
                                <span>{{ $shift->shift_date->format('D') }}</span>
                            </time>
                            <div>
                                <strong>{{ $shift->user->name }}</strong>
                                <span>{{ $shift->work }}</span>
                                <small>{{ $shift->formattedSchedule() }}</small>
                            </div>
                        </article>
                    @empty
                        <div class="staff-dashboard-empty">
                            <span class="staff-dashboard-empty-icon" aria-hidden="true">◷</span>
                            <strong>No upcoming shifts</strong>
                            <p>Start by assigning a task and schedule to a department employee.</p>
                            <a href="{{ route('staff.workspace', ['section' => 'shifts'], absolute: false) }}">Create a schedule</a>
                        </div>
                    @endforelse
                </section>

                <section class="employee-portal-card staff-dashboard-panel">
                    <header class="staff-dashboard-panel-heading">
                        <div>
                            <p class="preview-eyebrow">Needs attention</p>
                            <h2>Pending leave</h2>
                        </div>
                        <a href="{{ route('staff.workspace', ['section' => 'leave-requests'], absolute: false) }}">View requests <span aria-hidden="true">→</span></a>
                    </header>
                    @forelse ($dashboardLeaveRequests as $leave)
                        <article class="staff-dashboard-list-item">
                            <span class="staff-dashboard-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($leave->user->name, 0, 1)) }}</span>
                            <div>
                                <strong>{{ $leave->user->name }}</strong>
                                <span>{{ $leave->leave_type }} · {{ $leave->start_date?->format('M j') }}–{{ $leave->end_date?->format('M j, Y') }}</span>
                            </div>
                            <span class="staff-dashboard-status">Pending</span>
                        </article>
                    @empty
                        <div class="staff-dashboard-empty">
                            <span class="staff-dashboard-empty-icon" aria-hidden="true">✓</span>
                            <strong>All caught up</strong>
                            <p>There are no pending leave requests for {{ $department->name }}.</p>
                            <a href="{{ route('staff.workspace', ['section' => 'leave-requests'], absolute: false) }}">Open leave requests</a>
                        </div>
                    @endforelse
                </section>

                <section class="employee-portal-card staff-dashboard-panel {{ $isAccounting ? '' : 'staff-dashboard-panel-wide' }}">
                    <header class="staff-dashboard-panel-heading">
                        <div>
                            <p class="preview-eyebrow">Team activity</p>
                            <h2>Recent attendance</h2>
                        </div>
                        <a href="{{ route('staff.workspace', ['section' => 'attendance'], absolute: false) }}">View attendance <span aria-hidden="true">→</span></a>
                    </header>
                    @if ($dashboardAttendanceRows->isEmpty())
                        <div class="staff-dashboard-empty">
                            <span class="staff-dashboard-empty-icon" aria-hidden="true">◷</span>
                            <strong>No attendance activity yet</strong>
                            <p>Employee time-in and time-out records will appear here.</p>
                        </div>
                    @else
                        <div class="staff-table-wrap">
                            <table class="staff-data-table">
                                <thead><tr><th>Employee</th><th>Work / task</th><th>Date</th><th>Time in</th><th>Time out</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($dashboardAttendanceRows as $record)
                                    <tr>
                                        <td>{{ $record['employee'] }}</td>
                                        <td>{{ $record['work'] }}</td>
                                        <td>{{ \Illuminate\Support\Carbon::parse($record['date'])->format('M j, Y') }}</td>
                                        <td>{{ $record['time_in'] }}</td>
                                        <td>{{ $record['time_out'] }}</td>
                                        <td><span class="staff-dashboard-attendance-status">{{ $record['status'] }}</span></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                @if ($isAccounting)
                    <section class="employee-portal-card staff-dashboard-panel">
                        <header class="staff-dashboard-panel-heading">
                            <div>
                                <p class="preview-eyebrow">Accounting</p>
                                <h2>Recent transactions</h2>
                            </div>
                            <button class="staff-dashboard-view-all" type="button" aria-haspopup="dialog" aria-controls="staffRecentTransactionsDialog" data-open-recent-transactions>
                                View all <span aria-hidden="true">→</span>
                            </button>
                        </header>
                        @forelse ($dashboardTransactions->take(5) as $transaction)
                            <article class="staff-dashboard-list-item">
                                <span class="staff-dashboard-transaction-icon {{ strtolower($transaction->type) }}" aria-hidden="true">{{ $transaction->type === 'Income' ? '↗' : '↘' }}</span>
                                <div>
                                    <strong>{{ $transaction->category }}</strong>
                                    <span>{{ $transaction->payee }} · {{ $transaction->transaction_date->format('M j, Y') }}</span>
                                </div>
                                <strong class="staff-dashboard-amount {{ strtolower($transaction->type) }}">
                                    {{ $transaction->type === 'Income' ? '+' : '−' }}₱{{ number_format((float) $transaction->amount, 2) }}
                                </strong>
                            </article>
                        @empty
                            <div class="staff-dashboard-empty">
                                <span class="staff-dashboard-empty-icon" aria-hidden="true">₱</span>
                                <strong>No transactions yet</strong>
                                <p>Recent income and expenses will appear here.</p>
                                <a href="{{ route('staff.workspace', ['section' => 'transactions'], absolute: false) }}">Open transactions</a>
                            </div>
                        @endforelse
                    </section>
                @endif
            </div>

            <dialog class="staff-dashboard-list-dialog" id="staffUpcomingShiftsDialog" aria-labelledby="staffUpcomingShiftsTitle">
                <header class="staff-dashboard-list-dialog-header">
                    <div>
                        <p class="preview-eyebrow">{{ $department->name }} schedule</p>
                        <h2 id="staffUpcomingShiftsTitle">Upcoming shifts</h2>
                    </div>
                    <button class="staff-dashboard-list-dialog-close" type="button" aria-label="Close upcoming shifts" data-close-upcoming-shifts>&times;</button>
                </header>
                <p class="staff-dashboard-list-dialog-description">All upcoming assignments for your department.</p>
                <div class="staff-dashboard-modal-list">
                    @forelse ($dashboardShifts as $shift)
                        <article class="staff-dashboard-shift-list-item">
                            <time datetime="{{ $shift->shift_date->toDateString() }}">
                                <strong>{{ $shift->shift_date->format('M j') }}</strong>
                                <span>{{ $shift->shift_date->format('D, Y') }}</span>
                            </time>
                            <div>
                                <strong>{{ $shift->user->name }}</strong>
                                <span>{{ $shift->work }}</span>
                                <small>{{ $shift->formattedSchedule() }}</small>
                            </div>
                        </article>
                    @empty
                        <div class="staff-dashboard-empty">
                            <span class="staff-dashboard-empty-icon" aria-hidden="true">◷</span>
                            <strong>No upcoming shifts</strong>
                            <p>There are no upcoming assignments for {{ $department->name }}.</p>
                        </div>
                    @endforelse
                </div>
            </dialog>

            @if ($isAccounting)
                <dialog class="staff-dashboard-list-dialog" id="staffRecentTransactionsDialog" aria-labelledby="staffRecentTransactionsTitle">
                    <header class="staff-dashboard-list-dialog-header">
                        <div>
                            <p class="preview-eyebrow">Accounting</p>
                            <h2 id="staffRecentTransactionsTitle">Recent transactions</h2>
                        </div>
                        <button class="staff-dashboard-list-dialog-close" type="button" aria-label="Close transactions" data-close-recent-transactions>&times;</button>
                    </header>
                    <p class="staff-dashboard-list-dialog-description">All recorded transactions for your department.</p>
                    <div class="staff-dashboard-modal-list">
                        @forelse ($dashboardTransactions as $transaction)
                            <article class="staff-dashboard-transaction-list-item">
                                <time datetime="{{ $transaction->transaction_date->toDateString() }}">{{ $transaction->transaction_date->format('M j, Y') }}</time>
                                <div>
                                    <strong>{{ $transaction->category }}</strong>
                                    <span>{{ $transaction->payee }}</span>
                                    <small>{{ $transaction->type }} · {{ $transaction->status }}</small>
                                </div>
                                <strong class="staff-dashboard-amount {{ strtolower($transaction->type) }}">
                                    {{ $transaction->type === 'Income' ? '+' : '−' }}₱{{ number_format((float) $transaction->amount, 2) }}
                                </strong>
                            </article>
                        @empty
                            <div class="staff-dashboard-empty">
                                <span class="staff-dashboard-empty-icon" aria-hidden="true">₱</span>
                                <strong>No transactions yet</strong>
                                <p>Transactions recorded by your department will appear here.</p>
                            </div>
                        @endforelse
                    </div>
                </dialog>
            @endif

            @elseif ($section === 'employees')
            <section id="employees" class="employee-portal-card staff-data-section">
                @if (session('status'))
                    <p class="account-alert" role="status">{{ session('status') }}</p>
                @endif
                <p class="preview-eyebrow">{{ $department->name }}</p>
                <h2>Department employees</h2>
                <div class="workspace-filter-bar" data-workspace-filter="staffEmployeeRows">
                    <label class="workspace-filter-search">
                        <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                        <input type="search" data-filter-search placeholder="Search name, ID, or position" aria-label="Search department employees">
                    </label>
                    <label class="workspace-filter-select">
                        <span>Status</span>
                        <select data-filter-attribute="status" aria-label="Filter employees by status">
                            <option value="">All statuses</option>
                            <option value="active">Active</option>
                            <option value="on leave">On leave</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </label>
                    <button class="primary workspace-filter-submit" type="button" data-filter-submit>Search</button>
                    <span class="workspace-filter-count" data-filter-count aria-live="polite"></span>
                    <button class="workspace-filter-clear" type="button" data-filter-clear hidden>Clear</button>
                </div>
                <div class="staff-table-wrap">
                    <table class="staff-data-table">
                        <thead><tr><th>Name</th><th>Employee ID</th><th>Position</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody id="staffEmployeeRows">
                        @forelse ($employees as $employee)
                            <tr data-filter-row data-status="{{ strtolower($employee->employment_status ?: 'Active') }}">
                                <td>{{ $employee->name }}</td>
                                <td>{{ $employee->employee_number ?: '—' }}</td>
                                <td>{{ $employee->positionTitle() }}</td>
                                <td>{{ $employee->employment_status ?: 'Active' }}</td>
                                <td>
                                    <div class="account-management-action-list">
                                        <a
                                            class="account-position-trigger"
                                            href="{{ route('employees.documents.index', ['employee' => $employee->id], absolute: false) }}"
                                            aria-label="Manage documents for {{ $employee->name }}"
                                        >Documents</a>
                                        <button
                                            class="account-position-trigger"
                                            type="button"
                                            data-open-department-transfer
                                            data-employee-id="{{ $employee->id }}"
                                            data-employee-name="{{ $employee->name }}"
                                            data-current-department="{{ $department->name }}"
                                            aria-haspopup="dialog"
                                            aria-label="Transfer {{ $employee->name }} to another department"
                                        >Transfer</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr data-filter-empty><td colspan="5">No department employees found.</td></tr>
                        @endforelse
                        <tr data-filter-no-results hidden><td colspan="5">No employees match those filters.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <x-employee-department-transfer-dialog :departments="$transferDepartments" />

            @elseif ($section === 'leave')
            <section id="leave" class="employee-portal-card staff-data-section">
                <p class="preview-eyebrow">Requests</p>
                <h2>Leave requests</h2>
                <div class="workspace-filter-bar" data-workspace-filter="staffLeaveRows" data-range-start-attribute="startDate" data-range-end-attribute="endDate">
                    <label class="workspace-filter-search">
                        <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                        <input type="search" data-filter-search placeholder="Search employee or leave type" aria-label="Search leave requests">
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
                        <span>Employee</span>
                        <select data-filter-attribute="employee" data-filter-match="exact" aria-label="Filter leave requests by employee">
                            <option value="">All employees</option>
                            @foreach ($leaveRequests->pluck('user.name')->unique()->sort() as $employeeName)
                                <option value="{{ strtolower($employeeName) }}">{{ $employeeName }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="workspace-filter-select">
                        <span>Status</span>
                        <select data-filter-attribute="status" aria-label="Filter leave requests by status">
                            <option value="">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </label>
                    <button class="primary workspace-filter-submit" type="button" data-filter-submit>Search</button>
                    <span class="workspace-filter-count" data-filter-count aria-live="polite"></span>
                    <button class="workspace-filter-clear" type="button" data-filter-clear hidden>Clear</button>
                </div>
                <div class="staff-table-wrap">
                    <table class="staff-data-table">
                        <thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody id="staffLeaveRows">
                        @forelse ($leaveRequests as $leave)
                            <tr data-filter-row data-status="{{ strtolower($leave->status) }}" data-employee="{{ strtolower($leave->user->name) }}" data-start-date="{{ $leave->start_date?->toDateString() }}" data-end-date="{{ $leave->end_date?->toDateString() }}">
                                <td>{{ $leave->user->name }}</td><td>{{ $leave->leave_type }}</td>
                                <td>{{ $leave->start_date?->format('M j, Y') }} – {{ $leave->end_date?->format('M j, Y') }}</td>
                                <td>{{ $leave->days_requested ?? '—' }}</td><td>{{ $leave->status }}</td>
                                <td>
                                    @if ($leave->status === 'Pending' && $leave->user_id !== auth()->id())
                                        <button class="secondary staff-action" type="button" data-leave-id="{{ $leave->id }}" data-leave-status="Approved">Approve</button>
                                        <button class="secondary staff-action" type="button" data-leave-id="{{ $leave->id }}" data-leave-status="Rejected">Reject</button>
                                    @elseif ($leave->status === 'Pending')
                                        Needs admin review
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr data-filter-empty><td colspan="6">No submitted leave requests for this department.</td></tr>
                        @endforelse
                        <tr data-filter-no-results hidden><td colspan="6">No leave requests match those filters.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            @elseif ($section === 'shifts')
            <section id="shifts" class="employee-portal-card staff-data-section staff-shift-management-section">
                <p class="preview-eyebrow">Scheduling</p>
                <h2>Shift Management</h2>
                <p class="account-description">Assign work to employees in {{ $department->name }} for a date range. Weekday shifts repeat Monday–Friday.</p>
                <form id="staffRecurringShiftForm" class="staff-entry-form staff-recurring-form">
                    <fieldset class="staff-recurring-group staff-recurring-assignment">
                        <legend>Assignment</legend>
                        <div class="staff-recurring-fields">
                            <label>Employee<select name="user_id" required>@foreach ($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach</select></label>
                            <label>Work / task<input type="text" name="work" maxlength="160" placeholder="e.g., Front desk support" required></label>
                        </div>
                    </fieldset>
                    <fieldset class="staff-recurring-group staff-recurring-dates">
                        <legend>Schedule dates</legend>
                        <div class="staff-recurring-fields">
                            <label>Start date<input type="date" name="start_date" min="{{ now('Asia/Manila')->toDateString() }}" value="{{ now('Asia/Manila')->toDateString() }}" required></label>
                            <label>End date<input type="date" name="end_date" min="{{ now('Asia/Manila')->toDateString() }}" value="{{ now('Asia/Manila')->toDateString() }}" required></label>
                        </div>
                        <p class="account-description">Weekday shifts repeat Monday–Friday. Each day has one attendance session; the midday break is excluded from work hours.</p>
                    </fieldset>
                    <div class="staff-recurring-periods">
                        <fieldset class="staff-recurring-group">
                            <legend>Morning work period</legend>
                            <div class="staff-recurring-fields">
                                @include('staff.partials.time-picker', ['id' => 'recurringMorningStart', 'name' => 'morning_start', 'label' => 'Starts', 'defaultHour' => '07', 'defaultPeriod' => 'AM', 'value' => '07:00 AM', 'required' => true])
                                @include('staff.partials.time-picker', ['id' => 'recurringMorningEnd', 'name' => 'morning_end', 'label' => 'Ends', 'defaultHour' => '11', 'defaultMinute' => '30', 'defaultPeriod' => 'AM', 'value' => '11:30 AM', 'required' => true])
                            </div>
                        </fieldset>
                        <fieldset class="staff-recurring-group">
                            <legend>Afternoon work period</legend>
                            <div class="staff-recurring-fields">
                                @include('staff.partials.time-picker', ['id' => 'recurringAfternoonStart', 'name' => 'afternoon_start', 'label' => 'Starts', 'defaultHour' => '01', 'defaultPeriod' => 'PM', 'value' => '01:00 PM', 'required' => true])
                                @include('staff.partials.time-picker', ['id' => 'recurringAfternoonEnd', 'name' => 'afternoon_end', 'label' => 'Ends', 'defaultHour' => '04', 'defaultMinute' => '30', 'defaultPeriod' => 'PM', 'value' => '04:30 PM', 'required' => true])
                            </div>
                        </fieldset>
                    </div>
                    <label class="staff-recurring-notes">Notes<input type="text" name="notes" maxlength="120"></label>
                    <div class="staff-recurring-actions">
                        <button class="primary" type="submit">Assign monthly schedule</button>
                        <button class="secondary" type="reset">Clear</button>
                    </div>
                </form>

                <details class="staff-single-shift">
                    <summary>Assign or edit a single-day shift</summary>
                <form id="staffShiftForm" class="staff-entry-form">
                    <input type="hidden" name="id">
                    <label>Employee<select name="user_id" required>@foreach ($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach</select></label>
                    <label>Date<input type="date" name="shift_date" required></label>
                    @include('staff.partials.time-picker', ['id' => 'staffShiftStart', 'name' => 'start_time', 'label' => 'Start time (AM/PM)', 'defaultHour' => '08', 'defaultPeriod' => 'AM', 'required' => true])
                    @include('staff.partials.time-picker', ['id' => 'staffShiftEnd', 'name' => 'end_time', 'label' => 'End time (AM/PM)', 'defaultHour' => '04', 'defaultPeriod' => 'PM', 'required' => true])
                    @include('staff.partials.time-picker', ['id' => 'staffShiftBreakStart', 'name' => 'break_start_time', 'label' => 'Break starts (optional)', 'defaultHour' => '12', 'defaultPeriod' => 'PM'])
                    @include('staff.partials.time-picker', ['id' => 'staffShiftBreakEnd', 'name' => 'break_end_time', 'label' => 'Break ends (optional)', 'defaultHour' => '01', 'defaultPeriod' => 'PM'])
                    <label class="staff-wide">Work / task<input type="text" name="work" maxlength="160" placeholder="e.g., Front desk support" required></label>
                    <label class="staff-wide">Notes<input type="text" name="notes" maxlength="120"></label>
                    <button class="primary" type="submit">Save shift</button>
                    <button class="secondary" type="reset">Clear</button>
                </form>
                </details>
                <div class="workspace-filter-bar" data-workspace-filter="staffShiftRows">
                    <label class="workspace-filter-search">
                        <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                        <input type="search" data-filter-search placeholder="Search employee, task, or date" aria-label="Search scheduled shifts">
                    </label>
                    <label class="workspace-filter-date">
                        <span>From</span>
                        <input type="date" data-filter-date-from aria-label="Filter shifts from date">
                    </label>
                    <label class="workspace-filter-date">
                        <span>To</span>
                        <input type="date" data-filter-date-to aria-label="Filter shifts to date">
                    </label>
                    <label class="workspace-filter-select">
                        <span>Employee</span>
                        <select data-filter-attribute="employee" data-filter-match="exact" aria-label="Filter shifts by employee">
                            <option value="">All employees</option>
                            @foreach ($employees as $employee)
                                <option value="{{ strtolower($employee->name) }}">{{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="primary workspace-filter-submit" type="button" data-filter-submit>Search</button>
                    <span class="workspace-filter-count" data-filter-count aria-live="polite"></span>
                    <button class="workspace-filter-clear" type="button" data-filter-clear hidden>Clear</button>
                </div>
                <div class="staff-table-wrap">
                    <table class="staff-data-table">
                        <thead><tr><th>Employee</th><th>Work / task</th><th>Date</th><th>Hours</th><th>Notes</th><th>Action</th></tr></thead>
                        <tbody id="staffShiftRows">
                        @forelse ($shifts as $shift)
                            <tr data-filter-row data-shift-id="{{ $shift->id }}" data-date="{{ $shift->shift_date->toDateString() }}" data-employee="{{ strtolower($shift->user->name) }}"><td>{{ $shift->user->name }}</td><td>{{ $shift->work }}</td><td>{{ $shift->shift_date->format('M j, Y') }}</td><td>{{ $shift->formattedSchedule() }}</td><td>{{ $shift->notes ?: '—' }}</td><td><button class="secondary" type="button" data-edit-shift="{{ $shift->id }}">Edit</button> <button class="secondary" type="button" data-delete-shift="{{ $shift->id }}">Delete</button></td></tr>
                        @empty
                            <tr data-filter-empty><td colspan="6">No upcoming shifts scheduled.</td></tr>
                        @endforelse
                        <tr data-filter-no-results hidden><td colspan="6">No shifts match your search.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            @elseif ($section === 'my-attendance')
            <section id="myAttendance" class="employee-portal-card staff-data-section">
                @php($staffAttendanceClockNow = \Illuminate\Support\Carbon::now('Asia/Manila'))
                <div class="employee-attendance-heading">
                    <div>
                        <p class="preview-eyebrow">Personal time records</p>
                        <h2>My Attendance</h2>
                    </div>
                    <div class="employee-attendance-clock" aria-label="Current time in Philippine Standard Time">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 7v5l3 2"></path>
                        </svg>
                        <div>
                            <time data-staff-attendance-clock data-server-now="{{ $staffAttendanceClockNow->toIso8601String() }}" data-timezone="Asia/Manila" datetime="{{ $staffAttendanceClockNow->toIso8601String() }}">{{ $staffAttendanceClockNow->format('g:i:s A') }}</time>
                            <span>PHT · Asia/Manila</span>
                        </div>
                    </div>
                </div>
                <p class="employee-home-panel-note">Clock in and out for your own scheduled shifts. Your attendance is also included in the admin Attendance workspace.</p>
                <p id="staffSelfAttendanceFeedback" class="employee-attendance-feedback" role="status" aria-live="polite"></p>

                @if ($myAttendanceShifts->isEmpty())
                    <div class="employee-portal-empty">
                        <strong>No shift scheduled today</strong>
                        <p>Attendance becomes available here after an admin assigns your shift.</p>
                    </div>
                @else
                    <div id="staffSelfAttendanceShifts" class="employee-attendance-shifts">
                        @foreach ($myAttendanceShifts as $shift)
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
                                    <button class="primary" type="button" data-staff-attendance-action="time-out" data-shift-id="{{ $shift->id }}">Time out</button>
                                @else
                                    <button class="primary" type="button" data-staff-attendance-action="time-in" data-shift-id="{{ $shift->id }}">Time in</button>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif

                <h3 class="employee-attendance-history-title">Recent attendance</h3>
                <div class="employee-attendance-table-wrap">
                    <table class="employee-attendance-table">
                        <thead><tr><th>Date</th><th>Work / task</th><th>Scheduled hours</th><th>Time in</th><th>Time out</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse ($myAttendanceRecords as $record)
                            <tr>
                                <td>{{ $record->attendance_date->format('M j, Y') }}</td>
                                <td>{{ $record->shift?->work ?: 'No linked schedule' }}</td>
                                <td>{{ $record->shift?->formattedSchedule() ?? '—' }}</td>
                                <td>{{ $record->time_in ? \Illuminate\Support\Carbon::parse($record->time_in)->format('g:i A') : '—' }}</td>
                                <td>{{ $record->time_out ? \Illuminate\Support\Carbon::parse($record->time_out)->format('g:i A') : '—' }}</td>
                                <td>{{ $record->status }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No attendance records yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @elseif ($section === 'attendance')
            <section id="attendance" class="employee-portal-card staff-data-section">
                <p class="preview-eyebrow">Time records</p>
                <h2>Attendance</h2>
                <p class="account-description">Employees’ saved time-in and time-out records appear here beside their assigned shift. This list refreshes automatically.</p>
                <p id="staffAttendanceNotice" class="staff-attendance-notice" role="status" aria-live="polite"></p>
                <div class="workspace-filter-bar" data-workspace-filter="staffAttendanceRows">
                    <label class="workspace-filter-search">
                        <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                        <input type="search" data-filter-search placeholder="Search employee, task, or date" aria-label="Search attendance records">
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
                        <span>Employee / staff</span>
                        <select data-filter-attribute="employee" data-filter-match="exact" aria-label="Filter attendance by employee or staff">
                            <option value="">All employees and staff</option>
                            @foreach ($attendanceRows->pluck('employee')->unique()->sort() as $employeeName)
                                <option value="{{ strtolower($employeeName) }}">{{ $employeeName }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="workspace-filter-select">
                        <span>Status</span>
                        <select data-filter-attribute="status" aria-label="Filter attendance by status">
                            <option value="">All statuses</option>
                            <option value="late">Late</option>
                            <option value="clocked in">Clocked in</option>
                            <option value="complete">Complete</option>
                            <option value="present">Present</option>
                            <option value="absent">Absent</option>
                        </select>
                    </label>
                    <button class="primary workspace-filter-submit" type="button" data-filter-submit>Search</button>
                    <span class="workspace-filter-count" data-filter-count aria-live="polite"></span>
                    <button class="workspace-filter-clear" type="button" data-filter-clear hidden>Clear</button>
                </div>
                <div class="staff-table-wrap">
                    <table class="staff-data-table">
                        <thead><tr><th>Employee / staff</th><th>Department</th><th>Account type</th><th>Work / task</th><th>Scheduled hours</th><th>Date</th><th>Time in</th><th>Time out</th><th>Total</th><th>Status</th></tr></thead>
                        <tbody id="staffAttendanceRows" aria-live="polite">
                        @forelse ($attendanceRows as $record)
                            <tr data-filter-row data-status="{{ strtolower($record['status']) }}" data-date="{{ $record['date'] }}" data-employee="{{ strtolower($record['employee']) }}" data-attendance-id="{{ $record['id'] }}" data-updated-at="{{ $record['updated_at'] }}">
                                <td>{{ $record['employee'] }}</td>
                                <td>{{ $record['department'] }}</td>
                                <td>{{ $record['type'] }}</td>
                                <td>{{ $record['work'] }}</td>
                                <td>{{ $record['scheduled'] }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($record['date'])->format('M j, Y') }}</td>
                                <td>{{ $record['time_in'] }}</td>
                                <td>{{ $record['time_out'] }}</td>
                                <td>{{ $record['hours'] }}</td>
                                <td>{{ $record['status'] }}</td>
                            </tr>
                        @empty
                            <tr data-filter-empty><td colspan="10">Department employee and staff attendance records will appear here.</td></tr>
                        @endforelse
                        <tr data-filter-no-results hidden><td colspan="10">No attendance records match those filters.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            @elseif ($section === 'reports')
            <section id="staffReports" class="employee-portal-card staff-data-section">
                <p class="preview-eyebrow">Department reports</p>
                <h2>Reports for {{ $department->name }}</h2>
                <p class="account-description">Preview, print, or export employee, attendance, and leave information for your assigned department.</p>
                <div class="report-filters staff-report-filters">
                    <label>From<input class="date-input" type="date" aria-label="Staff report from date"></label>
                    <label>To<input class="date-input" type="date" aria-label="Staff report to date"></label>
                    <label>Department<span class="report-department-value">{{ $department->name }}</span></label>
                </div>
                <div class="report-grid">
                    @foreach ([
                        'employee-masterlist' => ['Employee masterlist', 'Employee IDs, positions, contact details, status, and hire dates.'],
                        'attendance-summary' => ['Attendance summary', 'Time-in, time-out, hours, and status for department employees.'],
                        'leave-summary' => ['Leave summary', 'Leave dates, requested days, status, and reason for department employees.'],
                        'department-headcount' => ['Department headcount', 'Current employee count and department lead.'],
                        'new-hires-and-exits' => ['New hires and exits', 'Employees with hire dates or inactive status in your department.'],
                    ] as $reportKey => $report)
                        <article class="report-card">
                            <div class="report-icon"><span class="ui-icon" data-icon="reports" aria-hidden="true"></span></div>
                            <h2>{{ $report[0] }}</h2>
                            <p>{{ $report[1] }}</p>
                            <div class="card-buttons">
                                <button class="primary" type="button" data-staff-report-action="view" data-report-key="{{ $reportKey }}" data-report-name="{{ $report[0] }}">View</button>
                                <button class="secondary" type="button" data-staff-report-action="print" data-report-key="{{ $reportKey }}" data-report-name="{{ $report[0] }}">Print</button>
                                <button class="secondary" type="button" data-staff-report-action="export" data-report-key="{{ $reportKey }}" data-report-name="{{ $report[0] }}">Export CSV</button>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            @elseif ($section === 'transactions' && $isAccounting)
                <section id="transactions" class="employee-portal-card staff-data-section">
                    <p class="preview-eyebrow">Accounting</p>
                    <h2>Financial transactions</h2>
                    <p class="employee-home-panel-note">Amounts are recorded in Philippine pesos (PHP). Transactions are not routed for approval or payment.</p>
                    <form id="staffTransactionForm" class="staff-entry-form">
                        <input type="hidden" name="id">
                        <label>Date<input type="date" name="transaction_date" required></label>
                        <label>Type<select name="type"><option>Income</option><option>Expense</option></select></label>
                        <label>Category<input type="text" name="category" maxlength="120" required></label>
                        <label>Payee<input type="text" name="payee" maxlength="255" required></label>
                        <label>Amount (PHP)<input type="number" name="amount" min="0.01" step="0.01" required></label>
                        <label>Reference<input type="text" name="reference" maxlength="120"></label>
                        <label>Status<select name="status"><option>Recorded</option><option>Draft</option><option>Cancelled</option></select></label>
                        <label class="staff-wide">Notes<input type="text" name="notes" maxlength="2000"></label>
                        <button class="primary" type="submit">Save transaction</button>
                        <button class="secondary" type="reset">Clear</button>
                    </form>
                    <div class="workspace-filter-bar" data-workspace-filter="staffTransactionRows">
                        <label class="workspace-filter-search">
                            <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                            <input type="search" data-filter-search placeholder="Search category, payee, or reference" aria-label="Search transactions">
                        </label>
                        <label class="workspace-filter-date">
                            <span>From</span>
                            <input type="date" data-filter-date-from aria-label="Filter transactions from date">
                        </label>
                        <label class="workspace-filter-date">
                            <span>To</span>
                            <input type="date" data-filter-date-to aria-label="Filter transactions to date">
                        </label>
                        <label class="workspace-filter-select">
                            <span>Type</span>
                            <select data-filter-attribute="type" aria-label="Filter transactions by type">
                                <option value="">All types</option>
                                <option value="income">Income</option>
                                <option value="expense">Expense</option>
                            </select>
                        </label>
                        <label class="workspace-filter-select">
                            <span>Status</span>
                            <select data-filter-attribute="status" aria-label="Filter transactions by status">
                                <option value="">All statuses</option>
                                <option value="recorded">Recorded</option>
                                <option value="draft">Draft</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </label>
                        <button class="primary workspace-filter-submit" type="button" data-filter-submit>Search</button>
                        <span class="workspace-filter-count" data-filter-count aria-live="polite"></span>
                        <button class="workspace-filter-clear" type="button" data-filter-clear hidden>Clear</button>
                    </div>
                    <div class="staff-table-wrap">
                        <table class="staff-data-table">
                            <thead><tr><th>Date</th><th>Type</th><th>Category</th><th>Payee</th><th>Amount</th><th>Reference</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody id="staffTransactionRows">
                            @forelse ($financeTransactions as $transaction)
                                <tr data-filter-row data-date="{{ $transaction->transaction_date->toDateString() }}" data-type="{{ strtolower($transaction->type) }}" data-status="{{ strtolower($transaction->status) }}"><td>{{ $transaction->transaction_date->format('M j, Y') }}</td><td>{{ $transaction->type }}</td><td>{{ $transaction->category }}</td><td>{{ $transaction->payee }}</td><td>₱{{ number_format((float) $transaction->amount, 2) }}</td><td>{{ $transaction->reference ?: '—' }}</td><td>{{ $transaction->status }}</td><td><button class="secondary" type="button" data-edit-transaction="{{ $transaction->id }}">Edit</button> <button class="secondary" type="button" data-delete-transaction="{{ $transaction->id }}">Delete</button></td></tr>
                            @empty
                                <tr data-filter-empty><td colspan="8">No transactions recorded yet.</td></tr>
                            @endforelse
                            <tr data-filter-no-results hidden><td colspan="8">No transactions match those filters.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            @elseif ($section === 'payslips')
                <section id="payslips" class="employee-portal-card staff-data-section">
                    <p class="preview-eyebrow">My pay records</p>
                    <h2>My Payslips</h2>
                    <p class="employee-home-panel-note">Only finalized payslips for your staff account are shown here.</p>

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
                </section>
            @elseif ($section === 'payroll' && $isAccounting)
                <section id="payroll" class="employee-portal-card staff-data-section staff-payroll-section">
                    <div class="staff-payroll-heading">
                        <div>
                            <p class="preview-eyebrow">Accounting · Company-wide</p>
                            <h2>Payroll management</h2>
                            <p class="employee-home-panel-note">Record gross pay and manually entered deductions, PHIC, and HDM for each pay period. Net pay is calculated automatically.</p>
                        </div>
                        <span class="staff-payroll-heading-badge"><span aria-hidden="true">₱</span> PHP payroll</span>
                    </div>

                    <div class="staff-payroll-summary" aria-label="Payroll overview">
                        <article><span>Payroll records</span><strong data-count-up>{{ $payrollRecords->count() }}</strong></article>
                        <article><span>Total net pay</span><strong data-count-up data-count-prefix="₱" data-count-decimals="2">₱{{ number_format((float) $payrollRecords->sum('net_pay'), 2) }}</strong></article>
                        <article><span>Paid records</span><strong data-count-up>{{ $payrollRecords->where('status', 'Paid')->count() }}</strong></article>
                        <article><span>Draft records</span><strong data-count-up>{{ $payrollRecords->where('status', 'Draft')->count() }}</strong></article>
                    </div>

                    <form id="staffPayrollForm" class="staff-entry-form staff-payroll-form">
                        <input type="hidden" name="id">
                        <label>Employee
                            <select name="user_id" required>
                                <option value="">Choose an employee</option>
                                @foreach ($payrollEmployees as $payrollEmployee)
                                    <option value="{{ $payrollEmployee->id }}">{{ $payrollEmployee->name }} · {{ $payrollEmployee->department ?: 'Unassigned' }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Period start<input type="date" name="period_start" required></label>
                        <label>Period end<input type="date" name="period_end" required></label>
                        <label>Gross pay (PHP)<input type="number" name="basic_pay" min="0" max="9999999999.99" step="0.01" inputmode="decimal" required></label>
                        <label>Other deductions (PHP)<input type="number" name="deductions" min="0" max="9999999999.99" step="0.01" inputmode="decimal" value="0.00" required></label>
                        <label>PHIC (PHP)<input type="number" name="phic" min="0" max="9999999999.99" step="0.01" inputmode="decimal" value="0.00" required></label>
                        <label>HDM (PHP)<input type="number" name="hdmf" min="0" max="9999999999.99" step="0.01" inputmode="decimal" value="0.00" required></label>
                        <label>Status
                            <select name="status" required>
                                <option value="Draft">Draft</option>
                                <option value="Paid">Paid</option>
                            </select>
                        </label>
                        <div class="staff-payroll-net" aria-live="polite">
                            <span>Estimated net pay</span>
                            <output id="staffPayrollNetPay">PHP 0.00</output>
                        </div>
                        <div class="staff-payroll-actions">
                            <button class="primary" type="submit">Save payroll record</button>
                            <button class="secondary" type="reset">Clear</button>
                        </div>
                    </form>

                    <div class="workspace-filter-bar staff-payroll-filters" data-workspace-filter="staffPayrollRows" data-range-start-attribute="periodStart" data-range-end-attribute="periodEnd">
                        <label class="workspace-filter-search">
                            <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                            <input type="search" data-filter-search placeholder="Search employee or department" aria-label="Search payroll records">
                        </label>
                        <label class="workspace-filter-date">
                            <span>From</span>
                            <input type="date" data-filter-date-from aria-label="Filter payroll starting from date">
                        </label>
                        <label class="workspace-filter-date">
                            <span>To</span>
                            <input type="date" data-filter-date-to aria-label="Filter payroll through date">
                        </label>
                        <label class="workspace-filter-select">
                            <span>Employee</span>
                            <select data-filter-attribute="employeeId" data-filter-match="exact" aria-label="Filter by employee">
                                <option value="">All employees</option>
                                @foreach ($payrollEmployees as $payrollEmployee)
                                    <option value="{{ $payrollEmployee->id }}">{{ $payrollEmployee->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="workspace-filter-select">
                            <span>Status</span>
                            <select data-filter-attribute="status" aria-label="Filter payroll by status">
                                <option value="">All statuses</option>
                                <option value="draft">Draft</option>
                                <option value="paid">Paid</option>
                            </select>
                        </label>
                        <button class="primary workspace-filter-submit" type="button" data-filter-submit>Search</button>
                        <span class="workspace-filter-count" data-filter-count aria-live="polite"></span>
                        <button class="workspace-filter-clear" type="button" data-filter-clear hidden>Clear</button>
                    </div>

                    <div class="staff-table-wrap staff-payroll-table-wrap">
                        <table class="staff-data-table staff-payroll-table">
                            <thead><tr><th>Employee</th><th>Pay period</th><th>Gross pay</th><th>Other deductions</th><th>PHIC</th><th>HDM</th><th>Net pay</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody id="staffPayrollRows">
                            @forelse ($payrollRecords as $payrollRecord)
                                <tr data-filter-row data-employee-id="{{ $payrollRecord->user_id }}" data-period-start="{{ $payrollRecord->period_start->toDateString() }}" data-period-end="{{ $payrollRecord->period_end->toDateString() }}" data-status="{{ strtolower($payrollRecord->status) }}">
                                    <td><strong>{{ $payrollRecord->user->name }}</strong><small class="staff-payroll-department">{{ $payrollRecord->user->department ?: 'Unassigned' }}</small></td>
                                    <td>{{ $payrollRecord->period_start->format('M j') }} – {{ $payrollRecord->period_end->format('M j, Y') }}</td>
                                    <td>₱{{ number_format((float) $payrollRecord->basic_pay, 2) }}</td>
                                    <td>₱{{ number_format((float) $payrollRecord->deductions, 2) }}</td>
                                    <td>₱{{ number_format((float) $payrollRecord->phic, 2) }}</td>
                                    <td>₱{{ number_format((float) $payrollRecord->hdmf, 2) }}</td>
                                    <td><strong>₱{{ number_format((float) $payrollRecord->net_pay, 2) }}</strong></td>
                                    <td><span class="staff-payroll-status {{ strtolower($payrollRecord->status) }}">{{ $payrollRecord->status }}</span></td>
                                    <td class="staff-payroll-row-actions"><button class="secondary" type="button" data-edit-payroll="{{ $payrollRecord->id }}">Edit</button><button class="secondary" type="button" data-delete-payroll="{{ $payrollRecord->id }}">Delete</button></td>
                                </tr>
                            @empty
                                <tr data-filter-empty><td colspan="9">No payroll records yet. Add the first record above.</td></tr>
                            @endforelse
                            <tr data-filter-no-results hidden><td colspan="9">No payroll records match those filters.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif
        </div>
    </main>
</div>
@if ($section === 'reports')
<div class="modal-backdrop" id="reportPreviewModal" role="dialog" aria-modal="true" aria-labelledby="reportPreviewTitle">
    <div class="modal report-preview-modal">
        <div class="modal-header">
            <div>
                <h2 id="reportPreviewTitle">Report preview</h2>
                <p class="report-preview-summary" id="reportPreviewSummary"></p>
            </div>
            <button class="close-modal" type="button" aria-label="Close report preview">&times;</button>
        </div>
        <div class="table-footer report-preview-footer">
            <span id="reportPreviewFooter"></span>
            <div class="pagination" id="reportPreviewPagination"></div>
        </div>
        <div class="table-scroll report-preview-table" id="reportPreviewTable"></div>
    </div>
</div>
@endif
</body>
</html>
