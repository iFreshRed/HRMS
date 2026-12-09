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
        'activeSection' => 'employees',
    ])

    <main class="main employee-form-workspace">
        <header class="topbar">
            <div>
                <a class="page-back-link" href="{{ route('dashboard', absolute: false) }}#employees">&larr; Back to employees</a>
                <h1>Add employee</h1>
                <p class="subtitle">Create an employee account for them to sign in.</p>
            </div>
        </header>

        <section class="employee-form-card" aria-label="New employee account">
            <form class="employee-form" method="POST" action="{{ route('admin.employees.store') }}">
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
                        <select id="department" name="department" required>
                            <option value="" disabled @selected(! in_array(old('department'), $departments, true))>Select department</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department }}" @selected(old('department') === $department)>{{ $department }}</option>
                            @endforeach
                        </select>
                        @error('department') <p class="field-error">{{ $message }}</p> @enderror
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
                    <a class="employee-cancel employee-cancel-link secondary" href="{{ route('dashboard', absolute: false) }}#employees">Cancel</a>
                    <button class="employee-save employee-account-submit primary" type="submit">Create employee account</button>
                </div>
            </form>
        </section>
    </main>
</div>
</body>
</html>
