<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\EmployeeShift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeAttendanceController extends Controller
{
    public function timeIn(Request $request, EmployeeShift $shift): JsonResponse
    {
        $now = $this->currentTimeForShift($request, $shift);

        $record = DB::transaction(function () use ($request, $shift, $now): AttendanceRecord {
            $shift = EmployeeShift::query()->lockForUpdate()->findOrFail($shift->id);
            $this->currentTimeForShift($request, $shift);

            $record = AttendanceRecord::query()
                ->where('employee_shift_id', $shift->id)
                ->lockForUpdate()
                ->first();

            if ($record?->time_in) {
                throw ValidationException::withMessages([
                    'attendance' => 'You have already saved a time in for this shift.',
                ]);
            }

            $scheduledStart = Carbon::parse(
                $shift->shift_date->toDateString().' '.$shift->start_time,
                'Asia/Manila',
            );
            $record ??= new AttendanceRecord;
            $record->fill([
                'user_id' => $request->user()->id,
                'employee_shift_id' => $shift->id,
                'attendance_date' => $shift->shift_date->toDateString(),
                'time_in' => $now->format('H:i:s'),
                'status' => $now->greaterThan($scheduledStart) ? 'Late' : 'Present',
                'recorded_by' => $request->user()->id,
            ]);
            $record->save();

            return $record->load('shift');
        });

        return response()->json([
            'message' => 'Time in saved. Your attendance is visible in the Attendance workspace.',
            'record' => $this->serialize($record),
        ], 201);
    }

    public function timeOut(Request $request, EmployeeShift $shift): JsonResponse
    {
        $now = $this->currentTimeForShift($request, $shift);

        $record = DB::transaction(function () use ($request, $shift, $now): AttendanceRecord {
            $shift = EmployeeShift::query()->lockForUpdate()->findOrFail($shift->id);
            $this->currentTimeForShift($request, $shift);

            $record = AttendanceRecord::query()
                ->where('employee_shift_id', $shift->id)
                ->lockForUpdate()
                ->first();

            if (! $record?->time_in) {
                throw ValidationException::withMessages([
                    'attendance' => 'Save your time in before saving a time out.',
                ]);
            }

            if ($record->time_out) {
                throw ValidationException::withMessages([
                    'attendance' => 'You have already saved a time out for this shift.',
                ]);
            }

            $timeIn = Carbon::parse(
                $shift->shift_date->toDateString().' '.$record->time_in,
                'Asia/Manila',
            );

            if ($now->lessThanOrEqualTo($timeIn)) {
                throw ValidationException::withMessages([
                    'attendance' => 'Time out must be later than time in.',
                ]);
            }

            $record->update(['time_out' => $now->format('H:i:s')]);

            return $record->load('shift');
        });

        return response()->json([
            'message' => 'Time out saved. Your attendance is visible in the Attendance workspace.',
            'record' => $this->serialize($record),
        ]);
    }

    private function currentTimeForShift(Request $request, EmployeeShift $shift): Carbon
    {
        abort_unless(
            in_array($request->user()?->role, ['employee', 'staff'], true)
                && $shift->user_id === $request->user()->id,
            404,
        );

        $now = Carbon::now('Asia/Manila');

        if ($shift->shift_date->toDateString() !== $now->toDateString()) {
            throw ValidationException::withMessages([
                'attendance' => 'Attendance can only be saved for a shift scheduled today.',
            ]);
        }

        return $now;
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(AttendanceRecord $record): array
    {
        return [
            'id' => $record->id,
            'date' => $record->attendance_date->toDateString(),
            'work' => $record->shift->work,
            'time_in' => substr($record->time_in, 0, 5),
            'time_out' => $record->time_out ? substr($record->time_out, 0, 5) : null,
            'status' => $record->status,
        ];
    }
}
