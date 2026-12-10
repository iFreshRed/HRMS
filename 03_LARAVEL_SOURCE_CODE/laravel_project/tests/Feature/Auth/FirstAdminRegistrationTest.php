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
            ->assertSee('At least 4 characters')
            ->assertSee('minlength="4"', false)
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

    public function test_guest_is_returned_to_admin_registration_after_signing_in(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'existing-admin@example.com',
        ]);

        $this->get('/register')
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHas('url.intended', route('register'));

        $this->from('/register')->post('/register', [
            'name' => 'Second Administrator',
            'email' => 'second-admin@example.com',
            'password' => 'a-secure-first-admin-password',
            'password_confirmation' => 'a-secure-first-admin-password',
        ])->assertRedirect(route('login', absolute: false));

        $this->assertDatabaseMissing('users', ['email' => 'second-admin@example.com']);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('register', absolute: false));

        $this->get('/register')
            ->assertOk()
            ->assertSee('Create another administrator account for PeopleSphere.')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('disabled', false);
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

    public function test_admin_password_must_be_at_least_four_characters(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Short Password Administrator',
            'email' => 'short-password-admin@example.com',
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'short-password-admin@example.com']);

        $this->post('/register', [
            'name' => 'Four Character Administrator',
            'email' => 'four-character-admin@example.com',
            'password' => 'abcd',
            'password_confirmation' => 'abcd',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'four-character-admin@example.com',
            'role' => 'admin',
        ]);
    }
}
