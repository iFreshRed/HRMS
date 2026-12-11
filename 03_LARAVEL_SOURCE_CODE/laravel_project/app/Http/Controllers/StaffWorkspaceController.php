<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\EmployeeShift;
use App\Models\FinanceTransaction;
use App\Models\LeaveRequest;
use App\Models\PayrollRecord;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StaffWorkspaceController extends Controller
{
    public function index(Request $request, ?string $section = null): View|RedirectResponse
    {
        abort_unless($request->user()->role === 'staff', 403);

        $section = match ($section) {
            null, 'dashboard', 'overview' => 'dashboard',
            'employees' => 'employees',
            'leave', 'leave-requests' => 'leave',
            'shifts' => 'shifts',
            'attendance' => 'attendance',
            'my-attendance' => 'my-attendance',
            'transactions' => 'transactions',
            'payroll' => 'payroll',
            'payslips' => 'payslips',
            'reports' => 'reports',
            default => abort(404),
        };
        $department = Department::query()
            ->where('staff_user_id', $request->user()->id)
            ->firstOrFail();
        if ($section === 'shifts') {
            return redirect()->route('admin.roster.manage');
        }

        $userIds = $this->departmentUserIds($department);
        $isAccounting = mb_strtolower($department->name) === 'accounting'
            || mb_strtolower((string) $department->code) === 'acc';
        abort_if(in_array($section, ['transactions', 'payroll'], true) && ! $isAccounting, 404);

        $sectionTitles = [
            'dashboard' => 'Dashboard',
            'employees' => 'Department employees',
            'leave' => 'Leave requests',
            'shifts' => 'Shift Management',
            'attendance' => 'Attendance',
            'my-attendance' => 'My Attendance',
            'transactions' => 'Transactions',
            'payroll' => 'Payroll records',
            'payslips' => 'Payslips',
            'reports' => 'Reports',
        ];
        $sectionDescriptions = [
            'dashboard' => 'Manage employees and daily operations for '.$department->name.'.',
            'employees' => 'View employees assigned to '.$department->name.'.',
            'leave' => 'Review leave requests from employees in '.$department->name.'.',
            'shifts' => 'Assign and manage work schedules for '.$department->name.'.',
            'attendance' => 'Monitor employee time-in and time-out records for '.$department->name.'.',
            'my-attendance' => 'Clock in and review your own attendance records.',
            'transactions' => 'Manage financial transactions for '.$department->name.'.',
            'payroll' => 'Prepare and manage company-wide payroll records.',
            'payslips' => 'View your finalized payslips.',
            'reports' => 'Preview and export reports for '.$department->name.'.',
        ];
        $employeeCount = $userIds->count();
        $employees = in_array($section, ['employees', 'shifts', 'reports'], true)
            ? User::query()
                ->whereIn('id', $userIds)
                ->with('position:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'employee_number', 'email', 'contact_number', 'position_id', 'job_title', 'employment_status', 'hire_date'])
            : collect();
        $pendingLeaveCount = $section === 'dashboard'
            ? LeaveRequest::query()->whereIn('user_id', $userIds)->where('status', 'Pending')->count()
            : 0;
        $leaveRequests = $section === 'leave'
            ? LeaveRequest::query()
                ->whereIn('user_id', $userIds)
                ->where('status', '!=', 'Draft')
                ->with('user:id,name')
                ->latest()
                ->get()
            : collect();
        $upcomingShiftCount = $section === 'dashboard'
            ? EmployeeShift::query()
                ->whereIn('user_id', $userIds)
                ->whereDate('shift_date', '>=', Carbon::today('Asia/Manila')->toDateString())
                ->count()
            : 0;
        $shifts = $section === 'shifts'
            ? EmployeeShift::query()
                ->whereIn('user_id', $userIds)
                ->with('user:id,name')
                ->whereDate('shift_date', '>=', Carbon::today('Asia/Manila')->toDateString())
                ->orderBy('shift_date')
                ->orderBy('start_time')
                ->get()
            : collect();
        $recentAttendanceCount = $section === 'dashboard'
            ? AttendanceRecord::query()->whereIn('user_id', $userIds)->count()
            : 0;
        $attendanceRecords = $section === 'attendance'
            ? AttendanceRecord::query()
                ->whereIn('user_id', $this->departmentAttendanceUserIds($department))
                ->with(['user:id,name,department,role', 'shift:id,work,shift_date,start_time,end_time,break_start_time,break_end_time'])
                ->latest('attendance_date')
                ->latest('id')
                ->limit(100)
                ->get()
            : collect();
        $myAttendanceShifts = $section === 'my-attendance'
            ? $request->user()->shifts()
                ->with('attendanceRecord')
                ->whereDate('shift_date', Carbon::today('Asia/Manila')->toDateString())
                ->orderBy('start_time')
                ->get()
            : collect();
        $myAttendanceRecords = $section === 'my-attendance'
            ? $request->user()->attendanceRecords()
                ->with('shift')
                ->latest('attendance_date')
                ->latest('id')
                ->limit(30)
                ->get()
            : collect();
        $financeTransactions = $section === 'transactions'
            ? FinanceTransaction::query()
                ->where('department_id', $department->id)
                ->latest('transaction_date')
                ->latest('id')
                ->get()
            : collect();
        $payrollEmployees = $section === 'payroll'
            ? User::query()
                ->whereIn('role', ['employee', 'staff'])
                ->orderBy('name')
                ->get(['id', 'name', 'department'])
            : collect();
        $payrollRecords = $section === 'payroll'
            ? PayrollRecord::query()
                ->with('user:id,name,department')
                ->latest('period_start')
                ->latest('id')
                ->get()
            : collect();
        $payslips = $section === 'payslips'
            ? PayrollRecord::query()
                ->where('user_id', $request->user()->id)
                ->where('status', 'Paid')
                ->latest('period_start')
                ->latest('id')
                ->get()
            : collect();
        $dashboardShifts = $section === 'dashboard'
            ? EmployeeShift::query()
                ->whereIn('user_id', $userIds)
                ->with('user:id,name')
                ->whereDate('shift_date', '>=', Carbon::today('Asia/Manila')->toDateString())
                ->orderBy('shift_date')
                ->orderBy('start_time')
                ->get()
            : collect();
        $dashboardLeaveRequests = $section === 'dashboard'
            ? LeaveRequest::query()
                ->whereIn('user_id', $userIds)
                ->where('status', 'Pending')
                ->with('user:id,name')
                ->latest()
                ->limit(5)
                ->get()
            : collect();
        $dashboardAttendanceRecords = $section === 'dashboard'
            ? AttendanceRecord::query()
                ->whereIn('user_id', $userIds)
                ->with(['user:id,name', 'shift:id,work,shift_date,start_time,end_time,break_start_time,break_end_time'])
                ->latest('attendance_date')
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();
        $dashboardTransactions = $section === 'dashboard' && $isAccounting
            ? FinanceTransaction::query()
                ->where('department_id', $department->id)
                ->latest('transaction_date')
                ->latest('id')
                ->get()
            : collect();
        $staffReports = [];
        if ($section === 'reports') {
            $reportAttendance = AttendanceRecord::query()
                ->whereIn('user_id', $userIds)
                ->with(['user:id,name', 'shift:id,break_start_time,break_end_time'])
                ->latest('attendance_date')
                ->latest('id')
                ->get()
                ->map(function (AttendanceRecord $record) use ($department): array {
                    $minutes = $record->workedMinutes();

                    return [
                        $record->user->name,
                        $department->name,
                        $record->attendance_date->toDateString(),
                        $record->time_in ? Carbon::parse($record->time_in)->format('g:i A') : '—',
                        $record->time_out ? Carbon::parse($record->time_out)->format('g:i A') : '—',
                        $minutes !== null
                            ? intdiv($minutes, 60).'h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m'
                            : '—',
                        $record->status,
                    ];
                })
                ->values();
            $reportLeaveRequests = LeaveRequest::query()
                ->whereIn('user_id', $userIds)
                ->where('status', '!=', 'Draft')
                ->with('user:id,name')
                ->latest('start_date')
                ->latest('id')
                ->get()
                ->map(fn (LeaveRequest $leave): array => [
                    $leave->user->name,
                    $department->name,
                    $leave->leave_type,
                    $leave->start_date?->toDateString() ?? '',
                    $leave->end_date?->toDateString() ?? '',
                    $leave->days_requested,
                    $leave->status,
                    $leave->reason,
                ])
                ->values();
            $employeeRows = $employees->map(fn (User $employee): array => [
                $employee->employee_number,
                $employee->name,
                $department->name,
                $employee->positionTitle(),
                $employee->email,
                $employee->contact_number,
                $employee->employment_status,
                $employee->hire_date?->toDateString() ?? '',
            ])->values();
            $staffReports = [
                'employee-masterlist' => [
                    'headers' => ['Employee ID', 'Name', 'Department', 'Position', 'Email', 'Contact number', 'Status', 'Hire date'],
                    'dateColumn' => 7,
                    'rows' => $employeeRows,
                ],
                'attendance-summary' => [
                    'headers' => ['Employee', 'Department', 'Date', 'Time in', 'Time out', 'Hours', 'Status'],
                    'dateColumn' => 2,
                    'rows' => $reportAttendance,
                ],
                'leave-summary' => [
                    'headers' => ['Employee', 'Department', 'Leave type', 'Start date', 'End date', 'Days', 'Status', 'Reason'],
                    'dateColumn' => 3,
                    'rangeEndColumn' => 4,
                    'rows' => $reportLeaveRequests,
                ],
                'department-headcount' => [
                    'headers' => ['Department', 'Headcount', 'Lead', 'Description'],
                    'dateColumn' => null,
                    'rows' => [[
                        $department->name,
                        $employeeCount,
                        $request->user()->name,
                        $department->description ?: 'Assigned department',
                    ]],
                ],
                'new-hires-and-exits' => [
                    'headers' => ['Employee', 'Department', 'Position', 'Hire date', 'Status'],
                    'dateColumn' => 3,
                    'rows' => $employees
                        ->filter(fn (User $employee): bool => $employee->hire_date !== null || $employee->employment_status === 'Inactive')
                        ->map(fn (User $employee): array => [
                            $employee->name,
                            $department->name,
                            $employee->positionTitle(),
                            $employee->hire_date?->toDateString() ?? '',
                            $employee->employment_status,
                        ])
                        ->values(),
                ],
            ];
        }
        $currentHour = Carbon::now('Asia/Manila')->hour;

        return view('staff.workspace', [
            'department' => $department,
            'transferDepartments' => $section === 'employees'
                ? Department::query()->where('status', 'Active')->orderBy('name')->pluck('name')
                : collect(),
            'section' => $section,
            'sectionTitle' => $sectionTitles[$section],
            'sectionDescription' => $sectionDescriptions[$section],
            'employeeCount' => $employeeCount,
            'pendingLeaveCount' => $pendingLeaveCount,
            'upcomingShiftCount' => $upcomingShiftCount,
            'recentAttendanceCount' => $recentAttendanceCount,
            'currentDateLabel' => Carbon::now('Asia/Manila')->format('l, F j, Y'),
            'greeting' => match (true) {
                $currentHour < 12 => 'Good morning',
                $currentHour < 18 => 'Good afternoon',
                default => 'Good evening',
            },
            'employees' => $employees,
            'leaveRequests' => $leaveRequests,
            'shifts' => $shifts,
            'attendanceRecords' => $attendanceRecords,
            'myAttendanceShifts' => $myAttendanceShifts,
            'myAttendanceRecords' => $myAttendanceRecords,
            'attendanceRows' => $attendanceRecords->map(
                fn (AttendanceRecord $record): array => $this->serializeAttendance($record),
            ),
            'financeTransactions' => $financeTransactions,
            'payrollEmployees' => $payrollEmployees,
            'payrollRecords' => $payrollRecords,
            'payslips' => $payslips,
            'dashboardShifts' => $dashboardShifts,
            'dashboardLeaveRequests' => $dashboardLeaveRequests,
            'dashboardAttendanceRows' => $dashboardAttendanceRecords->map(
                fn (AttendanceRecord $record): array => $this->serializeAttendance($record),
            ),
            'dashboardTransactions' => $dashboardTransactions,
            'staffReports' => $staffReports,
            'isAccounting' => $isAccounting,
        ]);
    }

    public function attendanceUpdates(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'staff', 403);

        $department = Department::query()
            ->where('staff_user_id', $request->user()->id)
            ->firstOrFail();
        $userIds = $this->departmentAttendanceUserIds($department);
        $records = AttendanceRecord::query()
            ->whereIn('user_id', $userIds)
            ->with(['user:id,name,department,role', 'shift:id,work,shift_date,start_time,end_time,break_start_time,break_end_time'])
            ->latest('attendance_date')
            ->latest('id')
            ->limit(100)
            ->get();

        return response()->json([
            'records' => $records->map(
                fn (AttendanceRecord $record): array => $this->serializeAttendance($record),
            )->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeAttendance(AttendanceRecord $record): array
    {
        $minutes = $record->workedMinutes();

        return [
            'id' => $record->id,
            'employee' => $record->user->name,
            'department' => $record->user->department ?? 'Unassigned',
            'type' => $record->user->role === 'staff' ? 'Staff' : 'Employee',
            'work' => $record->shift?->work ?? 'No assigned shift',
            'scheduled' => $record->shift?->formattedSchedule() ?? 'No linked schedule',
            'date' => $record->attendance_date->toDateString(),
            'time_in' => $record->time_in ? Carbon::parse($record->time_in)->format('g:i A') : '—',
            'time_out' => $record->time_out ? Carbon::parse($record->time_out)->format('g:i A') : '—',
            'hours' => $minutes !== null
                ? intdiv($minutes, 60).'h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m'
                : '—',
            'status' => $record->time_in
                ? ($record->time_out ? 'Complete · '.$record->status : 'Clocked in · '.$record->status)
                : $record->status,
            'updated_at' => $record->updated_at?->toIso8601String(),
        ];
    }

    private function departmentAttendanceUserIds(Department $department): Collection
    {
        return $this->departmentUserIds($department)
            ->push($department->staff_user_id)
            ->filter()
            ->unique()
            ->values();
    }

    private function departmentUserIds(Department $department): Collection
    {
        return User::query()
            ->where('department', $department->name)
            ->where('role', 'employee')
            ->orderBy('name')
            ->pluck('id');
    }
}
