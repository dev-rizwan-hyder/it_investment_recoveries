@extends('layouts.admin')

@section('title', 'View IT Assets Entry - ' . ($item->name ?? 'Unknown'))

@section('content')
<div class="w-full animate-in fade-in duration-500 p-2 md:p-0">
    @php
        $items = array_map('trim', array_filter(explode(',', $item->name ?? '')));
        $brands = array_map('trim', array_filter(explode(',', $item->brand ?? '')));
        $models = array_map('trim', array_filter(explode(',', $item->model ?? '')));
        $serials = array_map('trim', array_filter(explode(',', $item->serial_number ?? '')));
        $firstItemName = $items[0] ?? 'IT Assets Item';
        $moreCount = max(0, count($items) - 1);
    @endphp

    <!-- Header -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 flex-wrap mb-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-purple-200 bg-purple-50 px-3 py-1 text-[11px] font-black uppercase tracking-wider text-purple-700">
                    <i class="fa-solid fa-laptop text-[10px]"></i> IT Assets Entry
                </span>
                @if (!empty($item->status))
                    @php
                        $stLower = strtolower((string) $item->status);
                        $stClass = match(true) {
                            str_contains($stLower, 'complete') => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                            str_contains($stLower, 'progress') => 'border-amber-200 bg-amber-50 text-amber-700',
                            default => 'border-slate-200 bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider {{ $stClass }}">
                        {{ $item->status }}
                    </span>
                @endif
            </div>
            <h1 class="text-[20px] md:text-[24px] font-black text-[#1e293b] tracking-tight flex items-center gap-3 flex-wrap">
                {{ $firstItemName }}
                @if ($moreCount > 0)
                    <span class="inline-flex items-center gap-1 rounded-lg border border-[#fecaca] bg-[#fef2f2] text-[#991b1b] px-3 py-1 text-[12px] font-black">
                        +{{ $moreCount }} more
                    </span>
                @endif
            </h1>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 mt-2.5 text-[12px] font-bold text-[#64748b]">
                <span><i class="fa-solid fa-hashtag text-slate-400 mr-1"></i>ID #{{ $item->id ?? 'N/A' }}</span>
                @if (!empty($item->barcode))
                    <span class="font-mono"><i class="fa-solid fa-barcode text-slate-400 mr-1"></i>{{ $item->barcode }}</span>
                @endif
                @if (!empty($item->pallet_number))
                    <span class="font-mono"><i class="fa-solid fa-pallet text-slate-400 mr-1"></i>Pallet {{ $item->pallet_number }}</span>
                @endif
                @if (!empty($item->category))
                    <span><i class="fa-solid fa-tag text-slate-400 mr-1"></i>{{ $item->category }}</span>
                @endif
                @if ($item->created_at)
                    <span><i class="fa-regular fa-calendar text-slate-400 mr-1"></i>{{ $item->created_at->format('M d, Y') }}</span>
                @endif
            </div>
        </div>
        <div class="flex gap-2 w-full sm:w-auto">
            <a href="{{ route('admin.it-assets-entries.index') }}"
                class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-[#f1f5f9] hover:bg-[#e2e8f0] text-[#475569] text-[12px] font-bold uppercase tracking-wider rounded-xl transition-all shadow-sm">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
            @if ($item->status === 'Completed')
                <div class="relative inline-flex flex-1 sm:flex-none group">
                    <button type="button" disabled
                        class="w-full inline-flex items-center justify-center px-6 py-3 bg-[#e2e8f0] text-[#94a3b8] text-[12px] font-bold uppercase tracking-wider rounded-xl cursor-not-allowed">
                        <i class="fas fa-lock mr-2"></i> Completed
                    </button>
                    <span class="pointer-events-none invisible opacity-0 group-hover:visible group-hover:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-max max-w-[240px] rounded-lg bg-slate-900 px-3 py-1.5 text-[11px] font-bold text-white shadow-lg z-20 text-center">
                        Completed — change status to In Progress to edit
                    </span>
                </div>
            @else
                <a href="{{ route('admin.it-assets-entries.edit-page', ['id' => $item->id]) }}"
                    class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-[#2563eb] hover:bg-blue-700 text-white text-[12px] font-bold uppercase tracking-wider rounded-xl transition-all shadow-md">
                    <i class="fas fa-edit mr-2"></i> Edit
                </a>
            @endif
        </div>
    </div>

    <!-- Item Information -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6">
        <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
            <i class="fa-solid fa-box text-[#ef4444] text-[14px]"></i>
            <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Item Information</h3>
            <span class="ml-auto bg-[#fef2f2] text-[#991b1b] px-3 py-1 rounded-full text-[12px] font-black">{{ count($items) }} Items</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead>
                    <tr class="border-b border-[#e2e8f0]">
                        <th class="text-left px-4 py-3 font-bold text-[#64748b] bg-[#f8fafc]">SEQ #</th>
                        <th class="text-left px-4 py-3 font-bold text-[#64748b] bg-[#f8fafc]">Item Name</th>
                        <th class="text-left px-4 py-3 font-bold text-[#64748b] bg-[#f8fafc]">Brand</th>
                        <th class="text-left px-4 py-3 font-bold text-[#64748b] bg-[#f8fafc]">Model</th>
                        <th class="text-left px-4 py-3 font-bold text-[#64748b] bg-[#f8fafc]">ITIR Asset Serial Number</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $index => $itemName)
                        <tr class="border-b border-[#e2e8f0] hover:bg-[#f8fafc]">
                            <td class="px-4 py-3 font-bold text-[#94a3b8]">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-bold text-[#1e293b]">{{ $itemName }}</td>
                            <td class="px-4 py-3 text-[#475569]">{{ $brands[$index] ?? '—' }}</td>
                            <td class="px-4 py-3 text-[#475569]">{{ $models[$index] ?? '—' }}</td>
                            <td class="px-4 py-3 text-[#475569] font-mono text-[12px]">{{ $serials[$index] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-[#cbd5e1] font-bold">No items</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Item Details -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6">
        <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
            <i class="fa-solid fa-info-circle text-[#8b5cf6] text-[14px]"></i>
            <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Item Details</h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Category</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->category ?? 'Not Set' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Sub Category</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->sub_category ?? '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Sub Sub Category</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->sub_sub_category ?? '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Condition</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->condition ?? 'Unknown' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Grade</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->grade ?? '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Estimated Value</p>
                <p class="text-[14px] font-bold text-[#059669]">${{ number_format($item->estimated_value ?? 0, 2) }}</p>
            </div>
        </div>
    </div>

    <!-- Quantities & Weight -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6">
        <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
            <i class="fa-solid fa-scale-balanced text-[#f59e0b] text-[14px]"></i>
            <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Quantities & Weight</h3>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Total Quantity</p>
                <p class="text-[16px] font-black text-[#1e293b]">{{ $item->quantity ?? 0 }} PCS</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">IT Asset Qty</p>
                <p class="text-[16px] font-black text-[#059669]">{{ $item->reuse_quantity ?? 0 }} PCS</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">E-Waste Qty</p>
                <p class="text-[16px] font-black text-[#f59e0b]">{{ $item->scrap_quantity ?? 0 }} PCS</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Transferred Qty</p>
                <p class="text-[16px] font-black text-[#8b5cf6]">{{ $item->transferred_quantity ?? 0 }} PCS</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Total Weight</p>
                <p class="text-[16px] font-black text-[#1e293b]">{{ number_format($item->weight ?? 0, 2) }} LBS</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">IT Asset Weight</p>
                <p class="text-[16px] font-black text-[#059669]">{{ number_format($item->reuse_weight ?? 0, 2) }} LBS</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">E-Waste Weight</p>
                <p class="text-[16px] font-black text-[#f59e0b]">{{ number_format($item->scrap_weight ?? 0, 2) }} LBS</p>
            </div>
        </div>
    </div>

    <!-- Pallet & Location Info -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6">
        <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
            <i class="fa-solid fa-location-dot text-[#ec4899] text-[14px]"></i>
            <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Pallet & Location</h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Pallet Number</p>
                <p class="text-[14px] font-mono font-bold text-[#1e293b]">{{ $item->pallet_number ?? '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Item Placement</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->item_placement ?? '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Status</p>
                <span class="inline-flex px-3 py-1 rounded-full text-[12px] font-black @if ($item->status === 'Completed') bg-[#d1fae5] text-[#065f46] @elseif ($item->status === 'Draft') bg-[#f3f4f6] text-[#6b7280] @elseif ($item->status === 'In Progress') bg-[#fef3c7] text-[#92400e] @else bg-[#dbeafe] text-[#1e40af] @endif">
                    {{ $item->status ?? 'Unknown' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Employees -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6">
        <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
            <i class="fa-solid fa-users text-[#06b6d4] text-[14px]"></i>
            <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Employees</h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Receiving Employee</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->receiving_employee ?: '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Processing Employee</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->processing_employee ?: '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">IT Assets Intake Employee</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->it_assets_employee ?: '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">IT Assets Processing Employee</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->it_assets_processing_employee ?: '—' }}</p>
            </div>
        </div>
    </div>

    <!-- Notes -->
    @if ($item->notes)
        <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6">
            <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
                <i class="fa-solid fa-note-sticky text-[#f97316] text-[14px]"></i>
                <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Notes / Additional Notes</h3>
            </div>
            <p class="text-[14px] text-[#1e293b] whitespace-pre-wrap">{{ $item->notes }}</p>
        </div>
    @endif

    <!-- Photos & Attachments -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6">
        <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
            <i class="fa-solid fa-images text-[#3b82f6] text-[14px]"></i>
            <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Photos & Attachments</h3>
            <span class="ml-auto bg-[#eff6ff] text-[#2563eb] px-3 py-1 rounded-full text-[12px] font-black">{{ is_array($item->photos_paths) ? count($item->photos_paths) : 0 }} Files</span>
        </div>
        @if ($item->photos_paths && count($item->photos_paths) > 0)
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                @foreach ($item->photos_paths as $photo)
                    @include('admin.intake.it-assets._attachment-card', ['photo' => $photo, 'editable' => false])
                @endforeach
            </div>
        @else
            <p class="text-[13px] font-bold text-[#94a3b8] text-center py-4">No photos or attachments uploaded.</p>
        @endif
    </div>

    <!-- Timestamps -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8">
        <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
            <i class="fa-solid fa-clock text-[#6366f1] text-[14px]"></i>
            <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Timeline</h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Created</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->created_at ? $item->created_at->format('M d, Y H:i') : '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Last Updated</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->updated_at ? $item->updated_at->format('M d, Y H:i') : '—' }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
