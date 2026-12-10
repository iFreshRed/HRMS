<?php

use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\AdminDepartmentController;
use App\Http\Controllers\AdminEmployeeController;
use App\Http\Controllers\AdminLeaveRequestController;
use App\Http\Controllers\AdminOrganizationController;
use App\Http\Controllers\AdminPayrollController;
use App\Http\Controllers\AdminRosterController;
use App\Http\Controllers\AdminWorkspaceController;
use App\Http\Controllers\EmployeeAttendanceController;
use App\Http\Controllers\EmployeeLeaveRequestController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffFinanceTransactionController;
use App\Http\Controllers\StaffWorkspaceController;
use App\Models\CompanyHoliday;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return match (auth()->user()->role) {
        'employee' => redirect()->route('employee.workspace'),
        'staff' => redirect()->route('staff.workspace'),
        default => redirect()->route('dashboard'),
    };
})->name('home');

Route::get('/dashboard', [AdminWorkspaceController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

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
    $companyHolidayOccurrences = CompanyHoliday::query()
        ->whereDate('holiday_date', '>=', $today->toDateString())
        ->orderBy('holiday_date')
        ->get()
        ->map(static fn (CompanyHoliday $holiday): array => [
            'name' => $holiday->name,
            'date' => $holiday->holiday_date->toDateString(),
            'display_date' => $holiday->holiday_date->format('M j'),
            'source' => 'Company',
            'type' => $holiday->type,
        ]);
    $allUpcomingHolidays = $holidayOccurrences
        ->concat($companyHolidayOccurrences)
        ->sortBy('date')
        ->values();
    $upcomingHolidays = $allUpcomingHolidays->take(5)->values();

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

    $shifts = $user->shifts()
        ->with('attendanceRecord')
        ->whereDate('shift_date', '>=', $today->toDateString())
        ->orderBy('shift_date')
        ->orderBy('start_time')
        ->get();
    $leaveRequests = $user->leaveRequests()->latest()->get();
    $attendanceRecords = $user->attendanceRecords()
        ->with('shift')
        ->latest('attendance_date')
        ->latest('id')
        ->limit(30)
        ->get();

    return view('employee.workspace', [
        'leaveRequests' => $leaveRequests,
        'dashboardLeaveRequests' => $leaveRequests->take(4),
        'pendingLeaveCount' => $leaveRequests->where('status', 'Pending')->count(),
        'draftLeaveCount' => $leaveRequests->where('status', 'Draft')->count(),
        'shifts' => $shifts,
        'todayShifts' => $shifts
            ->filter(fn ($shift): bool => $shift->shift_date->toDateString() === $today->toDateString())
            ->values(),
        'attendanceRecords' => $attendanceRecords,
        'attendanceCount' => $user->attendanceRecords()->count(),
        'today' => $today,
        'upcomingHolidays' => $upcomingHolidays,
        'upcomingBirthdays' => $upcomingBirthdays,
        'calendarEvents' => [
            'holidays' => $allUpcomingHolidays->pluck('date')->unique()->values()->all(),
            'birthdays' => $birthdayOccurrences->pluck('date')->all(),
        ],
    ]);
})->middleware('auth')->name('employee.workspace');

Route::middleware('auth')->group(function () {
    Route::get('/staff/workspace/{section?}', [StaffWorkspaceController::class, 'index'])
        ->name('staff.workspace');
    Route::get('/staff/attendance/updates', [StaffWorkspaceController::class, 'attendanceUpdates'])
        ->name('staff.attendance.updates');
    Route::post('/staff/shift-schedules', [AdminRosterController::class, 'storeRecurring'])
        ->name('staff.shift-schedules.store');
    Route::post('/employee/attendance/{shift}/time-in', [EmployeeAttendanceController::class, 'timeIn'])
        ->name('employee.attendance.time-in');
    Route::post('/employee/attendance/{shift}/time-out', [EmployeeAttendanceController::class, 'timeOut'])
        ->name('employee.attendance.time-out');
    Route::post('/staff/finance-transactions', [StaffFinanceTransactionController::class, 'store'])
        ->name('staff.finance-transactions.store');
    Route::patch('/staff/finance-transactions/{financeTransaction}', [StaffFinanceTransactionController::class, 'update'])
        ->name('staff.finance-transactions.update');
    Route::delete('/staff/finance-transactions/{financeTransaction}', [StaffFinanceTransactionController::class, 'destroy'])
        ->name('staff.finance-transactions.destroy');
    Route::post('/staff/payroll', [AdminPayrollController::class, 'store'])
        ->name('staff.payroll.store');
    Route::patch('/staff/payroll/{payrollRecord}', [AdminPayrollController::class, 'update'])
        ->name('staff.payroll.update');
    Route::delete('/staff/payroll/{payrollRecord}', [AdminPayrollController::class, 'destroy'])
        ->name('staff.payroll.destroy');
    Route::get('/admin/roster', [AdminRosterController::class, 'index'])
        ->name('admin.roster.index');
    Route::get('/admin/roster/manage', [AdminRosterController::class, 'index'])
        ->name('admin.roster.manage');
    Route::get('/admin/roster/calendar', [AdminRosterController::class, 'calendar'])
        ->name('admin.roster.calendar');
    Route::post('/admin/roster', [AdminRosterController::class, 'store'])
        ->name('admin.roster.store');
    Route::post('/admin/roster/recurring', [AdminRosterController::class, 'storeRecurring'])
        ->name('admin.roster.recurring');
    Route::patch('/admin/roster/{shift}', [AdminRosterController::class, 'update'])
        ->name('admin.roster.update');
    Route::delete('/admin/roster/{shift}', [AdminRosterController::class, 'destroy'])
        ->name('admin.roster.destroy');
    Route::get('/admin/employees/create', [AdminEmployeeController::class, 'create'])
        ->name('admin.employees.create');
    Route::post('/admin/employees', [AdminEmployeeController::class, 'store'])
        ->name('admin.employees.store');
    Route::patch('/admin/employees/{employee}/secondary-email', [AdminEmployeeController::class, 'updateSecondaryEmail'])
        ->name('admin.employees.secondary-email.update');
    Route::delete('/admin/employees/{employee}', [AdminEmployeeController::class, 'destroy'])
        ->name('admin.employees.destroy');
    Route::post('/admin/attendance', [AdminAttendanceController::class, 'store'])
        ->name('admin.attendance.store');
    Route::patch('/admin/attendance/{attendanceRecord}', [AdminAttendanceController::class, 'update'])
        ->name('admin.attendance.update');
    Route::delete('/admin/attendance/{attendanceRecord}', [AdminAttendanceController::class, 'destroy'])
        ->name('admin.attendance.destroy');
    Route::post('/admin/departments', [AdminDepartmentController::class, 'store'])
        ->name('admin.departments.store');
    Route::patch('/admin/departments/{department}', [AdminDepartmentController::class, 'update'])
        ->name('admin.departments.update');
    Route::delete('/admin/departments/{department}', [AdminDepartmentController::class, 'destroy'])
        ->name('admin.departments.destroy');
    Route::get('/admin/organization', [AdminOrganizationController::class, 'index'])
        ->name('admin.organization.index');
    Route::post('/admin/positions', [AdminOrganizationController::class, 'storePosition'])
        ->name('admin.positions.store');
    Route::patch('/admin/positions/{position}', [AdminOrganizationController::class, 'updatePosition'])
        ->name('admin.positions.update');
    Route::delete('/admin/positions/{position}', [AdminOrganizationController::class, 'destroyPosition'])
        ->name('admin.positions.destroy');
    Route::post('/admin/payroll-groups', [AdminOrganizationController::class, 'storePayrollGroup'])
        ->name('admin.payroll-groups.store');
    Route::patch('/admin/payroll-groups/{payrollGroup}', [AdminOrganizationController::class, 'updatePayrollGroup'])
        ->name('admin.payroll-groups.update');
    Route::delete('/admin/payroll-groups/{payrollGroup}', [AdminOrganizationController::class, 'destroyPayrollGroup'])
        ->name('admin.payroll-groups.destroy');
    Route::post('/admin/company-holidays', [AdminOrganizationController::class, 'storeHoliday'])
        ->name('admin.company-holidays.store');
    Route::patch('/admin/company-holidays/{companyHoliday}', [AdminOrganizationController::class, 'updateHoliday'])
        ->name('admin.company-holidays.update');
    Route::delete('/admin/company-holidays/{companyHoliday}', [AdminOrganizationController::class, 'destroyHoliday'])
        ->name('admin.company-holidays.destroy');
    Route::post('/admin/payroll', [AdminPayrollController::class, 'store'])
        ->name('admin.payroll.store');
    Route::patch('/admin/payroll/{payrollRecord}', [AdminPayrollController::class, 'update'])
        ->name('admin.payroll.update');
    Route::delete('/admin/payroll/{payrollRecord}', [AdminPayrollController::class, 'destroy'])
        ->name('admin.payroll.destroy');
    Route::post('/employee/leave-requests', [EmployeeLeaveRequestController::class, 'store'])
        ->name('employee.leave-requests.store');
    Route::patch('/admin/leave-requests/{leaveRequest}', [AdminLeaveRequestController::class, 'update'])
        ->name('admin.leave-requests.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/secondary-email/verification', [ProfileController::class, 'resendSecondaryEmailVerification'])
        ->name('profile.secondary-email.verification.send');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
