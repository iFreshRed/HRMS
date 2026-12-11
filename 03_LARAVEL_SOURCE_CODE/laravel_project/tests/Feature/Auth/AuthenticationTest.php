<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('A calm home for')
            ->assertSee('Sign in to continue to your dashboard.')
            ->assertSee('Register admin')
            ->assertSee('Need an account?')
            ->assertSee('Contact administrator')
            ->assertSee('data-login-loading-screen', false)
            ->assertSee('login-loading-spinner', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertDontSee('Create an account')
            ->assertSee('placeholder="you@gmail.com"', false);

        $this->get(route('register', absolute: false))
            ->assertOk()
            ->assertDontSee('data-login-loading-screen', false);
    }

    public function test_login_screen_always_shows_admin_registration_button(): void
    {
        User::factory()->create(['role' => 'admin']);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Register admin')
            ->assertSee('href="'.route('register').'"', false);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false))
            ->assertSessionHas('login_success', true);

        $this->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSee("You've successfully logged in", false)
            ->assertSee('login-success-icon', false);
    }

    public function test_employee_statuses_are_reactivated_after_a_successful_sign_in(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'employment_status' => 'Inactive',
            'account_status' => 'Inactive',
        ]);

        $this->post('/login', [
            'email' => $employee->email,
            'password' => 'password',
        ])->assertRedirect(route('employee.workspace', absolute: false));

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'employment_status' => 'Active',
            'account_status' => 'Active',
        ]);
    }

    public function test_sign_in_does_not_reactivate_an_employment_status_without_an_inactive_account(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'employment_status' => 'Inactive',
            'account_status' => 'Active',
        ]);

        $this->post('/login', [
            'email' => $employee->email,
            'password' => 'password',
        ])->assertRedirect(route('employee.workspace', absolute: false));

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'employment_status' => 'Inactive',
            'account_status' => 'Active',
        ]);
    }

    public function test_users_can_authenticate_using_their_secondary_email(): void
    {
        $user = User::factory()->create([
            'role' => 'employee',
            'secondary_email' => 'employee@gmail.com',
            'secondary_email_verified_at' => now(),
        ]);

        $response = $this->post('/login', [
            'email' => 'EMPLOYEE@GMAIL.COM',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('employee.workspace', absolute: false));
    }

    public function test_unverified_secondary_email_cannot_be_used_to_sign_in(): void
    {
        $user = User::factory()->create([
            'role' => 'employee',
            'secondary_email' => 'employee@gmail.com',
            'secondary_email_verified_at' => null,
        ]);

        $this->post('/login', [
            'email' => 'employee@gmail.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect('/login');

        $this->assertGuest();

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('value="'.$user->email.'"', false);
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create(['role' => 'employee']);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login', absolute: false))
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private')
            ->assertHeader('Pragma', 'no-cache')
            ->assertHeader('Expires', '0');
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('A calm home for')
            ->assertSee('your people.');
        $this->get(route('employee.workspace', absolute: false))
            ->assertRedirect(route('login', absolute: false));
    }

    public function test_authenticated_workspace_pages_are_not_cached(): void
    {
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->get(route('employee.workspace', absolute: false))
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private')
            ->assertHeader('Pragma', 'no-cache')
            ->assertHeader('Expires', '0')
            ->assertSee('authenticated-page-history.js', false);
    }

    public function test_admin_accounts_can_open_the_dashboard(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'admin',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSeeText("Good morning, {$user->name}");
    }

    public function test_dashboard_greeting_uses_the_authenticated_users_name(): void
    {
        $user = User::factory()->create([
            'name' => 'Justine My Account',
            'role' => 'admin',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard', absolute: false))
            ->assertOk()
            ->assertSeeText("Good morning, {$user->name}");
    }
}
