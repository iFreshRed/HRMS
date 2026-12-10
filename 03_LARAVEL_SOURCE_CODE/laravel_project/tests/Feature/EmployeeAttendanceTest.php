<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\EmployeeShift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EmployeeAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_save_time_in_and_time_out_for_a_shift_scheduled_today(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        $shift = EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => '2026-12-10',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'work' => 'Reception coverage',
        ]);
        $this->travelTo(Carbon::create(2026, 12, 10, 8, 15, 0, 'Asia/Manila'));

        $this->actingAs($employee)
            ->postJson(route('employee.attendance.time-in', $shift, absolute: false))
            ->assertCreated()
            ->assertJsonPath('record.time_in', '08:15')
            ->assertJsonPath('record.status', 'Late')
            ->assertJsonPath('record.work', 'Reception coverage');

        $this->travelTo(Carbon::create(2026, 12, 10, 17, 5, 0, 'Asia/Manila'));
        $this->postJson(route('employee.attendance.time-out', $shift, absolute: false))
            ->assertOk()
            ->assertJsonPath('record.time_out', '17:05');

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $employee->id,
            'employee_shift_id' => $shift->id,
            'attendance_date' => '2026-12-10 00:00:00',
            'time_in' => '08:15:00',
            'time_out' => '17:05:00',
            'status' => 'Late',
        ]);

        $this->postJson(route('employee.attendance.time-in', $shift, absolute: false))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attendance');
    }

    public function test_attendance_for_a_split_shift_is_one_session_and_excludes_the_break_from_hours(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        $staff = $this->createStaffFor('CCS');
        $shift = EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => '2026-12-10',
            'start_time' => '07:00',
            'break_start_time' => '11:30',
            'break_end_time' => '13:00',
            'end_time' => '16:30',
            'work' => 'Front desk coverage',
        ]);
        $this->travelTo(Carbon::create(2026, 12, 10, 7, 0, 0, 'Asia/Manila'));

        $this->actingAs($employee)
            ->postJson(route('employee.attendance.time-in', $shift, absolute: false))
            ->assertCreated();

        $this->travelTo(Carbon::create(2026, 12, 10, 16, 30, 0, 'Asia/Manila'));
        $this->postJson(route('employee.attendance.time-out', $shift, absolute: false))
            ->assertOk();

        $this->actingAs($staff)
            ->getJson(route('staff.attendance.updates', absolute: false))
            ->assertOk()
            ->assertJsonPath('records.0.scheduled', '7:00 AM – 11:30 AM · 1:00 PM – 4:30 PM')
            ->assertJsonPath('records.0.hours', '8h 00m');

        $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false).'#attendance')
            ->assertOk()
            ->assertSee('Scheduled: 7:00 AM – 11:30 AM · 1:00 PM – 4:30 PM');
    }

    public function test_employee_can_only_clock_for_their_own_shift_scheduled_today(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'department' => 'CCS']);
        $coworker = User::factory()->create(['role' => 'employee', 'department' => 'CCS']);
        $futureShift = EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => '2026-12-11',
            'start_time' => '08:00',
            'end_time' => '17:00',
        ]);
        $coworkerShift = EmployeeShift::create([
            'user_id' => $coworker->id,
            'shift_date' => '2026-12-10',
            'start_time' => '08:00',
            'end_time' => '17:00',
        ]);
        $this->travelTo(Carbon::create(2026, 12, 10, 8, 0, 0, 'Asia/Manila'));

        $this->actingAs($employee)
            ->postJson(route('employee.attendance.time-in', $coworkerShift, absolute: false))
            ->assertNotFound();

        $this->postJson(route('employee.attendance.time-in', $futureShift, absolute: false))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attendance');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_department_staff_receive_attendance_updates_only_for_their_department(): void
    {
        $staff = $this->createStaffFor('CCS');
        $otherStaff = $this->createStaffFor('NURSING');
        $employee = User::factory()->create([
            'name' => 'CCS Employee',
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        $otherEmployee = User::factory()->create([
            'name' => 'Nursing Employee',
            'role' => 'employee',
            'department' => 'NURSING',
        ]);
        $shift = EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => '2026-12-10',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'work' => 'Opening counter',
        ]);
        $otherShift = EmployeeShift::create([
            'user_id' => $otherEmployee->id,
            'shift_date' => '2026-12-10',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'work' => 'Patient intake',
        ]);
        $this->travelTo(Carbon::create(2026, 12, 10, 8, 15, 0, 'Asia/Manila'));

        $this->actingAs($employee)
            ->postJson(route('employee.attendance.time-in', $shift, absolute: false))
            ->assertCreated();

        AttendanceRecord::create([
            'user_id' => $otherEmployee->id,
            'employee_shift_id' => $otherShift->id,
            'attendance_date' => '2026-12-10',
            'time_in' => '09:00',
            'status' => 'Present',
            'recorded_by' => $otherEmployee->id,
        ]);

        $this->actingAs($staff)
            ->getJson(route('staff.attendance.updates', absolute: false))
            ->assertOk()
            ->assertJsonCount(1, 'records')
            ->assertJsonPath('records.0.employee', 'CCS Employee')
            ->assertJsonPath('records.0.work', 'Opening counter')
            ->assertJsonPath('records.0.scheduled', '8:00 AM – 5:00 PM')
            ->assertJsonPath('records.0.status', 'Clocked in · Late');

        $this->get(route('staff.workspace', absolute: false))
            ->assertOk()
            ->assertSee('CCS Dashboard')
            ->assertSee('Opening counter');

        $this->get(route('staff.workspace', ['section' => 'attendance'], absolute: false))
            ->assertOk()
            ->assertSee('CCS Employee')
            ->assertSee('Opening counter')
            ->assertDontSee('Nursing Employee');

        $this->actingAs($otherStaff)
            ->getJson(route('staff.attendance.updates', absolute: false))
            ->assertOk()
            ->assertJsonCount(1, 'records')
            ->assertJsonPath('records.0.employee', 'Nursing Employee');
    }

    public function test_employee_workspace_shows_their_attendance_controls_for_todays_shift(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => '2026-12-10',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'work' => 'Front desk',
        ]);
        $this->travelTo(Carbon::create(2026, 12, 10, 8, 0, 0, 'Asia/Manila'));

        $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false).'#attendance')
            ->assertOk()
            ->assertSee('Attendance')
            ->assertSee('Front desk')
            ->assertSee('Save attendance — Time in');
    }

    private function createStaffFor(string $departmentName): User
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'department' => $departmentName,
        ]);
        Department::query()
            ->where('name', $departmentName)
            ->firstOrFail()
            ->update(['staff_user_id' => $staff->id]);

        return $staff;
    }
}
