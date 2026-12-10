<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('Profile information')
            ->assertSee('Edit profile picture')
            ->assertSee('Date of birth')
            ->assertSee('Update password');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'date_of_birth' => '1995-08-12',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertSame('1995-08-12', $user->refresh()->date_of_birth->toDateString());
        $this->assertNull($user->email_verified_at);
    }

    public function test_employees_can_update_personal_details_without_changing_salary_or_department(): void
    {
        $user = User::factory()->create([
            'role' => 'employee',
            'name' => 'Old Employee Name',
            'department' => 'CCS',
            'salary_rate' => '52000.00',
        ]);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('first_name')
            ->assertSee('contact_number')
            ->assertSee('address')
            ->assertDontSee('name="salary_rate"', false);

        $this->actingAs($user)
            ->patch('/profile', [
                'first_name' => 'Taylor',
                'middle_name' => 'Morgan',
                'last_name' => 'Employee',
                'contact_number' => '+639171234567',
                'address' => '123 Example Street',
                'gender' => 'Prefer not to say',
                'email' => 'taylor.employee@example.com',
                'date_of_birth' => '1995-08-12',
                'salary_rate' => '1.00',
                'department' => 'Other department',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('Taylor Morgan Employee', $user->name);
        $this->assertSame('Taylor', $user->first_name);
        $this->assertSame('Morgan', $user->middle_name);
        $this->assertSame('Employee', $user->last_name);
        $this->assertSame('+639171234567', $user->contact_number);
        $this->assertSame('123 Example Street', $user->address);
        $this->assertSame('Prefer not to say', $user->gender);
        $this->assertSame('CCS', $user->department);
        $this->assertSame('52000.00', $user->salary_rate);
    }

    public function test_profile_birthday_cannot_be_in_the_future(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'date_of_birth' => now('Asia/Manila')->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('date_of_birth')
            ->assertRedirect('/profile');

        $this->assertNull($user->refresh()->date_of_birth);
    }

    public function test_profile_picture_can_be_uploaded_as_a_png(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'profile_photo' => UploadedFile::fake()->image('profile.png'),
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('profile-photos/user-'.$user->id.'.png', $user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);
    }

    public function test_profile_picture_must_have_a_png_extension(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'profile_photo' => UploadedFile::fake()->image('profile.jpg'),
            ]);

        $response
            ->assertSessionHasErrors('profile_photo')
            ->assertRedirect('/profile');

        $this->assertNull($user->refresh()->profile_photo_path);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
