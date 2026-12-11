<?php

namespace Tests\Feature;

use App\Models\CompanyHoliday;
use App\Models\Department;
use App\Models\EmployeeShift;
use App\Models\PayrollGroup;
use App\Models\PayrollRecord;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminOrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_payroll_setup_lists_only_accounts_with_zero_or_unset_salary_rates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $unsetRateAccount = User::factory()->create([
            'role' => 'employee',
            'salary_rate' => null,
        ]);
        $zeroRateAccount = User::factory()->create([
            'role' => 'staff',
            'salary_rate' => '0.00',
        ]);
        $configuredAccount = User::factory()->create([
            'role' => 'staff',
            'salary_rate' => '2000.00',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.organization.index', absolute: false))
            ->assertOk()
            ->assertSee($unsetRateAccount->name)
            ->assertSee($zeroRateAccount->name)
            ->assertDontSee($configuredAccount->name)
            ->assertSee('<th scope="col">Pay period</th>', false)
            ->assertSee('<th scope="col">Other deductions</th>', false)
            ->assertSee('<th scope="col">PHIC</th>', false)
            ->assertSee('<th scope="col">HDMF</th>', false)
            ->assertSee('<th scope="col">Net pay</th>', false)
            ->assertSee('<th scope="col">Status</th>', false)
            ->assertViewHas('accountOptions', static fn ($options): bool => $options->contains($unsetRateAccount)
                && $options->contains($zeroRateAccount)
                && ! $options->contains($configuredAccount));

        $this->actingAs($admin)
            ->patch(route('admin.payroll-setup.accounts.update', $configuredAccount, absolute: false), [
                'user_id' => $configuredAccount->id,
            ])
            ->assertNotFound();
    }

    public function test_accounting_staff_can_use_payroll_setup_for_company_accounts(): void
    {
        $accountingStaff = User::factory()->create([
            'role' => 'staff',
            'department' => 'ACCOUNTING',
        ]);
        $accountingDepartment = Department::query()->where('name', 'ACCOUNTING')->firstOrFail();
        $accountingDepartment->update(['staff_user_id' => $accountingStaff->id]);
        $otherStaff = User::factory()->create([
            'role' => 'staff',
            'department' => 'CCS',
        ]);
        Department::query()->where('name', 'CCS')->firstOrFail()
            ->update(['staff_user_id' => $otherStaff->id]);
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'NURSING',
            'salary_rate' => '0.00',
        ]);
        EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => Carbon::today('Asia/Manila')->addDays(2)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '17:00',
            'work' => 'Scheduled work',
        ]);

        $this->actingAs($accountingStaff)
            ->get(route('admin.organization.index', absolute: false))
            ->assertOk()
            ->assertSee('Accounting workspace')
            ->assertSee('Payroll Setup')
            ->assertSee('Payroll records')
            ->assertSee($employee->name)
            ->assertViewHas('workspaceDepartment', static fn ($department): bool => $department->is($accountingDepartment));

        $this->from(route('admin.organization.index', absolute: false))
            ->patch(route('admin.payroll-setup.accounts.update', $employee, absolute: false), [
                'user_id' => $employee->id,
                'position' => 'Nursing Associate',
                'salary_rate' => '25000.00',
                'basic_pay' => '25000.00',
                'deductions' => '1000.00',
                'phic' => '500.00',
                'hdmf' => '200.00',
                'status' => 'Draft',
            ])
            ->assertRedirect(route('admin.organization.index', absolute: false));
        $this->assertDatabaseHas('payroll_records', [
            'user_id' => $employee->id,
            'recorded_by' => $accountingStaff->id,
            'net_pay' => '23300.00',
        ]);

        $this->actingAs($otherStaff)
            ->get(route('admin.organization.index', absolute: false))
            ->assertForbidden();
        $this->patch(route('admin.payroll-setup.accounts.update', $employee, absolute: false), [
            'user_id' => $employee->id,
            'salary_rate' => '25000.00',
        ])->assertForbidden();
    }

    public function test_admin_can_manage_positions_payroll_groups_and_company_holidays(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        $staff = User::factory()->create([
            'role' => 'staff',
            'name' => 'Department Staff',
            'department' => 'Human Resources',
        ]);
        $setupGroup = PayrollGroup::query()->create(['name' => 'Payroll Setup Test Group']);
        $employee->update(['payroll_group_id' => $setupGroup->id]);
        $shiftStart = Carbon::today('Asia/Manila')->addDays(2);
        $shiftEnd = Carbon::today('Asia/Manila')->addDays(10);
        foreach ([$shiftStart, $shiftEnd] as $shiftDate) {
            EmployeeShift::create([
                'user_id' => $employee->id,
                'shift_date' => $shiftDate->toDateString(),
                'start_time' => '08:00',
                'end_time' => '17:00',
                'work' => 'Scheduled work',
            ]);
        }

        $page = $this->actingAs($admin)
            ->get(route('admin.organization.index', absolute: false))
            ->assertOk();
        $page
            ->assertSee('Payroll Setup')
            ->assertSee('Payroll setup by account')
            ->assertSee('data-open-payroll-setup', false)
            ->assertSee('Save setup and record')
            ->assertDontSee('name="period_start"', false)
            ->assertDontSee('name="period_end"', false)
            ->assertSee('name="basic_pay"', false)
            ->assertSee('data-department-filter', false)
            ->assertSee('<option value="Human Resources">Human Resources</option>', false)
            ->assertSee('data-department="Human Resources"', false)
            ->assertDontSee('name="payroll_group_id"', false)
            ->assertSee('Edit account setup')
            ->assertSee($employee->name)
            ->assertSee($staff->name)
            ->assertSee('Human Resources')
            ->assertSee('name="role"', false)
            ->assertDontSee('Manage positions and payroll groups')
            ->assertDontSee('Manage company holidays')
            ->assertDontSee('id="newPosition"', false)
            ->assertDontSee('id="newPayrollGroup"', false)
            ->assertDontSee('Add holiday');
        $this->assertSame(1, substr_count((string) $page->getContent(), 'data-open-payroll-setup='));

        $this->get(route('admin.organization.index', ['search' => 'Human Resources'], absolute: false))
            ->assertOk()
            ->assertSee('<strong>'.$staff->name.'</strong>', false)
            ->assertDontSee('<strong>'.$employee->name.'</strong>', false);

        $this->get(route('admin.organization.index', ['role' => 'staff'], absolute: false))
            ->assertOk()
            ->assertSee('<strong>'.$staff->name.'</strong>', false)
            ->assertDontSee('<strong>'.$employee->name.'</strong>', false);

        EmployeeShift::create([
            'user_id' => $staff->id,
            'shift_date' => Carbon::today('Asia/Manila')->addDays(3)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '17:00',
            'work' => 'Scheduled work',
        ]);

        $this->post(route('admin.positions.store', absolute: false), ['name' => 'HR Officer'])
            ->assertRedirect();
        $position = Position::query()->where('name', 'HR Officer')->firstOrFail();

        $this->patch(route('admin.payroll-setup.accounts.update', $employee, absolute: false), [
            'user_id' => $employee->id,
            'position' => 'HR Officer',
            'salary_rate' => '50000.00',
            'basic_pay' => '50000.00',
            'deductions' => '1000.00',
            'phic' => '500.00',
            'hdmf' => '200.00',
            'status' => 'Draft',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'position_id' => $position->id,
            'job_title' => 'HR Officer',
            'payroll_group_id' => $setupGroup->id,
            'salary_rate' => '50000.00',
        ]);
        $payrollRecord = PayrollRecord::query()->firstOrFail();
        $this->assertDatabaseHas('payroll_records', [
            'user_id' => $employee->id,
            'basic_pay' => '50000.00',
            'net_pay' => '48300.00',
            'status' => 'Draft',
            'recorded_by' => $admin->id,
        ]);
        $this->assertSame($shiftStart->toDateString(), $payrollRecord->period_start->toDateString());
        $this->assertSame($shiftEnd->toDateString(), $payrollRecord->period_end->toDateString());
        $this->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee('48300.00')
            ->assertViewHas('payrollRecords', static fn ($records): bool => $records->contains(
                static fn (array $record): bool => $record['employeeId'] === $employee->id,
            ));

        $this->get(route('admin.organization.index', absolute: false))
            ->assertOk()
            ->assertDontSee('<strong>'.$employee->name.'</strong>', false)
            ->assertSee('<strong>'.$staff->name.'</strong>', false)
            ->assertSee('Accounts awaiting salary setup')
            ->assertViewHas('accountOptions', static fn ($options): bool => ! $options->contains(
                static fn (User $account): bool => $account->is($employee),
            ));

        $this->deleteJson(route('admin.payroll.destroy', $payrollRecord, absolute: false))
            ->assertOk();

        $this->get(route('admin.organization.index', absolute: false))
            ->assertOk()
            ->assertDontSee('<strong>'.$employee->name.'</strong>', false)
            ->assertViewHas('accountOptions', static fn ($options): bool => $options->contains(
                static fn (User $account): bool => $account->is($staff),
            ));

        $this->patch(route('admin.payroll-setup.accounts.update', $staff, absolute: false), [
            'user_id' => $staff->id,
            'position' => 'People Operations Specialist',
            'salary_rate' => '15000.00',
            'basic_pay' => '12500.00',
            'deductions' => '0.00',
            'phic' => '0.00',
            'hdmf' => '0.00',
            'status' => 'Draft',
        ])->assertRedirect();
        $this->assertDatabaseHas('payroll_records', [
            'user_id' => $staff->id,
            'basic_pay' => '12500.00',
            'net_pay' => '12500.00',
        ]);
        $staffPayrollRecord = PayrollRecord::query()->where('user_id', $staff->id)->firstOrFail();
        $this->deleteJson(route('admin.payroll.destroy', $staffPayrollRecord, absolute: false))
            ->assertOk();
        $this->get(route('admin.organization.index', absolute: false))
            ->assertOk()
            ->assertDontSee('<strong>'.$staff->name.'</strong>', false)
            ->assertViewHas('accountOptions', static fn ($options): bool => ! $options->contains(
                static fn (User $account): bool => $account->is($staff),
            ));

        $this->patch(route('admin.positions.update', $position, absolute: false), ['name' => 'People Officer'])
            ->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'position_id' => $position->id,
            'job_title' => 'People Officer',
        ]);

        $this->post(route('admin.payroll-groups.store', absolute: false), ['name' => 'Seasonal'])
            ->assertRedirect();
        $payrollGroup = PayrollGroup::query()->where('name', 'Seasonal')->firstOrFail();
        $this->patch(route('admin.payroll-groups.update', $payrollGroup, absolute: false), ['name' => 'Seasonal Staff'])
            ->assertRedirect();
        $payrollGroup->refresh();
        $employee->update(['payroll_group_id' => $payrollGroup->id]);
        $this->delete(route('admin.payroll-groups.destroy', $payrollGroup, absolute: false))
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $employee->id, 'payroll_group_id' => null]);

        $this->post(route('admin.company-holidays.store', absolute: false), [
            'name' => 'Company Foundation Day',
            'holiday_date' => '2026-12-12',
            'type' => 'Special',
        ])->assertRedirect();
        $holiday = CompanyHoliday::query()->firstOrFail();
        $this->patch(route('admin.company-holidays.update', $holiday, absolute: false), [
            'name' => 'Company Planning Day',
            'holiday_date' => '2026-12-12',
            'type' => 'Regular',
        ])->assertRedirect();
        $holiday->refresh();
        $this->assertDatabaseHas('company_holidays', [
            'id' => $holiday->id,
            'name' => 'Company Planning Day',
            'type' => 'Regular',
        ]);
        $this->assertSame('2026-12-12', $holiday->holiday_date->toDateString());
        $this->delete(route('admin.company-holidays.destroy', $holiday, absolute: false))
            ->assertRedirect();
        $this->assertDatabaseMissing('company_holidays', ['id' => $holiday->id]);

        $this->delete(route('admin.positions.destroy', $position, absolute: false))
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $employee->id, 'position_id' => null, 'job_title' => null]);
    }

    public function test_organization_management_is_admin_only_and_rejects_duplicate_holiday_names_per_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        $staff = User::factory()->create(['role' => 'staff']);
        CompanyHoliday::query()->create([
            'name' => 'Company Foundation Day',
            'holiday_date' => '2026-12-12',
            'type' => 'Special',
        ]);

        $this->actingAs($employee)
            ->get(route('admin.organization.index', absolute: false))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.payroll-setup.accounts.update', $admin, absolute: false), [
                'position' => 'Invalid target',
                'payroll_group_id' => null,
                'salary_rate' => null,
            ])
            ->assertNotFound();

        $this->actingAs($employee)
            ->patch(route('admin.payroll-setup.accounts.update', $staff, absolute: false), [
                'position' => 'Unauthorized update',
                'payroll_group_id' => null,
                'salary_rate' => null,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->from(route('admin.organization.index', absolute: false))
            ->post(route('admin.company-holidays.store', absolute: false), [
                'name' => 'Company Foundation Day',
                'holiday_date' => '2026-12-12',
                'type' => 'Regular',
            ])
            ->assertRedirect(route('admin.organization.index', absolute: false))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('company_holidays', 1);
    }

    public function test_payroll_setup_uses_team_member_for_missing_positions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'job_title' => null,
            'position_id' => null,
        ]);
        $staff = User::factory()->create([
            'role' => 'staff',
            'job_title' => null,
            'position_id' => null,
        ]);

        $migration = require database_path('migrations/2026_12_12_000002_default_missing_positions_to_team_member.php');
        $migration->up();

        $this->assertDatabaseHas('users', ['id' => $employee->id, 'job_title' => 'Team member']);
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'job_title' => 'Team member']);

        EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => Carbon::today('Asia/Manila')->addDay()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '17:00',
            'work' => 'Scheduled work',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.payroll-setup.accounts.update', $employee, absolute: false), [
                'user_id' => $employee->id,
                'position' => '',
                'salary_rate' => '1000.00',
                'basic_pay' => '1000.00',
                'deductions' => '0.00',
                'phic' => '0.00',
                'hdmf' => '0.00',
                'status' => 'Draft',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $employee->id, 'job_title' => 'Team member']);
    }

    public function test_invalid_payroll_record_does_not_partially_update_account_setup(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'job_title' => 'Existing position',
            'salary_rate' => '0.00',
        ]);
        EmployeeShift::create([
            'user_id' => $employee->id,
            'shift_date' => Carbon::today('Asia/Manila')->addDay()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '17:00',
            'work' => 'Scheduled work',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.organization.index', absolute: false))
            ->patch(route('admin.payroll-setup.accounts.update', $employee, absolute: false), [
                'user_id' => $employee->id,
                'position' => 'Updated position',
                'salary_rate' => '30000.00',
                'basic_pay' => '1000.00',
                'deductions' => '901.00',
                'phic' => '100.00',
                'hdmf' => '0.00',
                'status' => 'Draft',
            ])
            ->assertRedirect(route('admin.organization.index', absolute: false))
            ->assertSessionHasErrors('deductions');

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'job_title' => 'Existing position',
            'salary_rate' => '0.00',
        ]);
        $this->assertDatabaseCount('payroll_records', 0);
    }

    public function test_payroll_setup_requires_scheduled_shifts_when_period_fields_are_not_submitted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'salary_rate' => '0.00',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.organization.index', absolute: false))
            ->patch(route('admin.payroll-setup.accounts.update', $employee, absolute: false), [
                'user_id' => $employee->id,
                'position' => 'Updated position',
                'salary_rate' => '30000.00',
                'basic_pay' => '1000.00',
                'deductions' => '0.00',
                'phic' => '0.00',
                'hdmf' => '0.00',
                'status' => 'Draft',
            ])
            ->assertRedirect(route('admin.organization.index', absolute: false))
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'job_title' => null,
            'salary_rate' => '0.00',
        ]);
        $this->assertDatabaseCount('payroll_records', 0);
    }

    public function test_payroll_setup_displays_the_same_default_position_as_the_employees_workspace(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create([
            'role' => 'employee',
            'job_title' => null,
            'position_id' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.organization.index', absolute: false))
            ->assertOk()
            ->assertSee('data-position="Team member"', false);
    }
}
