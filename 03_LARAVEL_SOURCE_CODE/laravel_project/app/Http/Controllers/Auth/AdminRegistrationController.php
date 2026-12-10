<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class AdminRegistrationController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $this->authorizeRegistration($request);

        $adminExists = $this->adminExists();
        if ($adminExists && ! $request->user()) {
            return redirect()
                ->guest(route('login', absolute: false))
                ->with('status', 'Sign in as an admin to continue registering another admin account.');
        }

        return view('auth.register', [
            'adminExists' => $adminExists,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeRegistration($request);

        $adminExists = $this->adminExists();
        if (! $request->user() && $adminExists) {
            return $this->requireAdminSignIn();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('users', 'secondary_email'),
            ],
            'password' => ['required', 'confirmed', Rules\Password::min(4)],
        ]);

        $newAdmin = DB::transaction(function () use ($validated, $request, $adminExists): ?User {
            if (! $request->user() && ($adminExists || $this->adminExists())) {
                return null;
            }

            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'admin',
            ]);
        });

        if (! $newAdmin) {
            return back()
                ->withErrors(['email' => 'An admin account has already been created. Sign in as an admin to register another.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        if (! $request->user()) {
            Auth::login($newAdmin);
        }

        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('status', 'Admin account created successfully.');
    }

    private function authorizeRegistration(Request $request): void
    {
        abort_if($request->user() && $request->user()->role !== 'admin', 403);
    }

    private function adminExists(): bool
    {
        return User::query()->where('role', 'admin')->exists();
    }

    private function requireAdminSignIn(): RedirectResponse
    {
        return redirect()
            ->guest(route('login', absolute: false))
            ->with('status', 'Sign in as an admin to continue registering another admin account.');
    }
}
