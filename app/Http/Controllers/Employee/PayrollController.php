<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use Illuminate\Support\Facades\Auth;

class PayrollController extends Controller
{
    public function index()
    {
        $employee = Auth::user()->employee;

        $payrolls = Payroll::where('employee_id', $employee->id)
            ->where('payment_status', 'Paid')
            ->orderByDesc('pay_period_end')
            ->paginate(15);

        return view('employee.payroll', [
            'employee' => $employee,
            'payrolls' => $payrolls,
        ]);
    }

    public function slip(Payroll $payroll)
    {
        $employee = Auth::user()->employee;

        if ((int) $payroll->employee_id !== (int) $employee->id || $payroll->payment_status !== 'Paid') {
            abort(403, 'You are not authorized to view this payslip.');
        }

        $payroll->load('employee.department');

        return view('admin.payrolls.slip', [
            'payroll' => $payroll,
            'employee' => $payroll->employee,
        ]);
    }
}
