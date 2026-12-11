<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Performance &amp; Attendance Report — IT Investment Recoveries</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        @media print {
            .no-print { display: none !important; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            html, body { background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
            .report-sheet { box-shadow: none !important; border: none !important; max-width: 100% !important; width: 100% !important; margin: 0 !important; }
            .report-sheet .p-6, .report-sheet .sm\:p-8 { padding: 1.15rem !important; }
            .report-sheet .px-8 { padding-left: 1.15rem !important; padding-right: 1.15rem !important; }
        }
    </style>
</head>
@php
    $isEmbedded = request()->boolean('embedded');
@endphp
<body class="{{ $isEmbedded ? 'bg-white' : 'bg-slate-100 p-4 sm:p-8' }} text-slate-800 antialiased">

    @unless($isEmbedded)
        <div class="no-print max-w-6xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.report.employees', $filters) }}"
               class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                <i class="fas fa-arrow-left"></i> Back to Employee Report
            </a>
            <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider shadow-md inline-flex items-center gap-2">
                <i class="fas fa-print"></i> Print Report / Save PDF
            </button>
        </div>
    @endunless

    <div class="report-sheet {{ $isEmbedded ? 'w-full' : 'max-w-6xl mx-auto rounded-2xl border border-slate-200 shadow-lg' }} bg-white overflow-hidden">
        @include('admin.report.partials.report-header', [
            'reportTitle' => 'Employee Attendance & Payroll Report',
            'reportSubtitle' => 'Period: ' . $filters['start_date'] . ' to ' . $filters['end_date'],
            'metaLabel' => 'Employees',
            'metaValue' => number_format($summary['total_employees']),
        ])

        <div class="px-8 py-4 grid grid-cols-2 sm:grid-cols-5 gap-4 border-b border-slate-200 bg-slate-50/70 text-center">
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Employees</p>
                <p class="text-lg font-black text-slate-900">{{ number_format($summary['total_employees']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Active</p>
                <p class="text-lg font-black text-emerald-600">{{ number_format($summary['active_employees']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Present Days</p>
                <p class="text-lg font-black text-blue-700">{{ number_format($summary['total_present_days']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Hours Worked</p>
                <p class="text-lg font-black text-indigo-600">{{ number_format($summary['total_hours_worked'], 2) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Net Payroll</p>
                <p class="text-lg font-black text-emerald-700">${{ number_format($summary['total_net_payroll'], 2) }}</p>
            </div>
        </div>

        <div class="p-6 sm:p-8">
            @if(count($rows) > 0)
                <table class="w-full text-left text-xs border border-slate-200">
                    <thead class="bg-slate-900 text-white text-[10px] font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-3 py-2.5">#</th>
                            <th class="px-3 py-2.5">Code</th>
                            <th class="px-3 py-2.5">Employee Name</th>
                            <th class="px-3 py-2.5">Department</th>
                            <th class="px-3 py-2.5 text-right">Present</th>
                            <th class="px-3 py-2.5 text-right">Absent</th>
                            <th class="px-3 py-2.5 text-right">Hours</th>
                            <th class="px-3 py-2.5 text-right">Leaves Left</th>
                            <th class="px-3 py-2.5 text-right">Net Payroll</th>
                            <th class="px-3 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($rows as $i => $row)
                            <tr class="{{ $i % 2 === 1 ? 'bg-slate-50/60' : 'bg-white' }}">
                                <td class="px-3 py-2 font-bold text-slate-500">{{ $i + 1 }}</td>
                                <td class="px-3 py-2 font-mono text-[11px] text-slate-700">{{ $row['employee_code'] }}</td>
                                <td class="px-3 py-2 font-bold text-slate-900">{{ $row['name'] }}</td>
                                <td class="px-3 py-2 text-slate-700">{{ $row['department'] }}</td>
                                <td class="px-3 py-2 text-right font-bold text-emerald-700">{{ $row['present_days'] }}</td>
                                <td class="px-3 py-2 text-right font-bold text-rose-600">{{ $row['absent_days'] }}</td>
                                <td class="px-3 py-2 text-right font-black text-blue-700">{{ number_format($row['hours_worked'], 2) }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-slate-700">{{ $row['remaining_leaves'] }}</td>
                                <td class="px-3 py-2 text-right font-black text-emerald-700">${{ number_format($row['net_payroll'], 2) }}</td>
                                <td class="px-3 py-2 font-bold uppercase text-[10px] text-slate-700">{{ $row['status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100 border-t-2 border-slate-900 font-black text-slate-900">
                        <tr>
                            <td colspan="4" class="px-3 py-3 text-right uppercase tracking-wider text-[11px]">Grand Total</td>
                            <td class="px-3 py-3 text-right text-emerald-700">{{ number_format($summary['total_present_days']) }}</td>
                            <td class="px-3 py-3"></td>
                            <td class="px-3 py-3 text-right text-blue-700">{{ number_format($summary['total_hours_worked'], 2) }}</td>
                            <td class="px-3 py-3"></td>
                            <td class="px-3 py-3 text-right text-emerald-700">${{ number_format($summary['total_net_payroll'], 2) }}</td>
                            <td class="px-3 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            @else
                <div class="p-8 text-center border border-dashed border-slate-300 rounded-xl text-xs font-semibold text-slate-500">
                    No employees found for the selected filters.
                </div>
            @endif
        </div>

        <div class="px-8 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-[11px] text-slate-500 font-medium">
            <span>IT Investment Recoveries &bull; Employee Report</span>
            <span>{{ $filters['start_date'] }} – {{ $filters['end_date'] }}</span>
        </div>
    </div>
</body>
</html>
