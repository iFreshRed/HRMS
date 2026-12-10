<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['user_id', 'employee_shift_id', 'attendance_date', 'time_in', 'time_out', 'status', 'notes', 'recorded_by'])]
class AttendanceRecord extends Model
{
    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(EmployeeShift::class, 'employee_shift_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function workedMinutes(): ?int
    {
        if (! $this->time_in || ! $this->time_out) {
            return null;
        }

        $start = Carbon::parse($this->time_in)->secondsSinceMidnight();
        $end = Carbon::parse($this->time_out)->secondsSinceMidnight();

        if ($end < $start) {
            return null;
        }

        $minutes = intdiv($end - $start, 60);
        $shift = $this->shift;

        if ($shift?->break_start_time && $shift->break_end_time) {
            $breakStart = Carbon::parse($shift->break_start_time)->secondsSinceMidnight();
            $breakEnd = Carbon::parse($shift->break_end_time)->secondsSinceMidnight();
            $overlap = max(0, min($end, $breakEnd) - max($start, $breakStart));
            $minutes -= intdiv($overlap, 60);
        }

        return max(0, $minutes);
    }
}
