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

        $this->get(route('employee.workspace', absolute: false).'#attendance')
            ->assertOk()
            ->assertSee('data-attendance-action="time-out"', false)
            ->assertSee('>Time out</button>', false);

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

    public function test_staff_can_clock_for_their_shift_and_the_admin_attendance_workspace_receives_it(): void
    {
        $staff = $this->createStaffFor('CCS');
        $shift = EmployeeShift::create([
            'user_id' => $staff->id,
            'shift_date' => '2026-12-10',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'work' => 'Department lead coverage',
        ]);
        $this->travelTo(Carbon::create(2026, 12, 10, 7, 55, 0, 'Asia/Manila'));

        $this->actingAs($staff)
            ->get(route('staff.workspace', ['section' => 'my-attendance'], absolute: false))
            ->assertOk()
            ->assertSee('My Attendance')
            ->assertSee('data-staff-attendance-action="time-in"', false)
            ->assertSee('PHT · Asia/Manila');

        $this->postJson(route('employee.attendance.time-in', $shift, absolute: false))
            ->assertCreated()
            ->assertJsonPath('record.time_in', '07:55')
            ->assertJsonPath('message', 'Time in saved. Your attendance is visible in the Attendance workspace.');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->getJson(route('admin.attendance.updates', absolute: false))
            ->assertOk()
            ->assertJsonPath('records.0.name', $staff->name)
            ->assertJsonPath('records.0.in', '07:55')
            ->assertJsonPath('records.0.status', 'Present');

        $this->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee($staff->name);

        $this->actingAs($staff)
            ->getJson(route('admin.attendance.updates', absolute: false))
            ->assertForbidden();

        $this->travelTo(Carbon::create(2026, 12, 10, 17, 0, 0, 'Asia/Manila'));
        $this->postJson(route('employee.attendance.time-out', $shift, absolute: false))
            ->assertOk()
            ->assertJsonPath('record.time_out', '17:00');

        $this->actingAs($admin)
            ->getJson(route('admin.attendance.updates', absolute: false))
            ->assertOk()
            ->assertJsonPath('records.0.out', '17:00')
            ->assertJsonPath('records.0.hours', '9h 05m');

        $this->actingAs($staff)
            ->get(route('staff.workspace', ['section' => 'my-attendance'], absolute: false))
            ->assertOk()
            ->assertSee('Attendance saved')
            ->assertSee('Time in:')
            ->assertSee('Time out:');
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
        AttendanceRecord::create([
            'user_id' => $staff->id,
            'attendance_date' => '2026-12-10',
            'time_in' => '08:00',
            'status' => 'Present',
            'recorded_by' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->getJson(route('staff.attendance.updates', absolute: false))
            ->assertOk()
            ->assertJsonCount(2, 'records')
            ->assertJsonFragment([
                'employee' => 'CCS Employee',
                'department' => 'CCS',
                'type' => 'Employee',
                'work' => 'Opening counter',
                'scheduled' => '8:00 AM – 5:00 PM',
                'status' => 'Clocked in · Late',
            ])
            ->assertJsonFragment([
                'employee' => $staff->name,
                'department' => 'CCS',
                'type' => 'Staff',
                'work' => 'No assigned shift',
                'status' => 'Clocked in · Present',
            ])
            ->assertJsonMissing(['employee' => 'Nursing Employee']);

        $this->get(route('staff.workspace', absolute: false))
            ->assertOk()
            ->assertSee('CCS Dashboard')
            ->assertSee('Opening counter');

        $this->get(route('staff.workspace', ['section' => 'attendance'], absolute: false))
            ->assertOk()
            ->assertSee('CCS Employee')
            ->assertSee($staff->name)
            ->assertSee('<th>Department</th>', false)
            ->assertSee('<th>Account type</th>', false)
            ->assertSee('Opening counter')
            ->assertDontSee('Nursing Employee');

        $this->actingAs($otherStaff)
            ->getJson(route('staff.attendance.updates', absolute: false))
            ->assertOk()
            ->assertJsonCount(1, 'records')
            ->assertJsonPath('records.0.employee', 'Nursing Employee')
            ->assertJsonPath('records.0.department', 'NURSING')
            ->assertJsonPath('records.0.type', 'Employee');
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
            ->assertSee('data-attendance-action="time-in"', false)
            ->assertSee('>Time in</button>', false)
            ->assertSee('data-attendance-clock', false)
            ->assertSee('data-timezone="Asia/Manila"', false)
            ->assertSee('PHT · Asia/Manila')
            ->assertDontSee('Save attendance — Time in');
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
