@extends('employee.layouts.app')

@section('title', 'My Payslips — Employee Portal')
@section('page_title', 'My Payslips')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Paid Payslips</h3>
            <p class="text-[11px] text-slate-400 mt-0.5">Only finalized, paid payroll statements are shown here.</p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Payroll #</th>
                    <th class="px-4 py-3">Pay Period</th>
                    <th class="px-4 py-3">Payment Date</th>
                    <th class="px-4 py-3 text-right">Hours</th>
                    <th class="px-4 py-3 text-right">Gross</th>
                    <th class="px-4 py-3 text-right">Net Salary</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($payrolls as $payroll)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-mono font-bold text-[#153d77]">{{ $payroll->payroll_number }}</td>
                        <td class="px-4 py-3 text-slate-600 whitespace-nowrap">
                            {{ optional($payroll->pay_period_start)->format('M d') }} – {{ optional($payroll->pay_period_end)->format('M d, Y') }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ optional($payroll->payment_date)->format('M d, Y') ?: '-' }}</td>
                        <td class="px-4 py-3 text-right text-slate-600">{{ number_format((float) $payroll->total_hours_worked, 1) }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-slate-700">${{ number_format((float) $payroll->gross_salary, 2) }}</td>
                        <td class="px-4 py-3 text-right font-black text-emerald-700">${{ number_format((float) $payroll->net_salary, 2) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('employee.payroll.slip', $payroll->id) }}" target="_blank"
                               class="px-3 py-1.5 rounded-lg bg-[#153d77] hover:bg-[#0f2d59] text-white text-[11px] font-bold inline-flex items-center gap-1 transition-colors">
                                <i class="fa-solid fa-file-invoice text-[10px]"></i> View Slip
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">No paid payslips available yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($payrolls->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $payrolls->links() }}</div>
    @endif
</div>
@endsection
