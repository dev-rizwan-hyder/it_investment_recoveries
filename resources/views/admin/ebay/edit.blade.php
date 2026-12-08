@extends('layouts.admin')

@section('title', 'Edit Product - ' . ($product['product_name'] ?? 'Unknown'))

@push('styles')
    <style>
        body { background-color: #f8fafc; }
        .form-field {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .form-label {
            font-size: 0.625rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #475569;
        }
        .form-input, .form-select, .form-textarea {
            width: 100%;
            background-color: white;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: #334155;
            transition: all 0.2s;
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
    </style>
@endpush

@section('content')
<div class="w-full max-w-7xl mx-auto">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <nav class="flex mb-2 space-x-2 text-[10px] font-bold tracking-widest text-slate-400 uppercase">
                <a href="{{ route('admin.ebay-products.index') }}" class="hover:text-indigo-600">Inventory</a>
                <span class="text-slate-300">/</span>
                <span class="text-indigo-600">Edit Product</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Edit: {{ $product['product_name'] ?? 'Product' }}</h1>
            <p class="text-slate-500 mt-1 text-sm font-medium">REF #{{ $product['product_no'] ?? 'N/A' }}</p>
        </div>
        <a href="{{ route('admin.ebay-products.show', ['folder' => $product['folder']]) }}"
           class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all">
            <i class="fas fa-arrow-left mr-2"></i> Cancel
        </a>
    </div>

    <!-- Edit Form -->
    <form action="{{ route('admin.ebay-products.update', ['folder' => $product['folder']]) }}" method="POST" class="space-y-6">
        @csrf
        @method('PATCH')

        <!-- Basic Information Section -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-info-circle text-indigo-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Basic Information</h3>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="form-label">Product Name</label>
                    <input type="text" name="product_name" value="{{ $product['product_name'] ?? '' }}" class="form-input" required>
                </div>
                <div class="form-field">
                    <label class="form-label">Folder Type</label>
                    <input type="text" name="folder_type" value="{{ $product['folder_type'] ?? '' }}" readonly class="form-input bg-slate-50 cursor-not-allowed">
                </div>
                <div class="form-field md:col-span-2">
                    <label class="form-label">Description</label>
                    <textarea name="notes" rows="4" class="form-textarea" placeholder="Add product description...">{{ $product['notes'] ?? '' }}</textarea>
                </div>
            </div>
        </div>

        <!-- Images Section -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-images text-indigo-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Images ({{ count($product['images'] ?? []) }})</h3>
            </div>
            
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                @forelse ($product['images'] ?? [] as $image)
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
                @empty
                    <div class="col-span-full flex h-24 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50/50 text-slate-400">
                        <div class="text-center">
                            <i class="fa-regular fa-image text-xl mb-1 block"></i>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">No Images Uploaded</span>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Column 1: Category & Condition -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-layer-group text-blue-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Category & Condition</h3>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="form-label">Category</label>
                    <input type="text" name="category" value="{{ $product['category'] ?? '' }}" class="form-input">
                </div>
                <div class="form-field">
                    <label class="form-label">Sub Category</label>
                    <input type="text" name="sub_category" value="{{ $product['sub_category'] ?? '' }}" class="form-input">
                </div>
                <div class="form-field">
                    <label class="form-label">Sub Sub Category</label>
                    <input type="text" name="sub_sub_category" value="{{ $product['sub_sub_category'] ?? '' }}" class="form-input">
                </div>
                <div class="form-field">
                    <label class="form-label">Condition</label>
                    <select name="condition" class="form-select">
                        <option value="New" {{ ($product['condition'] ?? '') === 'New' ? 'selected' : '' }}>New</option>
                        <option value="Like New" {{ ($product['condition'] ?? '') === 'Like New' ? 'selected' : '' }}>Like New</option>
                        <option value="Good" {{ ($product['condition'] ?? '') === 'Good' ? 'selected' : '' }}>Good</option>
                        <option value="Fair" {{ ($product['condition'] ?? '') === 'Fair' ? 'selected' : '' }}>Fair</option>
                        <option value="Poor" {{ ($product['condition'] ?? '') === 'Poor' ? 'selected' : '' }}>Poor</option>
                    </select>
                </div>
                <div class="form-field">
                    <label class="form-label">Grade</label>
                    <input type="text" name="grade" value="{{ $product['grade'] ?? '' }}" class="form-input">
                </div>
            </div>
        </div>

        <!-- Column 2: Location & Quantity -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-map-marker-alt text-orange-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Location & Quantity</h3>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" value="{{ $product['location'] ?? '' }}" class="form-input">
                </div>
                <div class="form-field">
                    <label class="form-label">Quantity</label>
                    <input type="number" name="quantity" value="{{ $product['quantity'] ?? 0 }}" class="form-input">
                </div>
            </div>
        </div>

        <!-- Column 3: Value & Pricing -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-dollar-sign text-emerald-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Value & Pricing</h3>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="form-label">Estimated Value ($)</label>
                    <input type="text" name="value" value="{{ $product['value'] ?? $product['estimated_value'] ?? '' }}" class="form-input font-bold text-blue-600">
                </div>
                <div class="form-field">
                    <label class="form-label">Barcode</label>
                    <input type="text" name="barcode" value="{{ $product['barcode'] ?? '' }}" class="form-input font-mono text-xs">
                </div>
            </div>
        </div>

        <!-- Column 4: Specifications -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-ruler text-orange-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Specifications</h3>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="form-label">Serial Number</label>
                    <input type="text" name="serial_number" value="{{ $product['serial_number'] ?? '' }}" class="form-input font-mono">
                </div>
                <div class="form-field">
                    <label class="form-label">Weight (Lbs)</label>
                    <input type="text" name="weight" value="{{ $product['weight'] ?? '' }}" class="form-input">
                </div>
                <div class="form-field">
                    <label class="form-label">Parcel Length</label>
                    <input type="text" name="parcel_length" value="{{ $product['parcel_length'] ?? '' }}" class="form-input">
                </div>
                <div class="form-field">
                    <label class="form-label">Parcel Width</label>
                    <input type="text" name="parcel_width" value="{{ $product['parcel_width'] ?? '' }}" class="form-input">
                </div>
                <div class="form-field">
                    <label class="form-label">Parcel Height</label>
                    <input type="text" name="parcel_height" value="{{ $product['parcel_height'] ?? '' }}" class="form-input">
                </div>
                <div class="form-field">
                    <label class="form-label">Parcel Weight (Lbs)</label>
                    <input type="text" name="parcel_weight" value="{{ $product['parcel_weight'] ?? '' }}" class="form-input">
                </div>
            </div>
        </div>

        <!-- Column 5: Links -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-link text-purple-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Links</h3>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="form-label">eBay Link</label>
                    <input type="text" name="ebay_link" value="{{ $product['ebay_link'] ?? '' }}" class="form-input text-xs">
                </div>
                <div class="form-field">
                    <label class="form-label">Website Link</label>
                    <input type="text" name="website_link" value="{{ $product['website_link'] ?? '' }}" class="form-input text-xs">
                </div>
                <div class="form-field">
                    <label class="form-label">Social Media 1</label>
                    <input type="text" name="social_media_1" value="{{ $product['social_media_1'] ?? '' }}" class="form-input text-xs">
                </div>
                <div class="form-field">
                    <label class="form-label">Social Media 2</label>
                    <input type="text" name="social_media_2" value="{{ $product['social_media_2'] ?? '' }}" class="form-input text-xs">
                </div>
                <div class="form-field md:col-span-2">
                    <label class="form-label">Social Media 3</label>
                    <input type="text" name="social_media_3" value="{{ $product['social_media_3'] ?? '' }}" class="form-input text-xs">
                </div>
            </div>
        </div>

        <!-- Column 6: Notes -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-sticky-note text-amber-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Internal Notes</h3>
            </div>
            
            <div class="form-field">
                <textarea name="notes" rows="5" class="form-textarea font-mono text-sm">{{ $product['notes'] ?? '' }}</textarea>
            </div>
        </div>

        <!-- Submit Button Row -->
        <div class="flex gap-3 justify-end sticky bottom-0 bg-gradient-to-t from-white from-80% to-transparent pt-4">
            <a href="{{ route('admin.ebay-products.show', ['folder' => $product['folder']]) }}"
               class="inline-flex items-center justify-center px-8 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all">
                <i class="fas fa-times mr-2"></i> Cancel
            </a>
            <button type="submit" class="inline-flex items-center justify-center px-8 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-lg shadow-indigo-200 hover:shadow-indigo-300 active:scale-95">
                <i class="fas fa-save mr-2"></i> Save Changes
            </button>
        </div>
    </form>
</div>
@endsection
