<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeLoginAccountController extends Controller
{
    /**
     * Create a new employee login account (role=employee) and link it to the employee.
     */
    public function store(Request $request, Employee $employee)
    {
        if ($employee->user_id) {
            return redirect()
                ->to($this->returnUrl($request, $employee))
                ->withErrors(['login_account' => 'This employee already has a linked login account. Unlink it first to assign another.']);
        }

        $validated = $request->validate([
            'email' => ['nullable', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ]);

        $email = strtolower(trim((string) ($validated['email'] ?? $employee->email ?? '')));
        if ($email === '') {
            throw ValidationException::withMessages([
                'email' => 'An email address is required to create an employee login account.',
            ]);
        }

        $existingUser = User::where('email', $email)->first();
        if ($existingUser) {
            if ($existingUser->isAdmin()) {
                throw ValidationException::withMessages([
                    'email' => 'Cannot link an administrator account to an employee record.',
                ]);
            }

            $alreadyLinked = Employee::withTrashed()
                ->where('user_id', $existingUser->id)
                ->whereKeyNot($employee->id)
                ->exists();
            if ($alreadyLinked) {
                throw ValidationException::withMessages([
                    'email' => 'That user account is already linked to another employee.',
                ]);
            }

            if ($existingUser->isUser()) {
                throw ValidationException::withMessages([
                    'email' => 'This email is already linked to a customer account. Please use a different email for the employee login.',
                ]);
            }

            throw ValidationException::withMessages([
                'email' => 'A user account with this email already exists. Use a unique email for the employee login.',
            ]);
        }

        $plainPassword = filled($validated['password'] ?? null)
            ? (string) $validated['password']
            : Str::password(12, symbols: false);

        DB::transaction(function () use ($employee, $email, $plainPassword) {
            $user = User::create([
                'name' => $employee->name,
                'email' => $email,
                'password' => Hash::make($plainPassword),
                'role' => 'employee',
            ]);

            $employee->update(['user_id' => $user->id]);
        });

        $message = filled($validated['password'] ?? null)
            ? "Employee login account created for {$email}."
            : "Employee login account created for {$email}. Temporary password: {$plainPassword}";

        return redirect()
            ->to($this->returnUrl($request, $employee))
            ->with('success', $message);
    }

    /**
     * Unlink the existing login account from the employee (does not delete the User row).
     */
    public function destroy(Request $request, Employee $employee)
    {
        $employee->update(['user_id' => null]);

        return redirect()
            ->to($this->returnUrl($request, $employee))
            ->with('success', 'Employee login account unlinked.');
    }

    private function returnUrl(Request $request, Employee $employee): string
    {
        $previous = url()->previous();
        $editUrl = route('admin.employees.edit', $employee);
        if ($previous && str_starts_with($previous, $editUrl)) {
            return $editUrl;
        }

        return route('admin.employees.show', $employee);
    }
}
