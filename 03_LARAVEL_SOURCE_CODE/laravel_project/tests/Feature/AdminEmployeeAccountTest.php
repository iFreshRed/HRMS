<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\PayrollGroup;
use App\Models\Position;
use App\Models\User;
use App\Notifications\VerifySecondaryEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminEmployeeAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_workspace_exposes_staff_accounts_for_the_separate_staff_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $regularPayrollGroup = PayrollGroup::query()->where('name', 'Regular')->firstOrFail();
        $position = Position::query()->create(['name' => 'HR Officer']);
        User::factory()->create([
            'name' => 'Staff Account Holder',
            'email' => 'staff.account@example.com',
            'employee_number' => 'STF-0001',
            'department' => 'CCS',
            'employment_status' => 'Active',
            'role' => 'staff',
            'payroll_group_id' => $regularPayrollGroup->id,
        ]);
        User::factory()->create([
            'name' => 'Positioned Staff Account',
            'email' => 'positioned.staff@example.com',
            'role' => 'staff',
            'position_id' => $position->id,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee('data-section="staff-accounts"', false)
            ->assertSee('data-icon="staff-accounts"', false)
            ->assertSee('window.peopleSphereStaffAccounts =', false)
            ->assertSee('Staff Account Holder')
            ->assertSee('staff.account@example.com')
            ->assertViewHas('staffAccounts', static function ($accounts): bool {
                $defaultPositionStaff = $accounts->firstWhere('email', 'staff.account@example.com');
                $assignedPositionStaff = $accounts->firstWhere('email', 'positioned.staff@example.com');

                return $defaultPositionStaff instanceof User
                    && $defaultPositionStaff->positionTitle() === 'Team member'
                    && $defaultPositionStaff->payrollGroup?->name === 'Regular'
                    && $assignedPositionStaff instanceof User
                    && $assignedPositionStaff->positionTitle() === 'HR Officer';
            });
    }

    public function test_dashboard_includes_the_assigned_payroll_group_for_each_employee(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payrollGroup = PayrollGroup::query()->create(['name' => 'Account Workspace Payroll Group']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'payroll_group_id' => $payrollGroup->id,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee('window.peopleSphereEmployeeAccounts =', false)
            ->assertViewHas('employeeAccounts', static fn ($accounts): bool => $accounts->contains(
                static fn (array $account): bool => $account['id'] === $employee->id
                    && $account['payroll_group'] === $payrollGroup->name,
            ));
    }

    public function test_payroll_group_migration_assigns_existing_employees_only_to_the_requested_groups(): void
    {
        $groupIds = PayrollGroup::query()
            ->whereIn('name', ['Part-time', 'Probationary', 'Regular'])
            ->pluck('id', 'name');
        $preassignedEmployee = User::factory()->create([
            'role' => 'employee',
            'payroll_group_id' => $groupIds['Regular'],
        ]);
        $employees = User::factory()->count(3)->create([
            'role' => 'employee',
            'payroll_group_id' => null,
        ]);
        $staff = User::factory()->create(['role' => 'staff', 'payroll_group_id' => null]);

        $migration = require database_path('migrations/2026_12_12_000003_randomly_assign_payroll_groups_to_existing_employees.php');
        $migration->up();

        $allowedGroupIds = $groupIds->values()->map(static fn ($id): int => (int) $id)->all();
        foreach ($employees as $employee) {
            $this->assertContains((int) $employee->fresh()->payroll_group_id, $allowedGroupIds);
        }
        $this->assertSame($groupIds['Regular'], $preassignedEmployee->fresh()->payroll_group_id);
        $this->assertNull($staff->fresh()->payroll_group_id);

        $assignments = $employees->mapWithKeys(static fn (User $employee): array => [
            $employee->id => $employee->fresh()->payroll_group_id,
        ]);
        $migration->up();
        $this->assertEquals($assignments, $employees->mapWithKeys(static fn (User $employee): array => [
            $employee->id => $employee->fresh()->payroll_group_id,
        ]));

        $createdLater = User::factory()->create(['role' => 'employee', 'payroll_group_id' => null]);
        $this->assertNull($createdLater->fresh()->payroll_group_id);
    }

    public function test_payroll_group_migration_sets_all_existing_staff_accounts_to_regular(): void
    {
        $regularPayrollGroup = PayrollGroup::query()->where('name', 'Regular')->firstOrFail();
        $partTimePayrollGroup = PayrollGroup::query()->where('name', 'Part-time')->firstOrFail();
        $staff = User::factory()->create([
            'role' => 'staff',
            'payroll_group_id' => $partTimePayrollGroup->id,
        ]);
        $unassignedStaff = User::factory()->create(['role' => 'staff', 'payroll_group_id' => null]);
        $employee = User::factory()->create([
            'role' => 'employee',
            'payroll_group_id' => $partTimePayrollGroup->id,
        ]);

        $migration = require database_path('migrations/2026_12_12_000004_set_staff_payroll_group_to_regular.php');
        $migration->up();

        $this->assertSame($regularPayrollGroup->id, $staff->fresh()->payroll_group_id);
        $this->assertSame($regularPayrollGroup->id, $unassignedStaff->fresh()->payroll_group_id);
        $this->assertSame($partTimePayrollGroup->id, $employee->fresh()->payroll_group_id);
    }

    public function test_admin_can_create_an_employee_account_that_can_sign_in(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $position = Position::query()->create(['name' => 'HR Officer']);
        $payrollGroup = PayrollGroup::query()->where('name', 'Regular')->firstOrFail();
        $temporaryPassword = 'temporary-password';

        $this->actingAs($admin)
            ->get(route('admin.employees.create', absolute: false))
            ->assertOk()
            ->assertSee('Create an employee account for them to sign in.')
            ->assertSee('Temporary password')
            ->assertDontSee('Monthly salary rate')
            ->assertDontSee('name="salary_rate"', false)
            ->assertSee("Automatically set to today's date when the account is created.", false)
            ->assertSee('id="hire_date" type="date" value="'.now('Asia/Manila')->toDateString().'" readonly', false)
            ->assertDontSee('name="hire_date"', false)
            ->assertSee('workspace-selects.js')
            ->assertSee('class="employee-select"', false)
            ->assertSee('Select department')
            ->assertSee('Team member (default)')
            ->assertSee('CCS');

        $response = $this->post(route('admin.employees.store', absolute: false), [
            'firstName' => 'Taylor',
            'middleName' => 'Morgan',
            'lastName' => 'Employee',
            'employeeNo' => 'EMP-0033',
            'email' => 'taylor@example.com',
            'department' => 'CCS',
            'position_id' => $position->id,
            'payroll_group_id' => $payrollGroup->id,
            'hire_date' => '2025-01-15',
            'contact_number' => '+639171234567',
            'address' => '123 Example Street',
            'gender' => 'Prefer not to say',
            'password' => $temporaryPassword,
            'password_confirmation' => $temporaryPassword,
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'name' => 'Taylor Morgan Employee',
            'first_name' => 'Taylor',
            'middle_name' => 'Morgan',
            'last_name' => 'Employee',
            'employee_number' => 'EMP-0033',
            'email' => 'taylor@example.com',
            'department' => 'CCS',
            'position_id' => $position->id,
            'payroll_group_id' => $payrollGroup->id,
            'salary_rate' => null,
            'salary_rate_basis' => 'monthly',
            'contact_number' => '+639171234567',
            'address' => '123 Example Street',
            'gender' => 'Prefer not to say',
            'role' => 'employee',
        ]);
        $createdEmployee = User::query()->where('email', 'taylor@example.com')->firstOrFail();
        $this->assertSame(now('Asia/Manila')->toDateString(), $createdEmployee->hire_date->toDateString());
        $this->assertSame('Account created', $createdEmployee->notifications()->firstOrFail()->data['title']);

        $this->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee('window.peopleSphereEmployeeAccounts =', false)
            ->assertSee('Taylor Morgan Employee')
            ->assertSee('taylor@example.com')
            ->assertSee('EMP-0033');

        $employee = User::query()->where('email', 'taylor@example.com')->firstOrFail();
        $this->assertTrue(Hash::check($temporaryPassword, $employee->password));

        $this->post(route('logout', absolute: false));
        $this->post(route('login', absolute: false), [
            'email' => 'taylor@example.com',
            'password' => $temporaryPassword,
        ])->assertRedirect(route('employee.workspace', absolute: false));
        $this->assertAuthenticatedAs($employee);
        $this->get(route('employee.workspace', absolute: false))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('href="'.route('profile.show', absolute: false).'"', false)
            ->assertDontSee('data-employee-section="profile"', false)
            ->assertDontSee('data-section="profile"', false)
            ->assertSee('data-section="roster"', false)
            ->assertSee('data-section="documents"', false)
            ->assertSee('data-section="payslips"', false)
            ->assertSee('data-section="leave-request"', false);
        $this->get(route('profile.show', absolute: false))
            ->assertOk()
            ->assertSee('Department:')
            ->assertSee('CCS')
            ->assertSee('HR Officer')
            ->assertSee('Regular');

    }

    public function test_account_management_lists_filterable_employee_accounts_and_links_to_account_creation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'name' => 'Account List Employee',
            'email' => 'account-list@example.com',
            'employee_number' => 'EMP-0810',
            'department' => 'CCS',
            'employment_status' => 'Active',
            'role' => 'employee',
        ]);
        $regularPayrollGroup = PayrollGroup::query()->where('name', 'Regular')->firstOrFail();
        $employee->update(['payroll_group_id' => $regularPayrollGroup->id]);
        User::factory()->create([
            'name' => 'Inactive Other Department',
            'email' => 'inactive@example.com',
            'department' => 'NURSING',
            'employment_status' => 'Inactive',
            'role' => 'employee',
        ]);
        User::factory()->create([
            'name' => 'Staff Directory Account',
            'email' => 'staff@example.com',
            'department' => 'CCS',
            'role' => 'staff',
        ]);
        User::factory()->create([
            'name' => 'Other Staff Account',
            'email' => 'other-staff@example.com',
            'department' => 'NURSING',
            'employment_status' => 'Inactive',
            'role' => 'staff',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.account-management.index', absolute: false))
            ->assertOk()
            ->assertSee('Account Management')
            ->assertSee('workspace-selects.js')
            ->assertSeeInOrder(['class="brand"', 'href="'.route('profile.show', absolute: false).'"', 'class="sidebar-divider"', '<div class="sidebar-section-label">workspace</div>', '<nav class="nav"', 'id="sidebarLogoutForm"'], false)
            ->assertSeeInOrder(['data-section="dashboard"', 'href="'.route('admin.account-management.index', absolute: false).'"'], false)
            ->assertSee('href="'.route('admin.account-management.index', absolute: false).'"', false)
            ->assertDontSee('data-section="account-management"', false)
            ->assertSee('Account List Employee')
            ->assertSee('account-list@example.com')
            ->assertSee('Staff accounts')
            ->assertSee('Staff Directory Account')
            ->assertSee('Other Staff Account')
            ->assertSee('minlength="4"', false)
            ->assertSee('At least 4 characters')
            ->assertSee(route('admin.account-management.employees.create', absolute: false), false)
            ->assertSee('id="accountPasswordDialog"', false)
            ->assertSee('id="accountPositionDialog"', false)
            ->assertSee('data-open-account-reset', false)
            ->assertSee('data-open-position-edit', false)
            ->assertSee('data-open-department-transfer', false)
            ->assertSee('id="employeeDepartmentTransferDialog"', false)
            ->assertSee('data-open-payroll-group-edit', false)
            ->assertSee('Payroll group')
            ->assertSee('Regular')
            ->assertSee(route('admin.account-management.employees.password.update', $employee, absolute: false), false)
            ->assertSee(route('admin.account-management.employees.position.update', $employee, absolute: false), false)
            ->assertSee(route(
                'admin.account-management.accounts.payroll-group.update',
                ['account' => '__ACCOUNT_ID__'],
                absolute: false,
            ), false)
            ->assertViewHas('accountSummary', static fn (array $summary): bool => $summary === [
                'total' => 2,
                'active' => 1,
                'inactive' => 1,
            ]);

        $this->get(route('admin.account-management.index', [
            'search' => 'EMP-0810',
            'department' => 'CCS',
            'status' => 'Active',
        ], absolute: false))
            ->assertOk()
            ->assertSee('Account List Employee')
            ->assertDontSee('Inactive Other Department');

        $this->get(route('admin.account-management.index', [
            'staff_search' => 'Staff Directory Account',
        ], absolute: false))
            ->assertOk()
            ->assertSee('Staff Directory Account')
            ->assertDontSee('Other Staff Account')
            ->assertSee('Account List Employee');
    }

    public function test_admin_can_edit_payroll_groups_for_employee_and_staff_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        $staffAccount = User::factory()->create(['role' => 'staff']);
        $payrollGroup = PayrollGroup::query()->where('name', 'Part-time')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.account-management.accounts.payroll-group.update', $employee, absolute: false), [
                'payroll_group_id' => $payrollGroup->id,
            ])
            ->assertRedirect(route('admin.account-management.index', absolute: false))
            ->assertSessionHas('status', "Payroll group updated for {$employee->name}.");

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'payroll_group_id' => $payrollGroup->id,
        ]);

        $this->patch(route('admin.account-management.accounts.payroll-group.update', $staffAccount, absolute: false), [
            'payroll_group_id' => $payrollGroup->id,
        ])->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $staffAccount->id,
            'payroll_group_id' => $payrollGroup->id,
        ]);

        $this->patch(route('admin.account-management.accounts.payroll-group.update', $employee, absolute: false), [
            'payroll_group_id' => null,
        ])->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'payroll_group_id' => null,
        ]);

        $this->actingAs($employee)
            ->patch(route('admin.account-management.accounts.payroll-group.update', $staffAccount, absolute: false), [
                'payroll_group_id' => $payrollGroup->id,
            ])
            ->assertForbidden();
    }

    public function test_admin_can_retype_an_employee_position_from_account_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'job_title' => 'Assistant',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.account-management.employees.position.update', $employee, absolute: false), [
                'position' => 'Operations Coordinator',
            ])
            ->assertRedirect(route('admin.account-management.index', absolute: false))
            ->assertSessionHas('status', "Position updated for {$employee->name}.");

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'job_title' => 'Operations Coordinator',
            'position_id' => null,
        ]);

        $staff = User::factory()->create(['role' => 'staff', 'department' => 'CCS']);
        $this->actingAs($staff)
            ->patch(route('admin.account-management.employees.position.update', $employee, absolute: false), [
                'position' => 'Unauthorized update',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'job_title' => 'Operations Coordinator',
        ]);
    }

    public function test_admin_can_transfer_an_employee_to_another_active_department(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'department' => 'CCS',
        ]);
        Department::query()->where('name', 'CCS')->update(['lead_name' => $employee->name]);

        $this->actingAs($admin)
            ->from(route('admin.account-management.index', absolute: false))
            ->patch(route('employees.department.update', $employee, absolute: false), [
                'department' => 'NURSING',
            ])
            ->assertRedirect(route('admin.account-management.index', absolute: false))
            ->assertSessionHas('status', "{$employee->name} was transferred to NURSING.");

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'department' => 'NURSING',
        ]);
        $this->assertDatabaseHas('departments', [
            'name' => 'CCS',
            'lead_name' => null,
        ]);
    }

    public function test_position_titles_match_across_admin_and_department_employee_workspaces(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'department' => 'CCS',
        ]);
        Department::query()
            ->where('name', 'CCS')
            ->firstOrFail()
            ->update(['staff_user_id' => $staff->id]);

        $position = Position::query()->create(['name' => 'Cross-workspace position']);
        $employeeWithPosition = User::factory()->create([
            'role' => 'employee',
            'employee_number' => 'EMP-POS-0001',
            'department' => 'CCS',
            'position_id' => $position->id,
            'job_title' => null,
        ]);
        User::factory()->create([
            'role' => 'employee',
            'employee_number' => 'EMP-POS-0002',
            'department' => 'CCS',
            'position_id' => null,
            'job_title' => null,
        ]);
        User::factory()->create([
            'role' => 'employee',
            'employee_number' => 'EMP-POS-0003',
            'department' => 'CCS',
            'position_id' => null,
            'job_title' => 'Payroll Specialist',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee($employeeWithPosition->name)
            ->assertSee('Cross-workspace position')
            ->assertSee('Payroll Specialist')
            ->assertSee('Team member');

        $this->get(route('admin.account-management.index', ['search' => 'EMP-POS-0001'], absolute: false))
            ->assertOk()
            ->assertSee('Cross-workspace position')
            ->assertSee('data-current-position="Cross-workspace position"', false);

        $this->get(route('admin.account-management.index', ['search' => 'EMP-POS-0002'], absolute: false))
            ->assertOk()
            ->assertSee('Team member');

        $this->get(route('admin.account-management.index', ['search' => 'EMP-POS-0003'], absolute: false))
            ->assertOk()
            ->assertSee('Payroll Specialist');

        $this->actingAs($staff)
            ->get(route('staff.workspace', ['section' => 'employees'], absolute: false))
            ->assertOk()
            ->assertSee($employeeWithPosition->name)
            ->assertSee('Cross-workspace position')
            ->assertSee('Payroll Specialist')
            ->assertSee('Team member');
    }

    public function test_admin_can_create_an_employee_from_account_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.account-management.employees.create', absolute: false))
            ->assertOk()
            ->assertSee('href="'.route('admin.account-management.index', absolute: false).'"', false)
            ->assertSee(route('admin.account-management.employees.store', absolute: false), false);

        $password = 'temporary-password';
        $this->post(route('admin.account-management.employees.store', absolute: false), [
            'firstName' => 'Account',
            'lastName' => 'Created',
            'employeeNo' => 'EMP-0811',
            'email' => 'account-created@example.com',
            'department' => 'CCS',
            'password' => $password,
            'password_confirmation' => $password,
        ])
            ->assertRedirect(route('admin.account-management.index', absolute: false));

        $employee = User::query()->where('email', 'account-created@example.com')->firstOrFail();
        $this->assertSame('employee', $employee->role);
        $this->assertSame('Team member', $employee->job_title);
        $this->assertTrue(Hash::check($password, $employee->password));
    }

    public function test_admin_can_reset_an_employee_password_and_revoke_existing_database_sessions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'email' => 'forgot-password@example.com',
            'remember_token' => 'old-remember-token',
        ]);
        DB::table('sessions')->insert([
            'id' => 'forgotten-password-session',
            'user_id' => $employee->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Feature test',
            'payload' => '',
            'last_activity' => time(),
        ]);
        DB::table('password_reset_tokens')->insert([
            'email' => $employee->email,
            'token' => 'old-reset-token',
            'created_at' => now(),
        ]);

        $newPassword = 'temporary password for employee';
        $this->actingAs($admin)
            ->patch(route('admin.account-management.employees.password.update', $employee, absolute: false), [
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])
            ->assertRedirect(route('admin.account-management.index', absolute: false))
            ->assertSessionHas('status');

        $employee->refresh();
        $this->assertTrue(Hash::check($newPassword, $employee->password));
        $this->assertNotSame('old-remember-token', $employee->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'forgotten-password-session']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $employee->email]);
        $this->assertSame('Password changed', $employee->notifications()->firstOrFail()->data['title']);
    }

    public function test_human_resources_staff_can_manage_employee_accounts_from_their_workspace(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'department' => 'HUMAN RESOURCES',
        ]);
        Department::query()->create([
            'name' => 'HUMAN RESOURCES',
            'code' => 'HR',
            'staff_user_id' => $staff->id,
        ]);
        $employee = User::factory()->create([
            'role' => 'employee',
            'name' => 'Employee Account',
            'email' => 'hr-managed@example.com',
        ]);

        $this->actingAs($staff)
            ->get(route('staff.workspace', absolute: false))
            ->assertOk()
            ->assertSeeInOrder(['class="brand"', 'href="'.route('profile.show', absolute: false).'"', 'class="sidebar-divider"', '<div class="sidebar-section-label">workspace</div>', '<nav class="nav"', 'id="sidebarLogoutForm"'], false)
            ->assertSeeInOrder(['data-section="dashboard"', 'href="'.route('admin.account-management.index', absolute: false).'"'], false)
            ->assertSee('href="'.route('admin.account-management.index', absolute: false).'"', false)
            ->assertDontSee('data-section="account-management"', false);

        $this->get(route('admin.account-management.index', absolute: false))
            ->assertOk()
            ->assertSee('Account Management')
            ->assertSee($employee->email);

        $this->from(route('admin.account-management.index', absolute: false))
            ->patch(route('employees.department.update', $employee, absolute: false), [
                'department' => 'CCS',
            ])
            ->assertRedirect(route('admin.account-management.index', absolute: false))
            ->assertSessionHas('status', "{$employee->name} was transferred to CCS.");

        $this->get(route('admin.account-management.employees.create', absolute: false))
            ->assertOk()
            ->assertSee('Create an employee account for them to sign in.')
            ->assertSee('href="'.route('admin.account-management.index', absolute: false).'"', false);

        $creationPassword = 'temporary password for new hire';
        $this->post(route('admin.account-management.employees.store', absolute: false), [
            'firstName' => 'HR',
            'lastName' => 'Created',
            'employeeNo' => 'EMP-HR-001',
            'email' => 'hr-created@example.com',
            'department' => 'CCS',
            'password' => $creationPassword,
            'password_confirmation' => $creationPassword,
        ])->assertRedirect(route('admin.account-management.index', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'hr-created@example.com',
            'role' => 'employee',
        ]);
        $this->assertTrue(Hash::check(
            $creationPassword,
            User::query()->where('email', 'hr-created@example.com')->firstOrFail()->password,
        ));

        $newPassword = 'temporary password for hr';
        $this->patch(route('admin.account-management.employees.password.update', $employee, absolute: false), [
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('admin.account-management.index', absolute: false));

        $this->assertTrue(Hash::check($newPassword, $employee->fresh()->password));
    }

    public function test_non_hr_staff_and_employees_cannot_open_account_management_or_reset_passwords(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        Department::query()->where('name', 'CUSTOMS')->firstOrFail()
            ->update(['staff_user_id' => $staff->id]);
        $employee = User::factory()->create(['role' => 'employee']);

        foreach ([$staff, $employee] as $user) {
            $this->actingAs($user)
                ->get(route('admin.account-management.index', absolute: false))
                ->assertForbidden();

            $this->patch(route('admin.account-management.employees.password.update', $employee, absolute: false), [
                'password' => 'temporary password for employee',
                'password_confirmation' => 'temporary password for employee',
            ])->assertForbidden();
        }

        $this->assertTrue(Hash::check('password', $employee->fresh()->password));
    }

    public function test_password_reset_requires_at_least_four_confirmed_characters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($admin)
            ->from(route('admin.account-management.index', absolute: false))
            ->patch(route('admin.account-management.employees.password.update', $employee, absolute: false), [
                'password' => 'abc',
                'password_confirmation' => 'abc',
            ])
            ->assertRedirect(route('admin.account-management.index', absolute: false))
            ->assertSessionHasErrors(['password']);

        $this->assertTrue(Hash::check('password', $employee->fresh()->password));

        $this->patch(route('admin.account-management.employees.password.update', $employee, absolute: false), [
            'password' => 'abcd',
            'password_confirmation' => 'abcd',
        ])->assertRedirect(route('admin.account-management.index', absolute: false));

        $this->assertTrue(Hash::check('abcd', $employee->fresh()->password));
    }

    public function test_admin_can_add_a_secondary_sign_in_email_to_an_existing_employee(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create([
            'role' => 'employee',
            'email' => 'primary@example.com',
            'secondary_email' => null,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('admin.employees.secondary-email.update', $employee, absolute: false), [
                'secondary_email' => 'employee@gmail.com',
            ])
            ->assertOk()
            ->assertJson([
                'secondary_email' => 'employee@gmail.com',
                'secondary_email_verified' => false,
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'secondary_email' => 'employee@gmail.com',
            'secondary_email_verified_at' => null,
        ]);
        $this->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee('employee@gmail.com')
            ->assertSee('Set/update secondary Gmail');

        $verification = null;
        Notification::assertSentOnDemand(
            VerifySecondaryEmail::class,
            function ($sent, array $channels, $notifiable) use (&$verification): bool {
                $verification = $sent;

                return $channels === ['mail']
                    && $notifiable->routes['mail'] === 'employee@gmail.com';
            },
        );
        $this->assertNotNull($verification);
        $this->get($verification->verificationUrl)
            ->assertRedirect(route('login'));
        $this->assertNotNull($employee->fresh()->secondary_email_verified_at);

        $this->post(route('logout', absolute: false));
        $this->post(route('login', absolute: false), [
            'email' => 'employee@gmail.com',
            'password' => 'password',
        ])->assertRedirect(route('employee.workspace', absolute: false));
        $this->assertAuthenticatedAs($employee);
    }

    public function test_secondary_sign_in_emails_must_be_unique_and_can_only_be_changed_by_admins(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        $otherEmployee = User::factory()->create([
            'role' => 'employee',
            'email' => 'other@example.com',
            'secondary_email' => 'other@gmail.com',
        ]);

        $this->actingAs($admin)
            ->patchJson(route('admin.employees.secondary-email.update', $employee, absolute: false), [
                'secondary_email' => $otherEmployee->email,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('secondary_email');

        Notification::fake();

        $this->actingAs($employee)
            ->patchJson(route('admin.employees.secondary-email.update', $employee, absolute: false), [
                'secondary_email' => 'employee@gmail.com',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'secondary_email' => null,
        ]);
    }

    public function test_admin_can_permanently_delete_an_employee_account_and_its_related_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        $leaveRequest = $employee->leaveRequests()->create([
            'leave_type' => 'Vacation',
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-16',
            'days_requested' => 2,
            'reason' => 'Family event',
        ]);
        $shift = $employee->shifts()->create([
            'shift_date' => '2026-12-15',
            'start_time' => '09:00',
            'end_time' => '17:00',
        ]);
        DB::table('sessions')->insert([
            'id' => 'employee-session',
            'user_id' => $employee->getKey(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Feature test',
            'payload' => '',
            'last_activity' => time(),
        ]);
        DB::table('password_reset_tokens')->insert([
            'email' => $employee->email,
            'token' => 'reset-token',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->deleteJson(route('admin.employees.destroy', ['employee' => $employee->getKey()], absolute: false))
            ->assertOk()
            ->assertJson(['message' => 'Employee account deleted.']);

        $this->assertDatabaseMissing('users', ['id' => $employee->getKey()]);
        $this->assertDatabaseMissing('leave_requests', ['id' => $leaveRequest->id]);
        $this->assertDatabaseMissing('employee_shifts', ['id' => $shift->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'employee-session']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $employee->email]);
        $this->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertDontSee($employee->email);
    }

    public function test_only_admins_can_delete_employee_accounts_and_admin_accounts_are_protected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        $anotherAdmin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($employee)
            ->deleteJson(route('admin.employees.destroy', ['employee' => $anotherAdmin->getKey()], absolute: false))
            ->assertForbidden();

        $this->actingAs($admin)
            ->deleteJson(route('admin.employees.destroy', ['employee' => $anotherAdmin->getKey()], absolute: false))
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $employee->getKey()]);
        $this->assertDatabaseHas('users', ['id' => $anotherAdmin->getKey()]);
    }

    public function test_employees_cannot_access_admin_employee_creation(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->get(route('admin.employees.create', absolute: false))
            ->assertForbidden();

        $this->post(route('admin.employees.store', absolute: false), [
            'firstName' => 'Another',
            'lastName' => 'Employee',
            'employeeNo' => 'EMP-0034',
            'email' => 'another@example.com',
            'department' => 'CCS',
            'password' => 'temporary-password',
            'password_confirmation' => 'temporary-password',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'another@example.com']);
    }

    public function test_admin_cannot_assign_an_unknown_department(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.employees.create', absolute: false))
            ->post(route('admin.employees.store', absolute: false), [
                'firstName' => 'New',
                'lastName' => 'Employee',
                'employeeNo' => 'EMP-0035',
                'email' => 'new@example.com',
                'department' => 'Unknown Department',
                'password' => 'temporary-password',
                'password_confirmation' => 'temporary-password',
            ])
            ->assertRedirect(route('admin.employees.create', absolute: false))
            ->assertSessionHasErrors('department');

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }
}
