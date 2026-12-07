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
            ->assertSee('Create an account')
            ->assertSee('placeholder="you@gmail.com"', false);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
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

    public function test_dashboard_route_redirects_to_people_sphere_home(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('dashboard', absolute: false))
            ->assertRedirect(route('home', absolute: false));
    }

    public function test_dashboard_greeting_uses_the_authenticated_users_name(): void
    {
        $user = User::factory()->create(['name' => 'Justine My Account']);

        $this->actingAs($user)
            ->get(route('home', absolute: false))
            ->assertOk()
            ->assertSeeText("Good morning, {$user->name}");
    }
}
