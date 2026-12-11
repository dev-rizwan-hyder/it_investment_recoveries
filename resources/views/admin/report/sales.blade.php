@extends('layouts.admin')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .sales-report-page .select2-container { width: 100% !important; }
    .sales-report-page .select2-container--default .select2-selection--single {
        height: 40px !important;
        background-color: #f8fafc !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.75rem !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 26px 0 10px !important;
        font-size: 0.75rem !important;
        font-weight: 600 !important;
    }
    .sales-report-page .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px !important; right: 6px !important; }
    @keyframes salesFadeUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .sales-fade-in { animation: salesFadeUp 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
</style>

<div class="sales-report-page w-full px-3 sm:px-5 py-4 space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-black text-slate-900 tracking-tight">Sales &amp; Accounts Receivable Report</h1>
                <p class="text-xs text-slate-500 font-medium mt-0.5">
                    Track total billed invoices, collected revenue, pending balances, and overdue accounts by client &amp; date range.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="openSalesPrintModal()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <a id="sales-export-btn" href="{{ route('admin.report.sales.export', $filters) }}"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
                    <i class="fas fa-file-csv"></i> Export CSV
                </a>
            </div>
        </div>

        <form class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end pt-3 border-t border-slate-100">
            <div class="lg:col-span-3 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Search Invoice / Customer</label>
                <input type="text" id="sales-search" value="{{ $filters['search'] }}" placeholder="INV #, customer, company..."
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-3 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Client</label>
                <select id="sales-client">
                    <option value="">All Clients</option>
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}" {{ (string) $filters['client_id'] === (string) $c->id ? 'selected' : '' }}>
                            {{ $c->name }}{{ $c->company ? ' (' . $c->company . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Payment Status</label>
                <select id="sales-status" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                    <option value="">All Status</option>
                    <option value="paid" {{ $filters['status'] === 'paid' ? 'selected' : '' }}>Paid (Collected)</option>
                    <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>Pending / Unpaid</option>
                    <option value="overdue" {{ $filters['status'] === 'overdue' ? 'selected' : '' }}>Overdue Only</option>
                    <option value="draft" {{ $filters['status'] === 'draft' ? 'selected' : '' }}>Draft</option>
                </select>
            </div>

            <div class="lg:col-span-1.5 sm:col-span-1 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">From</label>
                <input type="date" id="sales-start" value="{{ $filters['start_date'] }}"
                    class="w-full h-10 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-1.5 sm:col-span-1 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">To</label>
                <input type="date" id="sales-end" value="{{ $filters['end_date'] }}"
                    class="w-full h-10 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-1">
                <button type="button" id="sales-reset-btn"
                    class="w-full h-10 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                    Reset
                </button>
            </div>
        </form>
    </div>

    <div id="sales-loading-skeleton" class="hidden space-y-4">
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

    <div id="sales-results-container" class="sales-fade-in space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Invoices Count</p>
                <p id="kpi-sales-count" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($summary['total_invoices']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Billed</p>
                <p id="kpi-sales-billed" class="text-2xl font-black text-blue-700 mt-1">${{ number_format($summary['total_billed'], 2) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200 bg-emerald-50/40 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Collected (Paid)</p>
                <p id="kpi-sales-collected" class="text-2xl font-black text-emerald-700 mt-1">${{ number_format($summary['total_collected'], 2) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-amber-200 bg-amber-50/40 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Pending Receivable</p>
                <p id="kpi-sales-pending" class="text-2xl font-black text-amber-700 mt-1">${{ number_format($summary['total_pending'], 2) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-rose-200 bg-rose-50/40 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-rose-700">Overdue ({{ $summary['overdue_count'] }})</p>
                <p id="kpi-sales-overdue" class="text-2xl font-black text-rose-700 mt-1">${{ number_format($summary['overdue_amount'], 2) }}</p>
                <p id="kpi-sales-overdue-sub" class="text-[11px] text-rose-600 font-semibold mt-0.5">{{ $summary['overdue_count'] }} invoice(s) past due</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div id="sales-table-wrap" class="{{ count($invoices) > 0 ? '' : 'hidden' }} overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Invoice #</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Due Date</th>
                            <th class="px-4 py-3">Customer / Company</th>
                            <th class="px-4 py-3 text-right">Subtotal</th>
                            <th class="px-4 py-3 text-right">Tax</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="sales-tbody" class="divide-y divide-slate-100">
                        @foreach($invoices as $inv)
                            @php
                                $badge = $inv['is_paid']
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : ($inv['is_overdue'] ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-700 border-amber-200');
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-4 py-3 font-mono font-bold text-blue-700">{{ $inv['invoice_number'] }}</td>
                                <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $inv['service_date'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap {{ $inv['is_overdue'] ? 'font-bold text-rose-600' : 'text-slate-600' }}">{{ $inv['due_date'] }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $inv['customer_name'] }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $inv['customer_company'] }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-700">${{ number_format($inv['subtotal'], 2) }}</td>
                                <td class="px-4 py-3 text-right text-slate-500">${{ number_format($inv['tax_amount'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-black text-slate-900">${{ number_format($inv['total'], 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase {{ $badge }}">{{ $inv['display_status'] }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ $inv['view_url'] }}" target="_blank"
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-600 text-slate-700 hover:text-white text-[11px] font-bold inline-flex items-center gap-1">
                                        <i class="fas fa-eye text-[10px]"></i> View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div id="sales-empty-box" class="{{ count($invoices) === 0 ? '' : 'hidden' }} p-10 text-center space-y-2">
                <i class="fas fa-file-invoice-dollar text-3xl text-slate-300"></i>
                <p class="text-sm font-bold text-slate-700">No sales invoices found for the selected filters</p>
            </div>
        </div>
    </div>
</div>

<!-- Print Modal -->
<div id="salesPrintModal" class="hidden fixed inset-0 z-[130] flex items-center justify-center p-2 sm:p-5">
    <div class="fixed inset-0 bg-slate-900/65 backdrop-blur-sm" onclick="closeSalesPrintModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-6xl h-[90vh] flex flex-col overflow-hidden border border-slate-200 sales-fade-in">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50 shrink-0">
            <span class="text-xs font-black uppercase tracking-wider text-slate-800">Sales &amp; Receivables Print Report</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="printSalesIframe()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider inline-flex items-center gap-1.5 shadow-sm">
                    <i class="fas fa-print"></i> Print Report / Save PDF
                </button>
                <a id="sales-print-full-link" href="{{ route('admin.report.sales.print', $filters) }}" target="_blank" rel="noopener"
                    class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fas fa-external-link-alt text-[10px]"></i> Full Page
                </a>
                <button type="button" onclick="closeSalesPrintModal()"
                    class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        <div class="relative flex-1 bg-white overflow-hidden">
            <div id="sales-print-loading" class="absolute inset-0 bg-white flex flex-col items-center justify-center text-xs font-bold text-slate-500 z-10">
                <i class="fas fa-spinner fa-spin text-blue-600 text-xl mb-2"></i>
                Preparing Sales &amp; Receivables report...
            </div>
            <iframe id="sales-print-iframe" src="about:blank" class="w-full h-full border-0 bg-white"></iframe>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    const salesReportUrl = @json(route('admin.report.sales'));
    const defaultStartDate = @json(now()->startOfMonth()->format('Y-m-d'));
    const defaultEndDate = @json(now()->endOfMonth()->format('Y-m-d'));
    let activeSalesController = null;
    let salesSearchTimer = null;

    function escapeHtml(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function fmtNum(val, decimals = 2) {
        return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    }
    function getSalesParams() {
        return new URLSearchParams({
            search: document.getElementById('sales-search')?.value.trim() || '',
            client_id: document.getElementById('sales-client')?.value || '',
            status: document.getElementById('sales-status')?.value || '',
            start_date: document.getElementById('sales-start')?.value || defaultStartDate,
            end_date: document.getElementById('sales-end')?.value || defaultEndDate,
        });
    }

    async function loadSalesReportLive() {
        const skeleton = document.getElementById('sales-loading-skeleton');
        const results = document.getElementById('sales-results-container');
        if (activeSalesController) activeSalesController.abort();
        activeSalesController = new AbortController();

        results.classList.add('hidden');
        skeleton.classList.remove('hidden');
        const params = getSalesParams();

        try {
            window.history.replaceState({}, '', `${salesReportUrl}?${params.toString()}`);
            const res = await fetch(`${salesReportUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeSalesController.signal,
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || `Failed (${res.status})`);

            document.getElementById('kpi-sales-count').textContent = fmtNum(data.summary.total_invoices, 0);
            document.getElementById('kpi-sales-billed').textContent = '$' + fmtNum(data.summary.total_billed, 2);
            document.getElementById('kpi-sales-collected').textContent = '$' + fmtNum(data.summary.total_collected, 2);
            document.getElementById('kpi-sales-pending').textContent = '$' + fmtNum(data.summary.total_pending, 2);
            document.getElementById('kpi-sales-overdue').textContent = '$' + fmtNum(data.summary.overdue_amount, 2);
            document.getElementById('kpi-sales-overdue-sub').textContent = `${data.summary.overdue_count} invoice(s) past due`;

            document.getElementById('sales-export-btn').href = data.export_url;
            document.getElementById('sales-print-full-link').href = data.print_url;

            const tbody = document.getElementById('sales-tbody');
            const tableWrap = document.getElementById('sales-table-wrap');
            const emptyBox = document.getElementById('sales-empty-box');

            if (data.invoices && data.invoices.length > 0) {
                tbody.innerHTML = data.invoices.map(inv => {
                    const badge = inv.is_paid
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : (inv.is_overdue ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-700 border-amber-200');
                    return `
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-3 font-mono font-bold text-blue-700">${escapeHtml(inv.invoice_number)}</td>
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">${escapeHtml(inv.service_date)}</td>
                            <td class="px-4 py-3 whitespace-nowrap ${inv.is_overdue ? 'font-bold text-rose-600' : 'text-slate-600'}">${escapeHtml(inv.due_date)}</td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">${escapeHtml(inv.customer_name)}</div>
                                <div class="text-[11px] text-slate-400">${escapeHtml(inv.customer_company)}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-700">$${fmtNum(inv.subtotal, 2)}</td>
                            <td class="px-4 py-3 text-right text-slate-500">$${fmtNum(inv.tax_amount, 2)}</td>
                            <td class="px-4 py-3 text-right font-black text-slate-900">$${fmtNum(inv.total, 2)}</td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase ${badge}">${escapeHtml(inv.display_status)}</span></td>
                            <td class="px-4 py-3 text-right">
                                <a href="${escapeHtml(inv.view_url)}" target="_blank"
                                   class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-600 text-slate-700 hover:text-white text-[11px] font-bold inline-flex items-center gap-1">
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
            results.classList.remove('hidden', 'sales-fade-in');
            void results.offsetWidth;
            results.classList.add('sales-fade-in');
        } catch (err) {
            if (err.name === 'AbortError') return;
            skeleton.classList.add('hidden');
            results.classList.remove('hidden');
            alert('Failed to load sales report: ' + err.message);
        }
    }

    function openSalesPrintModal() {
        const modal = document.getElementById('salesPrintModal');
        const loading = document.getElementById('sales-print-loading');
        const iframe = document.getElementById('sales-print-iframe');
        const qs = getSalesParams().toString();
        const basePrint = @json(route('admin.report.sales.print'));
        document.getElementById('sales-print-full-link').href = `${basePrint}?${qs}`;
        modal.classList.remove('hidden');
        loading.classList.remove('hidden');
        iframe.onload = () => loading.classList.add('hidden');
        iframe.src = `${basePrint}?${qs}&embedded=1`;
    }
    function closeSalesPrintModal() {
        document.getElementById('salesPrintModal')?.classList.add('hidden');
        const iframe = document.getElementById('sales-print-iframe');
        if (iframe) iframe.src = 'about:blank';
    }
    function printSalesIframe() {
        const iframe = document.getElementById('sales-print-iframe');
        if (iframe && iframe.contentWindow) { iframe.contentWindow.focus(); iframe.contentWindow.print(); }
    }

    (function () {
        document.getElementById('sales-search')?.addEventListener('input', () => {
            clearTimeout(salesSearchTimer);
            salesSearchTimer = setTimeout(loadSalesReportLive, 300);
        });
        ['sales-status', 'sales-start', 'sales-end'].forEach(id => {
            document.getElementById(id)?.addEventListener('change', loadSalesReportLive);
        });
        if (window.jQuery && jQuery.fn.select2) {
            jQuery('#sales-client').select2({ width: '100%' }).on('change', loadSalesReportLive);
        } else {
            document.getElementById('sales-client')?.addEventListener('change', loadSalesReportLive);
        }
        document.getElementById('sales-reset-btn')?.addEventListener('click', () => {
            document.getElementById('sales-search').value = '';
            document.getElementById('sales-status').value = '';
            document.getElementById('sales-start').value = defaultStartDate;
            document.getElementById('sales-end').value = defaultEndDate;
            if (window.jQuery && jQuery.fn.select2) {
                jQuery('#sales-client').val('').trigger('change.select2');
            } else {
                document.getElementById('sales-client').value = '';
            }
            loadSalesReportLive();
        });
    })();
</script>
@endsection
