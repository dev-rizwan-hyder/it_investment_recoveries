@extends('layouts.admin')

@section('content')
@php
    $repairPhotos = is_array($item->repair_photos) ? $item->repair_photos : (json_decode((string) $item->repair_photos, true) ?: []);
    $photosPaths  = is_array($item->photos_paths) ? $item->photos_paths : (json_decode((string) $item->photos_paths, true) ?: []);
    $allPhotos    = array_values(array_unique(array_filter(array_merge($repairPhotos, $photosPaths))));
    $remainingQty = max(0, (int) $item->quantity - (int) ($item->reuse_quantity ?? 0));
    $statusBadge  = ($item->status ?? '') === 'In Stock'
        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
        : 'bg-rose-50 text-rose-700 border-rose-200';
@endphp

<div class="w-full px-3 sm:px-5 py-4 space-y-4">
    <!-- Top Header -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="h-9 w-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-black text-sm shrink-0">
                <i class="fas fa-eye"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                     <h1 class="text-sm font-black text-slate-900 uppercase tracking-tight">Inventory Details</h1>
                    <span class="text-[10px] bg-indigo-50 text-indigo-700 border border-indigo-200 font-black px-2 py-0.5 rounded uppercase tracking-wider">
                        INV #{{ $item->id }}
                    </span>
                    @if(!empty($item->barcode))
                        <span class="text-[10px] bg-blue-50 text-blue-600 font-black px-2 py-0.5 rounded uppercase tracking-wider">
                            Barcode: {{ $item->barcode }}
                        </span>
                    @endif
                    @if(!empty($item->is_synced_to_store))
                        <a href="{{ $storeProductUrl }}" target="_blank" rel="noopener"
                           class="text-[10px] bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-black px-2 py-0.5 rounded uppercase tracking-wider inline-flex items-center gap-1">
                            <i class="fas fa-store text-[9px]"></i> Store Front <i class="fas fa-external-link-alt text-[8px]"></i>
                        </a>
                    @endif
                </div>
                <p class="text-xs font-semibold text-slate-500 truncate max-w-2xl mt-0.5">{{ $item->name }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($invoiceData))
                <a href="{{ $invoiceData['view_url'] }}"
                   class="h-9 px-3.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
                    <i class="fas fa-file-invoice-dollar"></i> Invoice #{{ $invoiceData['invoice_number'] }}
                </a>
            @else
                <a href="{{ $createInvoiceUrl }}"
                   class="h-9 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
                    <i class="fas fa-plus-circle"></i> Create Invoice
                </a>
            @endif

            <a href="{{ route('admin.inventory.edit-modal', $item->id) }}"
               class="h-9 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
                <i class="fas fa-edit"></i> Edit Item
            </a>

            <a href="{{ route('admin.inventory.index') }}"
               class="h-9 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
                <i class="fas fa-arrow-left text-xs"></i> Back to Inventory
            </a>
        </div>
    </div>

    <!-- 3-Column Details Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        <!-- COLUMN 1: Device & Customer -->
        <div class="lg:col-span-4 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                <span class="w-4 h-[1.5px] bg-blue-500"></span> Device & Customer
            </p>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Client Name</p>
                    <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800">{{ $clientName ?: ($item->technician ?: '-') }}</div>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Customer Phone</p>
                    <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800">{{ $item->customer_phone ?: '-' }}</div>
                </div>
            </div>

            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Customer Email</p>
                <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800">{{ $item->customer_email ?: '-' }}</div>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Device Type</p>
                    <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800">{{ $item->device_type ?: '-' }}</div>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Operating System</p>
                    <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800">{{ $item->operating_system ?: '-' }}</div>
                </div>
            </div>

            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Brand & Model Number</p>
                <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800">{{ $item->brand_category ?: trim(($item->brand ?? '') . ' ' . ($item->model ?? '')) ?: '-' }}</div>
            </div>

            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Device Specs</p>
                <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800 break-words whitespace-pre-wrap leading-relaxed">{{ $item->device_specs ?: '-' }}</div>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Status</p>
                    <span class="mt-0.5 inline-flex px-2.5 py-1 rounded-lg border text-xs font-bold uppercase tracking-wider {{ $statusBadge }}">
                        {{ $item->status ?: 'In Stock' }}
                    </span>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Put Away Location</p>
                    <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-800">{{ $item->put_away_location ?: '-' }}</div>
                </div>
            </div>

            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Serial Number</p>
                <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800 break-words">{{ $item->serial_number ?: '-' }}</div>
            </div>

            @if(!empty($item->ebay_link) || !empty($item->website_link))
                <div class="pt-3 border-t border-slate-100 space-y-2">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">E-commerce Links</p>
                    @if(!empty($item->ebay_link))
                        <div>
                            <p class="text-[10px] font-bold uppercase text-slate-400">eBay Link</p>
                            <a href="{{ $item->ebay_link }}" target="_blank" rel="noopener" class="text-xs font-semibold text-blue-600 hover:underline break-all">{{ $item->ebay_link }}</a>
                        </div>
                    @endif
                    @if(!empty($item->website_link))
                        <div>
                            <p class="text-[10px] font-bold uppercase text-slate-400">Website Link</p>
                            <a href="{{ $item->website_link }}" target="_blank" rel="noopener" class="text-xs font-semibold text-blue-600 hover:underline break-all">{{ $item->website_link }}</a>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <!-- COLUMN 2: Category, Pricing, Dimensions & Invoice -->
        <div class="lg:col-span-4 space-y-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-2.5">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                    <span class="w-4 h-[1.5px] bg-emerald-500"></span> Category Hierarchy
                </p>
                <div>
                    <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Category</p>
                    <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800">{{ $item->category ?: '-' }}</div>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Sub Category</p>
                        <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800">{{ $item->sub_category ?: '-' }}</div>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Sub Sub Category</p>
                        <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800">{{ $item->sub_sub_category ?: '-' }}</div>
                    </div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Price ($)</p>
                        <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-900">${{ number_format((float) ($item->price ?? 0), 2) }}</div>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Pallet Number</p>
                        <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-800">{{ $item->pallet_number ?: '-- No Pallet --' }}</div>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Purchase Cost ($)</p>
                    <div class="mt-0.5 grid grid-cols-2 gap-2.5">
                        <div class="bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-900">{{ $item->purchase_cost_percent !== null ? rtrim(rtrim(number_format((float) $item->purchase_cost_percent, 2), '0'), '.') . '%' : '—' }}</div>
                        <div class="bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-900">{{ $item->purchase_cost !== null ? '$' . number_format((float) $item->purchase_cost, 2) : '—' }}</div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-slate-100">
                    <div>
                        <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Quantity</p>
                        <div class="mt-0.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-900">{{ (int) ($item->quantity ?? 0) }}</div>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold uppercase text-blue-500 tracking-wider">Remaining</p>
                        <div class="mt-0.5 bg-blue-50 border border-blue-100 rounded-lg px-2.5 py-1.5 text-xs font-black text-blue-700">{{ $remainingQty }} items</div>
                    </div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-2">
                <div class="flex justify-between items-center">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Parcel Dimensions</p>
                    <span class="text-[10px] font-black text-blue-600 bg-blue-50 px-2 py-0.5 rounded">in / lb</span>
                </div>
                <div class="grid grid-cols-4 gap-2">
                    <div class="text-center bg-slate-50 border border-slate-200 rounded-lg p-1.5">
                        <p class="text-[9px] font-black uppercase text-slate-400">L</p>
                        <p class="text-xs font-bold text-slate-900">{{ $shippingRate->parcel_length ?? '-' }}</p>
                    </div>
                    <div class="text-center bg-slate-50 border border-slate-200 rounded-lg p-1.5">
                        <p class="text-[9px] font-black uppercase text-slate-400">W</p>
                        <p class="text-xs font-bold text-slate-900">{{ $shippingRate->parcel_width ?? '-' }}</p>
                    </div>
                    <div class="text-center bg-slate-50 border border-slate-200 rounded-lg p-1.5">
                        <p class="text-[9px] font-black uppercase text-slate-400">H</p>
                        <p class="text-xs font-bold text-slate-900">{{ $shippingRate->parcel_height ?? '-' }}</p>
                    </div>
                    <div class="text-center bg-slate-50 border border-slate-200 rounded-lg p-1.5">
                        <p class="text-[9px] font-black uppercase text-slate-400">Wt</p>
                        <p class="text-xs font-bold text-slate-900">{{ $shippingRate->parcel_weight ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-2">
                <div class="flex justify-between items-center">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                        <span class="w-4 h-[1.5px] bg-amber-500"></span> Sales Invoice
                    </p>
                    @if(!empty($invoiceData))
                        <span class="text-[10px] font-black px-2 py-0.5 rounded uppercase {{ $invoiceData['status_badge_class'] }}">
                            {{ $invoiceData['status_label'] }}
                        </span>
                    @endif
                </div>

                @if(!empty($invoiceData))
                    <div class="text-xs space-y-1 text-slate-700">
                        <div><span class="font-bold">Invoice #:</span> {{ $invoiceData['invoice_number'] }}</div>
                        <div><span class="font-bold">Customer:</span> {{ $invoiceData['customer_name'] ?: '-' }}</div>
                        <div><span class="font-bold">Total:</span> ${{ number_format((float) $invoiceData['total'], 2) }}</div>
                        <div class="pt-2 flex gap-2">
                            <a href="{{ $invoiceData['view_url'] }}" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 font-bold hover:bg-blue-100">View Invoice</a>
                            <a href="{{ $invoiceData['print_url'] }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200">Print</a>
                        </div>
                    </div>
                @else
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span>No sales invoice linked yet.</span>
                        <a href="{{ $createInvoiceUrl }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700">Create Invoice</a>
                    </div>
                @endif
            </div>
        </div>

        <!-- COLUMN 3: Notes & Photos -->
        <div class="lg:col-span-4 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Notes / Additional Notes</p>
                <div class="mt-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs italic font-medium text-slate-700 min-h-[70px] whitespace-pre-wrap">{{ $item->notes ?: 'No notes provided for this item.' }}</div>
            </div>

            <div class="space-y-2 pt-2 border-t border-slate-100">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                    Photos & Media ({{ count($allPhotos) }})
                </p>

                @if(count($allPhotos) > 0)
                    <div class="grid grid-cols-3 gap-2 max-h-80 overflow-y-auto p-1">
                        @foreach($allPhotos as $photoPath)
                            @php
                                $photoUrl = str_starts_with($photoPath, 'http') ? $photoPath : asset(ltrim($photoPath, '/'));
                            @endphp
                            <a href="{{ $photoUrl }}" target="_blank" rel="noopener"
                               class="block rounded-xl overflow-hidden border border-slate-200 bg-slate-50 hover:border-blue-400 transition-colors">
                                <img src="{{ $photoUrl }}" alt="Photo" loading="lazy" class="w-full h-24 object-cover">
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="p-6 rounded-xl border border-dashed border-slate-200 text-center text-xs text-slate-400 font-semibold">
                        No photos attached.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
