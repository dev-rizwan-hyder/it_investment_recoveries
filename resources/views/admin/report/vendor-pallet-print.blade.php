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
            size: A4 landscape;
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
        <div class="no-print max-w-7xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3">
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
    <div class="report-sheet {{ $isEmbedded ? 'w-full' : 'max-w-7xl mx-auto rounded-2xl border border-slate-200 shadow-lg' }} bg-white overflow-hidden">
        <!-- Reusable Report Letterhead -->
        @include('admin.report.partials.report-header', [
            'reportTitle' => 'Vendor Pallet Intake & Tracking Report',
            'reportSubtitle' => 'Processing → Item Intake → Inventory → Sales',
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

        @php
            $t = $tracking;
            $ts = $t['summary'];
            $proc = $t['processing'];
            $money = fn ($v) => '$' . number_format((float) $v, 2);
            $sectionTitle = 'text-[11px] font-black uppercase tracking-widest text-slate-900 flex items-center gap-2 mb-3';
            $stepBadge = 'inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-600 text-[10px] font-black text-white';
        @endphp

        <!-- Full Tracking KPI Strip -->
        <div class="px-8 py-4 grid grid-cols-3 md:grid-cols-7 gap-3 border-b border-slate-200 bg-slate-50/70 text-center">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pallet Qty</p>
                <p class="text-lg font-black text-slate-900">{{ number_format($ts['pallet_qty']) }}</p>
                <p class="text-[10px] text-slate-400">{{ number_format($ts['pallet_weight'], 1) }} lbs</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Item Intake Qty</p>
                <p class="text-lg font-black text-blue-700">{{ number_format($ts['intake_qty']) }}</p>
                <p class="text-[10px] text-slate-400">{{ $ts['intake_rows'] }} line(s)</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">In Inventory</p>
                <p class="text-lg font-black text-slate-900">{{ number_format($ts['inventory_stock_qty']) }}</p>
                <p class="text-[10px] text-slate-400">{{ $ts['inventory_rows'] }} product(s)</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Sold Qty</p>
                <p class="text-lg font-black text-indigo-600">{{ number_format($ts['sold_qty']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Sales</p>
                <p class="text-lg font-black text-emerald-700">{{ $money($ts['revenue']) }}</p>
                <p class="text-[10px] text-slate-400">Store {{ $money($ts['store_sales']) }} &bull; eBay {{ $money($ts['ebay_sales']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Purchase Cost (Sold)</p>
                <p class="text-lg font-black text-slate-900">{{ $money($ts['cost_of_sold']) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Profit</p>
                <p class="text-lg font-black {{ $ts['profit'] < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $money($ts['profit']) }}</p>
                @if($ts['cost_missing'])
                    <p class="text-[10px] text-amber-600 font-semibold">Some sold items have no purchase cost</p>
                @endif
            </div>
        </div>

        <!-- Flow -->
        <div class="px-8 py-3 border-b border-slate-200 flex flex-wrap items-center gap-2 text-[10px] font-black uppercase tracking-wide text-slate-500">
            <span class="rounded-lg bg-slate-100 px-2.5 py-1">1 Processing Intake</span><i class="fas fa-chevron-right text-slate-300"></i>
            <span class="rounded-lg bg-slate-100 px-2.5 py-1">2 Item Intake &amp; Entries</span><i class="fas fa-chevron-right text-slate-300"></i>
            <span class="rounded-lg bg-slate-100 px-2.5 py-1">3 Inventory</span><i class="fas fa-chevron-right text-slate-300"></i>
            <span class="rounded-lg bg-slate-100 px-2.5 py-1">4 Sales (Store + eBay)</span>
        </div>

        <!-- 1. Processing Intake -->
        <div class="px-8 pt-6">
            <p class="{{ $sectionTitle }}"><span class="{{ $stepBadge }}">1</span> Processing Intake Breakdown</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-w-3xl">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-[10px] font-black uppercase tracking-wide text-slate-500 space-y-0.5">
                    <div class="flex justify-between"><span>Total Qty</span><span class="text-slate-900">{{ number_format($proc['total_quantity']) }}</span></div>
                    <div class="flex justify-between"><span>Remain Qty</span><span class="text-emerald-700">{{ number_format($proc['remaining_quantity']) }}</span></div>
                    @foreach($proc['rows'] as $row)
                        <div class="flex justify-between"><span>{{ $row['label'] }} Qty</span><span class="{{ $row['class'] }}">{{ number_format($row['qty']) }}</span></div>
                    @endforeach
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-[10px] font-black uppercase tracking-wide text-slate-500 space-y-0.5">
                    <div class="flex justify-between"><span>Total Wt</span><span class="text-slate-900">{{ number_format($proc['total_weight'], 1) }} lbs</span></div>
                    <div class="flex justify-between"><span>Remain Wt</span><span class="text-emerald-700">{{ number_format($proc['remaining_weight'], 1) }} lbs</span></div>
                    @foreach($proc['rows'] as $row)
                        <div class="flex justify-between"><span>{{ $row['label'] }} Wt</span><span class="{{ $row['class'] }}">{{ number_format($row['weight'], 1) }} lbs</span></div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- 2. Item Intake & Entries -->
        <div class="px-8 pt-6">
            <p class="{{ $sectionTitle }}"><span class="{{ $stepBadge }}">2</span> Item Intake &amp; Stream Entries</p>
            @if(count($t['intakeItems']) > 0)
                <table class="w-full text-left text-[11px] border border-slate-200">
                    <thead class="bg-slate-900 text-white text-[9px] font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-2 py-2">#</th>
                            <th class="px-2 py-2">Stream / Entries</th>
                            <th class="px-2 py-2">Item</th>
                            <th class="px-2 py-2">Barcode / Serial</th>
                            <th class="px-2 py-2 text-right">Qty</th>
                            <th class="px-2 py-2 text-right">Reuse</th>
                            <th class="px-2 py-2 text-right">Scrap</th>
                            <th class="px-2 py-2 text-right">To Inventory</th>
                            <th class="px-2 py-2 text-right">Remaining</th>
                            <th class="px-2 py-2 text-right">Weight</th>
                            <th class="px-2 py-2 text-right">Value</th>
                            <th class="px-2 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($t['intakeItems'] as $i => $it)
                            <tr class="{{ $i % 2 ? 'bg-slate-50/60' : 'bg-white' }}">
                                <td class="px-2 py-1.5 font-bold text-slate-400">{{ $i + 1 }}</td>
                                <td class="px-2 py-1.5">
                                    <div class="font-bold text-blue-700 whitespace-nowrap">{{ $it['stream'] }}</div>
                                    <div class="text-[9px] text-slate-400">{{ $it['entry_page'] }} &bull; {{ $it['date'] }}</div>
                                </td>
                                <td class="px-2 py-1.5">
                                    <div class="font-bold text-slate-900">{{ $it['name'] }}</div>
                                    @if($it['brand_model'] || $it['category'])
                                        <div class="text-[9px] text-slate-500">{{ collect([$it['brand_model'], $it['category']])->filter()->implode(' · ') }}</div>
                                    @endif
                                </td>
                                <td class="px-2 py-1.5 font-mono text-[10px] text-slate-700">{{ $it['barcode'] ?: '-' }}@if($it['serial'])<br><span class="text-slate-400">SN: {{ $it['serial'] }}</span>@endif</td>
                                <td class="px-2 py-1.5 text-right font-black text-slate-900">{{ number_format($it['quantity']) }}</td>
                                <td class="px-2 py-1.5 text-right text-purple-600 font-bold">{{ number_format($it['reuse_quantity']) }}</td>
                                <td class="px-2 py-1.5 text-right text-amber-700 font-bold">{{ number_format($it['scrap_quantity']) }}</td>
                                <td class="px-2 py-1.5 text-right text-blue-700 font-black">{{ number_format($it['transferred_quantity']) }}</td>
                                <td class="px-2 py-1.5 text-right text-emerald-700 font-black">{{ number_format($it['remaining_quantity']) }}</td>
                                <td class="px-2 py-1.5 text-right text-slate-700">{{ number_format($it['weight'], 2) }}</td>
                                <td class="px-2 py-1.5 text-right font-bold text-emerald-700">{{ $money($it['total_value']) }}</td>
                                <td class="px-2 py-1.5 font-bold uppercase text-[9px] text-slate-700">{{ $it['status'] ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100 border-t-2 border-slate-900 font-black text-slate-900">
                        <tr>
                            <td colspan="4" class="px-2 py-2 text-right uppercase tracking-wider text-[10px]">Total</td>
                            <td class="px-2 py-2 text-right">{{ number_format(array_sum(array_column($t['intakeItems'], 'quantity'))) }}</td>
                            <td class="px-2 py-2 text-right text-purple-600">{{ number_format(array_sum(array_column($t['intakeItems'], 'reuse_quantity'))) }}</td>
                            <td class="px-2 py-2 text-right text-amber-700">{{ number_format(array_sum(array_column($t['intakeItems'], 'scrap_quantity'))) }}</td>
                            <td class="px-2 py-2 text-right text-blue-700">{{ number_format(array_sum(array_column($t['intakeItems'], 'transferred_quantity'))) }}</td>
                            <td class="px-2 py-2 text-right text-emerald-700">{{ number_format(array_sum(array_column($t['intakeItems'], 'remaining_quantity'))) }}</td>
                            <td class="px-2 py-2 text-right">{{ number_format(array_sum(array_column($t['intakeItems'], 'weight')), 2) }}</td>
                            <td class="px-2 py-2 text-right text-emerald-700">{{ $money(array_sum(array_column($t['intakeItems'], 'total_value'))) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            @else
                <div class="p-6 text-center border border-dashed border-slate-300 rounded-xl text-xs font-semibold text-slate-500">No item intake recorded under this pallet yet.</div>
            @endif
        </div>

        <!-- 3. Inventory -->
        <div class="px-8 pt-6">
            <p class="{{ $sectionTitle }}"><span class="{{ $stepBadge }}">3</span> Inventory Products (Pallet #{{ $pallet->barcode_number }})</p>
            @if(count($t['inventory']) > 0)
                <table class="w-full text-left text-[11px] border border-slate-200">
                    <thead class="bg-slate-900 text-white text-[9px] font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-2 py-2">Inv #</th>
                            <th class="px-2 py-2">Product</th>
                            <th class="px-2 py-2">Source</th>
                            <th class="px-2 py-2 text-right">In Stock</th>
                            <th class="px-2 py-2 text-right">Price</th>
                            <th class="px-2 py-2 text-right">Purchase Cost</th>
                            <th class="px-2 py-2 text-right">Sold</th>
                            <th class="px-2 py-2 text-right">Sales</th>
                            <th class="px-2 py-2 text-right">Profit</th>
                            <th class="px-2 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($t['inventory'] as $i => $inv)
                            <tr class="{{ $i % 2 ? 'bg-slate-50/60' : 'bg-white' }}">
                                <td class="px-2 py-1.5 font-mono font-bold text-slate-700">#{{ $inv['id'] }}</td>
                                <td class="px-2 py-1.5">
                                    <div class="font-bold text-slate-900">{{ $inv['name'] }}</div>
                                    <div class="text-[9px] text-slate-500">{{ collect([$inv['brand_model'], $inv['category'], $inv['serial'] ? 'SN: ' . $inv['serial'] : null, $inv['linked_product']])->filter()->implode(' · ') }}</div>
                                </td>
                                <td class="px-2 py-1.5 text-slate-700">{{ $inv['source'] }}<div class="text-[9px] text-slate-400">{{ $inv['date'] }} &bull; via {{ $inv['linked_by'] }}</div></td>
                                <td class="px-2 py-1.5 text-right font-black text-slate-900">{{ number_format($inv['quantity']) }}</td>
                                <td class="px-2 py-1.5 text-right font-bold text-slate-700">{{ $money($inv['price']) }}</td>
                                <td class="px-2 py-1.5 text-right font-bold text-slate-700">
                                    @if($inv['purchase_cost'] !== null)
                                        {{ $money($inv['purchase_cost']) }}
                                        @if($inv['purchase_cost_percent'] !== null)<div class="text-[9px] text-slate-400">{{ rtrim(rtrim(number_format($inv['purchase_cost_percent'], 2), '0'), '.') }}%</div>@endif
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="px-2 py-1.5 text-right font-black text-indigo-600">{{ number_format($inv['sold_qty']) }}</td>
                                <td class="px-2 py-1.5 text-right font-black text-emerald-700">{{ $money($inv['revenue']) }}</td>
                                <td class="px-2 py-1.5 text-right font-black {{ ($inv['profit'] ?? 0) < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $inv['profit'] !== null ? $money($inv['profit']) : '—' }}</td>
                                <td class="px-2 py-1.5 font-bold uppercase text-[9px] text-slate-700">{{ $inv['status'] ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100 border-t-2 border-slate-900 font-black text-slate-900">
                        <tr>
                            <td colspan="3" class="px-2 py-2 text-right uppercase tracking-wider text-[10px]">Total</td>
                            <td class="px-2 py-2 text-right">{{ number_format($ts['inventory_stock_qty']) }}</td>
                            <td class="px-2 py-2"></td>
                            <td class="px-2 py-2 text-right">{{ $money($ts['cost_of_sold']) }}<div class="text-[9px] font-semibold text-slate-400">of sold</div></td>
                            <td class="px-2 py-2 text-right text-indigo-600">{{ number_format($ts['sold_qty']) }}</td>
                            <td class="px-2 py-2 text-right text-emerald-700">{{ $money($ts['revenue']) }}</td>
                            <td class="px-2 py-2 text-right {{ $ts['profit'] < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $money($ts['profit']) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            @else
                <div class="p-6 text-center border border-dashed border-slate-300 rounded-xl text-xs font-semibold text-slate-500">No inventory products found with this pallet barcode yet.</div>
            @endif
        </div>

        <!-- 4. Sales -->
        <div class="px-8 py-6">
            <p class="{{ $sectionTitle }}"><span class="{{ $stepBadge }}">4</span> Sales &mdash; Store &amp; eBay Orders</p>
            @if(count($t['sales']) > 0)
                <table class="w-full text-left text-[11px] border border-slate-200">
                    <thead class="bg-slate-900 text-white text-[9px] font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-2 py-2">Channel</th>
                            <th class="px-2 py-2">Order</th>
                            <th class="px-2 py-2">Date</th>
                            <th class="px-2 py-2">Customer</th>
                            <th class="px-2 py-2">Item</th>
                            <th class="px-2 py-2 text-right">Qty</th>
                            <th class="px-2 py-2 text-right">Unit Price</th>
                            <th class="px-2 py-2 text-right">Total</th>
                            <th class="px-2 py-2 text-right">Purchase Cost</th>
                            <th class="px-2 py-2 text-right">Profit</th>
                            <th class="px-2 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($t['sales'] as $i => $sale)
                            <tr class="{{ $sale['cancelled'] ? 'bg-red-50/60 text-slate-400 line-through' : ($i % 2 ? 'bg-slate-50/60' : 'bg-white') }}">
                                <td class="px-2 py-1.5">
                                    <span class="inline-flex rounded px-1.5 py-0.5 text-[9px] font-black uppercase text-white {{ $sale['channel'] === 'eBay' ? 'bg-[#0064d2]' : 'bg-slate-800' }}">{{ $sale['channel'] }}</span>
                                </td>
                                <td class="px-2 py-1.5 font-mono font-bold text-slate-800 whitespace-nowrap">
                                    @if($sale['order_id'])
                                        <a href="{{ route('admin.orders.show', $sale['order_id']) }}" target="_blank" class="underline decoration-dotted">{{ $sale['order_ref'] }}</a>
                                    @else
                                        <a href="https://www.ebay.com/sh/ord/details?orderid={{ urlencode($sale['order_ref']) }}" target="_blank" rel="noopener" class="underline decoration-dotted">{{ $sale['order_ref'] }}</a>
                                    @endif
                                </td>
                                <td class="px-2 py-1.5 whitespace-nowrap">{{ $sale['date'] }}</td>
                                <td class="px-2 py-1.5">{{ $sale['customer'] }}</td>
                                <td class="px-2 py-1.5">{{ $sale['item'] }}<div class="text-[9px] text-slate-400">Inv #{{ $sale['inventory_id'] }}</div></td>
                                <td class="px-2 py-1.5 text-right font-black">{{ number_format($sale['quantity']) }}</td>
                                <td class="px-2 py-1.5 text-right">{{ $money($sale['unit_price']) }}</td>
                                <td class="px-2 py-1.5 text-right font-black text-emerald-700">{{ $money($sale['total']) }}</td>
                                <td class="px-2 py-1.5 text-right">{{ $sale['purchase_cost'] !== null ? $money($sale['purchase_cost']) : '—' }}</td>
                                <td class="px-2 py-1.5 text-right font-black {{ ($sale['profit'] ?? 0) < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $sale['profit'] !== null ? $money($sale['profit']) : '—' }}</td>
                                <td class="px-2 py-1.5 font-bold uppercase text-[9px] no-underline">{{ $sale['status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100 border-t-2 border-slate-900 font-black text-slate-900">
                        <tr>
                            <td colspan="5" class="px-2 py-2 text-right uppercase tracking-wider text-[10px]">Total (excl. cancelled)</td>
                            <td class="px-2 py-2 text-right">{{ number_format($ts['sold_qty']) }}</td>
                            <td></td>
                            <td class="px-2 py-2 text-right text-emerald-700">{{ $money($ts['revenue']) }}</td>
                            <td class="px-2 py-2 text-right">{{ $money($ts['cost_of_sold']) }}</td>
                            <td class="px-2 py-2 text-right {{ $ts['profit'] < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $money($ts['profit']) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            @else
                <div class="p-6 text-center border border-dashed border-slate-300 rounded-xl text-xs font-semibold text-slate-500">No store or eBay sales recorded for this pallet's inventory yet.</div>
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
