@extends('user.layouts.app')

@section('title', 'Consignment Entries')

@section('content')
<div class="mx-auto max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8 space-y-8">
    @if (session('success'))
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif
    @if (session('error'))
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-rose-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif

    {{-- Header Section --}}
    <section class="relative overflow-hidden rounded-3xl bg-slate-950 px-6 py-8 text-white shadow-2xl sm:px-8 lg:px-10 lg:py-10">
        <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-gradient-to-tr from-violet-600/30 to-fuchsia-500/20 blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-32 right-1/3 h-80 w-80 rounded-full bg-gradient-to-tr from-cyan-500/20 to-blue-400/10 blur-3xl pointer-events-none"></div>

        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between z-10">
            <div class="max-w-2xl space-y-3">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-3 py-1 rounded-full bg-violet-500/10 border border-violet-400/30 text-xs font-bold uppercase tracking-widest text-violet-300">
                        <i class="fa-solid fa-handshake mr-1.5 text-violet-400"></i> Consignment
                    </span>
                    @if ($client)
                        <span class="px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-400/30 text-xs font-bold text-emerald-300">
                            <i class="fa-solid fa-building mr-1.5 text-emerald-400"></i> Linked: {{ $client->company ?: $client->name }}
                        </span>
                    @endif
                </div>
                <h1 class="text-3xl font-black tracking-tight sm:text-4xl text-white">
                    Consignment Entries
                </h1>
                <p class="text-sm leading-relaxed text-slate-300 sm:text-base">
                    Track your consigned equipment, quantities, weights, serial numbers, and processing status.
                </p>
            </div>
        </div>
    </section>

    {{-- Stats Cards Grid --}}
    @if ($stats)
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="portal-card rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Received Entries</p>
                        <p class="mt-1.5 text-2xl font-black text-blue-600">{{ $stats['receivedCount'] ?? 0 }}</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-50 text-blue-600 border border-blue-100">
                        <i class="fa-solid fa-boxes-stacked text-lg"></i>
                    </span>
                </div>
            </div>

            <div class="portal-card rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Processing Entries</p>
                        <p class="mt-1.5 text-2xl font-black text-amber-600">{{ $stats['processingCount'] ?? 0 }}</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-50 text-amber-600 border border-amber-100">
                        <i class="fa-solid fa-gears text-lg"></i>
                    </span>
                </div>
            </div>

            <div class="portal-card rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Completed Entries</p>
                        <p class="mt-1.5 text-2xl font-black text-emerald-600">{{ $stats['completedCount'] ?? 0 }}</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-100">
                        <i class="fa-solid fa-circle-check text-lg"></i>
                    </span>
                </div>
            </div>
        </section>
    @endif

    {{-- Main Table Section --}}
    <section class="portal-card rounded-3xl overflow-hidden">
        <!-- Search & Filter Bar -->
        <div class="p-5 border-b border-slate-100 bg-slate-50/60 flex flex-col lg:flex-row gap-4 justify-between items-center">
            <div class="relative w-full lg:w-80">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                <input type="text"
                       id="consignmentSearchInput"
                       placeholder="Search pallet, item, brand, serial..."
                       class="w-full pl-9 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm font-bold text-slate-900 placeholder-slate-400 outline-none focus:border-violet-500 focus:ring-2 focus:ring-violet-100 transition">
            </div>

            <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto">
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <label for="consignmentStatusFilter" class="text-sm font-bold text-slate-600 whitespace-nowrap">Status:</label>
                    <select id="consignmentStatusFilter" class="px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm font-bold text-slate-700 outline-none focus:border-violet-500 focus:ring-2 focus:ring-violet-100 transition w-full sm:w-auto">
                        <option value="all">All Statuses</option>
                        <option value="received">RECEIVED</option>
                        <option value="processing">PROCESSING</option>
                        <option value="completed">COMPLETED</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <label for="consignmentDateFilter" class="text-sm font-bold text-slate-600 whitespace-nowrap">Received Date:</label>
                    <input type="date"
                           id="consignmentDateFilter"
                           class="px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-sm font-bold text-slate-700 outline-none focus:border-violet-500 focus:ring-2 focus:ring-violet-100 transition w-full sm:w-auto">
                </div>

                <button type="button"
                        id="resetConsignmentFiltersBtn"
                        class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-600 rounded-xl text-sm font-bold transition flex items-center gap-1.5"
                        title="Clear all filters">
                    <i class="fa-solid fa-arrow-rotate-left text-xs"></i> Reset
                </button>
            </div>
        </div>

        @if ($items->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1350px]">
                    <thead>
                        <tr class="text-xs uppercase font-black text-slate-500 tracking-wider bg-slate-50/70 border-b border-slate-200">
                            <th class="px-6 py-4 whitespace-nowrap">Received Date</th>
                            <th class="px-6 py-4 whitespace-nowrap">Pallet # / Job</th>
                            <th class="px-6 py-4">Item Name</th>
                            <th class="px-6 py-4">Brand / Model</th>
                            <th class="px-6 py-4 whitespace-nowrap">Category</th>
                            <th class="px-6 py-4 text-center whitespace-nowrap">Status</th>
                            <th class="px-6 py-4 text-center whitespace-nowrap">Quantities</th>
                            <th class="px-6 py-4 text-center whitespace-nowrap">Weight (Lbs)</th>
                            <th class="px-6 py-4 text-right whitespace-nowrap">Est. Value</th>
                            <th class="px-6 py-4">Serial Numbers</th>
                            <th class="px-6 py-4 text-right whitespace-nowrap">Action</th>
                        </tr>
                    </thead>
                    <tbody id="consignmentTableBody" class="text-sm font-bold text-slate-800 divide-y divide-slate-100">
                        @foreach ($items as $item)
                            @php
                                $rawStatus = strtolower(trim($item->status ?? ''));
                                if (str_contains($rawStatus, 'complet') || str_contains($rawStatus, 'ready')) {
                                    $statusDisplay = 'COMPLETED';
                                    $statusStyle = 'bg-[#10b981] text-white';
                                } elseif (str_contains($rawStatus, 'progr') || str_contains($rawStatus, 'process')) {
                                    $statusDisplay = 'PROCESSING';
                                    $statusStyle = 'bg-[#ff6b00] text-white';
                                } else {
                                    $statusDisplay = 'RECEIVED';
                                    $statusStyle = 'bg-[#357af6] text-white';
                                }
                                $palletNo = $item->pallet_number ?: ($item->barcode ?: 'N/A');
                                $jobNo = $item->job_no;
                                $totalQty = (int) ($item->quantity ?? 0);
                                $reuseQty = (int) ($item->reuse_quantity ?? 0);
                                $scrapQty = (int) ($item->scrap_quantity ?? 0);
                                $transferredQty = (int) ($item->transferred_quantity ?? 0);
                                $netQty = max(0, $totalQty - $reuseQty - $scrapQty - $transferredQty);
                                $totalWt = (float) ($item->weight ?? 0);
                                $reuseWt = (float) ($item->reuse_weight ?? 0);
                                $scrapWt = (float) ($item->scrap_weight ?? 0);
                                $netWt = max(0, $totalWt - $reuseWt - $scrapWt);
                                $serialPreview = $item->primary_serial ?: ($item->itir_serial ?: '—');
                            @endphp
                            <tr class="consignment-row hover:bg-slate-50/80 transition-colors"
                                data-search="{{ strtolower(trim($palletNo . ' ' . ($item->barcode ?? '') . ' ' . ($jobNo ?? '') . ' ' . ($item->name ?? '') . ' ' . ($item->brand ?? '') . ' ' . ($item->model ?? '') . ' ' . ($item->serial_number ?? '') . ' ' . ($item->previous_asset_tag ?? '') . ' ' . ($item->manufacture_serial ?? '') . ' ' . ($item->category ?? ''))) }}"
                                data-status="{{ strtolower($statusDisplay) }}"
                                data-date="{{ $item->created_at ? $item->created_at->format('Y-m-d') : '' }}">
                                <td class="px-6 py-4 text-slate-600 text-xs sm:text-sm font-bold whitespace-nowrap">
                                    {{ $item->created_at ? $item->created_at->format('M d, Y') : 'N/A' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-extrabold text-slate-900 flex items-center gap-2 cursor-pointer"
                                          onclick="window.copyToClipboard('{{ $palletNo }}', 'Pallet')">
                                        <i class="fa-solid fa-boxes-stacked text-slate-400"></i>
                                        {{ $palletNo }}
                                    </span>
                                    <div class="text-[11px] font-semibold {{ $jobNo ? 'text-slate-500' : 'text-slate-400' }} mt-0.5">Job: {{ $jobNo ?: 'N/A' }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-1.5 flex-wrap max-w-[240px]">
                                        <span class="font-extrabold text-slate-900 truncate max-w-[165px]" title="{{ $item->name ?: 'Consignment Item' }}">
                                            {{ $item->primary_name }}
                                        </span>
                                        @if ($item->total_parsed_count > 1)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-black bg-violet-50 text-violet-700 border border-violet-200">
                                                +{{ $item->total_parsed_count - 1 }} more
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-slate-700 font-bold text-xs sm:text-sm truncate max-w-[180px] inline-block">
                                        {{ $item->primary_brand }} / {{ $item->primary_model }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs font-bold text-slate-600">
                                    {{ $item->category ?: 'Consignment' }}
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                    <span class="inline-block px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider shadow-xs {{ $statusStyle }}">
                                        {{ $statusDisplay }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap text-xs">
                                    <div class="font-black text-slate-900">Total: {{ $totalQty }}</div>
                                    <div class="text-[11px] text-slate-500">Net: <span class="text-emerald-600 font-extrabold">{{ $netQty }}</span></div>
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap text-xs">
                                    <div class="font-black text-slate-900">{{ number_format($totalWt, 2) }}</div>
                                    <div class="text-[11px] text-slate-500">Net: <span class="text-emerald-600 font-extrabold">{{ number_format($netWt, 2) }}</span></div>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap font-black text-emerald-700">
                                    ${{ number_format((float) ($item->estimated_value ?? 0), 2) }}
                                </td>
                                <td class="px-6 py-4 text-xs font-mono text-slate-600 max-w-[180px] truncate" title="{{ $item->serial_number ?: '—' }}">
                                    {{ $serialPreview }}
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <a href="{{ route('user.consignment.show', $item->id) }}"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-violet-600 text-white text-xs font-extrabold transition shadow-xs">
                                        <i class="fa-solid fa-eye text-[11px]"></i>
                                        <span>View Details</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-5 border-t border-slate-100 bg-slate-50/40">
                {{ $items->links() }}
            </div>
        @else
            <div class="py-16 px-6 text-center space-y-3">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 text-2xl">
                    <i class="fa-solid fa-handshake"></i>
                </div>
                <h3 class="text-base font-black text-slate-900">
                    {{ $noClientLinked ? 'No Customer Profile Linked' : 'No Consignment Entries Found' }}
                </h3>
                <p class="text-xs font-medium text-slate-500 max-w-md mx-auto">
                    @if ($noClientLinked)
                        Your account ({{ $userEmail }}) is not linked to a customer profile yet. Please contact support.
                    @else
                        There are no consignment entries associated with your account yet.
                    @endif
                </p>
            </div>
        @endif
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('consignmentSearchInput');
    const statusFilter = document.getElementById('consignmentStatusFilter');
    const dateFilter = document.getElementById('consignmentDateFilter');
    const resetBtn = document.getElementById('resetConsignmentFiltersBtn');
    const rows = Array.from(document.querySelectorAll('.consignment-row'));

    function applyFilters() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const st = (statusFilter?.value || 'all').toLowerCase();
        const dt = (dateFilter?.value || '').trim();

        rows.forEach(row => {
            const matchesSearch = !q || (row.dataset.search || '').includes(q);
            const matchesStatus = st === 'all' || (row.dataset.status || '') === st;
            const matchesDate = !dt || (row.dataset.date || '') === dt;
            row.style.display = (matchesSearch && matchesStatus && matchesDate) ? '' : 'none';
        });
    }

    searchInput?.addEventListener('input', applyFilters);
    statusFilter?.addEventListener('change', applyFilters);
    dateFilter?.addEventListener('change', applyFilters);
    resetBtn?.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        if (statusFilter) statusFilter.value = 'all';
        if (dateFilter) dateFilter.value = '';
        applyFilters();
    });
});
</script>
@endsection
