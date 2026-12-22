<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Payroll;
use App\Services\Hr\PayrollCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $payMonth = trim((string) $request->input('pay_month', ''));
        $status = trim((string) $request->input('payment_status', ''));

        $query = Payroll::with('employee');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('payroll_number', 'like', "%{$search}%")
                  ->orWhereHas('employee', function ($eq) use ($search) {
                      $eq->where('name', 'like', "%{$search}%")
                         ->orWhere('employee_id', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($payMonth !== '') {
            $query->where('pay_month', $payMonth);
        }

        if ($status !== '') {
            $query->where('payment_status', $status);
        }

        $statsRow = DB::table('payrolls')
            ->whereNull('deleted_at')
            ->where('payment_status', '!=', 'Cancelled')
            ->selectRaw("
                COUNT(*) as total_count,
                COALESCE(SUM(net_salary), 0) as total_net,
                COALESCE(SUM(CASE WHEN payment_status = 'Paid' THEN net_salary ELSE 0 END), 0) as total_paid,
                COALESCE(SUM(CASE WHEN payment_status = 'Pending' THEN net_salary ELSE 0 END), 0) as total_pending
            ")
            ->first();

        $summary = [
            'total_count' => (int) ($statsRow->total_count ?? 0),
            'total_net' => (float) ($statsRow->total_net ?? 0),
            'total_paid' => (float) ($statsRow->total_paid ?? 0),
            'total_pending' => (float) ($statsRow->total_pending ?? 0),
        ];

        $payrolls = $query->latest('id')->paginate(15)->withQueryString();

        return view('admin.payrolls.index', compact('payrolls', 'summary', 'search', 'payMonth', 'status'));
    }

    public function create(Request $request)
    {
        $employees = Employee::orderBy('name')->get(['id', 'employee_id', 'name', 'email', 'mobile_number', 'account_number', 'employee_department_id', 'designation_id']);
        $defaultStart = now(config('hr.timezone'))->startOfMonth()->format('Y-m-d');
        $defaultEnd = now(config('hr.timezone'))->endOfMonth()->format('Y-m-d');
        $selectedEmployeeId = $request->filled('employee_id') ? (int) $request->input('employee_id') : null;

        return view('admin.payrolls.create', compact('employees', 'defaultStart', 'defaultEnd', 'selectedEmployeeId'));
    }

    /**
     * AJAX helper: return employee profile & attendance summary for the selected pay period.
     */
    public function employeeSummary(Request $request, PayrollCalculator $calculator)
    {
        $employeeId = (int) $request->input('employee_id');
        $start = trim((string) $request->input('start', now(config('hr.timezone'))->startOfMonth()->format('Y-m-d')));
        $end = trim((string) $request->input('end', now(config('hr.timezone'))->endOfMonth()->format('Y-m-d')));

        $employee = Employee::with('department')->find($employeeId);
        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Employee not found.'], 404);
        }

        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$start, $end])
            ->get(['attendance', 'working_hours', 'stay_hours']);

        $presentDays = $attendances->filter(function ($a) {
            $val = strtolower((string) $a->attendance);
            return in_array($val, ['present', 'p', 'late', 'half day', 'half-day'], true);
        })->count();

        $absentDays = $attendances->filter(function ($a) {
            $val = strtolower((string) $a->attendance);
            return in_array($val, ['absent', 'a', 'leave'], true);
        })->count();

        $totalHours = round((float) $attendances->sum(function ($a) {
            return (float) ($a->working_hours ?: $a->stay_hours ?: 0);
        }), 2);

        $periodStart = \Carbon\Carbon::parse($start);
        $periodEnd = \Carbon\Carbon::parse($end);
        $workingDays = max(1, $periodStart->diffInDaysFiltered(fn ($d) => !$d->isWeekend(), $periodEnd) + ($periodEnd->isWeekend() ? 0 : 1));

        $tz = config('hr.timezone');
        $suggestion = $calculator->suggest(
            $employee,
            CarbonImmutable::parse($start, $tz),
            CarbonImmutable::parse($end, $tz)
        );

        return response()->json([
            'success' => true,
            'employee' => [
                'id' => $employee->id,
                'employee_code' => $employee->employee_id ?: ('EMP-' . $employee->id),
                'name' => $employee->name,
                'email' => $employee->email ?: '-',
                'phone' => $employee->mobile_number ?: '-',
                'account_number' => $employee->account_number ?: '-',
                'department' => $employee->department?->department ?: ($employee->department?->name ?: '-'),
            ],
            'attendance' => [
                'working_days' => $workingDays,
                'present_days' => $presentDays,
                'absent_days' => $absentDays,
                'total_hours_worked' => $totalHours,
            ],
            'payroll_suggestion' => $suggestion,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'pay_period_start' => ['required', 'date'],
            'pay_period_end' => ['required', 'date', 'after_or_equal:pay_period_start'],
            'payment_date' => ['nullable', 'date'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'overtime_hours' => ['nullable', 'numeric', 'min:0'],
            'overtime_rate' => ['nullable', 'numeric', 'min:0'],
            'paid_leave_hours' => ['nullable', 'numeric', 'min:0'],
            'paid_leave_pay' => ['nullable', 'numeric', 'min:0'],
            'bonus' => ['nullable', 'numeric', 'min:0'],
            'allowances' => ['nullable', 'numeric', 'min:0'],
            'tax_deduction' => ['nullable', 'numeric', 'min:0'],
            'advance_deduction' => ['nullable', 'numeric', 'min:0'],
            'other_deductions' => ['nullable', 'numeric', 'min:0'],
            'working_days' => ['nullable', 'integer', 'min:0'],
            'present_days' => ['nullable', 'integer', 'min:0'],
            'absent_days' => ['nullable', 'integer', 'min:0'],
            'total_hours_worked' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_status' => ['required', 'in:Pending,Paid,Cancelled'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $duplicate = Payroll::where('employee_id', $validated['employee_id'])
            ->where('payment_status', '!=', 'Cancelled')
            ->whereDate('pay_period_start', '<=', $validated['pay_period_end'])
            ->whereDate('pay_period_end', '>=', $validated['pay_period_start'])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'pay_period_start' => 'A payroll already exists for this employee in an overlapping pay period.',
            ]);
        }

        $basic = (float) $validated['basic_salary'];
        $otHours = (float) ($validated['overtime_hours'] ?? 0);
        $otRate = (float) ($validated['overtime_rate'] ?? 0);
        $otPay = round($otHours * $otRate, 2);
        $paidLeaveHours = (float) ($validated['paid_leave_hours'] ?? 0);
        $paidLeavePay = round((float) ($validated['paid_leave_pay'] ?? 0), 2);
        $bonus = (float) ($validated['bonus'] ?? 0);
        $allowances = (float) ($validated['allowances'] ?? 0);
        $gross = round($basic + $otPay + $paidLeavePay + $bonus + $allowances, 2);

        $tax = (float) ($validated['tax_deduction'] ?? 0);
        $advance = (float) ($validated['advance_deduction'] ?? 0);
        $other = (float) ($validated['other_deductions'] ?? 0);
        $totalDeductions = round($tax + $advance + $other, 2);

        $netSalary = round(max(0, $gross - $totalDeductions), 2);
        $payMonth = substr($validated['pay_period_start'], 0, 7);
        $prefix = 'PAY-' . str_replace('-', '', $payMonth) . '-';
        $nextSeq = (int) Payroll::withTrashed()->where('payroll_number', 'like', $prefix . '%')->count() + 1;
        $payrollNumber = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

        $payroll = Payroll::create([
            'payroll_number' => $payrollNumber,
            'employee_id' => $validated['employee_id'],
            'pay_period_start' => $validated['pay_period_start'],
            'pay_period_end' => $validated['pay_period_end'],
            'pay_month' => $payMonth,
            'payment_date' => $validated['payment_status'] === 'Paid'
                ? ($validated['payment_date'] ?? now(config('hr.timezone'))->format('Y-m-d'))
                : ($validated['payment_date'] ?? null),
            'basic_salary' => $basic,
            'overtime_hours' => $otHours,
            'overtime_rate' => $otRate,
            'overtime_pay' => $otPay,
            'paid_leave_hours' => $paidLeaveHours,
            'paid_leave_pay' => $paidLeavePay,
            'bonus' => $bonus,
            'allowances' => $allowances,
            'gross_salary' => $gross,
            'tax_deduction' => $tax,
            'advance_deduction' => $advance,
            'other_deductions' => $other,
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
            'working_days' => (int) ($validated['working_days'] ?? 0),
            'present_days' => (int) ($validated['present_days'] ?? 0),
            'absent_days' => (int) ($validated['absent_days'] ?? 0),
            'total_hours_worked' => (float) ($validated['total_hours_worked'] ?? 0),
            'payment_method' => $validated['payment_method'],
            'payment_status' => $validated['payment_status'],
            'notes' => $validated['notes'] ?? null,
            'created_by' => Auth::id(),
        ]);

        return redirect()
            ->route('admin.payrolls.slip', $payroll->id)
            ->with('success', "Payroll {$payroll->payroll_number} generated successfully!");
    }

    public function slip(Payroll $payroll)
    {
        $payroll->load('employee.department');

        return view('admin.payrolls.slip', [
            'payroll' => $payroll,
            'employee' => $payroll->employee,
        ]);
    }

    public function markPaid(Payroll $payroll)
    {
        if ($payroll->payment_status === 'Cancelled') {
            return back()->with('error', "Cancelled payroll {$payroll->payroll_number} cannot be marked as Paid.");
        }

        $payroll->update([
            'payment_status' => 'Paid',
            'payment_date' => $payroll->payment_date ?: now(config('hr.timezone'))->format('Y-m-d'),
        ]);

        return back()->with('success', "Payroll {$payroll->payroll_number} marked as Paid.");
    }

    public function destroy(Payroll $payroll)
    {
        $payroll->delete();

        return redirect()->route('admin.payrolls.index')->with('success', "Payroll {$payroll->payroll_number} moved to trash.");
    }
}
