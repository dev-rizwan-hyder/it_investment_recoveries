@extends('layouts.admin')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .emp-report-page .select2-container { width: 100% !important; }
    .emp-report-page .select2-container--default .select2-selection--single {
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
    .emp-report-page .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px !important;
        right: 6px !important;
    }
    @keyframes empFadeUp {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .emp-fade-in { animation: empFadeUp 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
</style>

<div class="emp-report-page w-full px-3 sm:px-5 py-4 space-y-5">
    <!-- Header & Live Filters -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-black text-slate-900 tracking-tight">Employee Performance &amp; Attendance Report</h1>
                <p class="text-xs text-slate-500 font-medium mt-0.5">
                    Live employee report showing attendance days, hours worked, remaining leaves, and payroll summary.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="openEmpPrintModal()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <a id="emp-export-btn"
                   href="{{ route('admin.report.employees.export', $filters) }}"
                   class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <i class="fas fa-file-csv"></i> Export CSV
                </a>
            </div>
        </div>

        <form id="emp-filter-form" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end pt-3 border-t border-slate-100">
            <div class="lg:col-span-3 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Search Name / Code</label>
                <input type="text" id="emp-search" value="{{ $filters['search'] }}" placeholder="Search employee..."
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-3 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Employee</label>
                <select id="emp-employee">
                    <option value="">All Employees</option>
                    @foreach($allEmployees as $e)
                        <option value="{{ $e->id }}" {{ (string) $filters['employee_id'] === (string) $e->id ? 'selected' : '' }}>
                            {{ $e->name }} ({{ $e->employee_id ?: 'EMP-' . $e->id }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Department</label>
                <select id="emp-department">
                    <option value="">All Departments</option>
                    @foreach($departments as $d)
                        <option value="{{ $d->id }}" {{ (string) $filters['department_id'] === (string) $d->id ? 'selected' : '' }}>
                            {{ $d->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-1.5 sm:col-span-1 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">From</label>
                <input type="date" id="emp-start" value="{{ $filters['start_date'] }}"
                    class="w-full h-10 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-1.5 sm:col-span-1 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">To</label>
                <input type="date" id="emp-end" value="{{ $filters['end_date'] }}"
                    class="w-full h-10 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
            </div>

            <div class="lg:col-span-1">
                <button type="button" id="emp-reset-btn"
                    class="w-full h-10 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                    Reset
                </button>
            </div>
        </form>
    </div>

    <!-- Skeleton Loader -->
    <div id="emp-loading-skeleton" class="hidden space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @for($s = 0; $s < 5; $s++)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 animate-pulse space-y-2">
                    <div class="h-3 w-20 bg-slate-200 rounded"></div>
                    <div class="h-7 w-16 bg-slate-200 rounded"></div>
                </div>
            @endfor
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 animate-pulse space-y-3">
            <div class="h-10 bg-slate-100 rounded-xl"></div>
            <div class="h-10 bg-slate-100 rounded-xl"></div>
        </div>
    </div>

    <!-- Results -->
    <div id="emp-results-container" class="emp-fade-in space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Employees</p>
                <p id="kpi-emp-total" class="text-2xl font-black text-slate-900 mt-1">{{ number_format($summary['total_employees']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Active Staff</p>
                <p id="kpi-emp-active" class="text-2xl font-black text-emerald-600 mt-1">{{ number_format($summary['active_employees']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Present Days</p>
                <p id="kpi-emp-present" class="text-2xl font-black text-blue-700 mt-1">{{ number_format($summary['total_present_days']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Hours Worked</p>
                <p id="kpi-emp-hours" class="text-2xl font-black text-indigo-600 mt-1">{{ number_format($summary['total_hours_worked'], 2) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Net Payroll</p>
                <p id="kpi-emp-payroll" class="text-2xl font-black text-emerald-700 mt-1">${{ number_format($summary['total_net_payroll'], 2) }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div id="emp-table-wrap" class="{{ count($rows) > 0 ? '' : 'hidden' }} overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">#</th>
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3">Department</th>
                            <th class="px-4 py-3">Contact</th>
                            <th class="px-4 py-3 text-right">Present</th>
                            <th class="px-4 py-3 text-right">Absent</th>
                            <th class="px-4 py-3 text-right">Hours Worked</th>
                            <th class="px-4 py-3 text-right">Leaves Left</th>
                            <th class="px-4 py-3 text-right">Net Payroll</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Profile</th>
                        </tr>
                    </thead>
                    <tbody id="emp-tbody" class="divide-y divide-slate-100">
                        @foreach($rows as $i => $row)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-4 py-3 font-bold text-slate-400">{{ $i + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $row['name'] }}</div>
                                    <div class="text-[10px] font-mono text-slate-500">{{ $row['employee_code'] }}</div>
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-700">{{ $row['department'] }}</td>
                                <td class="px-4 py-3 text-[11px] text-slate-600">
                                    <div>{{ $row['email'] }}</div>
                                    <div class="text-slate-400">{{ $row['phone'] }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-emerald-700">{{ $row['present_days'] }}</td>
                                <td class="px-4 py-3 text-right font-bold text-rose-600">{{ $row['absent_days'] }}</td>
                                <td class="px-4 py-3 text-right font-black text-blue-700">{{ number_format($row['hours_worked'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-700">{{ $row['remaining_leaves'] }}</td>
                                <td class="px-4 py-3 text-right font-black text-emerald-700">${{ number_format($row['net_payroll'], 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase {{ $row['is_active'] ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                        {{ $row['status'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ $row['profile_url'] }}" target="_blank"
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-600 text-slate-700 hover:text-white text-[11px] font-bold transition-colors inline-flex items-center gap-1">
                                        <i class="fas fa-user text-[10px]"></i> Report
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div id="emp-empty-box" class="{{ count($rows) === 0 ? '' : 'hidden' }} p-10 text-center space-y-2">
                <i class="fas fa-users text-3xl text-slate-300"></i>
                <p class="text-sm font-bold text-slate-700">No employees found matching your filters</p>
            </div>
        </div>
    </div>
</div>

<!-- Print Modal -->
<div id="empPrintModal" class="hidden fixed inset-0 z-[130] flex items-center justify-center p-2 sm:p-5">
    <div class="fixed inset-0 bg-slate-900/65 backdrop-blur-sm" onclick="closeEmpPrintModal()"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-6xl h-[90vh] flex flex-col overflow-hidden border border-slate-200 emp-fade-in">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50 shrink-0">
            <span class="text-xs font-black uppercase tracking-wider text-slate-800">Employee Performance &amp; Attendance Print Report</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="printEmpIframe()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider inline-flex items-center gap-1.5 shadow-sm">
                    <i class="fas fa-print"></i> Print Report / Save PDF
                </button>
                <a id="emp-print-full-link" href="{{ route('admin.report.employees.print', $filters) }}" target="_blank" rel="noopener"
                    class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5">
                    <i class="fas fa-external-link-alt text-[10px]"></i> Full Page
                </a>
                <button type="button" onclick="closeEmpPrintModal()"
                    class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        <div class="relative flex-1 bg-white overflow-hidden">
            <div id="emp-print-loading" class="absolute inset-0 bg-white flex flex-col items-center justify-center text-xs font-bold text-slate-500 z-10">
                <i class="fas fa-spinner fa-spin text-blue-600 text-xl mb-2"></i>
                Preparing printable employee report...
            </div>
            <iframe id="emp-print-iframe" src="about:blank" class="w-full h-full border-0 bg-white"></iframe>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    const empReportUrl = @json(route('admin.report.employees'));
    const defaultStartDate = @json(now()->startOfMonth()->format('Y-m-d'));
    const defaultEndDate = @json(now()->endOfMonth()->format('Y-m-d'));
    let activeEmpController = null;
    let empSearchTimer = null;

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

    function getEmpParams() {
        return new URLSearchParams({
            search: document.getElementById('emp-search')?.value.trim() || '',
            employee_id: document.getElementById('emp-employee')?.value || '',
            department_id: document.getElementById('emp-department')?.value || '',
            start_date: document.getElementById('emp-start')?.value || defaultStartDate,
            end_date: document.getElementById('emp-end')?.value || defaultEndDate,
        });
    }

    async function loadEmpReportLive() {
        const skeleton = document.getElementById('emp-loading-skeleton');
        const results = document.getElementById('emp-results-container');

        if (activeEmpController) activeEmpController.abort();
        activeEmpController = new AbortController();

        results.classList.add('hidden');
        skeleton.classList.remove('hidden');

        const params = getEmpParams();

        try {
            window.history.replaceState({}, '', `${empReportUrl}?${params.toString()}`);

            const res = await fetch(`${empReportUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeEmpController.signal,
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || `Failed (${res.status})`);

            document.getElementById('kpi-emp-total').textContent = fmtNum(data.summary.total_employees, 0);
            document.getElementById('kpi-emp-active').textContent = fmtNum(data.summary.active_employees, 0);
            document.getElementById('kpi-emp-present').textContent = fmtNum(data.summary.total_present_days, 0);
            document.getElementById('kpi-emp-hours').textContent = fmtNum(data.summary.total_hours_worked, 2);
            document.getElementById('kpi-emp-payroll').textContent = '$' + fmtNum(data.summary.total_net_payroll, 2);

            document.getElementById('emp-export-btn').href = data.export_url;
            document.getElementById('emp-print-full-link').href = data.print_url;

            const tbody = document.getElementById('emp-tbody');
            const tableWrap = document.getElementById('emp-table-wrap');
            const emptyBox = document.getElementById('emp-empty-box');

            if (data.employees && data.employees.length > 0) {
                tbody.innerHTML = data.employees.map((r, i) => `
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="px-4 py-3 font-bold text-slate-400">${i + 1}</td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-900">${escapeHtml(r.name)}</div>
                            <div class="text-[10px] font-mono text-slate-500">${escapeHtml(r.employee_code)}</div>
                        </td>
                        <td class="px-4 py-3 font-semibold text-slate-700">${escapeHtml(r.department)}</td>
                        <td class="px-4 py-3 text-[11px] text-slate-600">
                            <div>${escapeHtml(r.email)}</div>
                            <div class="text-slate-400">${escapeHtml(r.phone)}</div>
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-emerald-700">${r.present_days}</td>
                        <td class="px-4 py-3 text-right font-bold text-rose-600">${r.absent_days}</td>
                        <td class="px-4 py-3 text-right font-black text-blue-700">${fmtNum(r.hours_worked, 2)}</td>
                        <td class="px-4 py-3 text-right font-semibold text-slate-700">${r.remaining_leaves}</td>
                        <td class="px-4 py-3 text-right font-black text-emerald-700">$${fmtNum(r.net_payroll, 2)}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase ${r.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}">${escapeHtml(r.status)}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="${escapeHtml(r.profile_url)}" target="_blank"
                               class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-600 text-slate-700 hover:text-white text-[11px] font-bold transition-colors inline-flex items-center gap-1">
                                <i class="fas fa-user text-[10px]"></i> Report
                            </a>
                        </td>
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
            results.classList.remove('hidden', 'emp-fade-in');
            void results.offsetWidth;
            results.classList.add('emp-fade-in');
        } catch (err) {
            if (err.name === 'AbortError') return;
            skeleton.classList.add('hidden');
            results.classList.remove('hidden');
            alert('Failed to load employee report: ' + err.message);
        }
    }

    function openEmpPrintModal() {
        const modal = document.getElementById('empPrintModal');
        const loading = document.getElementById('emp-print-loading');
        const iframe = document.getElementById('emp-print-iframe');
        const qs = getEmpParams().toString();
        const basePrint = @json(route('admin.report.employees.print'));

        document.getElementById('emp-print-full-link').href = `${basePrint}?${qs}`;
        modal.classList.remove('hidden');
        loading.classList.remove('hidden');
        iframe.onload = () => loading.classList.add('hidden');
        iframe.src = `${basePrint}?${qs}&embedded=1`;
    }

    function closeEmpPrintModal() {
        document.getElementById('empPrintModal')?.classList.add('hidden');
        const iframe = document.getElementById('emp-print-iframe');
        if (iframe) iframe.src = 'about:blank';
    }

    function printEmpIframe() {
        const iframe = document.getElementById('emp-print-iframe');
        if (iframe && iframe.contentWindow) {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }
    }

    (function () {
        const searchEl = document.getElementById('emp-search');
        searchEl?.addEventListener('input', () => {
            clearTimeout(empSearchTimer);
            empSearchTimer = setTimeout(loadEmpReportLive, 300);
        });

        ['emp-start', 'emp-end'].forEach(id => {
            document.getElementById(id)?.addEventListener('change', loadEmpReportLive);
        });

        if (window.jQuery && jQuery.fn.select2) {
            jQuery('#emp-employee, #emp-department').select2({ width: '100%' }).on('change', loadEmpReportLive);
        } else {
            ['emp-employee', 'emp-department'].forEach(id => {
                document.getElementById(id)?.addEventListener('change', loadEmpReportLive);
            });
        }

        document.getElementById('emp-reset-btn')?.addEventListener('click', () => {
            if (searchEl) searchEl.value = '';
            document.getElementById('emp-start').value = defaultStartDate;
            document.getElementById('emp-end').value = defaultEndDate;
            if (window.jQuery && jQuery.fn.select2) {
                jQuery('#emp-employee, #emp-department').val('').trigger('change.select2');
            } else {
                document.getElementById('emp-employee').value = '';
                document.getElementById('emp-department').value = '';
            }
            loadEmpReportLive();
        });
    })();
</script>
@endsection
