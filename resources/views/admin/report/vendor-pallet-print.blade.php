<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Pallet Intake Report — {{ $pallet->barcode_number }}</title>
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
            .report-sheet .p-8 { padding: 1.15rem !important; }
            .report-sheet .px-8 { padding-left: 1.15rem !important; padding-right: 1.15rem !important; }
        }
    </style>
</head>
@php
    $isEmbedded = request()->boolean('embedded');
@endphp
<body class="{{ $isEmbedded ? 'bg-white' : 'bg-slate-100 p-4 sm:p-8' }} text-slate-800 antialiased">

    @unless($isEmbedded)
        <!-- Top Print Toolbar (Hidden on Print) -->
        <div class="no-print max-w-5xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.report.vendor', ['client_id' => $client?->id]) }}"
               class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shadow-sm">
                <i class="fas fa-arrow-left"></i> Back to Vendor Report
            </a>
            <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider shadow-md inline-flex items-center gap-2">
                <i class="fas fa-print"></i> Print Report / Save PDF
            </button>
        </div>
    @endunless

    <!-- Formal Printable Report Sheet -->
    <div class="report-sheet {{ $isEmbedded ? 'w-full' : 'max-w-5xl mx-auto rounded-2xl border border-slate-200 shadow-lg' }} bg-white overflow-hidden">
        <!-- Reusable Report Letterhead -->
        @include('admin.report.partials.report-header', [
            'reportTitle' => 'Vendor Pallet Intake Report',
            'reportSubtitle' => 'Official Receiving & Processing Item Breakdown',
            'metaLabel' => 'Pallet Barcode',
            'metaValue' => $pallet->barcode_number,
        ])

        <!-- Vendor & Pallet Meta Grid -->
        <div class="px-8 py-5 grid grid-cols-1 md:grid-cols-2 gap-6 border-b border-slate-200 bg-white text-xs">
            <div class="space-y-1.5">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Vendor / Client Information</p>
                <p class="text-sm font-black text-slate-900">{{ $client?->name ?: 'N/A' }}</p>
                @if($client?->company)
                    <p class="font-semibold text-slate-700">{{ $client->company }}</p>
                @endif
                <p class="text-slate-600">
                    @if($client?->email) Email: {{ $client->email }} @endif
                    @if($client?->phone) &bull; Phone: {{ $client->phone }} @endif
                </p>
                @if($client?->address)
                    <p class="text-slate-500">{{ $client->address }}</p>
                @endif
            </div>

            <div class="space-y-1.5 md:text-right">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Pallet Summary</p>
                <p><span class="font-bold text-slate-600">Intake Date:</span> <span class="font-bold text-slate-900">{{ optional($pallet->created_at)->format('M d, Y h:i A') ?: '-' }}</span></p>
                <p><span class="font-bold text-slate-600">Status:</span> <span class="font-bold uppercase text-slate-900">{{ $pallet->status }}</span></p>
                <p><span class="font-bold text-slate-600">Location:</span> <span class="font-semibold text-slate-800">{{ $pallet->put_away_location ?: '-' }}</span></p>
                <p><span class="font-bold text-slate-600">Pallet Est. Qty:</span> <span class="font-bold text-slate-900">{{ (int) ($pallet->estimated_count ?? 0) }}</span> &bull; <span class="font-bold text-slate-600">Net Weight:</span> <span class="font-bold text-slate-900">{{ number_format((float) ($pallet->net_weight ?? $pallet->gross_weight ?? 0), 2) }} lbs</span></p>
            </div>
        </div>

        <!-- KPI Strip -->
        <div class="px-8 py-4 grid grid-cols-4 gap-4 border-b border-slate-200 bg-slate-50/70 text-center">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Line Items</p>
                <p class="text-lg font-black text-slate-900">{{ number_format($summary['item_rows']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Qty</p>
                <p class="text-lg font-black text-blue-700">{{ number_format($summary['total_qty']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Items Weight</p>
                <p class="text-lg font-black text-slate-900">{{ number_format($summary['total_weight'], 2) }} lbs</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Value</p>
                <p class="text-lg font-black text-emerald-700">${{ number_format($summary['total_value'], 2) }}</p>
            </div>
        </div>

        <!-- Items Breakdown Table -->
        <div class="p-8">
            @if(count($items) > 0)
                <table class="w-full text-left text-xs border border-slate-200">
                    <thead class="bg-slate-900 text-white text-[10px] font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-3 py-2.5">#</th>
                            <th class="px-3 py-2.5">Stream</th>
                            <th class="px-3 py-2.5">Item Name / Model</th>
                            <th class="px-3 py-2.5">Category</th>
                            <th class="px-3 py-2.5">Barcode / Serial</th>
                            <th class="px-3 py-2.5 text-right">Qty</th>
                            <th class="px-3 py-2.5 text-right">Unit Price</th>
                            <th class="px-3 py-2.5 text-right">Total Price</th>
                            <th class="px-3 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($items as $i => $item)
                            <tr class="{{ $i % 2 === 1 ? 'bg-slate-50/60' : 'bg-white' }}">
                                <td class="px-3 py-2 font-bold text-slate-500">{{ $i + 1 }}</td>
                                <td class="px-3 py-2 font-bold text-blue-700 whitespace-nowrap">{{ $item['stream'] }}</td>
                                <td class="px-3 py-2">
                                    <div class="font-bold text-slate-900">{{ $item['name'] }}</div>
                                    @if(!empty($item['brand_model']) && $item['brand_model'] !== '-')
                                        <div class="text-[10px] text-slate-500">{{ $item['brand_model'] }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-slate-700">{{ $item['category'] }}</td>
                                <td class="px-3 py-2 font-mono text-[11px] text-slate-700">{{ $item['barcode_serial'] }}</td>
                                <td class="px-3 py-2 text-right font-black text-slate-900">{{ number_format($item['quantity']) }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-slate-700">${{ number_format($item['unit_price'], 2) }}</td>
                                <td class="px-3 py-2 text-right font-black text-emerald-700">${{ number_format($item['total_price'], 2) }}</td>
                                <td class="px-3 py-2 font-bold uppercase text-[10px] text-slate-700">{{ $item['status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100 border-t-2 border-slate-900 font-black text-slate-900">
                        <tr>
                            <td colspan="5" class="px-3 py-3 text-right uppercase tracking-wider text-[11px]">Grand Total</td>
                            <td class="px-3 py-3 text-right text-blue-700">{{ number_format($summary['total_qty']) }}</td>
                            <td class="px-3 py-3"></td>
                            <td class="px-3 py-3 text-right text-emerald-700">${{ number_format($summary['total_value'], 2) }}</td>
                            <td class="px-3 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            @else
                <div class="p-8 text-center border border-dashed border-slate-300 rounded-xl text-xs font-semibold text-slate-500">
                    No intake items recorded under this pallet yet.
                </div>
            @endif
        </div>

        <!-- Footer -->
        <div class="px-8 py-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-[11px] text-slate-500 font-medium">
            <span>IT Investment Recoveries &bull; Vendor Intake Report</span>
            <span>Pallet #{{ $pallet->barcode_number }}</span>
        </div>
    </div>
</body>
</html>
