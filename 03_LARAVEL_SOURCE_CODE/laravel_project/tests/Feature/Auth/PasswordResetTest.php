<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\SecondaryEmailPasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_secondary_email_receives_a_reset_link_that_resets_the_primary_account(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'employee@example.com',
            'secondary_email' => 'employee@gmail.com',
            'secondary_email_verified_at' => now(),
        ]);

        $this->post('/forgot-password', ['email' => 'EMPLOYEE@GMAIL.COM'])
            ->assertSessionHas('status', __('passwords.sent'));

        $notification = null;
        Notification::assertSentOnDemand(
            SecondaryEmailPasswordReset::class,
            function (SecondaryEmailPasswordReset $sent, array $channels, $notifiable) use ($user, &$notification): bool {
                $notification = $sent;

                return $channels === ['mail']
                    && $notifiable->routes['mail'] === $user->secondary_email;
            },
        );

        $this->assertNotNull($notification);
        parse_str(parse_url($notification->toMail(new AnonymousNotifiable)->actionUrl, PHP_URL_QUERY) ?? '', $query);
        $this->assertSame($user->email, $query['email'] ?? null);

        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_unverified_secondary_email_cannot_request_a_password_reset(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'secondary_email' => 'pending@gmail.com',
            'secondary_email_verified_at' => null,
        ]);

        $this->post('/forgot-password', ['email' => $user->secondary_email])
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }
}
