<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\SecondaryEmailPasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = Str::lower($request->input('email'));
        $user = User::query()->where('email', $email)->first();

        if ($user) {
            $status = Password::sendResetLink(['email' => $user->email]);
        } else {
            $user = User::query()
                ->where('secondary_email', $email)
                ->whereNotNull('secondary_email_verified_at')
                ->first();

            $status = $user
                ? Password::sendResetLink(
                    ['email' => $user->email],
                    function (User $account, string $token) use ($email): void {
                        Notification::route('mail', $email)
                            ->notify(new SecondaryEmailPasswordReset($token, $account->email));
                    },
                )
                : Password::INVALID_USER;
        }

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
