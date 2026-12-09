<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PeopleSphere - Roster / Shifts</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}">
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
</head>
<body>
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => route('dashboard', absolute: false),
        'activeSection' => 'roster',
    ])

    <main class="main">
        <header class="topbar">
            <div>
                <h1>Manage shifts</h1>
                <p class="subtitle">Assign, edit, and remove employee shifts.</p>
            </div>
            <a class="secondary employee-profile-edit" href="{{ route('admin.roster.index') }}">Back to calendar</a>
        </header>

        @if (session('status'))
            <p class="roster-status" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="roster-error-summary" role="alert">
                <p>Please review the roster details and try again.</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="roster-workspace">
            <section class="employee-form-card roster-assignment-card" aria-labelledby="assignShiftTitle">
                <h2 id="assignShiftTitle">Assign a shift</h2>
                <p class="account-description">Select an employee, date, and shift hours. Shifts for the same employee cannot overlap.</p>
                <form class="roster-form" method="POST" action="{{ route('admin.roster.store') }}">
                    @csrf
                    <div class="roster-form-grid">
                        <div class="employee-field">
                            <label for="user_id">Employee <span>*</span></label>
                            <select id="user_id" name="user_id" required>
                                <option value="">Select employee</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}" @selected((string) old('user_id') === (string) $employee->id)>
                                        {{ $employee->name }} · {{ $employee->employee_number ?: 'No ID' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('user_id') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="employee-field">
                            <label for="shift_date">Shift date <span>*</span></label>
                            <input id="shift_date" name="shift_date" type="date" min="{{ now('Asia/Manila')->toDateString() }}" value="{{ old('shift_date') }}" required>
                            @error('shift_date') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="employee-field">
                            <label for="start_time">Start time (AM/PM) <span>*</span></label>
                            <input id="start_time" name="start_time" type="text" inputmode="text" placeholder="08:00 AM" pattern="(0[1-9]|1[0-2]):[0-5][0-9] ([Aa][Mm]|[Pp][Mm])" title="Use 12-hour time, such as 08:00 AM or 01:00 PM." value="{{ old('start_time') }}" required>
                            @error('start_time') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="employee-field">
                            <label for="end_time">End time (AM/PM) <span>*</span></label>
                            <input id="end_time" name="end_time" type="text" inputmode="text" placeholder="04:00 PM" pattern="(0[1-9]|1[0-2]):[0-5][0-9] ([Aa][Mm]|[Pp][Mm])" title="Use 12-hour time, such as 08:00 AM or 01:00 PM." value="{{ old('end_time') }}" required>
                            @error('end_time') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="employee-field roster-notes-field">
                            <label for="notes">Notes</label>
                            <input id="notes" name="notes" type="text" value="{{ old('notes') }}" maxlength="500" placeholder="Optional shift details">
                            @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="employee-form-actions">
                        <button class="employee-save primary" type="submit">Assign shift</button>
                    </div>
                </form>
            </section>

            <section class="employee-form-card" aria-labelledby="upcomingRosterTitle">
                <div class="roster-list-heading">
                    <div>
                        <h2 id="upcomingRosterTitle">Upcoming roster</h2>
                        <p class="account-description">Employees can view their assigned shifts in Roster / Shifts.</p>
                    </div>
                    <span class="roster-count">{{ $shifts->count() }} {{ \Illuminate\Support\Str::plural('shift', $shifts->count()) }}</span>
                </div>

                @if ($shifts->isEmpty())
                    <div class="employee-portal-empty">
                        <strong>No upcoming shifts</strong>
                        <p>Assigned shifts will appear here.</p>
                    </div>
                @else
                    <div class="roster-table-wrap">
                        <table class="roster-table">
                            <thead>
                                <tr>
                                    <th scope="col">Employee</th>
                                    <th scope="col">Department</th>
                                    <th scope="col">Date</th>
                                    <th scope="col">Hours</th>
                                    <th scope="col">Notes</th>
                                    <th scope="col">Manage</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($shifts as $shift)
                                    <tr>
                                        <td>
                                            <strong>{{ $shift->user->name }}</strong>
                                            <small>{{ $shift->user->employee_number ?: 'No ID' }}</small>
                                        </td>
                                        <td>{{ $shift->user->department ?: 'Not assigned' }}</td>
                                        <td>{{ $shift->shift_date->format('M j, Y') }}</td>
                                        <td>{{ \Illuminate\Support\Carbon::parse($shift->start_time)->format('g:i A') }} – {{ \Illuminate\Support\Carbon::parse($shift->end_time)->format('g:i A') }}</td>
                                        <td>{{ $shift->notes ?: '—' }}</td>
                                        <td>
                                            <details class="roster-edit">
                                                <summary>Edit</summary>
                                                <form class="roster-edit-form" method="POST" action="{{ route('admin.roster.update', $shift) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label>
                                                        Employee
                                                        <select name="user_id" required>
                                                            @foreach ($employees as $employee)
                                                                <option value="{{ $employee->id }}" @selected($employee->id === $shift->user_id)>
                                                                    {{ $employee->name }} · {{ $employee->employee_number ?: 'No ID' }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </label>
                                                    <label>
                                                        Date
                                                        <input name="shift_date" type="date" min="{{ now('Asia/Manila')->toDateString() }}" value="{{ $shift->shift_date->toDateString() }}" required>
                                                    </label>
                                                    <div class="roster-edit-hours">
                                                        <label>Start<input name="start_time" type="text" inputmode="text" placeholder="08:00 AM" pattern="(0[1-9]|1[0-2]):[0-5][0-9] ([Aa][Mm]|[Pp][Mm])" title="Use 12-hour time, such as 08:00 AM or 01:00 PM." value="{{ \Illuminate\Support\Carbon::parse($shift->start_time)->format('h:i A') }}" required></label>
                                                        <label>End<input name="end_time" type="text" inputmode="text" placeholder="04:00 PM" pattern="(0[1-9]|1[0-2]):[0-5][0-9] ([Aa][Mm]|[Pp][Mm])" title="Use 12-hour time, such as 08:00 AM or 01:00 PM." value="{{ \Illuminate\Support\Carbon::parse($shift->end_time)->format('h:i A') }}" required></label>
                                                    </div>
                                                    <label>
                                                        Notes
                                                        <input name="notes" type="text" value="{{ $shift->notes }}" maxlength="500">
                                                    </label>
                                                    <button class="secondary roster-save-edit" type="submit">Save changes</button>
                                                </form>
                                            </details>
                                            <form class="roster-delete-form" method="POST" action="{{ route('admin.roster.destroy', $shift) }}" onsubmit="return confirm('Remove this shift from the roster?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="roster-delete-button" type="submit">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </main>
</div>
</body>
</html>
