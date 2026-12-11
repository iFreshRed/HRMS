<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\DepartmentStaffAccess;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\EmployeeShift;
use App\Models\LeaveRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminAttendanceController extends Controller
{
    use DepartmentStaffAccess;

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        $records = AttendanceRecord::query()
            ->with(['user:id,name,department,employment_status', 'shift:id,break_start_time,break_end_time'])
            ->latest('attendance_date')
            ->latest('id')
            ->get()
            ->map(fn (AttendanceRecord $record): array => $this->serialize($record));

        return response()->json(['records' => $records]);
    }

    public function store(Request $request): JsonResponse
    {
        $department = $this->authorizeAdminOrStaff($request);
        $validated = $this->validateRecord($request, null, $department);
        $wasCreated = false;
        $employmentStatusChanged = false;
        $record = DB::transaction(function () use ($request, $validated, &$wasCreated, &$employmentStatusChanged): AttendanceRecord {
            $record = AttendanceRecord::query()
                ->where('user_id', $validated['user_id'])
                ->whereDate('attendance_date', $validated['attendance_date'])
                ->first();
            $wasCreated = $record === null;
            $attributes = [...$validated, 'recorded_by' => $request->user()->id];

            if ($record) {
                $record->update($attributes);
            } else {
                $record = AttendanceRecord::create($attributes);
            }

            $record->load('user');
            $employmentStatusChanged = $this->deactivateAfterAbsenceStreak($record);

            return $record->fresh()->load('user');
        });

        return response()->json([
            ...$this->serialize($record),
            'employment_status_changed' => $employmentStatusChanged,
        ], $wasCreated ? 201 : 200);
    }

    public function update(Request $request, AttendanceRecord $attendanceRecord): JsonResponse
    {
        $department = $this->authorizeAdminOrStaff($request);
        $this->ensureDepartmentUser($department, $attendanceRecord->user);
        $validated = $this->validateRecord($request, $attendanceRecord, $department);
        $employmentStatusChanged = DB::transaction(function () use ($attendanceRecord, $validated): bool {
            $attendanceRecord->update($validated);

            return $this->deactivateAfterAbsenceStreak($attendanceRecord->fresh('user'));
        });

        $record = $attendanceRecord->fresh()->load('user');

        return response()->json([
            ...$this->serialize($record),
            'employment_status_changed' => $employmentStatusChanged,
        ]);
    }

    public function destroy(Request $request, AttendanceRecord $attendanceRecord): JsonResponse
    {
        $department = $this->authorizeAdminOrStaff($request);
        $this->ensureDepartmentUser($department, $attendanceRecord->user);
        $attendanceRecord->delete();

        return response()->json(['message' => 'Attendance record deleted.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRecord(
        Request $request,
        ?AttendanceRecord $record = null,
        ?Department $department = null,
    ): array {
        return $request->validate([
            'user_id' => [
                'required',
                Rule::exists('users', 'id')->where(function ($query) use ($department): void {
                    $query->whereIn('role', ['employee', 'staff']);

                    if ($department) {
                        $query->where('department', $department->name);
                    }
                }),
                ...($record ? [
                    Rule::unique('attendance_records', 'user_id')
                        ->where(fn ($query) => $query->whereDate('attendance_date', $request->input('attendance_date')))
                        ->ignore($record->id),
                ] : []),
            ],
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'time_in' => ['nullable', 'date_format:H:i'],
            'time_out' => [
                'nullable',
                'date_format:H:i',
                Rule::when($request->filled('time_in'), ['after:time_in']),
            ],
            'status' => ['required', Rule::in(['Present', 'Late', 'On leave', 'Absent'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(AttendanceRecord $record): array
    {
        $record->loadMissing('shift');

        return [
            'id' => $record->id,
            'employeeId' => $record->user_id,
            'name' => $record->user->name,
            'initials' => collect(preg_split('/\s+/', trim($record->user->name)))
                ->filter()
                ->map(static fn (string $part): string => strtoupper($part[0]))
                ->take(2)
                ->implode(''),
            'department' => $record->user->department ?? 'Unassigned',
            'date' => $record->attendance_date->toDateString(),
            'in' => $record->time_in ? substr($record->time_in, 0, 5) : '—',
            'out' => $record->time_out ? substr($record->time_out, 0, 5) : '—',
            'hours' => $this->hours($record),
            'status' => $record->status,
            'employment_status' => $record->user->employment_status,
            'notes' => $record->notes,
        ];
    }

    private function deactivateAfterAbsenceStreak(AttendanceRecord $record): bool
    {
        $employee = $record->user;
        if ($record->status !== 'Absent'
            || $employee->role !== 'employee'
            || $employee->employment_status !== 'Active') {
            return false;
        }

        $scheduledDates = EmployeeShift::query()
            ->where('user_id', $employee->id)
            ->whereDate('shift_date', '<=', Carbon::today('Asia/Manila')->toDateString())
            ->distinct()
            ->orderByDesc('shift_date')
            ->limit(3)
            ->pluck('shift_date')
            ->map(static fn ($date): string => Carbon::parse($date)->toDateString());

        if ($scheduledDates->count() < 3) {
            return false;
        }

        $absenceStreak = 0;
        foreach ($scheduledDates as $date) {
            $hasApprovedLeave = LeaveRequest::query()
                ->where('user_id', $employee->id)
                ->where('status', 'Approved')
                ->whereDate('start_date', '<=', $date)
                ->whereDate('end_date', '>=', $date)
                ->exists();
            $wasAbsent = AttendanceRecord::query()
                ->where('user_id', $employee->id)
                ->whereDate('attendance_date', $date)
                ->where('status', 'Absent')
                ->exists();

            if ($hasApprovedLeave || ! $wasAbsent) {
                break;
            }

            $absenceStreak++;
        }

        if ($absenceStreak < 3) {
            return false;
        }

        $employee->update([
            'employment_status' => 'Inactive',
            'account_status' => 'Inactive',
        ]);

        return true;
    }

    private function hours(AttendanceRecord $record): string
    {
        $minutes = $record->workedMinutes();

        if ($minutes === null) {
            return '—';
        }

        return intdiv($minutes, 60).'h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m';
    }
}
