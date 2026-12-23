@extends('layouts.admin')

@section('title', 'View Data Destruction Entry - ' . ($item->name ?? 'Unknown'))

@section('content')
<div class="w-full animate-in fade-in duration-500 p-2 md:p-0">
    @php
        $items = array_map('trim', array_filter(explode(',', $item->name ?? '')));
        $brands = array_map('trim', array_filter(explode(',', $item->brand ?? '')));
        $models = array_map('trim', array_filter(explode(',', $item->model ?? '')));
        $serials = array_map('trim', array_filter(explode(',', $item->serial_number ?? '')));
        $prevAssetTags = array_map('trim', array_filter(explode(',', $item->previous_asset_tag ?? '')));
        $mfgSerials = array_map('trim', array_filter(explode(',', $item->manufacture_serial ?? '')));
        $firstItemName = $items[0] ?? 'Data Destruction Item';
        $moreCount = max(0, count($items) - 1);
    @endphp

    <!-- Header -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-[20px] md:text-[24px] font-black text-[#1e293b] tracking-tight flex items-center gap-3 flex-wrap">
                {{ $firstItemName }}
                @if ($moreCount > 0)
                    <span class="inline-flex items-center gap-1 rounded-lg border border-[#fecaca] bg-[#fef2f2] text-[#991b1b] px-3 py-1 text-[12px] font-black">
                        +{{ $moreCount }} more
                    </span>
                @endif
            </h1>
            <p class="text-[#94a3b8] mt-2 text-[13px] font-bold">ID #{{ $item->id ?? 'N/A' }}</p>
        </div>
        <div class="flex gap-2 w-full sm:w-auto">
            <a href="{{ route('admin.data-destruction-entries.index') }}"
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
                <a href="{{ route('admin.data-destruction-entries.edit-page', ['id' => $item->id]) }}"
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
                        <th class="text-left px-4 py-3 font-bold text-[#64748b] bg-[#f8fafc]">Previous Asset Tag SN</th>
                        <th class="text-left px-4 py-3 font-bold text-[#64748b] bg-[#f8fafc]">Manufacture Serial Number</th>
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
                            <td class="px-4 py-3 text-[#475569] font-mono text-[12px]">{{ $prevAssetTags[$index] ?? '—' }}</td>
                            <td class="px-4 py-3 text-[#475569] font-mono text-[12px]">{{ $mfgSerials[$index] ?? '—' }}</td>
                            <td class="px-4 py-3 text-[#475569] font-mono text-[12px]">{{ $serials[$index] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-[#cbd5e1] font-bold">No items</td>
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
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Location</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->item_placement ?? '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Condition</p>
                <p class="text-[14px] font-bold text-[#1e293b]">
                    @if($item->condition)
                        @switch($item->condition)
                            @case('New')
                                <span class="inline-flex items-center gap-1 bg-[#dcfce7] text-[#166534] px-3 py-1 rounded-full text-[12px] font-bold">New</span>
                                @break
                            @case('Used')
                                <span class="inline-flex items-center gap-1 bg-[#dbeafe] text-[#1e40af] px-3 py-1 rounded-full text-[12px] font-bold">Used</span>
                                @break
                            @case('Refurbished')
                                <span class="inline-flex items-center gap-1 bg-[#fef3c7] text-[#92400e] px-3 py-1 rounded-full text-[12px] font-bold">Refurbished</span>
                                @break
                            @case('Open Box')
                                <span class="inline-flex items-center gap-1 bg-[#fecdd3] text-[#9f1239] px-3 py-1 rounded-full text-[12px] font-bold">Open Box</span>
                                @break
                            @case('Poor')
                                <span class="inline-flex items-center gap-1 bg-[#fee2e2] text-[#991b1b] px-3 py-1 rounded-full text-[12px] font-bold">Poor</span>
                                @break
                            @case('Damaged')
                                <span class="inline-flex items-center gap-1 bg-[#fecaca] text-[#7c2d12] px-3 py-1 rounded-full text-[12px] font-bold">Damaged</span>
                                @break
                            @default
                                <span class="text-[#64748b]">{{ $item->condition }}</span>
                        @endswitch
                    @else
                        <span class="text-[#cbd5e1]">—</span>
                    @endif
                </p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Value ($)</p>
                <p class="text-[14px] font-bold text-[#1e293b]">${{ number_format($item->estimated_value ?? 0, 2) }}</p>
            </div>
        </div>
    </div>

    <!-- Quantities -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6">
        <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
            <i class="fa-solid fa-cubes text-[#f59e0b] text-[14px]"></i>
            <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Quantities</h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Total Quantity</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->quantity ?? 1 }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">NIST Quantity</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->scrap_quantity ?? 0 }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">E-Waste Quantity</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->reuse_quantity ?? 0 }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Net Available Quantity</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ max(0, ($item->quantity ?? 1) - ($item->scrap_quantity ?? 0) - ($item->reuse_quantity ?? 0)) }}</p>
            </div>
        </div>
    </div>

    <!-- Weight -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6">
        <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
            <i class="fa-solid fa-weight text-[#10b981] text-[14px]"></i>
            <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Weight (Lbs)</h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Total Weight (Lbs)</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ number_format($item->weight ?? 0, 2) }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">NIST Weight (Lbs)</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ number_format($item->scrap_weight ?? 0, 2) }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">E-Waste Weight (Lbs)</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ number_format($item->reuse_weight ?? 0, 2) }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Net Available Weight</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ number_format(max(0, ($item->weight ?? 0) - ($item->scrap_weight ?? 0) - ($item->reuse_weight ?? 0)), 2) }} Lbs</p>
            </div>
        </div>
    </div>

    <!-- Notes & Employees -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mb-6">
        <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
            <i class="fa-solid fa-people-carry text-[#f97316] text-[14px]"></i>
            <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Notes & Employees</h3>
        </div>

        <!-- Notes -->
        @if(!empty($item->notes))
            <div class="mb-6">
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Notes / Additional Notes</p>
                <p class="text-[13px] text-[#475569] whitespace-pre-wrap bg-[#f8fafc] p-4 rounded-xl border border-[#e2e8f0]">{{ $item->notes }}</p>
            </div>
        @endif

        <!-- Employees Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Receiving Intake Employee</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->receiving_employee ?: '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Item Intake Employee</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ $item->intake_employee ?: '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">NIST / Data Intake Employee</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ ($item->data_destruction_employee ?: $item->universal_waste_employee) ?: '—' }}</p>
            </div>
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">NIST / Data Processing Intake Employee</p>
                <p class="text-[14px] font-bold text-[#1e293b]">{{ ($item->nist_data_processing_employee ?: $item->processing_employee) ?: '—' }}</p>
            </div>
        </div>

        <!-- Pallet Info -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
            <div>
                <p class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider mb-2">Pallet Number</p>
                <p class="text-[14px] font-bold text-[#1e293b] font-mono">{{ $item->pallet_number ?? '—' }}</p>
            </div>
        </div>
    </div>

    <!-- Photos & Attachments -->
    <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8 mt-6">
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
</div>
@endsection
