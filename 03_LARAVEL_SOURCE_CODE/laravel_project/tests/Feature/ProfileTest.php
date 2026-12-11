<?php

namespace Tests\Feature;

use App\Models\RememberedBirthday;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Notifications\VerifySecondaryEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create(['role' => 'employee']);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('Profile information')
            ->assertSee('Manage your personal information and workplace details.')
            ->assertSee('Employee ID')
            ->assertSee('Payroll group')
            ->assertSee('Address')
            ->assertSee(route('profile.edit', absolute: false), false);
    }

    public function test_admin_profile_hides_employee_workplace_and_payroll_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('profile.show', absolute: false))
            ->assertOk()
            ->assertDontSee('Employee ID')
            ->assertDontSee('Department:')
            ->assertDontSee('Position')
            ->assertDontSee('Hire date')
            ->assertDontSee('Payroll group')
            ->assertDontSee('Monthly salary rate')
            ->assertSee('Contact number')
            ->assertSee('Gender')
            ->assertSee('Address');
    }

    public function test_staff_and_employee_profiles_keep_workplace_and_payroll_details(): void
    {
        foreach (['staff', 'employee'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('profile.show', absolute: false))
                ->assertOk()
                ->assertSee('Employee ID')
                ->assertSee('Department:')
                ->assertSee('Position')
                ->assertSee('Hire date')
                ->assertSee('Payroll group')
                ->assertSee('Monthly salary rate');
        }
    }

    public function test_profile_page_displays_a_badge_for_each_account_role(): void
    {
        foreach (['admin' => 'Admin', 'staff' => 'Staff', 'employee' => 'Employee'] as $role => $label) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get('/profile')
                ->assertOk()
                ->assertSee($user->name)
                ->assertSee('My profile')
                ->assertSee('Profile information')
                ->assertSee('data-notification-toggle', false)
                ->assertSee('<span class="account-role-badge" data-role="'.$role.'">'.$label.'</span>', false);
        }
    }

    public function test_profile_calendar_lists_holidays_employee_birthdays_and_private_reminders(): void
    {
        $today = Carbon::today('Asia/Manila');
        $user = User::factory()->create(['role' => 'employee']);
        $birthday = $today->copy()->addDays(3);
        User::factory()->create([
            'role' => 'employee',
            'name' => 'Birthday Coworker',
            'date_of_birth' => $birthday->copy()->subYears(30)->toDateString(),
        ]);
        $reminderDate = $today->copy()->addDays(5)->toDateString();

        $this->actingAs($user)
            ->post(route('profile.remembered-birthdays.store', absolute: false), [
                'name' => 'Grandma June',
                'birthday_date' => $reminderDate,
            ])
            ->assertRedirect(route('profile.show', absolute: false))
            ->assertSessionHas('status', 'birthday-reminder-added');

        $this->assertDatabaseHas('remembered_birthdays', [
            'user_id' => $user->id,
            'name' => 'Grandma June',
        ]);
        $this->assertSame(
            $reminderDate,
            RememberedBirthday::query()->where('user_id', $user->id)->firstOrFail()->birthday_date->toDateString(),
        );

        $this->get(route('profile.show', absolute: false))
            ->assertOk()
            ->assertSee('data-calendar-grid', false)
            ->assertSee('data-calendar-previous', false)
            ->assertSee('Upcoming holidays')
            ->assertSee('Upcoming birthdays')
            ->assertSee('Birthday Coworker')
            ->assertSee('Grandma June')
            ->assertSee('Private');

        $birthdayNotifications = $user->notifications()
            ->get()
            ->filter(fn ($notification): bool => ($notification->data['category'] ?? null) === 'birthday');
        $this->assertCount(2, $birthdayNotifications);

        $this->get(route('profile.show', absolute: false))->assertOk();
        $this->assertCount(
            2,
            $user->notifications()
                ->get()
                ->filter(fn ($notification): bool => ($notification->data['category'] ?? null) === 'birthday'),
        );
    }

    public function test_profile_notifications_can_be_marked_read_and_are_scoped_to_the_owner(): void
    {
        $owner = User::factory()->create(['role' => 'employee']);
        $owner->notify(new InAppNotification(
            'Password changed',
            'Your password was changed.',
            'security',
            route('profile.edit', absolute: false),
            'profile-test-password-change',
        ));
        $notification = $owner->notifications()->firstOrFail();
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->patchJson(route('profile.notifications.read', ['notification' => $notification->id], absolute: false))
            ->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($owner)
            ->patchJson(route('profile.notifications.read', ['notification' => $notification->id], absolute: false))
            ->assertOk()
            ->assertJson(['unread_count' => 0]);
        $this->assertNotNull($notification->fresh()->read_at);

        $owner->notify(new InAppNotification(
            'Account updated',
            'Your account details were updated.',
            'security',
            route('profile.edit', absolute: false),
            'profile-test-account-change',
        ));
        $this->patchJson(route('profile.notifications.read-all', absolute: false))
            ->assertOk()
            ->assertJson(['unread_count' => 0]);
        $this->assertSame(0, $owner->unreadNotifications()->count());
    }

    public function test_remembered_birthdays_are_private_and_only_the_owner_can_remove_them(): void
    {
        $owner = User::factory()->create(['role' => 'employee']);
        $birthdayDate = Carbon::today('Asia/Manila')->addDays(7)->toDateString();

        $this->actingAs($owner)
            ->post(route('profile.remembered-birthdays.store', absolute: false), [
                'name' => 'Private Contact',
                'birthday_date' => $birthdayDate,
            ])
            ->assertRedirect(route('profile.show', absolute: false));

        $reminder = RememberedBirthday::query()->where('user_id', $owner->id)->firstOrFail();
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->get(route('profile.show', absolute: false))
            ->assertDontSee('Private Contact');

        $this->delete(route('profile.remembered-birthdays.destroy', ['rememberedBirthday' => $reminder->id], absolute: false))
            ->assertNotFound();
        $this->assertDatabaseHas('remembered_birthdays', ['id' => $reminder->id]);

        $this->actingAs($owner)
            ->delete(route('profile.remembered-birthdays.destroy', ['rememberedBirthday' => $reminder->id], absolute: false))
            ->assertRedirect(route('profile.show', absolute: false));

        $this->assertDatabaseMissing('remembered_birthdays', ['id' => $reminder->id]);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'first_name' => 'Test',
                'middle_name' => '',
                'last_name' => 'User',
                'email' => 'test@example.com',
                'date_of_birth' => '1995-08-12',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.show', absolute: false))
            ->assertSessionHas('status', 'profile-updated');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertSame('1995-08-12', $user->refresh()->date_of_birth->toDateString());
        $this->assertNull($user->email_verified_at);

        $this->get(route('profile.show', absolute: false))
            ->assertOk()
            ->assertSee('Profile information saved.');
    }

    public function test_admins_and_staff_can_edit_the_same_personal_profile_fields_as_employees(): void
    {
        foreach (['admin', 'staff'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'name' => 'Old Profile Name',
                'department' => 'CCS',
                'salary_rate' => '52000.00',
            ]);

            $this->actingAs($user)
                ->get('/profile/edit')
                ->assertOk()
                ->assertSee('name="first_name"', false)
                ->assertSee('name="middle_name"', false)
                ->assertSee('name="last_name"', false)
                ->assertSee('name="contact_number"', false)
                ->assertSee('name="gender"', false)
                ->assertSee('name="address"', false)
                ->assertSee('Update password')
                ->assertDontSee('Secondary sign-in Gmail')
                ->assertDontSee('name="salary_rate"', false);

            $this->patch('/profile', [
                'first_name' => 'Alex',
                'middle_name' => 'Jordan',
                'last_name' => ucfirst($role),
                'contact_number' => '+639171234567',
                'address' => '123 Example Street',
                'gender' => 'Prefer not to say',
                'email' => $role.'.profile@example.com',
                'date_of_birth' => '1990-04-15',
                'salary_rate' => '1.00',
                'department' => 'NURSING',
            ])->assertSessionHasNoErrors()
                ->assertRedirect(route('profile.show', absolute: false));

            $user->refresh();
            $this->assertSame('Alex Jordan '.ucfirst($role), $user->name);
            $this->assertSame('Alex', $user->first_name);
            $this->assertSame('Jordan', $user->middle_name);
            $this->assertSame(ucfirst($role), $user->last_name);
            $this->assertSame('+639171234567', $user->contact_number);
            $this->assertSame('123 Example Street', $user->address);
            $this->assertSame('Prefer not to say', $user->gender);
            $this->assertSame('CCS', $user->department);
            $this->assertSame('52000.00', $user->salary_rate);
        }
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
            ->get('/profile/edit')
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
            ->assertRedirect(route('profile.show', absolute: false));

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

    public function test_employee_can_add_a_secondary_sign_in_email_from_their_profile(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => 'employee',
            'first_name' => 'Taylor',
            'last_name' => 'Employee',
            'secondary_email' => null,
        ]);

        $this->actingAs($user)
            ->get('/profile/edit')
            ->assertOk()
            ->assertSee('Secondary sign-in Gmail');

        $this->patch('/profile', [
            'first_name' => 'Taylor',
            'middle_name' => '',
            'last_name' => 'Employee',
            'email' => $user->email,
            'secondary_email' => 'taylor.employee@gmail.com',
        ])->assertRedirect(route('profile.show', absolute: false))
            ->assertSessionHas('status', 'secondary-email-verification-sent');
        $this->get(route('profile.show', absolute: false))
            ->assertOk()
            ->assertSee('A verification link was sent to your secondary email.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'secondary_email' => 'taylor.employee@gmail.com',
            'secondary_email_verified_at' => null,
        ]);

        $verification = null;
        Notification::assertSentOnDemand(
            VerifySecondaryEmail::class,
            function ($sent, array $channels, $notifiable) use (&$verification): bool {
                $verification = $sent;

                return $channels === ['mail']
                    && $notifiable->routes['mail'] === 'taylor.employee@gmail.com';
            },
        );
        $this->assertNotNull($verification);

        $this->post(route('profile.secondary-email.verification.send', absolute: false))
            ->assertRedirect('/profile/edit')
            ->assertSessionHas('status', 'secondary-email-verification-sent');
        Notification::assertSentOnDemandTimes(VerifySecondaryEmail::class, 2);

        $this->get($verification->verificationUrl)->assertRedirect(route('login'));
        $this->assertNotNull($user->fresh()->secondary_email_verified_at);
    }

    public function test_profile_birthday_cannot_be_in_the_future(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile/edit')
            ->patch('/profile', [
                ...$this->profileIdentity($user),
                'email' => $user->email,
                'date_of_birth' => now('Asia/Manila')->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('date_of_birth')
            ->assertRedirect('/profile/edit');

        $this->assertNull($user->refresh()->date_of_birth);
    }

    public function test_profile_picture_can_be_uploaded_as_a_png(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                ...$this->profileIdentity($user),
                'email' => $user->email,
                'profile_photo' => UploadedFile::fake()->image('profile.png'),
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.show', absolute: false));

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
            ->from('/profile/edit')
            ->patch('/profile', [
                ...$this->profileIdentity($user),
                'email' => $user->email,
                'profile_photo' => UploadedFile::fake()->image('profile.jpg'),
            ]);

        $response
            ->assertSessionHasErrors('profile_photo')
            ->assertRedirect('/profile/edit');

        $this->assertNull($user->refresh()->profile_photo_path);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                ...$this->profileIdentity($user, [
                    'first_name' => 'Test',
                    'middle_name' => '',
                    'last_name' => 'User',
                ]),
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.show', absolute: false));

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
            ->from('/profile/edit')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile/edit');

        $this->assertNotNull($user->fresh());
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function profileIdentity(User $user, array $overrides = []): array
    {
        $nameParts = array_values(array_filter(explode(' ', trim($user->name))));

        return array_merge([
            'first_name' => $user->first_name ?: ($nameParts[0] ?? ''),
            'middle_name' => $user->middle_name ?: (count($nameParts) > 2 ? implode(' ', array_slice($nameParts, 1, -1)) : ''),
            'last_name' => $user->last_name ?: (count($nameParts) > 1 ? $nameParts[count($nameParts) - 1] : ''),
        ], $overrides);
    }
}
