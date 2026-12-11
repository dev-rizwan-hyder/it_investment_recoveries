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
<div class="w-full max-w-8xl mx-auto">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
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

        @if ($errors->any())
        <div class="bg-red-50 border border-red-200 rounded-2xl p-4 mb-4">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-circle-exclamation text-red-500 mt-1 flex-shrink-0"></i>
                <div>
                    <h4 class="font-bold text-red-700 text-sm mb-2">Please fix the following errors:</h4>
                    <ul class="list-disc list-inside space-y-1 text-sm text-red-600">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        <!-- Client Details Section -->
        @if (!empty($product['client_name']) || !empty($product['client_company']) || !empty($product['client_email']) || !empty($product['client_phone']))
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-user-tie text-blue-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Client Details</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                @if (!empty($product['client_name']))
                <div class="form-field">
                    <label class="form-label">Client Name</label>
                    <input type="text" value="{{ $product['client_name'] ?? '' }}" class="form-input bg-slate-50 cursor-not-allowed" readonly>
                </div>
                @endif
                @if (!empty($product['client_company']))
                <div class="form-field">
                    <label class="form-label">Company</label>
                    <input type="text" value="{{ $product['client_company'] ?? '' }}" class="form-input bg-slate-50 cursor-not-allowed" readonly>
                </div>
                @endif
                @if (!empty($product['client_email']))
                <div class="form-field">
                    <label class="form-label">Email</label>
                    <input type="email" value="{{ $product['client_email'] ?? '' }}" class="form-input bg-slate-50 cursor-not-allowed" readonly>
                </div>
                @endif
                @if (!empty($product['client_phone']))
                <div class="form-field">
                    <label class="form-label">Phone</label>
                    <input type="tel" value="{{ $product['client_phone'] ?? '' }}" class="form-input bg-slate-50 cursor-not-allowed" readonly>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- Barcode & Folder Type -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-barcode text-purple-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Barcode</h3>
                </div>
                <div class="form-field">
                    <input type="text" name="barcode" value="{{ $product['barcode'] ?? '' }}" class="form-input font-mono text-sm">
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-folder text-orange-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Folder Type</h3>
                </div>
                <div class="form-field">
                    <input type="text" name="folder_type" value="{{ $product['folder_type'] ?? '' }}" readonly class="form-input bg-slate-50 cursor-not-allowed">
                </div>
            </div>
        </div>

        <!-- Item Information (Product Name, Folder Name, Description) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-box text-indigo-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Item Information</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="form-label">Product Name</label>
                    <input type="text" name="product_name" value="{{ $product['product_name'] ?? '' }}" class="form-input" required>
                </div>
                <div class="form-field">
                    <label class="form-label">Folder Name</label>
                    <input type="text" name="folder_name" value="{{ $product['folder_name'] ?? '' }}" class="form-input" readonly>
                </div>
            </div>
            <div class="form-field mt-4">
                <label class="form-label">Description</label>
                <textarea name="notes" rows="4" class="form-textarea" placeholder="Add product description...">{{ $product['notes'] ?? '' }}</textarea>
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

        <!-- Category Information -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-layer-group text-blue-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Category</h3>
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
            </div>
        </div>

        <!-- Condition, Grade, Location -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-sparkles text-emerald-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Condition</h3>
                </div>
                <div class="form-field">
                    <select name="condition" class="form-select">
                        <option value="">Select Condition</option>
                        <option value="New" {{ ($product['condition'] ?? '') === 'New' ? 'selected' : '' }}>New</option>
                        <option value="Like New" {{ ($product['condition'] ?? '') === 'Like New' ? 'selected' : '' }}>Like New</option>
                        <option value="Good" {{ ($product['condition'] ?? '') === 'Good' ? 'selected' : '' }}>Good</option>
                        <option value="Fair" {{ ($product['condition'] ?? '') === 'Fair' ? 'selected' : '' }}>Fair</option>
                        <option value="Poor" {{ ($product['condition'] ?? '') === 'Poor' ? 'selected' : '' }}>Poor</option>
                        @if (!empty($product['condition']) && !in_array($product['condition'], ['New', 'Like New', 'Good', 'Fair', 'Poor']))
                            <option value="{{ $product['condition'] }}" selected>{{ $product['condition'] }} (Legacy)</option>
                        @endif
                    </select>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-star text-amber-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Grade</h3>
                </div>
                <div class="form-field">
                    <input type="text" name="grade" value="{{ $product['grade'] ?? '' }}" class="form-input">
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-map-pin text-red-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Location</h3>
                </div>
                <div class="form-field">
                    <input type="text" name="location" value="{{ $product['location'] ?? '' }}" class="form-input">
                </div>
            </div>
        </div>

        <!-- Estimated Value, Quantity, Weight -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-dollar-sign text-green-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Estimated Value</h3>
                </div>
                <div class="form-field">
                    <input type="text" name="value" value="{{ $product['value'] ?? $product['estimated_value'] ?? '' }}" class="form-input font-bold text-blue-600">
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-cubes text-indigo-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Quantity</h3>
                </div>
                <div class="form-field">
                    <input type="number" name="quantity" value="{{ $product['quantity'] ?? 0 }}" class="form-input font-black text-lg">
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-weight text-slate-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Weight</h3>
                </div>
                <div class="form-field">
                    <input type="text" name="weight" value="{{ $product['weight'] ?? '' }}" class="form-input" placeholder="in lbs">
                </div>
            </div>
        </div>

        <!-- Serial Number & Intake Employee -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-hashtag text-cyan-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Serial Number</h3>
                </div>
                <div class="form-field">
                    <input type="text" name="serial_number" value="{{ $product['serial_number'] ?? '' }}" class="form-input font-mono text-xs">
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                    <i class="fa-solid fa-clipboard text-teal-500 text-sm"></i>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Intake Employee</h3>
                </div>
                <div class="form-field">
                    <input type="text" name="user" value="{{ $product['user'] ?? '' }}" class="form-input" readonly>
                </div>
            </div>
        </div>

        <!-- Parcel Dimensions -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-box-open text-orange-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Parcel Dimensions</h3>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="form-label">Length</label>
                    <input type="text" name="parcel_length" value="{{ $product['parcel_length'] ?? '' }}" class="form-input">
                </div>
                <div class="form-field">
                    <label class="form-label">Width</label>
                    <input type="text" name="parcel_width" value="{{ $product['parcel_width'] ?? '' }}" class="form-input">
                </div>
                <div class="form-field">
                    <label class="form-label">Height</label>
                    <input type="text" name="parcel_height" value="{{ $product['parcel_height'] ?? '' }}" class="form-input">
                </div>
                <div class="form-field">
                    <label class="form-label">Weight</label>
                    <input type="text" name="parcel_weight" value="{{ $product['parcel_weight'] ?? '' }}" class="form-input">
                </div>
            </div>
        </div>

        <!-- Links Section -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b border-slate-100">
                <i class="fa-solid fa-link text-purple-500 text-sm"></i>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Links</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                <div class="form-field">
                    <label class="form-label">eBay Link</label>
                    <input type="url" name="ebay_link" value="{{ $product['ebay_link'] ?? '' }}" class="form-input" placeholder="https://...">
                </div>
                <div class="form-field">
                    <label class="form-label">Website Link</label>
                    <input type="url" name="website_link" value="{{ $product['website_link'] ?? '' }}" class="form-input" placeholder="https://...">
                </div>
                <div class="form-field">
                    <label class="form-label">Social Media 1</label>
                    <input type="url" name="social_media_1" value="{{ $product['social_media_1'] ?? '' }}" class="form-input" placeholder="https://...">
                </div>
                <div class="form-field">
                    <label class="form-label">Social Media 2</label>
                    <input type="url" name="social_media_2" value="{{ $product['social_media_2'] ?? '' }}" class="form-input" placeholder="https://...">
                </div>
                <div class="form-field">
                    <label class="form-label">Social Media 3</label>
                    <input type="url" name="social_media_3" value="{{ $product['social_media_3'] ?? '' }}" class="form-input" placeholder="https://...">
                </div>
            </div>
        </div>

        <!-- Submit Buttons -->
        <div class="flex gap-3 pt-6 border-t border-slate-100">
            <button type="submit" class="flex-1 inline-flex items-center justify-center px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-lg hover:shadow-indigo-200 active:scale-95">
                <i class="fas fa-check mr-2"></i> Save Changes
            </button>
            <a href="{{ route('admin.ebay-products.show', ['folder' => $product['folder']]) }}" class="inline-flex items-center justify-center px-6 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all">
                <i class="fas fa-times mr-2"></i> Cancel
            </a>
        </div>
    </form>
</div>
@endsection

<script>
// Wait for DOM to be ready
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form');
    if (!form) {
        console.error('Form not found');
        return;
    }
    
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        e.stopPropagation();
        
        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Saving...';
        
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });
            
            const data = await response.json();
            console.log('Response:', data);
            
            if (data.success === true) {
                // Show success message
                const successMsg = document.createElement('div');
                successMsg.className = 'fixed top-4 right-4 bg-emerald-50 border border-emerald-200 rounded-lg p-4 shadow-lg z-50 flex items-center gap-2';
                successMsg.innerHTML = `
                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                    <span class="text-emerald-700 font-semibold">${data.message || 'Saved successfully'}</span>
                `;
                document.body.appendChild(successMsg);
                
                // Redirect after 1 second
                setTimeout(() => {
                    window.location.href = '{{ route('admin.ebay-products.show', ['folder' => $product['folder']]) }}';
                }, 1000);
            } else if (data.errors) {
                // Validation errors
                const errorMessages = Object.entries(data.errors)
                    .map(([field, messages]) => `${field}: ${Array.isArray(messages) ? messages.join(', ') : messages}`)
                    .join('\n');
                alert('Please fix these errors:\n\n' + errorMessages);
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            } else {
                alert('Error: ' + (data.message || 'Failed to save product'));
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        } catch (error) {
            console.error('Form submission error:', error);
            alert('An error occurred. Please try again.\n\nError: ' + error.message);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });
});
</script>
