@extends('layouts.admin')

@section('content')
<div class="w-full px-3 sm:px-5 py-4 space-y-5">
    @if(session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
            <i class="fas fa-check-circle text-emerald-500"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
            <i class="fas fa-exclamation-circle text-rose-500"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Header -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-black text-slate-900 tracking-tight">HR Payroll Management</h1>
            <p class="text-xs text-slate-500 font-medium mt-0.5">Generate employee payrolls, track payouts, and print official salary slips.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <form method="POST" action="{{ route('admin.attendance.sync-square') }}" class="inline">
                @csrf
                <button type="submit"
                    class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider shadow-sm inline-flex items-center gap-2 transition-colors">
                    <i class="fas fa-sync-alt"></i> Sync Square Timecards
                </button>
            </form>
            <a href="{{ route('admin.payrolls.create') }}"
               class="px-5 py-2.5 rounded-xl bg-[#153d77] hover:bg-[#0f2d59] text-white text-xs font-black uppercase tracking-wider shadow-sm inline-flex items-center gap-2 transition-colors">
                <i class="fas fa-plus"></i> Generate Payroll
            </a>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Payrolls</p>
            <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($summary['total_count']) }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Net Payroll</p>
            <p class="text-2xl font-black text-blue-700 mt-1">${{ number_format($summary['total_net'], 2) }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Paid</p>
            <p class="text-2xl font-black text-emerald-600 mt-1">${{ number_format($summary['total_paid'], 2) }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pending Payout</p>
            <p class="text-2xl font-black text-amber-600 mt-1">${{ number_format($summary['total_pending'], 2) }}</p>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" action="{{ route('admin.payrolls.index') }}"
          class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="lg:col-span-5 space-y-1">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Search Payroll # or Employee</label>
            <input type="text" name="search" value="{{ $search }}" placeholder="Payroll #, employee name, code..."
                class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
        </div>
        <div class="lg:col-span-3 space-y-1">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Pay Month</label>
            <input type="month" name="pay_month" value="{{ $payMonth }}"
                class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
        </div>
        <div class="lg:col-span-2 space-y-1">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Status</label>
            <select name="payment_status" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                <option value="">All Status</option>
                <option value="Pending" {{ $status === 'Pending' ? 'selected' : '' }}>Pending</option>
                <option value="Paid" {{ $status === 'Paid' ? 'selected' : '' }}>Paid</option>
                <option value="Cancelled" {{ $status === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
        </div>
        <div class="lg:col-span-2 flex items-center gap-2">
            <button type="submit" class="flex-1 h-10 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                Filter
            </button>
            @if($search !== '' || $payMonth !== '' || $status !== '')
                <a href="{{ route('admin.payrolls.index') }}" class="h-10 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold inline-flex items-center">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Payroll Listing -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @if($payrolls->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Payroll #</th>
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3">Pay Period</th>
                            <th class="px-4 py-3 text-right">Attendance</th>
                            <th class="px-4 py-3 text-right">Gross</th>
                            <th class="px-4 py-3 text-right">Deductions</th>
                            <th class="px-4 py-3 text-right">Net Salary</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payrolls as $payroll)
                            @php
                                $badge = match ($payroll->payment_status) {
                                    'Paid' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'Cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3 font-mono font-bold text-blue-700">{{ $payroll->payroll_number }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $payroll->employee?->name ?: 'Unknown Employee' }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $payroll->employee?->employee_id ?: ('EMP-' . $payroll->employee_id) }} &bull; {{ $payroll->payment_method }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 whitespace-nowrap">
                                    {{ optional($payroll->pay_period_start)->format('M d') }} – {{ optional($payroll->pay_period_end)->format('M d, Y') }}
                                </td>
                                <td class="px-4 py-3 text-right text-slate-600">
                                    <span class="font-bold text-slate-800">{{ $payroll->present_days }}</span>/{{ $payroll->working_days }} d
                                    <div class="text-[10px] text-slate-400">{{ number_format((float) $payroll->total_hours_worked, 1) }} hrs</div>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-700">${{ number_format((float) $payroll->gross_salary, 2) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-rose-600">-${{ number_format((float) $payroll->total_deductions, 2) }}</td>
                                <td class="px-4 py-3 text-right font-black text-emerald-700">${{ number_format((float) $payroll->net_salary, 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-md border text-[10px] font-bold uppercase {{ $badge }}">
                                        {{ $payroll->payment_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" onclick="openPayrollSlipModal({{ $payroll->id }})"
                                            class="px-2.5 py-1.5 rounded-lg bg-[#153d77] hover:bg-[#0f2d59] text-white text-[11px] font-bold inline-flex items-center gap-1 transition-colors">
                                            <i class="fas fa-file-invoice text-[10px]"></i> Slip
                                        </button>

                                        @if($payroll->payment_status !== 'Paid')
                                            <form action="{{ route('admin.payrolls.mark-paid', $payroll->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="Mark as Paid"
                                                    class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 text-[11px] font-bold transition-colors">
                                                    Paid
                                                </button>
                                            </form>
                                        @endif

                                        <form action="{{ route('admin.payrolls.destroy', $payroll->id) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Move this payroll to trash?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete"
                                                class="px-2 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 text-[11px] font-bold transition-colors">
                                                <i class="fas fa-trash-alt text-[10px]"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($payrolls->hasPages())
                <div class="px-5 py-3 border-t border-slate-100 bg-slate-50">
                    {{ $payrolls->links() }}
                </div>
            @endif
        @else
            <div class="p-12 text-center space-y-2">
                <i class="fas fa-money-check-alt text-3xl text-slate-300"></i>
                <p class="text-sm font-bold text-slate-700">No payroll records found</p>
                <p class="text-xs text-slate-500">Click "Generate Payroll" above to create an employee salary slip.</p>
            </div>
        @endif
    </div>
</div>

<!-- Salary Slip Popup Modal -->
<div id="payrollSlipModal" class="hidden fixed inset-0 z-[130] flex items-center justify-center p-2 sm:p-5">
    <div class="fixed inset-0 bg-slate-900/65 backdrop-blur-sm" onclick="closePayrollSlipModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-5xl h-[90vh] flex flex-col overflow-hidden border border-slate-200">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50 shrink-0">
            <span class="text-xs font-black uppercase tracking-wider text-slate-800">Employee Salary Slip / Payroll Invoice</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="printPayrollSlipIframe()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider inline-flex items-center gap-1.5 shadow-sm">
                    <i class="fas fa-print"></i> Print Slip / Save PDF
                </button>
                <a id="payroll-slip-full-link" href="#" target="_blank" rel="noopener"
                    class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fas fa-external-link-alt text-[10px]"></i> Full Page
                </a>
                <button type="button" onclick="closePayrollSlipModal()"
                    class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        <div class="relative flex-1 bg-white overflow-hidden">
            <div id="payroll-slip-loading" class="absolute inset-0 bg-white flex flex-col items-center justify-center text-xs font-bold text-slate-500 z-10">
                <i class="fas fa-spinner fa-spin text-blue-600 text-xl mb-2"></i>
                Loading salary slip...
            </div>
            <iframe id="payroll-slip-iframe" src="about:blank" class="w-full h-full border-0 bg-white"></iframe>
        </div>
    </div>
</div>

<script>
    function openPayrollSlipModal(payrollId) {
        const modal = document.getElementById('payrollSlipModal');
        const loading = document.getElementById('payroll-slip-loading');
        const iframe = document.getElementById('payroll-slip-iframe');
        const fullLink = document.getElementById('payroll-slip-full-link');

        const url = `{{ url('/admin/hr/payrolls') }}/${payrollId}/slip`;
        if (fullLink) fullLink.href = url;

        modal.classList.remove('hidden');
        loading.classList.remove('hidden');
        iframe.onload = () => loading.classList.add('hidden');
        iframe.src = `${url}?embedded=1`;
    }

    function closePayrollSlipModal() {
        document.getElementById('payrollSlipModal')?.classList.add('hidden');
        const iframe = document.getElementById('payroll-slip-iframe');
        if (iframe) iframe.src = 'about:blank';
    }

    function printPayrollSlipIframe() {
        const iframe = document.getElementById('payroll-slip-iframe');
        if (iframe && iframe.contentWindow) {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }
    }
</script>
@endsection
