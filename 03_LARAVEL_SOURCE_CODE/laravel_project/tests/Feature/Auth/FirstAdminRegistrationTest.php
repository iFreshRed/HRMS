<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FirstAdminRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_admin_registration_page_is_available_when_no_admin_exists(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Register an admin account')
            ->assertSee('Create the first administrator account to manage PeopleSphere.')
            ->assertSee('At least 12 characters')
            ->assertDontSee('name="admin_email"', false)
            ->assertDontSee('name="admin_password"', false)
            ->assertDontSee('name="role"', false);
    }

    public function test_first_admin_can_register_and_is_signed_in_as_an_admin(): void
    {
        $password = 'a-secure-first-admin-password';

        $response = $this->post('/register', [
            'name' => 'PeopleSphere Administrator',
            'email' => 'admin@example.com',
            'password' => $password,
            'password_confirmation' => $password,
            'role' => 'employee',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'name' => 'PeopleSphere Administrator',
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($admin);

        $this->get(route('dashboard', absolute: false))->assertOk();
    }

    public function test_first_admin_setup_remains_available_if_only_employee_accounts_exist(): void
    {
        User::factory()->create(['role' => 'employee']);

        $this->get('/register')->assertOk();
    }

    public function test_guest_sees_registration_page_but_must_sign_in_before_registering_an_additional_admin(): void
    {
        User::factory()->create(['role' => 'admin']);

        $this->get('/register')
            ->assertOk()
            ->assertSee('Sign in as an existing admin to register another admin account.')
            ->assertSee('name="email"', false)
            ->assertDontSee('name="admin_email"', false)
            ->assertDontSee('name="admin_password"', false)
            ->assertSee('disabled', false);

        $this->from('/register')->post('/register', [
            'name' => 'Second Administrator',
            'email' => 'second-admin@example.com',
            'password' => 'a-secure-first-admin-password',
            'password_confirmation' => 'a-secure-first-admin-password',
        ])->assertRedirect(route('login', absolute: false));

        $this->assertDatabaseMissing('users', ['email' => 'second-admin@example.com']);
    }

    public function test_signed_in_admin_can_register_an_additional_admin_without_reentering_credentials(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/register')
            ->assertOk()
            ->assertSee('Create another administrator account for PeopleSphere.')
            ->assertDontSee('name="admin_email"', false)
            ->assertDontSee('name="admin_password"', false);

        $this->post('/register', [
            'name' => 'Second Administrator',
            'email' => 'second-admin@example.com',
            'password' => 'a-secure-first-admin-password',
            'password_confirmation' => 'a-secure-first-admin-password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'second-admin@example.com',
            'role' => 'admin',
        ]);
        $this->assertAuthenticatedAs($admin);
    }
}
