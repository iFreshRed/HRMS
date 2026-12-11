<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_workspace_links_are_separated_by_department_headings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee('Human Resources Department')
            ->assertSee('Accounting Department')
            ->assertSee('All Departments')
            ->assertSee('Account Management')
            ->assertSee('Payroll Setup')
            ->assertSee('data-section="departments"', false)
            ->assertSee('Reports');
    }

    public function test_admin_can_create_another_admin_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $password = 'a-secure-admin-account-password';

        $this->actingAs($admin)
            ->get(route('register', absolute: false))
            ->assertOk()
            ->assertSee('Register an admin account')
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('name="admin_email"', false)
            ->assertDontSee('name="admin_password"', false)
            ->assertDontSee('name="role"', false);

        $this->post(route('register', absolute: false), [
            'name' => 'Second Administrator',
            'email' => 'second-admin@example.com',
            'password' => $password,
            'password_confirmation' => $password,
            'role' => 'employee',
        ])
            ->assertRedirect(route('dashboard', absolute: false))
            ->assertSessionHas('status', 'Admin account created successfully.');

        $this->assertDatabaseHas('users', [
            'name' => 'Second Administrator',
            'email' => 'second-admin@example.com',
            'role' => 'admin',
        ]);
        $this->assertTrue(Hash::check(
            $password,
            User::query()->where('email', 'second-admin@example.com')->firstOrFail()->password
        ));
    }

    public function test_employees_cannot_access_or_submit_admin_account_registration(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->get(route('register', absolute: false))
            ->assertForbidden();

        $this->post(route('register', absolute: false), [
            'name' => 'Unauthorized Administrator',
            'email' => 'unauthorized-admin@example.com',
            'password' => 'a-secure-admin-account-password',
            'password_confirmation' => 'a-secure-admin-account-password',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'unauthorized-admin@example.com']);
    }
}
