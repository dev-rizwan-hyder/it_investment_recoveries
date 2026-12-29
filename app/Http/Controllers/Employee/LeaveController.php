<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Leave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveController extends Controller
{
    public function index()
    {
        $employee = Auth::user()->employee;

        $leaves = Leave::where('employee_id', $employee->id)
            ->latest('id')
            ->paginate(15);

        return view('employee.leaves', [
            'employee' => $employee,
            'leaves' => $leaves,
        ]);
    }

    public function store(Request $request)
    {
        $employee = Auth::user()->employee;

        $validated = $request->validate([
            'type' => ['required', 'in:paid,sick,unpaid'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'hours' => ['required', 'numeric', 'min:0.25', 'max:999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Always force employee_id and pending status server-side.
        Leave::create([
            'employee_id' => $employee->id,
            'type' => $validated['type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'hours' => $validated['hours'],
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('employee.leaves')
            ->with('success', 'Leave request submitted and is pending approval.');
    }
}
