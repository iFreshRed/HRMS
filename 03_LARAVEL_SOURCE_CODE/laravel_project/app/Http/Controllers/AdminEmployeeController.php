<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class AdminEmployeeController extends Controller
{
    public function create(Request $request): View
    {
        abort_unless($request->user()->role === 'admin', 403);

        return view('admin.employees.create', [
            'departments' => config('departments.list', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        $validated = $request->validate([
            'firstName' => ['required', 'string', 'max:120'],
            'lastName' => ['required', 'string', 'max:120'],
            'employeeNo' => ['required', 'string', 'alpha_dash', 'max:32', 'unique:users,employee_number'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'department' => ['required', 'string', Rule::in(config('departments.list', []))],
            'password' => ['required', 'confirmed', Rules\Password::min(4)],
        ]);

        User::create([
            'name' => trim($validated['firstName'].' '.$validated['lastName']),
            'employee_number' => $validated['employeeNo'],
            'email' => $validated['email'],
            'department' => $validated['department'],
            'password' => Hash::make($validated['password']),
            'role' => 'employee',
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Employee account created. Share the temporary password with the employee.');
    }

    public function destroy(Request $request, User $employee): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        abort_unless($employee->role === 'employee', 404);

        DB::transaction(function () use ($employee): void {
            DB::table('sessions')->where('user_id', $employee->getKey())->delete();
            DB::table('password_reset_tokens')->where('email', $employee->email)->delete();

            if (! $employee->delete()) {
                abort(500, 'The employee account could not be deleted.');
            }
        });

        return response()->json(['message' => 'Employee account deleted.']);
    }
}
