@extends('layouts.admin')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .payroll-create-page .select2-container { width: 100% !important; }
    .payroll-create-page .select2-container--default .select2-selection--single {
        height: 40px !important;
        background-color: #f8fafc !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.75rem !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 28px 0 12px !important;
        font-size: 0.8125rem !important;
        font-weight: 600 !important;
        color: #1e293b !important;
    }
    .payroll-create-page .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px !important;
        right: 8px !important;
    }
</style>

<div class="payroll-create-page w-full px-3 sm:px-5 py-4 space-y-5">
    <!-- Header -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-5 py-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.payrolls.index') }}"
               class="h-9 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
                <i class="fas fa-arrow-left text-xs"></i> Back to Payrolls
            </a>
            <div>
                <h1 class="text-base font-black text-slate-900">Generate Employee Payroll</h1>
                <p class="text-xs text-slate-500 font-medium">Select an employee to load attendance hours, calculate earnings/deductions, and issue a salary slip.</p>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-semibold space-y-1">
            @foreach($errors->all() as $err)
                <div>&bull; {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('admin.payrolls.store') }}" method="POST" class="space-y-5">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Left & Center: Employee, Earnings & Deductions (8 cols) -->
            <div class="lg:col-span-8 space-y-5">
                <!-- Employee & Pay Period -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">1. Employee &amp; Pay Period</p>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                        <div class="md:col-span-6 space-y-1">
                            <label for="payroll-employee-select" class="block text-xs font-bold text-slate-700">
                                Select Employee <span class="text-rose-500">*</span>
                            </label>
                            <select id="payroll-employee-select" name="employee_id" required>
                                <option value="">-- Choose Employee --</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}" {{ (int) old('employee_id', $selectedEmployeeId) === (int) $emp->id ? 'selected' : '' }}>
                                        {{ $emp->name }} ({{ $emp->employee_id ?: 'EMP-' . $emp->id }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-3 space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Period Start *</label>
                            <input type="date" id="pay_period_start" name="pay_period_start" required
                                value="{{ old('pay_period_start', $defaultStart) }}"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                        </div>

                        <div class="md:col-span-3 space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Period End *</label>
                            <input type="date" id="pay_period_end" name="pay_period_end" required
                                value="{{ old('pay_period_end', $defaultEnd) }}"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                        </div>
                    </div>

                    <!-- Auto-loaded Employee & Attendance Bar -->
                    <div id="emp-info-bar" class="hidden rounded-xl bg-slate-50 border border-slate-200 p-3.5 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div>
                            <p class="text-[10px] font-bold uppercase text-slate-400">Department</p>
                            <p id="emp-dept" class="font-bold text-slate-800 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase text-slate-400">Bank Account</p>
                            <p id="emp-account" class="font-mono font-bold text-slate-800 mt-0.5">-</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase text-slate-400">Attendance (Present / Working)</p>
                            <p id="emp-attendance-summary" class="font-bold text-blue-700 mt-0.5">0 / 0 days</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase text-slate-400">Total Hours Worked</p>
                            <p id="emp-hours-summary" class="font-bold text-emerald-700 mt-0.5">0.00 hrs</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="space-y-1">
                            <label class="block text-[10px] font-bold uppercase text-slate-500">Working Days</label>
                            <input type="number" min="0" id="working_days" name="working_days" value="{{ old('working_days', 0) }}"
                                class="w-full h-9 px-3 rounded-lg border border-slate-200 bg-white text-xs font-bold">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[10px] font-bold uppercase text-slate-500">Present Days</label>
                            <input type="number" min="0" id="present_days" name="present_days" value="{{ old('present_days', 0) }}"
                                class="w-full h-9 px-3 rounded-lg border border-slate-200 bg-white text-xs font-bold">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[10px] font-bold uppercase text-slate-500">Absent Days</label>
                            <input type="number" min="0" id="absent_days" name="absent_days" value="{{ old('absent_days', 0) }}"
                                class="w-full h-9 px-3 rounded-lg border border-slate-200 bg-white text-xs font-bold">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[10px] font-bold uppercase text-slate-500">Hours Worked</label>
                            <input type="number" step="0.01" min="0" id="total_hours_worked" name="total_hours_worked" value="{{ old('total_hours_worked', 0) }}"
                                class="w-full h-9 px-3 rounded-lg border border-slate-200 bg-white text-xs font-bold">
                        </div>
                    </div>
                </div>

                <!-- Earnings & Deductions -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                        <p class="text-[10px] font-black uppercase tracking-widest text-emerald-600">2. Earnings ($)</p>

                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Basic Salary ($) *</label>
                            <input type="number" step="0.01" min="0" required id="basic_salary" name="basic_salary" value="{{ old('basic_salary', '0.00') }}"
                                class="calc-input w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-sm font-black text-slate-900 outline-none focus:border-blue-500 focus:bg-white">
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Overtime Hours</label>
                                <input type="number" step="0.01" min="0" id="overtime_hours" name="overtime_hours" value="{{ old('overtime_hours', '0') }}"
                                    class="calc-input w-full h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs font-bold outline-none focus:border-blue-500 focus:bg-white">
                            </div>
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">OT Rate ($/hr)</label>
                                <input type="number" step="0.01" min="0" id="overtime_rate" name="overtime_rate" value="{{ old('overtime_rate', '0') }}"
                                    class="calc-input w-full h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs font-bold outline-none focus:border-blue-500 focus:bg-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Paid Leave Hours</label>
                                <input type="number" step="0.01" min="0" id="paid_leave_hours" name="paid_leave_hours" value="{{ old('paid_leave_hours', '0') }}"
                                    class="calc-input w-full h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs font-bold outline-none focus:border-blue-500 focus:bg-white">
                            </div>
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Paid Leave Pay ($)</label>
                                <input type="number" step="0.01" min="0" id="paid_leave_pay" name="paid_leave_pay" value="{{ old('paid_leave_pay', '0.00') }}"
                                    class="calc-input w-full h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs font-bold outline-none focus:border-blue-500 focus:bg-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Bonus ($)</label>
                                <input type="number" step="0.01" min="0" id="bonus" name="bonus" value="{{ old('bonus', '0.00') }}"
                                    class="calc-input w-full h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs font-bold outline-none focus:border-blue-500 focus:bg-white">
                            </div>
                            <div class="space-y-1">
                                <label class="block text-xs font-bold text-slate-700">Allowances ($)</label>
                                <input type="number" step="0.01" min="0" id="allowances" name="allowances" value="{{ old('allowances', '0.00') }}"
                                    class="calc-input w-full h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs font-bold outline-none focus:border-blue-500 focus:bg-white">
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                        <p class="text-[10px] font-black uppercase tracking-widest text-rose-600">3. Deductions ($)</p>

                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Tax Deduction ($)</label>
                            <input type="number" step="0.01" min="0" id="tax_deduction" name="tax_deduction" value="{{ old('tax_deduction', '0.00') }}"
                                class="calc-input w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-sm font-bold text-rose-700 outline-none focus:border-blue-500 focus:bg-white">
                        </div>

                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Advance / Loan Deduction ($)</label>
                            <input type="number" step="0.01" min="0" id="advance_deduction" name="advance_deduction" value="{{ old('advance_deduction', '0.00') }}"
                                class="calc-input w-full h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs font-bold text-rose-700 outline-none focus:border-blue-500 focus:bg-white">
                        </div>

                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Other Deductions ($)</label>
                            <input type="number" step="0.01" min="0" id="other_deductions" name="other_deductions" value="{{ old('other_deductions', '0.00') }}"
                                class="calc-input w-full h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs font-bold text-rose-700 outline-none focus:border-blue-500 focus:bg-white">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Live Salary Summary & Payment (4 cols) -->
            <div class="lg:col-span-4 space-y-5">
                <div class="bg-slate-900 text-white rounded-2xl shadow-lg p-5 space-y-4">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Live Payroll Summary</p>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-300">Basic Salary</span>
                            <span id="sum-basic" class="font-bold">$0.00</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-300">Overtime Pay</span>
                            <span id="sum-ot" class="font-bold">$0.00</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-300">Bonus &amp; Allowances</span>
                            <span id="sum-extra" class="font-bold">$0.00</span>
                        </div>
                        <div class="pt-2 border-t border-slate-700 flex justify-between text-sm">
                            <span class="font-bold text-slate-200">Gross Salary</span>
                            <span id="sum-gross" class="font-black text-blue-400">$0.00</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-rose-300">Total Deductions</span>
                            <span id="sum-deductions" class="font-bold text-rose-400">-$0.00</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-emerald-500/15 border border-emerald-400/30 text-center">
                        <p class="text-[10px] font-black uppercase tracking-widest text-emerald-300">Net Payable Salary</p>
                        <p id="sum-net" class="text-3xl font-black text-emerald-400 mt-1">$0.00</p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">4. Payment Details</p>

                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-700">Payment Method</label>
                        <select name="payment_method" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500">
                            <option value="Bank Transfer">Bank Transfer / Direct Deposit</option>
                            <option value="Check">Check</option>
                            <option value="Cash">Cash</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Status</label>
                            <select name="payment_status" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500">
                                <option value="Pending">Pending</option>
                                <option value="Paid">Paid</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Payment Date</label>
                            <input type="date" name="payment_date" value="{{ old('payment_date', now(config('hr.timezone'))->format('Y-m-d')) }}"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-700">Notes</label>
                        <textarea name="notes" rows="2" placeholder="Optional payroll memo..."
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium outline-none focus:border-blue-500">{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit"
                        class="w-full py-3 rounded-xl bg-[#153d77] hover:bg-[#0f2d59] text-white text-xs font-black uppercase tracking-wider shadow-md transition-all cursor-pointer">
                        <i class="fas fa-file-invoice-dollar mr-1.5"></i> Generate Payroll &amp; Slip
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    (function () {
        const empSummaryUrl = @json(route('admin.payrolls.employee-summary'));

        function num(id) {
            return parseFloat(document.getElementById(id)?.value || 0) || 0;
        }

        function fmtMoney(v) {
            return '$' + Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function recalcPayroll() {
            const basic = num('basic_salary');
            const otPay = num('overtime_hours') * num('overtime_rate');
            const leavePay = num('paid_leave_pay');
            const extra = num('bonus') + num('allowances');
            const gross = basic + otPay + leavePay + extra;
            const deductions = num('tax_deduction') + num('advance_deduction') + num('other_deductions');
            const net = Math.max(0, gross - deductions);

            document.getElementById('sum-basic').textContent = fmtMoney(basic);
            document.getElementById('sum-ot').textContent = fmtMoney(otPay);
            document.getElementById('sum-extra').textContent = fmtMoney(extra);
            document.getElementById('sum-gross').textContent = fmtMoney(gross);
            document.getElementById('sum-deductions').textContent = '-' + fmtMoney(deductions);
            document.getElementById('sum-net').textContent = fmtMoney(net);
        }

        async function loadEmployeeSummary() {
            const empId = document.getElementById('payroll-employee-select')?.value;
            const start = document.getElementById('pay_period_start')?.value;
            const end = document.getElementById('pay_period_end')?.value;
            const bar = document.getElementById('emp-info-bar');
            if (!empId) {
                bar?.classList.add('hidden');
                return;
            }

            try {
                const res = await fetch(`${empSummaryUrl}?employee_id=${empId}&start=${start}&end=${end}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok || !data.success) return;

                document.getElementById('emp-dept').textContent = data.employee.department || '-';
                document.getElementById('emp-account').textContent = data.employee.account_number || '-';
                document.getElementById('emp-attendance-summary').textContent =
                    `${data.attendance.present_days} / ${data.attendance.working_days} days`;
                document.getElementById('emp-hours-summary').textContent =
                    `${Number(data.attendance.total_hours_worked || 0).toFixed(2)} hrs`;

                document.getElementById('working_days').value = data.attendance.working_days;
                document.getElementById('present_days').value = data.attendance.present_days;
                document.getElementById('absent_days').value = data.attendance.absent_days;
                document.getElementById('total_hours_worked').value = data.attendance.total_hours_worked;

                if (data.payroll_suggestion) {
                    const s = data.payroll_suggestion;
                    document.getElementById('basic_salary').value = Number(s.basic_salary || 0).toFixed(2);
                    document.getElementById('overtime_hours').value = Number(s.overtime_hours || 0).toFixed(2);
                    document.getElementById('overtime_rate').value = Number(s.overtime_rate || 0).toFixed(2);
                    document.getElementById('paid_leave_hours').value = Number(s.paid_leave_hours || 0).toFixed(2);
                    document.getElementById('paid_leave_pay').value = Number(s.paid_leave_pay || 0).toFixed(2);
                    if (s.total_hours > 0) {
                        document.getElementById('total_hours_worked').value = Number(s.total_hours).toFixed(2);
                    }
                    recalcPayroll();
                }

                bar?.classList.remove('hidden');
            } catch (e) {}
        }

        document.querySelectorAll('.calc-input').forEach(el => el.addEventListener('input', recalcPayroll));
        document.getElementById('pay_period_start')?.addEventListener('change', loadEmployeeSummary);
        document.getElementById('pay_period_end')?.addEventListener('change', loadEmployeeSummary);

        if (window.jQuery && jQuery.fn.select2) {
            jQuery('#payroll-employee-select').select2({ width: '100%' }).on('change', loadEmployeeSummary);
        } else {
            document.getElementById('payroll-employee-select')?.addEventListener('change', loadEmployeeSummary);
        }

        recalcPayroll();
        if (document.getElementById('payroll-employee-select')?.value) {
            loadEmployeeSummary();
        }
    })();
</script>
@endsection
