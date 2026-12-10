@extends('layouts.admin')

@section('title', 'Product Details - ' . ($product['product_name'] ?? 'Unknown'))

@push('styles')
    <style>
        body {
            background-color: #f8fafc;
        }

        .detail-field {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .detail-label {
            font-size: 0.625rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #94a3b8;
        }

        .detail-value {
            width: 100%;
            background-color: white;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: #334155;
            white-space: pre-wrap;
            word-break: break-word;
        }
    </style>
@endpush

@section('content')
    <div class="w-full max-w-7xl mx-auto">
        <!-- Header -->
        <div class="mb-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    {{ $product['product_name'] ?? 'Product Details' }}</h1>
                <p class="text-slate-500 mt-1 text-sm font-medium">REF #{{ $product['product_no'] ?? 'N/A' }}</p>
            </div>
            <div class="flex gap-2 w-full sm:w-auto">
                <a href="{{ route('admin.ebay-products.edit-page', ['folder' => $product['folder']]) }}"
                    class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-lg hover:shadow-indigo-200 active:scale-95">
                    <i class="fas fa-pen-to-square mr-2"></i> Edit
                </a>
                <a href="{{ route('admin.ebay-products.index') }}"
                    class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all">
                    <i class="fas fa-arrow-left mr-2"></i> Back
                </a>
            </div>
        </div>

        <!-- Client Details Section (at top, linked to pallet) -->
        @if (
            !empty($product['client_name']) ||
                !empty($product['client_company']) ||
                !empty($product['client_email']) ||
                !empty($product['client_phone']))
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-user-tie text-blue-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Client Details</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                    @if (!empty($product['client_name']))
                        <div class="form-field">
                            <label class="detail-label">Client Name</label>
                            <div class="detail-value">{{ $product['client_name'] }}</div>
                        </div>
                    @endif
                    @if (!empty($product['client_company']))
                        <div class="form-field">
                            <label class="detail-label">Company</label>
                            <div class="detail-value">{{ $product['client_company'] }}</div>
                        </div>
                    @endif
                    @if (!empty($product['client_email']))
                        <div class="form-field">
                            <label class="detail-label">Email</label>
                            <div class="detail-value"><a href="mailto:{{ $product['client_email'] }}"
                                    class="text-indigo-600 hover:underline">{{ $product['client_email'] }}</a></div>
                        </div>
                    @endif
                    @if (!empty($product['client_phone']))
                        <div class="form-field">
                            <label class="detail-label">Phone</label>
                            <div class="detail-value"><a href="tel:{{ $product['client_phone'] }}"
                                    class="text-indigo-600 hover:underline">{{ $product['client_phone'] }}</a></div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- Barcode Section -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 mb-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-barcode text-purple-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Barcode</h3>
                </div>
                <div class="detail-value font-mono text-sm">{{ $product['barcode'] ?? '—' }}</div>
            </div>

            <!-- Folder Type -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-folder text-orange-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Folder Type</h3>
                </div>
                <div class="detail-value">{{ $product['folder_type'] ?? '—' }}</div>
            </div>
        </div>

        <!-- Item Name & Description Section -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-box text-indigo-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Item Information</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="detail-label">Item Name</label>
                    <div class="detail-value">{{ $product['product_name'] ?? '—' }}</div>
                </div>
                @if (!empty($product['notes']))
                    <div class="form-field">
                        <label class="detail-label">Notes</label>
                        <div class="detail-value italic min-h-[60px]">{{ $product['notes'] }}</div>
                    </div>
                @endif
            </div>

        </div>

        <!-- Category Information -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-layer-group text-blue-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Category</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="detail-label">Category</label>
                    <div class="detail-value">{{ $product['category'] ?? '—' }}</div>
                </div>
                <div class="form-field">
                    <label class="detail-label">Sub Category</label>
                    <div class="detail-value">{{ $product['sub_category'] ?? '—' }}</div>
                </div>
                <div class="form-field">
                    <label class="detail-label">Sub Sub Category</label>
                    <div class="detail-value">{{ $product['sub_sub_category'] ?? '—' }}</div>
                </div>
            </div>
        </div>

        <!-- Condition, Grade, Location -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6 mb-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-sparkles text-emerald-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Condition</h3>
                </div>
                <div class="detail-value">{{ $product['condition'] ?? '—' }}</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-star text-amber-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Grade</h3>
                </div>
                <div class="detail-value">{{ $product['grade'] ?? '—' }}</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-map-pin text-red-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Location</h3>
                </div>
                <div class="detail-value">{{ $product['location'] ?? '—' }}</div>
            </div>
        </div>

        <!-- Value, Quantity, Weight -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6 mb-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-dollar-sign text-green-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Estimated Value</h3>
                </div>
                <div class="detail-value font-black text-blue-600">
                    ${{ number_format((float) ($product['value'] ?? ($product['estimated_value'] ?? 0)), 2) }}</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-cubes text-indigo-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Quantity</h3>
                </div>
                <div class="detail-value font-black text-lg">{{ $product['quantity'] ?? '—' }}</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-weight text-slate-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Weight</h3>
                </div>
                <div class="detail-value">{{ !empty($product['weight']) ? $product['weight'] . ' lbs' : '—' }}</div>
            </div>
        </div>

        <!-- Serial Number & Notes -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 mb-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-hashtag text-cyan-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Serial Number</h3>
                </div>
                <div class="detail-value font-mono text-xs">{{ $product['serial_number'] ?? '—' }}</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-clipboard text-teal-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Intake Employee</h3>
                </div>
                <div class="detail-value">{{ $product['user'] ?? '—' }}</div>
            </div>
        </div>

        <!-- Parcel Dimensions -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-box-open text-orange-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Parcel Dimensions</h3>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="detail-label">Length</label>
                    <div class="detail-value text-sm">{{ $product['parcel_length'] ?? '—' }}</div>
                </div>
                <div class="form-field">
                    <label class="detail-label">Width</label>
                    <div class="detail-value text-sm">{{ $product['parcel_width'] ?? '—' }}</div>
                </div>
                <div class="form-field">
                    <label class="detail-label">Height</label>
                    <div class="detail-value text-sm">{{ $product['parcel_height'] ?? '—' }}</div>
                </div>
                <div class="form-field">
                    <label class="detail-label">Weight</label>
                    <div class="detail-value text-sm">{{ $product['parcel_weight'] ?? '—' }}</div>
                </div>
            </div>
        </div>

        <!-- Links Section -->
        @if (
            !empty($product['ebay_link']) ||
                !empty($product['website_link']) ||
                !empty($product['social_media_1']) ||
                !empty($product['social_media_2']) ||
                !empty($product['social_media_3']))
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-link text-purple-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Links</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @if (!empty($product['ebay_link']))
                        <a href="{{ preg_match('/^https?:\/\//i', $product['ebay_link']) ? $product['ebay_link'] : 'https://' . $product['ebay_link'] }}"
                            target="_blank" rel="noopener noreferrer"
                            class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl hover:bg-indigo-50 hover:border-indigo-200 transition-all">
                            <i class="fa-brands fa-ebay text-amber-600 text-lg"></i>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase">eBay Link</p>
                                <p class="text-sm font-semibold text-indigo-600 truncate">
                                    {{ substr($product['ebay_link'], 0, 40) }}...</p>
                            </div>
                        </a>
                    @endif
                    @if (!empty($product['website_link']))
                        <a href="{{ preg_match('/^https?:\/\//i', $product['website_link']) ? $product['website_link'] : 'https://' . $product['website_link'] }}"
                            target="_blank" rel="noopener noreferrer"
                            class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl hover:bg-indigo-50 hover:border-indigo-200 transition-all">
                            <i class="fa-solid fa-globe text-blue-600 text-lg"></i>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase">Website Link</p>
                                <p class="text-sm font-semibold text-indigo-600 truncate">
                                    {{ substr($product['website_link'], 0, 40) }}...</p>
                            </div>
                        </a>
                    @endif
                    @if (!empty($product['social_media_1']))
                        <a href="{{ preg_match('/^https?:\/\//i', $product['social_media_1']) ? $product['social_media_1'] : 'https://' . $product['social_media_1'] }}"
                            target="_blank" rel="noopener noreferrer"
                            class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl hover:bg-indigo-50 hover:border-indigo-200 transition-all">
                            <i class="fa-solid fa-share-nodes text-pink-600 text-lg"></i>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase">Social Media Link</p>
                                <p class="text-sm font-semibold text-indigo-600 truncate">
                                    {{ substr($product['social_media_1'], 0, 40) }}...</p>
                            </div>
                        </a>
                    @endif
                    @if (!empty($product['social_media_2']))
                        <a href="{{ preg_match('/^https?:\/\//i', $product['social_media_2']) ? $product['social_media_2'] : 'https://' . $product['social_media_2'] }}"
                            target="_blank" rel="noopener noreferrer"
                            class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl hover:bg-indigo-50 hover:border-indigo-200 transition-all">
                            <i class="fa-solid fa-share-nodes text-purple-600 text-lg"></i>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase">Social Media Link</p>
                                <p class="text-sm font-semibold text-indigo-600 truncate">
                                    {{ substr($product['social_media_2'], 0, 40) }}...</p>
                            </div>
                        </a>
                    @endif
                    @if (!empty($product['social_media_3']))
                        <a href="{{ preg_match('/^https?:\/\//i', $product['social_media_3']) ? $product['social_media_3'] : 'https://' . $product['social_media_3'] }}"
                            target="_blank" rel="noopener noreferrer"
                            class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl hover:bg-indigo-50 hover:border-indigo-200 transition-all">
                            <i class="fa-solid fa-share-nodes text-indigo-600 text-lg"></i>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase">Social Media Link</p>
                                <p class="text-sm font-semibold text-indigo-600 truncate">
                                    {{ substr($product['social_media_3'], 0, 40) }}...</p>
                            </div>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        <!-- Images Section (at the end, full width) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-images text-indigo-500 text-sm"></i>
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Images
                    ({{ count($product['images']) }})</h2>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                @forelse ($product['images'] as $image)
                    @php
                        $imageUrl = asset(
                            'ebay-product/' . rawurlencode($product['folder']) . '/' . rawurlencode($image['filename']),
                        );
                        $extension = strtolower(pathinfo($image['filename'], PATHINFO_EXTENSION));
                        $previewable = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                    @endphp
                    <div
                        class="relative aspect-square rounded-lg overflow-hidden border border-slate-100 bg-slate-50 hover:shadow-md transition-all">
                        @if ($previewable)
                            <img src="{{ $imageUrl }}" alt="{{ $image['original_name'] }}"
                                class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center bg-slate-100">
                                <div class="text-center">
                                    <i class="fa-regular fa-file-image text-2xl text-slate-400 block mb-2"></i>
                                    <span class="text-xs font-bold text-slate-500">{{ strtoupper($extension) }}</span>
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div
                        class="col-span-full flex h-24 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50/50 text-slate-400">
                        <div class="text-center">
                            <i class="fa-regular fa-image text-xl mb-1 block"></i>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">No Images
                                Uploaded</span>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Footer -->
        <div
            class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
            <div>
                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Last Modified</p>
                <p class="text-xs font-bold text-slate-700">{{ $product['created_at_denver'] ?? 'N/A' }}</p>
            </div>
            <a href="{{ route('admin.ebay-products.index') }}"
                class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>
@endsection

        <!-- Images Section (at the end, full width) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-images text-indigo-500 text-sm"></i>
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Images
                    ({{ count($product['images']) }})</h2>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                @forelse ($product['images'] as $image)
                    @php
                        $imageUrl = asset(
                            'ebay-product/' . rawurlencode($product['folder']) . '/' . rawurlencode($image['filename']),
                        );
                        $extension = strtolower(pathinfo($image['filename'], PATHINFO_EXTENSION));
                        $previewable = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                    @endphp
                    <div
                        class="relative aspect-square rounded-lg overflow-hidden border border-slate-100 bg-slate-50 hover:shadow-md transition-all">
                        @if ($previewable)
                            <img src="{{ $imageUrl }}" alt="{{ $image['original_name'] }}"
                                class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center bg-slate-100">
                                <div class="text-center">
                                    <i class="fa-regular fa-file-image text-2xl text-slate-400 block mb-2"></i>
                                    <span class="text-xs font-bold text-slate-500">{{ strtoupper($extension) }}</span>
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div
                        class="col-span-full flex h-24 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50/50 text-slate-400">
                        <div class="text-center">
                            <i class="fa-regular fa-image text-xl mb-1 block"></i>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">No Images
                                Uploaded</span>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Footer -->
        <div
            class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
            <div>
                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Last Modified</p>
                <p class="text-xs font-bold text-slate-700">{{ $product['created_at_denver'] ?? 'N/A' }}</p>
            </div>
            <a href="{{ route('admin.ebay-products.index') }}"
                class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>
@endsection
