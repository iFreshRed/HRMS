<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PeopleSphere - Add employee</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}">
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
</head>
<body>
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => route('dashboard', absolute: false),
        'activeSection' => $accountManagement ? 'account-management' : 'employees',
        'workspaceDepartment' => $workspaceDepartment,
    ])

    <main class="main employee-form-workspace">
        <header class="topbar">
            <div>
                <a class="page-back-link" href="{{ $accountManagement ? route('admin.account-management.index', absolute: false) : route('dashboard', absolute: false).'#employees' }}">&larr; Back to {{ $accountManagement ? 'account management' : 'employees' }}</a>
                <h1>Add employee</h1>
                <p class="subtitle">Create an employee account for them to sign in.</p>
            </div>
        </header>

        <section class="employee-form-card" aria-label="New employee account">
            <form class="employee-form" method="POST" action="{{ $accountManagement ? route('admin.account-management.employees.store') : route('admin.employees.store') }}">
                @csrf
                <div class="employee-form-grid">
                    <div class="employee-field">
                        <label for="firstName">First name <span>*</span></label>
                        <input id="firstName" name="firstName" type="text" value="{{ old('firstName') }}" placeholder="Enter first name" autocomplete="given-name" maxlength="120" required>
                        @error('firstName') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="lastName">Last name <span>*</span></label>
                        <input id="lastName" name="lastName" type="text" value="{{ old('lastName') }}" placeholder="Enter last name" autocomplete="family-name" maxlength="120" required>
                        @error('lastName') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="middleName">Middle name</label>
                        <input id="middleName" name="middleName" type="text" value="{{ old('middleName') }}" placeholder="Enter middle name" autocomplete="additional-name" maxlength="120">
                        @error('middleName') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="email">Email <span>*</span></label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="name@company.com" autocomplete="email" maxlength="255" required>
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="employeeNo">Employee ID <span>*</span></label>
                        <input id="employeeNo" name="employeeNo" type="text" value="{{ old('employeeNo') }}" placeholder="EMP-0033" autocomplete="off" maxlength="32" required>
                        @error('employeeNo') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="department">Department <span>*</span></label>
                        <select class="employee-select" id="department" name="department" required>
                            <option value="" disabled @selected(! in_array(old('department'), $departments->all(), true))>Select department</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department }}" @selected(old('department') === $department)>{{ $department }}</option>
                            @endforeach
                        </select>
                        @error('department') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="position_id">Position</label>
                        <select class="employee-select" id="position_id" name="position_id">
                            <option value="">Team member (default)</option>
                            @foreach ($positions as $position)
                                <option value="{{ $position->id }}" @selected((string) old('position_id') === (string) $position->id)>{{ $position->name }}</option>
                            @endforeach
                        </select>
                        @error('position_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="payroll_group_id">Payroll group</label>
                        <select class="employee-select" id="payroll_group_id" name="payroll_group_id">
                            <option value="">Select payroll group</option>
                            @foreach ($payrollGroups as $payrollGroup)
                                <option value="{{ $payrollGroup->id }}" @selected((string) old('payroll_group_id') === (string) $payrollGroup->id)>{{ $payrollGroup->name }}</option>
                            @endforeach
                        </select>
                        @error('payroll_group_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="hire_date">Hire date</label>
                        <input id="hire_date" type="date" value="{{ now('Asia/Manila')->toDateString() }}" readonly aria-describedby="hireDateHelp">
                        <small id="hireDateHelp" class="account-photo-help">Automatically set to today's date when the account is created.</small>
                    </div>
                    <div class="employee-field">
                        <label for="contact_number">Contact number</label>
                        <input id="contact_number" name="contact_number" type="tel" value="{{ old('contact_number') }}" maxlength="40" autocomplete="tel">
                        @error('contact_number') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="gender">Gender</label>
                        <select class="employee-select" id="gender" name="gender">
                            <option value="">Select gender</option>
                            @foreach (['Female', 'Male', 'Other', 'Prefer not to say'] as $gender)
                                <option value="{{ $gender }}" @selected(old('gender') === $gender)>{{ $gender }}</option>
                            @endforeach
                        </select>
                        @error('gender') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="2" maxlength="2000" placeholder="Enter home address">{{ old('address') }}</textarea>
                        @error('address') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="password">Temporary password <span>*</span></label>
                        <input id="password" name="password" type="password" placeholder="At least 4 characters" minlength="4" autocomplete="new-password" required>
                        <small class="account-photo-help">The employee can change it after signing in.</small>
                        @error('password') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="employee-field">
                        <label for="password_confirmation">Confirm password <span>*</span></label>
                        <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Re-enter the password" minlength="4" autocomplete="new-password" required>
                        @error('password_confirmation') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="employee-form-actions">
                    <a class="employee-cancel employee-cancel-link secondary" href="{{ $accountManagement ? route('admin.account-management.index', absolute: false) : route('dashboard', absolute: false).'#employees' }}">Cancel</a>
                    <button class="employee-save employee-account-submit primary" type="submit">Create employee account</button>
                </div>
            </form>
        </section>
    </main>
</div>
</body>
</html>
