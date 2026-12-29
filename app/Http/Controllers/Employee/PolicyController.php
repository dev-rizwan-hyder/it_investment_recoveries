<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Policy;
use App\Models\PolicyAcknowledgment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PolicyController extends Controller
{
    public function index()
    {
        $employee = Auth::user()->employee;

        $policies = Policy::orderBy('name')->get();
        $acknowledgments = PolicyAcknowledgment::where('employee_id', $employee->id)
            ->get()
            ->keyBy('policy_id');

        return view('employee.policies.index', [
            'employee' => $employee,
            'policies' => $policies,
            'acknowledgments' => $acknowledgments,
        ]);
    }

    public function show(Policy $policy)
    {
        $employee = Auth::user()->employee;

        $acknowledgment = PolicyAcknowledgment::where('policy_id', $policy->id)
            ->where('employee_id', $employee->id)
            ->first();

        return view('employee.policies.show', [
            'employee' => $employee,
            'policy' => $policy,
            'acknowledgment' => $acknowledgment,
        ]);
    }

    public function acknowledge(Request $request, Policy $policy)
    {
        $employee = Auth::user()->employee;

        PolicyAcknowledgment::firstOrCreate(
            [
                'policy_id' => $policy->id,
                'employee_id' => $employee->id,
            ],
            [
                'acknowledged_at' => now(),
                'ip_address' => $request->ip(),
            ]
        );

        return redirect()
            ->route('employee.policies.show', $policy)
            ->with('success', 'Policy acknowledged successfully.');
    }
}
