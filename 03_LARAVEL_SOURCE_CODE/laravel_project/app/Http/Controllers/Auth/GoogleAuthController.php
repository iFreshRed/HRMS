<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use UnexpectedValueException;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! $this->googleIsConfigured()) {
            return $this->loginError('Google sign-in is not configured yet.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->googleIsConfigured()) {
            return $this->loginError('Google sign-in is not configured yet.');
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->loginError('Google sign-in was cancelled or could not be completed.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return $this->loginError('Google sign-in expired. Please try again.');
        } catch (GuzzleException $exception) {
            report($exception);

            return $this->loginError('Google sign-in could not reach Google. Please try again.');
        }

        if (! $googleUser instanceof SocialiteUser) {
            throw new UnexpectedValueException('Google sign-in returned an unexpected user type.');
        }

        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $googleEmailVerified = $googleUser->getRaw()['email_verified']
            ?? $googleUser->getRaw()['verified_email']
            ?? false;

        if ($email === '' || $googleEmailVerified !== true) {
            return $this->loginError(
                'Use a Google account with a verified Gmail address linked to your PeopleSphere profile.'
            );
        }

        $user = User::query()
            ->whereRaw('LOWER(secondary_email) = ?', [$email])
            ->whereNotNull('secondary_email_verified_at')
            ->first();

        if (! $user) {
            return $this->loginError(
                'This Google account is not linked to a verified secondary Gmail in PeopleSphere.'
            );
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->role === 'admin') {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        return redirect()->route(match ($user->role) {
            'employee' => 'employee.workspace',
            'staff' => 'staff.workspace',
            default => 'dashboard',
        });
    }

    private function googleIsConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    private function loginError(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
