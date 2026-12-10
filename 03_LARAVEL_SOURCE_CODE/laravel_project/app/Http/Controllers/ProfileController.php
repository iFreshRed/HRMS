<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\SecondaryEmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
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
    ): RedirectResponse {
        $validated = $request->validated();
        $profilePhoto = $validated['profile_photo'] ?? null;
        unset($validated['profile_photo']);

        $user = $request->user();
        $secondaryEmailChanged = $user->role === 'employee'
            && array_key_exists('secondary_email', $validated)
            && $user->secondary_email !== $validated['secondary_email'];

        if ($user->role === 'employee') {
            $employeeDetails = array_intersect_key($validated, array_flip([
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
                $employeeDetails['first_name'] ?? null,
                $employeeDetails['middle_name'] ?? null,
                $employeeDetails['last_name'] ?? null,
            ])));
            $user->fill($employeeDetails);
        }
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

        if ($secondaryEmailChanged && $user->secondary_email) {
            $verification->send($user);

            return Redirect::route('profile.edit')->with('status', 'secondary-email-verification-sent');
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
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
