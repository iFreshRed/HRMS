<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $profilePhoto = $validated['profile_photo'] ?? null;
        unset($validated['profile_photo']);

        $user = $request->user();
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

        if ($profilePhoto) {
            $photoPath = $profilePhoto->storeAs(
                'profile-photos',
                'user-'.$user->id.'.png',
                'public',
            );

            if (!$photoPath) {
                return Redirect::route('profile.edit')
                    ->withErrors(['profile_photo' => 'The profile picture could not be saved.'])
                    ->withInput();
            }

            $user->profile_photo_path = $photoPath;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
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
