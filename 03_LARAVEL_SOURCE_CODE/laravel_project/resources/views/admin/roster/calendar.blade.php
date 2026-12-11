<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PeopleSphere - Shift Management</title>
    <link rel="stylesheet" href="{{ asset('css/peoplesphere.css') }}">
    <script src="{{ asset('js/profile-menu.js') }}" defer></script>
</head>
<body class="admin-shift-calendar-page">
<div class="app">
    @include('partials.people-sidebar', [
        'workspaceBaseUrl' => $workspaceBaseUrl,
        'workspaceDepartment' => $workspaceDepartment,
        'activeSection' => $activeSection,
    ])

    <main class="main">
        <header class="topbar roster-calendar-topbar">
            <div>
                <h1>Shift Management</h1>
                <p class="subtitle">View department work assignments by month, week, day, or list.</p>
            </div>
            <a class="primary roster-calendar-assign" href="{{ route('admin.roster.manage') }}">Assign a shift</a>
        </header>

        <section class="employee-form-card roster-calendar-card" aria-label="Main employee roster">
            <nav class="roster-calendar-tabs" aria-label="Shift schedule">
                <span class="roster-calendar-tab is-active" aria-current="page">Shift schedule</span>
            </nav>

            <form class="roster-filter-toolbar" method="GET" action="{{ route('admin.roster.calendar') }}">
                <input type="hidden" name="view" value="{{ $viewMode }}">
                <input type="hidden" name="date" value="{{ $selectedDate->toDateString() }}">
                <label class="roster-filter-search">
                    <img src="{{ asset('assets/icons/search.svg') }}" alt="">
                    <input type="search" name="search" value="{{ $search }}" placeholder="Search by name or employee no." aria-label="Search by employee name or number">
                </label>
                <label class="roster-filter-field" for="department">
                    <span>Department</span>
                    <select id="department" name="department" onchange="this.form.submit()">
                        <option value="">All departments</option>
                        @foreach ($departments as $departmentOption)
                            <option value="{{ $departmentOption }}" @selected($department === $departmentOption)>{{ $departmentOption }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="roster-filter-field" for="sort">
                    <span>Sort by</span>
                    <select id="sort" name="sort" onchange="this.form.submit()">
                        <option value="name_asc" @selected($sort === 'name_asc')>Name (A–Z)</option>
                        <option value="name_desc" @selected($sort === 'name_desc')>Name (Z–A)</option>
                        <option value="department" @selected($sort === 'department')>Department</option>
                    </select>
                </label>
                <div class="roster-filter-actions">
                    <button class="roster-filter-submit" type="submit">Search</button>
                    @if ($search !== '' || $department !== '' || $sort !== 'name_asc')
                        <a class="secondary roster-filter-clear" href="{{ route('admin.roster.calendar', ['view' => $viewMode, 'date' => $selectedDate->toDateString()]) }}">Clear</a>
                    @endif
                </div>
            </form>

            <div class="roster-calendar-toolbar">
                <div class="roster-calendar-navigation">
                    <a class="secondary" href="{{ route('admin.roster.calendar', array_merge(['view' => $viewMode, 'date' => $previousDate], $filterQuery)) }}" aria-label="Previous period">&larr;</a>
                    <a class="secondary" href="{{ route('admin.roster.calendar', array_merge(['view' => $viewMode, 'date' => $nextDate], $filterQuery)) }}" aria-label="Next period">&rarr;</a>
                    <a class="secondary roster-today-link" href="{{ route('admin.roster.calendar', array_merge(['view' => $viewMode, 'date' => $today], $filterQuery)) }}">Today</a>
                </div>
                <h2>{{ $periodTitle }}</h2>
                <nav class="roster-view-switcher" aria-label="Calendar view">
                    @foreach (['month' => 'Month', 'week' => 'Week', 'day' => 'Day', 'list' => 'List'] as $mode => $label)
                        <a class="{{ $viewMode === $mode ? 'is-active' : '' }}" href="{{ route('admin.roster.calendar', array_merge(['view' => $mode, 'date' => $selectedDate->toDateString()], $filterQuery)) }}" @if ($viewMode === $mode) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>

            <div class="roster-calendar-summary">
                <strong>{{ $employees->count() }} {{ \Illuminate\Support\Str::plural('employee', $employees->count()) }}</strong>
                <span>{{ $shiftCount }} assigned shifts in this view</span>
            </div>

            @if ($viewMode === 'month')
                <p class="roster-calendar-scroll-hint">Swipe or scroll horizontally to see all calendar days.</p>
                <div class="roster-month-calendar" aria-label="Monthly employee roster">
                    <div class="roster-month-weekdays" aria-hidden="true">
                        @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                            <span>{{ $weekday }}</span>
                        @endforeach
                    </div>
                    <div class="roster-month-grid">
                        @foreach ($days as $day)
                            @php($dayShifts = $shiftsByDate->get($day->toDateString(), collect()))
                            <section class="roster-month-day {{ $day->format('Y-m') !== $currentMonth ? 'is-outside-month' : '' }} {{ $day->toDateString() === $today ? 'is-today' : '' }}" aria-label="{{ $day->format('l, F j, Y') }}">
                                <header class="roster-month-day-heading">
                                    <span>{{ $day->format('j') }}</span>
                                    @if ($day->toDateString() === $today)
                                        <small>Today</small>
                                    @endif
                                </header>
                                <div class="roster-month-day-shifts">
                                    @foreach ($dayShifts->take(3) as $shift)
                                        <article class="roster-month-shift">
                                            <span>{{ $shift->user->name }}</span>
                                            <small>{{ $shift->work }}</small>
                                            <time>{{ $shift->formattedSchedule() }}</time>
                                        </article>
                                    @endforeach
                                    @if ($dayShifts->count() > 3)
                                        <a class="roster-month-more" href="{{ route('admin.roster.calendar', array_merge(['view' => 'day', 'date' => $day->toDateString()], $filterQuery)) }}">+{{ $dayShifts->count() - 3 }} more</a>
                                    @endif
                                </div>
                            </section>
                        @endforeach
                    </div>
                </div>
            @elseif ($viewMode === 'week')
                <p class="roster-calendar-scroll-hint">Swipe or scroll horizontally to see all seven days.</p>
                <div class="roster-weekly-scroll">
                    <table class="roster-weekly-table" aria-label="Employee roster for the selected week">
                        <thead>
                            <tr>
                                <th class="roster-weekly-employee-heading" scope="col">Employee</th>
                                @foreach ($days as $day)
                                    <th class="{{ $day->toDateString() === $today ? 'is-today' : '' }}" scope="col">
                                        <span>{{ $day->format('D') }}</span>
                                        <strong>{{ $day->format('M j') }}</strong>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($employees as $employee)
                                @php($employeeShifts = $shiftsByEmployeeAndDate->get($employee->id, collect()))
                                <tr>
                                    <th scope="row">
                                        <strong>{{ $employee->name }}</strong>
                                        <small>{{ $employee->employee_number ?: 'No ID' }} · {{ $employee->department ?: 'Department not assigned' }}</small>
                                    </th>
                                    @foreach ($days as $day)
                                        @php($dayShifts = $employeeShifts->get($day->toDateString(), collect()))
                                        <td class="{{ $day->toDateString() === $today ? 'is-today' : '' }}">
                                            @if ($dayShifts->isEmpty())
                                                <span class="roster-weekly-empty" aria-label="No shift assigned">—</span>
                                            @else
                                                <div class="roster-weekly-shifts">
                                                    @foreach ($dayShifts as $shift)
                                                        <article class="roster-weekly-shift">
                                                            <strong>{{ $shift->work }}</strong>
                                                            <time>{{ $shift->formattedSchedule() }}</time>
                                                            @if ($shift->notes)
                                                                <small>{{ $shift->notes }}</small>
                                                            @endif
                                                        </article>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td class="roster-weekly-no-employees" colspan="8">No employees are available for the weekly roster.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="roster-agenda-list">
                    @foreach ($days as $day)
                        @php($dayShifts = $shiftsByDate->get($day->toDateString(), collect()))
                        <section class="roster-agenda-day" aria-label="{{ $day->format('l, F j, Y') }}">
                            <header>
                                <h3>{{ $day->format('l, F j, Y') }}</h3>
                                <span>{{ $dayShifts->count() }} {{ \Illuminate\Support\Str::plural('shift', $dayShifts->count()) }}</span>
                            </header>
                            @if ($dayShifts->isEmpty())
                                <p class="roster-agenda-empty">No shifts scheduled.</p>
                            @else
                                <div class="roster-table-wrap">
                                    <table class="roster-agenda-table">
                                        <thead>
                                            <tr>
                                                <th scope="col">Employee</th>
                                                <th scope="col">Department</th>
                                                <th scope="col">Work / task</th>
                                                <th scope="col">Hours</th>
                                                <th scope="col">Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($dayShifts as $shift)
                                                <tr>
                                                    <td><strong>{{ $shift->user->name }}</strong><small>{{ $shift->user->employee_number ?: 'No ID' }}</small></td>
                                                    <td>{{ $shift->user->department ?: 'Department not assigned' }}</td>
                                                    <td>{{ $shift->work }}</td>
                                                    <td>{{ $shift->formattedSchedule() }}</td>
                                                    <td>{{ $shift->notes ?: '—' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </section>
                    @endforeach
                </div>
            @endif
        </section>
    </main>
</div>
</body>
</html>
