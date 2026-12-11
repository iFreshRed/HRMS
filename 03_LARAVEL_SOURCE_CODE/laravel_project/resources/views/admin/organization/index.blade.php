<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payroll Setup - PeopleSphere</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}?v={{ hash_file('sha256', public_path('css/peoplesphere.css')) }}">
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
    <script src="{{ asset('js/payroll-setup.js') }}?v={{ hash_file('sha256', public_path('js/payroll-setup.js')) }}" defer></script>
</head>
<body class="admin-organization-page">
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => route('dashboard', absolute: false),
        'activeSection' => 'organization',
        'workspaceDepartment' => $workspaceDepartment,
    ])

    <main class="main">
        <header class="topbar">
            <div>
                <p class="preview-eyebrow">{{ auth()->user()?->role === 'admin' ? 'Admin workspace' : 'Accounting workspace' }}</p>
                <h1>Payroll Setup</h1>
                <p class="subtitle">Set salary rates for employee and staff accounts that have not yet been set up.</p>
            </div>
            <button
                class="payroll-setup-trigger"
                type="button"
                data-open-payroll-setup="payrollSetupDialog"
                aria-haspopup="dialog"
                aria-controls="payrollSetupDialog"
                @disabled($pendingPayrollSetupCount === 0)
            >Edit setup</button>
        </header>

        @if (session('status'))
            <p class="account-alert" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="account-management-error" role="alert">
                <p>Please review the following:</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="account-management-stats" aria-label="Payroll setup overview">
            <article class="account-management-stat account-total">
                <span>Employee and staff accounts</span>
                <strong>{{ $totalPayrollAccounts }}</strong>
                <small>Accounts tracked in payroll setup and records</small>
            </article>
            <article class="account-management-stat account-active">
                <span>In Payroll Records</span>
                <strong>{{ $accountsInPayrollRecords }}</strong>
                <small>Accounts with a saved payroll record</small>
            </article>
            <article class="account-management-stat account-inactive">
                <span>Awaiting setup</span>
                <strong>{{ $pendingPayrollSetupCount }}</strong>
                <small>Salary rate is unset or zero</small>
            </article>
        </div>

        <section class="account-management-card payroll-setup-card" aria-labelledby="payrollAccountsTitle">
            <header class="account-management-list-heading">
                <div>
                    <p class="preview-eyebrow">Account configuration</p>
                    <h2 id="payrollAccountsTitle">Payroll setup by account</h2>
                </div>
                <span>Accounts awaiting salary setup</span>
            </header>

            <form class="account-management-filters payroll-setup-filters" method="GET" action="{{ route('admin.organization.index', absolute: false) }}">
                <label class="workspace-filter-search" for="payrollAccountSearch">
                    Search accounts
                    <input id="payrollAccountSearch" type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Name, email, department, position, or group">
                </label>
                <label class="workspace-filter-select" for="payrollAccountRole">
                    Account type
                    <select id="payrollAccountRole" name="role">
                        <option value="" @selected($role === '')>Employees and staff</option>
                        <option value="employee" @selected($role === 'employee')>Employees</option>
                        <option value="staff" @selected($role === 'staff')>Staff</option>
                    </select>
                </label>
                <button class="primary account-management-search" type="submit">Search</button>
                @if ($search !== '' || $role !== '')
                    <a class="secondary account-management-clear" href="{{ route('admin.organization.index', absolute: false) }}">Clear</a>
                @endif
            </form>

            <p class="account-management-summary">
                Showing {{ $accounts->firstItem() ?? 0 }}–{{ $accounts->lastItem() ?? 0 }} of {{ $accounts->total() }} matching accounts
            </p>

            <div class="table-scroll">
                <table class="data-table account-management-table payroll-setup-table">
                    <thead>
                        <tr>
                            <th scope="col">Account</th>
                            <th scope="col">Pay period</th>
                            <th scope="col">Department</th>
                            <th scope="col">Payroll group</th>
                            <th scope="col">Gross pay</th>
                            <th scope="col">Other deductions</th>
                            <th scope="col">PHIC</th>
                            <th scope="col">HDMF</th>
                            <th scope="col">Net pay</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($accounts as $account)
                            <tr>
                                <td>
                                    <div class="account-management-employee">
                                        <strong>{{ $account->name }}</strong>
                                        <span>{{ $account->email }}</span>
                                        <span class="payroll-account-role">{{ ucfirst($account->role) }}</span>
                                        <span>{{ $account->employee_number ?: ucfirst($account->role) . ' account' }}</span>
                                    </div>
                                </td>
                                <td>{{ $payPeriods->get($account->getKey(), 'No scheduled shifts') }}</td>
                                <td>{{ $account->department ?: 'Not assigned' }}</td>
                                <td>{{ $account->payrollGroup?->name ?: 'Not assigned' }}</td>
                                <td>—</td>
                                <td>—</td>
                                <td>—</td>
                                <td>—</td>
                                <td>—</td>
                                <td><span class="payroll-setup-status is-incomplete">Needs setup</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td class="account-management-empty" colspan="10">
                                    @if ($search !== '' || $role !== '')
                                        No accounts awaiting setup match your filters.
                                    @elseif ($pendingPayrollSetupCount === 0)
                                        All accounts have a salary rate or an existing payroll record.
                                    @else
                                        No employee or staff accounts have been created yet.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <datalist id="payrollPositionOptions">
                @foreach ($positions as $position)
                    <option value="{{ $position->name }}"></option>
                @endforeach
            </datalist>

            @if ($accounts->hasPages())
                <nav class="roster-pagination account-management-pagination" aria-label="Payroll account pages">
                    @if ($accounts->onFirstPage())
                        <span class="is-disabled">Previous</span>
                    @else
                        <a href="{{ $accounts->previousPageUrl() }}">Previous</a>
                    @endif
                    @foreach ($accounts->getUrlRange(max(1, $accounts->currentPage() - 2), min($accounts->lastPage(), $accounts->currentPage() + 2)) as $page => $url)
                        @if ($page === $accounts->currentPage())
                            <span class="is-current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                    @if ($accounts->hasMorePages())
                        <a href="{{ $accounts->nextPageUrl() }}">Next</a>
                    @else
                        <span class="is-disabled">Next</span>
                    @endif
                </nav>
            @endif
        </section>

        <dialog
            class="account-password-dialog payroll-setup-dialog"
            id="payrollSetupDialog"
            aria-labelledby="payrollSetupTitle"
            aria-describedby="payrollSetupDescription"
            data-payroll-setup-dialog
            data-open-on-load="{{ $errors->any() && old('user_id') ? 'true' : 'false' }}"
        >
            <form
                class="account-password-form payroll-setup-form"
                method="POST"
                data-payroll-setup-form
                data-update-url-template="{{ route('admin.payroll-setup.accounts.update', ['account' => 'ACCOUNT_ID_PLACEHOLDER'], absolute: false) }}"
            >
                @csrf
                @method('PATCH')
                <header class="account-password-heading">
                    <div>
                        <p class="account-management-eyebrow">Payroll setup</p>
                        <h2 id="payrollSetupTitle">Edit account setup</h2>
                    </div>
                    <button class="account-password-close" type="button" data-close-payroll-setup aria-label="Close dialog">&times;</button>
                </header>
                <p class="account-password-description payroll-setup-full" id="payrollSetupDescription">
                    Update setup and save a payroll record for <strong data-selected-account-name>the selected account</strong>. It will appear in the Payroll Records workspace.
                </p>
                @if ($errors->any())
                    <div class="account-management-error payroll-setup-modal-errors payroll-setup-full" role="alert">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="payroll-setup-section-heading">Account setup</div>
                <label class="account-password-field payroll-setup-full payroll-setup-select">
                    <span>Department</span>
                    <select data-department-filter>
                        <option value="">All departments</option>
                        @foreach ($accountDepartments as $accountDepartment)
                            <option value="{{ $accountDepartment }}">{{ $accountDepartment }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="account-password-field payroll-setup-full payroll-setup-select">
                    <span>Employee or staff account</span>
                    <select name="user_id" required>
                        <option value="">Select an employee or staff account</option>
                        @foreach ($accountOptions as $accountOption)
                            <option
                                value="{{ $accountOption->getKey() }}"
                                data-account-name="{{ $accountOption->name }}"
                                data-department="{{ trim((string) $accountOption->department) }}"
                                data-position="{{ $accountOption->positionTitle() }}"
                                data-salary-rate="{{ $accountOption->salary_rate }}"
                                data-salary-rate-basis="{{ $accountOption->salary_rate_basis ?: 'monthly' }}"
                                @selected((string) old('user_id') === (string) $accountOption->getKey())
                            >{{ $accountOption->name }} — {{ ucfirst($accountOption->role) }}{{ $accountOption->employee_number ? ' · ' . $accountOption->employee_number : '' }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="account-password-field payroll-setup-full">
                    <span>Position / job title</span>
                    <input
                        type="text"
                        name="position"
                        list="payrollPositionOptions"
                        value="{{ old('position') }}"
                        maxlength="255"
                        autocomplete="organization-title"
                    >
                </label>
                <label class="account-password-field payroll-setup-full">
                    <span>Salary rate (PHP)</span>
                    <input
                        type="number"
                        name="salary_rate"
                        min="0.01"
                        max="9999999999.99"
                        step="0.01"
                        value="{{ old('salary_rate') }}"
                        inputmode="decimal"
                        required
                    >
                    <small class="payroll-setup-basis">Rate basis: <strong data-payroll-setup-rate-basis>Monthly</strong></small>
                </label>

                <div class="payroll-setup-section-heading">Payroll record</div>
                <p class="payroll-setup-date-hint payroll-setup-full">The pay period is based on the selected account's scheduled shifts in Shift Management.</p>
                <label class="account-password-field">
                    <span>Gross pay (PHP)</span>
                    <input type="number" name="basic_pay" min="0" max="9999999999.99" step="0.01" value="{{ old('basic_pay') }}" inputmode="decimal" required>
                </label>
                <label class="account-password-field">
                    <span>Other deductions (PHP)</span>
                    <input type="number" name="deductions" min="0" max="9999999999.99" step="0.01" value="{{ old('deductions', '0.00') }}" inputmode="decimal" required>
                </label>
                <label class="account-password-field">
                    <span>PHIC (PHP)</span>
                    <input type="number" name="phic" min="0" max="9999999999.99" step="0.01" value="{{ old('phic', '0.00') }}" inputmode="decimal" required>
                </label>
                <label class="account-password-field">
                    <span>HDMF (PHP)</span>
                    <input type="number" name="hdmf" min="0" max="9999999999.99" step="0.01" value="{{ old('hdmf', '0.00') }}" inputmode="decimal" required>
                </label>
                <label class="account-password-field payroll-setup-full payroll-setup-select">
                    <span>Status</span>
                    <select name="status" required>
                        <option value="Draft" @selected(old('status', 'Draft') === 'Draft')>Draft</option>
                        <option value="Paid" @selected(old('status') === 'Paid')>Paid</option>
                    </select>
                </label>
                <footer class="account-password-actions payroll-setup-full">
                    <button class="secondary" type="button" data-close-payroll-setup>Cancel</button>
                    <button class="primary" type="submit">Save setup and record</button>
                </footer>
            </form>
        </dialog>

    </main>
</div>
</body>
</html>
