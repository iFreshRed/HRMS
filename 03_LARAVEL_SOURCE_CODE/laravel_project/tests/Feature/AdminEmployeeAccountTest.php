<?php

namespace Tests\Feature;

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
        User::factory()->create([
            'name' => 'Staff Account Holder',
            'email' => 'staff.account@example.com',
            'employee_number' => 'STF-0001',
            'department' => 'CCS',
            'employment_status' => 'Active',
            'role' => 'staff',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee('data-section="staff-accounts"', false)
            ->assertSee('data-icon="staff-accounts"', false)
            ->assertSee('window.peopleSphereStaffAccounts =', false)
            ->assertSee('Staff Account Holder')
            ->assertSee('staff.account@example.com')
            ->assertViewHas('staffAccounts', static fn ($accounts): bool => $accounts->contains(static fn (User $staff): bool => $staff->email === 'staff.account@example.com')
            );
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
            ->assertSee('Select department')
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
            'salary_rate' => '45000.00',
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
            'salary_rate' => '45000.00',
            'salary_rate_basis' => 'monthly',
            'contact_number' => '+639171234567',
            'address' => '123 Example Street',
            'gender' => 'Prefer not to say',
            'role' => 'employee',
        ]);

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
            ->assertSee('Department:')
            ->assertSee('CCS')
            ->assertSee('₱45,000.00')
            ->assertSee('HR Officer')
            ->assertSee('Regular')
            ->assertSee('data-section="profile"', false)
            ->assertSee('data-section="roster"', false)
            ->assertSee('data-section="documents"', false)
            ->assertSee('data-section="leave-request"', false);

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
