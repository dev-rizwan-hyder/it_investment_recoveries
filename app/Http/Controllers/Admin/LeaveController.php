<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Leave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $status = trim((string) $request->input('status', ''));
        $employeeId = trim((string) $request->input('employee_id', ''));
        $type = trim((string) $request->input('type', ''));

        $query = Leave::with(['employee', 'approver']);

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($employeeId !== '') {
            $query->where('employee_id', (int) $employeeId);
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        $leaves = $query->latest('id')->paginate(20)->withQueryString();
        $employees = Employee::where('is_resigned', 0)->orderBy('name')->get(['id', 'employee_id', 'name']);

        $stats = [
            'pending' => Leave::where('status', 'pending')->count(),
            'approved' => Leave::where('status', 'approved')->count(),
            'rejected' => Leave::where('status', 'rejected')->count(),
            'approved_hours' => (float) Leave::where('status', 'approved')->sum('hours'),
        ];

        return view('admin.leaves.index', compact('leaves', 'employees', 'stats', 'status', 'employeeId', 'type'));
    }

    public function create()
    {
        $employees = Employee::where('is_resigned', 0)
            ->orderBy('name')
            ->get(['id', 'employee_id', 'name', 'total_leaves', 'used_leaves', 'remaining_leaves']);

        return view('admin.leaves.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'type' => ['required', 'in:paid,sick,unpaid'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'hours' => ['required', 'numeric', 'min:0.25', 'max:999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        Leave::create([
            'employee_id' => $validated['employee_id'],
            'type' => $validated['type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'hours' => $validated['hours'],
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.leaves.index')
            ->with('success', 'Leave request created and pending approval.');
    }

    public function approve(Leave $leave)
    {
        $alreadyApproved = false;

        DB::transaction(function () use ($leave, &$alreadyApproved) {
            $locked = Leave::lockForUpdate()->findOrFail($leave->id);

            if ($locked->status === 'approved') {
                $alreadyApproved = true;

                return;
            }

            $locked->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            if ($locked->isPaidType()) {
                $this->adjustEmployeeLeaveBalance($locked->employee_id, (float) $locked->hours);
            }
        });

        if ($alreadyApproved) {
            return redirect()->back()->with('error', 'This leave request is already approved.');
        }

        return redirect()->back()->with('success', 'Leave request approved.');
    }

    public function reject(Leave $leave)
    {
        $alreadyRejected = false;

        DB::transaction(function () use ($leave, &$alreadyRejected) {
            $locked = Leave::lockForUpdate()->findOrFail($leave->id);

            if ($locked->status === 'rejected') {
                $alreadyRejected = true;

                return;
            }

            $wasApproved = $locked->status === 'approved';

            $locked->update([
                'status' => 'rejected',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            if ($wasApproved && $locked->isPaidType()) {
                $this->adjustEmployeeLeaveBalance($locked->employee_id, -(float) $locked->hours);
            }
        });

        if ($alreadyRejected) {
            return redirect()->back()->with('error', 'This leave request is already rejected.');
        }

        return redirect()->back()->with('success', 'Leave request rejected.');
    }

    public function destroy(Leave $leave)
    {
        DB::transaction(function () use ($leave) {
            $locked = Leave::lockForUpdate()->findOrFail($leave->id);

            if ($locked->status === 'approved' && $locked->isPaidType()) {
                $this->adjustEmployeeLeaveBalance($locked->employee_id, -(float) $locked->hours);
            }

            $locked->delete();
        });

        return redirect()->route('admin.leaves.index')->with('success', 'Leave request deleted.');
    }

    /**
     * Adjust an employee's used_leaves (+delta) and remaining_leaves (-delta).
     */
    private function adjustEmployeeLeaveBalance(int $employeeId, float $deltaHours): void
    {
        $employee = Employee::withTrashed()->lockForUpdate()->findOrFail($employeeId);

        $used = max(0.0, round((float) ($employee->used_leaves ?? 0) + $deltaHours, 2));
        $baseRemaining = $employee->remaining_leaves !== null
            ? (float) $employee->remaining_leaves
            : (float) ($employee->total_leaves ?? 0);
        $remaining = round($baseRemaining - $deltaHours, 2);

        $employee->update([
            'used_leaves' => (string) $used,
            'remaining_leaves' => (string) $remaining,
        ]);
    }
}
