@php
    $sidebarUser = auth()->user();
    $accountName = $sidebarUser ? $sidebarUser->name : 'Administrator';
    $nameParts = array_values(array_filter(explode(' ', trim($accountName))));
    $accountInitials = strtoupper(substr($nameParts[0] ?? 'J', 0, 1).substr($nameParts[1] ?? '', 0, 1));
    $accountRole = match ($sidebarUser?->role) {
        'employee' => 'Employee account',
        'staff' => 'Department staff',
        default => $sidebarUser ? 'Admin account' : 'Administrator',
    };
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
                <a class="{{ $activeSection === 'leave' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'leave-requests'], absolute: false) }}" data-section="leave">
                    <span class="ui-icon" data-icon="leave" aria-hidden="true"></span>
                    <span>Leave requests</span>
                </a>
                <a class="{{ $activeSection === 'shifts' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'shifts'], absolute: false) }}" data-section="shifts">
                    <span class="ui-icon" data-icon="shifts" aria-hidden="true"></span>
                    <span>Shift Management</span>
                </a>
                <a class="{{ $activeSection === 'attendance' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'attendance'], absolute: false) }}" data-section="attendance">
                    <span class="ui-icon" data-icon="attendance" aria-hidden="true"></span>
                    <span>Attendance</span>
                </a>
                <a class="{{ $activeSection === 'reports' ? 'active' : '' }}" href="{{ route('staff.workspace', ['section' => 'reports'], absolute: false) }}" data-section="reports">
                    <span class="ui-icon" data-icon="reports" aria-hidden="true"></span>
                    <span>Reports</span>
                </a>
                @if (strtolower($workspaceDepartment?->name ?? '') === 'accounting' || strtolower($workspaceDepartment?->code ?? '') === 'acc')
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
            <a class="{{ $activeSection === 'profile' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#profile" data-section="profile">
                <span class="ui-icon" data-icon="profile" aria-hidden="true"></span>
                <span>Profile</span>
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
                <span class="ui-icon" data-icon="payroll" aria-hidden="true"></span>
                <span>Documents / Payslips</span>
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
            <a href="{{ $workspaceBaseUrl }}#departments" data-section="departments">
                <span class="ui-icon" data-icon="departments" aria-hidden="true"></span>
                <span>Departments</span>
            </a>
            @if (auth()->user()?->role === 'admin')
                <a class="{{ $activeSection === 'organization' ? 'active' : '' }}" href="{{ route('admin.organization.index', absolute: false) }}" data-section="organization">
                    <span class="ui-icon" data-icon="organization" aria-hidden="true"></span>
                    <span>Positions &amp; Payroll Groups</span>
                </a>
            @endif
            <a href="{{ $workspaceBaseUrl }}#payroll" data-section="payroll">
                <span class="ui-icon" data-icon="payroll" aria-hidden="true"></span>
                <span>Payroll Records</span>
            </a>
            <a href="{{ $workspaceBaseUrl }}#reports" data-section="reports">
                <span class="ui-icon" data-icon="reports" aria-hidden="true"></span>
                <span>Reports</span>
            </a>
        @endif
    </nav>
    <div class="sidebar-footer">
        <div class="profile-menu" id="profileMenu">
            <button class="profile profile-toggle" id="profileMenuToggle" type="button" aria-expanded="false" aria-controls="profileDropdown">
                @if ($sidebarUser?->profile_photo_path)
                    <img class="avatar" src="{{ asset('storage/'.$sidebarUser->profile_photo_path) }}" alt="">
                @else
                    <span class="avatar" aria-hidden="true">{{ $accountInitials }}</span>
                @endif
                <span class="profile-details">
                    <span class="profile-name">{{ $accountName }}</span>
                    @if ($sidebarUser?->role === 'staff')
                        <span class="profile-role-badge">Staff</span>
                    @else
                        <span class="profile-role">{{ $accountRole }}</span>
                    @endif
                </span>
                <svg class="profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="profile-dropdown" id="profileDropdown" hidden>
                <a href="{{ $sidebarUser?->role === 'staff' ? route('profile.edit') : ($sidebarUser?->role === 'employee' ? route('employee.workspace', absolute: false).'#profile' : route('profile.edit')) }}">
                    <span class="ui-icon" data-icon="edit" aria-hidden="true"></span>
                    {{ in_array($sidebarUser?->role, ['employee', 'staff'], true) ? 'My profile' : 'Edit profile' }}
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"><span class="ui-icon" data-icon="logout" aria-hidden="true"></span>Log out</button>
                </form>
            </div>
        </div>
    </div>
</aside>
