@extends('layouts.admin')

@section('title', 'Refurb/E-commerce Intake')

@push('styles')
    <style>
        @keyframes blinkRedFolder {
            0%, 100% {
                background-color: #dc2626 !important;
                border-color: #991b1b !important;
                box-shadow: 0 0 0 5px rgba(220, 38, 38, 0.6), 0 0 30px 10px rgba(220, 38, 38, 0.85) !important;
            }
            50% {
                background-color: #ef4444 !important;
                border-color: #7f1d1d !important;
                box-shadow: 0 0 0 7px rgba(239, 68, 68, 0.75), 0 0 40px 14px rgba(239, 68, 68, 0.95) !important;
            }
        }
        .blinking-red-card,
        div.product-card.blinking-red-card {
            animation: blinkRedFolder 0.5s infinite ease-in-out !important;
            background-color: #dc2626 !important;
            border-color: #991b1b !important;
        }
        .blinking-red-card h3,
        .blinking-red-card p,
        .blinking-red-card span.text-slate-900,
        .blinking-red-card span.text-slate-700,
        .blinking-red-card span.text-slate-500,
        .blinking-red-card span.text-slate-400,
        .blinking-red-card i.fa-folder,
        .blinking-red-card i.fa-folder-open,
        .blinking-red-card i.fa-clock {
            color: #ffffff !important;
        }
    </style>
@endpush

@section('content')
        {{-- Flash Message --}}
        @if (session()->has('message'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
                class="max-w-8xl mx-auto mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl font-bold flex items-center shadow-sm text-sm">
                <i class="fas fa-check-circle mr-2 text-base"></i> {{ session('message') }}
            </div>
        @endif

        <!-- Header Section -->
        <div class="max-w-8xl mx-auto flex flex-col md:flex-row md:items-end justify-between mb-8 gap-6 no-print">
            <div>
                <nav class="flex mb-2 space-x-2 text-[10px] font-bold tracking-widest text-slate-400 uppercase">
                    <span>Admin</span>
                    <span class="text-slate-300">/</span>
                    <span class="text-indigo-600">Inventory</span>
                </nav>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Refurb/E-commerce Intake</h1>
                <p class="text-slate-500 mt-1 text-sm font-medium">Manage physical stock folders, coordinate location
                    storage, and upload item images.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.inventory.ebay-listings-page') }}"
                    class="inline-flex items-center justify-center px-5 py-3 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-lg active:scale-95 gap-2">
                    <i class="fas fa-store text-[11px]"></i>
                    Fetch from eBay
                </a>
                <a href="{{ route('admin.items-lot.intake', ['type' => 'refurbished']) }}"
                    class="inline-flex items-center justify-center px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-lg hover:shadow-indigo-200 active:scale-95">
                    <i class="fas fa-plus mr-2 text-[10px]"></i>
                    Add Product Folder
                </a>
            </div>
        </div>

        <!-- Quick Stats Cards Grid -->
        <div id="stats-container" class="max-w-8xl mx-auto grid grid-cols-2 lg:grid-cols-4 gap-6 mb-8 no-print">
            <!-- Folders -->
            <div
                class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex items-center justify-between transition-all duration-300 hover:shadow-md">
                <div>
                    <span class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">Total Folders</span>
                    <span id="stat-folders"
                        class="text-3xl font-black text-slate-900 mt-1 block">{{ $stats['folders'] }}</span>
                </div>
                <div
                    class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center text-blue-600 text-lg border border-blue-100">
                    <i class="fa-solid fa-folder-closed"></i>
                </div>
            </div>

            <!-- Images -->
            <div
                class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex items-center justify-between transition-all duration-300 hover:shadow-md">
                <div>
                    <span class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">Total Images</span>
                    <span id="stat-images"
                        class="text-3xl font-black text-indigo-600 mt-1 block">{{ $stats['images'] }}</span>
                </div>
                <div
                    class="w-12 h-12 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600 text-lg border border-indigo-100">
                    <i class="fa-solid fa-images"></i>
                </div>
            </div>

            <!-- Quantity -->
            <div
                class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex items-center justify-between transition-all duration-300 hover:shadow-md">
                <div>
                    <span class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">Total Quantity</span>
                    <span id="stat-quantity"
                        class="text-3xl font-black text-emerald-600 mt-1 block">{{ $stats['quantity'] }}</span>
                </div>
                <div
                    class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600 text-lg border border-emerald-100">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
            </div>

            <!-- Marked (Done) -->
            <div
                class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex items-center justify-between transition-all duration-300 hover:shadow-md">
                <div>
                    <span class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">Done
                        (Completed)</span>
                    <span id="stat-marked"
                        class="text-3xl font-black text-purple-650 mt-1 block">{{ $stats['marked'] }}</span>
                </div>
                <div
                    class="w-12 h-12 rounded-xl bg-purple-50 flex items-center justify-center text-purple-600 text-lg border border-purple-100">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
        </div>

        <!-- Filters & Search Toolbar -->
        <div class="max-w-8xl mx-auto mb-6 no-print">
            <form id="filters-form" onsubmit="event.preventDefault();" class="flex items-center gap-2 overflow-x-auto pb-1 lg:flex-nowrap">
                <!-- Search Input -->
                <div class="relative flex-[1.5] min-w-[180px]">
                    <i class="fas fa-search absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" name="search" id="filter-search" value="{{ $search }}"
                        placeholder="Search name or paste link..."
                        class="w-full pl-8 pr-2.5 py-2 bg-white border border-slate-200 rounded-xl text-xs outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-100 shadow-sm font-medium transition-all">
                </div>

                <!-- Search by Image Button -->
                <button type="button" onclick="openImageSearchModal()"
                    class="bg-white hover:bg-indigo-50 text-indigo-700 border border-slate-200 hover:border-indigo-300 px-3 py-2 rounded-xl font-bold text-xs flex items-center gap-1.5 transition-all shadow-sm shrink-0 whitespace-nowrap">
                    <i class="fas fa-image text-indigo-600"></i>
                    <span class="hidden sm:inline">Search by Image</span>
                </button>

                <!-- Status Filter -->
                <div class="relative flex-1 min-w-[115px]">
                    <select name="status" id="filter-status"
                        class="w-full px-2 py-2 bg-white border border-slate-200 rounded-xl text-xs outline-none focus:border-indigo-500 shadow-sm font-semibold text-slate-700 transition-all">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="received" {{ $status === 'received' ? 'selected' : '' }}>Received</option>
                        <option value="processing" {{ $status === 'processing' ? 'selected' : '' }}>Processing</option>
                        <option value="remaining" {{ $status === 'remaining' ? 'selected' : '' }}>Issue Reported</option>
                        <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>Completed</option>
                    </select>
                </div>

                <!-- Category Filter -->
                <div class="relative flex-1 min-w-[125px]">
                    <select name="category" id="filter-category"
                        class="w-full px-2 py-2 bg-white border border-slate-200 rounded-xl text-xs outline-none focus:border-indigo-500 shadow-sm font-semibold text-slate-700 transition-all">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->name }}" {{ ($categorySearch ?? '') === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Sub Category Filter -->
                <div class="relative flex-1 min-w-[130px]">
                    <select name="sub_category" id="filter-sub-category"
                        class="w-full px-2 py-2 bg-white border border-slate-200 rounded-xl text-xs outline-none focus:border-indigo-500 shadow-sm font-semibold text-slate-700 transition-all">
                        <option value="">All Sub Categories</option>
                    </select>
                </div>

                <!-- Sub-Sub Category Filter -->
                <div class="relative flex-1 min-w-[145px]">
                    <select name="sub_sub_category" id="filter-sub-sub-category"
                        class="w-full px-2 py-2 bg-white border border-slate-200 rounded-xl text-xs outline-none focus:border-indigo-500 shadow-sm font-semibold text-slate-700 transition-all">
                        <option value="">All Sub-Sub Categories</option>
                    </select>
                </div>

                <!-- Date Range Filter -->
                <div class="relative flex-1 min-w-[105px]">
                    <select name="date_range" id="filter-date-range" onchange="toggleCustomDateInputs(this.value)"
                        class="w-full px-2 py-2 bg-white border border-slate-200 rounded-xl text-xs outline-none focus:border-indigo-500 shadow-sm font-semibold text-slate-700 transition-all">
                        <option value="" {{ ($dateRange ?? '') === '' || ($dateRange ?? '') === 'all' ? 'selected' : '' }}>All Time</option>
                        <option value="90days" {{ ($dateRange ?? '') === '90days' ? 'selected' : '' }}>Last 90 days</option>
                        <option value="today" {{ ($dateRange ?? '') === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="yesterday" {{ ($dateRange ?? '') === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                        <option value="this_week" {{ in_array(($dateRange ?? ''), ['this_week', 'week'], true) ? 'selected' : '' }}>This week</option>
                        <option value="last_week" {{ ($dateRange ?? '') === 'last_week' ? 'selected' : '' }}>Last week</option>
                        <option value="this_month" {{ in_array(($dateRange ?? ''), ['this_month', 'month'], true) ? 'selected' : '' }}>This month</option>
                        <option value="last_month" {{ ($dateRange ?? '') === 'last_month' ? 'selected' : '' }}>Last month</option>
                        <option value="60days" {{ ($dateRange ?? '') === '60days' ? 'selected' : '' }}>Last 60 days</option>
                        <option value="this_year" {{ ($dateRange ?? '') === 'this_year' ? 'selected' : '' }}>This year</option>
                        <option value="last_year" {{ ($dateRange ?? '') === 'last_year' ? 'selected' : '' }}>Last year</option>
                        <option value="custom" {{ ($dateRange ?? '') === 'custom' ? 'selected' : '' }}>Custom</option>
                    </select>
                </div>

                <!-- Custom Date Range Inputs -->
                <div id="custom-date-container" class="{{ ($dateRange ?? '') === 'custom' ? 'flex' : 'hidden' }} items-center gap-1.5 shrink-0">
                    <input type="date" name="start_date" id="filter-start-date" value="{{ $startDate ?? '' }}"
                        class="px-2 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 outline-none focus:border-indigo-500 shadow-sm">
                    <span class="text-slate-400 text-[10px] font-bold">to</span>
                    <input type="date" name="end_date" id="filter-end-date" value="{{ $endDate ?? '' }}"
                        class="px-2 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 outline-none focus:border-indigo-500 shadow-sm">
                </div>

                <!-- Folder Type Filter -->
                <div class="relative flex-1 min-w-[95px]">
                    <select name="folder_type" id="filter-folder-type"
                        class="w-full px-2 py-2 bg-white border border-slate-200 rounded-xl text-xs outline-none focus:border-indigo-500 shadow-sm font-semibold text-slate-700 transition-all">
                        <option value="">All Types</option>
                        <option value="Ebay" {{ $folderTypeSearch === 'Ebay' ? 'selected' : '' }}>Ebay</option>
                        <option value="Denver" {{ $folderTypeSearch === 'Denver' ? 'selected' : '' }}>Denver</option>
                        <option value="Both" {{ $folderTypeSearch === 'Both' ? 'selected' : '' }}>Both</option>
                    </select>
                </div>

                <!-- Reset Filters -->
                <button type="button" id="btn-clear-filters" onclick="clearSearchFilters()"
                    class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-2 rounded-xl font-bold text-xs flex items-center border border-slate-200 transition-all shadow-sm shrink-0 whitespace-nowrap">
                    <i class="fas fa-times mr-1.5 opacity-70"></i> Clear
                </button>
            </form>
        </div>

        <!-- Products Grid -->
        <div class="max-w-8xl mx-auto">
            <!-- Image Search Active Banner -->
            <div id="image-search-banner" class="{{ !empty($imageSearch) ? '' : 'hidden' }} mb-6 p-4 bg-gradient-to-r from-indigo-50 via-blue-50 to-indigo-50 border border-indigo-200 rounded-2xl flex items-center justify-between shadow-sm no-print">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-lg shadow-md">
                        <i class="fas fa-image"></i>
                    </div>
                    <div>
                        <h4 class="text-sm font-extrabold text-slate-800">
                            Image Search Results <span id="image-search-count-badge" class="ml-2 bg-indigo-100 text-indigo-800 text-xs px-2.5 py-0.5 rounded-full font-black border border-indigo-200">{{ method_exists($products, 'total') ? $products->total() : count($products) }} Matched</span>
                        </h4>
                        <p class="text-xs text-slate-500 font-semibold" id="image-search-filename-text">
                            Showing product folders matching image: <strong>{{ $imageSearchName ?? '' }}</strong>
                        </p>
                    </div>
                </div>
                <button type="button" onclick="clearImageSearch()" class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-extrabold transition-all shadow-sm flex items-center gap-1.5">
                    <i class="fas fa-times text-slate-400"></i> Clear Image Search
                </button>
            </div>

            <div id="product-grid" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @include('admin.ebay.partials.products-list', ['products' => $products])
            </div>

            <!-- Pagination Container -->
            <div id="pagination-container" class="mt-8">
                @include('admin.ebay.partials.pagination', ['products' => $products])
            </div>
        </div>

    <!-- ================= ADD MODAL ================= -->
    <div id="addProductModal" class="fixed inset-0 z-50 hidden items-center justify-center">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeAddProductModal()"></div>
        <div
            class="relative bg-white rounded-2xl shadow-xl w-full max-w-3xl mx-4 z-10 overflow-hidden transform transition-all border border-slate-100 max-h-[90vh] flex flex-col">
            <!-- Modal Header -->
            <div class="px-6 py-5 bg-slate-50 border-b border-slate-100 flex items-center justify-between flex-shrink-0">
                <h3 class="text-lg font-bold text-slate-900">Add Ebay Product Folder</h3>
                <button onclick="closeAddProductModal()" class="text-slate-400 hover:text-slate-650 transition">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <form id="addProductForm" onsubmit="submitAddProduct(event)" class="p-6 space-y-4 overflow-y-auto flex-1">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Folder Name -->
                    <div class="md:col-span-2">
                        <label for="add_folder_name"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Item Name/ Description <span
                                class="text-red-500">*</span></label>
                        <input type="text" id="add_folder_name" name="folder_name" required
                            placeholder="Enter folder/product name"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-100 transition-all font-semibold">
                    </div>

                    <!-- Condition -->
                    <div>
                        <label for="add_condition"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Condition <span
                                class="text-red-500">*</span></label>
                        <select id="add_condition" name="condition" required
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="">Select condition</option>
                            <option value="New">New</option>
                            <option value="Used" selected>Used</option>
                            <option value="Refurbished">Refurbished</option>
                            <option value="Open Box">Open Box</option>
                        </select>
                    </div>

                    <!-- Grade -->
                    <div>
                        <label for="add_grade"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Grade <span
                                class="text-red-500">*</span></label>
                        <select id="add_grade" name="grade" required
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="">Select grade</option>
                            <option value="A">A (Grade)</option>
                            <option value="B">B (Minor Scratches/ Paint Off)</option>
                            <option value="C">C (Deep Scratches / Paint off)</option>
                            <option value="D">D (Minor Body Damage)</option>
                            <option value="Parts">Parts Only</option>
                        </select>
                    </div>

                    <!-- Folder Type -->
                    <div>
                        <label for="add_folder_type"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Folder Type <span
                                class="text-red-500">*</span></label>
                        <select id="add_folder_type" name="folder_type" required
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="Ebay" selected>Ebay</option>
                            <option value="Denver">Denver</option>
                            <option value="Both">Both</option>
                        </select>
                    </div>

                    <!-- Category -->
                    <div>
                        <label for="add_category"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Category</label>
                        <select id="add_category" name="category" onchange="onCategoryChange('add')"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="">Select Category</option>
                            @if (isset($categories))
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->name }}" data-id="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <!-- Sub Category -->
                    <div>
                        <label for="add_sub_category"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Sub Category</label>
                        <select id="add_sub_category" name="sub_category" onchange="onSubCategoryChange('add')" disabled
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700 disabled:bg-slate-50 disabled:text-slate-400">
                            <option value="">Select Sub Category</option>
                        </select>
                    </div>

                    <!-- Sub Sub Category -->
                    <div class="md:col-span-2">
                        <label for="add_sub_sub_category"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Sub Sub Category</label>
                        <select id="add_sub_sub_category" name="sub_sub_category" disabled
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700 disabled:bg-slate-50 disabled:text-slate-400">
                            <option value="">Select Sub Sub Category</option>
                        </select>
                    </div>

                    <!-- Location -->
                    <div>
                        <label for="add_location"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Location</label>
                        <input type="text" id="add_location" name="location" placeholder="e.g. A-14"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Quantity -->
                    <div>
                        <label for="add_quantity"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Quantity <span
                                class="text-red-500">*</span></label>
                        <input type="number" id="add_quantity" name="quantity" min="1" value="1" required
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Notes -->
                    <div class="md:col-span-2">
                        <label for="add_notes"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Notes / Additional Notes</label>
                        <textarea id="add_notes" name="notes" rows="3" placeholder="Enter special details or specifications..."
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-medium"></textarea>
                    </div>

                    <!-- Done Status Dropdown -->
                    <div>
                        <label for="add_marked"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Done Status</label>
                        <select id="add_marked" name="marked"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="remaining">Remaining</option>
                            <option value="abid">Abid Done</option>
                            <option value="moses">Moses Done</option>
                            <option value="both">Both Done</option>
                        </select>
                    </div>

                    <!-- Serial Number -->
                    <div>
                        <label for="add_serial_number"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Serial Number</label>
                        <input type="text" id="add_serial_number" name="serial_number" placeholder="Scan or enter serial number"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Weight -->
                    <div>
                        <label for="add_weight"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Weight (lbs)</label>
                        <input type="number" step="0.01" id="add_weight" name="weight" placeholder="e.g. 5.5"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Value ($) -->
                    <div>
                        <label for="add_value"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Value ($)</label>
                        <input type="number" step="0.01" id="add_value" name="value" placeholder="e.g. 99.99"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Person Dropdown -->
                    <div>
                        <label for="add_user"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Person</label>
                        <select id="add_user" name="user"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="">Select Person</option>
                            <option value="Abid">Abid</option>
                            <option value="Junaid">Junaid</option>
                        </select>
                    </div>

                    <!-- eBay Link -->
                    <div>
                        <label for="add_ebay_link"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">eBay Link</label>
                        <input type="text" id="add_ebay_link" name="ebay_link" placeholder="e.g. ebay.com/itm/..."
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Website Link -->
                    <div>
                        <label for="add_website_link"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Website Link</label>
                        <input type="text" id="add_website_link" name="website_link" placeholder="e.g. yourstore.com/..."
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Social Media Link 1 -->
                    <div>
                        <label for="add_social_media_1"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Social Media Link 1</label>
                        <input type="text" id="add_social_media_1" name="social_media_1" placeholder="e.g. facebook.com/..."
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Social Media Link 2 -->
                    <div>
                        <label for="add_social_media_2"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Social Media Link 2</label>
                        <input type="text" id="add_social_media_2" name="social_media_2" placeholder="e.g. instagram.com/..."
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Social Media Link 3 -->
                    <div>
                        <label for="add_social_media_3"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Social Media Link 3</label>
                        <input type="text" id="add_social_media_3" name="social_media_3" placeholder="e.g. twitter.com/..."
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                </div>

                <!-- Images Upload Section -->
                <div class="border-t border-slate-150 pt-4 space-y-4">
                    <label class="block text-xs uppercase font-bold tracking-wider text-slate-600">Images Manager</label>

                    <div class="flex flex-wrap items-center gap-3">
                        <!-- Camera Button -->
                        <button type="button" onclick="startWebcam('add')"
                            class="inline-flex items-center justify-center px-4 py-2.5 bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 hover:border-indigo-150 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-sm">
                            <i class="fas fa-camera mr-2 text-[11px]"></i>
                            Camera (Webcam)
                        </button>

                        <!-- Select Images Button (Native picker, allows camera or gallery on mobile) -->
                        <button type="button" onclick="triggerFilePicker('add')"
                            class="inline-flex items-center justify-center px-4 py-2.5 bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 hover:border-indigo-150 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-sm">
                            <i class="fa-regular fa-images mr-2 text-[11px]"></i>
                            Select Images (Multi-select)
                        </button>

                        <!-- Upload State Text -->
                        <span id="add-images-status-text"
                            class="text-xs font-bold uppercase tracking-wider text-slate-450">0 selected</span>
                    </div>

                    <!-- Hidden Input Picker (Force jpeg/png to convert HEIC on iOS) -->
                    <input type="file" id="add-file-picker" accept="image/jpeg, image/png, image/webp" multiple class="hidden"
                        onchange="handleFileSelection(this, 'add')">

                    <!-- HTML5 webcam capture panel -->
                    <div id="add-webcam-panel"
                        class="hidden w-full rounded-xl border border-slate-200 bg-white overflow-hidden">
                        <div class="relative bg-black flex justify-center">
                            <video id="add-webcam-video"
                                class="w-full h-[250px] sm:h-[350px] md:h-[420px] bg-black object-cover rounded-lg"
                                autoplay muted playsinline>
                            </video>
                            <div id="add-webcam-spinner"
                                class="absolute inset-0 bg-slate-950/70 flex items-center justify-center text-xs font-bold text-white">
                                Starting stream...</div>
                        </div>
                        <div class="bg-white px-5 py-4 flex items-center justify-between border-t border-slate-100">
                            <p id="add-webcam-count-text"
                                class="text-xs font-bold uppercase tracking-wider text-slate-400">0
                                captured this session
                            </p>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <button type="button" onclick="captureWebcamFrame('add')"
                                    class="w-full sm:w-auto inline-flex justify-center items-center px-4 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold">
                                    <i class="fa-solid fa-camera mr-2"></i>
                                    Capture Photo
                                </button>

                                <button type="button" onclick="stopWebcam('add')"
                                    class="w-full sm:w-auto inline-flex justify-center items-center px-4 py-3 bg-slate-100 hover:bg-slate-200 rounded-xl font-semibold">
                                    Close Camera
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Thumbnail Previews Grid -->
                    <div id="add-previews-grid" class="grid grid-cols-3 md:grid-cols-5 gap-3 pt-2"></div>
                </div>

                <!-- Modal Footer (Creating state managed in JS) -->
                <div class="sticky bottom-0 z-20 bg-white border-t border-slate-200 p-4">
                    <div class="flex flex-col sm:flex-row justify-end gap-3">
                        <button type="button" onclick="closeAddProductModal()"
                            class="w-full sm:w-auto px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl">
                            Cancel
                        </button>

                        <button type="submit" id="btn-add-product-submit"
                            class="w-full sm:w-auto px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl flex items-center justify-center gap-2">
                            <i class="fa-regular fa-folder-open"></i>
                            <span>Create Folder</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= EDIT MODAL ================= -->
    <div id="editProductModal" class="fixed inset-0 z-[115] hidden items-center justify-center p-2 sm:p-4">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeEditProductModal()"></div>
        <div
            class="relative bg-white rounded-2xl md:rounded-3xl shadow-2xl w-full max-w-6xl z-10 overflow-hidden transform transition-all border border-slate-100 max-h-[95vh] flex flex-col">
            <!-- Modal Header -->
            <div class="px-6 py-5 bg-slate-50 border-b border-slate-100 flex items-center justify-between flex-shrink-0">
                <h3 id="edit-modal-title" class="text-lg font-bold text-slate-900">Edit Product Folder</h3>
                <button onclick="closeEditProductModal()" class="text-slate-400 hover:text-slate-650 transition">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <form id="editProductForm" onsubmit="submitEditProduct(event)" class="p-6 space-y-4 overflow-y-auto flex-1">
                @csrf
                @method('PATCH')

                <input type="hidden" name="folder" id="edit_folder">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Client (top most client detail, read-only) -->
                    <div class="md:col-span-3">
                        <label for="edit_client_name"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Client</label>
                        <input type="text" id="edit_client_name" readonly
                            placeholder="No client linked"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none font-semibold bg-slate-50 text-slate-700">
                        <p id="edit_client_meta" class="mt-1 text-xs font-medium text-slate-500"></p>
                    </div>

                    <!-- Folder Name -->
                    <div class="md:col-span-2">
                        <label for="edit_folder_name"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Item Name/ Description <span
                                class="text-red-500">*</span></label>
                        <input type="text" id="edit_folder_name" name="folder_name" required
                            placeholder="Enter folder/product name"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-100 transition-all font-semibold">
                    </div>

                    <!-- Folder Type -->
                    <div>
                        <label for="edit_folder_type"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Folder Type <span
                                class="text-red-500">*</span></label>
                        <select id="edit_folder_type" name="folder_type" required
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="Ebay">Ebay</option>
                            <option value="Denver">Denver</option>
                            <option value="Both">Both</option>
                        </select>
                    </div>

                    <!-- Condition -->
                    <div>
                        <label for="edit_condition"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Condition <span
                                class="text-red-500">*</span></label>
                        <select id="edit_condition" name="condition" required
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="">Select condition</option>
                            <option value="New">New</option>
                            <option value="Used">Used</option>
                            <option value="Refurbished">Refurbished</option>
                            <option value="Open Box">Open Box</option>
                        </select>
                    </div>

                    <!-- Location -->
                    <div>
                        <label for="edit_location"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Location</label>
                        <input type="text" id="edit_location" name="location" placeholder="e.g. A-14"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Grade -->
                    <div>
                        <label for="edit_grade"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Grade <span
                                class="text-red-500">*</span></label>
                        <select id="edit_grade" name="grade" required
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="">Select grade</option>
                            <option value="A">A (Grade)</option>
                            <option value="B">B (Minor Scratches/ Paint Off)</option>
                            <option value="C">C (Deep Scratches / Paint off)</option>
                            <option value="D">D (Minor Body Damage)</option>
                            <option value="Parts">Parts Only</option>
                        </select>
                    </div>

                    <!-- Category -->
                    <div>
                        <label for="edit_category"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Category</label>
                        <select id="edit_category" name="category" onchange="onCategoryChange('edit')"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="">Select Category</option>
                            @if (isset($categories))
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->name }}" data-id="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <!-- Sub Category -->
                    <div>
                        <label for="edit_sub_category"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Sub Category</label>
                        <select id="edit_sub_category" name="sub_category" onchange="onSubCategoryChange('edit')" disabled
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700 disabled:bg-slate-50 disabled:text-slate-400">
                            <option value="">Select Sub Category</option>
                        </select>
                    </div>

                    <!-- Sub Sub Category -->
                    <div>
                        <label for="edit_sub_sub_category"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Sub Sub Category</label>
                        <select id="edit_sub_sub_category" name="sub_sub_category" disabled
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700 disabled:bg-slate-50 disabled:text-slate-400">
                            <option value="">Select Sub Sub Category</option>
                        </select>
                    </div>

                    <!-- Done Status -->
                    <div>
                        <label for="edit_marked"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Done Status</label>
                        <select id="edit_marked" name="marked"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="remaining">Remaining</option>
                            <option value="abid">Abid Done</option>
                            <option value="moses">Moses Done</option>
                            <option value="both">Both Done</option>
                        </select>
                    </div>

                    <!-- Person -->
                    <div>
                        <label for="edit_user"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Person</label>
                        <select id="edit_user" name="user"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="">Select Person</option>
                            <option value="Abid">Abid</option>
                            <option value="Junaid">Junaid</option>
                        </select>
                    </div>

                    <!-- Serial Number -->
                    <div>
                        <label for="edit_serial_number"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Serial Number</label>
                        <input type="text" id="edit_serial_number" name="serial_number" placeholder="Scan or enter serial number"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Weight (lbs) -->
                    <div>
                        <label for="edit_weight"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Weight (lbs)</label>
                        <input type="number" step="0.01" id="edit_weight" name="weight" placeholder="e.g. 5.5"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Quantity -->
                    <div>
                        <label for="edit_quantity"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Quantity <span
                                class="text-red-500">*</span></label>
                        <input type="number" id="edit_quantity" name="quantity" min="1" required
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Value ($) -->
                    <div>
                        <label for="edit_value"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Value ($)</label>
                        <input type="number" step="0.01" id="edit_value" name="value" placeholder="e.g. 99.99"
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Parcel Dimensions -->
                    <div class="md:col-span-3">
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs uppercase font-bold tracking-wider text-slate-600">Parcel Dimensions</label>
                            <span class="text-[11px] font-semibold text-slate-400">in / lb</span>
                        </div>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div class="relative">
                                <input type="number" step="0.01" min="0" id="edit_parcel_length" name="parcel_length" placeholder="L"
                                    class="w-full px-4 py-3 pr-10 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-slate-400">in</span>
                            </div>
                            <div class="relative">
                                <input type="number" step="0.01" min="0" id="edit_parcel_width" name="parcel_width" placeholder="W"
                                    class="w-full px-4 py-3 pr-10 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-slate-400">in</span>
                            </div>
                            <div class="relative">
                                <input type="number" step="0.01" min="0" id="edit_parcel_height" name="parcel_height" placeholder="H"
                                    class="w-full px-4 py-3 pr-10 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-slate-400">in</span>
                            </div>
                            <div class="relative">
                                <input type="number" step="0.01" min="0" id="edit_parcel_weight" name="parcel_weight" placeholder="Wt"
                                    class="w-full px-4 py-3 pr-10 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-slate-400">lb</span>
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="md:col-span-3">
                        <label for="edit_notes"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Notes / Additional Notes</label>
                        <textarea id="edit_notes" name="notes" rows="3" placeholder="Enter special details..."
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-medium"></textarea>
                    </div>

                    <!-- eBay Link -->
                    <div class="md:col-span-3">
                        <label for="edit_ebay_link"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">eBay Link</label>
                        <input type="text" id="edit_ebay_link" name="ebay_link" placeholder="e.g. ebay.com/itm/..."
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Website Link -->
                    <div class="md:col-span-3">
                        <label for="edit_website_link"
                            class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Website Link</label>
                        <input type="text" id="edit_website_link" name="website_link" placeholder="e.g. yourstore.com/..."
                            class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>

                    <!-- Social Media -->
                    <div class="md:col-span-3">
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Social Media Links</label>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[10px] uppercase font-bold tracking-wider text-slate-600 mb-1">Link 1</label>
                                <input type="text" id="edit_social_media_1" name="social_media_1" placeholder="facebook.com/..."
                                    class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase font-bold tracking-wider text-slate-600 mb-1">Link 2</label>
                                <input type="text" id="edit_social_media_2" name="social_media_2" placeholder="instagram.com/..."
                                    class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase font-bold tracking-wider text-slate-600 mb-1">Link 3</label>
                                <input type="text" id="edit_social_media_3" name="social_media_3" placeholder="twitter.com/..."
                                    class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Existing & New Images section -->
                <div class="border-t border-slate-150 pt-4 space-y-4">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600">Folder Images
                            Gallery</label>
                        <span id="edit-images-count-text" class="text-xs font-extrabold text-indigo-600">0 images</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <!-- Camera Button -->
                        <button type="button" onclick="startWebcam('edit')"
                            class="inline-flex items-center justify-center px-4 py-2 bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 hover:border-indigo-150 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-sm">
                            <i class="fas fa-camera mr-2 text-[10px]"></i> Camera
                        </button>

                        <!-- Select Images Button -->
                        <button type="button" onclick="triggerFilePicker('edit')"
                            class="inline-flex items-center justify-center px-4 py-2 bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 border border-slate-200 hover:border-indigo-150 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-sm">
                            <i class="fa-regular fa-images mr-2 text-[10px]"></i> Add Images
                        </button>
                    </div>

                    <!-- Hidden Input Picker (Force jpeg/png to convert HEIC on iOS) -->
                    <input type="file" id="edit-file-picker" accept="image/jpeg, image/png, image/webp" multiple class="hidden"
                        onchange="handleFileSelection(this, 'edit')">

                    <!-- HTML5 webcam capture panel -->
                    <div id="edit-webcam-panel"
                        class="hidden overflow-hidden rounded-xl border border-indigo-100 bg-slate-950 transition-all duration-300">
                        <div class="relative bg-black flex justify-center">
                            <video id="edit-webcam-video" class="h-60 w-full max-w-lg bg-black object-contain" autoplay
                                muted playsinline></video>
                            <div id="edit-webcam-spinner"
                                class="absolute inset-0 bg-slate-950/70 flex items-center justify-center text-xs font-bold text-white">
                                Starting stream...</div>
                        </div>
                        <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-slate-100">
                            <p id="edit-webcam-count-text"
                                class="text-xs font-bold uppercase tracking-wider text-slate-450">0 captured</p>
                            <div class="flex gap-2">
                                <button type="button" onclick="captureWebcamFrame('edit')"
                                    class="inline-flex items-center justify-center px-3.5 py-2 bg-indigo-650 hover:bg-indigo-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-sm">
                                    <i class="fa-solid fa-camera-retro mr-1.5"></i> Capture
                                </button>
                                <button type="button" onclick="stopWebcam('edit')"
                                    class="inline-flex items-center justify-center px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-650 text-xs font-bold uppercase tracking-wider rounded-xl transition-all border border-slate-200 shadow-sm">
                                    Close
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Images Previews & Current Items List -->
                    <div id="edit-previews-grid" class="grid grid-cols-3 md:grid-cols-5 gap-3 pt-2"></div>
                </div>

                <!-- Modal Footer -->
                <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-100 flex-shrink-0">
                    <button type="button" onclick="closeEditProductModal()"
                        class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all">
                        Cancel
                    </button>
                    <button type="submit" id="btn-edit-product-submit"
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl transition shadow-md flex items-center gap-2">
                        <i class="fa-regular fa-floppy-disk"></i>
                        <span>Save Changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- ================= VIEW PRODUCT MODAL ================= -->
    <div id="viewProductModal" class="fixed inset-0 z-[115] hidden items-center justify-center p-2 sm:p-4">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="closeViewProductModal()"></div>
        <div class="relative bg-white rounded-2xl md:rounded-3xl shadow-2xl w-full max-w-6xl max-h-[95vh] overflow-hidden flex flex-col border border-slate-100">
            <!-- Header -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between flex-shrink-0 bg-slate-50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 flex items-center justify-center text-emerald-600 shadow-sm">
                        <i class="fa-solid fa-eye text-lg"></i>
                    </div>
                    <div>
                        <h3 id="view-modal-title" class="text-base md:text-lg font-black text-slate-900">Product Details</h3>
                        <p class="text-[11px] font-semibold text-slate-500">Read-only overview</p>
                    </div>
                </div>
                <button type="button" onclick="closeViewProductModal()" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-800 flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Body -->
            <div class="flex-1 overflow-y-auto p-6 md:p-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
                    <!-- Client (top most client detail) -->
                    <div class="md:col-span-3 space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Client</label>
                            <div id="view_client_name" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 break-words"></div>
                            <p id="view_client_meta" class="text-[11px] font-medium text-slate-500"></p>
                        </div>
                    </div>

                    <!-- Folder Name -->
                    <div class="md:col-span-2 space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Item Name/ Description </label>
                            <div id="view_folder_name" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 break-words"></div>
                        </div>
                    </div>

                    <!-- Folder Type -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Folder Type</label>
                            <div id="view_folder_type" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700"></div>
                        </div>
                    </div>

                    <!-- Condition -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Condition</label>
                            <div id="view_condition" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700"></div>
                        </div>
                    </div>

                    <!-- Location -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Location</label>
                            <div id="view_location" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700"></div>
                        </div>
                    </div>

                    <!-- Grade -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Grade</label>
                            <div id="view_grade" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700"></div>
                        </div>
                    </div>

                    <!-- Category -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Category</label>
                            <div id="view_category" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 break-words"></div>
                        </div>
                    </div>

                    <!-- Sub Category -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Sub Category</label>
                            <div id="view_sub_category" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 break-words"></div>
                        </div>
                    </div>

                    <!-- Sub Sub Category -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Sub Sub Category</label>
                            <div id="view_sub_sub_category" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 break-words"></div>
                        </div>
                    </div>

                    <!-- Done Status -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Done Status</label>
                            <div id="view_marked" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700"></div>
                        </div>
                    </div>

                    <!-- Person -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Person</label>
                            <div id="view_user" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700"></div>
                        </div>
                    </div>

                    <!-- Serial Number -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Serial Number</label>
                            <div id="view_serial_number" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 break-words"></div>
                        </div>
                    </div>

                    <!-- Weight (lbs) -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Weight (lbs)</label>
                            <div id="view_weight" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700"></div>
                        </div>
                    </div>

                    <!-- Quantity -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Quantity</label>
                            <div id="view_quantity" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700"></div>
                        </div>
                    </div>

                    <!-- Value ($) -->
                    <div class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Value ($)</label>
                            <div id="view_value" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700"></div>
                        </div>
                    </div>

                    <!-- Parcel Dimensions -->
                    <div class="md:col-span-3 space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="flex items-center justify-between">
                            <label class="text-[10px] font-bold uppercase text-slate-400">Parcel Dimensions</label>
                            <span class="text-[10px] font-semibold text-slate-400">in / lb</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <div class="space-y-1">
                                <label class="text-[10px] font-bold uppercase text-slate-400">Length</label>
                                <div id="view_parcel_length" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-sm font-bold text-slate-700"></div>
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10px] font-bold uppercase text-slate-400">Width</label>
                                <div id="view_parcel_width" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-sm font-bold text-slate-700"></div>
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10px] font-bold uppercase text-slate-400">Height</label>
                                <div id="view_parcel_height" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-sm font-bold text-slate-700"></div>
                            </div>
                            <div class="space-y-1">
                                <label class="text-[10px] font-bold uppercase text-slate-400">Weight</label>
                                <div id="view_parcel_weight" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-sm font-bold text-slate-700"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="md:col-span-3 space-y-1 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <label class="text-[10px] font-bold uppercase text-slate-400">Notes / Additional Notes</label>
                        <div id="view_notes" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 whitespace-pre-wrap break-words"></div>
                    </div>

                    <!-- eBay Link -->
                    <div class="md:col-span-3 space-y-1 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <label class="text-[10px] font-bold uppercase text-slate-400">eBay Link</label>
                        <div id="view_ebay_link" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 break-all"></div>
                    </div>

                    <!-- Website Link -->
                    <div class="md:col-span-3 space-y-1 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <label class="text-[10px] font-bold uppercase text-slate-400">Website Link</label>
                        <div id="view_website_link" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 break-all"></div>
                    </div>

                    <!-- Social Media -->
                    <div class="md:col-span-3 space-y-1 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <label class="text-[10px] font-bold uppercase text-slate-400">Social Media</label>
                        <div id="view_social_media" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-700 break-all"></div>
                    </div>

                    <!-- Images -->
                    <div class="md:col-span-3 space-y-2">
                        <label class="text-[10px] font-bold uppercase text-slate-400">Images</label>
                        <div id="view-images-grid" class="grid grid-cols-3 md:grid-cols-5 gap-3"></div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-slate-100 flex-shrink-0 bg-slate-50">
                <button type="button" onclick="closeViewProductModal()"
                    class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition-all">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- ================= ADD TO INVENTORY MODAL ================= -->
    @include('admin.ebay.partials.transfer-to-inventory-modal')
    @include('admin.intake.modals.partials.gallery-modal')
    @include('admin.ebay.partials.product-issue-alert-modal')

    <!-- ================= IMAGE SEARCH MODAL ================= -->
    <div id="imageSearchModal" class="fixed inset-0 z-[120] hidden overflow-y-auto bg-slate-900/60 backdrop-blur-md transition-opacity">
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg overflow-hidden rounded-3xl bg-white p-6 shadow-2xl transition-all border border-slate-100">
                <!-- Modal Header -->
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-indigo-50 flex items-center justify-center text-indigo-600 shadow-sm">
                            <i class="fa-solid fa-image text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Search by Image</h3>
                            <p class="text-xs font-semibold text-slate-500">Upload a product image to find visually similar items</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeImageSearchModal()" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-800 flex items-center justify-center transition">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="py-5 space-y-4">
                    <!-- Upload Dropzone -->
                    <div id="image-dropzone" onclick="triggerSearchImagePicker()" ondragover="handleSearchDragOver(event)" ondragleave="handleSearchDragLeave(event)" ondrop="handleSearchDrop(event)"
                        class="group relative flex flex-col items-center justify-center border-2 border-dashed border-slate-200 hover:border-indigo-400 bg-slate-50/50 hover:bg-indigo-50/30 rounded-2xl p-8 cursor-pointer transition-all text-center">
                        <div class="w-14 h-14 rounded-2xl bg-indigo-100/70 group-hover:bg-indigo-600 flex items-center justify-center text-indigo-600 group-hover:text-white transition-all shadow-sm mb-3">
                            <i class="fa-solid fa-cloud-arrow-up text-2xl"></i>
                        </div>
                        <p class="text-sm font-bold text-slate-700">Click or drag image file here</p>
                        <p class="text-xs text-slate-450 mt-1 font-medium">Supports JPG, PNG, WEBP (Max 10MB)</p>
                        <input type="file" id="search-image-file-input" accept="image/jpeg, image/png, image/webp" class="hidden" onchange="handleSearchImageSelect(this)">
                    </div>

                    <!-- Selected Image Preview Area -->
                    <div id="search-image-preview-container" class="hidden border border-slate-200 rounded-2xl p-3 bg-slate-50 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 overflow-hidden">
                            <img id="search-image-preview-img" src="" class="w-14 h-14 rounded-xl object-cover border border-slate-200 flex-shrink-0 shadow-sm" alt="Preview">
                            <div class="overflow-hidden">
                                <p id="search-image-preview-name" class="text-xs font-bold text-slate-800 truncate">selected_image.jpg</p>
                                <span id="search-image-preview-size" class="text-[11px] font-semibold text-slate-500">Ready to search</span>
                            </div>
                        </div>
                        <button type="button" onclick="removeSearchImagePreview()" class="w-7 h-7 rounded-lg bg-red-50 text-red-500 hover:bg-red-100 flex items-center justify-center transition flex-shrink-0">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeImageSearchModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition">
                        Cancel
                    </button>
                    <button type="button" id="btn-submit-image-search" disabled onclick="submitImageSearch()" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-md transition flex items-center gap-2">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span id="btn-submit-image-search-text">Search Matches</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= EDIT PRODUCT MODAL ================= -->
    <div id="editProductModal" class="fixed inset-0 z-50 hidden items-center justify-center">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeEditProductModal()"></div>
        <div
            class="relative bg-white rounded-2xl shadow-xl w-full max-w-6xl mx-4 z-10 overflow-hidden transform transition-all border border-slate-100 max-h-[90vh] flex flex-col">
            <!-- Modal Header -->
            <div class="px-6 py-5 bg-slate-50 border-b border-slate-100 flex items-center justify-between flex-shrink-0">
                <h3 class="text-lg font-bold text-slate-900">Edit Product</h3>
                <button onclick="closeEditProductModal()" class="text-slate-400 hover:text-slate-650 transition">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <form id="editProductForm" onsubmit="submitEditProduct(event)" class="p-6 space-y-4 overflow-y-auto flex-1">
                @csrf
                @method('PATCH')
                <input type="hidden" id="edit_folder" name="folder">

                <!-- Client Details Section -->
                <div id="edit_client_details_section" class="hidden border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2 mb-4">
                        <i class="fa-solid fa-user-tie text-blue-500"></i>
                        <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Client Details</h4>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Client Name</label>
                            <input type="text" id="edit_client_name" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm bg-slate-50 cursor-not-allowed" readonly>
                        </div>
                        <div>
                            <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Company</label>
                            <input type="text" id="edit_client_company" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm bg-slate-50 cursor-not-allowed" readonly>
                        </div>
                        <div>
                            <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Email</label>
                            <input type="email" id="edit_client_email" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm bg-slate-50 cursor-not-allowed" readonly>
                        </div>
                        <div>
                            <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Phone</label>
                            <input type="tel" id="edit_client_phone" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm bg-slate-50 cursor-not-allowed" readonly>
                        </div>
                    </div>
                </div>

                <!-- Barcode & Folder Type -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Barcode</label>
                        <input type="text" id="edit_barcode" name="barcode" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-100 transition-all font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Folder Type</label>
                        <input type="text" id="edit_folder_type" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm bg-slate-50 cursor-not-allowed" readonly>
                    </div>
                </div>

                <!-- Product Name & Description -->
                <div>
                    <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Product Name</label>
                    <input type="text" id="edit_product_name" name="product_name" required class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-100 transition-all font-semibold">
                </div>
                <div>
                    <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Description</label>
                    <textarea id="edit_notes" name="notes" rows="4" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-100 transition-all font-medium" placeholder="Add product description..."></textarea>
                </div>

                <!-- Category, Sub Category, Sub Sub Category -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Category</label>
                        <input type="text" id="edit_category" name="category" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Sub Category</label>
                        <input type="text" id="edit_sub_category" name="sub_category" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Sub Sub Category</label>
                        <input type="text" id="edit_sub_sub_category" name="sub_sub_category" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                </div>

                <!-- Condition, Grade, Location -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Condition</label>
                        <select id="edit_condition" name="condition" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold text-slate-700">
                            <option value="">Select Condition</option>
                            <option value="New">New</option>
                            <option value="Like New">Like New</option>
                            <option value="Good">Good</option>
                            <option value="Fair">Fair</option>
                            <option value="Poor">Poor</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Grade</label>
                        <input type="text" id="edit_grade" name="grade" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Location</label>
                        <input type="text" id="edit_location" name="location" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                </div>

                <!-- Value, Quantity, Weight -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Estimated Value ($)</label>
                        <input type="text" id="edit_value" name="value" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Quantity</label>
                        <input type="number" id="edit_quantity" name="quantity" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Weight (lbs)</label>
                        <input type="text" id="edit_weight" name="weight" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                </div>

                <!-- Serial Number & Intake Employee -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Serial Number</label>
                        <input type="text" id="edit_serial_number" name="serial_number" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Intake Employee</label>
                        <input type="text" id="edit_user" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm bg-slate-50 cursor-not-allowed" readonly>
                    </div>
                </div>

                <!-- Parcel Dimensions -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Parcel Length</label>
                        <input type="text" id="edit_parcel_length" name="parcel_length" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Parcel Width</label>
                        <input type="text" id="edit_parcel_width" name="parcel_width" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Parcel Height</label>
                        <input type="text" id="edit_parcel_height" name="parcel_height" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Parcel Weight</label>
                        <input type="text" id="edit_parcel_weight" name="parcel_weight" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold">
                    </div>
                </div>

                <!-- Links -->
                <div>
                    <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4">Links</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">eBay Link</label>
                            <input type="url" id="edit_ebay_link" name="ebay_link" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold" placeholder="https://...">
                        </div>
                        <div>
                            <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Website Link</label>
                            <input type="url" id="edit_website_link" name="website_link" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold" placeholder="https://...">
                        </div>
                        <div>
                            <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Social Media 1</label>
                            <input type="url" id="edit_social_media_1" name="social_media_1" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold" placeholder="https://...">
                        </div>
                        <div>
                            <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Social Media 2</label>
                            <input type="url" id="edit_social_media_2" name="social_media_2" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold" placeholder="https://...">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase font-bold tracking-wider text-slate-600 mb-2">Social Media 3</label>
                            <input type="url" id="edit_social_media_3" name="social_media_3" class="w-full px-4 py-3 border border-slate-200 rounded-xl text-sm outline-none focus:border-indigo-500 transition-all font-semibold" placeholder="https://...">
                        </div>
                    </div>
                </div>

                <!-- Images Section -->
                <div class="border-t border-slate-100 pt-4">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-images text-indigo-500"></i>
                            <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Images (<span id="edit_image_count">0</span>)</h4>
                        </div>
                        <label class="inline-flex items-center gap-1 px-2 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-[10px] font-bold uppercase tracking-wider rounded-lg transition-all cursor-pointer">
                            <i class="fa-solid fa-plus text-xs"></i> Add Photo
                            <input type="file" name="images[]" multiple accept="image/*" class="hidden" onchange="handleEditImageUpload(this)">
                        </label>
                    </div>
                    
                    <div id="edit_images_grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                        <!-- Images will be populated here -->
                    </div>

                    <!-- Upload progress -->
                    <div id="edit_upload_progress" class="hidden mt-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="text-xs font-semibold text-blue-700 mb-2">Uploading images...</div>
                        <div class="w-full bg-blue-100 rounded-full h-2 overflow-hidden">
                            <div id="edit_progress_bar" class="bg-blue-500 h-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>

                    <!-- Delete progress -->
                    <div id="edit_delete_progress" class="hidden mt-4 p-3 bg-amber-50 border border-amber-200 rounded-lg">
                        <div class="text-xs font-semibold text-amber-700 mb-2">Deleting image...</div>
                        <div class="w-full bg-amber-100 rounded-full h-2 overflow-hidden">
                            <div id="edit_delete_progress_bar" class="bg-amber-500 h-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Modal Footer -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 px-6 py-4 flex-shrink-0 bg-slate-50">
                <button type="button" onclick="closeEditProductModal()" class="px-6 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl transition">
                    Cancel
                </button>
                <button type="submit" form="editProductForm" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-md hover:shadow-lg transition">
                    <i class="fa-solid fa-check mr-2"></i> Save Changes
                </button>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        window.showNotification = window.showNotification || function(message, type = 'info') {
            const isError = type === 'error';
            const bgClass = isError ? 'bg-red-600' : 'bg-emerald-600';
            const notification = document.createElement('div');
            notification.className = `fixed bottom-5 right-5 z-[200] px-5 py-3 rounded-xl text-white font-semibold text-sm shadow-xl transition-all duration-300 transform translate-y-2 opacity-0 ${bgClass}`;
            notification.textContent = message;
            document.body.appendChild(notification);
            requestAnimationFrame(() => {
                notification.classList.remove('translate-y-2', 'opacity-0');
            });
            setTimeout(() => {
                notification.classList.add('opacity-0', 'translate-y-2');
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        };

        // Update Product Status via AJAX
        window.updateProductStatus = async function(folder, newStatus) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            try {
                const response = await fetch(`/admin/ebay-products/${encodeURIComponent(folder)}/update-status`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        status: newStatus
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    // Update the card HTML
                    const currentCard = document.getElementById(`product-card-${folder}`);
                    if (currentCard && data.html) {
                        currentCard.outerHTML = data.html;
                    }
                    
                    if (window.showNotification) {
                        showNotification(`Status updated to ${newStatus}`, 'success');
                    }
                } else {
                    throw new Error(data.message || 'Failed to update status');
                }
            } catch (err) {
                console.error('Status update error:', err);
                if (window.showNotification) {
                    showNotification('Failed to update status', 'error');
                }
            }
        };

        // Set baseUrl for barcode generation fallback if needed
        window.EbayProducts = window.EbayProducts || { baseUrl: '/admin/ebay-products' };

        // Blinking Red Card Alert Toggle & Persistence to Server
        window.toggleBlinkingRedCard = async function(btnOrFolder, folderId) {
            let card = null;
            let folder = folderId;

            if (btnOrFolder && btnOrFolder.closest) {
                card = btnOrFolder.closest('.product-card');
                if (!folder && card) {
                    folder = card.getAttribute('data-folder');
                }
            }
            if (!card && (typeof btnOrFolder === 'string')) {
                folder = btnOrFolder;
                card = document.getElementById('product-card-' + folder) || document.querySelector(`.product-card[data-folder="${folder}"]`);
            }
            if (!card && folder) {
                card = document.getElementById('product-card-' + folder) || document.querySelector(`.product-card[data-folder="${folder}"]`);
            }

            if (!folder) {
                console.error('Card element not found for folder:', folder);
                return;
            }

            const btn = (btnOrFolder && btnOrFolder.tagName === 'BUTTON') ? btnOrFolder : (card ? card.querySelector('.btn-blink-toggle') : null);
            if (btn) btn.disabled = true;

            const wasBlinking = card ? card.classList.contains('blinking-red-card') : false;
            const willBlink = !wasBlinking;

            // Optimistic UI update
            if (card) {
                if (willBlink) {
                    card.classList.add('blinking-red-card');
                    card.setAttribute('style', 'animation: blinkRedFolder 0.5s infinite ease-in-out !important; background-color: #dc2626 !important; border-color: #991b1b !important;');
                } else {
                    card.classList.remove('blinking-red-card');
                    card.removeAttribute('style');
                }
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            try {
                const response = await fetch(`/admin/ebay-products/${encodeURIComponent(folder)}/toggle-blink`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'X-HTTP-Method-Override': 'PATCH',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json'
                    }
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    const currentCard = document.getElementById(`product-card-${folder}`);
                    if (currentCard && data.html) {
                        currentCard.outerHTML = data.html;
                    }
                    if (data.blinking) {
                        if (window.showNotification) showNotification('Folder marked with Blinking Red Alert!', 'error');
                    } else {
                        if (window.showNotification) showNotification('Blinking Red Alert removed.', 'info');
                    }
                } else {
                    throw new Error(data.message || 'Failed to update alert state.');
                }
            } catch (err) {
                console.error('Toggle blink error:', err);
                // Rollback optimistic update
                if (card) {
                    if (wasBlinking) {
                        card.classList.add('blinking-red-card');
                        card.setAttribute('style', 'animation: blinkRedFolder 0.5s infinite ease-in-out !important; background-color: #dc2626 !important; border-color: #991b1b !important;');
                    } else {
                        card.classList.remove('blinking-red-card');
                        card.removeAttribute('style');
                    }
                }
                if (window.showNotification) {
                    showNotification('Could not save blinking alert to server.', 'warning');
                }
            } finally {
                const currentCard = document.getElementById(`product-card-${folder}`);
                const finalBtn = currentCard ? currentCard.querySelector('.btn-blink-toggle') : btn;
                if (finalBtn) finalBtn.disabled = false;
            }
        };

        // Product Issue Alert Email Modal functions
        window.openProductAlertModal = function(btn) {
            if (!btn) return;
            const folder = btn.dataset.folder;
            const productNo = btn.dataset.productNo || 'N/A';
            const productName = btn.dataset.productName || 'Product';
            const category = btn.dataset.category || '-';
            const location = btn.dataset.location || '-';
            const serial = btn.dataset.serial || '-';
            const quantity = btn.dataset.quantity || '1';
            const isBlinking = btn.dataset.blinking === '1';
            const imageUrl = btn.dataset.image;

            document.getElementById('alert-modal-folder').value = folder;
            document.getElementById('alert-modal-product-no-badge').textContent = '#' + productNo;
            document.getElementById('alert-modal-product-title').textContent = productName;
            document.getElementById('alert-modal-category').textContent = category;
            document.getElementById('alert-modal-location').textContent = location;
            document.getElementById('alert-modal-serial').textContent = serial;
            document.getElementById('alert-modal-quantity').textContent = quantity;

            // Thumbnail preview
            const thumbImg = document.getElementById('alert-modal-thumb');
            const thumbFallback = document.getElementById('alert-modal-thumb-fallback');
            if (imageUrl) {
                thumbImg.src = imageUrl;
                thumbImg.classList.remove('hidden');
                thumbFallback.classList.add('hidden');
            } else {
                thumbImg.classList.add('hidden');
                thumbFallback.classList.remove('hidden');
            }

            // Form defaults
            document.getElementById('alert-modal-recipient').value = 'sal@it-investmentrecoveries.com';
            document.getElementById('alert-modal-subject').value = `[Product Issue Alert] Product #${productNo} - ${productName}`;
            document.getElementById('alert-modal-message').value = 
`Item has an issue requiring attention:
- Product No: #${productNo}
- Title: ${productName}
- Location: ${location}
- Serial Number: ${serial}
- Quantity: ${quantity}

Issue Details:
`;

            const errorBanner = document.getElementById('alert-modal-error-banner');
            if (errorBanner) {
                errorBanner.textContent = '';
                errorBanner.classList.add('hidden');
            }

            const blinkCheck = document.getElementById('alert-modal-set-blinking');
            const clearBtn = document.getElementById('alert-modal-clear-blink-btn');
            blinkCheck.checked = true;
            if (isBlinking) {
                clearBtn.classList.remove('hidden');
            } else {
                clearBtn.classList.add('hidden');
            }

            const modal = document.getElementById('productIssueAlertModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                const msgBox = document.getElementById('alert-modal-message');
                if (msgBox) {
                    msgBox.focus();
                    msgBox.setSelectionRange(msgBox.value.length, msgBox.value.length);
                }
            }, 100);
        };

        window.closeProductAlertModal = function() {
            const modal = document.getElementById('productIssueAlertModal');
            if (modal) {
                modal.classList.remove('flex');
                modal.classList.add('hidden');
            }
        };

        window.clearBlinkFromModal = async function() {
            const folder = document.getElementById('alert-modal-folder').value;
            if (!folder) return;
            closeProductAlertModal();
            await window.toggleBlinkingRedCard(null, folder);
        };

        window.submitProductAlertEmail = async function() {
            const folder = document.getElementById('alert-modal-folder').value;
            const recipient = document.getElementById('alert-modal-recipient').value.trim();
            const subject = document.getElementById('alert-modal-subject').value.trim();
            const message = document.getElementById('alert-modal-message').value.trim();
            const blinking = document.getElementById('alert-modal-set-blinking').checked;
            const errorBanner = document.getElementById('alert-modal-error-banner');

            if (errorBanner) {
                errorBanner.textContent = '';
                errorBanner.classList.add('hidden');
            }

            if (!folder) {
                alert('Missing folder identifier.');
                return;
            }
            if (!recipient) {
                if (errorBanner) {
                    errorBanner.textContent = 'Please enter a recipient email address.';
                    errorBanner.classList.remove('hidden');
                }
                document.getElementById('alert-modal-recipient').focus();
                return;
            }
            if (!message) {
                if (errorBanner) {
                    errorBanner.textContent = 'Please enter issue details.';
                    errorBanner.classList.remove('hidden');
                }
                document.getElementById('alert-modal-message').focus();
                return;
            }

            const submitBtn = document.getElementById('alert-modal-submit-btn');
            const submitText = document.getElementById('alert-modal-submit-text');
            const originalText = submitText.textContent;
            submitBtn.disabled = true;
            submitText.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Sending...';

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            try {
                const response = await fetch(`{{ url('/admin/ebay-products') }}/${encodeURIComponent(folder)}/send-issue-alert`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        recipient: recipient,
                        subject: subject,
                        message: message,
                        blinking: blinking
                    })
                });

                const rawText = await response.text();
                let data = {};
                try {
                    data = rawText ? JSON.parse(rawText) : {};
                } catch (parseErr) {
                    data = { success: false, message: `Server returned an unexpected response (${response.status}).` };
                }

                if (data.html) {
                    const currentCard = document.getElementById(`product-card-${folder}`);
                    if (currentCard) {
                        currentCard.outerHTML = data.html;
                    }
                }

                if (response.ok && data.success && data.mail_sent !== false) {
                    closeProductAlertModal();
                    if (window.showNotification) {
                        showNotification(data.message, 'success');
                    } else {
                        alert(data.message);
                    }
                } else {
                    const errMsg = data.mail_error || data.message || `Failed to send alert email (${response.status}).`;
                    if (errorBanner) {
                        errorBanner.textContent = errMsg;
                        errorBanner.classList.remove('hidden');
                    }
                    if (window.showNotification) {
                        showNotification(errMsg, 'error');
                    } else {
                        alert('Error: ' + errMsg);
                    }
                }
            } catch (err) {
                console.error('Error sending issue alert:', err);
                const errMsg = err.message || 'Network error while sending email.';
                if (errorBanner) {
                    errorBanner.textContent = errMsg;
                    errorBanner.classList.remove('hidden');
                }
                if (window.showNotification) {
                    showNotification(errMsg, 'error');
                } else {
                    alert('Error: ' + errMsg);
                }
            } finally {
                submitBtn.disabled = false;
                submitText.textContent = originalText;
            }
        };

        window.restoreBlinkingCards = function() {};

        $(document).ready(function() {
            // One-time sync: migrate any previously saved local storage alerts to the server
            try {
                const legacyBlinking = JSON.parse(localStorage.getItem('ebay_blinking_folders') || '[]');
                if (Array.isArray(legacyBlinking) && legacyBlinking.length > 0) {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                    legacyBlinking.forEach(async (folder) => {
                        const card = document.getElementById('product-card-' + folder);
                        if (card && !card.classList.contains('blinking-red-card')) {
                            try {
                                const res = await fetch(`/admin/ebay-products/${encodeURIComponent(folder)}/toggle-blink`, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': token,
                                        'X-HTTP-Method-Override': 'PATCH',
                                        'Accept': 'application/json',
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'Content-Type': 'application/json'
                                    },
                                    body: JSON.stringify({ blinking: true })
                                });
                                const d = await res.json();
                                if (d.success && d.html) {
                                    const c = document.getElementById('product-card-' + folder);
                                    if (c) c.outerHTML = d.html;
                                }
                            } catch (e) {}
                        }
                    });
                    localStorage.removeItem('ebay_blinking_folders');
                }
            } catch (e) {}
        });

        window.closeAddToInventoryModal = function() {
            $('#addToInventoryModal').addClass('hidden');
        };

        window.updateEbayInventoryRemaining = function() {
            const $qty = $('#inv-quantity');
            const availableQty = parseInt($qty.data('available'), 10) || 0;
            const rawVal = $qty.val();
            const selectedQty = parseInt(rawVal, 10) || 0;
            const remaining = Math.max(0, availableQty - selectedQty);

            $('#inv-remaining-display').val(`${remaining} items`);

            const $error = $('#quantity-error');
            const $submitBtn = $('#inv-submit-btn');

            if (rawVal === '' || selectedQty <= 0) {
                $error.text('Please enter a valid quantity (at least 1)').removeClass('hidden');
                $submitBtn.prop('disabled', true);
                return false;
            }
            if (selectedQty > availableQty) {
                $error.text(`Not enough items available. Only ${availableQty} item(s) in folder.`).removeClass('hidden');
                $submitBtn.prop('disabled', true);
                return false;
            }

            $error.addClass('hidden');
            $submitBtn.prop('disabled', false);
            return true;
        };

        $(document).off('input', '#inv-quantity').on('input', '#inv-quantity', window.updateEbayInventoryRemaining);

        window.openEbayToInventoryModal = function(btn) {
            const folder = typeof btn === 'string' ? btn : btn.getAttribute('data-folder');

            $.ajax({
                url: `/admin/ebay-products/${encodeURIComponent(folder)}/prepare-inventory`,
                type: 'GET',
                success: (response) => {
                    const item = response.item || {};
                    const invData = response.inventoryData || {};
                    const pallets = Array.isArray(response.pallets_list) ? response.pallets_list : [];

                    $('#inventory-item-id').val(item.id || '');
                    $('#inv-name').val(invData.name || item.product_name || '');
                    $('#inv-name-label').text(invData.name || item.product_name || '');

                    const $folderTypeBadge = $('#inv-header-folder-type');
                    if (item.folder_type) {
                        $folderTypeBadge.text(item.folder_type).removeClass('hidden');
                    } else {
                        $folderTypeBadge.addClass('hidden');
                    }

                    $('#inv-footer-product-no').text(item.product_no ? `#${item.product_no}` : '--');
                    $('#inv-footer-folder-type').text(item.folder_type || 'Ebay');

                    // Category hierarchy initialization & preset selection
                    if (window.categoryHierarchyManager) {
                        window.categoryHierarchyManager.initialize();
                        window.categoryHierarchyManager.whenReady().then(() => {
                            if (invData.category_id) {
                                window.categoryHierarchyManager.selectPresetCategories(
                                    invData.category_id,
                                    invData.sub_category_id || null,
                                    invData.sub_sub_category_id || null
                                );
                            } else {
                                window.categoryHierarchyManager.clearSubCategories();
                                window.categoryHierarchyManager.clearSubSubCategories();
                                const catSel = document.getElementById('inv-category-select');
                                if (catSel) catSel.value = '';
                                $('#inv-category-id').val('');
                                $('#inv-category').val(invData.category || '');
                                $('#inv-sub_category').val(invData.sub_category || '');
                                $('#inv-sub_sub_category').val(invData.sub_sub_category || '');
                            }
                        });
                    }

                    // Column 1: Device & Customer
                    $('#inv-technician').val(invData.customer_name || '');
                    $('#inv-customer-phone').val(invData.customer_phone || '');
                    $('#inv-customer-email').val(invData.customer_email || '');
                    $('#inv-device-type').val(invData.device_type || item.product_name || '');
                    $('#inv-os').val(invData.operating_system || '');
                    $('#inv-brand-category').val(invData.brand_category || item.product_name || '');
                    $('#inv-device-specs').val(invData.device_specs || '');

                    const normalizedStatus = (invData.status || '').toUpperCase() === 'OUT OF STOCK' ? 'Out of Stock' : 'In Stock';
                    $('#inv-status').val(normalizedStatus);
                    $('#inv-location').val(invData.put_away_location || '');
                    $('#inv-serial-number').val(invData.serial_number || '');

                    // Column 2: Price, Pallet, Quantity, Remaining, Parcel Dimensions
                    const numericPrice = parseFloat(invData.price);
                    $('#inv-price').val(!isNaN(numericPrice) && numericPrice > 0 ? numericPrice.toFixed(2) : '');

                    const $palletSelect = $('#inv-pallet-number');
                    let palletOptions = '<option value="">-- No Pallet --</option>';
                    pallets.forEach((pallet) => {
                        const bc = pallet.barcode_number || '';
                        const selected = invData.pallet_number && invData.pallet_number === bc ? 'selected' : '';
                        palletOptions += `<option value="${$('<div>').text(bc).html()}" ${selected}>${$('<div>').text(bc).html()}</option>`;
                    });
                    $palletSelect.html(palletOptions);

                    const availableQty = parseInt(invData.quantity, 10) || 0;
                    $('#inv-quantity').val(availableQty);
                    $('#inv-quantity').data('available', availableQty);
                    $('#inv-quantity').attr('max', availableQty);
                    window.updateEbayInventoryRemaining();

                    $('#shippo-length').val(invData.parcel_length || '');
                    $('#shippo-width').val(invData.parcel_width || '');
                    $('#shippo-height').val(invData.parcel_height || '');
                    $('#shippo-weight').val(invData.parcel_weight || '');

                    // Column 3: Notes, Photos & Media, Barcode
                    $('#inv-notes').val(invData.notes || '');
                    $('#inv-barcode').val(invData.barcode || '');
                    if (typeof window.syncTransferInventoryHeaderBarcode === 'function') {
                        window.syncTransferInventoryHeaderBarcode(invData.barcode || '');
                    }
                    $('#inv-generated-barcode-display').addClass('hidden');
                    $('#inv-generated-barcode-image').attr('src', '');
                    $('#inv-generated-barcode-number').text('---');
                    $('#inv-generated-barcode-text').text('---');

                    if (window.inventoryPhotoManager && Array.isArray(invData.images)) {
                        window.inventoryPhotoManager.accumulatedFiles = [];
                        invData.images.forEach(img => {
                            window.inventoryPhotoManager.accumulatedFiles.push({
                                id: window.inventoryPhotoManager.generateId(),
                                file: null,
                                dataUrl: img.url,
                                filename: img.filename
                            });
                        });
                    }

                    $('#inv-submit-spinner').addClass('hidden');
                    $('#inv-submit-text').text('Save to Inventory');
                    $('#addToInventoryModal').removeClass('hidden');

                    if (window.inventoryPhotoManager) {
                        window.inventoryPhotoManager.refreshPhotoPreview();
                    }

                    const firstInput = document.getElementById('inv-technician');
                    if (firstInput) {
                        requestAnimationFrame(() => firstInput.focus());
                    }

                    $(document).off('submit', '#saveToInventoryForm').on('submit', '#saveToInventoryForm', async (e) => {
                        e.preventDefault();
                        if (!window.updateEbayInventoryRemaining()) return;

                        const submitBtn = $('#inv-submit-btn');
                        const submitSpinner = $('#inv-submit-spinner');
                        const submitText = $('#inv-submit-text');

                        submitBtn.prop('disabled', true);
                        submitSpinner.removeClass('hidden');
                        submitText.text('Saving...');

                        const formData = new FormData(e.target);
                        const csrfToken = $('meta[name="csrf-token"]').attr('content');
                        if (csrfToken) {
                            formData.append('_token', csrfToken);
                        }
                        formData.append('source_type', 'ebay_products');

                        if (window.inventoryPhotoManager && window.inventoryPhotoManager.getFiles) {
                            const files = await window.inventoryPhotoManager.getFiles();
                            if (files.length > 0) {
                                files.forEach(file => {
                                    formData.append('repair_photos[]', file);
                                });
                            } else {
                                formData.append('kept_ebay_photos_present', '1');
                                (window.inventoryPhotoManager.accumulatedFiles || []).forEach(photo => {
                                    if (photo && photo.filename) {
                                        formData.append('kept_ebay_photos[]', photo.filename);
                                    }
                                });
                            }
                        }

                        $.ajax({
                            url: `/admin/ebay-products/${encodeURIComponent(folder)}/save-inventory`,
                            type: 'POST',
                            data: formData,
                            processData: false,
                            contentType: false,
                            headers: {
                                'X-CSRF-TOKEN': csrfToken
                            },
                            success: (response) => {
                                window.showNotification(response.message || 'Saved to inventory successfully!', 'success');
                                setTimeout(() => {
                                    window.closeAddToInventoryModal();
                                    location.reload();
                                }, 1000);
                            },
                            error: (xhr) => {
                                const message = xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed to save to inventory';
                                window.showNotification(message, 'error');
                                submitBtn.prop('disabled', false);
                                submitSpinner.addClass('hidden');
                                submitText.text('Save to Inventory');
                            },
                        });
                    });
                },
                error: () => {
                    window.showNotification('Failed to prepare item for inventory', 'error');
                }
            });
        };
    </script>

    <script>
        (() => {
            // --- Globals ---
            const urls = {
                store: "{{ route('admin.ebay-products.store') }}",
                tempUpload: "{{ route('admin.ebay-products.temp-upload') }}",
                index: "{{ route('admin.ebay-products.index') }}"
            };

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

            // Active upload queues tracking
            let activeUploads = {
                add: 0,
                edit: 0
            };

            // Arrays containing temporary UUIDs returned from backend
            let tempImageIds = {
                add: [],
                edit: []
            };

            // Webcam stream handlers
            let webcamStreams = {
                add: null,
                edit: null
            };
            let webcamCaptureCount = {
                add: 0,
                edit: 0
            };

            // Live filtration search debouncer
            let debounceTimer = null;

            // ==========================================
            //         CATEGORY DROPDOWN LOGIC
            // ==========================================
            window.onCategoryChange = async (type, preselectedSub = null, preselectedSubSub = null) => {
                if (!type) {
                    if (window.categoryHierarchyManager && typeof window.categoryHierarchyManager.onCategoryChange === 'function') {
                        window.categoryHierarchyManager.onCategoryChange();
                    }
                    return;
                }
                const catSelect = document.getElementById(`${type}_category`);
                const subSelect = document.getElementById(`${type}_sub_category`);
                const subSubSelect = document.getElementById(`${type}_sub_sub_category`);

                if (!subSelect) return;
                subSelect.innerHTML = '<option value="">Select Sub Category</option>';
                subSelect.disabled = true;
                if (subSubSelect) {
                    subSubSelect.innerHTML = '<option value="">Select Sub Sub Category</option>';
                    subSubSelect.disabled = true;
                }

                if (!catSelect || !catSelect.value) return;

                const selectedOpt = catSelect.options[catSelect.selectedIndex];
                const catId = selectedOpt?.getAttribute('data-id') || catSelect.value;

                try {
                    const response = await fetch(`{{ route('admin.items-lot.sub-categories') }}?parent_id=${encodeURIComponent(catId)}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const data = await response.json();
                    if (data.success && Array.isArray(data.categories) && data.categories.length > 0) {
                        subSelect.disabled = false;
                        let matchedSubId = null;
                        data.categories.forEach(sub => {
                            const opt = document.createElement('option');
                            opt.value = sub.name;
                            opt.setAttribute('data-id', sub.id);
                            opt.textContent = sub.name;
                            if (preselectedSub && (preselectedSub === sub.name || preselectedSub == sub.id)) {
                                opt.selected = true;
                                matchedSubId = sub.id;
                            }
                            subSelect.appendChild(opt);
                        });
                        if (preselectedSub && !matchedSubId) {
                            const opt = document.createElement('option');
                            opt.value = preselectedSub;
                            opt.textContent = preselectedSub;
                            opt.selected = true;
                            subSelect.appendChild(opt);
                        }
                        if (matchedSubId || preselectedSub) {
                            await onSubCategoryChange(type, preselectedSubSub);
                        }
                    } else if (preselectedSub) {
                        subSelect.disabled = false;
                        const opt = document.createElement('option');
                        opt.value = preselectedSub;
                        opt.textContent = preselectedSub;
                        opt.selected = true;
                        subSelect.appendChild(opt);
                    }
                } catch (e) {
                    console.error('Error loading subcategories:', e);
                }
            };

            window.onSubCategoryChange = async (type, preselectedSubSub = null) => {
                if (!type) {
                    if (window.categoryHierarchyManager && typeof window.categoryHierarchyManager.onSubCategoryChange === 'function') {
                        window.categoryHierarchyManager.onSubCategoryChange();
                    }
                    return;
                }
                const subSelect = document.getElementById(`${type}_sub_category`);
                const subSubSelect = document.getElementById(`${type}_sub_sub_category`);

                if (!subSubSelect) return;
                subSubSelect.innerHTML = '<option value="">Select Sub Sub Category</option>';
                subSubSelect.disabled = true;

                if (!subSelect || !subSelect.value) return;

                const selectedOpt = subSelect.options[subSelect.selectedIndex];
                const subId = selectedOpt?.getAttribute('data-id') || subSelect.value;

                try {
                    const response = await fetch(`{{ route('admin.items-lot.sub-categories') }}?parent_id=${encodeURIComponent(subId)}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const data = await response.json();
                    if (data.success && Array.isArray(data.categories) && data.categories.length > 0) {
                        subSubSelect.disabled = false;
                        let matchedSubSub = false;
                        data.categories.forEach(subSub => {
                            const opt = document.createElement('option');
                            opt.value = subSub.name;
                            opt.setAttribute('data-id', subSub.id);
                            opt.textContent = subSub.name;
                            if (preselectedSubSub && (preselectedSubSub === subSub.name || preselectedSubSub == subSub.id)) {
                                opt.selected = true;
                                matchedSubSub = true;
                            }
                            subSubSelect.appendChild(opt);
                        });
                        if (preselectedSubSub && !matchedSubSub) {
                            const opt = document.createElement('option');
                            opt.value = preselectedSubSub;
                            opt.textContent = preselectedSubSub;
                            opt.selected = true;
                            subSubSelect.appendChild(opt);
                        }
                    } else if (preselectedSubSub) {
                        subSubSelect.disabled = false;
                        const opt = document.createElement('option');
                        opt.value = preselectedSubSub;
                        opt.textContent = preselectedSubSub;
                        opt.selected = true;
                        subSubSelect.appendChild(opt);
                    }
                } catch (e) {
                    console.error('Error loading sub-subcategories:', e);
                }
            };

            // ==========================================
            //         MODAL ACTIONS
            // ==========================================
            window.openAddProductModal = () => {
                document.getElementById('addProductForm').reset();
                if (document.getElementById('add_category')) {
                    document.getElementById('add_category').value = '';
                }
                if (document.getElementById('add_sub_category')) {
                    document.getElementById('add_sub_category').innerHTML = '<option value="">Select Sub Category</option>';
                    document.getElementById('add_sub_category').disabled = true;
                }
                if (document.getElementById('add_sub_sub_category')) {
                    document.getElementById('add_sub_sub_category').innerHTML = '<option value="">Select Sub Sub Category</option>';
                    document.getElementById('add_sub_sub_category').disabled = true;
                }
                document.getElementById('add-previews-grid').innerHTML = '';
                document.getElementById('add-images-status-text').textContent = '0 selected';
                document.getElementById('add-images-status-text').className =
                    'text-xs font-bold uppercase tracking-wider text-slate-450';
                tempImageIds.add = [];
                activeUploads.add = 0;
                updateSubmitButtonState('add');

                const modal = document.getElementById('addProductModal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');

                setTimeout(() => document.getElementById('add_folder_name').focus(), 100);
            };

            window.closeAddProductModal = () => {
                stopWebcam('add');
                const modal = document.getElementById('addProductModal');
                modal.classList.remove('flex');
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            };

            window.openEditProductModal = (button) => {
                const encodedData = button.getAttribute('data-product-json');
                const product = JSON.parse(atob(encodedData));

                document.getElementById('edit_folder').value = product.folder;
                document.getElementById('edit_folder_name').value = product.folder_name;
                document.getElementById('edit_condition').value = product.condition;
                document.getElementById('edit_grade').value = product.grade || '';
                document.getElementById('edit_folder_type').value = product.folder_type;

                const catVal = product.category || '';
                const subCatVal = product.sub_category || '';
                const subSubCatVal = product.sub_sub_category || '';

                const catSelect = document.getElementById('edit_category');
                if (catSelect) {
                    catSelect.value = catVal;
                    if (catVal && catSelect.selectedIndex <= 0) {
                        let exists = Array.from(catSelect.options).some(o => o.value === catVal);
                        if (!exists) {
                            const opt = document.createElement('option');
                            opt.value = catVal;
                            opt.textContent = catVal;
                            opt.selected = true;
                            catSelect.appendChild(opt);
                        } else {
                            catSelect.value = catVal;
                        }
                    }
                    window.onCategoryChange('edit', subCatVal, subSubCatVal);
                }
                document.getElementById('edit_location').value = product.location;
                document.getElementById('edit_quantity').value = product.quantity;
                document.getElementById('edit_notes').value = product.notes;
                document.getElementById('edit_serial_number').value = product.serial_number || '';
                document.getElementById('edit_weight').value = product.weight || '';
                document.getElementById('edit_parcel_length').value = product.parcel_length || '';
                document.getElementById('edit_parcel_width').value = product.parcel_width || '';
                document.getElementById('edit_parcel_height').value = product.parcel_height || '';
                document.getElementById('edit_parcel_weight').value = product.parcel_weight || '';
                document.getElementById('edit_value').value = product.value || product.estimated_value || '';
                document.getElementById('edit_ebay_link').value = product.ebay_link || '';
                document.getElementById('edit_website_link').value = product.website_link || '';
                document.getElementById('edit_social_media_1').value = product.social_media_1 || '';
                document.getElementById('edit_social_media_2').value = product.social_media_2 || '';
                document.getElementById('edit_social_media_3').value = product.social_media_3 || '';

                // Client (read-only)
                const clientName = product.client_name || '';
                document.getElementById('edit_client_name').value = clientName;
                const clientMetaParts = [];
                if (product.client_company) clientMetaParts.push(product.client_company);
                if (product.client_email) clientMetaParts.push(product.client_email);
                if (product.client_phone) clientMetaParts.push(product.client_phone);
                document.getElementById('edit_client_meta').textContent = clientMetaParts.join(' · ');

                // Done status mapping
                let markedVal = product.marked;
                let markedSelectValue = 'remaining';
                if (markedVal === true || markedVal === 'both') {
                    markedSelectValue = 'both';
                } else if (markedVal === 'ebay' || markedVal === 'abid') {
                    markedSelectValue = 'abid';
                } else if (markedVal === 'denver' || markedVal === 'moses') {
                    markedSelectValue = 'moses';
                }
                document.getElementById('edit_marked').value = markedSelectValue;

                // User select mapping
                document.getElementById('edit_user').value = product.user || '';

                document.getElementById('edit-modal-title').textContent = `Edit Folder: ${product.folder_name}`;

                // Clear past local edits
                tempImageIds.edit = [];
                activeUploads.edit = 0;
                updateSubmitButtonState('edit');

                // Render existing images grid
                renderEditImages(product.images, product.folder);

                const modal = document.getElementById('editProductModal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            };

            window.closeEditProductModal = () => {
                stopWebcam('edit');
                const modal = document.getElementById('editProductModal');
                modal.classList.remove('flex');
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            };

            // ==========================================
            //              VIEW PRODUCT MODAL
            // ==========================================
            const viewSetText = (id, value) => {
                const el = document.getElementById(id);
                if (el) el.textContent = (value === null || value === undefined || value === '') ? '—' : String(value);
            };
            const viewSetLink = (id, value) => {
                const el = document.getElementById(id);
                if (!el) return;
                if (value === null || value === undefined || value === '') {
                    el.textContent = '—';
                    return;
                }
                const url = /^https?:\/\//i.test(value) ? value : 'https://' + value;
                el.innerHTML = `<a href="${url}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline break-all">${value}</a>`;
            };

            window.openViewProductModal = (button) => {
                const encodedData = button.getAttribute('data-product-json');
                const product = JSON.parse(atob(encodedData));

                document.getElementById('view-modal-title').textContent = product.folder_name || 'Product Details';

                viewSetText('view_folder_name', product.folder_name);
                viewSetText('view_condition', product.condition);
                viewSetText('view_grade', product.grade || '');
                viewSetText('view_folder_type', product.folder_type);
                viewSetText('view_category', product.category);
                viewSetText('view_sub_category', product.sub_category);
                viewSetText('view_sub_sub_category', product.sub_sub_category);

                viewSetText('view_client_name', product.client_name);
                const clientMetaParts = [];
                if (product.client_company) clientMetaParts.push(product.client_company);
                if (product.client_email) clientMetaParts.push(product.client_email);
                if (product.client_phone) clientMetaParts.push(product.client_phone);
                const clientMetaEl = document.getElementById('view_client_meta');
                if (clientMetaEl) clientMetaEl.textContent = clientMetaParts.join(' · ');

                viewSetText('view_location', product.location);
                viewSetText('view_quantity', product.quantity);

                let markedLabel = 'Remaining';
                const mv = product.marked;
                if (mv === true || mv === 'both') markedLabel = 'Both Done';
                else if (mv === 'ebay' || mv === 'abid') markedLabel = 'Abid Done';
                else if (mv === 'denver' || mv === 'moses') markedLabel = 'Moses Done';
                viewSetText('view_marked', markedLabel);

                viewSetText('view_user', product.user);
                viewSetText('view_serial_number', product.serial_number);
                viewSetText('view_weight', product.weight);
                viewSetText('view_value', product.value || product.estimated_value);
                viewSetText('view_parcel_length', product.parcel_length);
                viewSetText('view_parcel_width', product.parcel_width);
                viewSetText('view_parcel_height', product.parcel_height);
                viewSetText('view_parcel_weight', product.parcel_weight);
                viewSetText('view_notes', product.notes);

                viewSetLink('view_ebay_link', product.ebay_link);
                viewSetLink('view_website_link', product.website_link);
                const socials = [product.social_media_1, product.social_media_2, product.social_media_3].filter(Boolean);
                const socialEl = document.getElementById('view_social_media');
                if (socialEl) {
                    if (socials.length === 0) {
                        socialEl.textContent = '—';
                    } else {
                        socialEl.innerHTML = socials.map(s => {
                            const url = /^https?:\/\//i.test(s) ? s : 'https://' + s;
                            return `<a href="${url}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline block truncate">${s}</a>`;
                        }).join('');
                    }
                }

                const grid = document.getElementById('view-images-grid');
                if (grid) {
                    const imgs = product.images || [];
                    grid.innerHTML = imgs.length
                        ? imgs.map(img => `
                            <a href="${img.url}" target="_blank" rel="noopener noreferrer" class="block aspect-square rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                <img src="${img.url}" alt="${img.original_name || ''}" class="w-full h-full object-cover">
                            </a>`).join('')
                        : '<p class="text-xs font-semibold text-slate-400 col-span-full">No images</p>';
                }

                const modal = document.getElementById('viewProductModal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            };

            window.closeViewProductModal = () => {
                const modal = document.getElementById('viewProductModal');
                modal.classList.remove('flex');
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            };

            // ==========================================
            //         BACKGROUND UPLOADING LOGIC
            // ==========================================
            window.triggerFilePicker = (type) => {
                document.getElementById(`${type}-file-picker`).click();
            };

            window.handleFileSelection = async (input, type) => {
                const files = Array.from(input.files || []);
                input.value = ''; // Reset input to let them select same files again
                if (files.length === 0) return;

                const btn = document.getElementById(`btn-${type}-product-submit`);
                const originalText = btn ? btn.querySelector('span').textContent : '';
                if (btn) {
                    btn.disabled = true;
                    btn.classList.add('opacity-50', 'cursor-not-allowed');
                    btn.querySelector('span').textContent = 'Processing images...';
                }

                for (let i = 0; i < files.length; i++) {
                    const file = files[i];
                    // Skip compression for non-image or small files (< 500KB)
                    if (!file.type.startsWith('image/') || file.size < 500 * 1024) {
                        uploadSingleFile(file, type);
                        continue;
                    }
                    try {
                        const compressedFile = await compressImage(file);
                        uploadSingleFile(compressedFile, type);
                    } catch (e) {
                        console.error('Compression failed, using original', e);
                        uploadSingleFile(file, type);
                    }
                }

                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('opacity-50', 'cursor-not-allowed');
                    btn.querySelector('span').textContent = originalText;
                }
            };

            const compressImage = (file) => {
                return new Promise((resolve, reject) => {
                    const img = new Image();
                    const objectUrl = URL.createObjectURL(file);
                    
                    img.onload = () => {
                        URL.revokeObjectURL(objectUrl);
                        
                        const canvas = document.createElement('canvas');
                        let width = img.width;
                        let height = img.height;
                        const max_dim = 800; // lower dimension for faster uploads (eBay recommends 500-1600px, 800 is a good fast middle ground)

                        if (width > height && width > max_dim) {
                            height = Math.round((height *= max_dim / width));
                            width = max_dim;
                        } else if (height > max_dim) {
                            width = Math.round((width *= max_dim / height));
                            height = max_dim;
                        }

                        canvas.width = width;
                        canvas.height = height;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, width, height);

                        canvas.toBlob((blob) => {
                            if (blob) {
                                // Try to preserve the original extension if it's not converted to jpeg
                                let ext = 'jpg';
                                let newName = file.name;
                                if (newName.lastIndexOf('.') > 0) {
                                    newName = newName.substring(0, newName.lastIndexOf('.')) + '.' + ext;
                                }
                                resolve(new File([blob], newName, { type: 'image/jpeg', lastModified: Date.now() }));
                            } else {
                                reject(new Error('Canvas toBlob failed'));
                            }
                        }, 'image/jpeg', 0.8);
                    };
                    
                    img.onerror = (e) => {
                        URL.revokeObjectURL(objectUrl);
                        reject(e);
                    };
                    
                    img.src = objectUrl;
                });
            };

            const uploadSingleFile = async (file, type) => {
                // Instantly show as successful and queue the file in JS memory
                // to be uploaded all at once when clicking "Create Folder"
                
                const previewId = `preview-${type}-${Math.random().toString(36).substr(2, 9)}`;
                const objectUrl = URL.createObjectURL(file);
                
                // Store the file in memory
                tempImageIds[type].push({ id: previewId, file: file, url: objectUrl });
                
                const grid = document.getElementById(`${type}-previews-grid`);
                const countText = document.getElementById(`${type}-images-status-text`);

                const card = document.createElement('div');
                card.id = previewId;
                card.className = 'relative aspect-square overflow-hidden rounded-xl border border-slate-250 bg-slate-100 group';
                card.innerHTML = `
                <img src="${objectUrl}" class="h-full w-full object-cover">
                <!-- Delete Button -->
                <button type="button" onclick="removeTempPreviewCard('${previewId}', '${type}')"
                        class="absolute right-1.5 top-1.5 w-7 h-7 bg-white/95 rounded-full flex items-center justify-center text-red-650 hover:bg-red-50 shadow-sm transition opacity-0 group-hover:opacity-100 focus:opacity-100 duration-150">
                    <i class="fa-solid fa-xmark text-[11px]"></i>
                </button>
                <div class="absolute left-1.5 bottom-1.5 w-5 h-5 bg-emerald-500 rounded-full flex items-center justify-center text-white text-[10px] shadow-sm">
                    <i class="fa-solid fa-check"></i>
                </div>
            `;
                
                grid.appendChild(card);

                if (type === 'add') {
                    const totalCount = tempImageIds.add.length;
                    countText.textContent = `${totalCount} item(s) selected`;
                    countText.className = 'text-xs font-bold uppercase tracking-wider text-indigo-600';
                } else if (type === 'edit') {
                    const editCountText = document.getElementById('edit-images-count-text');
                    const totalCurrent = document.querySelectorAll('#edit-previews-grid > div').length;
                    editCountText.textContent = `${totalCurrent} images`;
                }
            };

            window.removeTempPreviewCard = (previewId, type) => {
                const card = document.getElementById(previewId);
                if (card) card.remove();

                const item = tempImageIds[type].find(i => i.id === previewId);
                if (item) URL.revokeObjectURL(item.url);

                tempImageIds[type] = tempImageIds[type].filter(i => i.id !== previewId);

                if (type === 'add') {
                    const countText = document.getElementById('add-images-status-text');
                    const totalCount = tempImageIds.add.length;
                    countText.textContent = `${totalCount} item(s) selected`;
                    if (totalCount === 0) {
                        countText.className = 'text-xs font-bold uppercase tracking-wider text-slate-450';
                    }
                } else if (type === 'edit') {
                    const countText = document.getElementById('edit-images-count-text');
                    const totalCurrent = document.querySelectorAll('#edit-previews-grid > div').length;
                    countText.textContent = `${totalCurrent} images`;
                }
            };

            // Manage button state based on uploading queues
            const updateSubmitButtonState = (type) => {
                const btn = document.getElementById(`btn-${type}-product-submit`);
                if (!btn) return;

                if (activeUploads[type] > 0) {
                    btn.disabled = true;
                    btn.classList.add('opacity-70', 'cursor-wait');
                    btn.querySelector('span').textContent = 'Uploading images...';
                } else {
                    btn.disabled = false;
                    btn.classList.remove('opacity-70', 'cursor-wait');
                    btn.querySelector('span').textContent = type === 'add' ? 'Create Folder' : 'Save Changes';
                }
            };

            // ==========================================
            //         WEBCAM CAMERA CAPTURING
            // ==========================================
            window.startWebcam = async (type) => {
                const video = document.getElementById(`${type}-webcam-video`);
                const panel = document.getElementById(`${type}-webcam-panel`);
                const spinner = document.getElementById(`${type}-webcam-spinner`);

                panel.classList.remove('hidden');
                spinner.classList.remove('hidden');
                webcamCaptureCount[type] = 0;
                updateWebcamCaptureCountText(type);

                try {
                    if (webcamStreams[type]) {
                        stopWebcam(type);
                    }

                    const stream = await navigator.mediaDevices.getUserMedia({
                        video: {
                            facingMode: {
                                ideal: 'environment'
                            },
                            width: {
                                ideal: 1280
                            },
                            height: {
                                ideal: 720
                            }
                        },
                        audio: false
                    });

                    webcamStreams[type] = stream;
                    video.srcObject = stream;

                    video.onloadedmetadata = () => {
                        spinner.classList.add('hidden');
                    };

                } catch (err) {
                    console.error(err);
                    spinner.textContent = "Unable to start webcam. Fallback to file selection.";
                    setTimeout(() => {
                        panel.classList.add('hidden');
                        triggerFilePicker(type);
                    }, 1500);
                }
            };

            window.stopWebcam = (type) => {
                const video = document.getElementById(`${type}-webcam-video`);
                const panel = document.getElementById(`${type}-webcam-panel`);
                const stream = webcamStreams[type];

                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                    webcamStreams[type] = null;
                }

                if (video) {
                    video.pause();
                    video.srcObject = null;
                }

                panel.classList.add('hidden');
            };

            window.captureWebcamFrame = async (type) => {
                const video = document.getElementById(`${type}-webcam-video`);
                if (!video || !webcamStreams[type] || video.readyState < 2) return;

                const width = video.videoWidth || 640;
                const height = video.videoHeight || 480;

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;

                const ctx = canvas.getContext('2d');
                ctx.drawImage(video, 0, 0, width, height);

                // Convert to blob and process
                canvas.toBlob(blob => {
                    if (!blob) return;

                    const fileName = `webcam-${new Date().getTime()}.jpg`;
                    const file = new File([blob], fileName, {
                        type: 'image/jpeg'
                    });

                    uploadSingleFile(file, type);

                    webcamCaptureCount[type]++;
                    updateWebcamCaptureCountText(type);
                }, 'image/jpeg', 0.85);
            };

            const updateWebcamCaptureCountText = (type) => {
                const text = document.getElementById(`${type}-webcam-count-text`);
                if (text) text.textContent = `${webcamCaptureCount[type]} captured this session`;
            };

            // ==========================================
            //         EDIT MODAL IMAGES LIST
            // ==========================================
            const renderEditImages = (images, folder) => {
                const grid = document.getElementById('edit-previews-grid');
                const countText = document.getElementById('edit-images-count-text');

                grid.innerHTML = '';
                countText.textContent = `${images.length} images`;

                images.forEach(img => {
                    const card = document.createElement('div');
                    card.className =
                        'relative aspect-square overflow-hidden rounded-xl border border-slate-200 bg-slate-100 group';

                    if (img.can_preview) {
                        card.innerHTML = `<img src="${img.url}" class="h-full w-full object-cover">`;
                    } else {
                        card.innerHTML = `
                        <div class="flex h-full w-full flex-col items-center justify-center gap-1 px-1 text-center text-slate-400">
                            <i class="fa-regular fa-file-image text-lg"></i>
                            <span class="text-[8px] font-bold uppercase tracking-wide">${img.extension}</span>
                        </div>
                    `;
                    }

                    // Add direct delete button calling AJAX immediately
                    const delBtn = document.createElement('button');
                    delBtn.type = 'button';
                    delBtn.className =
                        'absolute right-1.5 top-1.5 w-7 h-7 bg-white/95 rounded-full flex items-center justify-center text-red-650 hover:bg-red-50 shadow-sm transition opacity-0 group-hover:opacity-100 focus:opacity-100 duration-150';
                    delBtn.innerHTML = '<i class="fa-solid fa-trash-can text-[10px]"></i>';
                    delBtn.onclick = () => deleteServerImage(folder, img.filename, card);

                    card.appendChild(delBtn);
                    grid.appendChild(card);
                });
            };

            const deleteServerImage = async (folder, filename, cardElement) => {
                if (!confirm('Are you sure you want to delete this image permanently?')) return;

                try {
                    const response = await fetch(
                        `/admin/ebay-products/${folder}/images/${encodeURIComponent(filename)}`, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        // Remove card from UI
                        cardElement.remove();

                        // Update stats
                        updateStatsDOM(data.stats);

                        // Update main list card
                        const originalCard = document.getElementById(`product-card-${folder}`);
                        if (originalCard && data.html) {
                            originalCard.outerHTML = data.html;
                        }

                        // Update count label in modal
                        const countText = document.getElementById('edit-images-count-text');
                        const totalCurrent = document.querySelectorAll('#edit-previews-grid > div').length;
                        countText.textContent = `${totalCurrent} images`;
                    } else {
                        alert(data.message || 'Failed to delete image.');
                    }
                } catch (err) {
                    alert('An error occurred while deleting the image.');
                }
            };

            // ==========================================
            //         CRUD AJAX OPERATIONS
            // ==========================================
            window.submitAddProduct = async (event) => {
                event.preventDefault();

                const btn = document.getElementById('btn-add-product-submit');
                btn.disabled = true;
                btn.querySelector('span').textContent = 'Creating folder...';

                const form = event.target;
                const formData = new FormData(form);

                // Append all queued images as files
                tempImageIds.add.forEach(item => {
                    formData.append('images[]', item.file);
                });

                try {
                    const response = await fetch(urls.store, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        closeAddProductModal();

                        // Prepends new card to grid list instantly!
                        const grid = document.getElementById('product-grid');
                        const emptyState = grid.querySelector('.col-span-1.md\\:col-span-2');
                        if (emptyState) emptyState.remove();

                        grid.insertAdjacentHTML('afterbegin', data.html);

                        // Update page stats
                        updateStatsDOM(data.stats);
                    } else {
                        alert(data.message || 'Failed to create product folder.');
                    }
                } catch (err) {
                    alert('An error occurred during product folder creation.');
                } finally {
                    btn.disabled = false;
                    btn.querySelector('span').textContent = 'Create Folder';
                }
            };

            window.submitEditProduct = async (event) => {
                event.preventDefault();

                const btn = document.getElementById('btn-edit-product-submit');
                btn.disabled = true;
                btn.querySelector('span').textContent = 'Saving changes...';

                const form = event.target;
                const folder = document.getElementById('edit_folder').value;
                const formData = new FormData(form);

                try {
                    // If there are background uploaded images, send them along to append
                    if (tempImageIds.edit.length > 0) {
                        const appendFormData = new FormData();
                        tempImageIds.edit.forEach(item => {
                            appendFormData.append('images[]', item.file);
                        });

                        // Send to the images append endpoint first
                        const appendResponse = await fetch(`/admin/ebay-products/${folder}/images`, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: appendFormData
                        });

                        if (!appendResponse.ok) {
                            throw new Error('Failed to attach new images.');
                        }
                    }

                    // Update fields
                    const response = await fetch(`/admin/ebay-products/${folder}`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        closeEditProductModal();

                        // Replace the card in the list instantly!
                        const card = document.getElementById(`product-card-${folder}`);
                        if (card && data.html) {
                            card.outerHTML = data.html;
                        }

                        // Update stats
                        updateStatsDOM(data.stats);
                    } else {
                        alert(data.message || 'Failed to update folder details.');
                    }
                } catch (err) {
                    alert(err.message || 'An error occurred during updating.');
                } finally {
                    btn.disabled = false;
                    btn.querySelector('span').textContent = 'Save Changes';
                }
            };

            window.deleteProductFolder = async (folder) => {
                if (!confirm(
                        'Are you sure you want to delete this folder and all images permanently? This action is irreversible.'
                    )) return;

                try {
                    const response = await fetch(`/admin/ebay-products/${folder}`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-HTTP-Method-Override': 'DELETE',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        // Remove card from DOM
                        const card = document.getElementById(`product-card-${folder}`);
                        if (card) card.remove();

                        // Update stats
                        updateStatsDOM(data.stats);

                        // Show empty state if no folders left
                        const grid = document.getElementById('product-grid');
                        if (grid.querySelectorAll('.product-card').length === 0) {
                            grid.innerHTML = `
                            <div class="col-span-1 md:col-span-2 rounded-2xl border border-dashed border-slate-200 bg-white px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-55 shadow-sm text-slate-450 border border-slate-100">
                                    <i class="fa-regular fa-folder-open text-2xl"></i>
                                </div>
                                <p class="mt-4 text-sm font-bold text-slate-800">No product folders found</p>
                                <p class="mt-1 text-xs text-slate-400 font-medium">Create a new Ebay Product folder or adjust your search filters.</p>
                            </div>
                        `;
                        }
                    } else {
                        alert(data.message || 'Failed to delete product folder.');
                    }
                } catch (err) {
                    alert('An error occurred during deletion.');
                }
            };


            window.downloadProductImages = (encodedImages) => {
                try {
                    const list = JSON.parse(atob(encodedImages));
                    list.forEach((img, index) => {
                        setTimeout(() => {
                            const a = document.createElement('a');
                            a.href = img.url;
                            a.download = img.filename;
                            document.body.appendChild(a);
                            a.click();
                            a.remove();
                        }, index * 180);
                    });
                } catch (e) {
                    console.error(e);
                }
            };

            // DOM helper to update stats layout
            const updateStatsDOM = (stats) => {
                if (!stats) return;
                document.getElementById('stat-folders').textContent = stats.folders;
                document.getElementById('stat-images').textContent = stats.images;
                document.getElementById('stat-quantity').textContent = stats.quantity;
                document.getElementById('stat-marked').textContent = stats.marked;
            };

            // ==========================================
            //         LIVE FILTRATION SEARCH
            // ==========================================
            const triggerSearchFilters = () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(performLiveSearch, 220);
            };

            window.toggleCustomDateInputs = (val) => {
                const container = document.getElementById('custom-date-container');
                if (container) {
                    if (val === 'custom') {
                        container.classList.remove('hidden');
                        container.classList.add('flex');
                    } else {
                        container.classList.add('hidden');
                        container.classList.remove('flex');
                        const sInput = document.getElementById('filter-start-date');
                        const eInput = document.getElementById('filter-end-date');
                        if (sInput) sInput.value = '';
                        if (eInput) eInput.value = '';
                    }
                }
            };

            window.loadProductsFromUrl = async (requestUrl, pushState = true) => {
                if (pushState) {
                    window.history.pushState({}, '', requestUrl);
                } else {
                    window.history.replaceState({}, '', requestUrl);
                }

                try {
                    const response = await fetch(requestUrl, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    const data = await response.json();

                    if (response.ok && data.html) {
                        document.getElementById('product-grid').innerHTML = data.html;
                        const pagContainer = document.getElementById('pagination-container');
                        if (pagContainer) {
                            pagContainer.innerHTML = data.pagination_html || '';
                        }
                        updateStatsDOM(data.stats);
                        if (window.restoreBlinkingCards) window.restoreBlinkingCards();
                    }
                } catch (err) {
                    console.error('Request failed', err);
                }
            };

            const performLiveSearch = async () => {
                const form = document.getElementById('filters-form');
                const search = document.getElementById('filter-search').value;
                const status = document.getElementById('filter-status').value;
                const folderType = document.getElementById('filter-folder-type').value;
                const user = document.getElementById('filter-user')?.value || '';
                const dateRange = document.getElementById('filter-date-range')?.value || '';
                const startDate = document.getElementById('filter-start-date')?.value || '';
                const endDate = document.getElementById('filter-end-date')?.value || '';
                const category = document.getElementById('filter-category')?.value || '';
                const subCategory = document.getElementById('filter-sub-category')?.value || '';
                const subSubCategory = document.getElementById('filter-sub-sub-category')?.value || '';

                // Manage Clear Button Visibility (keep always visible)
                const hasActiveFilters = (search.trim() !== '' || status !== '' || folderType !== '' || user !== '' || dateRange !== '' || startDate !== '' || endDate !== '' || category !== '' || subCategory !== '' || subSubCategory !== '');
                const clearBtn = document.getElementById('btn-clear-filters');
                if (clearBtn) {
                    clearBtn.classList.toggle('bg-rose-50', hasActiveFilters);
                    clearBtn.classList.toggle('text-rose-700', hasActiveFilters);
                    clearBtn.classList.toggle('border-rose-200', hasActiveFilters);
                    clearBtn.classList.toggle('bg-slate-100', !hasActiveFilters);
                    clearBtn.classList.toggle('text-slate-700', !hasActiveFilters);
                    clearBtn.classList.toggle('border-slate-200', !hasActiveFilters);
                }

                // Construct queries URL (reset page on filter changes)
                const formData = new FormData(form);
                formData.delete('page');
                const queryParams = new URLSearchParams(formData).toString();
                const requestUrl = `${urls.index}?${queryParams}`;

                await window.loadProductsFromUrl(requestUrl, false);
            };

            // AJAX Pagination link handler
            document.addEventListener('click', (e) => {
                const paginationLink = e.target.closest('#pagination-container a');
                if (paginationLink && paginationLink.href) {
                    e.preventDefault();
                    window.loadProductsFromUrl(paginationLink.href, true);
                    document.getElementById('product-grid')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });

            // Browser back/forward navigation support
            window.addEventListener('popstate', () => {
                window.loadProductsFromUrl(window.location.href, false);
            });

            window.clearSearchFilters = () => {
                document.getElementById('filter-search').value = '';
                document.getElementById('filter-status').value = '';
                document.getElementById('filter-folder-type').value = '';
                if (document.getElementById('filter-user')) {
                    document.getElementById('filter-user').value = '';
                }
                if (document.getElementById('filter-date-range')) {
                    document.getElementById('filter-date-range').value = '';
                }
                if (document.getElementById('filter-start-date')) {
                    document.getElementById('filter-start-date').value = '';
                }
                if (document.getElementById('filter-end-date')) {
                    document.getElementById('filter-end-date').value = '';
                }
                if (document.getElementById('filter-category')) {
                    document.getElementById('filter-category').value = '';
                }
                populateFilterSubCategories('', '');
                populateFilterSubSubCategories('', '', '');
                window.toggleCustomDateInputs('');
                performLiveSearch();
            };

            // Cascading Category -> Sub Category -> Sub-Sub Category filters
            @php
                $filterCategoryTree = $categories->map(function ($cat) {
                    return [
                        'name' => $cat->name,
                        'children' => $cat->children->sortBy('name')->values()->map(function ($sub) {
                            return [
                                'name' => $sub->name,
                                'children' => $sub->children->sortBy('name')->values()->map(fn ($ss) => ['name' => $ss->name])->all(),
                            ];
                        })->all(),
                    ];
                })->values()->all();
            @endphp
            const filterCategoryTree = @json($filterCategoryTree);

            const populateFilterSubCategories = (categoryName, selectedSub = '') => {
                const subSelect = document.getElementById('filter-sub-category');
                if (!subSelect) return;
                subSelect.innerHTML = '<option value="">All Sub Categories</option>';
                const cat = filterCategoryTree.find((c) => c.name === categoryName);
                const subs = cat ? cat.children : [];
                subs.forEach((sub) => {
                    const opt = document.createElement('option');
                    opt.value = sub.name;
                    opt.textContent = sub.name;
                    if (sub.name === selectedSub) opt.selected = true;
                    subSelect.appendChild(opt);
                });
            };

            const populateFilterSubSubCategories = (categoryName, subName, selectedSubSub = '') => {
                const subSubSelect = document.getElementById('filter-sub-sub-category');
                if (!subSubSelect) return;
                subSubSelect.innerHTML = '<option value="">All Sub-Sub Categories</option>';
                const cat = filterCategoryTree.find((c) => c.name === categoryName);
                const sub = cat ? cat.children.find((s) => s.name === subName) : null;
                const subSubs = sub ? sub.children : [];
                subSubs.forEach((ss) => {
                    const opt = document.createElement('option');
                    opt.value = ss.name;
                    opt.textContent = ss.name;
                    if (ss.name === selectedSubSub) opt.selected = true;
                    subSubSelect.appendChild(opt);
                });
            };

            // Initialize cascading dropdowns from current query values
            populateFilterSubCategories(
                @json($categorySearch ?? ''),
                @json($subCategorySearch ?? '')
            );
            populateFilterSubSubCategories(
                @json($categorySearch ?? ''),
                @json($subCategorySearch ?? ''),
                @json($subSubCategorySearch ?? '')
            );

            // Bind filter event listeners
            document.getElementById('filter-search')?.addEventListener('input', triggerSearchFilters);
            document.getElementById('filter-status')?.addEventListener('change', performLiveSearch);
            document.getElementById('filter-folder-type')?.addEventListener('change', performLiveSearch);
            document.getElementById('filter-user')?.addEventListener('change', performLiveSearch);
            document.getElementById('filter-date-range')?.addEventListener('change', performLiveSearch);
            document.getElementById('filter-start-date')?.addEventListener('change', performLiveSearch);
            document.getElementById('filter-end-date')?.addEventListener('change', performLiveSearch);
            document.getElementById('filter-category')?.addEventListener('change', (e) => {
                populateFilterSubCategories(e.target.value, '');
                populateFilterSubSubCategories(e.target.value, '', '');
                performLiveSearch();
            });
            document.getElementById('filter-sub-category')?.addEventListener('change', (e) => {
                const catVal = document.getElementById('filter-category')?.value || '';
                populateFilterSubSubCategories(catVal, e.target.value, '');
                performLiveSearch();
            });
            document.getElementById('filter-sub-sub-category')?.addEventListener('change', performLiveSearch);

            // ==========================================
            //         IMAGE SEARCH MODAL LOGIC
            // ==========================================
            let searchSelectedFile = null;

            window.openImageSearchModal = () => {
                document.getElementById('imageSearchModal')?.classList.remove('hidden');
            };

            window.closeImageSearchModal = () => {
                document.getElementById('imageSearchModal')?.classList.add('hidden');
            };

            window.triggerSearchImagePicker = () => {
                document.getElementById('search-image-file-input')?.click();
            };

            window.handleSearchImageSelect = (input) => {
                if (input.files && input.files[0]) {
                    setSearchFile(input.files[0]);
                }
            };

            window.handleSearchDragOver = (e) => {
                e.preventDefault();
                e.stopPropagation();
                document.getElementById('image-dropzone')?.classList.add('border-indigo-500', 'bg-indigo-50/50');
            };

            window.handleSearchDragLeave = (e) => {
                e.preventDefault();
                e.stopPropagation();
                document.getElementById('image-dropzone')?.classList.remove('border-indigo-500', 'bg-indigo-50/50');
            };

            window.handleSearchDrop = (e) => {
                e.preventDefault();
                e.stopPropagation();
                document.getElementById('image-dropzone')?.classList.remove('border-indigo-500', 'bg-indigo-50/50');
                if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                    setSearchFile(e.dataTransfer.files[0]);
                }
            };

            const setSearchFile = (file) => {
                if (!file.type.startsWith('image/')) {
                    if (window.showNotification) window.showNotification('Please select a valid image file', 'error');
                    return;
                }
                searchSelectedFile = file;

                const reader = new FileReader();
                reader.onload = (e) => {
                    const img = document.getElementById('search-image-preview-img');
                    const name = document.getElementById('search-image-preview-name');
                    const size = document.getElementById('search-image-preview-size');
                    const container = document.getElementById('search-image-preview-container');
                    const btn = document.getElementById('btn-submit-image-search');

                    if (img) img.src = e.target.result;
                    if (name) name.textContent = file.name;
                    if (size) size.textContent = (file.size / 1024).toFixed(1) + ' KB';
                    if (container) container.classList.remove('hidden');
                    if (btn) btn.disabled = false;
                };
                reader.readAsDataURL(file);
            };

            window.removeSearchImagePreview = () => {
                searchSelectedFile = null;
                const fileInput = document.getElementById('search-image-file-input');
                const img = document.getElementById('search-image-preview-img');
                const container = document.getElementById('search-image-preview-container');
                const btn = document.getElementById('btn-submit-image-search');

                if (fileInput) fileInput.value = '';
                if (img) img.src = '';
                if (container) container.classList.add('hidden');
                if (btn) btn.disabled = true;
            };

            window.submitImageSearch = async () => {
                if (!searchSelectedFile) return;

                const submitBtn = document.getElementById('btn-submit-image-search');
                const submitBtnText = document.getElementById('btn-submit-image-search-text');
                if (submitBtn) submitBtn.disabled = true;
                if (submitBtnText) submitBtnText.textContent = 'Searching...';

                const formData = new FormData();
                formData.append('image', searchSelectedFile);

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                try {
                    const response = await fetch('{{ route("admin.ebay-products.image-search") }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const data = await response.json();

                    if (response.ok && data.status === 'success') {
                        window.closeImageSearchModal();

                        // Update Grid & Stats & Pagination
                        const grid = document.getElementById('product-grid');
                        if (grid) grid.innerHTML = data.html;
                        const pagContainer = document.getElementById('pagination-container');
                        if (pagContainer) pagContainer.innerHTML = data.pagination_html || '';
                        if (data.stats && window.updateStatsDOM) {
                            window.updateStatsDOM(data.stats);
                        }

                        // Show search banner
                        const banner = document.getElementById('image-search-banner');
                        const previewImg = document.getElementById('banner-preview-img');
                        const matchCount = document.getElementById('image-search-match-count');

                        if (banner && previewImg && matchCount) {
                            previewImg.src = URL.createObjectURL(searchSelectedFile);
                            matchCount.textContent = `${data.count} matching product(s) found`;
                            banner.classList.remove('hidden');
                        }

                        if (window.showNotification) {
                            window.showNotification(`Image search completed: ${data.count} match(es) found`, 'success');
                        }
                    } else {
                        if (window.showNotification) {
                            window.showNotification(data.message || 'Image search failed', 'error');
                        }
                    }
                } catch (err) {
                    console.error("Image search request error:", err);
                    if (window.showNotification) window.showNotification('Error performing image search', 'error');
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                    if (submitBtnText) submitBtnText.textContent = 'Search Matches';
                }
            };

            window.clearImageSearch = () => {
                const banner = document.getElementById('image-search-banner');
                if (banner) banner.classList.add('hidden');
                window.removeSearchImagePreview();

                if (window.clearSearchFilters) {
                    window.clearSearchFilters();
                } else {
                    window.location.reload();
                }
            };

        })();
    </script>
@endpush
