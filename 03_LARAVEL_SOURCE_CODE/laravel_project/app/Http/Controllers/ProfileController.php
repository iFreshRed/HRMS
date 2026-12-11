<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\RememberedBirthday;
use App\Models\User;
use App\Services\CalendarDataService;
use App\Services\ProfileNotificationService;
use App\Services\SecondaryEmailVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile overview.
     */
    public function show(
        Request $request,
        CalendarDataService $calendarData,
        ProfileNotificationService $profileNotifications,
    ): View {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $today = Carbon::today('Asia/Manila');
        $holidays = $calendarData->upcomingHolidays($today);
        $birthdays = $calendarData->profileBirthdays($user, $today);
        $profileNotifications->syncUpcomingCalendarNotifications($user, $today, $holidays, $birthdays);

        return view('profile.show', [
            'user' => $user,
            'upcomingHolidays' => $holidays->take(5)->values(),
            'upcomingBirthdays' => $birthdays->take(5)->values(),
            'profileNotifications' => $user->notifications()->latest()->limit(10)->get(),
            'unreadNotificationCount' => $user->unreadNotifications()->count(),
            'calendarEvents' => [
                'holidays' => $holidays->pluck('date')->unique()->values()->all(),
                'birthdays' => $birthdays->pluck('date')->unique()->values()->all(),
            ],
        ]);
    }

    public function markNotificationRead(Request $request, string $notification): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $user->notifications()->findOrFail($notification)->markAsRead();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $user->unreadNotifications()->update([
            'read_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['unread_count' => 0]);
    }

    public function storeRememberedBirthday(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'birthday_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $user->rememberedBirthdays()->create($validated);

        return Redirect::route('profile.show')->with('status', 'birthday-reminder-added');
    }

    public function destroyRememberedBirthday(Request $request, RememberedBirthday $rememberedBirthday): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $user->rememberedBirthdays()
            ->findOrFail($rememberedBirthday->getKey())
            ->delete();

        return Redirect::route('profile.show')->with('status', 'birthday-reminder-deleted');
    }

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(
        ProfileUpdateRequest $request,
        SecondaryEmailVerificationService $verification,
        ProfileNotificationService $profileNotifications,
    ): RedirectResponse {
        $validated = $request->validated();
        $profilePhoto = $validated['profile_photo'] ?? null;
        unset($validated['profile_photo']);

        $user = $request->user();
        $emailChanged = $user->email !== ($validated['email'] ?? $user->email);
        $secondaryEmailChanged = $user->role === 'employee'
            && array_key_exists('secondary_email', $validated)
            && $user->secondary_email !== $validated['secondary_email'];

        $personalDetails = array_intersect_key($validated, array_flip([
            'first_name',
            'middle_name',
            'last_name',
            'contact_number',
            'address',
            'gender',
        ]));
        unset(
            $validated['first_name'],
            $validated['middle_name'],
            $validated['last_name'],
            $validated['contact_number'],
            $validated['address'],
            $validated['gender'],
        );
        $validated['name'] = trim(implode(' ', array_filter([
            $personalDetails['first_name'] ?? null,
            $personalDetails['middle_name'] ?? null,
            $personalDetails['last_name'] ?? null,
        ])));
        $user->fill($personalDetails);
        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        if ($secondaryEmailChanged) {
            $user->secondary_email_verified_at = null;
        }

        if ($profilePhoto) {
            $photoPath = $profilePhoto->storeAs(
                'profile-photos',
                'user-'.$user->id.'.png',
                'public',
            );

            if (! $photoPath) {
                return Redirect::route('profile.edit')
                    ->withErrors(['profile_photo' => 'The profile picture could not be saved.'])
                    ->withInput();
            }

            $user->profile_photo_path = $photoPath;
        }

        if ($secondaryEmailChanged) {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        }

        $user->save();
        if ($emailChanged || $secondaryEmailChanged) {
            $profileNotifications->notifySignInDetailsChanged($user);
        }

        if ($secondaryEmailChanged && $user->secondary_email) {
            $verification->send($user);

            return Redirect::route('profile.show')->with('status', 'secondary-email-verification-sent');
        }

        return Redirect::route('profile.show')->with('status', 'profile-updated');
    }

    public function resendSecondaryEmailVerification(
        Request $request,
        SecondaryEmailVerificationService $verification,
    ): RedirectResponse {
        abort_unless($request->user()->role === 'employee', 403);

        $user = $request->user();
        if (! $user->secondary_email) {
            return Redirect::route('profile.edit')
                ->withErrors(['secondary_email' => 'Add a secondary email address first.']);
        }

        if ($user->secondary_email_verified_at) {
            return Redirect::route('profile.edit')->with('status', 'secondary-email-already-verified');
        }

        $verification->send($user);

        return Redirect::route('profile.edit')->with('status', 'secondary-email-verification-sent');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        abort_if(
            $user->role === 'staff' && $user->managedDepartment()->exists(),
            403,
            'Assign another staff account to this department before deleting your account.',
        );

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
