<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary Slip — {{ $payroll->payroll_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        @media print {
            .no-print { display: none !important; }
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            html, body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }
            .slip-sheet {
                box-shadow: none !important;
                border: 1px solid #e2e8f0 !important;
                border-radius: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                page-break-inside: avoid;
            }
            .slip-sheet .p-8 { padding: 1.15rem !important; }
            .slip-sheet .px-8 { padding-left: 1.15rem !important; padding-right: 1.15rem !important; }
            .slip-sheet .py-6 { padding-top: 0.9rem !important; padding-bottom: 0.9rem !important; }
            .slip-sheet .py-5 { padding-top: 0.75rem !important; padding-bottom: 0.75rem !important; }
        }
    </style>
</head>
@php
    $isEmbedded = request()->boolean('embedded');
    $statusBadge = match ($payroll->payment_status) {
        'Paid' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
        'Cancelled' => 'bg-rose-100 text-rose-800 border-rose-300',
        default => 'bg-amber-100 text-amber-800 border-amber-300',
    };
@endphp
<body class="{{ $isEmbedded ? 'bg-white' : 'bg-slate-100 p-4 sm:p-8' }} text-slate-800 antialiased">

    @unless($isEmbedded)
        <div class="no-print max-w-4xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.payrolls.index') }}"
               class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                <i class="fas fa-arrow-left"></i> Back to Payrolls
            </a>
            <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider shadow-md inline-flex items-center gap-2">
                <i class="fas fa-print"></i> Print Salary Slip / Save PDF
            </button>
        </div>
    @endunless

    <div class="slip-sheet {{ $isEmbedded ? 'w-full' : 'max-w-4xl mx-auto rounded-2xl border border-slate-200 shadow-lg' }} bg-white overflow-hidden">
        <!-- Reusable Company Letterhead -->
        @include('admin.report.partials.report-header', [
            'reportTitle' => 'Employee Salary Slip / Pay Stub',
            'reportSubtitle' => 'Official Payroll Earnings & Deductions Statement',
            'metaLabel' => 'Payroll Invoice #',
            'metaValue' => $payroll->payroll_number,
            'metaDate' => optional($payroll->created_at)->format('M d, Y h:i A'),
        ])

        <!-- Employee & Pay Period Grid -->
        <div class="px-8 py-5 grid grid-cols-1 md:grid-cols-2 gap-6 border-b border-slate-200 text-xs">
            <div class="space-y-1.5">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Employee Information</p>
                <p class="text-base font-black text-slate-900">{{ $employee?->name ?: 'N/A' }}</p>
                <p class="font-semibold text-slate-700">
                    Employee ID: <span class="font-mono font-bold">{{ $employee?->employee_id ?: ('EMP-' . $payroll->employee_id) }}</span>
                    @if($employee?->department?->name)
                        &bull; Dept: <span class="font-bold">{{ $employee->department->name }}</span>
                    @endif
                </p>
                @if($employee?->email || $employee?->mobile_number)
                    <p class="text-slate-600">
                        @if($employee?->email) Email: {{ $employee->email }} @endif
                        @if($employee?->mobile_number) &bull; Phone: {{ $employee->mobile_number }} @endif
                    </p>
                @endif
                @if($employee?->account_number)
                    <p class="text-slate-600">Account #: <span class="font-mono font-bold">{{ $employee->account_number }}</span></p>
                @endif
            </div>

            <div class="space-y-1.5 md:text-right">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Pay Period &amp; Status</p>
                <p><span class="font-bold text-slate-600">Pay Period:</span> <span class="font-bold text-slate-900">{{ optional($payroll->pay_period_start)->format('M d, Y') }} – {{ optional($payroll->pay_period_end)->format('M d, Y') }}</span></p>
                <p><span class="font-bold text-slate-600">Payment Method:</span> <span class="font-bold text-slate-900">{{ $payroll->payment_method }}</span></p>
                @if($payroll->payment_date)
                    <p><span class="font-bold text-slate-600">Payment Date:</span> <span class="font-bold text-slate-900">{{ $payroll->payment_date->format('M d, Y') }}</span></p>
                @endif
                <p class="pt-1">
                    <span class="px-3 py-1 rounded-md border text-[10px] font-black uppercase {{ $statusBadge }}">
                        {{ $payroll->payment_status }}
                    </span>
                </p>
            </div>
        </div>

        <!-- Attendance Snapshot -->
        <div class="px-8 py-3.5 grid grid-cols-4 gap-4 border-b border-slate-200 bg-slate-50/70 text-center text-xs">
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Working Days</p>
                <p class="text-sm font-black text-slate-900">{{ $payroll->working_days }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Present Days</p>
                <p class="text-sm font-black text-emerald-700">{{ $payroll->present_days }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Absent Days</p>
                <p class="text-sm font-black text-rose-600">{{ $payroll->absent_days }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Hours Worked</p>
                <p class="text-sm font-black text-blue-700">{{ number_format((float) $payroll->total_hours_worked, 2) }} hrs</p>
            </div>
        </div>

        <!-- Earnings vs Deductions Side-by-Side -->
        <div class="p-8 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Earnings -->
                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="bg-slate-900 text-white px-4 py-2.5 text-[11px] font-black uppercase tracking-wider">
                        Earnings
                    </div>
                    <table class="w-full text-xs">
                        <tbody class="divide-y divide-slate-100">
                            <tr>
                                <td class="px-4 py-2.5 font-semibold text-slate-700">Basic Salary</td>
                                <td class="px-4 py-2.5 text-right font-bold text-slate-900">${{ number_format((float) $payroll->basic_salary, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2.5 font-semibold text-slate-700">
                                    Overtime Pay
                                    @if((float) $payroll->overtime_hours > 0)
                                        <span class="text-[10px] text-slate-400">({{ number_format((float) $payroll->overtime_hours, 1) }}h &times; ${{ number_format((float) $payroll->overtime_rate, 2) }})</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right font-bold text-slate-900">${{ number_format((float) $payroll->overtime_pay, 2) }}</td>
                            </tr>
                            @if((float) ($payroll->paid_leave_pay ?? 0) > 0 || (float) ($payroll->paid_leave_hours ?? 0) > 0)
                            <tr>
                                <td class="px-4 py-2.5 font-semibold text-slate-700">
                                    Paid Leave / PTO
                                    @if((float) ($payroll->paid_leave_hours ?? 0) > 0)
                                        <span class="text-[10px] text-slate-400">({{ number_format((float) $payroll->paid_leave_hours, 2) }}h)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right font-bold text-slate-900">${{ number_format((float) $payroll->paid_leave_pay, 2) }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td class="px-4 py-2.5 font-semibold text-slate-700">Bonus</td>
                                <td class="px-4 py-2.5 text-right font-bold text-slate-900">${{ number_format((float) $payroll->bonus, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2.5 font-semibold text-slate-700">Allowances</td>
                                <td class="px-4 py-2.5 text-right font-bold text-slate-900">${{ number_format((float) $payroll->allowances, 2) }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-emerald-50 border-t border-emerald-200">
                            <tr>
                                <td class="px-4 py-2.5 font-black text-emerald-900 uppercase text-[11px]">Gross Earnings</td>
                                <td class="px-4 py-2.5 text-right font-black text-emerald-700">${{ number_format((float) $payroll->gross_salary, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Deductions -->
                <div class="border border-slate-200 rounded-xl overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="bg-slate-900 text-white px-4 py-2.5 text-[11px] font-black uppercase tracking-wider">
                            Deductions
                        </div>
                        <table class="w-full text-xs">
                            <tbody class="divide-y divide-slate-100">
                                <tr>
                                    <td class="px-4 py-2.5 font-semibold text-slate-700">Tax Deduction</td>
                                    <td class="px-4 py-2.5 text-right font-bold text-rose-600">${{ number_format((float) $payroll->tax_deduction, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-2.5 font-semibold text-slate-700">Advance / Loan Deduction</td>
                                    <td class="px-4 py-2.5 text-right font-bold text-rose-600">${{ number_format((float) $payroll->advance_deduction, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-2.5 font-semibold text-slate-700">Other Deductions</td>
                                    <td class="px-4 py-2.5 text-right font-bold text-rose-600">${{ number_format((float) $payroll->other_deductions, 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="bg-rose-50 border-t border-rose-200 px-4 py-2.5 flex items-center justify-between text-xs">
                        <span class="font-black text-rose-900 uppercase text-[11px]">Total Deductions</span>
                        <span class="font-black text-rose-700">-${{ number_format((float) $payroll->total_deductions, 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- Net Payable Highlight -->
            <div class="rounded-2xl bg-slate-900 text-white p-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Net Payable Salary (Gross - Deductions)</p>
                    @if(!empty($payroll->notes))
                        <p class="text-xs text-slate-300 mt-1">Note: {{ $payroll->notes }}</p>
                    @endif
                </div>
                <div class="text-right">
                    <p class="text-3xl font-black text-emerald-400">${{ number_format((float) $payroll->net_salary, 2) }}</p>
                </div>
            </div>

            <!-- Signatures -->
            <div class="pt-6 grid grid-cols-2 gap-8 text-xs text-slate-500">
                <div class="border-t border-slate-300 pt-2">
                    <p class="font-bold text-slate-700">Authorized Signature (HR / Finance)</p>
                </div>
                <div class="border-t border-slate-300 pt-2 text-right">
                    <p class="font-bold text-slate-700">Employee Signature</p>
                </div>
            </div>
        </div>

        <div class="px-8 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-[11px] text-slate-500 font-medium">
            <span>IT Investment Recoveries &bull; Official Payroll Statement</span>
            <span>{{ $payroll->payroll_number }}</span>
        </div>
    </div>
</body>
</html>
