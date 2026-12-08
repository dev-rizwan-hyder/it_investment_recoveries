@extends('layouts.admin')

@section('title', 'Product Details - ' . ($product['product_name'] ?? 'Unknown'))

@push('styles')
    <style>
        body { background-color: #f8fafc; }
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
<div class="w-full">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $product['product_name'] ?? 'Product Details' }}</h1>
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

    <div class="max-w-7xl mx-auto">
        <!-- Item Name & Description Section -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="detail-label">Item Name</label>
                    <div class="detail-value">{{ $product['product_name'] ?? '—' }}</div>
                </div>
                <div class="form-field">
                    <label class="detail-label">Folder Name</label>
                    <div class="detail-value">{{ $product['folder_name'] ?? '—' }}</div>
                </div>
            </div>
            @if (!empty($product['notes']))
                <div class="form-field mt-4">
                    <label class="detail-label">Description</label>
                    <div class="detail-value italic min-h-[60px]">{{ $product['notes'] }}</div>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 mb-6">
            <div class="flex items-center gap-2 mb-4 pb-2 border-b border-slate-100">
                <i class="fa-solid fa-images text-indigo-500 text-sm"></i>
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Images ({{ count($product['images']) }})</h2>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                @foreach ($product['images'] as $image)
                    @php
                        $imageUrl = asset('ebay-product/' . rawurlencode($product['folder']) . '/' . rawurlencode($image['filename']));
                        $extension = strtolower(pathinfo($image['filename'], PATHINFO_EXTENSION));
                        $previewable = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                    @endphp
                    <div class="relative aspect-square rounded-lg overflow-hidden border border-slate-100 bg-slate-50 hover:shadow-md transition-all">
                        @if ($previewable)
                            <img src="{{ $imageUrl }}" alt="{{ $image['original_name'] }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center bg-slate-100">
                                <div class="text-center">
                                    <i class="fa-regular fa-file-image text-2xl text-slate-400 block mb-2"></i>
                                    <span class="text-xs font-bold text-slate-500">{{ strtoupper($extension) }}</span>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

    <!-- Product Information Grid -->
    <div class="max-w-7xl mx-auto">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6 mb-6">

        <!-- Column 1: Category & Condition -->
        <div class="space-y-4">
            <div class="space-y-3 bg-white p-4 rounded-2xl border border-slate-200">
                <div class="detail-field">
                    <label class="detail-label">Category</label>
                    <div class="detail-value">{{ $product['category'] ?? '—' }}</div>
                </div>
                <div class="detail-field">
                    <label class="detail-label">Sub Category</label>
                    <div class="detail-value">{{ $product['sub_category'] ?? '—' }}</div>
                </div>
                <div class="detail-field">
                    <label class="detail-label">Sub Sub Category</label>
                    <div class="detail-value">{{ $product['sub_sub_category'] ?? '—' }}</div>
                </div>
            </div>
            <div class="detail-field">
                <label class="detail-label">Condition</label>
                <div class="detail-value">{{ $product['condition'] ?? '—' }}</div>
            </div>
        </div>

        <!-- Column 2: Value & Quantities -->
        <div class="space-y-4">
            <div class="detail-field">
                <label class="detail-label">Estimated Value ($)</label>
                <div class="detail-value font-black text-blue-600">${{ number_format((float)($product['value'] ?? $product['estimated_value'] ?? 0), 2) }}</div>
            </div>
            <div class="grid grid-cols-2 gap-3 bg-white p-4 rounded-2xl border border-slate-200">
                <div class="detail-field">
                    <label class="detail-label">Quantity</label>
                    <div class="detail-value font-black">{{ $product['quantity'] ?? '—' }}</div>
                </div>
                <div class="detail-field">
                    <label class="detail-label">Grade</label>
                    <div class="detail-value">{{ $product['grade'] ?? '—' }}</div>
                </div>
            </div>
        </div>

        <!-- Column 3: Specifications -->
        <div class="space-y-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 space-y-3">
                <div class="detail-field">
                    <label class="detail-label tracking-wider">Folder Type</label>
                    <div class="detail-value">{{ $product['folder_type'] ?? '—' }}</div>
                </div>
                <div class="detail-field">
                    <label class="detail-label tracking-wider">Location</label>
                    <div class="detail-value">{{ $product['location'] ?? '—' }}</div>
                </div>
                <div class="detail-field">
                    <label class="detail-label tracking-wider">Weight (Lbs)</label>
                    <div class="detail-value">{{ !empty($product['weight']) ? $product['weight'] . ' lbs' : '—' }}</div>
                </div>
            </div>
        </div>
    </div>
    </div>

    <!-- Specifications Section -->
    <div class="max-w-7xl mx-auto">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 mb-6">
        <div class="bg-white border border-slate-200 rounded-2xl p-5">
            <h4 class="text-[13px] font-bold text-slate-800 mb-3">Serial Number</h4>
            <div class="detail-value font-mono text-xs">{{ $product['serial_number'] ?? '—' }}</div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5">
            <h4 class="text-[13px] font-bold text-slate-800 mb-3">Barcode</h4>
            <div class="detail-value font-mono text-xs">{{ $product['barcode'] ?? '—' }}</div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5 md:col-span-2">
            <h4 class="text-[13px] font-bold text-slate-800 mb-3">Parcel Dimensions</h4>
            <div class="grid grid-cols-4 gap-3">
                <div class="detail-field">
                    <label class="detail-label">Length</label>
                    <div class="detail-value text-xs">{{ $product['parcel_length'] ?? '—' }}</div>
                </div>
                <div class="detail-field">
                    <label class="detail-label">Width</label>
                    <div class="detail-value text-xs">{{ $product['parcel_width'] ?? '—' }}</div>
                </div>
                <div class="detail-field">
                    <label class="detail-label">Height</label>
                    <div class="detail-value text-xs">{{ $product['parcel_height'] ?? '—' }}</div>
                </div>
                <div class="detail-field">
                    <label class="detail-label">Weight</label>
                    <div class="detail-value text-xs">{{ $product['parcel_weight'] ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>
    </div>

    <!-- Links Section -->
    <div class="max-w-7xl mx-auto">
    @if (!empty($product['ebay_link']) || !empty($product['website_link']) || !empty($product['social_media_1']) || !empty($product['social_media_2']))
        <div class="bg-white border border-slate-200 rounded-2xl p-5 mb-6">
            <h4 class="text-[13px] font-bold text-slate-800 mb-4 flex items-center gap-2">
                <i class="fas fa-link text-blue-500"></i> Links
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @if (!empty($product['ebay_link']))
                    <a href="{{ preg_match('/^https?:\/\//i', $product['ebay_link']) ? $product['ebay_link'] : 'https://' . $product['ebay_link'] }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl hover:bg-indigo-50 hover:border-indigo-200 transition-all">
                        <i class="fa-brands fa-ebay text-amber-600 text-lg"></i>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase">eBay Store</p>
                            <p class="text-sm font-semibold text-indigo-600 truncate">{{ substr($product['ebay_link'], 0, 40) }}...</p>
                        </div>
                    </a>
                @endif
                @if (!empty($product['website_link']))
                    <a href="{{ preg_match('/^https?:\/\//i', $product['website_link']) ? $product['website_link'] : 'https://' . $product['website_link'] }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl hover:bg-indigo-50 hover:border-indigo-200 transition-all">
                        <i class="fa-solid fa-globe text-blue-600 text-lg"></i>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase">Website</p>
                            <p class="text-sm font-semibold text-indigo-600 truncate">{{ substr($product['website_link'], 0, 40) }}...</p>
                        </div>
                    </a>
                @endif
                @if (!empty($product['social_media_1']))
                    <a href="{{ preg_match('/^https?:\/\//i', $product['social_media_1']) ? $product['social_media_1'] : 'https://' . $product['social_media_1'] }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl hover:bg-indigo-50 hover:border-indigo-200 transition-all">
                        <i class="fa-solid fa-share-nodes text-pink-600 text-lg"></i>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase">Social 1</p>
                            <p class="text-sm font-semibold text-indigo-600 truncate">{{ substr($product['social_media_1'], 0, 40) }}...</p>
                        </div>
                    </a>
                @endif
                @if (!empty($product['social_media_2']))
                    <a href="{{ preg_match('/^https?:\/\//i', $product['social_media_2']) ? $product['social_media_2'] : 'https://' . $product['social_media_2'] }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-100 rounded-xl hover:bg-indigo-50 hover:border-indigo-200 transition-all">
                        <i class="fa-solid fa-share-nodes text-purple-600 text-lg"></i>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase">Social 2</p>
                            <p class="text-sm font-semibold text-indigo-600 truncate">{{ substr($product['social_media_2'], 0, 40) }}...</p>
                        </div>
                    </a>
                @endif
            </div>
        </div>
    @endif
    </div>

    <!-- Footer Info -->
    <div class="max-w-7xl mx-auto">
    <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Last Modified</p>
            <p class="text-xs font-bold text-slate-700">{{ $product['created_at_denver'] ?? 'N/A' }}</p>
        </div>
        <a href="{{ route('admin.ebay-products.index') }}" class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all">
            <i class="fas fa-arrow-left mr-2"></i> Back to Inventory
        </a>
    </div>
    </div>
</div>
@endsection
