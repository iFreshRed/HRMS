@php
    $sidebarUser = auth()->user();
    $accountName = $sidebarUser ? $sidebarUser->name : 'Administrator';
    $nameParts = array_values(array_filter(explode(' ', trim($accountName))));
    $accountInitials = strtoupper(substr($nameParts[0] ?? 'J', 0, 1).substr($nameParts[1] ?? '', 0, 1));
    $accountRole = $sidebarUser?->role === 'employee' ? 'Employee account' : ($sidebarUser ? 'Admin account' : 'Administrator');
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
        @if ($sidebarUser?->role === 'employee')
            <a class="{{ $activeSection === 'profile' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#profile" data-section="profile">
                <span class="ui-icon" data-icon="employees" aria-hidden="true"></span>
                <span>Profile</span>
            </a>
            <a class="{{ $activeSection === 'roster' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#roster" data-section="roster">
                <span class="ui-icon" data-icon="attendance" aria-hidden="true"></span>
                <span>Roster / Shifts</span>
            </a>
            <a class="{{ $activeSection === 'documents' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#documents" data-section="documents">
                <span class="ui-icon" data-icon="payroll" aria-hidden="true"></span>
                <span>Documents / Payslips</span>
            </a>
            <a class="{{ $activeSection === 'leave-request' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#leave-request" data-section="leave-request">
                <span class="ui-icon" data-icon="leave" aria-hidden="true"></span>
                <span>Leave Request</span>
            </a>
        @else
            <a class="{{ $activeSection === 'dashboard' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#dashboard" data-section="dashboard">
                <span class="ui-icon" data-icon="dashboard" aria-hidden="true"></span>
                <span>Dashboard</span>
            </a>
            <a class="{{ $activeSection === 'employees' ? 'active' : '' }}" href="{{ $workspaceBaseUrl }}#employees" data-section="employees">
                <span class="ui-icon" data-icon="employees" aria-hidden="true"></span>
                <span>Employees</span>
            </a>
            <a class="{{ $activeSection === 'roster' ? 'active' : '' }}" href="{{ route('admin.roster.index', absolute: false) }}">
                <span class="ui-icon" data-icon="attendance" aria-hidden="true"></span>
                <span>Roster / Shifts</span>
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
                    <span class="profile-role">{{ $accountRole }}</span>
                </span>
                <svg class="profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="profile-dropdown" id="profileDropdown" hidden>
                <a href="{{ $sidebarUser?->role === 'employee' ? route('employee.workspace', absolute: false).'#profile' : route('profile.edit') }}">
                    <span class="ui-icon" data-icon="edit" aria-hidden="true"></span>
                    {{ $sidebarUser?->role === 'employee' ? 'My profile' : 'Edit profile' }}
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"><span class="ui-icon" data-icon="logout" aria-hidden="true"></span>Log out</button>
                </form>
            </div>
        </div>
    </div>
</aside>
