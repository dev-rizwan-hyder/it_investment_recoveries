@extends('layouts.admin')

@section('title', 'Edit Data Destruction Entry - ' . ($item->name ?? 'Unknown'))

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
            <a href="{{ route('admin.data-destruction-entries.show', ['id' => $item->id]) }}"
                class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-[#f1f5f9] hover:bg-[#e2e8f0] text-[#475569] text-[12px] font-bold uppercase tracking-wider rounded-xl transition-all shadow-sm">
                <i class="fas fa-times mr-2"></i> Cancel
            </a>
        </div>
    </div>

    <form action="{{ route('admin.data-destruction-entries.update', ['id' => $item->id]) }}" method="POST" enctype="multipart/form-data"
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
                                <input type="text" name="items[{{ $index }}][previous_asset_tag]" value="{{ $prevAssetTags[$index] ?? '' }}" class="w-full p-3 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10" placeholder="e.g., AT123456">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Manufacture Serial Number</label>
                                <input type="text" name="items[{{ $index }}][manufacture_serial]" value="{{ $mfgSerials[$index] ?? '' }}" class="w-full p-3 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10" placeholder="e.g., MSN789012">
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

                <!-- Value ($) -->
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Value ($)</label>
                    <input type="number" step="0.01" name="total_value" value="{{ old('total_value', $item->estimated_value) }}" placeholder="0.00" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>
            </div>
        </div>

        <!-- Quantities Section -->
        <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8">
            <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
                <i class="fa-solid fa-cubes text-[#f59e0b] text-[14px]"></i>
                <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Quantities</h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 md:gap-6">
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Total Quantity</label>
                    <input type="number" name="quantity" id="total-qty" value="{{ old('quantity', $item->quantity ?? 1) }}" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">NIST Quantity</label>
                    <input type="number" name="scrap_quantity" id="nist-qty" value="{{ old('scrap_quantity', $item->scrap_quantity ?? 0) }}" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">E-Waste Quantity</label>
                    <input type="number" name="reuse_quantity" id="ewaste-qty" value="{{ old('reuse_quantity', $item->reuse_quantity ?? 0) }}" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Net Available Quantity</label>
                    <div id="net-qty" class="w-full p-4 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-[#f8fafc]">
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

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 md:gap-6">
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Total Weight (Lbs)</label>
                    <input type="number" step="0.01" name="weight" id="total-weight" value="{{ old('weight', $item->weight ?? 0) }}" placeholder="0.00" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">NIST Weight (Lbs)</label>
                    <input type="number" step="0.01" name="scrap_weight" id="nist-weight" value="{{ old('scrap_weight', $item->scrap_weight ?? 0) }}" placeholder="0.00" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">E-Waste Weight (Lbs)</label>
                    <input type="number" step="0.01" name="reuse_weight" id="ewaste-weight" value="{{ old('reuse_weight', $item->reuse_weight ?? 0) }}" placeholder="0.00" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                </div>

                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Net Available Weight</label>
                    <div id="net-weight" class="w-full p-4 border border-[#e2e8f0] rounded-xl text-[13px] font-bold text-[#1e293b] bg-[#f8fafc]">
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
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Notes / Additional Notes</label>
                    <textarea name="notes" rows="4" placeholder="Enter any additional information..." class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">{{ old('notes', $item->notes) }}</textarea>
                </div>

                @php
                    $employeeNames = collect($employees)->pluck('name')->filter()->map(fn ($n) => trim($n))->unique()->values()->all();
                @endphp
                <datalist id="dd-employee-names">
                    @foreach ($employeeNames as $empName)
                        <option value="{{ $empName }}"></option>
                    @endforeach
                </datalist>
                <!-- Receiving & Item Intake Employees -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Receiving Intake Employee</label>
                        @php
                            $currentEmp = trim((string) (old('receiving_employee') ?? $item->receiving_employee ?? ''));
                        @endphp
                        <input type="text" name="receiving_employee" list="dd-employee-names" value="{{ $currentEmp }}" autocomplete="off" placeholder="Type or select employee..." class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                    </div>

                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Item Intake Employee</label>
                        @php
                            $currentEmp = trim((string) (old('intake_employee') ?? $item->intake_employee ?? ''));
                        @endphp
                        <input type="text" name="intake_employee" list="dd-employee-names" value="{{ $currentEmp }}" autocomplete="off" placeholder="Type or select employee..." class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                    </div>
                </div>

                <!-- NIST Data Intake & NIST Data Processing Employees -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">NIST / Data Intake Employee</label>
                        @php
                            $currentEmp = trim((string) (old('data_destruction_employee') ?? ($item->data_destruction_employee ?: $item->universal_waste_employee) ?? ''));
                        @endphp
                        <input type="text" name="data_destruction_employee" list="dd-employee-names" value="{{ $currentEmp }}" autocomplete="off" placeholder="Type or select employee..." class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                    </div>

                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">NIST / Data Processing Intake Employee</label>
                        @php
                            $currentEmp = trim((string) (old('nist_data_processing_employee') ?? ($item->nist_data_processing_employee ?: $item->processing_employee) ?? ''));
                        @endphp
                        <input type="text" name="nist_data_processing_employee" list="dd-employee-names" value="{{ $currentEmp }}" autocomplete="off" placeholder="Type or select employee..." class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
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
                </div>
            </div>
        </div>

        <!-- Photos & Attachments -->
        <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-8">
            <div class="flex items-center gap-2 mb-6 pb-4 border-b border-[#e2e8f0]">
                <i class="fa-solid fa-images text-[#3b82f6] text-[14px]"></i>
                <h3 class="text-[14px] font-bold text-[#1e293b] uppercase tracking-widest">Photos & Attachments</h3>
                <span id="existing-photos-count" class="ml-auto bg-[#eff6ff] text-[#2563eb] px-3 py-1 rounded-full text-[12px] font-black">
                    {{ is_array($item->photos_paths) ? count($item->photos_paths) : 0 }} Existing
                </span>
            </div>

            <div class="space-y-6">
                @if ($item->photos_paths && count($item->photos_paths) > 0)
                    <div id="existing-photos-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                        @foreach ($item->photos_paths as $photo)
                            @include('admin.intake.it-assets._attachment-card', ['photo' => $photo, 'editable' => true])
                        @endforeach
                    </div>
                @else
                    <p id="no-existing-photos-msg" class="text-[13px] font-bold text-[#94a3b8]">No existing photos or attachments.</p>
                @endif

                <div id="removed-photos-container"></div>

                <div>
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider block mb-2">Add More Images or Files</label>
                    <label class="cursor-pointer bg-[#f8fafc] hover:bg-[#eff6ff] border-2 border-dashed border-[#cbd5e1] hover:border-[#2563eb] px-6 py-5 rounded-xl font-bold text-[12px] text-[#475569] hover:text-[#2563eb] transition-all inline-flex items-center gap-2">
                        <i class="fas fa-cloud-upload-alt text-lg"></i>
                        <span>Select Images or Files (ZIP, PDF, Docs, Images)</span>
                        <input type="file" name="photos[]" id="entry-photos-input" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.zip" class="hidden">
                    </label>
                </div>

                <div id="new-photos-preview-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 hidden"></div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex gap-3 justify-end">
            <a href="{{ route('admin.data-destruction-entries.show', ['id' => $item->id]) }}"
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
    // Calculate net weight and quantity
    function updateCalculations() {
        // Quantity calculation
        const totalQty = parseInt(document.getElementById('total-qty').value) || 0;
        const nistQty = parseInt(document.getElementById('nist-qty').value) || 0;
        const ewasteQty = parseInt(document.getElementById('ewaste-qty').value) || 0;
        const netQty = totalQty - nistQty - ewasteQty;
        document.getElementById('net-qty').textContent = Math.max(0, netQty);

        // Weight calculation
        const totalWeight = parseFloat(document.getElementById('total-weight').value) || 0;
        const nistWeight = parseFloat(document.getElementById('nist-weight').value) || 0;
        const ewasteWeight = parseFloat(document.getElementById('ewaste-weight').value) || 0;
        const netWeight = totalWeight - nistWeight - ewasteWeight;
        document.getElementById('net-weight').textContent = Math.max(0, netWeight).toFixed(2) + ' Lbs';
    }

    // Handle pallet selection to auto-populate employees
    document.getElementById('pallet-select').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const receivingEmp = selectedOption.getAttribute('data-receiving-emp');
        const processingEmp = selectedOption.getAttribute('data-processing-emp');

        // Auto-populate receiving intake employee if pallet has one
        const receivingSelect = document.querySelector('[name="receiving_employee"]');
        if (receivingSelect && receivingEmp && receivingEmp.trim() !== '') {
            receivingSelect.value = receivingEmp;
        }

        // Auto-populate processing intake employee if pallet has one
        const processingIntakeSelect = document.querySelector('[name="processing_employee"]');
        if (processingIntakeSelect && processingEmp && processingEmp.trim() !== '') {
            processingIntakeSelect.value = processingEmp;
        }
    });

    // Listen to all changes
    document.getElementById('total-qty').addEventListener('input', updateCalculations);
    document.getElementById('nist-qty').addEventListener('input', updateCalculations);
    document.getElementById('ewaste-qty').addEventListener('input', updateCalculations);
    document.getElementById('total-weight').addEventListener('input', updateCalculations);
    document.getElementById('nist-weight').addEventListener('input', updateCalculations);
    document.getElementById('ewaste-weight').addEventListener('input', updateCalculations);

    // Initial calculation
    updateCalculations();

    // Existing attachment removal
    document.querySelectorAll('.remove-existing-photo-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const card = this.closest('[data-photo]');
            if (!card) return;
            const photoPath = card.getAttribute('data-photo');
            const container = document.getElementById('removed-photos-container');
            if (container && photoPath) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'removed_photos[]';
                input.value = photoPath;
                container.appendChild(input);
            }
            card.remove();
            const grid = document.getElementById('existing-photos-grid');
            const countBadge = document.getElementById('existing-photos-count');
            const remaining = grid ? grid.querySelectorAll('[data-photo]').length : 0;
            if (countBadge) countBadge.textContent = `${remaining} Existing`;
        });
    });

    // New image/file selection & preview with ZIP preview/download & per-file removal
    const photosInput = document.getElementById('entry-photos-input');
    const previewGrid = document.getElementById('new-photos-preview-grid');
    let stagedFiles = [];

    function syncStagedFilesToInput() {
        if (!photosInput) return;
        const dt = new DataTransfer();
        stagedFiles.forEach(file => dt.items.add(file));
        photosInput.files = dt.files;
    }

    function renderNewPhotosPreview() {
        if (!previewGrid) return;
        previewGrid.innerHTML = '';
        if (stagedFiles.length === 0) {
            previewGrid.classList.add('hidden');
            return;
        }
        previewGrid.classList.remove('hidden');

        stagedFiles.forEach((file, idx) => {
            const card = document.createElement('div');
            card.className = 'relative rounded-xl overflow-hidden border border-[#e2e8f0] bg-[#f8fafc] group';
            const isZip = (typeof window.isZipFile === 'function' && window.isZipFile(file)) || (file.name || '').toLowerCase().endsWith('.zip');

            if (file.type && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    card.innerHTML = `
                        <img src="${e.target.result}" alt="${file.name}" class="w-full h-32 object-cover">
                        <button type="button" data-idx="${idx}" class="remove-new-photo-btn absolute top-2 right-2 w-7 h-7 rounded-full bg-red-600 hover:bg-red-700 text-white shadow-sm flex items-center justify-center" title="Remove">
                            <i class="fas fa-times text-[11px]"></i>
                        </button>
                    `;
                };
                reader.readAsDataURL(file);
            } else {
                const iconCls = isZip ? 'fa-file-archive text-amber-500' : 'fa-file-alt text-blue-500';
                card.innerHTML = `
                    <div class="flex flex-col items-center justify-center w-full h-32 p-3 text-center">
                        <i class="fas ${iconCls} text-3xl mb-2"></i>
                        <span class="text-[11px] font-bold text-[#334155] truncate w-full px-1" title="${file.name}">${file.name}</span>
                        <div class="flex items-center gap-1.5 mt-1.5">
                            ${isZip ? `<button type="button" data-zip-idx="${idx}" class="preview-new-zip-btn text-[10px] font-bold px-2 py-0.5 rounded bg-amber-100 hover:bg-amber-200 text-amber-800">Preview</button>` : ''}
                            <button type="button" data-dl-idx="${idx}" class="dl-new-file-btn text-[10px] font-bold px-2 py-0.5 rounded bg-blue-100 hover:bg-blue-200 text-blue-700">Download</button>
                        </div>
                    </div>
                    <button type="button" data-idx="${idx}" class="remove-new-photo-btn absolute top-2 right-2 w-7 h-7 rounded-full bg-red-600 hover:bg-red-700 text-white shadow-sm flex items-center justify-center" title="Remove">
                        <i class="fas fa-times text-[11px]"></i>
                    </button>
                `;
            }
            previewGrid.appendChild(card);
        });
    }

    if (photosInput) {
        photosInput.addEventListener('change', function() {
            const newlySelected = Array.from(this.files || []);
            if (newlySelected.length > 0) {
                stagedFiles = stagedFiles.concat(newlySelected);
                syncStagedFilesToInput();
                renderNewPhotosPreview();
            }
        });
    }

    if (previewGrid) {
        previewGrid.addEventListener('click', function(e) {
            const prevBtn = e.target.closest('.preview-new-zip-btn');
            if (prevBtn) {
                const idx = parseInt(prevBtn.getAttribute('data-zip-idx'), 10);
                if (!isNaN(idx) && stagedFiles[idx] && typeof window.openZipPreview === 'function') {
                    window.openZipPreview(stagedFiles[idx], stagedFiles[idx].name);
                }
                return;
            }
            const dlBtn = e.target.closest('.dl-new-file-btn');
            if (dlBtn) {
                const idx = parseInt(dlBtn.getAttribute('data-dl-idx'), 10);
                if (!isNaN(idx) && stagedFiles[idx] && typeof window.downloadFileItem === 'function') {
                    window.downloadFileItem(stagedFiles[idx], stagedFiles[idx].name);
                }
                return;
            }
            const btn = e.target.closest('.remove-new-photo-btn');
            if (!btn) return;
            const idx = parseInt(btn.getAttribute('data-idx'), 10);
            if (!isNaN(idx)) {
                stagedFiles.splice(idx, 1);
                syncStagedFilesToInput();
                renderNewPhotosPreview();
            }
        });
    }
</script>
@endsection
