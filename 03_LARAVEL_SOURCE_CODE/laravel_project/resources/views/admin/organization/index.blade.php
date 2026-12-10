<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Organization setup - PeopleSphere</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}?v={{ hash_file('sha256', public_path('css/peoplesphere.css')) }}">
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
</head>
<body class="admin-organization-page">
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => route('dashboard', absolute: false),
        'activeSection' => 'organization',
    ])

    <main class="main">
        <header class="topbar">
            <div>
                <p class="preview-eyebrow">Admin settings</p>
                <h1>Organization setup</h1>
                <p class="subtitle">Manage positions, employee payroll groups, and company holidays.</p>
            </div>
            <a class="secondary" href="{{ route('dashboard', absolute: false) }}">Back to dashboard</a>
        </header>

        @if (session('status'))
            <p class="account-alert" role="status">{{ session('status') }}</p>
        @endif

        <div class="admin-organization-grid">
            <section class="admin-master-data-card" aria-labelledby="positionsTitle">
                <header class="admin-master-data-heading">
                    <div><p class="preview-eyebrow">Employee roles</p><h2 id="positionsTitle">Positions</h2></div>
                    <span>{{ $positions->count() }} total</span>
                </header>
                <form class="admin-master-data-add" method="POST" action="{{ route('admin.positions.store') }}">
                    @csrf
                    <label for="newPosition">Position name</label>
                    <div><input id="newPosition" name="name" type="text" value="{{ old('name') }}" maxlength="255" required><button class="primary" type="submit">Add position</button></div>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </form>
                <div class="admin-master-data-list">
                    @forelse ($positions as $position)
                        <article class="admin-master-data-row">
                            <form method="POST" action="{{ route('admin.positions.update', $position, absolute: false) }}">
                                @csrf
                                @method('PATCH')
                                <label class="sr-only" for="position-{{ $position->id }}">Position name</label>
                                <input id="position-{{ $position->id }}" name="name" type="text" value="{{ $position->name }}" maxlength="255" required>
                                <span class="admin-master-data-count">{{ $position->users_count }} assigned</span>
                                <button class="secondary" type="submit">Save</button>
                            </form>
                            <form method="POST" action="{{ route('admin.positions.destroy', $position, absolute: false) }}" onsubmit="return confirm('Delete this position? Assigned employees will lose this position.')">
                                @csrf
                                @method('DELETE')
                                <button class="secondary danger" type="submit">Delete</button>
                            </form>
                        </article>
                    @empty
                        <p class="admin-master-data-empty">No positions yet. Add one above.</p>
                    @endforelse
                </div>
            </section>

            <section class="admin-master-data-card" aria-labelledby="payrollGroupsTitle">
                <header class="admin-master-data-heading">
                    <div><p class="preview-eyebrow">Employment category</p><h2 id="payrollGroupsTitle">Payroll groups</h2></div>
                    <span>{{ $payrollGroups->count() }} total</span>
                </header>
                <form class="admin-master-data-add" method="POST" action="{{ route('admin.payroll-groups.store') }}">
                    @csrf
                    <label for="newPayrollGroup">Group name</label>
                    <div><input id="newPayrollGroup" name="name" type="text" value="{{ old('name') }}" maxlength="80" placeholder="e.g. Regular" required><button class="primary" type="submit">Add group</button></div>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </form>
                <div class="admin-master-data-list">
                    @forelse ($payrollGroups as $payrollGroup)
                        <article class="admin-master-data-row">
                            <form method="POST" action="{{ route('admin.payroll-groups.update', $payrollGroup, absolute: false) }}">
                                @csrf
                                @method('PATCH')
                                <label class="sr-only" for="payroll-group-{{ $payrollGroup->id }}">Payroll group name</label>
                                <input id="payroll-group-{{ $payrollGroup->id }}" name="name" type="text" value="{{ $payrollGroup->name }}" maxlength="80" required>
                                <span class="admin-master-data-count">{{ $payrollGroup->users_count }} assigned</span>
                                <button class="secondary" type="submit">Save</button>
                            </form>
                            <form method="POST" action="{{ route('admin.payroll-groups.destroy', $payrollGroup, absolute: false) }}" onsubmit="return confirm('Delete this payroll group? Employees assigned to it will be unassigned.')">
                                @csrf
                                @method('DELETE')
                                <button class="secondary danger" type="submit">Delete</button>
                            </form>
                        </article>
                    @empty
                        <p class="admin-master-data-empty">No payroll groups yet. Add one above.</p>
                    @endforelse
                </div>
            </section>

            <section class="admin-master-data-card admin-holidays-card" aria-labelledby="companyHolidaysTitle">
                <header class="admin-master-data-heading">
                    <div><p class="preview-eyebrow">Employee calendars</p><h2 id="companyHolidaysTitle">Company holidays</h2></div>
                    <span>{{ $companyHolidays->count() }} total</span>
                </header>
                <form class="admin-master-data-add admin-holiday-add" method="POST" action="{{ route('admin.company-holidays.store') }}">
                    @csrf
                    <label>Name<input name="name" type="text" value="{{ old('name') }}" maxlength="160" required></label>
                    <label>Date<input name="holiday_date" type="date" value="{{ old('holiday_date') }}" required></label>
                    <label>Type<select name="type" required><option value="Regular">Regular</option><option value="Special">Special</option></select></label>
                    <button class="primary" type="submit">Add holiday</button>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    @error('holiday_date') <p class="field-error">{{ $message }}</p> @enderror
                    @error('type') <p class="field-error">{{ $message }}</p> @enderror
                </form>
                <div class="admin-master-data-list">
                    @forelse ($companyHolidays as $companyHoliday)
                        <article class="admin-holiday-row">
                            <form method="POST" action="{{ route('admin.company-holidays.update', $companyHoliday, absolute: false) }}">
                                @csrf
                                @method('PATCH')
                                <label>Name<input name="name" type="text" value="{{ $companyHoliday->name }}" maxlength="160" required></label>
                                <label>Date<input name="holiday_date" type="date" value="{{ $companyHoliday->holiday_date->toDateString() }}" required></label>
                                <label>Type<select name="type" required><option value="Regular" @selected($companyHoliday->type === 'Regular')>Regular</option><option value="Special" @selected($companyHoliday->type === 'Special')>Special</option></select></label>
                                <button class="secondary" type="submit">Save</button>
                            </form>
                            <form method="POST" action="{{ route('admin.company-holidays.destroy', $companyHoliday, absolute: false) }}" onsubmit="return confirm('Delete this company holiday?')">
                                @csrf
                                @method('DELETE')
                                <button class="secondary danger" type="submit">Delete</button>
                            </form>
                        </article>
                    @empty
                        <p class="admin-master-data-empty">No company holidays have been added.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </main>
</div>
</body>
</html>
