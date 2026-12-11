@php
    $sidebarUser = auth()->user();
    $workspaceDepartment = $workspaceDepartment ?? null;
    $workspaceDepartmentName = strtolower(trim($workspaceDepartment?->name ?? ''));
    $workspaceDepartmentCode = strtolower(trim($workspaceDepartment?->code ?? ''));
    $canManageAccounts = $sidebarUser?->role === 'admin'
        || ($sidebarUser?->role === 'staff' && (
            $workspaceDepartmentName === 'human resources'
            || $workspaceDepartmentCode === 'hr'
        ));
    $canManageAllShifts = $sidebarUser?->role === 'staff';
    $workspaceBaseUrl = $workspaceBaseUrl ?? '';
    $activeSection = $activeSection ?? '';
@endphp

<aside class="sidebar">
    <div class="brand">
        <img class="brand-mark" src="{{ asset('assets/peoplesphere-mark.svg') }}" alt="">
        <div class="brand-copy">
            <span class="brand-name">PeopleSphere</span>
            <small class="brand-tagline">Human Resources<br>Management System</small>
        </div>
    </div>
    <a class="sidebar-profile-link {{ $activeSection === 'profile' || request()->routeIs('profile.show', 'profile.edit') ? 'active' : '' }}" href="{{ route('profile.show', absolute: false) }}">
        <span class="ui-icon" data-icon="profile" aria-hidden="true"></span>
        <span>Profile</span>
    </a>
    <div class="sidebar-divider" aria-hidden="true"></div>
    <div class="sidebar-section-label">workspace</div>
    <nav class="nav" aria-label="Main navigation">
        @if (in_array($sidebarUser?->role, ['employee', 'staff'], true))
            @if ($sidebarUser?->role === 'staff')
                <a class="{{ $activeSection === 'dashboard' ? 'active' : '' }}" href="{{ route('staff.workspace', absolute: false) }}" data-section="dashboard">
                    <span class="ui-icon" data-icon="dashboard" aria-hidden="true"></span>
                    <span>Dashboard</span>
                </a>
                <a class="{{ $activeSection === 'employees' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'employees'], absolute: false) }}" data-section="employees">
                    <span class="ui-icon" data-icon="employees" aria-hidden="true"></span>
                    <span>Department employees</span>
                </a>
                @if ($canManageAccounts)
                    <a class="{{ $activeSection === 'account-management' ? 'active' : '' }}" href="{{ route('admin.account-management.index', absolute: false) }}">
                        <span class="ui-icon" data-icon="staff-accounts" aria-hidden="true"></span>
                        <span>Account Management</span>
                    </a>
                @endif
                <a class="{{ $activeSection === 'leave' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'leave-requests'], absolute: false) }}" data-section="leave">
                    <span class="ui-icon" data-icon="leave" aria-hidden="true"></span>
                    <span>Leave requests</span>
                </a>
                <a class="{{ $activeSection === 'shifts' ? 'active' : '' }}" href="{{ $canManageAllShifts ? route('admin.roster.manage', absolute: false) : route('staff.workspace', ['section' => 'shifts'], absolute: false) }}" data-section="shifts">
                    <span class="ui-icon" data-icon="shifts" aria-hidden="true"></span>
                    <span>Shift Management</span>
                </a>
                <a class="{{ $activeSection === 'my-attendance' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'my-attendance'], absolute: false) }}" data-section="my-attendance">
                    <span class="ui-icon" data-icon="attendance" aria-hidden="true"></span>
                    <span>My Attendance</span>
                </a>
                <a class="{{ $activeSection === 'attendance' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'attendance'], absolute: false) }}" data-section="attendance">
                    <span class="ui-icon" data-icon="attendance" aria-hidden="true"></span>
                    <span>Attendance</span>
                </a>
                <a class="{{ $activeSection === 'payslips' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'payslips'], absolute: false) }}" data-section="payslips">
                    <span class="ui-icon" data-icon="payroll" aria-hidden="true"></span>
                    <span>Payslips</span>
                </a>
                <a class="{{ $activeSection === 'reports' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'reports'], absolute: false) }}" data-section="reports">
                    <span class="ui-icon" data-icon="reports" aria-hidden="true"></span>
                    <span>Reports</span>
                </a>
                @if (strtolower($workspaceDepartment?->name ?? '') === 'accounting' || strtolower($workspaceDepartment?->code ?? '') === 'acc')
                    <a class="{{ $activeSection === 'organization' ? 'active' : '' }}" href="{{ route('admin.organization.index', absolute: false) }}">
                        <span class="ui-icon" data-icon="organization" aria-hidden="true"></span>
                        <span>Payroll Setup</span>
                    </a>
                    <a class="{{ $activeSection === 'transactions' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'transactions'], absolute: false) }}" data-section="transactions">
                        <span class="ui-icon" data-icon="transactions" aria-hidden="true"></span>
                        <span>Transactions</span>
                    </a>
                    <a class="{{ $activeSection === 'payroll' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'payroll'], absolute: false) }}" data-section="payroll">
                        <span class="ui-icon" data-icon="payroll" aria-hidden="true"></span>
                        <span>Payroll records</span>
                    </a>
                @endif
            @else
            <a class="{{ $activeSection === 'dashboard' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#dashboard" data-section="dashboard">
                <span class="ui-icon" data-icon="dashboard" aria-hidden="true"></span>
                <span>Dashboard</span>
            </a>
            <a class="{{ $activeSection === 'roster' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#roster" data-section="roster">
                <span class="ui-icon" data-icon="shifts" aria-hidden="true"></span>
                <span>My Shifts</span>
            </a>
            <a class="{{ $activeSection === 'attendance' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#attendance" data-section="attendance">
                <span class="ui-icon" data-icon="attendance" aria-hidden="true"></span>
                <span>Attendance</span>
            </a>
            <a class="{{ $activeSection === 'documents' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#documents" data-section="documents">
                <span class="ui-icon" data-icon="reports" aria-hidden="true"></span>
                <span>Documents</span>
            </a>
            <a class="{{ $activeSection === 'payslips' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#payslips" data-section="payslips">
                <span class="ui-icon" data-icon="payroll" aria-hidden="true"></span>
                <span>Payslips</span>
            </a>
            <a class="{{ $activeSection === 'leave-request' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#leave-request" data-section="leave-request">
                <span class="ui-icon" data-icon="leave" aria-hidden="true"></span>
                <span>Leave Request</span>
            </a>
            @endif
        @else
            <a class="{{ $activeSection === 'dashboard' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#dashboard" data-section="dashboard">
                <span class="ui-icon" data-icon="dashboard" aria-hidden="true"></span>
                <span>Dashboard</span>
            </a>
            <div class="sidebar-nav-group-heading"><span>Human Resources Department</span></div>
            @if ($canManageAccounts)
                <a class="{{ $activeSection === 'account-management' ? 'active' : '' }}" href="{{ route('admin.account-management.index', absolute: false) }}">
                    <span class="ui-icon" data-icon="staff-accounts" aria-hidden="true"></span>
                    <span>Account Management</span>
                </a>
            @endif
            <a class="{{ $activeSection === 'employees' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#employees" data-section="employees">
                <span class="ui-icon" data-icon="employees" aria-hidden="true"></span>
                <span>Employees</span>
            </a>
            <a class="{{ $activeSection === 'staff-accounts' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#staff-accounts" data-section="staff-accounts">
                <span class="ui-icon" data-icon="staff-accounts" aria-hidden="true"></span>
                <span>Staff Accounts</span>
            </a>
            <a class="{{ $activeSection === 'roster' ? 'active' : '' }}" href="{{ route('admin.roster.manage', absolute: false) }}">
                <span class="ui-icon" data-icon="shifts" aria-hidden="true"></span>
                <span>Shift Management</span>
            </a>
            <a href="{{ $workspaceBaseUrl }}#attendance" data-section="attendance">
                <span class="ui-icon" data-icon="attendance" aria-hidden="true"></span>
                <span>Attendance</span>
            </a>
            <a href="{{ $workspaceBaseUrl }}#leave" data-section="leave">
                <span class="ui-icon" data-icon="leave" aria-hidden="true"></span>
                <span>Leave Requests</span>
            </a>
            <div class="sidebar-nav-group-heading"><span>Accounting Department</span></div>
            @if (auth()->user()?->role === 'admin')
                <a class="{{ $activeSection === 'organization' ? 'active' : '' }}" href="{{ route('admin.organization.index', absolute: false) }}" data-section="organization">
                    <span class="ui-icon" data-icon="organization" aria-hidden="true"></span>
                    <span>Payroll Setup</span>
                </a>
            @endif
            <a href="{{ $workspaceBaseUrl }}#payroll" data-section="payroll">
                <span class="ui-icon" data-icon="payroll" aria-hidden="true"></span>
                <span>Payroll Records</span>
            </a>
            <div class="sidebar-nav-group-heading"><span>All Departments</span></div>
            <a href="{{ $workspaceBaseUrl }}#departments" data-section="departments">
                <span class="ui-icon" data-icon="departments" aria-hidden="true"></span>
                <span>Departments</span>
            </a>
            <a href="{{ $workspaceBaseUrl }}#reports" data-section="reports">
                <span class="ui-icon" data-icon="reports" aria-hidden="true"></span>
                <span>Reports</span>
            </a>
        @endif
    </nav>
    <div class="sidebar-footer">
        <form id="sidebarLogoutForm" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="sidebar-logout" type="submit">
                <span class="ui-icon" data-icon="logout" aria-hidden="true"></span>
                <span>Log out</span>
            </button>
        </form>
    </div>
</aside>
<script src="{{ asset('js/authenticated-page-history.js') }}?v={{ hash_file('sha256', public_path('js/authenticated-page-history.js')) }}" defer></script>
<script src="{{ asset('js/workspace-selects.js') }}?v={{ hash_file('sha256', public_path('js/workspace-selects.js')) }}" defer></script>
