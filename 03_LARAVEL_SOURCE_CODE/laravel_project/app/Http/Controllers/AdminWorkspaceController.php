<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\PayrollRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminWorkspaceController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'admin', 403);

        $employees = User::query()
            ->where('role', 'employee')
            ->with(['position:id,name', 'payrollGroup:id,name'])
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'email',
                'secondary_email',
                'secondary_email_verified_at',
                'employee_number',
                'department',
                'job_title',
                'employment_status',
                'hire_date',
                'profile_photo_path',
                'first_name',
                'middle_name',
                'last_name',
                'contact_number',
                'address',
                'gender',
                'position_id',
                'salary_rate',
                'salary_rate_basis',
                'payroll_group_id',
            ]);

        $staffAccounts = User::query()
            ->where('role', 'staff')
            ->with(['position:id,name', 'payrollGroup:id,name'])
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'email',
                'secondary_email',
                'secondary_email_verified_at',
                'employee_number',
                'department',
                'employment_status',
                'job_title',
                'hire_date',
                'contact_number',
                'address',
                'gender',
                'salary_rate',
                'position_id',
                'payroll_group_id',
            ]);

        $departments = Department::query()
            ->with('staffUser:id,name')
            ->withCount(['employees' => fn ($query) => $query->whereIn('role', ['employee', 'staff'])])
            ->orderBy('name')
            ->get()
            ->map(static fn (Department $department): array => [
                'id' => $department->id,
                'name' => $department->name,
                'code' => $department->code,
                'description' => $department->description,
                'lead' => $department->staffUser?->name ?: 'Staff required',
                'staff_user_id' => $department->staff_user_id,
                'staff_name' => $department->staffUser?->name,
                'status' => $department->status,
                'color' => $department->color,
                'count' => $department->employees_count,
            ]);

        $attendanceRecords = AttendanceRecord::query()
            ->with(['user:id,name,department', 'shift:id,break_start_time,break_end_time'])
            ->latest('attendance_date')
            ->latest('id')
            ->get()
            ->map(static function (AttendanceRecord $record): array {
                $minutes = $record->workedMinutes();

                return [
                    'id' => $record->id,
                    'employeeId' => $record->user_id,
                    'name' => $record->user->name,
                    'initials' => self::initials($record->user->name),
                    'department' => $record->user->department ?? 'Unassigned',
                    'date' => $record->attendance_date->toDateString(),
                    'in' => $record->time_in ? substr($record->time_in, 0, 5) : '—',
                    'out' => $record->time_out ? substr($record->time_out, 0, 5) : '—',
                    'hours' => $minutes !== null
                        ? intdiv($minutes, 60).'h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m'
                        : '—',
                    'status' => $record->status,
                    'notes' => $record->notes,
                ];
            });

        $payrollRecords = PayrollRecord::query()
            ->with(['user:id,name,department,role,payroll_group_id', 'user.payrollGroup:id,name'])
            ->latest('period_start')
            ->latest('id')
            ->get()
            ->map(static fn (PayrollRecord $record): array => [
                'id' => $record->id,
                'employeeId' => $record->user_id,
                'name' => $record->user->name,
                'initials' => self::initials($record->user->name),
                'department' => $record->user->department ?? 'Unassigned',
                'role' => $record->user->role,
                'payrollGroup' => $record->user->payrollGroup?->name ?? 'Not assigned',
                'periodStart' => $record->period_start->toDateString(),
                'periodEnd' => $record->period_end->toDateString(),
                'basic' => $record->basic_pay,
                'deductions' => $record->deductions,
                'phic' => $record->phic,
                'hdmf' => $record->hdmf,
                'net' => $record->net_pay,
                'status' => $record->status,
            ]);

        $leaveRequests = LeaveRequest::query()
            ->where('status', '!=', 'Draft')
            ->with('user:id,name,department')
            ->latest()
            ->get()
            ->map(static fn (LeaveRequest $leaveRequest): array => [
                'id' => $leaveRequest->id,
                'employeeId' => $leaveRequest->getAttribute('user_id'),
                'name' => $leaveRequest->user->name,
                'department' => $leaveRequest->user->department ?: 'Unassigned',
                'type' => $leaveRequest->leave_type,
                'startDate' => $leaveRequest->start_date?->format('M j, Y'),
                'endDate' => $leaveRequest->end_date?->format('M j, Y'),
                'startDateValue' => $leaveRequest->start_date?->toDateString(),
                'endDateValue' => $leaveRequest->end_date?->toDateString(),
                'days' => $leaveRequest->days_requested,
                'status' => $leaveRequest->status,
                'reason' => $leaveRequest->reason,
            ]);

        $today = Carbon::today('Asia/Manila')->toDateString();
        $todayAttendance = $attendanceRecords->where('date', $today);
        $approvedLeaveEmployeeIds = LeaveRequest::query()
            ->where('status', 'Approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->pluck('user_id');
        $employeesOnLeave = $approvedLeaveEmployeeIds
            ->merge($todayAttendance->where('status', 'On leave')->pluck('employeeId'))
            ->unique();
        $dashboardStats = [
            'employees' => $employees->count() + User::query()->where('role', 'staff')->count(),
            'present' => $todayAttendance->whereIn('status', ['Present', 'Late'])->count(),
            'onLeave' => $employeesOnLeave->count(),
            'pending' => LeaveRequest::query()->where('status', 'Pending')->count(),
        ];

        return view('welcome', [
            'employeeAccounts' => $employees->map(static fn (User $employee): array => [
                'id' => $employee->id,
                'name' => $employee->name,
                'email' => $employee->email,
                'secondary_email' => $employee->secondary_email,
                'secondary_email_verified' => $employee->secondary_email_verified_at !== null,
                'employee_number' => $employee->employee_number,
                'department' => $employee->department,
                'job_title' => $employee->job_title,
                'position' => $employee->positionTitle(),
                'employment_status' => $employee->employment_status,
                'hire_date' => $employee->hire_date?->toDateString(),
                'first_name' => $employee->first_name,
                'middle_name' => $employee->middle_name,
                'last_name' => $employee->last_name,
                'contact_number' => $employee->contact_number,
                'address' => $employee->address,
                'gender' => $employee->gender,
                'salary_rate' => $employee->salary_rate,
                'salary_rate_basis' => $employee->salary_rate_basis,
                'payroll_group' => $employee->payrollGroup?->name,
                'photo' => $employee->profile_photo_path
                    ? asset('storage/'.$employee->profile_photo_path)
                    : '',
            ]),
            'staffAccounts' => $staffAccounts,
            'departments' => $departments,
            'departmentStaffCandidates' => User::query()
                ->whereIn('role', ['employee', 'staff'])
                ->orderBy('name')
                ->get(['id', 'name', 'role', 'department'])
                ->map(static fn (User $candidate): array => [
                    'id' => $candidate->id,
                    'name' => $candidate->name,
                    'role' => $candidate->role,
                    'department' => $candidate->department,
                ]),
            'attendanceRecords' => $attendanceRecords,
            'payrollRecords' => $payrollRecords,
            'leaveRequests' => $leaveRequests,
            'dashboardStats' => $dashboardStats,
        ]);
    }

    private static function initials(string $name): string
    {
        return collect(preg_split('/\s+/', trim($name)))
            ->filter()
            ->map(static fn (string $part): string => strtoupper($part[0]))
            ->take(2)
            ->implode('');
    }
}
