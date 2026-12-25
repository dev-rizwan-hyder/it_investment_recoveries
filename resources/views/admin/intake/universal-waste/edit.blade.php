@extends('layouts.admin')

@section('content')
<div class="w-full animate-in fade-in duration-500">
    <!-- Header -->
    <div class="mb-8 flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
        <div>
            <h1 class="text-3xl font-black text-slate-900">Edit Universal Waste Items</h1>
            <p class="mt-2 text-sm text-slate-500">Update items from this intake submission</p>
        </div>
        <a href="{{ route('admin.universal-waste-entries.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 text-white px-4 py-2 font-semibold hover:bg-slate-800 transition-colors">
            <i class="fas fa-arrow-left text-sm"></i>
            Back to Listing
        </a>
    </div>

    <!-- Main Form -->
    <form id="waste-edit-form" method="POST" action="{{ route('admin.universal-waste-entries.update', ['id' => $items[0]['id'] ?? 0]) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="item_id" value="{{ $items[0]['id'] ?? 0 }}">

        <!-- Items Section -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="mb-6 flex items-center justify-between">
                <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-box text-emerald-600"></i>
                    Items (<span id="items-count">{{ count($items) }}</span>)
                </h2>
            </div>

            <div id="waste-edit-items-list" class="space-y-4">
                @forelse($items as $index => $item)
                    <div class="p-5 bg-slate-50 border border-slate-200 rounded-2xl relative group" data-index="{{ $index }}">
                        <div class="absolute top-4 right-4 text-slate-400 bg-white rounded-full w-7 h-7 flex items-center justify-center text-xs font-bold border border-slate-200">{{ $index + 1 }}</div>

                        <!-- Name/Brand/Model Row -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pr-8">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Item Name/Description</label>
                                <input type="text" class="waste-edit-name w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" placeholder="e.g., Laptop" value="{{ $item['name'] ?? '' }}">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Brand</label>
                                <input type="text" class="waste-edit-brand w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" placeholder="e.g., Dell" value="{{ $item['brand'] ?? '' }}">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Model</label>
                                <input type="text" class="waste-edit-model w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" placeholder="e.g., Latitude" value="{{ $item['model'] ?? '' }}">
                            </div>
                        </div>

                        <!-- Serial Numbers Row -->
                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 pr-8">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Previous Asset Tag SN</label>
                                <div class="flex gap-1.5">
                                    <input type="text" class="waste-edit-prev-tag flex-1 p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-mono font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" placeholder="e.g., AT123456" value="{{ $item['previous_asset_tag'] ?? '' }}">
                                    <button type="button" class="gen-waste-serial-btn bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="{{ $index }}" data-field="prev_tag" title="Generate">
                                        <i class="fas fa-magic text-xs"></i> Gen
                                    </button>
                                    <button type="button" class="scan-waste-serial-btn bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="{{ $index }}" data-field="prev_tag" title="Scan Barcode">
                                        <i class="fas fa-camera text-xs"></i> Scan
                                    </button>
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Manufacture Serial Number</label>
                                <div class="flex gap-1.5">
                                    <input type="text" class="waste-edit-mfg-serial flex-1 p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-mono font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" placeholder="e.g., MSN789012" value="{{ $item['manufacture_serial'] ?? '' }}">
                                    <button type="button" class="gen-waste-serial-btn bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="{{ $index }}" data-field="mfg_serial" title="Generate">
                                        <i class="fas fa-magic text-xs"></i> Gen
                                    </button>
                                    <button type="button" class="scan-waste-serial-btn bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="{{ $index }}" data-field="mfg_serial" title="Scan Barcode">
                                        <i class="fas fa-camera text-xs"></i> Scan
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- ITIR Serial -->
                        <div class="mt-4 space-y-1.5 pr-8">
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">ITIR Asset Serial Number</label>
                            <div class="flex gap-1.5">
                                <input type="text" class="waste-edit-itir-serial flex-1 p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-mono font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" placeholder="e.g., ABC123XYZ" value="{{ $item['itir_serial'] ?? $item['serial_number'] ?? '' }}">
                                <button type="button" class="gen-waste-serial-btn bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="{{ $index }}" data-field="itir_serial" title="Generate">
                                    <i class="fas fa-magic text-xs"></i> Gen
                                </button>
                                <button type="button" class="scan-waste-serial-btn bg-green-50 hover:bg-green-100 text-green-700 border border-green-200 px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1 whitespace-nowrap" data-index="{{ $index }}" data-field="itir_serial" title="Scan Barcode">
                                    <i class="fas fa-camera text-xs"></i> Scan
                                </button>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mt-4 pt-4 border-t border-slate-200">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Description</label>
                                <input type="text" class="waste-edit-description w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" placeholder="e.g., Mixed Electronics" value="{{ $item['description'] ?? '' }}">
                            </div>
                        </div>

                        <!-- Quantities Row: Total Qty, Reuse Qty, Scrap Qty -->
                        <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div class="bg-emerald-50 rounded-lg p-3 border border-emerald-200">
                                <p class="text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Total Quantity</p>
                                <input type="number" min="0" step="1" class="waste-edit-count w-full bg-transparent border-none outline-none text-lg font-black text-emerald-700 p-0" placeholder="0" value="{{ $item['estimated_item_count'] ?? $item['quantity'] ?? 0 }}">
                            </div>
                            <div class="bg-blue-50 rounded-lg p-3 border border-blue-200">
                                <p class="text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Reuse Qty</p>
                                <input type="number" min="0" class="waste-edit-reuse-qty w-full bg-transparent border-none outline-none text-lg font-black text-blue-700 p-0" value="{{ $item['reuse_quantity'] ?? 0 }}">
                            </div>
                            <div class="bg-orange-50 rounded-lg p-3 border border-orange-200">
                                <p class="text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Scrap Qty</p>
                                <input type="number" min="0" class="waste-edit-scrap-qty w-full bg-transparent border-none outline-none text-lg font-black text-orange-700 p-0" value="{{ $item['scrap_quantity'] ?? 0 }}">
                            </div>
                        </div>

                        <!-- Weight Row: Gross Weight, Tare Weight, Calculated Net -->
                        <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div class="bg-white border border-slate-200 rounded-lg p-3">
                                <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-2">Gross Weight (lbs)</p>
                                <input type="number" step="0.01" min="0" class="waste-edit-gross w-full bg-transparent border-none outline-none text-lg font-black text-slate-800 p-0" placeholder="0.00" value="{{ number_format($item['gross_weight'] ?? 0, 2) }}">
                            </div>
                            <div class="bg-white border border-slate-200 rounded-lg p-3">
                                <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-2">Tare Weight (lbs)</p>
                                <input type="number" step="0.01" min="0" class="waste-edit-tare w-full bg-transparent border-none outline-none text-lg font-black text-slate-800 p-0" placeholder="0.00" value="{{ number_format($item['tare_weight'] ?? 0, 2) }}">
                            </div>
                            <div class="bg-blue-600 rounded-lg p-3">
                                <p class="text-xs font-black text-blue-200 uppercase tracking-wider mb-2">Calculated Net</p>
                                <p class="waste-edit-net-display text-lg font-black text-white">{{ number_format(max(0, ($item['gross_weight'] ?? 0) - ($item['tare_weight'] ?? 0)), 2) }} lbs</p>
                            </div>
                        </div>

                        <!-- Weight Distribution Row: Reuse Wt, Scrap Wt, Transferred -->
                        <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div class="bg-emerald-50 rounded-lg p-3 border border-emerald-200">
                                <p class="text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Reuse Wt (lbs)</p>
                                <input type="number" step="0.01" min="0" class="waste-edit-reuse-wt w-full bg-transparent border-none outline-none text-lg font-black text-emerald-700 p-0" value="{{ number_format($item['reuse_weight'] ?? 0, 2) }}">
                            </div>
                            <div class="bg-orange-50 rounded-lg p-3 border border-orange-200">
                                <p class="text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Scrap Wt (lbs)</p>
                                <input type="number" step="0.01" min="0" class="waste-edit-scrap-wt w-full bg-transparent border-none outline-none text-lg font-black text-orange-700 p-0" value="{{ number_format($item['scrap_weight'] ?? 0, 2) }}">
                            </div>
                            <div class="bg-purple-50 rounded-lg p-3 border border-purple-200">
                                <p class="text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Transferred</p>
                                <p class="text-lg font-black text-purple-700">{{ $item['transferred_quantity'] ?? 0 }}</p>
                            </div>
                        </div>

                        <!-- Category Section -->
                        <div class="mt-4 pt-4 border-t border-slate-200 grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Category</label>
                                <select class="waste-edit-category w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" data-index="{{ $index }}">
                                    <option value="">Select Category</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" data-category-name="{{ $cat->name }}" {{ ($item['category'] ?? '') === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Sub Category</label>
                                <select class="waste-edit-sub-category w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" data-index="{{ $index }}">
                                    <option value="">Select Sub Category</option>
                                </select>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Sub Sub Category</label>
                                <select class="waste-edit-sub-sub-category w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" data-index="{{ $index }}">
                                    <option value="">Select Sub Sub Category</option>
                                </select>
                            </div>
                        </div>

                        <!-- Location & Notes -->
                        <div class="mt-4 pt-4 border-t border-slate-200 space-y-3">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Put-away Location</label>
                                <input type="text" class="waste-edit-location w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" placeholder="e.g., Warehouse A, Shelf 2" value="{{ $item['item_placement'] ?? $item['put_away_location'] ?? '' }}">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Notes / Additional Notes</label>
                                <textarea rows="2" class="waste-edit-notes w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none resize-none" placeholder="Enter notes...">{{ $item['notes'] ?? '' }}</textarea>
                            </div>
                        </div>

                        <!-- Barcode -->
                        <div class="mt-4 pt-4 border-t border-slate-200">
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Barcode</p>
                            <span class="inline-flex items-center rounded-lg border border-slate-300 bg-slate-900 px-3 py-1.5 text-xs font-black tracking-wide text-white">
                                #{{ $item['barcode'] ?? 'N/A' }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-8 text-center">
                        <i class="fas fa-inbox text-4xl text-slate-300 mb-4 block"></i>
                        <p class="text-slate-500 font-semibold">No items found</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- E-waste Intake Employee - Shared for all items -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">E-waste Intake Employee</label>
                <input type="text" id="waste-intake-emp-shared" class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700 focus:border-emerald-500 focus:outline-none" placeholder="Employee name or ID" value="{{ $items[0]['universal_waste_employee'] ?? $items[0]['intake_employee'] ?? '' }}">
            </div>
        </div>

        <!-- Totals Section -->
        <div class="bg-gradient-to-r from-emerald-50 to-blue-50 border border-emerald-200 rounded-2xl p-6 shadow-sm">
            <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2 mb-6">
                <i class="fas fa-chart-pie text-emerald-600"></i>
                Summary Totals
            </h2>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="bg-white rounded-lg p-3.5 border border-emerald-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Total Quantity</p>
                    <p class="text-2xl font-black text-emerald-600" id="total-qty">
                        @php
                            $totalQty = 0;
                            foreach($items as $item) {
                                $totalQty += (int)($item['estimated_item_count'] ?? $item['quantity'] ?? 0);
                            }
                            echo $totalQty;
                        @endphp
                    </p>
                    <p class="text-xs text-slate-500 mt-1">PCS</p>
                </div>

                <div class="bg-white rounded-lg p-3.5 border border-blue-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Reuse Quantity</p>
                    <p class="text-2xl font-black text-blue-600" id="reuse-qty">
                        @php
                            $reuseQty = 0;
                            foreach($items as $item) {
                                $reuseQty += (int)($item['reuse_quantity'] ?? 0);
                            }
                            echo $reuseQty;
                        @endphp
                    </p>
                    <p class="text-xs text-slate-500 mt-1">PCS</p>
                </div>

                <div class="bg-white rounded-lg p-3.5 border border-orange-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Scrap Quantity</p>
                    <p class="text-2xl font-black text-orange-600" id="scrap-qty">
                        @php
                            $scrapQty = 0;
                            foreach($items as $item) {
                                $scrapQty += (int)($item['scrap_quantity'] ?? 0);
                            }
                            echo $scrapQty;
                        @endphp
                    </p>
                    <p class="text-xs text-slate-500 mt-1">PCS</p>
                </div>

                <div class="bg-white rounded-lg p-3.5 border border-purple-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Net Available</p>
                    <p class="text-2xl font-black text-purple-600" id="net-available">
                        @php echo max(0, $totalQty - $reuseQty - $scrapQty); @endphp
                    </p>
                    <p class="text-xs text-slate-500 mt-1">PCS</p>
                </div>
            </div>

            <div class="mt-6 pt-6 border-t border-emerald-200 grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="bg-white rounded-lg p-3.5 border border-emerald-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Total Weight</p>
                    <p class="text-2xl font-black text-emerald-600" id="total-weight">
                        @php
                            $totalWeight = 0;
                            foreach($items as $item) {
                                $totalWeight += (float)($item['weight'] ?? 0);
                            }
                            echo number_format($totalWeight, 2);
                        @endphp
                    </p>
                    <p class="text-xs text-slate-500 mt-1">Lbs</p>
                </div>

                <div class="bg-white rounded-lg p-3.5 border border-blue-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Reuse Weight</p>
                    <p class="text-2xl font-black text-blue-600" id="reuse-weight">
                        @php
                            $reuseWeight = 0;
                            foreach($items as $item) {
                                $reuseWeight += (float)($item['reuse_weight'] ?? 0);
                            }
                            echo number_format($reuseWeight, 2);
                        @endphp
                    </p>
                    <p class="text-xs text-slate-500 mt-1">Lbs</p>
                </div>

                <div class="bg-white rounded-lg p-3.5 border border-orange-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Scrap Weight</p>
                    <p class="text-2xl font-black text-orange-600" id="scrap-weight">
                        @php
                            $scrapWeight = 0;
                            foreach($items as $item) {
                                $scrapWeight += (float)($item['scrap_weight'] ?? 0);
                            }
                            echo number_format($scrapWeight, 2);
                        @endphp
                    </p>
                    <p class="text-xs text-slate-500 mt-1">Lbs</p>
                </div>

                <div class="bg-white rounded-lg p-3.5 border border-purple-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Net Weight</p>
                    <p class="text-2xl font-black text-purple-600" id="net-weight">
                        @php echo number_format(max(0, $totalWeight - $reuseWeight - $scrapWeight), 2); @endphp
                    </p>
                    <p class="text-xs text-slate-500 mt-1">Lbs</p>
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-emerald-200">
                <p class="text-sm text-slate-600 font-medium">
                    <strong>{{ count($items) }}</strong> item{{ count($items) !== 1 ? 's' : '' }} in this intake
                </p>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-wrap gap-3 justify-center">
            <a href="{{ route('admin.universal-waste-entries.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-900 px-6 py-2 font-semibold transition-colors">
                <i class="fas fa-times"></i>
                Cancel
            </a>
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-2 font-semibold transition-colors">
                <i class="fas fa-save"></i>
                Save Changes
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script src="{{ asset('js/admin/intake/universal-waste-intake.js') }}?v={{ @filemtime(public_path('js/admin/intake/universal-waste-intake.js')) }}"></script>
<script>
// Categories data - passed from controller
const categoriesData = {!! json_encode($categories->map(function($cat) {
    return [
        'id' => $cat->id,
        'name' => $cat->name,
        'children' => $cat->children->map(function($child) {
            return [
                'id' => $child->id,
                'name' => $child->name,
                'children' => $child->children->map(function($grandchild) {
                    return ['id' => $grandchild->id, 'name' => $grandchild->name];
                })->values()
            ];
        })->values()
    ];
})) !!};

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('waste-edit-form');
    const itemsList = document.getElementById('waste-edit-items-list');

    // Handle category change
    itemsList.addEventListener('change', function(e) {
        if (e.target.classList.contains('waste-edit-category')) {
            const index = e.target.dataset.index;
            const categoryId = e.target.value;
            const row = itemsList.querySelector(`[data-index="${index}"]`);
            
            const subCategorySelect = row.querySelector('.waste-edit-sub-category');
            const subSubCategorySelect = row.querySelector('.waste-edit-sub-sub-category');
            
            // Clear subcategories
            subCategorySelect.innerHTML = '<option value="">Select Sub Category</option>';
            subSubCategorySelect.innerHTML = '<option value="">Select Sub Sub Category</option>';
            
            if (categoryId) {
                const category = categoriesData.find(c => c.id == categoryId);
                if (category && category.children.length > 0) {
                    category.children.forEach(child => {
                        const option = document.createElement('option');
                        option.value = child.id;
                        option.textContent = child.name;
                        subCategorySelect.appendChild(option);
                    });
                }
            }
        }
        
        if (e.target.classList.contains('waste-edit-sub-category')) {
            const index = e.target.dataset.index;
            const subCategoryId = e.target.value;
            const row = itemsList.querySelector(`[data-index="${index}"]`);
            
            const categorySelect = row.querySelector('.waste-edit-category');
            const categoryId = categorySelect.value;
            const subSubCategorySelect = row.querySelector('.waste-edit-sub-sub-category');
            
            // Clear sub-subcategories
            subSubCategorySelect.innerHTML = '<option value="">Select Sub Sub Category</option>';
            
            if (categoryId && subCategoryId) {
                const category = categoriesData.find(c => c.id == categoryId);
                if (category) {
                    const subCategory = category.children.find(c => c.id == subCategoryId);
                    if (subCategory && subCategory.children.length > 0) {
                        subCategory.children.forEach(grandchild => {
                            const option = document.createElement('option');
                            option.value = grandchild.id;
                            option.textContent = grandchild.name;
                            subSubCategorySelect.appendChild(option);
                        });
                    }
                }
            }
        }
    });

    // Event delegation for Gen buttons
    itemsList.addEventListener('click', function(e) {
        if (e.target.closest('.gen-waste-serial-btn')) {
            e.preventDefault();
            const btn = e.target.closest('.gen-waste-serial-btn');
            const index = btn.dataset.index;
            const field = btn.dataset.field;
            const row = itemsList.querySelector(`[data-index="${index}"]`);

            const value = (field === 'prev_tag' || field === 'mfg_serial')
                ? 'N/A'
                : 'SN' + Math.floor(1000000000 + Math.random() * 9000000000);

            const fieldMap = {
                'prev_tag': 'waste-edit-prev-tag',
                'mfg_serial': 'waste-edit-mfg-serial',
                'itir_serial': 'waste-edit-itir-serial'
            };

            const input = row.querySelector('.' + fieldMap[field]);
            if (input) input.value = value;
        }

        if (e.target.closest('.scan-waste-serial-btn')) {
            e.preventDefault();
            alert('Barcode scanning not yet implemented for edit page');
        }
    });

    // Update totals when inputs change
    function updateTotals() {
        let totalQty = 0, reuseQty = 0, scrapQty = 0;
        let totalWeight = 0, reuseWeight = 0, scrapWeight = 0;

        itemsList.querySelectorAll('[data-index]').forEach(row => {
            const count = parseInt(row.querySelector('.waste-edit-count')?.value || 0);
            const reuseQ = parseInt(row.querySelector('.waste-edit-reuse-qty')?.value || 0);
            const scrapQ = parseInt(row.querySelector('.waste-edit-scrap-qty')?.value || 0);

            const gross = parseFloat(row.querySelector('.waste-edit-gross')?.value || 0);
            const tare = parseFloat(row.querySelector('.waste-edit-tare')?.value || 0);
            const net = Math.max(0, gross - tare);
            const reuseW = parseFloat(row.querySelector('.waste-edit-reuse-wt')?.value || 0);
            const scrapW = parseFloat(row.querySelector('.waste-edit-scrap-wt')?.value || 0);

            // Update net weight display
            const netDisplay = row.querySelector('.waste-edit-net-display');
            if (netDisplay) netDisplay.textContent = net.toFixed(2) + ' lbs';

            totalQty += count;
            reuseQty += reuseQ;
            scrapQty += scrapQ;
            totalWeight += net;
            reuseWeight += reuseW;
            scrapWeight += scrapW;
        });

        document.getElementById('total-qty').textContent = totalQty;
        document.getElementById('reuse-qty').textContent = reuseQty;
        document.getElementById('scrap-qty').textContent = scrapQty;
        document.getElementById('net-available').textContent = Math.max(0, totalQty - reuseQty - scrapQty);

        document.getElementById('total-weight').textContent = totalWeight.toFixed(2);
        document.getElementById('reuse-weight').textContent = reuseWeight.toFixed(2);
        document.getElementById('scrap-weight').textContent = scrapWeight.toFixed(2);
        document.getElementById('net-weight').textContent = Math.max(0, totalWeight - reuseWeight - scrapWeight).toFixed(2);
    }

    itemsList.addEventListener('input', updateTotals);
    itemsList.addEventListener('change', updateTotals);

    // Form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        // Get shared employee value
        const sharedEmployee = document.getElementById('waste-intake-emp-shared')?.value || '';
        
        // Helper function to get category name by ID
        function getCategoryName(categoryId) {
            const cat = categoriesData.find(c => c.id == categoryId);
            return cat ? cat.name : '';
        }
        
        // Helper function to get subcategory name by IDs
        function getSubCategoryName(categoryId, subCategoryId) {
            const cat = categoriesData.find(c => c.id == categoryId);
            if (cat) {
                const subCat = cat.children.find(c => c.id == subCategoryId);
                return subCat ? subCat.name : '';
            }
            return '';
        }
        
        // Helper function to get sub-subcategory name by IDs
        function getSubSubCategoryName(categoryId, subCategoryId, subSubCategoryId) {
            const cat = categoriesData.find(c => c.id == categoryId);
            if (cat) {
                const subCat = cat.children.find(c => c.id == subCategoryId);
                if (subCat) {
                    const subSubCat = subCat.children.find(c => c.id == subSubCategoryId);
                    return subSubCat ? subSubCat.name : '';
                }
            }
            return '';
        }
        
        // Collect all item data
        const items = [];
        itemsList.querySelectorAll('[data-index]').forEach(row => {
            const categoryId = row.querySelector('.waste-edit-category')?.value || '';
            const subCategoryId = row.querySelector('.waste-edit-sub-category')?.value || '';
            const subSubCategoryId = row.querySelector('.waste-edit-sub-sub-category')?.value || '';
            
            items.push({
                name: row.querySelector('.waste-edit-name')?.value || '',
                brand: row.querySelector('.waste-edit-brand')?.value || '',
                model: row.querySelector('.waste-edit-model')?.value || '',
                previous_asset_tag: row.querySelector('.waste-edit-prev-tag')?.value || '',
                manufacture_serial: row.querySelector('.waste-edit-mfg-serial')?.value || '',
                itir_serial: row.querySelector('.waste-edit-itir-serial')?.value || '',
                description: row.querySelector('.waste-edit-description')?.value || '',
                estimated_item_count: row.querySelector('.waste-edit-count')?.value || 0,
                gross_weight: row.querySelector('.waste-edit-gross')?.value || 0,
                tare_weight: row.querySelector('.waste-edit-tare')?.value || 0,
                category: getCategoryName(categoryId),
                sub_category: getSubCategoryName(categoryId, subCategoryId),
                sub_sub_category: getSubSubCategoryName(categoryId, subCategoryId, subSubCategoryId),
                item_placement: row.querySelector('.waste-edit-location')?.value || '',
                universal_waste_employee: sharedEmployee,
                notes: row.querySelector('.waste-edit-notes')?.value || '',
                reuse_quantity: row.querySelector('.waste-edit-reuse-qty')?.value || 0,
                scrap_quantity: row.querySelector('.waste-edit-scrap-qty')?.value || 0,
                reuse_weight: row.querySelector('.waste-edit-reuse-wt')?.value || 0,
                scrap_weight: row.querySelector('.waste-edit-scrap-wt')?.value || 0,
                status: row.querySelector('.waste-edit-status')?.value || 'Completed'
            });
        });

        // Add hidden field with items data as JSON
        const itemsInput = document.createElement('input');
        itemsInput.type = 'hidden';
        itemsInput.name = 'items_json';
        itemsInput.value = JSON.stringify(items);
        form.appendChild(itemsInput);

        // Submit the form
        form.submit();
    });
});
</script>
@endpush

@endsection
