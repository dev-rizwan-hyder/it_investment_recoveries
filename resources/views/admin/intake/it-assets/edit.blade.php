@extends('layouts.admin')

@section('title', 'Edit IT Assets Entry - ' . ($item->name ?? 'Unknown'))

@section('content')
<div class="w-full animate-in fade-in duration-500 p-2 md:p-0">
    @php
        $items = array_map('trim', array_filter(explode(',', $item->name ?? '')));
        $brands = array_map('trim', array_filter(explode(',', $item->brand ?? '')));
        $models = array_map('trim', array_filter(explode(',', $item->model ?? '')));
        $serials = array_map('trim', array_filter(explode(',', $item->serial_number ?? '')));
        $prevAssetTags = array_map('trim', array_filter(explode(',', $item->previous_asset_tag_sn ?? '')));
        $mfgSerials = array_map('trim', array_filter(explode(',', $item->manufacture_serial_number ?? '')));
        $firstItemName = $items[0] ?? 'IT Assets Item';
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
            <a href="{{ route('admin.it-assets-entries.show', ['id' => $item->id]) }}"
                class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-[#f1f5f9] hover:bg-[#e2e8f0] text-[#475569] text-[12px] font-bold uppercase tracking-wider rounded-xl transition-all shadow-sm">
                <i class="fas fa-times mr-2"></i> Cancel
            </a>
        </div>
    </div>

    <form action="{{ route('admin.it-assets-entries.update', ['id' => $item->id]) }}" method="POST" enctype="multipart/form-data"
        class="space-y-6">
        @csrf
        @method('POST')

        <!-- Individual Items Edit Cards -->
        <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8">
            <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
                <i class="fa-solid fa-box text-[#ef4444] text-[14px]"></i>
                <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Item Information</h3>
                <span class="ml-auto bg-[#fef2f2] text-[#991b1b] px-3 py-1 rounded-full text-[12px] font-black">{{ count($items) }} Items</span>
            </div>

            <div class="space-y-6">
                @forelse ($items as $index => $itemName)
                    <div class="border border-[#e2e8f0] rounded-xl p-6 bg-[#f8fafc]">
                        <!-- Item Header -->
                        <div class="flex items-center justify-between mb-4 pb-4 border-b border-[#e2e8f0]">
                            <h4 class="text-[13px] font-bold text-[#64748b] uppercase tracking-wider">Item #{{ $index + 1 }}</h4>
                            <span class="bg-[#f0f7ff] text-[#2563eb] px-3 py-1 rounded-full text-[11px] font-bold">SEQ #{{ $index + 1 }}</span>
                        </div>

                        <!-- Item Fields Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Item Name *</label>
                                <input type="text" name="items[{{ $index }}][name]" value="{{ $itemName }}" class="w-full p-3 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10" required>
                            </div>
                            <div class="space-y-2">
                                <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Brand</label>
                                <input type="text" name="items[{{ $index }}][brand]" value="{{ $brands[$index] ?? '' }}" class="w-full p-3 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Model</label>
                                <input type="text" name="items[{{ $index }}][model]" value="{{ $models[$index] ?? '' }}" class="w-full p-3 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Previous Asset Tag SN</label>
                                <input type="text" name="items[{{ $index }}][previous_asset_tag_sn]" value="{{ $prevAssetTags[$index] ?? '' }}" class="w-full p-3 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10" placeholder="e.g., AT123456">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Manufacture Serial Number</label>
                                <input type="text" name="items[{{ $index }}][manufacture_serial_number]" value="{{ $mfgSerials[$index] ?? '' }}" class="w-full p-3 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10" placeholder="e.g., MSN789012">
                            </div>
                             <div class="space-y-2">
                                <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">ITIR Asset Serial Number</label>
                                <input type="text" name="items[{{ $index }}][serial_number]" value="{{ $serials[$index] ?? '' }}" class="w-full p-3 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10" placeholder="e.g., SN123456">
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-6 text-[#cbd5e1] font-bold">No items to edit</div>
                @endforelse
            </div>
        </div>

        <!-- Item Details Section -->
        <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8">
            <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
                <i class="fa-solid fa-info-circle text-[#8b5cf6] text-[14px]"></i>
                <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Item Details</h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
                <!-- Category -->
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Category *</label>
                    <select name="category_id" id="category-select" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                        <option value="">-- Select Main Category --</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $item->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <span class="text-[12px] text-[#991b1b]">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Sub Category -->
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Sub Category</label>
                    <select name="sub_category_id" id="sub-category-select" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                        <option value="">-- Select Sub Category --</option>
                        @foreach ($subCategories as $subCat)
                            <option value="{{ $subCat->id }}" {{ old('sub_category_id', $item->sub_category_id) == $subCat->id ? 'selected' : '' }} data-parent="{{ $subCat->parent_id }}">
                                {{ $subCat->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('sub_category_id')
                        <span class="text-[12px] text-[#991b1b]">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Sub Sub Category -->
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Sub Sub Category</label>
                    <select name="sub_sub_category_id" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                        <option value="">-- Select Sub Sub Category --</option>
                        @foreach ($subCategories as $subCat)
                            <option value="{{ $subCat->id }}" {{ old('sub_sub_category_id', $item->sub_sub_category_id) == $subCat->id ? 'selected' : '' }}>
                                {{ $subCat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Location -->
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Location</label>
                    <input type="text" name="item_placement" value="{{ old('item_placement', $item->item_placement) }}" placeholder="e.g., Warehouse A, Shelf 2" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <!-- Condition -->
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Condition *</label>
                    <select name="condition" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                        <option value="">-- Select Condition --</option>
                        <option value="New" {{ old('condition', $item->condition) == 'New' ? 'selected' : '' }}>New</option>
                        <option value="Used" {{ old('condition', $item->condition) == 'Used' ? 'selected' : '' }}>Used</option>
                        <option value="Refurbished" {{ old('condition', $item->condition) == 'Refurbished' ? 'selected' : '' }}>Refurbished</option>
                        <option value="Open Box" {{ old('condition', $item->condition) == 'Open Box' ? 'selected' : '' }}>Open Box</option>
                        <option value="Poor" {{ old('condition', $item->condition) == 'Poor' ? 'selected' : '' }}>Poor</option>
                        <option value="Damaged" {{ old('condition', $item->condition) == 'Damaged' ? 'selected' : '' }}>Damaged</option>
                    </select>
                    @error('condition')
                        <span class="text-[12px] text-[#991b1b]">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Grade -->
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Grade</label>
                    <input type="text" name="grade" value="{{ old('grade', $item->grade) }}" placeholder="e.g., A, B, C" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <!-- Value ($) -->
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Estimated Value ($)</label>
                    <input type="number" step="0.01" name="estimated_value" value="{{ old('estimated_value', $item->estimated_value) }}" placeholder="0.00" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>
            </div>
        </div>

        <!-- Quantities Section -->
        <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8">
            <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
                <i class="fa-solid fa-cubes text-[#f59e0b] text-[14px]"></i>
                <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Quantities</h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 md:gap-6">
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Total Quantity</label>
                    <input type="number" name="quantity" id="total-qty" value="{{ old('quantity', $item->quantity ?? 1) }}" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">IT Asset Quantity</label>
                    <input type="number" name="reuse_quantity" id="it-asset-qty" value="{{ old('reuse_quantity', $item->reuse_quantity ?? 0) }}" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">E-Waste Quantity</label>
                    <input type="number" name="scrap_quantity" id="ewaste-qty" value="{{ old('scrap_quantity', $item->scrap_quantity ?? 0) }}" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Transferred Quantity</label>
                    <div class="w-full p-4 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-[#f8fafc]">
                        {{ $item->transferred_quantity ?? 0 }}
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Net Available Qty</label>
                    <div id="net-qty" class="w-full p-4 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#059669] bg-[#f8fafc]">
                        0
                    </div>
                </div>
            </div>
        </div>

        <!-- Weight Section -->
        <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8">
            <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
                <i class="fa-solid fa-weight text-[#10b981] text-[14px]"></i>
                <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Weight (Lbs)</h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 md:gap-6">
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Total Weight (Lbs)</label>
                    <input type="number" step="0.01" name="weight" id="total-weight" value="{{ old('weight', $item->weight ?? 0) }}" placeholder="0.00" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">IT Asset Weight (Lbs)</label>
                    <input type="number" step="0.01" name="reuse_weight" id="it-asset-weight" value="{{ old('reuse_weight', $item->reuse_weight ?? 0) }}" placeholder="0.00" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">E-Waste Weight (Lbs)</label>
                    <input type="number" step="0.01" name="scrap_weight" id="ewaste-weight" value="{{ old('scrap_weight', $item->scrap_weight ?? 0) }}" placeholder="0.00" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Transferred Weight (Lbs)</label>
                    <div class="w-full p-4 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-[#f8fafc]">
                        {{ number_format($item->transferred_weight ?? 0, 2) }}
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Net Available Weight</label>
                    <div id="net-weight" class="w-full p-4 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#059669] bg-[#f8fafc]">
                        0.00 Lbs
                    </div>
                </div>
            </div>
        </div>

        <!-- Notes & Employees -->
        <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8">
            <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
                <i class="fa-solid fa-people-carry text-[#f97316] text-[14px]"></i>
                <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Notes & Employees</h3>
            </div>

            <div class="space-y-6">
                <!-- Notes -->
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Notes</label>
                    <textarea name="notes" rows="4" placeholder="Enter any additional information..." class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">{{ old('notes', $item->notes) }}</textarea>
                </div>

                <!-- Receiving & IT Assets Employees -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Receiving Employee</label>
                        <select name="receiving_employee" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                            <option value="">-- Select Employee --</option>
                            @foreach ($employees as $emp)
                                @php
                                    $empName = $emp->name ?? '';
                                    $isSelected = (old('receiving_employee') ?? $item->receiving_employee ?? '') === $empName;
                                @endphp
                                <option value="{{ $empName }}" {{ $isSelected ? 'selected' : '' }}>
                                    {{ $empName }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Processing Employee</label>
                        <select name="processing_employee" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                            <option value="">-- Select Employee --</option>
                            @foreach ($employees as $emp)
                                @php
                                    $empName = $emp->name ?? '';
                                    $isSelected = (old('processing_employee') ?? $item->processing_employee ?? '') === $empName;
                                @endphp
                                <option value="{{ $empName }}" {{ $isSelected ? 'selected' : '' }}>
                                    {{ $empName }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">IT Assets Employee</label>
                        <select name="it_assets_employee" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                            <option value="">-- Select Employee --</option>
                            @foreach ($employees as $emp)
                                @php
                                    $empName = $emp->name ?? '';
                                    $isSelected = (old('it_assets_employee') ?? $item->it_assets_employee ?? '') === $empName;
                                @endphp
                                <option value="{{ $empName }}" {{ $isSelected ? 'selected' : '' }}>
                                    {{ $empName }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Pallet Info -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Pallet Number</label>
                        <select name="pallet_number" id="pallet-select" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                            <option value="">-- Select Pallet --</option>
                            @foreach ($pallets as $pallet)
                                <option value="{{ $pallet->barcode_number }}" 
                                    data-receiving-emp="{{ $pallet->receiving_employee ?? '' }}"
                                    data-processing-emp="{{ $pallet->processing_employee ?? '' }}"
                                    {{ old('pallet_number', $item->pallet_number) == $pallet->barcode_number ? 'selected' : '' }}>
                                    {{ $pallet->barcode_number }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Barcode</label>
                        <input type="text" name="barcode" value="{{ old('barcode', $item->barcode) }}" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-[#f8fafc] focus:outline-none" readonly>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex gap-3 justify-end">
            <a href="{{ route('admin.it-assets-entries.show', ['id' => $item->id]) }}"
                class="inline-flex items-center justify-center px-6 py-3 bg-[#f1f5f9] hover:bg-[#e2e8f0] text-[#475569] text-[12px] font-bold uppercase tracking-wider rounded-xl transition-all shadow-sm">
                <i class="fas fa-times mr-2"></i> Cancel
            </a>
            <button type="submit" class="inline-flex items-center justify-center px-6 py-3 bg-[#2563eb] hover:bg-blue-700 text-white text-[12px] font-bold uppercase tracking-wider rounded-xl transition-all shadow-md">
                <i class="fas fa-check mr-2"></i> Save Changes
            </button>
        </div>
    </form>
</div>

<script>
    // Calculate net quantity and weight on page load and input change
    function updateCalculations() {
        // Quantity calculation
        const totalQty = parseInt(document.getElementById('total-qty').value) || 0;
        const itAssetQty = parseInt(document.getElementById('it-asset-qty').value) || 0;
        const ewasteQty = parseInt(document.getElementById('ewaste-qty').value) || 0;
        const transferredQty = {{ $item->transferred_quantity ?? 0 }};
        
        const netQty = totalQty - itAssetQty - ewasteQty - transferredQty;
        document.getElementById('net-qty').textContent = Math.max(0, netQty);

        // Weight calculation
        const totalWeight = parseFloat(document.getElementById('total-weight').value) || 0;
        const itAssetWeight = parseFloat(document.getElementById('it-asset-weight').value) || 0;
        const ewasteWeight = parseFloat(document.getElementById('ewaste-weight').value) || 0;
        const transferredWeight = {{ $item->transferred_weight ?? 0 }};
        
        const netWeight = totalWeight - itAssetWeight - ewasteWeight - transferredWeight;
        document.getElementById('net-weight').textContent = Math.max(0, netWeight).toFixed(2) + ' Lbs';
    }

    // Attach listeners to all quantity and weight inputs
    document.getElementById('total-qty').addEventListener('input', updateCalculations);
    document.getElementById('it-asset-qty').addEventListener('input', updateCalculations);
    document.getElementById('ewaste-qty').addEventListener('input', updateCalculations);
    document.getElementById('total-weight').addEventListener('input', updateCalculations);
    document.getElementById('it-asset-weight').addEventListener('input', updateCalculations);
    document.getElementById('ewaste-weight').addEventListener('input', updateCalculations);

    // Initial calculation on page load
    updateCalculations();

    // Before form submission, convert item array fields into comma-separated values
    document.querySelector('form').addEventListener('submit', function(e) {
        // Collect item names, brands, models, etc. from all item rows
        const names = [];
        const brands = [];
        const models = [];
        const serials = [];
        const prevAssetTags = [];
        const mfgSerials = [];

        // Find all item input rows
        document.querySelectorAll('.border[data-index], .border.border-\\[\\#e2e8f0\\]').forEach(row => {
            const nameInput = row.querySelector('input[name*="[name]"]');
            const brandInput = row.querySelector('input[name*="[brand]"]');
            const modelInput = row.querySelector('input[name*="[model]"]');
            const serialInput = row.querySelector('input[name*="[serial_number]"]');
            const prevAssetInput = row.querySelector('input[name*="[previous_asset_tag_sn]"]');
            const mfgSerialInput = row.querySelector('input[name*="[manufacture_serial_number]"]');

            if (nameInput) names.push(nameInput.value.trim());
            if (brandInput) brands.push(brandInput.value.trim());
            if (modelInput) models.push(modelInput.value.trim());
            if (serialInput) serials.push(serialInput.value.trim());
            if (prevAssetInput) prevAssetTags.push(prevAssetInput.value.trim());
            if (mfgSerialInput) mfgSerials.push(mfgSerialInput.value.trim());
        });

        // If no rows were found, try a different approach
        if (names.length === 0) {
            document.querySelectorAll('input[name*="[name]"]').forEach(input => {
                names.push(input.value.trim());
            });
            document.querySelectorAll('input[name*="[brand]"]').forEach(input => {
                brands.push(input.value.trim());
            });
            document.querySelectorAll('input[name*="[model]"]').forEach(input => {
                models.push(input.value.trim());
            });
            document.querySelectorAll('input[name*="[serial_number]"]').forEach(input => {
                serials.push(input.value.trim());
            });
            document.querySelectorAll('input[name*="[previous_asset_tag_sn]"]').forEach(input => {
                prevAssetTags.push(input.value.trim());
            });
            document.querySelectorAll('input[name*="[manufacture_serial_number]"]').forEach(input => {
                mfgSerials.push(input.value.trim());
            });
        }

        // Create hidden input fields with comma-separated values
        const form = this;
        
        // Remove any existing hidden fields we might have added
        form.querySelectorAll('input[type="hidden"][name="items_name"], input[type="hidden"][name="items_brand"], input[type="hidden"][name="items_model"], input[type="hidden"][name="items_serial"], input[type="hidden"][name="items_prev_asset"], input[type="hidden"][name="items_mfg_serial"]').forEach(el => el.remove());

        // Add hidden fields with comma-separated values
        if (names.length > 0) {
            const nameField = document.createElement('input');
            nameField.type = 'hidden';
            nameField.name = 'name';
            nameField.value = names.filter(n => n).join(', ');
            form.appendChild(nameField);
        }

        if (brands.length > 0) {
            const brandField = document.createElement('input');
            brandField.type = 'hidden';
            brandField.name = 'brand';
            brandField.value = brands.filter(b => b).join(', ');
            form.appendChild(brandField);
        }

        if (models.length > 0) {
            const modelField = document.createElement('input');
            modelField.type = 'hidden';
            modelField.name = 'model';
            modelField.value = models.filter(m => m).join(', ');
            form.appendChild(modelField);
        }

        if (serials.length > 0) {
            const serialField = document.createElement('input');
            serialField.type = 'hidden';
            serialField.name = 'serial_number';
            serialField.value = serials.filter(s => s).join(', ');
            form.appendChild(serialField);
        }

        if (prevAssetTags.length > 0) {
            const prevAssetField = document.createElement('input');
            prevAssetField.type = 'hidden';
            prevAssetField.name = 'previous_asset_tag_sn';
            prevAssetField.value = prevAssetTags.filter(p => p).join(', ');
            form.appendChild(prevAssetField);
        }

        if (mfgSerials.length > 0) {
            const mfgSerialField = document.createElement('input');
            mfgSerialField.type = 'hidden';
            mfgSerialField.name = 'manufacture_serial_number';
            mfgSerialField.value = mfgSerials.filter(m => m).join(', ');
            form.appendChild(mfgSerialField);
        }
    });

    // Handle pallet selection to auto-populate employees
    document.getElementById('pallet-select').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const receivingEmp = selectedOption.getAttribute('data-receiving-emp');
        const processingEmp = selectedOption.getAttribute('data-processing-emp');

        // Auto-populate receiving employee if pallet has one
        const receivingSelect = document.querySelector('select[name="receiving_employee"]');
        if (receivingEmp && receivingEmp.trim() !== '') {
            receivingSelect.value = receivingEmp;
        }

        // Auto-populate processing employee if pallet has one
        const processingSelect = document.querySelector('select[name="processing_employee"]');
        if (processingEmp && processingEmp.trim() !== '') {
            processingSelect.value = processingEmp;
        }
    });
</script>
@endsection
