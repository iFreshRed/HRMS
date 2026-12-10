<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

#[Fillable(['user_id', 'shift_date', 'start_time', 'end_time', 'break_start_time', 'break_end_time', 'work', 'notes'])]
class EmployeeShift extends Model
{
    protected function casts(): array
    {
        return [
            'shift_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendanceRecord(): HasOne
    {
        return $this->hasOne(AttendanceRecord::class);
    }

    public function formattedSchedule(): string
    {
        $start = Carbon::parse($this->start_time)->format('g:i A');
        $end = Carbon::parse($this->end_time)->format('g:i A');

        if (! $this->break_start_time || ! $this->break_end_time) {
            return $start.' – '.$end;
        }

        return $start.' – '.Carbon::parse($this->break_start_time)->format('g:i A')
            .' · '.Carbon::parse($this->break_end_time)->format('g:i A').' – '.$end;
    }
}
