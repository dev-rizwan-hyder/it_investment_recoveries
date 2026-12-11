@extends('layouts.admin')

@section('content')
<style>
    @keyframes pnlFadeUp {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .pnl-fade-in { animation: pnlFadeUp 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
</style>

<div class="w-full px-3 sm:px-5 py-4 space-y-5">
    <!-- Top Header & Period Controls -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-black text-slate-900 tracking-tight">Profit &amp; Loss (Income Statement)</h1>
                <p class="text-xs text-slate-500 font-medium mt-0.5">
                    Real-time revenue (Sales Invoices, Store Orders, eBay Sales) vs expenses (Operating Expenses &amp; HR Payroll).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="openPnlPrintModal()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <i class="fas fa-print"></i> Print Statement
                </button>
                <a id="pnl-export-btn"
                   href="{{ route('admin.report.profit-loss.export', $filters) }}"
                   class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <i class="fas fa-file-csv"></i> Export CSV
                </a>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-end justify-between gap-3">
            <!-- Quick Period Presets -->
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" onclick="setPnlPreset('this_month')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-xs font-bold transition-colors">This Month</button>
                <button type="button" onclick="setPnlPreset('last_month')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-xs font-bold transition-colors">Last Month</button>
                <button type="button" onclick="setPnlPreset('this_quarter')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-xs font-bold transition-colors">This Quarter</button>
                <button type="button" onclick="setPnlPreset('this_year')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-xs font-bold transition-colors">This Year</button>
            </div>

            <!-- Date Pickers -->
            <div class="flex flex-wrap items-end gap-2.5">
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">From Date</label>
                    <input type="date" id="pnl-start" value="{{ $filters['start_date'] }}"
                        class="h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                </div>
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">To Date</label>
                    <input type="date" id="pnl-end" value="{{ $filters['end_date'] }}"
                        class="h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                </div>
                <button type="button" onclick="loadPnlLive()"
                    class="h-10 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                    Apply
                </button>
            </div>
        </div>
    </div>

    <!-- Skeleton Loader -->
    <div id="pnl-loading-skeleton" class="hidden space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @for($s = 0; $s < 4; $s++)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 animate-pulse space-y-2">
                    <div class="h-3 w-24 bg-slate-200 rounded"></div>
                    <div class="h-7 w-28 bg-slate-200 rounded"></div>
                </div>
            @endfor
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 h-52 animate-pulse"></div>
            <div class="bg-white rounded-2xl border border-slate-200 p-6 h-52 animate-pulse"></div>
        </div>
    </div>

    <!-- Live P&L Content -->
    <div id="pnl-results-container" class="pnl-fade-in space-y-5">
        <!-- 4 KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Revenue</p>
                <p id="kpi-pnl-revenue" class="text-2xl font-black text-blue-700 mt-1">${{ number_format($summary['total_revenue'], 2) }}</p>
                <p class="text-[11px] text-slate-400 font-medium mt-0.5">Invoices + Store + eBay</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Expenses</p>
                <p id="kpi-pnl-expenses" class="text-2xl font-black text-rose-600 mt-1">${{ number_format($summary['total_expenses'], 2) }}</p>
                <p class="text-[11px] text-slate-400 font-medium mt-0.5">
                    Ops: $<span id="kpi-pnl-ops">{{ number_format($summary['operating_expenses'], 2) }}</span> &bull;
                    Payroll: $<span id="kpi-pnl-payroll">{{ number_format($summary['payroll_expenses'], 2) }}</span>
                </p>
            </div>

            <div id="kpi-net-card" class="rounded-2xl border shadow-sm p-4 {{ $summary['is_profit'] ? 'bg-emerald-50/60 border-emerald-200' : 'bg-rose-50/60 border-rose-200' }}">
                <p id="kpi-net-label" class="text-[10px] font-black uppercase tracking-wider {{ $summary['is_profit'] ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $summary['is_profit'] ? 'Net Profit' : 'Net Loss' }}
                </p>
                <p id="kpi-pnl-net" class="text-2xl font-black mt-1 {{ $summary['is_profit'] ? 'text-emerald-700' : 'text-rose-700' }}">
                    ${{ number_format($summary['net_profit'], 2) }}
                </p>
                <p class="text-[11px] text-slate-500 font-medium mt-0.5">Revenue minus Expenses</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Net Profit Margin</p>
                <p id="kpi-pnl-margin" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($summary['profit_margin'], 2) }}%</p>
                <p class="text-[11px] text-slate-400 font-medium mt-0.5">Net Profit / Total Revenue</p>
            </div>
        </div>

        <!-- Side-by-Side Income Statement -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Revenue Breakdown -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                        <span class="text-xs font-black uppercase tracking-wider">Revenue Breakdown</span>
                        <span class="text-[11px] text-blue-300 font-bold" id="pnl-rev-period">{{ $filters['start_date'] }} – {{ $filters['end_date'] }}</span>
                    </div>
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Revenue Stream</th>
                                <th class="px-5 py-3 text-right">Records</th>
                                <th class="px-5 py-3 text-right">Amount ($)</th>
                            </tr>
                        </thead>
                        <tbody id="pnl-rev-tbody" class="divide-y divide-slate-100">
                            @foreach($revenues as $rev)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 font-bold text-slate-800">{{ $rev['label'] }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-slate-500">{{ number_format($rev['count']) }}</td>
                                    <td class="px-5 py-3 text-right font-black text-blue-700">${{ number_format($rev['amount'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-5 py-3.5 bg-blue-50 border-t border-blue-200 flex items-center justify-between text-xs font-black">
                    <span class="text-blue-900 uppercase">Total Revenue</span>
                    <span id="pnl-rev-total" class="text-base text-blue-700">${{ number_format($summary['total_revenue'], 2) }}</span>
                </div>
            </div>

            <!-- Expenses Breakdown -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                        <span class="text-xs font-black uppercase tracking-wider">Expenses &amp; Payroll Breakdown</span>
                        <span class="text-[11px] text-rose-300 font-bold" id="pnl-exp-period">{{ $filters['start_date'] }} – {{ $filters['end_date'] }}</span>
                    </div>
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Expense Category</th>
                                <th class="px-5 py-3 text-right">Entries</th>
                                <th class="px-5 py-3 text-right">Amount ($)</th>
                            </tr>
                        </thead>
                        <tbody id="pnl-exp-tbody" class="divide-y divide-slate-100">
                            @foreach($expenses as $exp)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 font-bold text-slate-800">{{ $exp['label'] }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-slate-500">{{ number_format($exp['count']) }}</td>
                                    <td class="px-5 py-3 text-right font-black text-rose-600">${{ number_format($exp['amount'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-5 py-3.5 bg-rose-50 border-t border-rose-200 flex items-center justify-between text-xs font-black">
                    <span class="text-rose-900 uppercase">Total Expenses</span>
                    <span id="pnl-exp-total" class="text-base text-rose-700">${{ number_format($summary['total_expenses'], 2) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- P&L Print Modal -->
<div id="pnlPrintModal" class="hidden fixed inset-0 z-[130] flex items-center justify-center p-2 sm:p-5">
    <div class="fixed inset-0 bg-slate-900/65 backdrop-blur-sm" onclick="closePnlPrintModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-5xl h-[90vh] flex flex-col overflow-hidden border border-slate-200 pnl-fade-in">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50 shrink-0">
            <span class="text-xs font-black uppercase tracking-wider text-slate-800">Profit &amp; Loss Print Statement</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="printPnlIframe()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider inline-flex items-center gap-1.5 shadow-sm">
                    <i class="fas fa-print"></i> Print Statement / Save PDF
                </button>
                <a id="pnl-print-full-link" href="{{ route('admin.report.profit-loss.print', $filters) }}" target="_blank" rel="noopener"
                    class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fas fa-external-link-alt text-[10px]"></i> Full Page
                </a>
                <button type="button" onclick="closePnlPrintModal()"
                    class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        <div class="relative flex-1 bg-white overflow-hidden">
            <div id="pnl-print-loading" class="absolute inset-0 bg-white flex flex-col items-center justify-center text-xs font-bold text-slate-500 z-10">
                <i class="fas fa-spinner fa-spin text-blue-600 text-xl mb-2"></i>
                Preparing Profit &amp; Loss statement...
            </div>
            <iframe id="pnl-print-iframe" src="about:blank" class="w-full h-full border-0 bg-white"></iframe>
        </div>
    </div>
</div>

<script>
    const pnlReportUrl = @json(route('admin.report.profit-loss'));
    let activePnlController = null;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function fmtNum(val, decimals = 2) {
        return Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });
    }

    function isoDate(d) {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }

    function setPnlPreset(preset) {
        const now = new Date();
        let start, end;
        if (preset === 'this_month') {
            start = new Date(now.getFullYear(), now.getMonth(), 1);
            end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
        } else if (preset === 'last_month') {
            start = new Date(now.getFullYear(), now.getMonth() - 1, 1);
            end = new Date(now.getFullYear(), now.getMonth(), 0);
        } else if (preset === 'this_quarter') {
            const q = Math.floor(now.getMonth() / 3);
            start = new Date(now.getFullYear(), q * 3, 1);
            end = new Date(now.getFullYear(), q * 3 + 3, 0);
        } else {
            start = new Date(now.getFullYear(), 0, 1);
            end = new Date(now.getFullYear(), 11, 31);
        }
        document.getElementById('pnl-start').value = isoDate(start);
        document.getElementById('pnl-end').value = isoDate(end);
        loadPnlLive();
    }

    async function loadPnlLive() {
        const startDate = document.getElementById('pnl-start')?.value || '';
        const endDate = document.getElementById('pnl-end')?.value || '';
        const skeleton = document.getElementById('pnl-loading-skeleton');
        const results = document.getElementById('pnl-results-container');

        if (activePnlController) activePnlController.abort();
        activePnlController = new AbortController();

        results.classList.add('hidden');
        skeleton.classList.remove('hidden');

        const params = new URLSearchParams({ start_date: startDate, end_date: endDate });

        try {
            window.history.replaceState({}, '', `${pnlReportUrl}?${params.toString()}`);

            const res = await fetch(`${pnlReportUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: activePnlController.signal,
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || `Failed (${res.status})`);

            document.getElementById('kpi-pnl-revenue').textContent = '$' + fmtNum(data.summary.total_revenue, 2);
            document.getElementById('kpi-pnl-expenses').textContent = '$' + fmtNum(data.summary.total_expenses, 2);
            document.getElementById('kpi-pnl-ops').textContent = fmtNum(data.summary.operating_expenses, 2);
            document.getElementById('kpi-pnl-payroll').textContent = fmtNum(data.summary.payroll_expenses, 2);
            document.getElementById('kpi-pnl-net').textContent = '$' + fmtNum(data.summary.net_profit, 2);
            document.getElementById('kpi-pnl-margin').textContent = fmtNum(data.summary.profit_margin, 2) + '%';

            const netCard = document.getElementById('kpi-net-card');
            const netLabel = document.getElementById('kpi-net-label');
            const netVal = document.getElementById('kpi-pnl-net');
            if (data.summary.is_profit) {
                netCard.className = 'rounded-2xl border shadow-sm p-4 bg-emerald-50/60 border-emerald-200';
                netLabel.className = 'text-[10px] font-black uppercase tracking-wider text-emerald-700';
                netLabel.textContent = 'Net Profit';
                netVal.className = 'text-2xl font-black mt-1 text-emerald-700';
            } else {
                netCard.className = 'rounded-2xl border shadow-sm p-4 bg-rose-50/60 border-rose-200';
                netLabel.className = 'text-[10px] font-black uppercase tracking-wider text-rose-700';
                netLabel.textContent = 'Net Loss';
                netVal.className = 'text-2xl font-black mt-1 text-rose-700';
            }

            document.getElementById('pnl-rev-period').textContent = `${data.filters.start_date} – ${data.filters.end_date}`;
            document.getElementById('pnl-exp-period').textContent = `${data.filters.start_date} – ${data.filters.end_date}`;
            document.getElementById('pnl-rev-total').textContent = '$' + fmtNum(data.summary.total_revenue, 2);
            document.getElementById('pnl-exp-total').textContent = '$' + fmtNum(data.summary.total_expenses, 2);
            document.getElementById('pnl-export-btn').href = data.export_url;
            document.getElementById('pnl-print-full-link').href = data.print_url;

            document.getElementById('pnl-rev-tbody').innerHTML = data.revenues.map(r => `
                <tr class="hover:bg-slate-50">
                    <td class="px-5 py-3 font-bold text-slate-800">${escapeHtml(r.label)}</td>
                    <td class="px-5 py-3 text-right font-semibold text-slate-500">${fmtNum(r.count, 0)}</td>
                    <td class="px-5 py-3 text-right font-black text-blue-700">$${fmtNum(r.amount, 2)}</td>
                </tr>
            `).join('');

            document.getElementById('pnl-exp-tbody').innerHTML = data.expenses.map(e => `
                <tr class="hover:bg-slate-50">
                    <td class="px-5 py-3 font-bold text-slate-800">${escapeHtml(e.label)}</td>
                    <td class="px-5 py-3 text-right font-semibold text-slate-500">${fmtNum(e.count, 0)}</td>
                    <td class="px-5 py-3 text-right font-black text-rose-600">$${fmtNum(e.amount, 2)}</td>
                </tr>
            `).join('');

            skeleton.classList.add('hidden');
            results.classList.remove('hidden', 'pnl-fade-in');
            void results.offsetWidth;
            results.classList.add('pnl-fade-in');
        } catch (err) {
            if (err.name === 'AbortError') return;
            skeleton.classList.add('hidden');
            results.classList.remove('hidden');
            alert('Failed to load Profit & Loss report: ' + err.message);
        }
    }

    function openPnlPrintModal() {
        const modal = document.getElementById('pnlPrintModal');
        const loading = document.getElementById('pnl-print-loading');
        const iframe = document.getElementById('pnl-print-iframe');
        const qs = new URLSearchParams({
            start_date: document.getElementById('pnl-start')?.value || '',
            end_date: document.getElementById('pnl-end')?.value || '',
        }).toString();
        const basePrint = @json(route('admin.report.profit-loss.print'));

        document.getElementById('pnl-print-full-link').href = `${basePrint}?${qs}`;
        modal.classList.remove('hidden');
        loading.classList.remove('hidden');
        iframe.onload = () => loading.classList.add('hidden');
        iframe.src = `${basePrint}?${qs}&embedded=1`;
    }

    function closePnlPrintModal() {
        document.getElementById('pnlPrintModal')?.classList.add('hidden');
        const iframe = document.getElementById('pnl-print-iframe');
        if (iframe) iframe.src = 'about:blank';
    }

    function printPnlIframe() {
        const iframe = document.getElementById('pnl-print-iframe');
        if (iframe && iframe.contentWindow) {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }
    }
</script>
@endsection
