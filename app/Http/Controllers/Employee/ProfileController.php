<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function show()
    {
        $employee = Auth::user()->employee->load('department');
        $appData = is_array($employee->application_data) ? $employee->application_data : [];

        return view('employee.profile', [
            'employee' => $employee,
            'emergencyContact' => [
                'name' => $appData['emergency_contact_name'] ?? '',
                'phone' => $appData['emergency_contact_phone'] ?? '',
                'relation' => $appData['emergency_contact_relation'] ?? '',
            ],
        ]);
    }

    public function update(Request $request)
    {
        $employee = Auth::user()->employee;

        // Strictly whitelist only editable personal fields.
        $validated = $request->validate([
            'mobile_number' => ['nullable', 'string', 'max:50'],
            'dob' => ['nullable', 'date'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:80'],
        ]);

        $appData = is_array($employee->application_data) ? $employee->application_data : [];
        $appData['emergency_contact_name'] = $validated['emergency_contact_name'] ?? ($appData['emergency_contact_name'] ?? null);
        $appData['emergency_contact_phone'] = $validated['emergency_contact_phone'] ?? ($appData['emergency_contact_phone'] ?? null);
        $appData['emergency_contact_relation'] = $validated['emergency_contact_relation'] ?? ($appData['emergency_contact_relation'] ?? null);

        $employee->update([
            'mobile_number' => $validated['mobile_number'] ?? $employee->mobile_number,
            'dob' => $validated['dob'] ?? $employee->dob,
            'application_data' => $appData,
        ]);

        return redirect()
            ->route('employee.profile')
            ->with('success', 'Your profile details have been updated.');
    }
}
