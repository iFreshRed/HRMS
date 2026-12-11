<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user();
        if ($user->role === 'employee'
            && $user->account_status === 'Inactive'
            && $user->employment_status === 'Inactive') {
            $user->update([
                'account_status' => 'Active',
                'employment_status' => 'Active',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->flash('login_success', true);

        if ($user->role === 'admin') {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        return redirect()->route(match ($user->role) {
            'employee' => 'employee.workspace',
            'staff' => 'staff.workspace',
            default => 'dashboard',
        });
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
