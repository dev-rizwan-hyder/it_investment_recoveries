@extends('layouts.admin')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .vendor-report-page .select2-container { width: 100% !important; }
    .vendor-report-page .select2-container--default .select2-selection--single {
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
    .vendor-report-page .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px !important;
        right: 8px !important;
    }
    @keyframes vendorFadeUp {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .vendor-fade-in {
        animation: vendorFadeUp 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
</style>

<div class="vendor-report-page w-full px-3 sm:px-5 py-4 space-y-5">
    <!-- Top Header & Filter Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-black text-slate-900 tracking-tight">Vendor Intake Report</h1>
                <p class="text-xs text-slate-500 font-medium mt-0.5">
                    Select a vendor to view all received pallets, quantities, weights, total value, and inspect items inside each pallet.
                </p>
            </div>
            <a id="vendor-export-btn"
               href="{{ $selectedClient ? route('admin.report.vendor.export', ['client_id' => $selectedClient->id, 'start_date' => $startDate, 'end_date' => $endDate, 'stream' => $stream ?? '']) : '#' }}"
               class="{{ $selectedClient ? '' : 'hidden' }} px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
        </div>

        <form id="vendor-filter-form" method="GET" action="{{ route('admin.report.vendor') }}"
              class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end pt-3 border-t border-slate-100">
            <div class="md:col-span-3 space-y-1">
                <label for="vendor-select" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    Select Vendor / Client <span class="text-rose-500">*</span>
                </label>
                <select id="vendor-select" name="client_id">
                    <option value="">-- Choose Vendor --</option>
                    @foreach($clients as $client)
                        <option value="{{ $client->id }}" {{ (int) $selectedClientId === (int) $client->id ? 'selected' : '' }}>
                            {{ $client->name }}{{ $client->company ? ' (' . $client->company . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3 space-y-1">
                <label for="vendor-stream" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    Intake Stream Filter
                </label>
                <select id="vendor-stream" name="stream"
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 outline-none focus:border-blue-500 focus:bg-white">
                    <option value="" {{ ($stream ?? '') === '' ? 'selected' : '' }}>All Intake Streams</option>
                    <option value="refurb_ecommerce" {{ ($stream ?? '') === 'refurb_ecommerce' ? 'selected' : '' }}>Refurb / E-commerce Intake</option>
                    <option value="nist_data" {{ ($stream ?? '') === 'nist_data' ? 'selected' : '' }}>Nist / Data Intake</option>
                    <option value="it_assets" {{ ($stream ?? '') === 'it_assets' ? 'selected' : '' }}>IT Assets Intake</option>
                    <option value="consignment" {{ ($stream ?? '') === 'consignment' ? 'selected' : '' }}>Consignment Intake</option>
                    <option value="repair" {{ ($stream ?? '') === 'repair' ? 'selected' : '' }}>Repair Intake</option>
                    <option value="universal_waste" {{ ($stream ?? '') === 'universal_waste' ? 'selected' : '' }}>Universal Waste Intake</option>
                    <option value="inventory" {{ ($stream ?? '') === 'inventory' ? 'selected' : '' }}>Inventory</option>
                </select>
            </div>

            <div class="md:col-span-2 space-y-1">
                <label for="start_date" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">From Date</label>
                <input type="date" id="start_date" name="start_date" value="{{ $startDate }}"
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="md:col-span-2 space-y-1">
                <label for="end_date" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">To Date</label>
                <input type="date" id="end_date" name="end_date" value="{{ $endDate }}"
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" id="load-pallets-btn"
                    class="flex-1 h-10 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider shadow-sm transition-all inline-flex items-center justify-center gap-1.5">
                    <i id="load-pallets-icon" class="fas fa-filter"></i>
                    <span id="load-pallets-text">Load Pallets</span>
                </button>
                <button type="button" id="reset-vendor-btn"
                    class="h-10 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold inline-flex items-center justify-center transition-colors">
                    Reset
                </button>
            </div>
        </form>
    </div>

    <!-- Animated Skeleton Loader -->
    <div id="vendor-loading-skeleton" class="hidden space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @for($s = 0; $s < 4; $s++)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 animate-pulse space-y-2">
                    <div class="h-3 w-24 bg-slate-200 rounded"></div>
                    <div class="h-7 w-20 bg-slate-200 rounded"></div>
                </div>
            @endfor
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 animate-pulse space-y-3">
            <div class="h-4 w-48 bg-slate-200 rounded"></div>
            <div class="h-10 bg-slate-100 rounded-xl"></div>
            <div class="h-10 bg-slate-100 rounded-xl"></div>
            <div class="h-10 bg-slate-100 rounded-xl"></div>
        </div>
    </div>

    <!-- Live Results Container -->
    <div id="vendor-results-container" class="{{ $selectedClient ? 'vendor-fade-in' : 'hidden' }} space-y-5">
        <!-- 4 KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Pallets</p>
                    <p id="kpi-total-pallets" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($summary['total_pallets']) }}</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i class="fas fa-pallet"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Items Qty</p>
                    <p id="kpi-total-items-qty" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($summary['total_items_qty']) }}</p>
                    <p class="text-[11px] text-slate-400 font-medium">Pallet Est: <span id="kpi-total-pallet-qty">{{ number_format($summary['total_pallet_qty']) }}</span></p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="fas fa-boxes"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Net Weight</p>
                    <p class="text-2xl font-black text-slate-900 mt-1"><span id="kpi-total-weight">{{ number_format($summary['total_weight'], 2) }}</span> <span class="text-xs font-bold text-slate-400">lbs</span></p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fas fa-weight-hanging"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Intake Value</p>
                    <p id="kpi-total-value" class="text-2xl font-black text-emerald-600 mt-1">${{ number_format($summary['total_value'], 2) }}</p>
                    <p class="text-[11px] text-slate-400 font-medium">Sold: <span id="kpi-total-sold-qty">{{ number_format($summary['total_sold_qty'] ?? 0) }}</span> &bull; Sales: <span id="kpi-total-sales" class="font-bold text-indigo-600">${{ number_format($summary['total_sales'] ?? 0, 2) }}</span></p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
        </div>

        <!-- Pallets Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70">
                <div class="flex items-center gap-2">
                    <span id="vendor-table-heading" class="text-xs font-black uppercase tracking-wider text-slate-700">
                        @if($selectedClient)
                            Pallets from {{ $selectedClient->name }}
                        @endif
                    </span>
                    <span id="vendor-table-company" class="text-xs font-semibold text-slate-500">
                        @if($selectedClient?->company)
                            ({{ $selectedClient->company }})
                        @endif
                    </span>
                </div>
                <span id="vendor-pallet-count-badge" class="text-xs font-bold text-slate-500">{{ $pallets->count() }} Pallet(s)</span>
            </div>

            <div id="vendor-pallets-table-wrap" class="{{ $pallets->isNotEmpty() ? '' : 'hidden' }} overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">#</th>
                            <th class="px-4 py-3">Pallet Barcode</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Description / Location</th>
                            <th class="px-4 py-3">Streams</th>
                            <th class="px-4 py-3 text-right">Est. Qty</th>
                            <th class="px-4 py-3 text-right">Items Qty</th>
                            <th class="px-4 py-3 text-right">Weight (lbs)</th>
                            <th class="px-4 py-3 text-right">Total Price</th>
                            <th class="px-4 py-3 text-right">Inv. Qty</th>
                            <th class="px-4 py-3 text-right">Sold</th>
                            <th class="px-4 py-3 text-right">Sales</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="vendor-pallets-tbody" class="divide-y divide-slate-100">
                        @foreach($pallets as $idx => $pallet)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-4 py-3 font-bold text-slate-400">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ $pallet->barcode_number }}</td>
                                <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $pallet->formatted_date }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800 max-w-xs truncate" title="{{ $pallet->description }}">{{ $pallet->description ?: '-' }}</div>
                                    @if($pallet->put_away_location)
                                        <div class="text-[10px] text-slate-400 font-medium">Loc: {{ $pallet->put_away_location }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse($pallet->streams as $sName => $sQty)
                                            <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-bold">
                                                {{ $sName }}: {{ $sQty }}
                                            </span>
                                        @empty
                                            <span class="text-[11px] text-slate-400">No items yet</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-slate-700">{{ number_format($pallet->estimated_count) }}</td>
                                <td class="px-4 py-3 text-right font-black text-slate-900">{{ number_format($pallet->items_qty) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-700">{{ number_format($pallet->weight, 2) }}</td>
                                <td class="px-4 py-3 text-right font-black text-emerald-700">${{ number_format($pallet->total_value, 2) }}</td>
                                <td class="px-4 py-3 text-right font-bold text-slate-700">{{ number_format($pallet->inventory_qty ?? 0) }}</td>
                                <td class="px-4 py-3 text-right font-bold text-slate-700">{{ number_format($pallet->sold_qty ?? 0) }}</td>
                                <td class="px-4 py-3 text-right font-black text-indigo-600">${{ number_format($pallet->sales_total ?? 0, 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">
                                        {{ $pallet->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" onclick="openPalletItemsModal({{ $pallet->id }})"
                                        class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold shadow-sm inline-flex items-center gap-1.5 transition-colors whitespace-nowrap">
                                        <i class="fas fa-route text-[10px]"></i> Track
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div id="vendor-pallets-empty" class="{{ ($selectedClient && $pallets->isEmpty()) ? '' : 'hidden' }} p-10 text-center space-y-2">
                <i class="fas fa-box-open text-3xl text-slate-300"></i>
                <p class="text-sm font-bold text-slate-700">No pallets found for this vendor</p>
                <p class="text-xs text-slate-500">Try clearing the date filter or selecting another vendor.</p>
            </div>
        </div>
    </div>

    <!-- Initial Prompt State -->
    <div id="vendor-initial-prompt" class="{{ $selectedClient ? 'hidden' : '' }} bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center space-y-2">
        <i class="fas fa-truck-loading text-3xl text-blue-400"></i>
        <p class="text-sm font-bold text-slate-800">Select a Vendor above to generate the report</p>
        <p class="text-xs text-slate-500">All intake pallets, quantities, weights, and item-level pricing for that vendor will load live.</p>
    </div>
</div>

<!-- Pallet Items Popup Modal (Formal Report View) -->
<div id="palletItemsModal" class="hidden fixed inset-0 z-[130] flex items-center justify-center p-2 sm:p-5">
    <div class="fixed inset-0 bg-slate-900/65 backdrop-blur-sm" onclick="closePalletItemsModal()"></div>

    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-6xl h-[90vh] flex flex-col overflow-hidden border border-slate-200 vendor-fade-in">
        <!-- Modal Top Action Bar -->
        <div class="px-5 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 bg-slate-50 shrink-0">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xs">
                    <i class="fas fa-file-invoice"></i>
                </span>
                <span class="text-xs font-black uppercase tracking-wider text-slate-800">Vendor Pallet Intake Report</span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="printModalPalletReport()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider inline-flex items-center gap-1.5 shadow-sm transition-colors">
                    <i class="fas fa-print"></i> Print Report / Save PDF
                </button>
                <a id="modal-open-full-btn" href="#" target="_blank" rel="noopener"
                    class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 transition-colors">
                    <i class="fas fa-external-link-alt text-[10px]"></i> Full Page
                </a>
                <button type="button" onclick="closePalletItemsModal()"
                    class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>

        <!-- Embedded Formal Report Frame -->
        <div class="relative flex-1 bg-white overflow-hidden">
            <div id="modal-items-loading" class="absolute inset-0 bg-white flex flex-col items-center justify-center text-xs font-bold text-slate-500 z-10">
                <i class="fas fa-spinner fa-spin text-blue-600 text-xl mb-2"></i>
                Loading formal pallet report...
            </div>
            <iframe id="pallet-report-iframe" src="about:blank" class="w-full h-full border-0 bg-white"></iframe>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    const defaultStartDate = @json(now()->startOfMonth()->format('Y-m-d'));
    const defaultEndDate = @json(now()->endOfMonth()->format('Y-m-d'));
    const vendorReportUrl = @json(route('admin.report.vendor'));
    let activeFilterController = null;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function fmtNum(val, decimals = 0) {
        return Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });
    }

    async function loadVendorPalletsLive() {
        const clientId = document.getElementById('vendor-select')?.value || '';
        const stream = document.getElementById('vendor-stream')?.value || '';
        const startDate = document.getElementById('start_date')?.value || '';
        const endDate = document.getElementById('end_date')?.value || '';

        const initialPrompt = document.getElementById('vendor-initial-prompt');
        const skeleton = document.getElementById('vendor-loading-skeleton');
        const resultsBox = document.getElementById('vendor-results-container');
        const exportBtn = document.getElementById('vendor-export-btn');
        const btn = document.getElementById('load-pallets-btn');
        const btnIcon = document.getElementById('load-pallets-icon');
        const btnText = document.getElementById('load-pallets-text');

        if (!clientId) {
            resultsBox.classList.add('hidden');
            skeleton.classList.add('hidden');
            exportBtn.classList.add('hidden');
            initialPrompt.classList.remove('hidden');
            window.history.replaceState({}, '', vendorReportUrl);
            return;
        }

        if (activeFilterController) activeFilterController.abort();
        activeFilterController = new AbortController();

        initialPrompt.classList.add('hidden');
        resultsBox.classList.add('hidden');
        skeleton.classList.remove('hidden');
        if (btn) btn.disabled = true;
        if (btnIcon) btnIcon.className = 'fas fa-spinner fa-spin';
        if (btnText) btnText.textContent = 'Loading...';

        const params = new URLSearchParams({
            client_id: clientId,
            stream: stream,
            start_date: startDate,
            end_date: endDate,
        });

        try {
            window.history.replaceState({}, '', `${vendorReportUrl}?${params.toString()}`);

            const res = await fetch(`${vendorReportUrl}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: activeFilterController.signal,
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || `Failed (${res.status})`);
            }

            // Update KPIs
            document.getElementById('kpi-total-pallets').textContent = fmtNum(data.summary.total_pallets, 0);
            document.getElementById('kpi-total-items-qty').textContent = fmtNum(data.summary.total_items_qty, 0);
            document.getElementById('kpi-total-pallet-qty').textContent = fmtNum(data.summary.total_pallet_qty, 0);
            document.getElementById('kpi-total-weight').textContent = fmtNum(data.summary.total_weight, 2);
            document.getElementById('kpi-total-value').textContent = '$' + fmtNum(data.summary.total_value, 2);
            document.getElementById('kpi-total-sold-qty').textContent = fmtNum(data.summary.total_sold_qty || 0, 0);
            document.getElementById('kpi-total-sales').textContent = '$' + fmtNum(data.summary.total_sales || 0, 2);

            // Update Table Header & Export URL
            document.getElementById('vendor-table-heading').textContent = data.client ? `Pallets from ${data.client.name}` : 'Pallets';
            document.getElementById('vendor-table-company').textContent = data.client?.company ? `(${data.client.company})` : '';
            document.getElementById('vendor-pallet-count-badge').textContent = `${(data.pallets || []).length} Pallet(s)`;

            if (data.export_url) {
                exportBtn.href = data.export_url;
                exportBtn.classList.remove('hidden');
            } else {
                exportBtn.classList.add('hidden');
            }

            const tbody = document.getElementById('vendor-pallets-tbody');
            const tableWrap = document.getElementById('vendor-pallets-table-wrap');
            const emptyBox = document.getElementById('vendor-pallets-empty');

            if (data.pallets && data.pallets.length > 0) {
                tbody.innerHTML = data.pallets.map((p, idx) => {
                    const streamsHtml = p.streams && Object.keys(p.streams).length > 0
                        ? Object.entries(p.streams).map(([sName, sQty]) =>
                            `<span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-bold">${escapeHtml(sName)}: ${sQty}</span>`
                          ).join(' ')
                        : '<span class="text-[11px] text-slate-400">No items yet</span>';

                    return `
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-3 font-bold text-slate-400">${idx + 1}</td>
                            <td class="px-4 py-3 font-mono font-bold text-slate-900">${escapeHtml(p.barcode_number)}</td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">${escapeHtml(p.formatted_date)}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800 max-w-xs truncate" title="${escapeHtml(p.description || '')}">${escapeHtml(p.description || '-')}</div>
                                ${p.put_away_location ? `<div class="text-[10px] text-slate-400 font-medium">Loc: ${escapeHtml(p.put_away_location)}</div>` : ''}
                            </td>
                            <td class="px-4 py-3"><div class="flex flex-wrap gap-1">${streamsHtml}</div></td>
                            <td class="px-4 py-3 text-right font-bold text-slate-700">${fmtNum(p.estimated_count, 0)}</td>
                            <td class="px-4 py-3 text-right font-black text-slate-900">${fmtNum(p.items_qty, 0)}</td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-700">${fmtNum(p.weight, 2)}</td>
                            <td class="px-4 py-3 text-right font-black text-emerald-700">$${fmtNum(p.total_value, 2)}</td>
                            <td class="px-4 py-3 text-right font-bold text-slate-700">${fmtNum(p.inventory_qty || 0, 0)}</td>
                            <td class="px-4 py-3 text-right font-bold text-slate-700">${fmtNum(p.sold_qty || 0, 0)}</td>
                            <td class="px-4 py-3 text-right font-black text-indigo-600">$${fmtNum(p.sales_total || 0, 2)}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">${escapeHtml(p.status)}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" onclick="openPalletItemsModal(${p.id})"
                                    class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold shadow-sm inline-flex items-center gap-1.5 transition-colors whitespace-nowrap">
                                    <i class="fas fa-route text-[10px]"></i> Track
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');

                emptyBox.classList.add('hidden');
                tableWrap.classList.remove('hidden');
            } else {
                tbody.innerHTML = '';
                tableWrap.classList.add('hidden');
                emptyBox.classList.remove('hidden');
            }

            skeleton.classList.add('hidden');
            resultsBox.classList.remove('hidden', 'vendor-fade-in');
            void resultsBox.offsetWidth;
            resultsBox.classList.add('vendor-fade-in');
        } catch (err) {
            if (err.name === 'AbortError') return;
            skeleton.classList.add('hidden');
            alert('Failed to load vendor pallets: ' + err.message);
        } finally {
            if (btn) btn.disabled = false;
            if (btnIcon) btnIcon.className = 'fas fa-filter';
            if (btnText) btnText.textContent = 'Load Pallets';
        }
    }

    (function () {
        const form = document.getElementById('vendor-filter-form');
        const streamInput = document.getElementById('vendor-stream');
        const startInput = document.getElementById('start_date');
        const endInput = document.getElementById('end_date');
        const resetBtn = document.getElementById('reset-vendor-btn');

        form?.addEventListener('submit', function (e) {
            e.preventDefault();
            loadVendorPalletsLive();
        });

        streamInput?.addEventListener('change', () => {
            if (document.getElementById('vendor-select')?.value) loadVendorPalletsLive();
        });
        startInput?.addEventListener('change', () => {
            if (document.getElementById('vendor-select')?.value) loadVendorPalletsLive();
        });
        endInput?.addEventListener('change', () => {
            if (document.getElementById('vendor-select')?.value) loadVendorPalletsLive();
        });

        resetBtn?.addEventListener('click', () => {
            if (startInput) startInput.value = defaultStartDate;
            if (endInput) endInput.value = defaultEndDate;
            if (streamInput) streamInput.value = '';
            if (window.jQuery && jQuery.fn.select2) {
                jQuery('#vendor-stream').val('').trigger('change.select2');
                jQuery('#vendor-select').val('').trigger('change');
            } else {
                const sel = document.getElementById('vendor-select');
                if (sel) sel.value = '';
                loadVendorPalletsLive();
            }
        });

        if (window.jQuery && jQuery.fn.select2) {
            jQuery('#vendor-stream').select2({ width: '100%' }).on('change', function () {
                if (document.getElementById('vendor-select')?.value) loadVendorPalletsLive();
            });
            jQuery('#vendor-select').select2({
                width: '100%',
                placeholder: '-- Choose Vendor --',
                allowClear: true
            }).on('change', function () {
                loadVendorPalletsLive();
            });
        } else {
            document.getElementById('vendor-select')?.addEventListener('change', loadVendorPalletsLive);
        }
    })();

    function closePalletItemsModal() {
        document.getElementById('palletItemsModal')?.classList.add('hidden');
        const iframe = document.getElementById('pallet-report-iframe');
        if (iframe) iframe.src = 'about:blank';
    }

    function printModalPalletReport() {
        const iframe = document.getElementById('pallet-report-iframe');
        if (iframe && iframe.contentWindow) {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }
    }

    function openPalletItemsModal(palletId) {
        const modal = document.getElementById('palletItemsModal');
        const loading = document.getElementById('modal-items-loading');
        const iframe = document.getElementById('pallet-report-iframe');
        const fullBtn = document.getElementById('modal-open-full-btn');
        const stream = document.getElementById('vendor-stream')?.value || '';

        const basePrintUrl = `{{ url('/admin/reports/vendor/pallet') }}/${palletId}/print`;
        const streamParam = stream ? `stream=${encodeURIComponent(stream)}` : '';
        if (fullBtn) fullBtn.href = streamParam ? `${basePrintUrl}?${streamParam}` : basePrintUrl;

        modal.classList.remove('hidden');
        loading.classList.remove('hidden');

        iframe.onload = () => {
            loading.classList.add('hidden');
        };
        iframe.src = streamParam ? `${basePrintUrl}?embedded=1&${streamParam}` : `${basePrintUrl}?embedded=1`;
    }
</script>
@endsection
