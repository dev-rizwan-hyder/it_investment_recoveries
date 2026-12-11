<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock &amp; Availability Report — IT Investment Recoveries</title>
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
            <a href="{{ route('admin.report.stock', $filters) }}"
               class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                <i class="fas fa-arrow-left"></i> Back to Stock Report
            </a>
            <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider shadow-md inline-flex items-center gap-2">
                <i class="fas fa-print"></i> Print Report / Save PDF
            </button>
        </div>
    @endunless

    <div class="report-sheet {{ $isEmbedded ? 'w-full' : 'max-w-6xl mx-auto rounded-2xl border border-slate-200 shadow-lg' }} bg-white overflow-hidden">
        @include('admin.report.partials.report-header', [
            'reportTitle' => 'Stock & Availability Report',
            'reportSubtitle' => 'Complete Inventory Quantity, Available Stock & Valuation Breakdown',
            'metaLabel' => 'Total SKUs',
            'metaValue' => number_format($summary['total_skus']),
        ])

        <!-- KPI Strip -->
        <div class="px-8 py-4 grid grid-cols-2 sm:grid-cols-5 gap-4 border-b border-slate-200 bg-slate-50/70 text-center">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total SKUs</p>
                <p class="text-lg font-black text-slate-900">{{ number_format($summary['total_skus']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Qty</p>
                <p class="text-lg font-black text-slate-900">{{ number_format($summary['total_qty']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Used / Sold Qty</p>
                <p class="text-lg font-black text-amber-600">{{ number_format($summary['used_qty']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Available Qty</p>
                <p class="text-lg font-black text-blue-700">{{ number_format($summary['available_qty']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Available Value</p>
                <p class="text-lg font-black text-emerald-700">${{ number_format($summary['total_available_value'], 2) }}</p>
            </div>
        </div>

        <div class="p-6 sm:p-8">
            @if(count($items) > 0)
                <table class="w-full text-left text-xs border border-slate-200">
                    <thead class="bg-slate-900 text-white text-[10px] font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-3 py-2.5">#</th>
                            <th class="px-3 py-2.5">Item / Model</th>
                            <th class="px-3 py-2.5">Barcode</th>
                            <th class="px-3 py-2.5">Category</th>
                            <th class="px-3 py-2.5">Pallet / Loc</th>
                            <th class="px-3 py-2.5 text-right">Total Qty</th>
                            <th class="px-3 py-2.5 text-right">Used</th>
                            <th class="px-3 py-2.5 text-right">Available</th>
                            <th class="px-3 py-2.5 text-right">Unit Price</th>
                            <th class="px-3 py-2.5 text-right">Avail. Value</th>
                            <th class="px-3 py-2.5">State</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($items as $i => $item)
                            <tr class="{{ $i % 2 === 1 ? 'bg-slate-50/60' : 'bg-white' }}">
                                <td class="px-3 py-2 font-bold text-slate-500">{{ $i + 1 }}</td>
                                <td class="px-3 py-2">
                                    <div class="font-bold text-slate-900">{{ $item['name'] }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $item['brand_model'] }}</div>
                                </td>
                                <td class="px-3 py-2 font-mono text-[11px] text-slate-700">{{ $item['barcode'] }}</td>
                                <td class="px-3 py-2 text-slate-700">{{ $item['category'] }}</td>
                                <td class="px-3 py-2 text-slate-700">{{ $item['pallet_number'] }} / {{ $item['put_away_location'] }}</td>
                                <td class="px-3 py-2 text-right font-bold text-slate-700">{{ number_format($item['total_qty']) }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-amber-600">{{ number_format($item['used_qty']) }}</td>
                                <td class="px-3 py-2 text-right font-black text-blue-700">{{ number_format($item['available_qty']) }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-slate-700">${{ number_format($item['unit_price'], 2) }}</td>
                                <td class="px-3 py-2 text-right font-black text-emerald-700">${{ number_format($item['available_value'], 2) }}</td>
                                <td class="px-3 py-2 font-bold uppercase text-[10px] text-slate-700">{{ $item['stock_state'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100 border-t-2 border-slate-900 font-black text-slate-900">
                        <tr>
                            <td colspan="5" class="px-3 py-3 text-right uppercase tracking-wider text-[11px]">Grand Total</td>
                            <td class="px-3 py-3 text-right">{{ number_format($summary['total_qty']) }}</td>
                            <td class="px-3 py-3 text-right text-amber-600">{{ number_format($summary['used_qty']) }}</td>
                            <td class="px-3 py-3 text-right text-blue-700">{{ number_format($summary['available_qty']) }}</td>
                            <td class="px-3 py-3"></td>
                            <td class="px-3 py-3 text-right text-emerald-700">${{ number_format($summary['total_available_value'], 2) }}</td>
                            <td class="px-3 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            @else
                <div class="p-8 text-center border border-dashed border-slate-300 rounded-xl text-xs font-semibold text-slate-500">
                    No inventory items match the selected filters.
                </div>
            @endif
        </div>

        <div class="px-8 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-[11px] text-slate-500 font-medium">
            <span>IT Investment Recoveries &bull; Stock &amp; Availability Report</span>
            <span>In Stock: {{ $summary['in_stock_count'] }} | Low Stock: {{ $summary['low_stock_count'] }} | Out of Stock: {{ $summary['out_of_stock_count'] }}</span>
        </div>
    </div>
</body>
</html>
