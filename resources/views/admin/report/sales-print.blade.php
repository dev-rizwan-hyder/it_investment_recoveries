<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales &amp; Accounts Receivable Report — IT Investment Recoveries</title>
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
@php $isEmbedded = request()->boolean('embedded'); @endphp
<body class="{{ $isEmbedded ? 'bg-white' : 'bg-slate-100 p-4 sm:p-8' }} text-slate-800 antialiased">

    @unless($isEmbedded)
        <div class="no-print max-w-6xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.report.sales', $filters) }}"
               class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                <i class="fas fa-arrow-left"></i> Back to Sales Report
            </a>
            <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider shadow-md inline-flex items-center gap-2">
                <i class="fas fa-print"></i> Print Report / Save PDF
            </button>
        </div>
    @endunless

    <div class="report-sheet {{ $isEmbedded ? 'w-full' : 'max-w-6xl mx-auto rounded-2xl border border-slate-200 shadow-lg' }} bg-white overflow-hidden">
        @include('admin.report.partials.report-header', [
            'reportTitle' => 'Sales & Accounts Receivable Report',
            'reportSubtitle' => 'Period: ' . $filters['start_date'] . ' to ' . $filters['end_date'],
            'metaLabel' => 'Total Billed',
            'metaValue' => '$' . number_format($summary['total_billed'], 2),
        ])

        <div class="px-8 py-4 grid grid-cols-2 sm:grid-cols-5 gap-4 border-b border-slate-200 bg-slate-50/70 text-center">
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Invoices</p><p class="text-lg font-black text-slate-900">{{ number_format($summary['total_invoices']) }}</p></div>
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Total Billed</p><p class="text-lg font-black text-blue-700">${{ number_format($summary['total_billed'], 2) }}</p></div>
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Collected</p><p class="text-lg font-black text-emerald-700">${{ number_format($summary['total_collected'], 2) }}</p></div>
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Pending</p><p class="text-lg font-black text-amber-600">${{ number_format($summary['total_pending'], 2) }}</p></div>
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Overdue</p><p class="text-lg font-black text-rose-600">${{ number_format($summary['overdue_amount'], 2) }}</p></div>
        </div>

        <div class="p-6 sm:p-8">
            @if(count($invoices) > 0)
                <table class="w-full text-left text-xs border border-slate-200">
                    <thead class="bg-slate-900 text-white text-[10px] font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-3 py-2.5">#</th>
                            <th class="px-3 py-2.5">Invoice #</th>
                            <th class="px-3 py-2.5">Date</th>
                            <th class="px-3 py-2.5">Due Date</th>
                            <th class="px-3 py-2.5">Customer / Company</th>
                            <th class="px-3 py-2.5 text-right">Subtotal</th>
                            <th class="px-3 py-2.5 text-right">Tax</th>
                            <th class="px-3 py-2.5 text-right">Total</th>
                            <th class="px-3 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($invoices as $i => $inv)
                            <tr class="{{ $i % 2 === 1 ? 'bg-slate-50/60' : 'bg-white' }}">
                                <td class="px-3 py-2 font-bold text-slate-500">{{ $i + 1 }}</td>
                                <td class="px-3 py-2 font-mono font-bold text-blue-700">{{ $inv['invoice_number'] }}</td>
                                <td class="px-3 py-2 text-slate-700">{{ $inv['service_date'] }}</td>
                                <td class="px-3 py-2 {{ $inv['is_overdue'] ? 'font-bold text-rose-600' : 'text-slate-700' }}">{{ $inv['due_date'] }}</td>
                                <td class="px-3 py-2"><span class="font-bold text-slate-900">{{ $inv['customer_name'] }}</span> <span class="text-slate-500">{{ $inv['customer_company'] !== '-' ? '(' . $inv['customer_company'] . ')' : '' }}</span></td>
                                <td class="px-3 py-2 text-right font-semibold">${{ number_format($inv['subtotal'], 2) }}</td>
                                <td class="px-3 py-2 text-right">${{ number_format($inv['tax_amount'], 2) }}</td>
                                <td class="px-3 py-2 text-right font-black">${{ number_format($inv['total'], 2) }}</td>
                                <td class="px-3 py-2 font-bold uppercase text-[10px]">{{ $inv['display_status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="p-8 text-center border border-dashed border-slate-300 rounded-xl text-xs font-semibold text-slate-500">No invoices found for this period.</div>
            @endif
        </div>

        <div class="px-8 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-[11px] text-slate-500 font-medium">
            <span>IT Investment Recoveries &bull; Sales &amp; Receivables Report</span>
            <span>{{ $filters['start_date'] }} – {{ $filters['end_date'] }}</span>
        </div>
    </div>
</body>
</html>
