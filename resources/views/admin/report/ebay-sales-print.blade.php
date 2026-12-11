<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eBay Sales &amp; Profit Report — IT Investment Recoveries</title>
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
            <a href="{{ route('admin.report.ebay-sales', $filters) }}"
               class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                <i class="fas fa-arrow-left"></i> Back to eBay Sales Report
            </a>
            <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider shadow-md inline-flex items-center gap-2">
                <i class="fas fa-print"></i> Print Report / Save PDF
            </button>
        </div>
    @endunless

    <div class="report-sheet {{ $isEmbedded ? 'w-full' : 'max-w-6xl mx-auto rounded-2xl border border-slate-200 shadow-lg' }} bg-white overflow-hidden">
        @include('admin.report.partials.report-header', [
            'reportTitle' => 'eBay Sales & Profit Report',
            'reportSubtitle' => 'Period: ' . $filters['start_date'] . ' to ' . $filters['end_date'],
            'metaLabel' => 'Gross eBay Sales',
            'metaValue' => '$' . number_format($summary['gross_sales'], 2),
        ])

        <div class="px-8 py-4 grid grid-cols-2 sm:grid-cols-5 gap-4 border-b border-slate-200 bg-slate-50/70 text-center">
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Orders</p><p class="text-lg font-black text-slate-900">{{ number_format($summary['total_orders']) }}</p></div>
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Units Sold</p><p class="text-lg font-black text-indigo-600">{{ number_format($summary['units_sold']) }}</p></div>
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Gross Sales</p><p class="text-lg font-black text-blue-700">${{ number_format($summary['gross_sales'], 2) }}</p></div>
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Cost &amp; Fees</p><p class="text-lg font-black text-rose-600">${{ number_format($summary['total_cost'] + $summary['total_fees'], 2) }}</p></div>
            <div><p class="text-[10px] font-bold uppercase text-slate-400">Net Profit</p><p class="text-lg font-black text-emerald-700">${{ number_format($summary['net_profit'], 2) }}</p></div>
        </div>

        <div class="p-6 sm:p-8">
            @if(count($rows) > 0)
                <table class="w-full text-left text-xs border border-slate-200">
                    <thead class="bg-slate-900 text-white text-[10px] font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-3 py-2.5">#</th>
                            <th class="px-3 py-2.5">Order #</th>
                            <th class="px-3 py-2.5">Date</th>
                            <th class="px-3 py-2.5">Product Title / SKU</th>
                            <th class="px-3 py-2.5 text-right">Qty</th>
                            <th class="px-3 py-2.5 text-right">Sale ($)</th>
                            <th class="px-3 py-2.5 text-right">Cost ($)</th>
                            <th class="px-3 py-2.5 text-right">Fee ($)</th>
                            <th class="px-3 py-2.5 text-right">Profit ($)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($rows as $i => $r)
                            <tr class="{{ $i % 2 === 1 ? 'bg-slate-50/60' : 'bg-white' }}">
                                <td class="px-3 py-2 font-bold text-slate-500">{{ $i + 1 }}</td>
                                <td class="px-3 py-2 font-mono text-[11px] font-bold text-blue-700">{{ $r['ebay_order_id'] }}</td>
                                <td class="px-3 py-2 text-slate-700">{{ $r['order_date'] }}</td>
                                <td class="px-3 py-2"><span class="font-bold">{{ $r['title'] }}</span> <span class="text-[10px] text-slate-500">({{ $r['sku'] }})</span></td>
                                <td class="px-3 py-2 text-right font-black">{{ $r['quantity'] }}</td>
                                <td class="px-3 py-2 text-right font-bold text-blue-700">${{ number_format($r['total_price'], 2) }}</td>
                                <td class="px-3 py-2 text-right">${{ number_format($r['est_cost'], 2) }}</td>
                                <td class="px-3 py-2 text-right text-rose-600">${{ number_format($r['ebay_fee'], 2) }}</td>
                                <td class="px-3 py-2 text-right font-black text-emerald-700">${{ number_format($r['net_profit'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100 border-t-2 border-slate-900 font-black">
                        <tr>
                            <td colspan="4" class="px-3 py-3 text-right uppercase text-[11px]">Grand Total</td>
                            <td class="px-3 py-3 text-right">{{ number_format($summary['units_sold']) }}</td>
                            <td class="px-3 py-3 text-right text-blue-700">${{ number_format($summary['gross_sales'], 2) }}</td>
                            <td class="px-3 py-3 text-right">${{ number_format($summary['total_cost'], 2) }}</td>
                            <td class="px-3 py-3 text-right text-rose-600">${{ number_format($summary['total_fees'], 2) }}</td>
                            <td class="px-3 py-3 text-right text-emerald-700">${{ number_format($summary['net_profit'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            @else
                <div class="p-8 text-center border border-dashed border-slate-300 rounded-xl text-xs font-semibold text-slate-500">No eBay sales recorded for this period.</div>
            @endif
        </div>

        <div class="px-8 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-[11px] text-slate-500 font-medium">
            <span>IT Investment Recoveries &bull; eBay Sales &amp; Profit Report</span>
            <span>{{ $filters['start_date'] }} – {{ $filters['end_date'] }}</span>
        </div>
    </div>
</body>
</html>
