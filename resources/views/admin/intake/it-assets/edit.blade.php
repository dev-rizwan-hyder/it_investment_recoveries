@extends('layouts.admin')

@section('title', 'Edit IT Assets Entry - ' . ($item->name ?? 'Unknown'))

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
                    <i class="fa-solid fa-laptop text-[10px]"></i> Edit IT Assets Entry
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
            <a href="{{ route('admin.it-assets-entries.show', ['id' => $item->id]) }}"
                class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-[#f1f5f9] hover:bg-[#e2e8f0] text-[#475569] text-[12px] font-bold uppercase tracking-wider rounded-xl transition-all shadow-sm">
                <i class="fas fa-times mr-2"></i> Cancel
            </a>
        </div>
    </div>

    <form id="it-assets-edit-form" action="{{ route('admin.it-assets-entries.update', ['id' => $item->id]) }}" method="POST" enctype="multipart/form-data"
        class="space-y-6">
        @csrf
        @method('POST')

        @if ($errors->any() || session('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-[13px] font-bold">
                @if (session('error'))<p>{{ session('error') }}</p>@endif
                @foreach ($errors->all() as $err)<p>{{ $err }}</p>@endforeach
            </div>
        @endif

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
                    <select name="sub_sub_category_id" id="sub-sub-category-select" class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                        <option value="">-- Select Sub Sub Category --</option>
                        @foreach ($subCategories as $subCat)
                            <option value="{{ $subCat->id }}" {{ old('sub_sub_category_id', $item->sub_sub_category_id) == $subCat->id ? 'selected' : '' }} data-parent="{{ $subCat->parent_id }}">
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
                    <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Notes / Additional Notes</label>
                    <textarea name="notes" rows="4" placeholder="Enter any additional information..." class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">{{ old('notes', $item->notes) }}</textarea>
                </div>

                <datalist id="ita-employee-names">
                    @foreach (collect($employees)->pluck('name')->filter()->map(fn ($n) => trim($n))->unique() as $empName)
                        <option value="{{ $empName }}"></option>
                    @endforeach
                </datalist>
                <!-- Receiving & IT Assets Intake Employees -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Receiving Employee</label>
                        <input type="text" name="receiving_employee" list="ita-employee-names" value="{{ old('receiving_employee', $item->receiving_employee) }}" autocomplete="off" placeholder="Type or select employee..." class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                    </div>

                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">Processing Employee</label>
                        <input type="text" name="processing_employee" list="ita-employee-names" value="{{ old('processing_employee', $item->processing_employee) }}" autocomplete="off" placeholder="Type or select employee..." class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                    </div>

                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">IT Assets Intake Employee</label>
                        <input type="text" name="it_assets_employee" list="ita-employee-names" value="{{ old('it_assets_employee', $item->it_assets_employee) }}" autocomplete="off" placeholder="Type or select employee..." class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
                    </div>

                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-[#64748b] uppercase tracking-wider">IT Assets Processing Employee</label>
                        <input type="text" name="it_assets_processing_employee" list="ita-employee-names" value="{{ old('it_assets_processing_employee', $item->it_assets_processing_employee) }}" autocomplete="off" placeholder="Type or select employee..." class="w-full p-4 border border-[#cbd5e1] rounded-xl text-[13px] font-bold text-[#1e293b] bg-white focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#2563eb]/10">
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
                        <span>Select Images or Files</span>
                        <input type="file" name="photos[]" id="it-assets-photos-input" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.zip" class="hidden">
                    </label>
                </div>

                <div id="new-photos-preview-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 hidden"></div>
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
    document.getElementById('it-assets-edit-form').addEventListener('submit', function(e) {
        // Collect item names, brands, models, etc. from all item rows
        const names = [];
        const brands = [];
        const models = [];
        const serials = [];

        // Find all item input rows
        document.querySelectorAll('.border[data-index], .border.border-\\[\\#e2e8f0\\]').forEach(row => {
            const nameInput = row.querySelector('input[name*="[name]"]');
            const brandInput = row.querySelector('input[name*="[brand]"]');
            const modelInput = row.querySelector('input[name*="[model]"]');
            const serialInput = row.querySelector('input[name*="[serial_number]"]');

            if (nameInput) names.push(nameInput.value.trim());
            if (brandInput) brands.push(brandInput.value.trim());
            if (modelInput) models.push(modelInput.value.trim());
            if (serialInput) serials.push(serialInput.value.trim());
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
    });

    // Cascading Category -> Sub Category -> Sub Sub Category filtering
    (function initCascadingCategories() {
        const catSelect = document.getElementById('category-select');
        const subSelect = document.getElementById('sub-category-select');
        const subSubSelect = document.getElementById('sub-sub-category-select');
        if (!catSelect || !subSelect || !subSubSelect) return;

        const allSubOptions = Array.from(subSelect.querySelectorAll('option[value]:not([value=""])')).map(opt => ({
            value: opt.value,
            text: opt.textContent.trim(),
            parent: opt.getAttribute('data-parent') || ''
        }));

        const allSubSubOptions = Array.from(subSubSelect.querySelectorAll('option[value]:not([value=""])')).map(opt => ({
            value: opt.value,
            text: opt.textContent.trim(),
            parent: opt.getAttribute('data-parent') || ''
        }));

        function populateSelect(selectEl, placeholder, optionsList, parentId, desiredValue) {
            selectEl.innerHTML = `<option value="">${placeholder}</option>`;
            if (!parentId) {
                selectEl.value = '';
                return;
            }
            const filtered = optionsList.filter(o => String(o.parent) === String(parentId));
            let matched = false;
            filtered.forEach(o => {
                const opt = document.createElement('option');
                opt.value = o.value;
                opt.textContent = o.text;
                opt.setAttribute('data-parent', o.parent);
                if (desiredValue && String(o.value) === String(desiredValue)) {
                    opt.selected = true;
                    matched = true;
                }
                selectEl.appendChild(opt);
            });
            if (!matched) {
                selectEl.value = '';
            }
        }

        function onCategoryChange(keepSub, keepSubSub) {
            const selectedSub = keepSub ? subSelect.value : '';
            populateSelect(subSelect, '-- Select Sub Category --', allSubOptions, catSelect.value, selectedSub);
            onSubCategoryChange(keepSubSub);
        }

        function onSubCategoryChange(keepSubSub) {
            const selectedSubSub = keepSubSub ? subSubSelect.value : '';
            populateSelect(subSubSelect, '-- Select Sub Sub Category --', allSubSubOptions, subSelect.value, selectedSubSub);
        }

        catSelect.addEventListener('change', () => onCategoryChange(false, false));
        subSelect.addEventListener('change', () => onSubCategoryChange(false));

        // Filter on initial load while preserving existing saved selections
        onCategoryChange(true, true);
    })();

    // Handle pallet selection to auto-populate employees
    document.getElementById('pallet-select').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const receivingEmp = selectedOption.getAttribute('data-receiving-emp');
        const processingEmp = selectedOption.getAttribute('data-processing-emp');

        // Auto-populate receiving employee if pallet has one
        const receivingSelect = document.querySelector('[name="receiving_employee"]');
        if (receivingEmp && receivingEmp.trim() !== '') {
            receivingSelect.value = receivingEmp;
        }

        // Auto-populate processing employee if pallet has one
        const processingSelect = document.querySelector('[name="processing_employee"]');
        if (processingEmp && processingEmp.trim() !== '') {
            processingSelect.value = processingEmp;
        }
    });

    // Existing attachment removal (submitted as removed_photos[] on Save Changes)
    document.querySelectorAll('.remove-existing-photo-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const card = this.closest('[data-photo]');
            if (!card) return;
            const photoPath = card.getAttribute('data-photo');
            const container = document.getElementById('removed-photos-container');
            if (container && photoPath !== null) {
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
            if (countBadge) {
                countBadge.textContent = `${remaining} Existing`;
            }
        });
    });

    // New image/file selection & preview with per-file removal
    const photosInput = document.getElementById('it-assets-photos-input');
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
                card.innerHTML = `
                    <div class="flex flex-col items-center justify-center w-full h-32 p-3 text-center">
                        <i class="fas fa-file-alt text-blue-500 text-3xl mb-2"></i>
                        <span class="text-[11px] font-bold text-[#334155] truncate w-full px-1" title="${file.name}">${file.name}</span>
                        <span class="text-[10px] font-semibold text-[#64748b] mt-1">Ready to upload</span>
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
