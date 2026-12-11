<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Account Management - PeopleSphere</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}?v={{ hash_file('sha256', public_path('css/peoplesphere.css')) }}">
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
</head>
<body class="account-management-page">
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => route('dashboard', absolute: false),
        'activeSection' => 'account-management',
        'workspaceDepartment' => $workspaceDepartment,
    ])

    <main class="main">
        <header class="topbar">
            <div>
                <p class="account-management-eyebrow">PeopleSphere · Access &amp; accounts</p>
                <h1>Account Management</h1>
                <p class="subtitle">Create employee sign-in accounts and help employees regain access.</p>
            </div>
            <a class="primary account-management-add" href="{{ route('admin.account-management.employees.create', absolute: false) }}">Add employee</a>
        </header>

        <section class="account-management-stats" aria-label="Employee account totals">
            <article class="account-management-stat account-total">
                <span>Employee accounts</span>
                <strong>{{ $accountSummary['total'] }}</strong>
                <small>All departments</small>
            </article>
            <article class="account-management-stat account-active">
                <span>Active accounts</span>
                <strong>{{ $accountSummary['active'] }}</strong>
                <small>Ready to sign in</small>
            </article>
            <article class="account-management-stat account-inactive">
                <span>Inactive accounts</span>
                <strong>{{ $accountSummary['inactive'] }}</strong>
                <small>Access currently inactive</small>
            </article>
        </section>

        @if (session('status'))
            <p class="account-alert" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="account-management-error" role="alert">
                <p>Please check the account details and try again.</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="employee-form-card account-management-card" aria-label="Employee accounts">
            <div class="account-management-list-heading">
                <div>
                    <p class="account-management-eyebrow">Employee directory</p>
                    <h2>Employee accounts</h2>
                </div>
                <span>Search by name, employee ID, or email</span>
            </div>
            <form class="account-management-filters" method="GET" action="{{ route('admin.account-management.index', absolute: false) }}">
                <label class="workspace-filter-search" for="employeeSearch">
                    <span>Search employees</span>
                    <input id="employeeSearch" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Name, employee number, or email">
                </label>
                <label class="workspace-filter-select" for="employeeDepartment">
                    <span>Department</span>
                    <select id="employeeDepartment" name="department">
                        <option value="">All departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department }}" @selected($filters['department'] === $department)>{{ $department }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="workspace-filter-select" for="employeeStatus">
                    <span>Status</span>
                    <select id="employeeStatus" name="status">
                        <option value="">All statuses</option>
                        @foreach (['Active', 'Inactive'] as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="primary account-management-search" type="submit">Search</button>
                @if ($filters['search'] !== '' || $filters['department'] !== '' || $filters['status'] !== '')
                    <a class="secondary account-management-clear" href="{{ route('admin.account-management.index', absolute: false) }}">Clear</a>
                @endif
            </form>

            <div class="account-management-summary">
                <span>Showing {{ $employees->firstItem() ?? 0 }}–{{ $employees->lastItem() ?? 0 }} of {{ $employees->total() }} employees</span>
            </div>

            <div class="table-scroll">
                <table class="data-table account-management-table employee-account-table">
                    <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>Position</th>
                        <th>Payroll group</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($employees as $employee)
                        @php($status = $employee->employment_status ?: 'Active')
                        <tr>
                            <td>
                                <div class="account-management-employee">
                                    <strong>{{ $employee->name }}</strong>
                                    <span>{{ $employee->employee_number ?: 'No employee ID' }} · {{ $employee->email }}</span>
                                </div>
                            </td>
                            <td data-label="Department">{{ $employee->department ?: 'Unassigned' }}</td>
                            <td data-label="Position">
                                <div class="account-management-position">
                                    <span>{{ $employee->positionTitle() }}</span>
                                    <button
                                        class="account-position-trigger"
                                        type="button"
                                        data-open-position-edit
                                        data-employee-id="{{ $employee->id }}"
                                        data-employee-name="{{ $employee->name }}"
                                        data-current-position="{{ $employee->position?->name ?: $employee->job_title ?: '' }}"
                                        data-position-update-url="{{ route('admin.account-management.employees.position.update', ['employee' => $employee->id], absolute: false) }}"
                                        aria-haspopup="dialog"
                                        aria-label="Edit position for {{ $employee->name }}"
                                    >Edit</button>
                                </div>
                            </td>
                            <td data-label="Payroll group">
                                <div class="account-management-position">
                                    <span>{{ $employee->payrollGroup?->name ?: 'Not assigned' }}</span>
                                    <button
                                        class="account-position-trigger"
                                        type="button"
                                        data-open-payroll-group-edit
                                        data-account-id="{{ $employee->id }}"
                                        data-account-name="{{ $employee->name }}"
                                        data-current-payroll-group="{{ $employee->payroll_group_id }}"
                                        aria-haspopup="dialog"
                                        aria-label="Edit payroll group for {{ $employee->name }}"
                                    >Edit</button>
                                </div>
                            </td>
                            <td data-label="Status"><span class="pill {{ $status === 'Inactive' ? 'gray' : '' }}">{{ $status }}</span></td>
                            <td class="account-management-actions" data-label="Actions">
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
                                        data-current-department="{{ $employee->department }}"
                                        aria-haspopup="dialog"
                                        aria-label="Transfer {{ $employee->name }} to another department"
                                    >Transfer</button>
                                    <button
                                        class="account-reset-trigger"
                                        type="button"
                                        data-open-account-reset
                                        data-employee-name="{{ $employee->name }}"
                                        data-password-reset-url="{{ route('admin.account-management.employees.password.update', ['employee' => $employee->id], absolute: false) }}"
                                        aria-haspopup="dialog"
                                    >Reset password</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="account-management-empty" colspan="6">No employee accounts match your search.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            @if ($employees->hasPages())
                <nav class="roster-pagination account-management-pagination" aria-label="Employee account pages">
                    <span class="roster-pagination-summary">Page {{ $employees->currentPage() }} of {{ $employees->lastPage() }}</span>
                    @if ($employees->onFirstPage())
                        <span class="is-disabled" aria-disabled="true">Previous</span>
                    @else
                        <a href="{{ $employees->previousPageUrl() }}">Previous</a>
                    @endif
                    @foreach ($employees->getUrlRange(max(1, $employees->currentPage() - 1), min($employees->lastPage(), $employees->currentPage() + 1)) as $page => $url)
                        <a href="{{ $url }}" @class(['is-current' => $page === $employees->currentPage()]) @if ($page === $employees->currentPage()) aria-current="page" @endif>{{ $page }}</a>
                    @endforeach
                    @if ($employees->hasMorePages())
                        <a href="{{ $employees->nextPageUrl() }}">Next</a>
                    @else
                        <span class="is-disabled" aria-disabled="true">Next</span>
                    @endif
                </nav>
            @endif
        </section>

        <section class="employee-form-card account-management-card" aria-label="Staff accounts">
            <div class="account-management-list-heading">
                <div>
                    <p class="account-management-eyebrow">Staff directory</p>
                    <h2>Staff accounts</h2>
                </div>
                <span>All department staff accounts</span>
            </div>
            <form class="account-management-filters" method="GET" action="{{ route('admin.account-management.index', absolute: false) }}">
                <label class="workspace-filter-search" for="staffSearch">
                    <span>Search staff accounts</span>
                    <input id="staffSearch" type="search" name="staff_search" value="{{ $staffFilters['search'] }}" placeholder="Name, employee number, email, or position">
                </label>
                <label class="workspace-filter-select" for="staffDepartment">
                    <span>Department</span>
                    <select id="staffDepartment" name="staff_department">
                        <option value="">All departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department }}" @selected($staffFilters['department'] === $department)>{{ $department }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="workspace-filter-select" for="staffStatus">
                    <span>Status</span>
                    <select id="staffStatus" name="staff_status">
                        <option value="">All statuses</option>
                        @foreach (['Active', 'Inactive'] as $status)
                            <option value="{{ $status }}" @selected($staffFilters['status'] === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="primary account-management-search" type="submit">Search</button>
                @if ($staffFilters['search'] !== '' || $staffFilters['department'] !== '' || $staffFilters['status'] !== '')
                    <a class="secondary account-management-clear" href="{{ route('admin.account-management.index', request()->only(['search', 'department', 'status']), absolute: false) }}">Clear</a>
                @endif
            </form>

            <div class="account-management-summary">
                <span>Showing {{ $staffAccounts->firstItem() ?? 0 }}–{{ $staffAccounts->lastItem() ?? 0 }} of {{ $staffAccounts->total() }} staff accounts</span>
            </div>

            <div class="table-scroll">
                <table class="data-table account-management-table">
                    <thead>
                    <tr>
                        <th>Staff member</th>
                        <th>Department</th>
                        <th>Position</th>
                        <th>Payroll group</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($staffAccounts as $staffAccount)
                        @php($status = $staffAccount->employment_status ?: 'Active')
                        <tr>
                            <td>
                                <div class="account-management-employee">
                                    <strong>{{ $staffAccount->name }}</strong>
                                    <span>{{ $staffAccount->employee_number ?: 'No employee ID' }} · {{ $staffAccount->email }}</span>
                                </div>
                            </td>
                            <td data-label="Department">{{ $staffAccount->department ?: 'Unassigned' }}</td>
                            <td data-label="Position">{{ $staffAccount->positionTitle() }}</td>
                            <td data-label="Payroll group">
                                <div class="account-management-position">
                                    <span>{{ $staffAccount->payrollGroup?->name ?: 'Not assigned' }}</span>
                                    <button
                                        class="account-position-trigger"
                                        type="button"
                                        data-open-payroll-group-edit
                                        data-account-id="{{ $staffAccount->id }}"
                                        data-account-name="{{ $staffAccount->name }}"
                                        data-current-payroll-group="{{ $staffAccount->payroll_group_id }}"
                                        aria-haspopup="dialog"
                                        aria-label="Edit payroll group for {{ $staffAccount->name }}"
                                    >Edit</button>
                                </div>
                            </td>
                            <td data-label="Status"><span class="pill {{ $status === 'Inactive' ? 'gray' : '' }}">{{ $status }}</span></td>
                        </tr>
                    @empty
                        <tr><td class="account-management-empty" colspan="5">No staff accounts match your search.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            @if ($staffAccounts->hasPages())
                <nav class="roster-pagination account-management-pagination" aria-label="Staff account pages">
                    <span class="roster-pagination-summary">Page {{ $staffAccounts->currentPage() }} of {{ $staffAccounts->lastPage() }}</span>
                    @if ($staffAccounts->onFirstPage())
                        <span class="is-disabled" aria-disabled="true">Previous</span>
                    @else
                        <a href="{{ $staffAccounts->previousPageUrl() }}">Previous</a>
                    @endif
                    @foreach ($staffAccounts->getUrlRange(max(1, $staffAccounts->currentPage() - 1), min($staffAccounts->lastPage(), $staffAccounts->currentPage() + 1)) as $page => $url)
                        <a href="{{ $url }}" @class(['is-current' => $page === $staffAccounts->currentPage()]) @if ($page === $staffAccounts->currentPage()) aria-current="page" @endif>{{ $page }}</a>
                    @endforeach
                    @if ($staffAccounts->hasMorePages())
                        <a href="{{ $staffAccounts->nextPageUrl() }}">Next</a>
                    @else
                        <span class="is-disabled" aria-disabled="true">Next</span>
                    @endif
                </nav>
            @endif
        </section>
    </main>
</div>

<dialog class="account-password-dialog" id="accountPasswordDialog" aria-labelledby="accountPasswordTitle" aria-describedby="accountPasswordDescription">
    <form class="account-password-form" id="accountPasswordForm" method="POST" action="">
        @csrf
        @method('PATCH')
        <header class="account-password-heading">
            <div class="account-password-heading-copy">
                <span class="account-password-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M7.5 10V7.5a4.5 4.5 0 0 1 9 0V10m-10.25 0h11.5c.69 0 1.25.56 1.25 1.25v8.5c0 .69-.56 1.25-1.25 1.25H6.25C5.56 21 5 20.44 5 19.75v-8.5C5 10.56 5.56 10 6.25 10Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M12 14v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                </span>
                <p class="account-management-eyebrow">Account security</p>
                <h2 id="accountPasswordTitle">Reset password</h2>
            </div>
            <button class="account-password-close" type="button" data-close-account-reset aria-label="Close dialog">&times;</button>
        </header>
        <p class="account-password-description" id="accountPasswordDescription">
            Set a new temporary password for <strong data-account-reset-name>this employee</strong>. The old password will stop working.
        </p>
        <label class="account-password-field">
            <span>New temporary password</span>
            <input type="password" name="password" minlength="4" maxlength="255" autocomplete="new-password" placeholder="At least 4 characters" required>
        </label>
        <label class="account-password-field">
            <span>Confirm password</span>
            <input type="password" name="password_confirmation" minlength="4" maxlength="255" autocomplete="new-password" placeholder="Re-enter the password" required>
        </label>
        <p class="account-password-hint">Use at least 4 characters. Share the temporary password securely with the employee.</p>
        <footer class="account-password-actions">
            <button class="secondary" type="button" data-close-account-reset>Cancel</button>
            <button class="primary" type="submit">Update password</button>
        </footer>
    </form>
</dialog>
<dialog
    class="account-password-dialog account-position-dialog"
    id="accountPositionDialog"
    aria-labelledby="accountPositionTitle"
    aria-describedby="accountPositionDescription"
    data-open-on-load="{{ $errors->has('position') && old('employee_id') ? 'true' : 'false' }}"
>
    <form
        class="account-password-form"
        id="accountPositionForm"
        method="POST"
        action=""
        data-position-update-url-template="{{ route('admin.account-management.employees.position.update', ['employee' => '__EMPLOYEE_ID__'], absolute: false) }}"
    >
        @csrf
        @method('PATCH')
        <input id="accountPositionEmployeeId" name="employee_id" type="hidden" value="{{ old('employee_id') }}">
        <input id="accountPositionEmployeeName" name="employee_name" type="hidden" value="{{ old('employee_name') }}">
        <header class="account-password-heading">
            <div>
                <p class="account-management-eyebrow">Employee record</p>
                <h2 id="accountPositionTitle">Edit position</h2>
            </div>
            <button class="account-password-close" type="button" data-close-position-edit aria-label="Close dialog">&times;</button>
        </header>
        <p class="account-password-description" id="accountPositionDescription">
            Enter the position for <strong data-position-employee-name>this employee</strong>.
        </p>
        <label class="account-password-field">
            <span>Position title</span>
            <input id="accountPositionInput" type="text" name="position" maxlength="255" autocomplete="organization-title" placeholder="e.g. HR Officer" value="{{ old('position') }}" required>
            @error('position')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </label>
        <footer class="account-password-actions">
            <button class="secondary" type="button" data-close-position-edit>Cancel</button>
            <button class="primary" type="submit">Save position</button>
        </footer>
    </form>
</dialog>
<dialog
    class="account-password-dialog"
    id="accountPayrollGroupDialog"
    aria-labelledby="accountPayrollGroupTitle"
    aria-describedby="accountPayrollGroupDescription"
    data-open-on-load="{{ $errors->has('payroll_group_id') && old('payroll_group_account_id') ? 'true' : 'false' }}"
>
    <form
        class="account-password-form account-payroll-group-form"
        id="accountPayrollGroupForm"
        method="POST"
        action=""
        data-payroll-group-update-url-template="{{ route('admin.account-management.accounts.payroll-group.update', ['account' => '__ACCOUNT_ID__'], absolute: false) }}"
    >
        @csrf
        @method('PATCH')
        <input id="accountPayrollGroupAccountId" name="payroll_group_account_id" type="hidden" value="{{ old('payroll_group_account_id') }}">
        <input id="accountPayrollGroupAccountName" name="payroll_group_account_name" type="hidden" value="{{ old('payroll_group_account_name') }}">
        <header class="account-password-heading">
            <div>
                <p class="account-management-eyebrow">Employee record</p>
                <h2 id="accountPayrollGroupTitle">Edit payroll group</h2>
            </div>
            <button class="account-password-close" type="button" data-close-payroll-group-edit aria-label="Close dialog">&times;</button>
        </header>
        <p class="account-password-description" id="accountPayrollGroupDescription">
            Choose the payroll group for <strong data-payroll-group-account-name>this account</strong>.
        </p>
        @error('payroll_group_id')
            <div class="account-management-error payroll-group-modal-error" role="alert">{{ $message }}</div>
        @enderror
        <label class="account-password-field payroll-group-select">
            <span>Payroll group</span>
            <select name="payroll_group_id">
                <option value="">Not assigned</option>
                @foreach ($payrollGroups as $payrollGroup)
                    <option value="{{ $payrollGroup->id }}" @selected((string) old('payroll_group_id') === (string) $payrollGroup->id)>{{ $payrollGroup->name }}</option>
                @endforeach
            </select>
        </label>
        <footer class="account-password-actions">
            <button class="secondary" type="button" data-close-payroll-group-edit>Cancel</button>
            <button class="primary" type="submit">Save payroll group</button>
        </footer>
    </form>
</dialog>
<x-employee-department-transfer-dialog :departments="$transferDepartments" />
<script src="{{ asset('js/account-management.js') }}?v={{ hash_file('sha256', public_path('js/account-management.js')) }}" defer></script>
<script src="{{ asset('js/department-transfer.js') }}?v={{ hash_file('sha256', public_path('js/department-transfer.js')) }}" defer></script>
</body>
</html>
