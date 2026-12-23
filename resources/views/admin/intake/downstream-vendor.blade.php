@extends('layouts.admin')

@section('content')
<div class="w-full animate-in fade-in duration-500 overflow-hidden relative p-2 md:p-0">

    {{-- Page Heading --}}
    <div class="mb-6 p-2 md:p-4 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-900 flex items-center gap-3">
                <i class="fas fa-truck text-blue-600"></i> Downstream Vendor
            </h1>
            <p class="text-slate-500 mt-1 text-sm">All shipment intake records submitted from Shipment Intake</p>
        </div>
        <a href="{{ route('admin.shipment-intake.index') }}"
            class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl font-bold text-[12px] flex items-center gap-2 shadow-lg transition-all active:scale-95">
            <i class="fas fa-plus"></i> New Shipment Intake
        </a>
    </div>

    {{-- Flash messages --}}
    @if (session()->has('message'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
            class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl font-bold flex items-center shadow-sm text-sm">
            <i class="fas fa-check-circle mr-2 text-base"></i> {{ session('message') }}
        </div>
    @endif

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3 md:gap-4 mb-6" id="dv-stats-container"></div>

    {{-- Action Toolbar --}}
    <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm mb-6">
        <div class="flex flex-wrap items-center gap-2 mb-4">
            <a href="{{ route('admin.shipment-intake.index') }}"
                class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl font-bold text-[12px] flex items-center shadow-lg transition-all active:scale-95">
                <i class="fas fa-plus mr-2"></i> ADD SHIPMENT
            </a>
            <button
                class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-2.5 rounded-xl font-bold text-[12px] flex items-center transition-all">
                <i class="fas fa-copy mr-2"></i> Duplicate (0)
            </button>

            <button
                class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-2.5 rounded-xl font-bold text-[12px] flex items-center transition-all">
                <i class="fas fa-tag mr-2"></i> Print Labels (0)
            </button>

            <button id="dv-export-csv-btn"
                class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-2.5 rounded-xl font-bold text-[12px] flex items-center transition-all">
                <i class="fas fa-file-export mr-2"></i> Export CSV
            </button>

            {{-- Bulk actions (hidden until selection) --}}
            <div id="dv-bulk-actions" class="hidden flex-wrap items-center gap-2 ml-auto">
                <span id="dv-bulk-count" class="text-xs font-black uppercase tracking-widest text-slate-500">0 selected</span>
                <select id="dv-bulk-status-select"
                    class="bg-slate-50 border-none rounded-xl px-4 py-2.5 text-sm font-bold text-slate-600 outline-none min-w-[170px]">
                    <option value="">Change status...</option>
                    <option value="Received">Received</option>
                    <option value="Processing">Processing</option>
                    <option value="Completed">Completed</option>
                </select>
                <button id="dv-bulk-status-btn"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-xl font-bold text-[12px] flex items-center transition-all">
                    <i class="fas fa-sync-alt mr-2"></i> Change Status
                </button>
                <button id="dv-bulk-delete-btn"
                    class="bg-red-50 hover:bg-red-600 text-red-600 hover:text-white px-4 py-2.5 rounded-xl font-bold text-[12px] flex items-center transition-all">
                    <i class="fas fa-trash mr-2"></i> Delete Selected
                </button>
            </div>
        </div>

        {{-- Filters --}}
        <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-slate-50">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input id="dv-search" type="text" placeholder="Search shipments..."
                    class="w-full pl-11 pr-4 py-2.5 bg-slate-50 border-none rounded-xl text-sm focus:ring-2 focus:ring-blue-500/10">
            </div>
            <select id="dv-status-filter"
                class="bg-slate-50 border-none rounded-xl px-4 py-2.5 text-sm font-bold text-slate-600 outline-none">
                <option value="">All Statuses</option>
                <option value="Received">Received</option>
                <option value="Processing">Processing</option>
                <option value="Completed">Completed</option>
            </select>
            <select id="dv-client-filter"
                class="bg-slate-50 border-none rounded-xl px-4 py-2.5 text-sm font-bold text-slate-600 outline-none">
                <option value="">All Clients</option>
                @foreach ($clients as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}{{ $c->company ? ' — '.$c->company : '' }}</option>
                @endforeach
            </select>
            <button id="dv-refresh-btn"
                class="p-2.5 bg-slate-100 text-slate-500 rounded-xl hover:bg-slate-200 transition-all">
                <i class="fas fa-redo-alt"></i>
            </button>
        </div>
    </div>

    {{-- Main Listing (Card Grid) --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <label class="inline-flex items-center gap-2 text-[11px] font-black uppercase tracking-widest text-slate-500 cursor-pointer select-none">
            <input type="checkbox" id="dv-select-all" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
            Select All
        </label>
        <span id="dv-list-count" class="text-[11px] font-black uppercase tracking-widest text-slate-400"></span>
    </div>

    <div id="dv-grid" class="grid grid-cols-1 md:grid-cols-2 gap-6"></div>

    {{-- Pagination --}}
    <div class="mt-4" id="dv-pagination"></div>
</div>

@push('scripts')
<script>
const dvRoutes = {
    loadData:    "{{ route('admin.downstream-vendor.load-data') }}",
    stats:       "{{ route('admin.downstream-vendor.stats') }}",
    exportCsv:   "{{ route('admin.downstream-vendor.export-csv') }}",
    updateStatus: id => `/admin/downstream-vendor/${id}/status`,
    delete:       id => `/admin/downstream-vendor/${id}`,
    bulkDelete:  "{{ route('admin.downstream-vendor.bulk-delete') }}",
};
const dvCsrf = "{{ csrf_token() }}";
</script>
<script>
(function () {
    let currentPage = 1;
    let selectedIds = new Set();
    let filters = { search: '', statusFilter: '', clientFilter: '' };

    const $  = id => document.getElementById(id);
    const ajax = (url, opts = {}) =>
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', ...opts.headers }, ...opts })
            .then(r => r.json());

    /* ── STATS ── */
    function loadStats() {
        fetch(dvRoutes.stats).then(r => r.json()).then(stats => {
            const c = $('dv-stats-container');
            c.innerHTML = stats.map(s => `
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 md:p-5 flex flex-col gap-1">
                    <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">${s.label}</span>
                    <span class="text-3xl font-black ${s.color}">${s.value}</span>
                </div>`).join('');
        });
    }

    /* ── STATUS BADGE ── */
    function statusBadge(status) {
        const map = {
            'Received':   'bg-emerald-50 text-emerald-700 border-emerald-200',
            'Processing': 'bg-orange-50 text-orange-700 border-orange-200',
            'Completed':  'bg-purple-50 text-purple-700 border-purple-200',
        };
        return `<span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-black border ${map[status] || 'bg-slate-50 text-slate-600 border-slate-200'}">${status}</span>`;
    }

    /* ── PHOTO HELPERS ── */
    function dvFormatPhotoUrl(path) {
        if (!path) return '/images/placeholder.png';
        if (path.startsWith('data:')) return path;
        if (/^https?:\/\//.test(path)) return path;
        if (path.startsWith('/')) return path;
        return '/' + path;
    }

    function dvRenderPhotoThumbnail(photos) {
        let arr = photos;
        if (typeof arr === 'string') { try { arr = JSON.parse(arr); } catch (e) { arr = []; } }
        if (!Array.isArray(arr) || arr.length === 0) {
            return '<span class="text-slate-200 text-xs font-bold">—</span>';
        }
        const url = dvFormatPhotoUrl(arr[0]);
        const meta = typeof window.getAttachmentMeta === 'function' ? window.getAttachmentMeta(url) : { isImage: true };
        if (!meta.isImage) {
            const clickAction = meta.isZip ? `window.openZipPreview && window.openZipPreview('${url}', 'archive.zip')` : `window.open('${url}','_blank')`;
            return `<div class="w-10 h-10 rounded-lg ${meta.bg} border border-slate-200 flex items-center justify-center mx-auto cursor-pointer hover:ring-2 hover:ring-amber-500 transition-all" onclick="${clickAction}" title="Click to preview ${meta.label}"><i class="fas ${meta.icon} ${meta.color} text-lg"></i></div>`;
        }
        return `<img src="${url}" class="w-10 h-10 rounded-lg object-cover mx-auto cursor-pointer hover:ring-2 hover:ring-blue-500 transition-all" onclick="window.open('${url}','_blank')" onerror="this.src='/images/placeholder.png'">`;
    }

    function dvCardGallery(photos) {
        let arr = photos;
        if (typeof arr === 'string') { try { arr = JSON.parse(arr); } catch (e) { arr = []; } }
        if (!Array.isArray(arr) || arr.length === 0) {
            return `<div class="col-span-4 flex h-24 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/50 text-slate-400">
                <div class="text-center">
                    <i class="fa-regular fa-image text-xl mb-1 block"></i>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">No Photos Uploaded</span>
                </div>
            </div>`;
        }
        const urls = arr.map(dvFormatPhotoUrl).filter(Boolean);
        return urls.slice(0, 4).map(url => {
            const meta = typeof window.getAttachmentMeta === 'function' ? window.getAttachmentMeta(url) : { isImage: true };
            if (!meta.isImage) {
                const clickAction = meta.isZip ? `window.openZipPreview && window.openZipPreview('${url}', 'archive.zip')` : `window.open('${url}','_blank')`;
                return `
                <a href="javascript:void(0)" class="relative flex flex-col items-center justify-center aspect-square overflow-hidden rounded-xl border border-slate-200 ${meta.bg} p-2 text-center transition duration-200 hover:scale-[1.02] hover:shadow-sm cursor-pointer" onclick="${clickAction}" title="Click to preview ${meta.label}">
                    <i class="fas ${meta.icon} ${meta.color} text-2xl mb-1"></i>
                    <span class="text-[9px] font-black text-slate-600 uppercase">${meta.label}</span>
                </a>`;
            }
            return `
            <a href="javascript:void(0)" class="relative block aspect-square overflow-hidden rounded-xl border border-slate-100 bg-slate-50 transition duration-200 hover:scale-[1.02] hover:shadow-sm cursor-pointer" onclick="window.open('${url}','_blank')" title="Click to view image">
                <img src="${url}" class="h-full w-full object-cover" onerror="this.onerror=null;this.src='/images/placeholder.png'">
            </a>`;
        }).join('');
    }

    function dvCard(item) {
        const date = item.intake_date ? new Date(item.intake_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '—';
        const isSelected = selectedIds.has(String(item.id));
        const barcode = item.barcode_number ? item.barcode_number + ((item.barcode_count > 1) ? ' #' + item.barcode_seq : '') : '—';
        const statusColor = item.status === 'Completed' ? 'bg-emerald-100 text-emerald-700 border border-emerald-200' : item.status === 'Processing' ? 'bg-amber-400 text-white' : 'bg-purple-600 text-white';
        let cardStyleClass = 'border-slate-200 bg-white hover:border-slate-300';
        if (item.status === 'Completed') cardStyleClass = 'border-emerald-300 bg-emerald-50/40 ring-1 ring-emerald-100/30';
        else if (item.status === 'Processing') cardStyleClass = 'border-amber-300 bg-amber-50/40 ring-1 ring-amber-100/30';
        else cardStyleClass = 'border-purple-300 bg-purple-50/40 ring-1 ring-purple-100/30';

        return `
        <div class="product-card flex h-full flex-col rounded-2xl border p-5 shadow-sm transition-all duration-300 hover:shadow-md ${cardStyleClass} ${isSelected ? 'ring-2 ring-blue-300' : ''}" data-id="${item.id}">
            <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2">
                    <input type="checkbox" class="dv-row-select h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" data-id="${item.id}" ${isSelected ? 'checked' : ''}>
                    <span class="inline-flex shrink-0 items-center rounded-lg border border-slate-300 bg-slate-900 px-2.5 py-0.5 text-xs font-black tracking-wide text-white shadow-xs" title="Barcode">#${barcode}</span>
                </div>
                <select class="dv-status-inline shrink-0 cursor-pointer rounded-lg border-none px-3 py-1.5 text-[10px] font-black uppercase shadow-sm ${statusColor}" data-id="${item.id}">
                    ${['Received','Processing','Completed'].map(s => `<option value="${s}" ${item.status === s ? 'selected' : ''}>${s}</option>`).join('')}
                </select>
            </div>

            <h3 class="mt-3 min-w-0 break-words text-base font-extrabold leading-snug tracking-tight text-slate-900 sm:text-lg">${item.client_name || '—'}</h3>

            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-700"><i class="fa-solid fa-building text-[10px]"></i> ${item.company_name || '—'}</span>
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400"><i class="fa-regular fa-clock text-[10px]"></i> ${date}</span>
                ${item.job_no ? `<span class="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 text-[10px] font-bold text-indigo-700">Job: ${item.job_no}</span>` : ''}
            </div>

            <div class="mt-4 grid grid-cols-4 gap-2">
                ${dvCardGallery(item.photos_paths)}
            </div>

            <div class="mt-4 flex-1 space-y-3 border-t border-slate-100 pt-4">
                <div class="min-w-0">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Description</span>
                    <p class="mt-1 text-sm font-semibold text-slate-700 line-clamp-2">${item.description || '—'}</p>
                </div>
                <dl class="grid grid-cols-2 gap-3 text-xs font-semibold text-slate-500">
                    <div class="min-w-0">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Items</dt>
                        <dd class="mt-1 font-black text-slate-800">${item.estimated_count ?? '—'}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Net (lbs)</dt>
                        <dd class="mt-1 font-black text-slate-800">${item.net_weight != null ? parseFloat(item.net_weight).toFixed(2) : '—'}</dd>
                    </div>
                </dl>
            </div>

            <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-4">
                <a href="/admin/downstream-vendor/${item.id}" title="View" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition-all hover:bg-slate-900 hover:text-white"><i class="fas fa-eye text-[11px]"></i></a>
                <a href="/admin/downstream-vendor/${item.id}/edit" title="Edit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-600 transition-all hover:bg-blue-600 hover:text-white"><i class="fas fa-pen-to-square text-[11px]"></i></a>
                <span class="flex-1"></span>
                <button class="dv-delete-btn inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-500 transition-all hover:bg-red-600 hover:text-white" data-id="${item.id}" title="Delete"><i class="fas fa-trash-alt text-[11px]"></i></button>
            </div>
        </div>`;
    }

    /* ── LOAD DATA ── */
    function loadData(page = 1) {
        currentPage = page;
        const params = new URLSearchParams({ page, ...filters });
        $('dv-grid').innerHTML = `<div class="col-span-1 md:col-span-2 rounded-2xl border border-slate-200 bg-white px-6 py-16 text-center">
            <div class="flex items-center justify-center gap-3">
                <div class="w-6 h-6 border-2 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                <span class="text-sm font-bold text-slate-500">Loading shipments...</span>
            </div>
        </div>`;

        fetch(`${dvRoutes.loadData}?${params}`).then(r => r.json()).then(data => {
            if (!data.items || data.items.length === 0) {
                $('dv-grid').innerHTML = `<div class="col-span-1 md:col-span-2 rounded-2xl border border-dashed border-slate-200 bg-white px-6 py-16 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-50 shadow-sm text-slate-400 border border-slate-100">
                        <i class="fa-regular fa-folder-open text-2xl"></i>
                    </div>
                    <p class="mt-4 text-sm font-bold text-slate-800">No shipments found</p>
                    <p class="mt-1 text-xs text-slate-400 font-medium">Add a new shipment or adjust your search filters.</p>
                </div>`;
                $('dv-pagination').innerHTML = '';
                $('dv-list-count').textContent = '';
                return;
            }

            $('dv-grid').innerHTML = data.items.map(dvCard).join('');
            $('dv-list-count').textContent = `${data.total} shipment${data.total === 1 ? '' : 's'}`;

            renderPagination(data);
            attachRowEvents();
        });
    }

    function renderPagination(data) {
        if (data.last_page <= 1) { $('dv-pagination').innerHTML = ''; return; }
        let html = `<div class="flex items-center justify-between bg-white px-5 py-3 rounded-xl border border-slate-100 shadow-sm">
            <p class="text-xs text-slate-500 font-semibold">Showing ${((data.current_page-1)*data.per_page)+1}–${Math.min(data.current_page*data.per_page,data.total)} of <strong>${data.total}</strong></p>
            <div class="flex gap-1">`;
        for (let p = 1; p <= data.last_page; p++) {
            html += `<button class="dv-page-btn w-8 h-8 rounded-lg text-xs font-bold ${p === data.current_page ? 'bg-blue-600 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'}" data-page="${p}">${p}</button>`;
        }
        html += '</div></div>';
        $('dv-pagination').innerHTML = html;
        document.querySelectorAll('.dv-page-btn').forEach(btn =>
            btn.addEventListener('click', () => loadData(parseInt(btn.dataset.page))));
    }

    function attachRowEvents() {
        // Inline status change
        document.querySelectorAll('.dv-status-inline').forEach(sel => {
            sel.addEventListener('change', e => {
                const id = sel.dataset.id;
                const fd = new FormData();
                fd.append('_token', dvCsrf);
                fd.append('status', sel.value);
                fetch(dvRoutes.updateStatus(id), { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(d => { if (d.success) loadData(currentPage); });
            });
        });

        // Row delete
        document.querySelectorAll('.dv-delete-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                if (!confirm('Delete this shipment intake?')) return;
                fetch(dvRoutes.delete(btn.dataset.id), {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': dvCsrf, 'X-Requested-With': 'XMLHttpRequest' }
                }).then(r => r.json()).then(d => { if (d.success) loadData(currentPage); });
            });
        });

        // Row checkbox
        document.querySelectorAll('.dv-row-select').forEach(cb => {
            cb.addEventListener('change', e => {
                const id = String(cb.dataset.id);
                e.target.checked ? selectedIds.add(id) : selectedIds.delete(id);
                updateBulkBar();
            });
        });
    }

    function updateBulkBar() {
        const n = selectedIds.size;
        const bar = $('dv-bulk-actions');
        if (n > 0) { bar.classList.remove('hidden'); bar.classList.add('flex'); }
        else        { bar.classList.add('hidden'); bar.classList.remove('flex'); }
        $('dv-bulk-count').textContent = `${n} selected`;
    }

    /* ── SELECT ALL ── */
    $('dv-select-all').addEventListener('change', e => {
        document.querySelectorAll('.dv-row-select').forEach(cb => {
            cb.checked = e.target.checked;
            e.target.checked ? selectedIds.add(String(cb.dataset.id)) : selectedIds.delete(String(cb.dataset.id));
        });
        updateBulkBar();
    });

    /* ── BULK STATUS ── */
    $('dv-bulk-status-btn').addEventListener('click', async () => {
        const status = $('dv-bulk-status-select').value;
        if (!status || selectedIds.size === 0) return;
        await Promise.all([...selectedIds].map(id => {
            const fd = new FormData();
            fd.append('_token', dvCsrf);
            fd.append('status', status);
            return fetch(dvRoutes.updateStatus(id), { method: 'POST', body: fd }).then(r => r.json());
        }));
        selectedIds.clear();
        updateBulkBar();
        loadData(currentPage);
    });

    /* ── BULK DELETE ── */
    $('dv-bulk-delete-btn').addEventListener('click', async () => {
        if (!confirm(`Delete ${selectedIds.size} record(s)?`)) return;
        const fd = new FormData();
        fd.append('_token', dvCsrf);
        [...selectedIds].forEach(id => fd.append('ids[]', id));
        const data = await fetch(dvRoutes.bulkDelete, { method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': dvCsrf, 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ ids: [...selectedIds] })
        }).then(r => r.json());
        if (data.success) { selectedIds.clear(); updateBulkBar(); loadData(1); }
    });

    /* ── FILTERS ── */
    let searchTimer;
    $('dv-search').addEventListener('input', e => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => { filters.search = e.target.value; loadData(1); }, 350);
    });
    $('dv-status-filter').addEventListener('change', e => { filters.statusFilter = e.target.value; loadData(1); });
    $('dv-client-filter').addEventListener('change', e => { filters.clientFilter = e.target.value; loadData(1); });
    $('dv-refresh-btn').addEventListener('click', () => { filters = { search: '', statusFilter: '', clientFilter: '' }; $('dv-search').value = ''; $('dv-status-filter').value = ''; $('dv-client-filter').value = ''; loadData(1); });

    /* ── EXPORT CSV ── */
    $('dv-export-csv-btn').addEventListener('click', () => { window.location.href = dvRoutes.exportCsv; });

    /* ── BOOT ── */
    loadStats();
    loadData(1);
})();
</script>
@endpush
@endsection
