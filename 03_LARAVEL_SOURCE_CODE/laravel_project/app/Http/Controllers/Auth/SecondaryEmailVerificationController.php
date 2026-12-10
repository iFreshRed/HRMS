<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class SecondaryEmailVerificationController extends Controller
{
    public function __invoke(User $employee, string $hash): RedirectResponse
    {
        abort_unless($employee->role === 'employee', 404);
        abort_unless(
            $employee->secondary_email && hash_equals(sha1($employee->secondary_email), $hash),
            403,
        );

        if (! $employee->secondary_email_verified_at) {
            $employee->secondary_email_verified_at = now();
            $employee->save();
        }

        return redirect()
            ->route('login')
            ->with('status', 'Secondary email verified. You can now sign in with it.');
    }
}
