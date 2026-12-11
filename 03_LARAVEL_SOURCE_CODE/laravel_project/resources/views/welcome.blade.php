<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PeopleSphere - Dashboard</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}?v={{ hash_file('sha256', public_path('css/peoplesphere.css')) }}">
    <script>
        window.peopleSphereLeaveRequests = @js($leaveRequests);
        window.peopleSphereLeaveUpdateUrl = @js(route('admin.leave-requests.update', ['leaveRequest' => '__REQUEST_ID__'], absolute: false));
        window.peopleSphereEmployeeCreateUrl = @js(route('admin.employees.create', absolute: false));
        window.peopleSphereEndpoints = @js([
            'attendanceStore' => route('admin.attendance.store', absolute: false),
            'attendanceUpdates' => route('admin.attendance.updates', absolute: false),
            'attendanceUpdate' => route('admin.attendance.update', ['attendanceRecord' => '__RECORD_ID__'], absolute: false),
            'attendanceDelete' => route('admin.attendance.destroy', ['attendanceRecord' => '__RECORD_ID__'], absolute: false),
            'employeeSecondaryEmailUpdate' => route('admin.employees.secondary-email.update', ['employee' => '__EMPLOYEE_ID__'], absolute: false),
            'departmentStore' => route('admin.departments.store', absolute: false),
            'departmentUpdate' => route('admin.departments.update', ['department' => '__DEPARTMENT_ID__'], absolute: false),
            'departmentDelete' => route('admin.departments.destroy', ['department' => '__DEPARTMENT_ID__'], absolute: false),
            'payrollStore' => route('admin.payroll.store', absolute: false),
            'payrollUpdate' => route('admin.payroll.update', ['payrollRecord' => '__RECORD_ID__'], absolute: false),
            'payrollDelete' => route('admin.payroll.destroy', ['payrollRecord' => '__RECORD_ID__'], absolute: false),
        ]);
        window.peopleSphereEmployeeDeleteUrl = @js(route('admin.employees.destroy', ['employee' => '__EMPLOYEE_ID__'], absolute: false));
        window.peopleSphereDepartments = @js($departments);
        window.peopleSphereDepartmentStaffCandidates = @js($departmentStaffCandidates);
        window.peopleSphereEmployeeAccounts = @js($employeeAccounts);
        window.peopleSphereStaffAccounts = @js($staffAccounts);
        window.peopleSphereAttendanceRecords = @js($attendanceRecords);
        window.peopleSpherePayrollRecords = @js($payrollRecords);
    </script>
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
    <script src="{{ asset('js/count-up.js') }}?v={{ hash_file('sha256', public_path('js/count-up.js')) }}" defer></script>
    <script src="{{ asset('js/pagination.js') }}?v={{ hash_file('sha256', public_path('js/pagination.js')) }}" defer></script>
    <script src="{{ asset('js/peoplesphere.js') }}?v={{ hash_file('sha256', public_path('js/peoplesphere.js')) }}" defer></script>
</head>
<body class="admin-workspace-page">
<x-login-success-popup />
<div class="app">
    @include('partials.people-sidebar', ['workspaceBaseUrl' => '', 'activeSection' => 'dashboard'])

    <main class="main">
        <header class="topbar">
            <div>
                <a class="page-back-link" id="pageBackLink" href="#employees" hidden>&larr; Back to employees</a>
                <h1 id="pageTitle">Good morning, {{ auth()->user()?->name ?? 'Admin' }}</h1>
                <p class="subtitle" id="pageSubtitle">A calm look at your people today.</p>
            </div>
            <div class="actions" id="headerActions">
                <label class="search" aria-label="Search employees">
                    <span class="ui-icon" data-icon="search" aria-hidden="true"></span>
                    <input type="search" data-workspace-search placeholder="Search employees">
                </label>
                <button class="primary header-action" type="button" data-header-action="add-employee">Add employee</button>
            </div>
        </header>

        @if (session('status'))
            <p class="account-alert" role="status">{{ session('status') }}</p>
        @endif

        <div id="workspaceContent">
        <section class="stats" aria-label="Workforce summary">
            <article class="stat"><span class="stat-label">Total employees</span><strong class="stat-value" data-total-employee-count data-dashboard-stat="employees">{{ $dashboardStats['employees'] }}</strong></article>
            <article class="stat present"><span class="stat-label">Present today</span><strong class="stat-value" data-dashboard-stat="present">{{ $dashboardStats['present'] }}</strong></article>
            <article class="stat leave"><span class="stat-label">On leave</span><strong class="stat-value" data-dashboard-stat="onLeave">{{ $dashboardStats['onLeave'] }}</strong></article>
            <article class="stat pending"><span class="stat-label">Pending leave requests</span><strong class="stat-value" data-dashboard-stat="pending">{{ $dashboardStats['pending'] }}</strong></article>
        </section>

        <section class="grid">
            <article class="card">
                <div class="card-heading">
                    <h2>Attendance this week</h2>
                    <span class="weekly-attendance-range" data-weekly-attendance-range></span>
                </div>
                <div class="weekly-attendance-panel" data-weekly-attendance-chart>
                    <div class="weekly-attendance-ring" data-weekly-attendance-ring aria-hidden="true">
                        <div class="weekly-attendance-center">
                            <strong data-weekly-attendance-total>0</strong>
                            <span>weekly records</span>
                        </div>
                    </div>
                    <ul class="weekly-attendance-legend" aria-label="Weekly attendance status totals">
                        <li><span class="weekly-attendance-name"><i class="weekly-attendance-dot present"></i>Present</span><strong data-weekly-attendance-count="Present">0</strong><span data-weekly-attendance-percent="Present">0%</span></li>
                        <li><span class="weekly-attendance-name"><i class="weekly-attendance-dot late"></i>Late</span><strong data-weekly-attendance-count="Late">0</strong><span data-weekly-attendance-percent="Late">0%</span></li>
                        <li><span class="weekly-attendance-name"><i class="weekly-attendance-dot on-leave"></i>On leave</span><strong data-weekly-attendance-count="On leave">0</strong><span data-weekly-attendance-percent="On leave">0%</span></li>
                        <li><span class="weekly-attendance-name"><i class="weekly-attendance-dot absent"></i>Absent</span><strong data-weekly-attendance-count="Absent">0</strong><span data-weekly-attendance-percent="Absent">0%</span></li>
                    </ul>
                </div>
            </article>

            <article class="card">
                <div class="card-heading"><h2>Pending leave requests</h2></div>
                <div class="leave-list">
                    @forelse ($leaveRequests->where('status', 'Pending')->take(3) as $request)
                        <div class="leave">
                            <div class="leave-avatar">{{ collect(preg_split('/\s+/', trim($request['name'])))->map(fn ($part) => strtoupper($part[0]))->take(2)->implode('') }}</div>
                            <div><div class="leave-name">{{ $request['name'] }}</div><div class="leave-detail">{{ $request['type'] }} · {{ $request['startDate'] === $request['endDate'] ? $request['startDate'] : $request['startDate'].' – '.$request['endDate'] }}</div></div>
                            <button class="review" type="button" data-request-id="{{ $request['id'] }}">Review</button>
                        </div>
                    @empty
                        <p class="employee-home-empty">No pending leave requests.</p>
                    @endforelse
                </div>
            </article>

            <article class="card departments-card">
                <div class="card-heading"><h2>Headcount by department</h2></div>
                <div class="departments" data-dashboard-headcounts role="region" aria-label="Department headcount list" tabindex="0">
                    <div class="dept"><span class="dept-name">CCS</span><div class="track"><div class="fill" style="width:100%"></div></div><strong class="dept-count">6</strong></div>
                    <div class="dept"><span class="dept-name">NURSING</span><div class="track"><div class="fill" style="width:100%"></div></div><strong class="dept-count">6</strong></div>
                    <div class="dept"><span class="dept-name">CUSTOMS</span><div class="track"><div class="fill" style="width:83%"></div></div><strong class="dept-count">5</strong></div>
                    <div class="dept"><span class="dept-name">TOURISM</span><div class="track"><div class="fill" style="width:83%"></div></div><strong class="dept-count">5</strong></div>
                    <div class="dept"><span class="dept-name">CTE</span><div class="track"><div class="fill" style="width:83%"></div></div><strong class="dept-count">5</strong></div>
                    <div class="dept"><span class="dept-name">CRIMINOLOGY</span><div class="track"><div class="fill" style="width:83%"></div></div><strong class="dept-count">5</strong></div>
                </div>
            </article>
        </section>
        </div>
    </main>
</div>

<div class="modal-backdrop" id="reviewModal" role="dialog" aria-modal="true" aria-labelledby="reviewModalTitle">
    <div class="modal">
        <div class="modal-header">
            <h2 id="reviewModalTitle">Review leave request</h2>
            <button class="close-modal" type="button" aria-label="Close modal">&times;</button>
        </div>
        <p id="reviewMessage" style="color:var(--muted);font-size:13px;line-height:1.6;margin:0 0 20px"></p>
        <div class="modal-actions" style="grid-column:auto;display:flex;justify-content:flex-end;gap:8px">
            <button class="secondary" id="viewDashboardLeaveReason" type="button">View reason</button>
            <button class="secondary" id="declineRequest" type="button">Decline</button>
            <button class="primary" id="approveRequest" type="button">Approve</button>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="leaveDetailModal" role="dialog" aria-modal="true" aria-labelledby="leaveDetailTitle">
    <div class="modal leave-detail-modal">
        <div class="modal-header">
            <h2 id="leaveDetailTitle">Leave request details</h2>
            <button class="close-modal" type="button" aria-label="Close leave request details">&times;</button>
        </div>
        <p class="leave-detail-employee" id="leaveDetailEmployee"></p>
        <div class="leave-detail-grid" id="leaveDetailFields"></div>
    </div>
</div>

<div class="modal-backdrop" id="employeeProfileModal" role="dialog" aria-modal="true" aria-labelledby="employeeProfileTitle">
    <div class="modal employee-profile-modal">
        <div class="modal-header">
            <div class="employee-profile-heading">
                <span class="employee-profile-avatar" id="employeeProfileAvatar" aria-hidden="true"></span>
                <div>
                    <h2 id="employeeProfileTitle">Employee profile</h2>
                    <p class="employee-profile-subtitle" id="employeeProfileSubtitle"></p>
                </div>
            </div>
            <button class="close-modal" type="button" aria-label="Close employee profile">&times;</button>
        </div>
        <div class="employee-profile-grid" id="employeeProfileFields"></div>
        <div class="employee-profile-actions">
            <button class="secondary" type="button" data-action="edit-secondary-email">Set/update secondary Gmail</button>
        </div>
    </div>
</div>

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

<div class="toast" id="toast" role="status" aria-live="polite"></div>


</body>
</html>
