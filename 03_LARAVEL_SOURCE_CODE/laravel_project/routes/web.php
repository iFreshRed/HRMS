<?php

use App\Http\Controllers\AdminEmployeeController;
use App\Http\Controllers\AdminLeaveRequestController;
use App\Http\Controllers\AdminRosterController;
use App\Http\Controllers\EmployeeLeaveRequestController;
use App\Http\Controllers\ProfileController;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->role === 'employee'
        ? redirect()->route('employee.workspace')
        : redirect()->route('dashboard');
})->name('home');

Route::get('/dashboard', function () {
    abort_unless(auth()->user()->role === 'admin', 403);

    $employeeAccounts = User::query()
        ->where('role', 'employee')
        ->orderBy('name')
        ->get(['id', 'name', 'email', 'employee_number', 'department'])
        ->toArray();

    $leaveRequests = LeaveRequest::query()
        ->where('status', '!=', 'Draft')
        ->with('user:id,name,department')
        ->latest()
        ->get()
        ->map(static fn (LeaveRequest $leaveRequest): array => [
            'id' => $leaveRequest->id,
            'employeeId' => $leaveRequest->getAttribute('user_id'),
            'name' => $leaveRequest->user->name,
            'department' => $leaveRequest->user->department,
            'type' => $leaveRequest->leave_type,
            'startDate' => $leaveRequest->start_date->format('M j, Y'),
            'endDate' => $leaveRequest->end_date->format('M j, Y'),
            'days' => $leaveRequest->days_requested,
            'status' => $leaveRequest->status,
            'reason' => $leaveRequest->reason,
        ]);

    return view('welcome', compact('employeeAccounts', 'leaveRequests'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/employee', function () {
    abort_unless(auth()->user()->role === 'employee', 403);

    $user = auth()->user();
    $today = Carbon::today('Asia/Manila');
    $easterSunday = static function (int $year): Carbon {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $dateOffset = $h + $l - 7 * $m + 114;

        return Carbon::create($year, intdiv($dateOffset, 31), $dateOffset % 31 + 1, 0, 0, 0, 'Asia/Manila');
    };
    $holidayDate = static function (array $holiday, int $year) use ($easterSunday): Carbon {
        if (($holiday['rule'] ?? null) === 'last_monday_august') {
            $date = Carbon::create($year, 8, 31, 0, 0, 0, 'Asia/Manila');

            while ($date->dayOfWeek !== Carbon::MONDAY) {
                $date->subDay();
            }

            return $date;
        }

        if (($holiday['rule'] ?? null) === 'maundy_thursday') {
            return $easterSunday($year)->subDays(3);
        }

        if (($holiday['rule'] ?? null) === 'good_friday') {
            return $easterSunday($year)->subDays(2);
        }

        return Carbon::create($year, $holiday['month'], $holiday['day'], 0, 0, 0, 'Asia/Manila');
    };

    $holidayOccurrences = collect(config('holidays.philippines', []))
        ->map(function (array $holiday) use ($today, $holidayDate): array {
            $date = $holidayDate($holiday, $today->year);

            if ($date->lt($today)) {
                $date = $holidayDate($holiday, $today->year + 1);
            }

            return [
                'name' => $holiday['name'],
                'date' => $date->toDateString(),
                'display_date' => $date->format('M j'),
            ];
        })
        ->sortBy('date')
        ->values();
    $upcomingHolidays = $holidayOccurrences->take(5)->values();

    $birthdayDates = [];
    for ($dayOffset = 0; $dayOffset <= 365; $dayOffset++) {
        $date = $today->copy()->addDays($dayOffset);
        $monthAndDay = $date->format('m-d');

        if (! array_key_exists($monthAndDay, $birthdayDates)) {
            $birthdayDates[$monthAndDay] = $date;
        }
    }

    $birthdayOccurrences = User::query()
        ->where('role', 'employee')
        ->where('id', '!=', $user->id)
        ->whereNotNull('date_of_birth')
        ->get(['id', 'name', 'date_of_birth'])
        ->map(function (User $coworker) use ($birthdayDates): ?array {
            $birthday = $birthdayDates[$coworker->date_of_birth->format('m-d')] ?? null;

            if (! $birthday) {
                return null;
            }

            return [
                'name' => $coworker->name,
                'date' => $birthday->toDateString(),
                'display_date' => $coworker->date_of_birth->format('M j'),
                'tooltip_date' => $coworker->date_of_birth->format('F j'),
            ];
        })
        ->filter()
        ->sortBy('date')
        ->values();
    $upcomingBirthdays = $birthdayOccurrences->take(5)->values();

    return view('employee.workspace', [
        'leaveRequests' => $user->leaveRequests()->latest()->get(),
        'shifts' => $user->shifts()
            ->whereDate('shift_date', '>=', $today->toDateString())
            ->orderBy('shift_date')
            ->orderBy('start_time')
            ->get(),
        'upcomingHolidays' => $upcomingHolidays,
        'upcomingBirthdays' => $upcomingBirthdays,
        'calendarEvents' => [
            'holidays' => $holidayOccurrences->pluck('date')->all(),
            'birthdays' => $birthdayOccurrences->pluck('date')->all(),
        ],
    ]);
})->middleware('auth')->name('employee.workspace');

Route::middleware('auth')->group(function () {
    Route::get('/admin/roster', [AdminRosterController::class, 'calendar'])
        ->name('admin.roster.index');
    Route::get('/admin/roster/manage', [AdminRosterController::class, 'index'])
        ->name('admin.roster.manage');
    Route::get('/admin/roster/calendar', [AdminRosterController::class, 'calendar'])
        ->name('admin.roster.calendar');
    Route::post('/admin/roster', [AdminRosterController::class, 'store'])
        ->name('admin.roster.store');
    Route::patch('/admin/roster/{shift}', [AdminRosterController::class, 'update'])
        ->name('admin.roster.update');
    Route::delete('/admin/roster/{shift}', [AdminRosterController::class, 'destroy'])
        ->name('admin.roster.destroy');
    Route::get('/admin/employees/create', [AdminEmployeeController::class, 'create'])
        ->name('admin.employees.create');
    Route::post('/admin/employees', [AdminEmployeeController::class, 'store'])
        ->name('admin.employees.store');
    Route::delete('/admin/employees/{employee}', [AdminEmployeeController::class, 'destroy'])
        ->name('admin.employees.destroy');
    Route::post('/employee/leave-requests', [EmployeeLeaveRequestController::class, 'store'])
        ->name('employee.leave-requests.store');
    Route::patch('/admin/leave-requests/{leaveRequest}', [AdminLeaveRequestController::class, 'update'])
        ->name('admin.leave-requests.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
