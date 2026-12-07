<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('A calm home for')
            ->assertSee('Create your account')
            ->assertSee('Already registered?')
            ->assertSee('placeholder="you@gmail.com"', false)
            ->assertSee('minlength="4"', false)
            ->assertSee('data-preview-option="employee"', false)
            ->assertSee('data-preview-option="admin"', false)
            ->assertSee('Preview only')
            ->assertDontSee('name="role"', false);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'abcd',
            'password_confirmation' => 'abcd',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_registration_rejects_passwords_shorter_than_four_characters(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/register')->assertSessionHasErrors('password');
    }
}
