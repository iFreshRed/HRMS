<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_sign_in_is_available_on_the_login_screen(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in with Google')
            ->assertSee('href="'.route('google.redirect').'"', false);
    }

    public function test_google_sign_in_authenticates_the_matching_verified_secondary_email(): void
    {
        $this->configureGoogle();
        $user = User::factory()->create([
            'role' => 'employee',
            'secondary_email' => 'employee@gmail.com',
            'secondary_email_verified_at' => now(),
        ]);
        $this->mockGoogleUser('EMPLOYEE@gmail.com', ['email_verified' => true]);

        $this->get(route('google.callback', ['code' => 'authorization-code', 'state' => 'state']))
            ->assertRedirect(route('employee.workspace', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_google_sign_in_rejects_an_unverified_google_email(): void
    {
        $this->configureGoogle();
        User::factory()->create([
            'secondary_email' => 'employee@gmail.com',
            'secondary_email_verified_at' => now(),
        ]);
        $this->mockGoogleUser('employee@gmail.com', ['email_verified' => false]);

        $this->get(route('google.callback', ['code' => 'authorization-code', 'state' => 'state']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_google_sign_in_rejects_a_secondary_email_not_verified_in_peoplesphere(): void
    {
        $this->configureGoogle();
        User::factory()->create([
            'secondary_email' => 'employee@gmail.com',
            'secondary_email_verified_at' => null,
        ]);
        $this->mockGoogleUser('employee@gmail.com', ['email_verified' => true]);

        $this->get(route('google.callback', ['code' => 'authorization-code', 'state' => 'state']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_google_sign_in_returns_a_clear_error_when_oauth_is_not_configured(): void
    {
        $this->get(route('google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    private function configureGoogle(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
    }

    private function mockGoogleUser(string $email, array $raw): void
    {
        $googleUser = Mockery::mock(GoogleUser::class);
        $googleUser->shouldReceive('getEmail')->andReturn($email);
        $googleUser->shouldReceive('getRaw')->andReturn($raw);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->with('google')
            ->once()
            ->andReturn($provider);
    }
}
