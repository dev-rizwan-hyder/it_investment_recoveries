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
        <a href="{{ route('admin.inventory.index') }}"
               class="h-9 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
                <i class="fas fa-arrow-left text-xs"></i> Back to Inventory
            </a>
    </div>

    @if(session('error'))
        <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
            <i class="fas fa-exclamation-circle text-rose-500"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-semibold space-y-1.5">
            @foreach($errors->all() as $err)
                <div>&bull; {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('admin.inventory.update', $item->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            <!-- COLUMN 1: Device & Customer Details -->
            <div class="lg:col-span-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                    <span class="w-4 h-[1.5px] bg-blue-500"></span> Device & Customer
                </p>

                <div class="space-y-1.5">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Item Name *</label>
                    <input type="text" name="name" required value="{{ old('name', $item->name) }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs font-bold text-slate-900 outline-none focus:border-blue-500 focus:bg-white">
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Client Name</label>
                        <input type="text" id="client-name-field" value="{{ $clientName }}" readonly
                            class="w-full bg-slate-100 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 cursor-not-allowed">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Client Phone</label>
                        <input type="text" name="customer_phone" value="{{ old('customer_phone', $item->customer_phone) }}"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Client Email</label>
                    <input type="email" name="customer_email" value="{{ old('customer_email', $item->customer_email) }}"
                        class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Device Type</label>
                        <input type="text" name="device_type" value="{{ old('device_type', $item->device_type) }}"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Operating System</label>
                        <input type="text" name="operating_system" value="{{ old('operating_system', $item->operating_system) }}"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Brand & Model Number</label>
                    <input type="text" name="brand_category" value="{{ old('brand_category', $item->brand_category) }}" placeholder="Brand & Model"
                        class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                </div>

                <div class="space-y-1.5">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Device Specs</label>
                    <textarea name="device_specs" rows="4" placeholder="CPU, RAM, Storage"
                        class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">{{ old('device_specs', $item->device_specs) }}</textarea>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Status</label>
                        <select name="status" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                            <option value="In Stock" {{ old('status', $item->status) === 'In Stock' ? 'selected' : '' }}>IN STOCK</option>
                            <option value="Out of Stock" {{ old('status', $item->status) === 'Out of Stock' ? 'selected' : '' }}>OUT OF STOCK</option>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Put Away Location</label>
                        <input type="text" name="put_away_location" value="{{ old('put_away_location', $item->put_away_location) }}" placeholder="e.g. 9A/B3"
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Serial Number</label>
                    <input type="text" name="serial_number" value="{{ old('serial_number', $item->serial_number) }}" placeholder="Enter serial number"
                        class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                </div>

                <!-- Refurb/E-commerce Links -->
                <div class="space-y-2.5">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1.5">
                        <span class="w-4 h-[1.5px] bg-indigo-500"></span> Link Refurb/E-commerce Item
                    </p>

                    <!-- Current Linked Status -->
                    <div id="linked-status-box" class="hidden p-3 rounded-lg border-2 border-green-200 bg-green-50">
                        <div class="flex items-center gap-2 mb-2">
                            <i class="fas fa-check-circle text-green-600 text-lg"></i>
                            <span class="text-sm font-bold text-green-700">Item Linked</span>
                        </div>
                        <div class="text-xs text-green-600 font-semibold space-y-1">
                            <div>REF # <span id="linked-ref-display">—</span></div>
                            <div>Barcode: <span id="linked-barcode-display">—</span></div>
                            <div>Serial #: <span id="linked-serial-display">—</span></div>
                            <div id="linked-links-display" class="hidden pt-1 space-y-0.5 break-all"></div>
                            <div id="linked-client-details" class="text-xs text-green-700 font-semibold mt-2 pt-2 border-t border-green-300 space-y-1 hidden">
                                <div><strong>Client:</strong> <span id="linked-client-name">—</span></div>
                                <div><strong>Company:</strong> <span id="linked-client-company">—</span></div>
                                <div><strong>Email:</strong> <span id="linked-client-email">—</span></div>
                                <div><strong>Phone:</strong> <span id="linked-client-phone">—</span></div>
                            </div>
                        </div>
                        <button type="button" id="unlink-btn" class="mt-2 text-xs font-bold text-rose-600 hover:text-rose-700 underline">
                            <i class="fas fa-times-circle mr-1"></i> Unlink Item
                        </button>
                    </div>

                    <!-- Search for new item -->
                    <div class="relative">
                        <input type="text" id="ebay-link-search" autocomplete="off" placeholder="Search product # or pallet/barcode..."
                            class="w-full bg-white border border-slate-200 rounded-xl pl-9 pr-3 py-2.5 text-sm font-semibold outline-none focus:border-blue-400">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 text-xs pointer-events-none"></i>
                    </div>
                    <div id="ebay-link-results" class="max-h-44 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg divide-y divide-slate-100"></div>
                    <div class="space-y-0.5">
                        <label class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Barcode</label>
                        <input type="text" id="edit-barcode-input" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-sm font-mono font-semibold outline-none focus:border-blue-400">
                    </div>
                    <input type="hidden" id="edit-linked-product-no">
                    <input type="hidden" name="lot_info" id="lot-info-input" value="{{ old('lot_info', $item->lot_info ?? '') }}">
                </div>
            </div>

            <!-- COLUMN 2: Category, Stock & Parcel Dimensions -->
            <div class="lg:col-span-4 space-y-4">
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-2.5">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                        <span class="w-4 h-[1.5px] bg-emerald-500"></span> Category Hierarchy
                    </p>

                    <input type="hidden" name="category_id" id="inv-category-id" value="{{ old('category_id', $item->category_id) }}">
                    <input type="hidden" name="sub_category_id" id="inv-subcategory-id" value="{{ old('sub_category_id', $item->sub_category_id) }}">
                    <input type="hidden" name="sub_sub_category_id" id="inv-subsubcategory-id" value="{{ old('sub_sub_category_id', $item->sub_sub_category_id) }}">

                    <div class="space-y-1.5">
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

                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase text-slate-500">Sub Category</label>
                        <select name="sub_category" id="inv-subcategory-select"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                            <option value="">-- Select Sub Category --</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase text-slate-500">Sub Sub Category</label>
                        <select name="sub_sub_category" id="inv-subsubcategory-select"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold outline-none focus:border-blue-500 focus:bg-white">
                            <option value="">-- Select Sub Sub Category --</option>
                        </select>
                    </div>
                </div>

                <!-- Pricing & Pallet -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                       <div class="space-y-1.5 pt-2 border-t border-slate-100">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Purchase Cost ($)</label>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="relative">
                                <input type="number" step="0.01" min="0" name="purchase_cost_percent" id="inv-purchase-cost-percent"
                                    value="{{ old('purchase_cost_percent', $item->purchase_cost_percent) }}" placeholder="By %"
                                    class="w-full bg-white border border-slate-200 rounded-lg pl-2.5 pr-7 py-1.5 text-xs font-black text-slate-900 outline-none focus:border-blue-500">
                                <span class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">%</span>
                            </div>
                            <div class="relative">
                                <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">$</span>
                                <input type="number" step="0.01" min="0" name="purchase_cost" id="inv-purchase-cost"
                                    value="{{ old('purchase_cost', $item->purchase_cost) }}" placeholder="Amount"
                                    class="w-full bg-white border border-slate-200 rounded-lg pl-6 pr-2.5 py-1.5 text-xs font-black text-slate-900 outline-none focus:border-blue-500">
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Price ($)</label>
                            <input type="number" step="0.01" name="price" id="inv-price" value="{{ old('price', $item->price) }}"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-900 outline-none focus:border-blue-500">
                        </div>
                        <div class="space-y-1.5">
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
                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Quantity *</label>
                            <input type="number" name="quantity" required min="0" value="{{ old('quantity', $item->quantity) }}"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-900 outline-none focus:border-blue-500">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold uppercase text-blue-600 tracking-wider">Remaining</label>
                            <input type="text" value="{{ $remainingQty }} items" readonly
                                class="w-full bg-blue-50 border border-blue-100 rounded-lg px-2.5 py-1.5 text-xs font-black text-blue-700 outline-none">
                        </div>
                    </div>
                </div>

                <!-- Shipping Parcel Dimensions -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-2.5">
                    <div class="flex justify-between items-center">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Parcel Dimensions</p>
                        <span class="text-[10px] font-black text-blue-600 bg-blue-50 px-2 py-0.5 rounded">in / lb</span>
                    </div>
                    <div class="grid grid-cols-4 gap-2">
                        <div class="space-y-1.5">
                            <label class="text-[9px] font-black uppercase text-slate-400">L</label>
                            <input type="number" step="0.01" name="parcel_length" value="{{ $parcelLength }}" placeholder="Len"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-bold text-slate-900 text-center outline-none focus:border-blue-500">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-[9px] font-black uppercase text-slate-400">W</label>
                            <input type="number" step="0.01" name="parcel_width" value="{{ $parcelWidth }}" placeholder="Wid"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-bold text-slate-900 text-center outline-none focus:border-blue-500">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-[9px] font-black uppercase text-slate-400">H</label>
                            <input type="number" step="0.01" name="parcel_height" value="{{ $parcelHeight }}" placeholder="Hgt"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-bold text-slate-900 text-center outline-none focus:border-blue-500">
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-[9px] font-black uppercase text-slate-400">Wt</label>
                            <input type="number" step="0.01" name="parcel_weight" value="{{ $parcelWeight }}" placeholder="Lbs"
                                class="w-full bg-white border border-slate-200 rounded-lg px-2 py-1.5 text-xs font-bold text-slate-900 text-center outline-none focus:border-blue-500">
                        </div>
                    </div>
                </div>
                <!-- Direct Links -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-2.5">
                    <p class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Direct Links (Optional)</p>
                    
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">eBay Link</label>
                        <input type="url" name="ebay_link" value="{{ old('ebay_link', $item->ebay_link ?? '') }}" placeholder="https://..."
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Website Link</label>
                        <input type="url" name="website_link" value="{{ old('website_link', $item->website_link ?? '') }}" placeholder="https://..."
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>
                </div>
            </div>

            <!-- COLUMN 3: Notes & Photos -->
            <div class="lg:col-span-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Notes / Additional Notes</label>
                    <textarea name="notes" rows="3" placeholder="Item notes..."
                        class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 outline-none focus:border-blue-500">{{ old('notes', $item->notes) }}</textarea>
                </div>

                <div class="space-y-2 pt-2 border-t border-slate-100">

                    @if(count($repairPhotos) > 0)
                        <div class="pt-2 border-t border-slate-100">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">
                                Existing Photos ({{ count($repairPhotos) }})
                            </p>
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
                        </div>
                    @endif
                    <div class="space-y-1.5 pt-2 border-t border-slate-100">
                        <label class="text-[10px] font-bold uppercase text-slate-500 tracking-wider">Add New Photos</label>
                        <input type="file" name="repair_photos[]" multiple accept="image/*"
                            class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    <!-- Social Media Links -->
                    <div class="space-y-2">
                        <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Social Media 1</p>
                        <input type="url" name="social_media_1" value="{{ old('social_media_1', $item->social_media_1 ?? '') }}" placeholder="https://..."
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>

                    <div class="space-y-2">
                        <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Social Media 2</p>
                        <input type="url" name="social_media_2" value="{{ old('social_media_2', $item->social_media_2 ?? '') }}" placeholder="https://..."
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
                    </div>

                    <div class="space-y-2">
                        <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Social Media 3</p>
                        <input type="url" name="social_media_3" value="{{ old('social_media_3', $item->social_media_3 ?? '') }}" placeholder="https://..."
                            class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blue-500">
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
    // Purchase Cost: % and $ amount stay in sync with each other, based on Price.
    (function () {
        const priceInput = document.getElementById('inv-price');
        const percentInput = document.getElementById('inv-purchase-cost-percent');
        const costInput = document.getElementById('inv-purchase-cost');
        if (!priceInput || !percentInput || !costInput) return;

        const num = (v) => {
            const n = parseFloat(v);
            return Number.isFinite(n) ? n : null;
        };
        const round2 = (n) => (Math.round(n * 100) / 100).toFixed(2);

        // % typed -> amount = price * % / 100
        function updateCostFromPercent() {
            const price = num(priceInput.value);
            const percent = num(percentInput.value);
            if (percentInput.value === '') return;
            if (price === null || percent === null) return;
            costInput.value = round2(price * percent / 100);
        }

        // amount typed -> % = amount / price * 100
        function updatePercentFromCost() {
            const price = num(priceInput.value);
            const cost = num(costInput.value);
            if (costInput.value === '') { percentInput.value = ''; return; }
            if (!price || cost === null) return;
            percentInput.value = round2(cost / price * 100);
        }

        percentInput.addEventListener('input', updateCostFromPercent);
        costInput.addEventListener('input', updatePercentFromCost);
        // Price changed -> keep the % and recalculate the amount
        priceInput.addEventListener('input', function () {
            if (percentInput.value !== '') updateCostFromPercent();
            else if (costInput.value !== '') updatePercentFromCost();
        });
    })();
</script>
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

        function populateSubCategories(catName, selectedSub, selectedSubSub = initialSubSub) {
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
                populateSubSubCategories(catName, selectedSub, selectedSubSub);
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

        // Set Category / Sub / Sub Sub from a linked item (matched by id first, then by name).
        // The item's `category` may hold the deepest level name, so fall back to a tree-wide search.
        window.setInventoryCategoryPath = function (item, overwrite) {
            if (!item || (!overwrite && catSelect.value)) return;
            const same = (a, b) => String(a ?? '').trim().toLowerCase() === String(b ?? '').trim().toLowerCase();
            const pick = (list, id, name) => (list || []).find(n => id && String(n.id) === String(id))
                || (list || []).find(n => name && same(n.name, name));

            let cat = pick(categoriesTree, item.category_id, item.category);
            let sub = cat ? pick(cat.children, item.sub_category_id, item.sub_category) : null;
            let subSub = sub ? pick(sub.children, item.sub_sub_category_id, item.sub_sub_category) : null;

            if (!cat) {
                const names = [item.sub_sub_category, item.sub_category, item.category].filter(Boolean);
                outer:
                for (const c of categoriesTree) {
                    for (const s of (c.children || [])) {
                        if (names.some(n => same(s.name, n))) { cat = c; sub = s; subSub = pick(s.children, item.sub_sub_category_id, item.sub_sub_category); break outer; }
                        const ss = (s.children || []).find(x => names.some(n => same(x.name, n)));
                        if (ss) { cat = c; sub = s; subSub = ss; break outer; }
                    }
                }
            }
            if (!cat) return;

            catSelect.value = cat.name;
            refreshSelect2(catSelect);
            populateSubCategories(cat.name, sub ? sub.name : '', subSub ? subSub.name : '');
        };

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

    // ---- Refurb/E-commerce linking ----
    const LINK_FIELDS = {
        serial_number: 'serial_number',
        put_away_location: 'location',
        ebay_link: 'ebay_link',
        website_link: 'website_link',
        social_media_1: 'social_media_1',
        social_media_2: 'social_media_2',
        social_media_3: 'social_media_3',
        parcel_length: 'parcel_length',
        parcel_width: 'parcel_width',
        parcel_height: 'parcel_height',
        parcel_weight: 'parcel_weight',
    };

    function escapeHtml(v) {
        return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function setText(id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = value || '—';
    }

    // Show linked item in the status box, and copy its data into the form.
    // overwrite=true (user picked an item): linked values replace form values.
    // overwrite=false (page load): only empty form fields are filled.
    function applyLinkedItem(item, overwrite) {
        // Treat junk placeholder strings saved by older forms as empty
        Object.keys(item).forEach(k => {
            if (typeof item[k] === 'string' && ['undefined', 'null'].includes(item[k].trim().toLowerCase())) item[k] = '';
        });
        document.getElementById("edit-linked-product-no").value = "REF #" + item.id;
        document.getElementById("edit-barcode-input").value = item.barcode || '';
        document.getElementById("lot-info-input").value = "Refurb/E-commerce Product #" + item.id;

        setText("linked-ref-display", item.id);
        setText("linked-barcode-display", item.barcode);
        setText("linked-serial-display", item.serial_number);

        const links = [
            ['eBay', item.ebay_link], ['Website', item.website_link],
            ['Social 1', item.social_media_1], ['Social 2', item.social_media_2], ['Social 3', item.social_media_3],
        ].filter(([, url]) => url);
        const linksBox = document.getElementById("linked-links-display");
        linksBox.innerHTML = links.map(([label, url]) =>
            `<div>${label}: <a href="${escapeHtml(url)}" target="_blank" rel="noopener" class="underline">${escapeHtml(url)}</a></div>`
        ).join('');
        linksBox.classList.toggle('hidden', links.length === 0);

        const hasClient = item.client_name || item.client_company || item.client_email || item.client_phone;
        if (hasClient) {
            setText("linked-client-name", item.client_name);
            setText("linked-client-company", item.client_company);
            setText("linked-client-email", item.client_email);
            setText("linked-client-phone", item.client_phone);
        }
        document.getElementById("linked-client-details").classList.toggle('hidden', !hasClient);
        document.getElementById("linked-status-box").classList.remove('hidden');

        if (window.setInventoryCategoryPath) window.setInventoryCategoryPath(item, overwrite);

        Object.entries(LINK_FIELDS).forEach(([inputName, key]) => {
            const input = document.querySelector(`[name="${inputName}"]`);
            const value = item[key];
            if (!input || value === undefined || value === null || value === '') return;
            if (overwrite || !input.value) input.value = value;
        });

        if (overwrite) {
            const clientNameField = document.getElementById("client-name-field");
            if (clientNameField && item.client_name) clientNameField.value = item.client_name;
            const emailField = document.querySelector('input[name="customer_email"]');
            const phoneField = document.querySelector('input[name="customer_phone"]');
            if (emailField && item.client_email) emailField.value = item.client_email;
            if (phoneField && item.client_phone) phoneField.value = item.client_phone;
        }
    }

    const currentInventoryId = window.location.pathname.split('/').find(part => /^\d+$/.test(part)) || '';

    // Load the already-linked product on page load
    (function () {
        const lotInfo = document.getElementById("lot-info-input")?.value || '';
        const match = lotInfo.match(/Refurb\/E-commerce Product #(\d+)/);
        if (!match) return;
        const productNo = match[1];

        fetch(`/admin/inventory/search-ebay-items?q=${encodeURIComponent(productNo)}&inventory_id=${currentInventoryId}`)
            .then(res => res.json())
            .then(data => {
                const item = (data.items || []).find(i => String(i.id) === productNo);
                if (item) applyLinkedItem(item, false);
            })
            .catch(err => console.error("Failed to load linked product:", err));
    })();

    // Handle unlink button
    document.getElementById("unlink-btn")?.addEventListener("click", () => {
        if (confirm("Are you sure you want to unlink this item?")) {
            document.getElementById("lot-info-input").value = "";
            document.getElementById("edit-linked-product-no").value = "";
            document.getElementById("edit-barcode-input").value = "";
            document.getElementById("linked-status-box").classList.add('hidden');
            document.getElementById("ebay-link-search").value = "";
            document.getElementById("ebay-link-results").innerHTML = "";
        }
    });

    // Search for Refurb/E-commerce items to link
    let linkSearchResults = {};
    document.getElementById("ebay-link-search")?.addEventListener("input", (e) => {
        const query = e.target.value.trim();
        const resultsDiv = document.getElementById("ebay-link-results");
        if (!query) {
            resultsDiv.innerHTML = "";
            return;
        }

        fetch(`/admin/inventory/search-ebay-items?q=${encodeURIComponent(query)}&inventory_id=${currentInventoryId}`)
            .then(res => res.json())
            .then(data => {
                if (!data.items || data.items.length === 0) {
                    resultsDiv.innerHTML = '<div class="p-3 text-xs text-slate-500 text-center">No items found</div>';
                    return;
                }

                linkSearchResults = {};
                data.items.forEach(item => { linkSearchResults[item.id] = item; });

                resultsDiv.innerHTML = data.items.map(item => `
                    <div class="ebay-link-option p-3 hover:bg-blue-50 cursor-pointer transition-colors flex items-center justify-between" data-id="${escapeHtml(item.id)}">
                        <div>
                            <div class="font-bold text-xs text-slate-800"><span class="bg-slate-900 text-white px-2 py-0.5 rounded text-[11px] mr-2">REF #${escapeHtml(item.id)}</span>${escapeHtml(item.name)}</div>
                            <div class="text-[11px] text-slate-500 mt-1">Barcode: ${escapeHtml(item.barcode || '—')}${item.serial_number && item.serial_number !== 'undefined' ? ` · Serial: ${escapeHtml(item.serial_number)}` : ''}</div>
                            ${item.client_name ? `<div class="text-[10px] text-slate-600 font-semibold mt-1"><strong>Client:</strong> ${escapeHtml(item.client_name)}</div>` : ''}
                        </div>
                        ${item.is_linked ? '<div class="text-green-600 text-lg font-bold">✓</div>' : ''}
                    </div>
                `).join("");

                resultsDiv.querySelectorAll(".ebay-link-option").forEach(opt => {
                    opt.addEventListener("click", () => {
                        const item = linkSearchResults[opt.dataset.id];
                        if (!item) return;
                        applyLinkedItem(item, true);
                        document.getElementById("ebay-link-search").value = "";
                        resultsDiv.innerHTML = "";
                    });
                });
            })
            .catch(err => console.error("Search error:", err));
    });
</script>
@endsection
