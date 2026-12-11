<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit &amp; Loss Statement — IT Investment Recoveries</title>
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
        <div class="no-print max-w-5xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.report.profit-loss', $filters) }}"
               class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                <i class="fas fa-arrow-left"></i> Back to P&amp;L Report
            </a>
            <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider shadow-md inline-flex items-center gap-2">
                <i class="fas fa-print"></i> Print Statement / Save PDF
            </button>
        </div>
    @endunless

    <div class="report-sheet {{ $isEmbedded ? 'w-full' : 'max-w-5xl mx-auto rounded-2xl border border-slate-200 shadow-lg' }} bg-white overflow-hidden">
        @include('admin.report.partials.report-header', [
            'reportTitle' => 'Profit & Loss Statement',
            'reportSubtitle' => 'Period: ' . $filters['start_date'] . ' to ' . $filters['end_date'],
            'metaLabel' => $summary['is_profit'] ? 'Net Profit' : 'Net Loss',
            'metaValue' => '$' . number_format($summary['net_profit'], 2),
        ])

        <div class="px-8 py-4 grid grid-cols-2 sm:grid-cols-4 gap-4 border-b border-slate-200 bg-slate-50/70 text-center">
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Total Revenue</p>
                <p class="text-lg font-black text-blue-700">${{ number_format($summary['total_revenue'], 2) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Total Expenses</p>
                <p class="text-lg font-black text-rose-600">${{ number_format($summary['total_expenses'], 2) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">{{ $summary['is_profit'] ? 'Net Profit' : 'Net Loss' }}</p>
                <p class="text-lg font-black {{ $summary['is_profit'] ? 'text-emerald-700' : 'text-rose-700' }}">${{ number_format($summary['net_profit'], 2) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Profit Margin</p>
                <p class="text-lg font-black text-slate-900">{{ number_format($summary['profit_margin'], 2) }}%</p>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="bg-slate-900 text-white px-4 py-2.5 text-[11px] font-black uppercase tracking-wider">Revenue Breakdown</div>
                    <table class="w-full text-xs">
                        <tbody class="divide-y divide-slate-100">
                            @foreach($revenues as $rev)
                                <tr>
                                    <td class="px-4 py-2.5 font-bold text-slate-800">{{ $rev['label'] }} ({{ $rev['count'] }})</td>
                                    <td class="px-4 py-2.5 text-right font-black text-blue-700">${{ number_format($rev['amount'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-blue-50 border-t border-blue-200 font-black">
                            <tr>
                                <td class="px-4 py-2.5 uppercase text-[11px] text-blue-900">Total Revenue</td>
                                <td class="px-4 py-2.5 text-right text-blue-700">${{ number_format($summary['total_revenue'], 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="border border-slate-200 rounded-xl overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="bg-slate-900 text-white px-4 py-2.5 text-[11px] font-black uppercase tracking-wider">Expenses &amp; Payroll</div>
                        <table class="w-full text-xs">
                            <tbody class="divide-y divide-slate-100">
                                @foreach($expenses as $exp)
                                    <tr>
                                        <td class="px-4 py-2.5 font-bold text-slate-800">{{ $exp['label'] }} ({{ $exp['count'] }})</td>
                                        <td class="px-4 py-2.5 text-right font-black text-rose-600">${{ number_format($exp['amount'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="bg-rose-50 border-t border-rose-200 px-4 py-2.5 flex items-center justify-between text-xs font-black">
                        <span class="uppercase text-[11px] text-rose-900">Total Expenses</span>
                        <span class="text-rose-700">${{ number_format($summary['total_expenses'], 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-slate-900 text-white p-5 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Net Operating Result (Revenue - Expenses)</p>
                    <p class="text-xs text-slate-300 mt-0.5">Profit Margin: {{ number_format($summary['profit_margin'], 2) }}%</p>
                </div>
                <p class="text-2xl font-black {{ $summary['is_profit'] ? 'text-emerald-400' : 'text-rose-400' }}">
                    ${{ number_format($summary['net_profit'], 2) }}
                </p>
            </div>
        </div>

        <div class="px-8 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-[11px] text-slate-500 font-medium">
            <span>IT Investment Recoveries &bull; Profit &amp; Loss Statement</span>
            <span>{{ $filters['start_date'] }} – {{ $filters['end_date'] }}</span>
        </div>
    </div>
</body>
</html>
