<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'secondary_email', 'password', 'role', 'employee_number', 'department', 'date_of_birth', 'job_title', 'employment_status', 'account_status', 'hire_date', 'first_name', 'middle_name', 'last_name', 'contact_number', 'address', 'gender', 'position_id', 'salary_rate', 'salary_rate_basis', 'payroll_group_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(EmployeeShift::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function rememberedBirthdays(): HasMany
    {
        return $this->hasMany(RememberedBirthday::class);
    }

    public function payrollRecords(): HasMany
    {
        return $this->hasMany(PayrollRecord::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class, 'employee_id');
    }

    public function managedDepartment(): HasOne
    {
        return $this->hasOne(Department::class, 'staff_user_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function positionTitle(): string
    {
        $position = $this->getRelationValue('position');
        $positionName = $position instanceof Position ? $position->getAttribute('name') : null;

        if (\is_string($positionName) && trim($positionName) !== '') {
            return trim($positionName);
        }

        $jobTitle = $this->getAttribute('job_title');

        return \is_string($jobTitle) && trim($jobTitle) !== ''
            ? trim($jobTitle)
            : 'Team member';
    }

    public function payrollGroup(): BelongsTo
    {
        return $this->belongsTo(PayrollGroup::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'secondary_email_verified_at' => 'datetime',
            'date_of_birth' => 'date',
            'hire_date' => 'date',
            'salary_rate' => 'decimal:2',
            'password' => 'hashed',
        ];
    }
}
