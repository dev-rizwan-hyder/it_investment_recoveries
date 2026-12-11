@extends('layouts.admin')

@section('content')
<style>
    @keyframes ebayFadeUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .ebay-fade-in { animation: ebayFadeUp 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
</style>

<div class="w-full px-3 sm:px-5 py-4 space-y-5">
    <!-- Top Header & Actions -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-black text-slate-900 tracking-tight">eBay Sales &amp; Profit Report</h1>
                <p class="text-xs text-slate-500 font-medium mt-0.5">
                    Live sold orders synced from eBay Fulfillment &amp; Finances APIs — units sold, sale price, cost, eBay fees &amp; net profit.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="ebay-sync-api-btn" onclick="syncFromEbayApi()"
                    class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-black uppercase tracking-wider shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <i id="ebay-sync-icon" class="fas fa-sync-alt"></i>
                    <span id="ebay-sync-text">Sync from eBay API</span>
                </button>
                <button type="button" onclick="openEbayPrintModal()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <a id="ebay-export-btn" href="{{ route('admin.report.ebay-sales.export', $filters) }}"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
                    <i class="fas fa-file-csv"></i> Export CSV
                </a>
            </div>
        </div>

        <div id="ebay-sync-banner" class="hidden rounded-xl px-4 py-2.5 text-xs font-bold border"></div>

        <form class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end pt-3 border-t border-slate-100">
            <div class="lg:col-span-4 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Search Order # / Title / SKU / Buyer</label>
                <input type="text" id="ebay-search" value="{{ $filters['search'] }}" placeholder="Search eBay order, product title, SKU..."
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Order Status</label>
                <select id="ebay-status" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                    <option value="active" {{ $filters['status'] === 'active' ? 'selected' : '' }}>Active / Sold</option>
                    <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>All Orders</option>
                    <option value="cancelled" {{ $filters['status'] === 'cancelled' ? 'selected' : '' }}>Cancelled Only</option>
                </select>
            </div>

            <div class="lg:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">From Date</label>
                <input type="date" id="ebay-start" value="{{ $filters['start_date'] }}"
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">To Date</label>
                <input type="date" id="ebay-end" value="{{ $filters['end_date'] }}"
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-2 flex items-center gap-2">
                <button type="button" onclick="loadEbaySalesLive()"
                    class="flex-1 h-10 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                    Filter
                </button>
                <button type="button" id="ebay-reset-btn"
                    class="h-10 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                    Reset
                </button>
            </div>
        </form>
    </div>

    <div id="ebay-loading-skeleton" class="hidden space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @for($s = 0; $s < 5; $s++)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 animate-pulse space-y-2">
                    <div class="h-3 w-20 bg-slate-200 rounded"></div>
                    <div class="h-7 w-24 bg-slate-200 rounded"></div>
                </div>
            @endfor
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 h-44 animate-pulse"></div>
    </div>

    <div id="ebay-results-container" class="ebay-fade-in space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">eBay Orders</p>
                <p id="kpi-ebay-orders" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($summary['total_orders']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Units Sold</p>
                <p id="kpi-ebay-units" class="text-2xl font-black text-indigo-600 mt-1">{{ number_format($summary['units_sold']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-blue-200 bg-blue-50/40 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-blue-700">Gross eBay Sales</p>
                <p id="kpi-ebay-gross" class="text-2xl font-black text-blue-700 mt-1">${{ number_format($summary['gross_sales'], 2) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Cost &amp; eBay Fees</p>
                <p id="kpi-ebay-cost-fees" class="text-2xl font-black text-rose-600 mt-1">${{ number_format($summary['total_cost'] + $summary['total_fees'], 2) }}</p>
                <p class="text-[10px] text-slate-500 font-medium mt-0.5">
                    Cost: $<span id="kpi-ebay-cost">{{ number_format($summary['total_cost'], 2) }}</span> &bull;
                    Fees: $<span id="kpi-ebay-fees">{{ number_format($summary['total_fees'], 2) }}</span>
                </p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200 bg-emerald-50/40 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Net Profit</p>
                <p id="kpi-ebay-profit" class="text-2xl font-black text-emerald-700 mt-1">${{ number_format($summary['net_profit'], 2) }}</p>
                <p id="kpi-ebay-finances-note" class="text-[10px] text-slate-500 font-medium mt-0.5">{{ $finances_note }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div id="ebay-table-wrap" class="{{ count($rows) > 0 ? '' : 'hidden' }} overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Order #</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Buyer</th>
                            <th class="px-4 py-3">Product Title / SKU</th>
                            <th class="px-4 py-3 text-right">Qty</th>
                            <th class="px-4 py-3 text-right">Unit Price</th>
                            <th class="px-4 py-3 text-right">Total Sale</th>
                            <th class="px-4 py-3 text-right">Est. Cost</th>
                            <th class="px-4 py-3 text-right">eBay Fee</th>
                            <th class="px-4 py-3 text-right">Profit</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody id="ebay-tbody" class="divide-y divide-slate-100">
                        @foreach($rows as $r)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-4 py-3 font-mono font-bold text-blue-700 whitespace-nowrap">{{ $r['ebay_order_id'] }}</td>
                                <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $r['order_date'] }}</td>
                                <td class="px-4 py-3">
                                    @if(!empty($r['buyer_name']))
                                        <div class="font-semibold text-slate-800">{{ $r['buyer_name'] }}</div>
                                        <div class="text-[10px] font-mono text-slate-400">{{ '@' . $r['buyer_username'] }}</div>
                                    @else
                                        <div class="font-semibold text-slate-700">{{ $r['buyer_username'] }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900 max-w-xs truncate" title="{{ $r['title'] }}">{{ $r['title'] }}</div>
                                    <div class="text-[10px] font-mono text-slate-400">SKU/ID: {{ $r['sku'] }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-black text-slate-900">{{ $r['quantity'] }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-700">${{ number_format($r['unit_price'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-black text-blue-700">${{ number_format($r['total_price'], 2) }}</td>
                                <td class="px-4 py-3 text-right text-slate-600">${{ number_format($r['est_cost'], 2) }}</td>
                                <td class="px-4 py-3 text-right text-rose-600">${{ number_format($r['ebay_fee'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-black {{ $r['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">${{ number_format($r['net_profit'], 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">{{ $r['status'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div id="ebay-empty-box" class="{{ count($rows) === 0 ? '' : 'hidden' }} p-10 text-center space-y-2">
                <i class="fas fa-shopping-bag text-3xl text-slate-300"></i>
                <p class="text-sm font-bold text-slate-700">No eBay sales found for this period</p>
                <p class="text-xs text-slate-500">Click "Sync from eBay API" above to fetch your latest eBay sold orders.</p>
            </div>
        </div>
    </div>
</div>

<!-- Print Modal -->
<div id="ebayPrintModal" class="hidden fixed inset-0 z-[130] flex items-center justify-center p-2 sm:p-5">
    <div class="fixed inset-0 bg-slate-900/65 backdrop-blur-sm" onclick="closeEbayPrintModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-6xl h-[90vh] flex flex-col overflow-hidden border border-slate-200 ebay-fade-in">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50 shrink-0">
            <span class="text-xs font-black uppercase tracking-wider text-slate-800">eBay Sales &amp; Profit Print Report</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="printEbayIframe()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider inline-flex items-center gap-1.5 shadow-sm">
                    <i class="fas fa-print"></i> Print Report / Save PDF
                </button>
                <a id="ebay-print-full-link" href="{{ route('admin.report.ebay-sales.print', $filters) }}" target="_blank" rel="noopener"
                    class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fas fa-external-link-alt text-[10px]"></i> Full Page
                </a>
                <button type="button" onclick="closeEbayPrintModal()"
                    class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        <div class="relative flex-1 bg-white overflow-hidden">
            <div id="ebay-print-loading" class="absolute inset-0 bg-white flex flex-col items-center justify-center text-xs font-bold text-slate-500 z-10">
                <i class="fas fa-spinner fa-spin text-blue-600 text-xl mb-2"></i>
                Preparing eBay Sales &amp; Profit report...
            </div>
            <iframe id="ebay-print-iframe" src="about:blank" class="w-full h-full border-0 bg-white"></iframe>
        </div>
    </div>
</div>

<script>
    const ebayReportUrl = @json(route('admin.report.ebay-sales'));
    const ebaySyncUrl = @json(route('admin.report.ebay-sales.sync'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
    const defaultStartDate = @json(now()->startOfMonth()->format('Y-m-d'));
    const defaultEndDate = @json(now()->endOfMonth()->format('Y-m-d'));
    let activeEbayController = null;
    let ebaySearchTimer = null;

    function escapeHtml(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function fmtNum(val, decimals = 2) {
        return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    }
    function getEbayParams() {
        return new URLSearchParams({
            search: document.getElementById('ebay-search')?.value.trim() || '',
            status: document.getElementById('ebay-status')?.value || 'active',
            start_date: document.getElementById('ebay-start')?.value || defaultStartDate,
            end_date: document.getElementById('ebay-end')?.value || defaultEndDate,
        });
    }

    async function syncFromEbayApi() {
        const btn = document.getElementById('ebay-sync-api-btn');
        const icon = document.getElementById('ebay-sync-icon');
        const text = document.getElementById('ebay-sync-text');
        const banner = document.getElementById('ebay-sync-banner');

        btn.disabled = true;
        icon.className = 'fas fa-spinner fa-spin';
        text.textContent = 'Syncing from eBay...';
        banner.classList.add('hidden');

        try {
            const res = await fetch(ebaySyncUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    start_date: document.getElementById('ebay-start')?.value || defaultStartDate,
                    end_date: document.getElementById('ebay-end')?.value || defaultEndDate,
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || `Sync failed (${res.status})`);

            banner.className = 'rounded-xl px-4 py-2.5 text-xs font-bold border bg-emerald-50 border-emerald-200 text-emerald-800';
            banner.textContent = data.message + (data.finances_message ? ' (' + data.finances_message + ')' : '');
            banner.classList.remove('hidden');

            await loadEbaySalesLive();
        } catch (err) {
            banner.className = 'rounded-xl px-4 py-2.5 text-xs font-bold border bg-rose-50 border-rose-200 text-rose-800';
            banner.textContent = err.message;
            banner.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            icon.className = 'fas fa-sync-alt';
            text.textContent = 'Sync from eBay API';
        }
    }

    async function loadEbaySalesLive() {
        const skeleton = document.getElementById('ebay-loading-skeleton');
        const results = document.getElementById('ebay-results-container');
        if (activeEbayController) activeEbayController.abort();
        activeEbayController = new AbortController();

        results.classList.add('hidden');
        skeleton.classList.remove('hidden');
        const params = getEbayParams();

        try {
            window.history.replaceState({}, '', `${ebayReportUrl}?${params.toString()}`);
            const res = await fetch(`${ebayReportUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeEbayController.signal,
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || `Failed (${res.status})`);

            document.getElementById('kpi-ebay-orders').textContent = fmtNum(data.summary.total_orders, 0);
            document.getElementById('kpi-ebay-units').textContent = fmtNum(data.summary.units_sold, 0);
            document.getElementById('kpi-ebay-gross').textContent = '$' + fmtNum(data.summary.gross_sales, 2);
            document.getElementById('kpi-ebay-cost-fees').textContent = '$' + fmtNum(data.summary.total_cost + data.summary.total_fees, 2);
            document.getElementById('kpi-ebay-cost').textContent = fmtNum(data.summary.total_cost, 2);
            document.getElementById('kpi-ebay-fees').textContent = fmtNum(data.summary.total_fees, 2);
            document.getElementById('kpi-ebay-profit').textContent = '$' + fmtNum(data.summary.net_profit, 2);
            document.getElementById('kpi-ebay-finances-note').textContent = data.finances_note || '';

            document.getElementById('ebay-export-btn').href = data.export_url;
            document.getElementById('ebay-print-full-link').href = data.print_url;

            const tbody = document.getElementById('ebay-tbody');
            const tableWrap = document.getElementById('ebay-table-wrap');
            const emptyBox = document.getElementById('ebay-empty-box');

            if (data.rows && data.rows.length > 0) {
                tbody.innerHTML = data.rows.map(r => `
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="px-4 py-3 font-mono font-bold text-blue-700 whitespace-nowrap">${escapeHtml(r.ebay_order_id)}</td>
                        <td class="px-4 py-3 text-slate-600 whitespace-nowrap">${escapeHtml(r.order_date)}</td>
                        <td class="px-4 py-3">
                            ${r.buyer_name
                                ? `<div class="font-semibold text-slate-800">${escapeHtml(r.buyer_name)}</div><div class="text-[10px] font-mono text-slate-400">@${escapeHtml(r.buyer_username)}</div>`
                                : `<div class="font-semibold text-slate-700">${escapeHtml(r.buyer_username)}</div>`}
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-900 max-w-xs truncate" title="${escapeHtml(r.title)}">${escapeHtml(r.title)}</div>
                            <div class="text-[10px] font-mono text-slate-400">SKU/ID: ${escapeHtml(r.sku)}</div>
                        </td>
                        <td class="px-4 py-3 text-right font-black text-slate-900">${r.quantity}</td>
                        <td class="px-4 py-3 text-right font-semibold text-slate-700">$${fmtNum(r.unit_price, 2)}</td>
                        <td class="px-4 py-3 text-right font-black text-blue-700">$${fmtNum(r.total_price, 2)}</td>
                        <td class="px-4 py-3 text-right text-slate-600">$${fmtNum(r.est_cost, 2)}</td>
                        <td class="px-4 py-3 text-right text-rose-600">$${fmtNum(r.ebay_fee, 2)}</td>
                        <td class="px-4 py-3 text-right font-black ${r.net_profit >= 0 ? 'text-emerald-700' : 'text-rose-700'}">$${fmtNum(r.net_profit, 2)}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">${escapeHtml(r.status)}</span></td>
                    </tr>
                `).join('');
                emptyBox.classList.add('hidden');
                tableWrap.classList.remove('hidden');
            } else {
                tbody.innerHTML = '';
                tableWrap.classList.add('hidden');
                emptyBox.classList.remove('hidden');
            }

            skeleton.classList.add('hidden');
            results.classList.remove('hidden', 'ebay-fade-in');
            void results.offsetWidth;
            results.classList.add('ebay-fade-in');
        } catch (err) {
            if (err.name === 'AbortError') return;
            skeleton.classList.add('hidden');
            results.classList.remove('hidden');
            alert('Failed to load eBay sales report: ' + err.message);
        }
    }

    function openEbayPrintModal() {
        const modal = document.getElementById('ebayPrintModal');
        const loading = document.getElementById('ebay-print-loading');
        const iframe = document.getElementById('ebay-print-iframe');
        const qs = getEbayParams().toString();
        const basePrint = @json(route('admin.report.ebay-sales.print'));
        document.getElementById('ebay-print-full-link').href = `${basePrint}?${qs}`;
        modal.classList.remove('hidden');
        loading.classList.remove('hidden');
        iframe.onload = () => loading.classList.add('hidden');
        iframe.src = `${basePrint}?${qs}&embedded=1`;
    }
    function closeEbayPrintModal() {
        document.getElementById('ebayPrintModal')?.classList.add('hidden');
        const iframe = document.getElementById('ebay-print-iframe');
        if (iframe) iframe.src = 'about:blank';
    }
    function printEbayIframe() {
        const iframe = document.getElementById('ebay-print-iframe');
        if (iframe && iframe.contentWindow) { iframe.contentWindow.focus(); iframe.contentWindow.print(); }
    }

    (function () {
        document.getElementById('ebay-search')?.addEventListener('input', () => {
            clearTimeout(ebaySearchTimer);
            ebaySearchTimer = setTimeout(loadEbaySalesLive, 300);
        });
        ['ebay-status', 'ebay-start', 'ebay-end'].forEach(id => {
            document.getElementById(id)?.addEventListener('change', loadEbaySalesLive);
        });
        document.getElementById('ebay-reset-btn')?.addEventListener('click', () => {
            document.getElementById('ebay-search').value = '';
            document.getElementById('ebay-status').value = 'active';
            document.getElementById('ebay-start').value = defaultStartDate;
            document.getElementById('ebay-end').value = defaultEndDate;
            loadEbaySalesLive();
        });
    })();
</script>
@endsection
