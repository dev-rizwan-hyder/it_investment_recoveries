@extends('layouts.admin')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .inventory-edit-page .select2-container { width: 100% !important; }
    .inventory-edit-page .select2-container--default .select2-selection--single {
        height: 36px !important;
        background-color: #f8fafc !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.65rem !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 24px 0 10px !important;
        font-size: 0.75rem !important;
        font-weight: 600 !important;
        color: #1e293b !important;
    }
    .inventory-edit-page .select2-container--default.select2-container--open .select2-selection--single,
    .inventory-edit-page .select2-container--default.select2-container--focus .select2-selection--single {
        background-color: #ffffff !important;
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 2px #dbeafe !important;
    }
    .inventory-edit-page .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1e293b !important;
        line-height: 34px !important;
        padding-left: 0 !important;
    }
    .inventory-edit-page .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 34px !important;
        right: 6px !important;
    }
    .select2-dropdown {
        border-color: #e2e8f0 !important;
        border-radius: 0.75rem !important;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.12) !important;
        font-size: 0.75rem !important;
    }
    .select2-search__field {
        border-radius: 0.5rem !important;
        border-color: #cbd5e1 !important;
        font-size: 0.75rem !important;
    }
</style>
@php
    $repairPhotos = is_array($item->repair_photos) ? $item->repair_photos : (json_decode((string) $item->repair_photos, true) ?: []);
    $remainingQty = max(0, (int) $item->quantity - (int) ($item->reuse_quantity ?? 0));
    $parcelLength = old('parcel_length', $shippingRate->parcel_length ?? '');
    $parcelWidth  = old('parcel_width', $shippingRate->parcel_width ?? '');
    $parcelHeight = old('parcel_height', $shippingRate->parcel_height ?? '');
    $parcelWeight = old('parcel_weight', $shippingRate->parcel_weight ?? '');

    $categoriesTree = $categories->map(function ($cat) {
        return [
            'id' => $cat->id,
            'name' => $cat->name,
            'children' => $cat->children->map(function ($sub) {
                return [
                    'id' => $sub->id,
                    'name' => $sub->name,
                    'children' => $sub->children->map(function ($subSub) {
                        return [
                            'id' => $subSub->id,
                            'name' => $subSub->name,
                        ];
                    })->values(),
                ];
            })->values(),
        ];
    })->values();
@endphp

<div class="inventory-edit-page w-full px-3 sm:px-5 py-4 space-y-4">
    <!-- Top Header -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.inventory.index') }}"
               class="h-9 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
                <i class="fas fa-arrow-left text-xs"></i> Back to Inventory
            </a>
            <div class="h-9 w-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-black text-sm shrink-0">
                <i class="fas fa-edit"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-sm font-black text-slate-900 uppercase tracking-tight">Edit Inventory</h1>
                    @if(!empty($item->barcode))
                        <span class="text-[10px] bg-blue-50 text-blue-600 font-black px-2 py-0.5 rounded uppercase tracking-wider">
                            Barcode: {{ $item->barcode }}
                        </span>
                    @endif
                </div>
                <p class="text-xs font-semibold text-slate-500 truncate max-w-2xl">{{ $item->name }}</p>
            </div>
        </div>
    </div>

    @if(session('error'))
        <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
            <i class="fas fa-exclamation-circle text-rose-500"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-semibold space-y-1">
            @foreach($errors->all() as $err)
                <div>&bull; {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('admin.inventory.update', $item->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            <!-- COLUMN 1: Device & Customer Details -->
            <div class="lg:col-span-4 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                    <span class="w-4 h-[1.5px] bg-blue-500"></span> Device & Customer
                </p>

                <div class="space-y-1">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Item Name *</label>
                    <input type="text" name="name" required value="{{ old('name', $item->name) }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 outline-none focus:border-blue-500 focus:bg-white">
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Client Name</label>
                        <input type="text" value="{{ $clientName }}" readonly
                            class="w-full bg-slate-100 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 cursor-not-allowed">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Customer Phone</label>
                        <input type="text" name="customer_phone" value="{{ old('customer_phone', $item->customer_phone) }}"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Customer Email</label>
                    <input type="email" name="customer_email" value="{{ old('customer_email', $item->customer_email) }}"
                        class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Device Type</label>
                        <input type="text" name="device_type" value="{{ old('device_type', $item->device_type) }}"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Operating System</label>
                        <input type="text" name="operating_system" value="{{ old('operating_system', $item->operating_system) }}"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Brand & Model Number</label>
                    <input type="text" name="brand_category" value="{{ old('brand_category', $item->brand_category) }}" placeholder="Brand & Model"
                        class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                </div>

                <div class="space-y-1">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Device Specs</label>
                    <input type="text" name="device_specs" value="{{ old('device_specs', $item->device_specs) }}" placeholder="CPU, RAM, Storage"
                        class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Status</label>
                        <select name="status" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                            <option value="In Stock" {{ old('status', $item->status) === 'In Stock' ? 'selected' : '' }}>IN STOCK</option>
                            <option value="Out of Stock" {{ old('status', $item->status) === 'Out of Stock' ? 'selected' : '' }}>OUT OF STOCK</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Put Away Location</label>
                        <input type="text" name="put_away_location" value="{{ old('put_away_location', $item->put_away_location) }}" placeholder="e.g. 9A/B3"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Serial Number</label>
                    <input type="text" name="serial_number" value="{{ old('serial_number', $item->serial_number) }}" placeholder="Enter serial number"
                        class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                </div>
            </div>

            <!-- COLUMN 2: Category, Stock & Parcel Dimensions -->
            <div class="lg:col-span-4 space-y-4">
                <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-2.5">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                        <span class="w-4 h-[1.5px] bg-emerald-500"></span> Category Hierarchy
                    </p>

                    <input type="hidden" name="category_id" id="inv-category-id" value="{{ old('category_id', $item->category_id) }}">
                    <input type="hidden" name="sub_category_id" id="inv-subcategory-id" value="{{ old('sub_category_id', $item->sub_category_id) }}">
                    <input type="hidden" name="sub_sub_category_id" id="inv-subsubcategory-id" value="{{ old('sub_sub_category_id', $item->sub_sub_category_id) }}">

                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase text-slate-500">Category *</label>
                        <select name="category" id="inv-category-select" required
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                            <option value="">-- Select Category --</option>
                            @foreach($categoriesTree as $cat)
                                <option value="{{ $cat['name'] }}" data-id="{{ $cat['id'] }}"
                                    {{ old('category', $item->category) === $cat['name'] ? 'selected' : '' }}>
                                    {{ $cat['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase text-slate-500">Sub Category</label>
                        <select name="sub_category" id="inv-subcategory-select"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                            <option value="">-- Select Sub Category --</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase text-slate-500">Sub Sub Category</label>
                        <select name="sub_sub_category" id="inv-subsubcategory-select"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                            <option value="">-- Select Sub Sub Category --</option>
                        </select>
                    </div>
                </div>

                <!-- Pricing & Pallet -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Price ($)</label>
                            <input type="number" step="0.01" name="price" value="{{ old('price', $item->price) }}"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-900 outline-none focus:border-blue-500">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Pallet Number</label>
                            <select name="pallet_number" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                                <option value="">-- No Pallet --</option>
                                @foreach($pallets_list as $pallet)
                                    <option value="{{ $pallet->barcode_number }}" {{ old('pallet_number', $item->pallet_number) === $pallet->barcode_number ? 'selected' : '' }}>
                                        {{ $pallet->barcode_number }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Quantity *</label>
                            <input type="number" name="quantity" required min="0" value="{{ old('quantity', $item->quantity) }}"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-900 outline-none focus:border-blue-500">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-blue-600 tracking-wider">Remaining</label>
                            <input type="text" value="{{ $remainingQty }} items" readonly
                                class="w-full bg-blue-50 border border-blue-100 rounded-lg px-2.5 py-1.5 text-xs font-black text-blue-700 outline-none">
                        </div>
                    </div>
                </div>

                <!-- Shipping Parcel Dimensions -->
                <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-2">
                    <div class="flex justify-between items-center">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Parcel Dimensions</p>
                        <span class="text-[10px] font-black text-blue-600 bg-blue-50 px-2 py-0.5 rounded">in / lb</span>
                    </div>
                    <div class="grid grid-cols-4 gap-2">
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-slate-400">L</label>
                            <input type="number" step="0.01" name="parcel_length" value="{{ $parcelLength }}" placeholder="Len"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-bold text-slate-900 text-center outline-none focus:border-blue-500">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-slate-400">W</label>
                            <input type="number" step="0.01" name="parcel_width" value="{{ $parcelWidth }}" placeholder="Wid"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-bold text-slate-900 text-center outline-none focus:border-blue-500">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-slate-400">H</label>
                            <input type="number" step="0.01" name="parcel_height" value="{{ $parcelHeight }}" placeholder="Hgt"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-bold text-slate-900 text-center outline-none focus:border-blue-500">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-slate-400">Wt</label>
                            <input type="number" step="0.01" name="parcel_weight" value="{{ $parcelWeight }}" placeholder="Lbs"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-bold text-slate-900 text-center outline-none focus:border-blue-500">
                        </div>
                    </div>
                </div>
            </div>

            <!-- COLUMN 3: Notes, Barcode & Photos -->
            <div class="lg:col-span-4 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <div class="space-y-1">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Barcode</label>
                    <input type="text" name="barcode" value="{{ old('barcode', $item->barcode) }}"
                        class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-mono font-semibold outline-none focus:border-blue-500">
                </div>

                <div class="space-y-1">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Notes</label>
                    <textarea name="notes" rows="3" placeholder="Item notes..."
                        class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 outline-none focus:border-blue-500">{{ old('notes', $item->notes) }}</textarea>
                </div>

                <div class="space-y-2 pt-2 border-t border-slate-100">
                    <div class="flex justify-between items-center">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                            Repair / Product Photos ({{ count($repairPhotos) }})
                        </p>
                    </div>

                    @if(count($repairPhotos) > 0)
                        <div class="grid grid-cols-3 gap-2 max-h-56 overflow-y-auto p-1">
                            @foreach($repairPhotos as $photoPath)
                                @php
                                    $photoUrl = str_starts_with($photoPath, 'http') ? $photoPath : asset(ltrim($photoPath, '/'));
                                @endphp
                                <label class="relative group block rounded-xl overflow-hidden border border-slate-200 bg-slate-50 cursor-pointer">
                                    <img src="{{ $photoUrl }}" alt="Photo" class="w-full h-20 object-cover">
                                    <div class="px-1.5 py-1 bg-white/95 border-t border-slate-100 flex items-center gap-1 text-[10px] font-bold text-rose-600">
                                        <input type="checkbox" name="removed_existing_repair_photos[]" value="{{ $photoPath }}" class="rounded text-rose-600">
                                        <span>Remove</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Add New Photos</label>
                        <input type="file" name="repair_photos[]" multiple accept="image/*"
                            class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Action Bar -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-5 py-3 flex justify-end items-center gap-3">
            <a href="{{ route('admin.inventory.index') }}"
               class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-black uppercase tracking-wider transition-colors">
                Cancel
            </a>
            <button type="submit"
                class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider shadow-md transition-all">
                <i class="fas fa-save mr-1.5"></i> Update Record
            </button>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    (function () {
        const categoriesTree = @json($categoriesTree);
        const catSelect = document.getElementById('inv-category-select');
        const subSelect = document.getElementById('inv-subcategory-select');
        const subSubSelect = document.getElementById('inv-subsubcategory-select');

        const catIdInput = document.getElementById('inv-category-id');
        const subIdInput = document.getElementById('inv-subcategory-id');
        const subSubIdInput = document.getElementById('inv-subsubcategory-id');

        const initialSub = @json(old('sub_category', $item->sub_category));
        const initialSubSub = @json(old('sub_sub_category', $item->sub_sub_category));

        function refreshSelect2(el) {
            if (window.jQuery && jQuery(el).hasClass('select2-hidden-accessible')) {
                jQuery(el).trigger('change.select2');
            }
        }

        function populateSubCategories(catName, selectedSub) {
            const cat = categoriesTree.find(c => c.name === catName);
            catIdInput.value = cat ? cat.id : '';

            subSelect.innerHTML = '<option value="">-- Select Sub Category --</option>';
            subSubSelect.innerHTML = '<option value="">-- Select Sub Sub Category --</option>';
            subIdInput.value = '';
            subSubIdInput.value = '';

            if (cat && cat.children) {
                cat.children.forEach(sub => {
                    const opt = document.createElement('option');
                    opt.value = sub.name;
                    opt.textContent = sub.name;
                    opt.dataset.id = sub.id;
                    if (selectedSub && selectedSub === sub.name) opt.selected = true;
                    subSelect.appendChild(opt);
                });
            }

            refreshSelect2(subSelect);
            if (selectedSub) {
                populateSubSubCategories(catName, selectedSub, initialSubSub);
            } else {
                refreshSelect2(subSubSelect);
            }
        }

        function populateSubSubCategories(catName, subName, selectedSubSub) {
            const cat = categoriesTree.find(c => c.name === catName);
            const sub = cat && cat.children ? cat.children.find(s => s.name === subName) : null;
            subIdInput.value = sub ? sub.id : '';

            subSubSelect.innerHTML = '<option value="">-- Select Sub Sub Category --</option>';
            subSubIdInput.value = '';

            if (sub && sub.children) {
                sub.children.forEach(ss => {
                    const opt = document.createElement('option');
                    opt.value = ss.name;
                    opt.textContent = ss.name;
                    opt.dataset.id = ss.id;
                    if (selectedSubSub && selectedSubSub === ss.name) opt.selected = true;
                    subSubSelect.appendChild(opt);
                });

                if (selectedSubSub) {
                    const ssObj = sub.children.find(ss => ss.name === selectedSubSub);
                    subSubIdInput.value = ssObj ? ssObj.id : '';
                }
            }

            refreshSelect2(subSubSelect);
        }

        if (catSelect.value) {
            populateSubCategories(catSelect.value, initialSub);
        }

        if (window.jQuery && jQuery.fn.select2) {
            jQuery('select[name="status"], select[name="pallet_number"], #inv-category-select, #inv-subcategory-select, #inv-subsubcategory-select').select2({
                width: '100%'
            });

            jQuery(catSelect).on('change', () => populateSubCategories(catSelect.value, ''));
            jQuery(subSelect).on('change', () => populateSubSubCategories(catSelect.value, subSelect.value, ''));
            jQuery(subSubSelect).on('change', () => {
                const opt = subSubSelect.options[subSubSelect.selectedIndex];
                subSubIdInput.value = opt && opt.dataset.id ? opt.dataset.id : '';
            });
        } else {
            catSelect.addEventListener('change', () => populateSubCategories(catSelect.value, ''));
            subSelect.addEventListener('change', () => populateSubSubCategories(catSelect.value, subSelect.value, ''));
            subSubSelect.addEventListener('change', () => {
                const opt = subSubSelect.options[subSubSelect.selectedIndex];
                subSubIdInput.value = opt && opt.dataset.id ? opt.dataset.id : '';
            });
        }
    })();
</script>
@endsection
