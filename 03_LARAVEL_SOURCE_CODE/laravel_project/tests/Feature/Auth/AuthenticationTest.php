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
            ->assertSee('href="'.route('register').'"', false)
            ->assertDontSee('Create an account')
            ->assertSee('placeholder="you@gmail.com"', false);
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
        $response->assertRedirect(route('dashboard', absolute: false));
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
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login', absolute: false));
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('A calm home for')
            ->assertSee('your people.');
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
