@extends('layouts.admin')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .stock-report-page .select2-container { width: 100% !important; }
    .stock-report-page .select2-container--default .select2-selection--single {
        height: 40px !important;
        background-color: #f8fafc !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.75rem !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 26px 0 10px !important;
        font-size: 0.75rem !important;
        font-weight: 600 !important;
        color: #1e293b !important;
    }
    .stock-report-page .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px !important;
        right: 6px !important;
    }
    @keyframes stockFadeUp {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .stock-fade-in { animation: stockFadeUp 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
</style>

<div class="stock-report-page w-full px-3 sm:px-5 py-4 space-y-5">
    <!-- Top Header & Live Filters -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-black text-slate-900 tracking-tight">Stock &amp; Availability Report</h1>
                <p class="text-xs text-slate-500 font-medium mt-0.5">
                    Real-time inventory breakdown showing total quantity, used/sold quantity, available quantity, stock health, and valuation.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="openStockPrintModal()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <a id="stock-export-btn"
                   href="{{ route('admin.report.stock.export', $filters) }}"
                   class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <i class="fas fa-file-csv"></i> Export CSV
                </a>
            </div>
        </div>

        <form id="stock-filter-form" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end pt-3 border-t border-slate-100">
            <div class="lg:col-span-3 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Search Item / Barcode / Serial</label>
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" id="stock-search" value="{{ $filters['search'] }}"
                        placeholder="Search name, brand, barcode..."
                        class="w-full h-10 pl-8 pr-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-800 outline-none focus:border-blue-500 focus:bg-white">
                </div>
            </div>

            <div class="lg:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Category</label>
                <select id="stock-category">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $filters['category'] === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Stock State</label>
                <select id="stock-state">
                    <option value="">All Stock States</option>
                    <option value="in_stock" {{ $filters['stock_state'] === 'in_stock' ? 'selected' : '' }}>In Stock (&gt; 5)</option>
                    <option value="low_stock" {{ $filters['stock_state'] === 'low_stock' ? 'selected' : '' }}>Low Stock (1–5)</option>
                    <option value="out_of_stock" {{ $filters['stock_state'] === 'out_of_stock' ? 'selected' : '' }}>Out of Stock (0)</option>
                </select>
            </div>

            <div class="lg:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Pallet</label>
                <select id="stock-pallet">
                    <option value="">All Pallets</option>
                    @foreach($palletsList as $plt)
                        <option value="{{ $plt }}" {{ $filters['pallet_number'] === $plt ? 'selected' : '' }}>{{ $plt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Store / eBay Sync</label>
                <select id="stock-sync">
                    <option value="">All Items</option>
                    <option value="synced" {{ $filters['sync_status'] === 'synced' ? 'selected' : '' }}>Synced Only</option>
                    <option value="unsynced" {{ $filters['sync_status'] === 'unsynced' ? 'selected' : '' }}>Unsynced Only</option>
                </select>
            </div>

            <div class="lg:col-span-1 flex items-center gap-2">
                <button type="button" id="stock-reset-btn"
                    class="w-full h-10 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                    Reset
                </button>
            </div>
        </form>
    </div>

    <!-- Animated Skeleton Loader -->
    <div id="stock-loading-skeleton" class="hidden space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @for($s = 0; $s < 5; $s++)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 animate-pulse space-y-2">
                    <div class="h-3 w-20 bg-slate-200 rounded"></div>
                    <div class="h-7 w-16 bg-slate-200 rounded"></div>
                </div>
            @endfor
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 animate-pulse space-y-3">
            <div class="h-4 w-48 bg-slate-200 rounded"></div>
            <div class="h-10 bg-slate-100 rounded-xl"></div>
            <div class="h-10 bg-slate-100 rounded-xl"></div>
        </div>
    </div>

    <!-- Results Container -->
    <div id="stock-results-container" class="stock-fade-in space-y-5">
        <!-- 5 KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total SKUs</p>
                <p id="kpi-stock-skus" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($summary['total_skus']) }}</p>
                <p class="text-[11px] text-slate-500 font-medium mt-0.5">Synced: <span id="kpi-stock-synced">{{ number_format($summary['synced_count']) }}</span></p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Qty</p>
                <p id="kpi-stock-total-qty" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($summary['total_qty']) }}</p>
                <p class="text-[11px] text-slate-500 font-medium mt-0.5">All intake units</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Used / Sold Qty</p>
                <p id="kpi-stock-used-qty" class="text-2xl font-black text-amber-600 mt-1">{{ number_format($summary['used_qty']) }}</p>
                <p class="text-[11px] text-slate-500 font-medium mt-0.5">Allocated / sold</p>
            </div>

            <div class="bg-white rounded-2xl border border-blue-200 bg-blue-50/30 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Available Qty</p>
                <p id="kpi-stock-avail-qty" class="text-2xl font-black text-blue-700 mt-1">{{ number_format($summary['available_qty']) }}</p>
                <p class="text-[11px] text-slate-600 font-semibold mt-0.5">
                    <span class="text-emerald-600">In: <span id="kpi-in-count">{{ $summary['in_stock_count'] }}</span></span> &bull;
                    <span class="text-amber-600">Low: <span id="kpi-low-count">{{ $summary['low_stock_count'] }}</span></span> &bull;
                    <span class="text-rose-600">Out: <span id="kpi-out-count">{{ $summary['out_of_stock_count'] }}</span></span>
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Available Value</p>
                <p id="kpi-stock-value" class="text-2xl font-black text-emerald-600 mt-1">${{ number_format($summary['total_available_value'], 2) }}</p>
                <p class="text-[11px] text-slate-500 font-medium mt-0.5">Available Qty &times; Price</p>
            </div>
        </div>

        <!-- Stock Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70">
                <span class="text-xs font-black uppercase tracking-wider text-slate-700">Stock Inventory Breakdown</span>
                <span id="stock-showing-label" class="text-xs font-bold text-slate-500">
                    Showing {{ $pagination['from'] }}–{{ $pagination['to'] }} of {{ number_format($pagination['total']) }} items
                </span>
            </div>

            <div id="stock-table-wrap" class="{{ count($items) > 0 ? '' : 'hidden' }} overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Item / Brand &amp; Model</th>
                            <th class="px-4 py-3">Barcode</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Pallet / Loc</th>
                            <th class="px-4 py-3 text-right">Total Qty</th>
                            <th class="px-4 py-3 text-right">Used</th>
                            <th class="px-4 py-3 text-right">Available</th>
                            <th class="px-4 py-3 text-right">Unit Price</th>
                            <th class="px-4 py-3 text-right">Avail. Value</th>
                            <th class="px-4 py-3">Stock State</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="stock-tbody" class="divide-y divide-slate-100">
                        @foreach($items as $item)
                            @php
                                $stateClass = match ($item['stock_state']) {
                                    'In Stock' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'Low Stock' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    default => 'bg-rose-50 text-rose-700 border-rose-200',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900 max-w-xs truncate" title="{{ $item['name'] }}">{{ $item['name'] }}</div>
                                    <div class="text-[11px] text-slate-500 truncate max-w-xs">{{ $item['brand_model'] }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px] font-semibold text-slate-700">{{ $item['barcode'] }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-700">{{ $item['category'] }}</div>
                                    @if($item['sub_category'] !== '-')
                                        <div class="text-[10px] text-slate-400">{{ $item['sub_category'] }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-mono text-[11px] text-slate-700">{{ $item['pallet_number'] }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $item['put_away_location'] }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-slate-700">{{ number_format($item['total_qty']) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-amber-600">{{ number_format($item['used_qty']) }}</td>
                                <td class="px-4 py-3 text-right font-black text-blue-700">{{ number_format($item['available_qty']) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-700">${{ number_format($item['unit_price'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-black text-emerald-700">${{ number_format($item['available_value'], 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase whitespace-nowrap {{ $stateClass }}">
                                        {{ $item['stock_state'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ $item['view_url'] }}"
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-600 text-slate-700 hover:text-white text-[11px] font-bold transition-colors inline-flex items-center gap-1">
                                        <i class="fas fa-eye text-[10px]"></i> View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div id="stock-empty-box" class="{{ count($items) === 0 ? '' : 'hidden' }} p-10 text-center space-y-2">
                <i class="fas fa-boxes text-3xl text-slate-300"></i>
                <p class="text-sm font-bold text-slate-700">No inventory items match your filters</p>
            </div>

            <!-- Live Pagination Footer -->
            <div id="stock-pagination-bar" class="px-5 py-3 border-t border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
                <span id="stock-page-info" class="text-xs font-bold text-slate-600">
                    Page {{ $pagination['current_page'] }} of {{ $pagination['last_page'] }}
                </span>
                <div class="flex items-center gap-2">
                    <button type="button" id="stock-prev-btn" onclick="changeStockPage(currentStockPage - 1)"
                        {{ $pagination['current_page'] <= 1 ? 'disabled' : '' }}
                        class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-700 disabled:opacity-40">
                        Previous
                    </button>
                    <button type="button" id="stock-next-btn" onclick="changeStockPage(currentStockPage + 1)"
                        {{ $pagination['current_page'] >= $pagination['last_page'] ? 'disabled' : '' }}
                        class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-700 disabled:opacity-40">
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stock Print Modal -->
<div id="stockPrintModal" class="hidden fixed inset-0 z-[130] flex items-center justify-center p-2 sm:p-5">
    <div class="fixed inset-0 bg-slate-900/65 backdrop-blur-sm" onclick="closeStockPrintModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-6xl h-[90vh] flex flex-col overflow-hidden border border-slate-200 stock-fade-in">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50 shrink-0">
            <span class="text-xs font-black uppercase tracking-wider text-slate-800">Stock &amp; Availability Print Report</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="printStockIframe()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider inline-flex items-center gap-1.5 shadow-sm">
                    <i class="fas fa-print"></i> Print Report / Save PDF
                </button>
                <a id="stock-print-full-link" href="{{ route('admin.report.stock.print', $filters) }}" target="_blank" rel="noopener"
                    class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fas fa-external-link-alt text-[10px]"></i> Full Page
                </a>
                <button type="button" onclick="closeStockPrintModal()"
                    class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        <div class="relative flex-1 bg-white overflow-hidden">
            <div id="stock-print-loading" class="absolute inset-0 bg-white flex flex-col items-center justify-center text-xs font-bold text-slate-500 z-10">
                <i class="fas fa-spinner fa-spin text-blue-600 text-xl mb-2"></i>
                Preparing printable stock report...
            </div>
            <iframe id="stock-print-iframe" src="about:blank" class="w-full h-full border-0 bg-white"></iframe>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    const stockReportUrl = @json(route('admin.report.stock'));
    let currentStockPage = {{ (int) $pagination['current_page'] }};
    let lastStockPage = {{ (int) $pagination['last_page'] }};
    let activeStockController = null;
    let searchDebounceTimer = null;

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

    function getStockParams(page = 1) {
        return new URLSearchParams({
            search: document.getElementById('stock-search')?.value.trim() || '',
            category: document.getElementById('stock-category')?.value || '',
            stock_state: document.getElementById('stock-state')?.value || '',
            pallet_number: document.getElementById('stock-pallet')?.value || '',
            sync_status: document.getElementById('stock-sync')?.value || '',
            page: String(page),
        });
    }

    function changeStockPage(page) {
        if (page < 1 || page > lastStockPage) return;
        loadStockReportLive(page);
    }

    async function loadStockReportLive(page = 1) {
        const skeleton = document.getElementById('stock-loading-skeleton');
        const results = document.getElementById('stock-results-container');

        if (activeStockController) activeStockController.abort();
        activeStockController = new AbortController();

        results.classList.add('hidden');
        skeleton.classList.remove('hidden');

        const params = getStockParams(page);

        try {
            window.history.replaceState({}, '', `${stockReportUrl}?${params.toString()}`);

            const res = await fetch(`${stockReportUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeStockController.signal,
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || `Failed (${res.status})`);

            // Update KPIs
            document.getElementById('kpi-stock-skus').textContent = fmtNum(data.summary.total_skus, 0);
            document.getElementById('kpi-stock-synced').textContent = fmtNum(data.summary.synced_count, 0);
            document.getElementById('kpi-stock-total-qty').textContent = fmtNum(data.summary.total_qty, 0);
            document.getElementById('kpi-stock-used-qty').textContent = fmtNum(data.summary.used_qty, 0);
            document.getElementById('kpi-stock-avail-qty').textContent = fmtNum(data.summary.available_qty, 0);
            document.getElementById('kpi-in-count').textContent = fmtNum(data.summary.in_stock_count, 0);
            document.getElementById('kpi-low-count').textContent = fmtNum(data.summary.low_stock_count, 0);
            document.getElementById('kpi-out-count').textContent = fmtNum(data.summary.out_of_stock_count, 0);
            document.getElementById('kpi-stock-value').textContent = '$' + fmtNum(data.summary.total_available_value, 2);

            // Export & Print links
            document.getElementById('stock-export-btn').href = data.export_url;
            document.getElementById('stock-print-full-link').href = data.print_url;

            // Pagination
            currentStockPage = data.pagination.current_page;
            lastStockPage = data.pagination.last_page;
            document.getElementById('stock-showing-label').textContent =
                `Showing ${data.pagination.from}–${data.pagination.to} of ${fmtNum(data.pagination.total, 0)} items`;
            document.getElementById('stock-page-info').textContent = `Page ${currentStockPage} of ${lastStockPage}`;
            document.getElementById('stock-prev-btn').disabled = currentStockPage <= 1;
            document.getElementById('stock-next-btn').disabled = currentStockPage >= lastStockPage;

            const tbody = document.getElementById('stock-tbody');
            const tableWrap = document.getElementById('stock-table-wrap');
            const emptyBox = document.getElementById('stock-empty-box');

            if (data.items && data.items.length > 0) {
                tbody.innerHTML = data.items.map(item => {
                    const stateClass = item.stock_state === 'In Stock'
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : (item.stock_state === 'Low Stock'
                            ? 'bg-amber-50 text-amber-700 border-amber-200'
                            : 'bg-rose-50 text-rose-700 border-rose-200');

                    return `
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 max-w-xs truncate" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</div>
                                <div class="text-[11px] text-slate-500 truncate max-w-xs">${escapeHtml(item.brand_model)}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] font-semibold text-slate-700">${escapeHtml(item.barcode)}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-700">${escapeHtml(item.category)}</div>
                                ${item.sub_category !== '-' ? `<div class="text-[10px] text-slate-400">${escapeHtml(item.sub_category)}</div>` : ''}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-[11px] text-slate-700">${escapeHtml(item.pallet_number)}</div>
                                <div class="text-[10px] text-slate-400">${escapeHtml(item.put_away_location)}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-slate-700">${fmtNum(item.total_qty, 0)}</td>
                            <td class="px-4 py-3 text-right font-semibold text-amber-600">${fmtNum(item.used_qty, 0)}</td>
                            <td class="px-4 py-3 text-right font-black text-blue-700">${fmtNum(item.available_qty, 0)}</td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-700">$${fmtNum(item.unit_price, 2)}</td>
                            <td class="px-4 py-3 text-right font-black text-emerald-700">$${fmtNum(item.available_value, 2)}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase whitespace-nowrap ${stateClass}">${escapeHtml(item.stock_state)}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="${escapeHtml(item.view_url)}"
                                   class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-600 text-slate-700 hover:text-white text-[11px] font-bold transition-colors inline-flex items-center gap-1">
                                    <i class="fas fa-eye text-[10px]"></i> View
                                </a>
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
            results.classList.remove('hidden', 'stock-fade-in');
            void results.offsetWidth;
            results.classList.add('stock-fade-in');
        } catch (err) {
            if (err.name === 'AbortError') return;
            skeleton.classList.add('hidden');
            results.classList.remove('hidden');
            alert('Failed to load stock report: ' + err.message);
        }
    }

    function openStockPrintModal() {
        const modal = document.getElementById('stockPrintModal');
        const loading = document.getElementById('stock-print-loading');
        const iframe = document.getElementById('stock-print-iframe');
        const params = getStockParams(1);
        params.delete('page');

        const basePrint = @json(route('admin.report.stock.print'));
        const qs = params.toString();
        document.getElementById('stock-print-full-link').href = qs ? `${basePrint}?${qs}` : basePrint;

        modal.classList.remove('hidden');
        loading.classList.remove('hidden');
        iframe.onload = () => loading.classList.add('hidden');
        iframe.src = qs ? `${basePrint}?${qs}&embedded=1` : `${basePrint}?embedded=1`;
    }

    function closeStockPrintModal() {
        document.getElementById('stockPrintModal')?.classList.add('hidden');
        const iframe = document.getElementById('stock-print-iframe');
        if (iframe) iframe.src = 'about:blank';
    }

    function printStockIframe() {
        const iframe = document.getElementById('stock-print-iframe');
        if (iframe && iframe.contentWindow) {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }
    }

    (function () {
        const searchEl = document.getElementById('stock-search');
        searchEl?.addEventListener('input', () => {
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => loadStockReportLive(1), 300);
        });

        if (window.jQuery && jQuery.fn.select2) {
            jQuery('#stock-category, #stock-state, #stock-pallet, #stock-sync').select2({ width: '100%' })
                .on('change', () => loadStockReportLive(1));
        } else {
            ['stock-category', 'stock-state', 'stock-pallet', 'stock-sync'].forEach(id => {
                document.getElementById(id)?.addEventListener('change', () => loadStockReportLive(1));
            });
        }

        document.getElementById('stock-reset-btn')?.addEventListener('click', () => {
            if (searchEl) searchEl.value = '';
            if (window.jQuery && jQuery.fn.select2) {
                jQuery('#stock-category, #stock-state, #stock-pallet, #stock-sync').val('').trigger('change.select2');
            } else {
                ['stock-category', 'stock-state', 'stock-pallet', 'stock-sync'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) el.value = '';
                });
            }
            loadStockReportLive(1);
        });
    })();
</script>
@endsection
