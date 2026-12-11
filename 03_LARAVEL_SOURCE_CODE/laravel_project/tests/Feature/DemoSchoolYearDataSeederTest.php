<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\EmployeeShift;
use App\Models\LeaveRequest;
use App\Models\User;
use Database\Seeders\DemoSchoolYearDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DemoSchoolYearDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_year_demo_data_fills_profiles_and_idempotently_creates_shifts_leaves_and_attendance(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 06:58:00', 'Asia/Manila'));

        try {
            $admin = User::factory()->create(['role' => 'admin']);
            $accounts = collect();

            for ($index = 1; $index <= 5; $index++) {
                $accounts->push(User::factory()->create([
                    'name' => "Demo Employee {$index} Sample",
                    'employee_number' => sprintf('EMP-DEMO-%02d', $index),
                    'department' => 'CCS',
                    'contact_number' => $index === 1 ? '09123456789' : null,
                    'address' => $index === 1 ? 'Existing address' : null,
                    'role' => 'employee',
                ]));
            }

            for ($index = 1; $index <= 2; $index++) {
                $accounts->push(User::factory()->create([
                    'name' => "Demo Staff {$index} Sample",
                    'employee_number' => sprintf('STF-DEMO-%02d', $index),
                    'department' => 'CCS',
                    'role' => 'staff',
                ]));
            }

            $existingShift = EmployeeShift::query()->create([
                'user_id' => $accounts[0]->id,
                'shift_date' => '2026-12-10',
                'start_time' => '08:00',
                'end_time' => '17:00',
                'work' => 'Existing shift',
            ]);
            $existingLinkedAttendance = AttendanceRecord::query()->create([
                'user_id' => $accounts[0]->id,
                'employee_shift_id' => $existingShift->id,
                'attendance_date' => '2026-12-10',
                'time_in' => '08:43',
                'time_out' => '17:00',
                'status' => 'Late',
                'recorded_by' => $admin->id,
            ]);
            $existingUnlinkedAttendance = AttendanceRecord::query()->create([
                'user_id' => $accounts[1]->id,
                'attendance_date' => '2026-12-10',
                'time_in' => '08:00',
                'time_out' => '17:00',
                'status' => 'Present',
                'recorded_by' => $admin->id,
            ]);

            $seeder = app(DemoSchoolYearDataSeeder::class);
            $seeder->run();

            $this->assertSame(7, User::query()->whereIn('role', ['employee', 'staff'])->count());
            $this->assertSame(7 * 209, EmployeeShift::query()
                ->whereBetween('shift_date', ['2026-08-04', '2027-05-22'])
                ->count());
            $this->assertSame(5, LeaveRequest::query()->count());

            foreach ($accounts as $account) {
                $account->refresh();
                $this->assertNotEmpty($account->first_name);
                $this->assertNotEmpty($account->last_name);
                $this->assertNotEmpty($account->contact_number);
                $this->assertNotEmpty($account->address);
                $this->assertNotEmpty($account->gender);
                $this->assertNotNull($account->date_of_birth);
                $this->assertNotNull($account->hire_date);
                $this->assertNotNull($account->position_id);
                $this->assertNotNull($account->payroll_group_id);
                $this->assertNotNull($account->salary_rate);
                $this->assertSame(209, EmployeeShift::query()->where('user_id', $account->id)->count());
            }

            $this->assertSame('09123456789', $accounts[0]->fresh()->contact_number);
            $this->assertSame('Existing address', $accounts[0]->fresh()->address);
            $this->assertDatabaseHas('employee_shifts', [
                'user_id' => $accounts[0]->id,
                'shift_date' => '2026-08-04',
                'start_time' => '08:00',
                'break_start_time' => '12:00',
                'break_end_time' => '13:00',
                'end_time' => '17:00',
            ]);

            $attendanceWeekdays = 0;
            for (
                $date = Carbon::parse('2026-08-04', 'Asia/Manila');
                $date->lte(Carbon::parse('2026-12-10', 'Asia/Manila'));
                $date->addDay()
            ) {
                if ($date->isWeekday()) {
                    $attendanceWeekdays++;
                }
            }

            $this->assertSame(7 * $attendanceWeekdays, AttendanceRecord::query()->count());
            $this->assertSame(0, AttendanceRecord::query()->whereDate('attendance_date', '>', '2026-12-10')->count());
            $this->assertGreaterThan(0, AttendanceRecord::query()->where('status', 'On leave')->count());
            $this->assertGreaterThan(0, AttendanceRecord::query()->where('status', 'Late')->count());
            $this->assertSame(0, AttendanceRecord::query()->whereNull('recorded_by')->count());
            $this->assertSame($existingShift->id, $existingLinkedAttendance->fresh()->employee_shift_id);
            $this->assertNotNull($existingUnlinkedAttendance->fresh()->employee_shift_id);

            $seeder->run();

            $this->assertSame(7 * 209, EmployeeShift::query()
                ->whereBetween('shift_date', ['2026-08-04', '2027-05-22'])
                ->count());
            $this->assertSame(5, LeaveRequest::query()->count());
            $this->assertSame(7 * $attendanceWeekdays, AttendanceRecord::query()->count());
            $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
        } finally {
            Carbon::setTestNow();
        }
    }
}
