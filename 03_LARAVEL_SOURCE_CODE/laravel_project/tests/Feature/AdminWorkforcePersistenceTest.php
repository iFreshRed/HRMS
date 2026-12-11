<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\EmployeeShift;
use App\Models\PayrollGroup;
use App\Models\PayrollRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminWorkforcePersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_staff_accounts_include_profile_details_for_the_view_action(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create([
            'role' => 'staff',
            'contact_number' => '09171234567',
            'address' => 'Staff address',
            'gender' => 'Female',
            'salary_rate' => '25000.00',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertViewHas('staffAccounts', static fn ($accounts): bool => $accounts->contains(
                static fn (User $account): bool => $account->is($staff)
                    && $account->contact_number === '09171234567'
                    && $account->address === 'Staff address'
                    && $account->gender === 'Female'
                    && $account->salary_rate === '25000.00',
            ));
    }

    public function test_payroll_records_include_account_role_department_and_payroll_group(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payrollGroup = PayrollGroup::query()->firstOrCreate(['name' => 'Regular']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
            'payroll_group_id' => $payrollGroup->id,
        ]);
        PayrollRecord::query()->create([
            'user_id' => $employee->id,
            'period_start' => '2026-08-04',
            'period_end' => '2027-05-21',
            'basic_pay' => '42000.00',
            'deductions' => '500.00',
            'phic' => '300.00',
            'hdmf' => '200.00',
            'net_pay' => '41000.00',
            'status' => 'Draft',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertViewHas('payrollRecords', static fn ($records): bool => $records->contains(
                static fn (array $record): bool => $record['employeeId'] === $employee->id
                    && $record['role'] === 'employee'
                    && $record['department'] === 'CCS'
                    && $record['payrollGroup'] === 'Regular',
            ));
    }

    public function test_admin_can_create_update_and_delete_attendance_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee', 'department' => 'CCS']);

        $this->actingAs($admin)
            ->postJson(route('admin.attendance.store', absolute: false), [
                'user_id' => $employee->id,
                'attendance_date' => '2026-12-10',
                'time_in' => '08:15',
                'time_out' => '17:00',
                'status' => 'Late',
                'notes' => 'Traffic delay',
            ])
            ->assertCreated()
            ->assertJsonPath('hours', '8h 45m')
            ->assertJsonPath('status', 'Late');

        $record = AttendanceRecord::query()->firstOrFail();
        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'user_id' => $employee->id,
            'recorded_by' => $admin->id,
            'status' => 'Late',
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.attendance.store', absolute: false), [
                'user_id' => $employee->id,
                'attendance_date' => '2026-12-10',
                'time_in' => '08:00',
                'time_out' => '17:00',
                'status' => 'Present',
            ])
            ->assertOk()
            ->assertJsonPath('id', $record->id)
            ->assertJsonPath('status', 'Present');
        $this->assertDatabaseCount('attendance_records', 1);

        $this->patchJson(route('admin.attendance.update', $record, absolute: false), [
            'user_id' => $employee->id,
            'attendance_date' => '2026-12-11',
            'time_in' => '08:00',
            'time_out' => '17:00',
            'status' => 'Present',
        ])->assertOk();
        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'attendance_date' => '2026-12-11 00:00:00',
        ]);

        $this->deleteJson(route('admin.attendance.destroy', $record, absolute: false))
            ->assertOk();
        $this->assertDatabaseMissing('attendance_records', ['id' => $record->id]);
    }

    public function test_three_consecutive_scheduled_absences_mark_an_employee_inactive(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 10, 12, 0, 0, 'Asia/Manila'));
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee', 'department' => 'CCS']);
        $scheduledDates = ['2026-12-07', '2026-12-09', '2026-12-10'];

        foreach ($scheduledDates as $date) {
            EmployeeShift::create([
                'user_id' => $employee->id,
                'shift_date' => $date,
                'start_time' => '08:00',
                'end_time' => '17:00',
            ]);
        }

        foreach ($scheduledDates as $index => $date) {
            $response = $this->actingAs($admin)
                ->postJson(route('admin.attendance.store', absolute: false), [
                    'user_id' => $employee->id,
                    'attendance_date' => $date,
                    'status' => 'Absent',
                ])
                ->assertCreated();

            $response->assertJsonPath('employment_status_changed', $index === 2);
        }

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'employment_status' => 'Inactive',
            'account_status' => 'Inactive',
        ]);

        $middleRecord = AttendanceRecord::query()
            ->where('user_id', $employee->id)
            ->whereDate('attendance_date', '2026-12-09')
            ->firstOrFail();
        $this->patchJson(route('admin.attendance.update', $middleRecord, absolute: false), [
            'user_id' => $employee->id,
            'attendance_date' => '2026-12-09',
            'status' => 'Present',
        ])
            ->assertOk()
            ->assertJsonPath('employment_status', 'Inactive')
            ->assertJsonPath('employment_status_changed', false);
    }

    public function test_present_or_approved_leave_days_break_the_absence_streak(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 10, 12, 0, 0, 'Asia/Manila'));
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee', 'department' => 'CCS']);
        $leaveEmployee = User::factory()->create(['role' => 'employee', 'department' => 'CCS']);
        $scheduledDates = ['2026-12-07', '2026-12-08', '2026-12-09'];

        foreach ([$employee, $leaveEmployee] as $scheduledEmployee) {
            foreach ($scheduledDates as $date) {
                EmployeeShift::create([
                    'user_id' => $scheduledEmployee->id,
                    'shift_date' => $date,
                    'start_time' => '08:00',
                    'end_time' => '17:00',
                ]);
            }
        }

        $leaveEmployee->leaveRequests()->create([
            'leave_type' => 'Vacation',
            'start_date' => '2026-12-08',
            'end_date' => '2026-12-08',
            'days_requested' => 1,
            'reason' => 'Approved leave',
            'status' => 'Approved',
        ]);

        foreach ($scheduledDates as $index => $date) {
            $this->actingAs($admin)
                ->postJson(route('admin.attendance.store', absolute: false), [
                    'user_id' => $employee->id,
                    'attendance_date' => $date,
                    'status' => $index === 1 ? 'Present' : 'Absent',
                ])
                ->assertSuccessful();

            $this->postJson(route('admin.attendance.store', absolute: false), [
                'user_id' => $leaveEmployee->id,
                'attendance_date' => $date,
                'status' => 'Absent',
            ])->assertSuccessful();
        }

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'employment_status' => 'Active',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $leaveEmployee->id,
            'employment_status' => 'Active',
        ]);

        $middleRecord = AttendanceRecord::query()
            ->where('user_id', $employee->id)
            ->whereDate('attendance_date', '2026-12-08')
            ->firstOrFail();
        $this->patchJson(route('admin.attendance.update', $middleRecord, absolute: false), [
            'user_id' => $employee->id,
            'attendance_date' => '2026-12-08',
            'status' => 'Absent',
        ])
            ->assertOk()
            ->assertJsonPath('employment_status_changed', true);

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'employment_status' => 'Inactive',
        ]);
    }

    public function test_attendance_records_are_admin_only_and_reject_duplicate_update_dates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        $otherEmployee = User::factory()->create(['role' => 'employee']);
        $firstRecord = AttendanceRecord::create([
            'user_id' => $employee->id,
            'attendance_date' => '2026-12-10',
            'status' => 'Present',
        ]);
        AttendanceRecord::create([
            'user_id' => $otherEmployee->id,
            'attendance_date' => '2026-12-10',
            'status' => 'Present',
        ]);

        $this->actingAs($admin)
            ->patchJson(route('admin.attendance.update', $firstRecord, absolute: false), [
                'user_id' => $otherEmployee->id,
                'attendance_date' => '2026-12-10',
                'status' => 'Late',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->actingAs($employee)
            ->postJson(route('admin.attendance.store', absolute: false), [
                'user_id' => $employee->id,
                'attendance_date' => '2026-12-12',
                'status' => 'Present',
            ])
            ->assertForbidden();
    }

    public function test_department_changes_persist_and_keep_employee_assignments_in_sync(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'name' => 'Department Employee',
            'department' => 'CCS',
        ]);
        $department = Department::query()->where('name', 'CCS')->firstOrFail();

        $this->actingAs($admin)
            ->patchJson(route('admin.departments.update', $department, absolute: false), [
                'name' => 'Engineering',
                'code' => 'ENG',
                'description' => 'Engineering team',
                'staff_user_id' => $employee->id,
                'status' => 'Active',
                'color' => 'lavender',
            ])
            ->assertOk()
            ->assertJsonPath('name', 'Engineering');

        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'name' => 'Engineering',
            'code' => 'ENG',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'department' => 'Engineering',
        ]);

        $this->deleteJson(route('admin.departments.destroy', $department, absolute: false))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('department');

        $employee->update(['department' => null]);
        $employee->update(['role' => 'employee']);
        DB::table('departments')->where('id', $department->id)->update(['staff_user_id' => null]);
        $this->assertSame(0, $department->fresh()->employees()->count());
        $this->assertNull($department->fresh()->staff_user_id);
        $this->deleteJson(route('admin.departments.destroy', $department, absolute: false))
            ->assertOk();
        $this->assertDatabaseMissing('departments', ['id' => $department->id]);
    }

    public function test_payroll_is_persisted_with_server_calculated_net_pay_and_unique_periods(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);

        $response = $this->actingAs($admin)
            ->postJson(route('admin.payroll.store', absolute: false), [
                'user_id' => $employee->id,
                'period_start' => '2026-12-01',
                'period_end' => '2026-12-15',
                'basic_pay' => '45000.00',
                'deductions' => '2500.50',
                'phic' => '1000.00',
                'hdmf' => '500.00',
                'net_pay' => '999999.99',
                'status' => 'Draft',
            ]);

        $response->assertCreated()
            ->assertJsonPath('net', '40999.50')
            ->assertJsonPath('phic', '1000.00')
            ->assertJsonPath('hdmf', '500.00');
        $record = PayrollRecord::query()->firstOrFail();
        $this->assertDatabaseHas('payroll_records', [
            'id' => $record->id,
            'user_id' => $employee->id,
            'phic' => '1000.00',
            'hdmf' => '500.00',
            'net_pay' => '40999.50',
            'status' => 'Draft',
            'paid_at' => null,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.payroll.store', absolute: false), [
                'user_id' => $employee->id,
                'period_start' => '2026-12-01',
                'period_end' => '2026-12-15',
                'basic_pay' => '45000.00',
                'deductions' => '2500.50',
                'phic' => '1000.00',
                'hdmf' => '500.00',
                'status' => 'Draft',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->patchJson(route('admin.payroll.update', $record, absolute: false), [
            'user_id' => $employee->id,
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-15',
            'basic_pay' => '45000.00',
            'deductions' => '2500.50',
            'phic' => '1000.00',
            'hdmf' => '500.00',
            'status' => 'Paid',
        ])->assertOk();
        $this->assertDatabaseHas('payroll_records', [
            'id' => $record->id,
            'status' => 'Paid',
        ]);

        $this->deleteJson(route('admin.payroll.destroy', $record, absolute: false))
            ->assertOk();
        $this->assertDatabaseMissing('payroll_records', ['id' => $record->id]);
    }

    public function test_payroll_rejects_contributions_and_deductions_above_gross_pay(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($admin)
            ->postJson(route('admin.payroll.store', absolute: false), [
                'user_id' => $employee->id,
                'period_start' => '2026-12-01',
                'period_end' => '2026-12-15',
                'basic_pay' => '1000.00',
                'deductions' => '200.00',
                'phic' => '500.00',
                'hdmf' => '400.01',
                'status' => 'Draft',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('deductions');

        $this->assertDatabaseCount('payroll_records', 0);
    }

    public function test_admin_cannot_edit_employee_profile_and_deletion_cascades_to_workforce_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'name' => 'Original Employee',
            'employee_number' => 'EMP-0099',
            'department' => 'CCS',
        ]);
        Department::query()->where('name', 'CCS')->update(['lead_name' => 'Original Employee']);
        $employee->attendanceRecords()->create([
            'attendance_date' => '2026-12-10',
            'status' => 'Present',
        ]);
        $employee->payrollRecords()->create([
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-15',
            'basic_pay' => '1000.00',
            'deductions' => '0.00',
            'net_pay' => '1000.00',
            'status' => 'Draft',
        ]);

        $this->actingAs($admin)
            ->patchJson('/admin/employees/'.$employee->id, [
                'firstName' => 'Updated',
                'lastName' => 'Employee',
                'department' => 'NURSING',
            ])
            ->assertStatus(405);

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'name' => 'Original Employee',
            'department' => 'CCS',
        ]);

        $this->deleteJson(route('admin.employees.destroy', $employee, absolute: false))
            ->assertOk();
        $this->assertDatabaseMissing('attendance_records', ['user_id' => $employee->id]);
        $this->assertDatabaseMissing('payroll_records', ['user_id' => $employee->id]);
    }

    public function test_admin_dashboard_reports_only_database_backed_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'name' => 'Persisted Employee',
            'role' => 'employee',
            'employee_number' => 'EMP-0200',
            'department' => 'CCS',
            'job_title' => 'Engineer',
        ]);
        $employee->attendanceRecords()->create([
            'attendance_date' => '2026-12-10',
            'time_in' => '08:00',
            'time_out' => '17:00',
            'status' => 'Present',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee('Persisted Employee')
            ->assertSee('window.peopleSphereAttendanceRecords =', false)
            ->assertSee('window.peopleSpherePayrollRecords =', false)
            ->assertDontSee('Mary Faith Alicaway');
    }
}
