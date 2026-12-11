<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\EmployeeShift;
use App\Models\LeaveRequest;
use App\Models\PayrollGroup;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoSchoolYearDataSeeder extends Seeder
{
    private const SCHOOL_YEAR_START = '2026-08-04';

    private const SCHOOL_YEAR_END = '2027-05-22';

    private const POSITION_TITLES = [
        'employee' => ['Instructor', 'Program Coordinator', 'Laboratory Assistant', 'Student Services Officer'],
        'staff' => ['Administrative Officer', 'Office Assistant', 'Records Coordinator', 'Department Assistant'],
    ];

    private const CITIES = ['Cagayan de Oro City', 'Cebu City', 'Davao City', 'Iligan City', 'Butuan City'];

    private const LEAVE_REQUESTS = [
        ['2026-09-16', '2026-09-16', 'Approved', 'Personal appointment', '2026-09-10 09:00:00'],
        ['2026-10-12', '2026-10-13', 'Approved', 'Family responsibility', '2026-10-07 09:00:00'],
        ['2026-12-14', '2026-12-14', 'Pending', 'Personal matters', null],
        ['2027-01-18', '2027-01-19', 'Pending', 'Family event', null],
        ['2027-03-08', '2027-03-08', 'Rejected', 'Personal appointment', '2026-12-10 09:00:00'],
    ];

    public function run(): void
    {
        $accounts = User::query()
            ->whereIn('role', ['employee', 'staff'])
            ->with(['position', 'payrollGroup'])
            ->orderBy('id')
            ->get();

        if ($accounts->isEmpty()) {
            throw new RuntimeException('No existing employee or staff accounts were found.');
        }

        $departments = Department::query()->orderBy('name')->pluck('name')->all();
        $payrollGroups = PayrollGroup::query()->get()->keyBy('name');

        if ($departments === [] || ! $payrollGroups->has('Regular')) {
            throw new RuntimeException('Departments and the Regular payroll group must exist before generating demo data.');
        }

        $adminId = User::query()->where('role', 'admin')->orderBy('id')->value('id');

        DB::transaction(function () use ($accounts, $departments, $payrollGroups, $adminId): void {
            $this->populateProfiles($accounts, $departments, $payrollGroups);
            $shifts = $this->populateShifts($accounts);
            $this->populateLeaveRequests($accounts, $adminId);
            $this->populateAttendance($accounts, $shifts, $adminId);
        });
    }

    /**
     * @param  array<int, string>  $departments
     * @param  Collection<string, PayrollGroup>  $payrollGroups
     */
    private function populateProfiles(Collection $accounts, array $departments, Collection $payrollGroups): void
    {
        $groupNames = ['Part-time', 'Probationary', 'Regular'];

        foreach ($accounts as $account) {
            $id = (int) $account->getKey();
            $nameParts = preg_split('/\s+/', trim((string) $account->getAttribute('name')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $firstName = array_shift($nameParts) ?: 'Employee';
            $lastName = count($nameParts) > 0 ? array_pop($nameParts) : 'Account'.$id;
            $middleName = implode(' ', $nameParts);
            $jobTitle = trim((string) $account->getAttribute('job_title'));
            $position = $account->position;

            if ($position instanceof Position) {
                if ($jobTitle === '' || strcasecmp($jobTitle, 'Team member') === 0) {
                    $jobTitle = (string) $position->getAttribute('name');
                }
            } else {
                if ($jobTitle === '' || strcasecmp($jobTitle, 'Team member') === 0) {
                    $titles = self::POSITION_TITLES[$account->role] ?? self::POSITION_TITLES['employee'];
                    $jobTitle = $titles[$id % count($titles)];
                }

                $position = Position::query()->firstOrCreate(['name' => $jobTitle]);
            }

            $attributes = [
                'first_name' => $this->existingOrDefault($account->getAttribute('first_name'), $firstName),
                'middle_name' => $this->existingOrDefault($account->getAttribute('middle_name'), $middleName ?: null),
                'last_name' => $this->existingOrDefault($account->getAttribute('last_name'), $lastName),
                'contact_number' => $this->existingOrDefault(
                    $account->getAttribute('contact_number'),
                    sprintf('09%02d%03d%04d', $id % 100, ($id * 37) % 1000, ($id * 7919) % 10000),
                ),
                'address' => $this->existingOrDefault(
                    $account->getAttribute('address'),
                    (100 + $id).' Demo Street, '.self::CITIES[$id % count(self::CITIES)].', Philippines',
                ),
                'gender' => $this->existingOrDefault(
                    $account->getAttribute('gender'),
                    ['Female', 'Male', 'Other', 'Prefer not to say'][$id % 4],
                ),
                'date_of_birth' => $this->existingOrDefault(
                    $account->getAttribute('date_of_birth'),
                    Carbon::parse('1975-01-01')->addDays(($id * 149) % 9000)->toDateString(),
                ),
                'hire_date' => $this->existingOrDefault(
                    $account->getAttribute('hire_date'),
                    Carbon::parse('2012-01-01')->addDays(($id * 131) % 4000)->toDateString(),
                ),
                'department' => $this->existingOrDefault(
                    $account->getAttribute('department'),
                    $departments[$id % count($departments)],
                ),
                'employee_number' => $this->existingOrDefault(
                    $account->getAttribute('employee_number'),
                    sprintf('%s-%04d', $account->role === 'staff' ? 'STF' : 'EMP', $id),
                ),
                'job_title' => $jobTitle,
                'position_id' => $position->getKey(),
                'salary_rate' => $this->existingOrDefault(
                    $account->getAttribute('salary_rate'),
                    (string) (intdiv(20000 + (($id * 1379) % 25001) + 250, 500) * 500).'.00',
                ),
                'salary_rate_basis' => $this->existingOrDefault(
                    $account->getAttribute('salary_rate_basis'),
                    'monthly',
                ),
            ];

            if ($account->getAttribute('payroll_group_id') === null) {
                $groupName = $account->role === 'staff'
                    ? 'Regular'
                    : $groupNames[$id % count($groupNames)];
                $attributes['payroll_group_id'] = $payrollGroups->get($groupName)->getKey();
            }

            $account->fill($attributes);

            if ($account->isDirty()) {
                $account->save();
            }
        }
    }

    private function existingOrDefault(mixed $value, mixed $default): mixed
    {
        return $value === null || (is_string($value) && trim($value) === '')
            ? $default
            : $value;
    }

    /**
     * @param  Collection<int, User>  $accounts
     * @return Collection<int, EmployeeShift>
     */
    private function populateShifts(Collection $accounts): Collection
    {
        $userIds = $accounts->map(static fn (User $account): int => (int) $account->getKey())->all();
        $startDate = Carbon::parse(self::SCHOOL_YEAR_START, 'Asia/Manila')->startOfDay();
        $endDate = Carbon::parse(self::SCHOOL_YEAR_END, 'Asia/Manila')->startOfDay();
        $dates = [];

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            if ($date->isWeekday()) {
                $dates[] = $date->toDateString();
            }
        }

        $existing = EmployeeShift::query()
            ->whereIn('user_id', $userIds)
            ->whereBetween('shift_date', [self::SCHOOL_YEAR_START, self::SCHOOL_YEAR_END])
            ->get(['id', 'user_id', 'shift_date']);
        $existingKeys = [];

        foreach ($existing as $shift) {
            $existingKeys[$shift->user_id.'|'.$shift->shift_date->toDateString()] = true;
        }

        if ($existing->isNotEmpty()) {
            DB::table('employee_shifts')
                ->whereIn('id', $existing->pluck('id')->all())
                ->update([
                    'start_time' => '08:00',
                    'break_start_time' => '12:00',
                    'break_end_time' => '13:00',
                    'end_time' => '17:00',
                    'work' => 'Morning and afternoon school-day shift',
                    'notes' => 'School year 2026-2027',
                    'updated_at' => now(),
                ]);
        }

        $now = now();
        $rows = [];

        foreach ($userIds as $userId) {
            foreach ($dates as $date) {
                $key = $userId.'|'.$date;

                if (isset($existingKeys[$key])) {
                    continue;
                }

                $rows[] = [
                    'user_id' => $userId,
                    'shift_date' => $date,
                    'start_time' => '08:00',
                    'break_start_time' => '12:00',
                    'break_end_time' => '13:00',
                    'end_time' => '17:00',
                    'work' => 'Morning and afternoon school-day shift',
                    'notes' => 'School year 2026-2027',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('employee_shifts')->insert($chunk);
        }

        return EmployeeShift::query()
            ->whereIn('user_id', $userIds)
            ->whereBetween('shift_date', [self::SCHOOL_YEAR_START, self::SCHOOL_YEAR_END])
            ->orderBy('shift_date')
            ->get();
    }

    /**
     * @param  Collection<int, User>  $accounts
     */
    private function populateLeaveRequests(Collection $accounts, mixed $adminId): void
    {
        $employees = $accounts
            ->where('role', 'employee')
            ->sortBy(static fn (User $employee): int => crc32('school-year-2026-'.$employee->getKey()))
            ->take(count(self::LEAVE_REQUESTS))
            ->values();

        foreach ($employees as $index => $employee) {
            [$start, $end, $status, $reason, $reviewedAt] = self::LEAVE_REQUESTS[$index];
            $requestExists = LeaveRequest::query()
                ->where('user_id', $employee->getKey())
                ->whereDate('start_date', $start)
                ->whereDate('end_date', $end)
                ->where('reason', $reason)
                ->exists();

            if ($requestExists) {
                continue;
            }

            $createdAt = Carbon::parse($start, 'Asia/Manila')->subDays(7)->setTime(9, 0);
            $reviewedAt = $reviewedAt ? Carbon::parse($reviewedAt, 'Asia/Manila') : null;

            $employee->leaveRequests()->create([
                'leave_type' => $index % 2 === 0 ? 'Personal' : 'Vacation',
                'start_date' => $start,
                'end_date' => $end,
                'days_requested' => $this->weekdayCount($start, $end),
                'reason' => $reason,
                'status' => $status,
                'reviewed_by' => $status === 'Pending' ? null : $adminId,
                'reviewed_at' => $status === 'Pending' ? null : $reviewedAt,
                'created_at' => $createdAt,
                'updated_at' => $reviewedAt ?? $createdAt,
            ]);
        }
    }

    private function weekdayCount(string $start, string $end): int
    {
        $count = 0;
        $startDate = Carbon::parse($start, 'Asia/Manila');
        $endDate = Carbon::parse($end, 'Asia/Manila');

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            if ($date->isWeekday()) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  Collection<int, User>  $accounts
     * @param  Collection<int, EmployeeShift>  $shifts
     */
    private function populateAttendance(Collection $accounts, Collection $shifts, mixed $adminId): void
    {
        $userIds = $accounts->map(static fn (User $account): int => (int) $account->getKey())->all();
        $lastAttendanceDate = Carbon::today('Asia/Manila')->subDay();

        if ($lastAttendanceDate->lt(Carbon::parse(self::SCHOOL_YEAR_START, 'Asia/Manila'))) {
            return;
        }

        $existingByUserDate = AttendanceRecord::query()
            ->whereIn('user_id', $userIds)
            ->whereDate('attendance_date', '>=', self::SCHOOL_YEAR_START)
            ->whereDate('attendance_date', '<=', $lastAttendanceDate->toDateString())
            ->get()
            ->keyBy(static fn (AttendanceRecord $record): string => $record->user_id.'|'.$record->attendance_date->toDateString());
        $approvedLeaves = LeaveRequest::query()
            ->whereIn('user_id', $userIds)
            ->where('status', 'Approved')
            ->get(['user_id', 'start_date', 'end_date'])
            ->groupBy('user_id');
        $rows = [];
        $now = now();

        foreach ($shifts as $shift) {
            $date = $shift->shift_date->toDateString();

            if ($date > $lastAttendanceDate->toDateString()) {
                continue;
            }

            $key = $shift->user_id.'|'.$date;
            $existing = $existingByUserDate->get($key);

            if ($existing instanceof AttendanceRecord) {
                if ($existing->employee_shift_id === null) {
                    DB::table('attendance_records')
                        ->where('id', $existing->getKey())
                        ->whereNull('employee_shift_id')
                        ->update(['employee_shift_id' => $shift->getKey()]);
                }

                continue;
            }

            $isOnLeave = $approvedLeaves
                ->get($shift->user_id, collect())
                ->contains(static fn (LeaveRequest $leave): bool => $leave->start_date->toDateString() <= $date
                    && $leave->end_date->toDateString() >= $date);
            $isLate = (($shift->user_id * 31 + (int) $shift->shift_date->format('z') * 17) % 100) < 8;
            $timeIn = Carbon::parse($shift->start_time);

            if ($isLate) {
                $timeIn->addMinutes(5 + (($shift->user_id + (int) $shift->shift_date->format('z')) % 26));
            }

            $rows[] = [
                'user_id' => $shift->user_id,
                'employee_shift_id' => $shift->getKey(),
                'attendance_date' => $date,
                'time_in' => $isOnLeave ? null : $timeIn->format('H:i:s'),
                'time_out' => $isOnLeave ? null : Carbon::parse($shift->end_time)->format('H:i:s'),
                'status' => $isOnLeave ? 'On leave' : ($isLate ? 'Late' : 'Present'),
                'notes' => null,
                'recorded_by' => $adminId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('attendance_records')->insert($chunk);
        }
    }
}
