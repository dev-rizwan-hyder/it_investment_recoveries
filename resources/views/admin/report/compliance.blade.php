@extends('layouts.admin')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .comp-report-page .select2-container { width: 100% !important; }
    .comp-report-page .select2-container--default .select2-selection--single {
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
    .comp-report-page .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px !important; right: 6px !important; }
    @keyframes compFadeUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .comp-fade-in { animation: compFadeUp 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
</style>

<div class="comp-report-page w-full px-3 sm:px-5 py-4 space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-black text-slate-900 tracking-tight">NIST Data Destruction &amp; E-Waste Compliance Report</h1>
                <p class="text-xs text-slate-500 font-medium mt-0.5">
                    Audit-ready record of wiped/shredded serial numbers (NIST 800-88) and Universal Waste / E-Waste weights by client.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="openCompPrintModal()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
                    <i class="fas fa-certificate"></i> Print Compliance Certificate
                </button>
                <a id="comp-export-btn" href="{{ route('admin.report.compliance.export', $filters) }}"
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
                    <i class="fas fa-file-csv"></i> Export CSV
                </a>
            </div>
        </div>

        <form class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end pt-3 border-t border-slate-100">
            <div class="lg:col-span-3 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Search Serial / Barcode / Item</label>
                <input type="text" id="comp-search" value="{{ $filters['search'] }}" placeholder="Serial #, barcode, pallet..."
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-3 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Client / Vendor</label>
                <select id="comp-client">
                    <option value="">All Clients</option>
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}" {{ (string) $filters['client_id'] === (string) $c->id ? 'selected' : '' }}>
                            {{ $c->name }}{{ $c->company ? ' (' . $c->company . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Compliance Stream</label>
                <select id="comp-stream" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                    <option value="all" {{ $filters['stream'] === 'all' ? 'selected' : '' }}>All (NIST + E-Waste)</option>
                    <option value="nist" {{ $filters['stream'] === 'nist' ? 'selected' : '' }}>NIST / Data Destruction</option>
                    <option value="ewaste" {{ $filters['stream'] === 'ewaste' ? 'selected' : '' }}>Universal Waste / E-Waste</option>
                </select>
            </div>

            <div class="lg:col-span-1.5 sm:col-span-1 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">From</label>
                <input type="date" id="comp-start" value="{{ $filters['start_date'] }}"
                    class="w-full h-10 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-1.5 sm:col-span-1 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">To</label>
                <input type="date" id="comp-end" value="{{ $filters['end_date'] }}"
                    class="w-full h-10 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-1">
                <button type="button" id="comp-reset-btn"
                    class="w-full h-10 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                    Reset
                </button>
            </div>
        </form>
    </div>

    <div id="comp-loading-skeleton" class="hidden space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @for($s = 0; $s < 4; $s++)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 animate-pulse space-y-2">
                    <div class="h-3 w-20 bg-slate-200 rounded"></div>
                    <div class="h-7 w-24 bg-slate-200 rounded"></div>
                </div>
            @endfor
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 h-44 animate-pulse"></div>
    </div>

    <div id="comp-results-container" class="comp-fade-in space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Compliance Records</p>
                <p id="kpi-comp-total" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($summary['total_items']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-rose-200 bg-rose-50/30 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-rose-700">NIST Data Destruction</p>
                <p id="kpi-comp-nist" class="text-2xl font-black text-rose-700 mt-1">{{ number_format($summary['nist_qty']) }} <span class="text-xs font-bold">units</span></p>
                <p class="text-[11px] text-slate-500 font-medium mt-0.5"><span id="kpi-comp-nist-rows">{{ $summary['nist_count'] }}</span> line(s)</p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200 bg-emerald-50/30 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">E-Waste Recycled</p>
                <p id="kpi-comp-ewaste" class="text-2xl font-black text-emerald-700 mt-1">{{ number_format($summary['ewaste_weight'], 2) }} <span class="text-xs font-bold">lbs</span></p>
                <p class="text-[11px] text-slate-500 font-medium mt-0.5"><span id="kpi-comp-ewaste-rows">{{ $summary['ewaste_count'] }}</span> line(s)</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Processed Weight</p>
                <p id="kpi-comp-weight" class="text-2xl font-black text-blue-700 mt-1">{{ number_format($summary['total_weight'], 2) }} <span class="text-xs font-bold">lbs</span></p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div id="comp-table-wrap" class="{{ count($records) > 0 ? '' : 'hidden' }} overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">#</th>
                            <th class="px-4 py-3">Stream</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Client / Vendor</th>
                            <th class="px-4 py-3">Pallet</th>
                            <th class="px-4 py-3">Item / Category</th>
                            <th class="px-4 py-3">Serial / Barcode</th>
                            <th class="px-4 py-3 text-right">Qty</th>
                            <th class="px-4 py-3 text-right">Weight (lbs)</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody id="comp-tbody" class="divide-y divide-slate-100">
                        @foreach($records as $i => $rec)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-4 py-3 font-bold text-slate-400">{{ $i + 1 }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold whitespace-nowrap {{ $rec['is_nist'] ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
                                        {{ $rec['stream'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $rec['date'] }}</td>
                                <td class="px-4 py-3 font-bold text-slate-800">{{ $rec['client_name'] }}</td>
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-700">{{ $rec['pallet_number'] }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $rec['name'] }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $rec['category'] }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px] font-semibold text-slate-700">{{ $rec['serial_barcode'] }}</td>
                                <td class="px-4 py-3 text-right font-black text-slate-900">{{ $rec['quantity'] }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-700">{{ number_format($rec['weight'], 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">{{ $rec['status'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div id="comp-empty-box" class="{{ count($records) === 0 ? '' : 'hidden' }} p-10 text-center space-y-2">
                <i class="fas fa-shield-alt text-3xl text-slate-300"></i>
                <p class="text-sm font-bold text-slate-700">No NIST destruction or E-Waste records found for these filters</p>
            </div>
        </div>
    </div>
</div>

<!-- Print Certificate Modal -->
<div id="compPrintModal" class="hidden fixed inset-0 z-[130] flex items-center justify-center p-2 sm:p-5">
    <div class="fixed inset-0 bg-slate-900/65 backdrop-blur-sm" onclick="closeCompPrintModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-6xl h-[90vh] flex flex-col overflow-hidden border border-slate-200 comp-fade-in">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50 shrink-0">
            <span class="text-xs font-black uppercase tracking-wider text-slate-800">NIST &amp; E-Waste Compliance Certificate</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="printCompIframe()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider inline-flex items-center gap-1.5 shadow-sm">
                    <i class="fas fa-print"></i> Print Certificate / Save PDF
                </button>
                <a id="comp-print-full-link" href="{{ route('admin.report.compliance.print', $filters) }}" target="_blank" rel="noopener"
                    class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fas fa-external-link-alt text-[10px]"></i> Full Page
                </a>
                <button type="button" onclick="closeCompPrintModal()"
                    class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        <div class="relative flex-1 bg-white overflow-hidden">
            <div id="comp-print-loading" class="absolute inset-0 bg-white flex flex-col items-center justify-center text-xs font-bold text-slate-500 z-10">
                <i class="fas fa-spinner fa-spin text-blue-600 text-xl mb-2"></i>
                Generating Compliance Certificate...
            </div>
            <iframe id="comp-print-iframe" src="about:blank" class="w-full h-full border-0 bg-white"></iframe>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    const compReportUrl = @json(route('admin.report.compliance'));
    const defaultStartDate = @json(now()->startOfMonth()->format('Y-m-d'));
    const defaultEndDate = @json(now()->endOfMonth()->format('Y-m-d'));
    let activeCompController = null;
    let compSearchTimer = null;

    function escapeHtml(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function fmtNum(val, decimals = 0) {
        return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    }
    function getCompParams() {
        return new URLSearchParams({
            search: document.getElementById('comp-search')?.value.trim() || '',
            client_id: document.getElementById('comp-client')?.value || '',
            stream: document.getElementById('comp-stream')?.value || 'all',
            start_date: document.getElementById('comp-start')?.value || defaultStartDate,
            end_date: document.getElementById('comp-end')?.value || defaultEndDate,
        });
    }

    async function loadCompReportLive() {
        const skeleton = document.getElementById('comp-loading-skeleton');
        const results = document.getElementById('comp-results-container');
        if (activeCompController) activeCompController.abort();
        activeCompController = new AbortController();

        results.classList.add('hidden');
        skeleton.classList.remove('hidden');
        const params = getCompParams();

        try {
            window.history.replaceState({}, '', `${compReportUrl}?${params.toString()}`);
            const res = await fetch(`${compReportUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeCompController.signal,
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || `Failed (${res.status})`);

            document.getElementById('kpi-comp-total').textContent = fmtNum(data.summary.total_items, 0);
            document.getElementById('kpi-comp-nist').innerHTML = `${fmtNum(data.summary.nist_qty, 0)} <span class="text-xs font-bold">units</span>`;
            document.getElementById('kpi-comp-nist-rows').textContent = fmtNum(data.summary.nist_count, 0);
            document.getElementById('kpi-comp-ewaste').innerHTML = `${fmtNum(data.summary.ewaste_weight, 2)} <span class="text-xs font-bold">lbs</span>`;
            document.getElementById('kpi-comp-ewaste-rows').textContent = fmtNum(data.summary.ewaste_count, 0);
            document.getElementById('kpi-comp-weight').innerHTML = `${fmtNum(data.summary.total_weight, 2)} <span class="text-xs font-bold">lbs</span>`;

            document.getElementById('comp-export-btn').href = data.export_url;
            document.getElementById('comp-print-full-link').href = data.print_url;

            const tbody = document.getElementById('comp-tbody');
            const tableWrap = document.getElementById('comp-table-wrap');
            const emptyBox = document.getElementById('comp-empty-box');

            if (data.records && data.records.length > 0) {
                tbody.innerHTML = data.records.map((rec, i) => `
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="px-4 py-3 font-bold text-slate-400">${i + 1}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold whitespace-nowrap ${rec.is_nist ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'}">${escapeHtml(rec.stream)}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-600 whitespace-nowrap">${escapeHtml(rec.date)}</td>
                        <td class="px-4 py-3 font-bold text-slate-800">${escapeHtml(rec.client_name)}</td>
                        <td class="px-4 py-3 font-mono text-[11px] text-slate-700">${escapeHtml(rec.pallet_number)}</td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-900">${escapeHtml(rec.name)}</div>
                            <div class="text-[10px] text-slate-400">${escapeHtml(rec.category)}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-[11px] font-semibold text-slate-700">${escapeHtml(rec.serial_barcode)}</td>
                        <td class="px-4 py-3 text-right font-black text-slate-900">${rec.quantity}</td>
                        <td class="px-4 py-3 text-right font-semibold text-slate-700">${fmtNum(rec.weight, 2)}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">${escapeHtml(rec.status)}</span></td>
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
            results.classList.remove('hidden', 'comp-fade-in');
            void results.offsetWidth;
            results.classList.add('comp-fade-in');
        } catch (err) {
            if (err.name === 'AbortError') return;
            skeleton.classList.add('hidden');
            results.classList.remove('hidden');
            alert('Failed to load compliance report: ' + err.message);
        }
    }

    function openCompPrintModal() {
        const modal = document.getElementById('compPrintModal');
        const loading = document.getElementById('comp-print-loading');
        const iframe = document.getElementById('comp-print-iframe');
        const qs = getCompParams().toString();
        const basePrint = @json(route('admin.report.compliance.print'));
        document.getElementById('comp-print-full-link').href = `${basePrint}?${qs}`;
        modal.classList.remove('hidden');
        loading.classList.remove('hidden');
        iframe.onload = () => loading.classList.add('hidden');
        iframe.src = `${basePrint}?${qs}&embedded=1`;
    }
    function closeCompPrintModal() {
        document.getElementById('compPrintModal')?.classList.add('hidden');
        const iframe = document.getElementById('comp-print-iframe');
        if (iframe) iframe.src = 'about:blank';
    }
    function printCompIframe() {
        const iframe = document.getElementById('comp-print-iframe');
        if (iframe && iframe.contentWindow) { iframe.contentWindow.focus(); iframe.contentWindow.print(); }
    }

    (function () {
        document.getElementById('comp-search')?.addEventListener('input', () => {
            clearTimeout(compSearchTimer);
            compSearchTimer = setTimeout(loadCompReportLive, 300);
        });
        ['comp-stream', 'comp-start', 'comp-end'].forEach(id => {
            document.getElementById(id)?.addEventListener('change', loadCompReportLive);
        });
        if (window.jQuery && jQuery.fn.select2) {
            jQuery('#comp-client').select2({ width: '100%' }).on('change', loadCompReportLive);
        } else {
            document.getElementById('comp-client')?.addEventListener('change', loadCompReportLive);
        }
        document.getElementById('comp-reset-btn')?.addEventListener('click', () => {
            document.getElementById('comp-search').value = '';
            document.getElementById('comp-stream').value = 'all';
            document.getElementById('comp-start').value = defaultStartDate;
            document.getElementById('comp-end').value = defaultEndDate;
            if (window.jQuery && jQuery.fn.select2) {
                jQuery('#comp-client').val('').trigger('change.select2');
            } else {
                document.getElementById('comp-client').value = '';
            }
            loadCompReportLive();
        });
    })();
</script>
@endsection
