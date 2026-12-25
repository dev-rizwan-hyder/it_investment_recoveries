@extends('layouts.admin')

@section('content')
<div class="w-full animate-in fade-in duration-500">
    <!-- Header -->
    <div class="mb-8 flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
        <div>
            <h1 class="text-3xl font-black text-slate-900">Universal Waste Item Details</h1>
            <p class="mt-2 text-sm text-slate-500">View all items from this intake submission</p>
        </div>
        <div class="flex gap-3 items-center">
            <a href="{{ route('admin.universal-waste-entries.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 text-white px-4 py-2 font-semibold hover:bg-slate-800 transition-colors">
                <i class="fas fa-arrow-left text-sm"></i>
                Back to Listing
            </a>
            <a href="{{ route('admin.universal-waste-entries.edit-page', ['id' => $items[0]['id'] ?? 0]) }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 text-white px-4 py-2 font-semibold hover:bg-emerald-700 transition-colors">
                <i class="fas fa-edit text-sm"></i>
                Edit Items
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="space-y-6">
        <!-- Items Section -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="mb-6 flex items-center justify-between">
                <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-box text-emerald-600"></i>
                    Items (<span id="items-count">{{ count($items) }}</span>)
                </h2>
            </div>

            <div id="waste-view-items-list" class="space-y-4">
                @forelse($items as $index => $item)
                    <div class="p-5 bg-slate-50 border border-slate-200 rounded-2xl relative group">
                        <div class="absolute top-4 right-4 text-slate-400 bg-white rounded-full w-7 h-7 flex items-center justify-center text-xs font-bold border border-slate-200">{{ $index + 1 }}</div>

                        <!-- Name/Brand/Model Row -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pr-8">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Item Name/Description</label>
                                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700">
                                    {{ $item['name'] ?? 'N/A' }}
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Brand</label>
                                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700">
                                    {{ $item['brand'] ?? 'N/A' }}
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Model</label>
                                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700">
                                    {{ $item['model'] ?? 'N/A' }}
                                </div>
                            </div>
                        </div>

                        <!-- Serial Numbers Row -->
                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 pr-8">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Previous Asset Tag SN</label>
                                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-mono font-semibold text-slate-700">
                                    {{ $item['previous_asset_tag'] ?? 'N/A' }}
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Manufacture Serial Number</label>
                                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-mono font-semibold text-slate-700">
                                    {{ $item['manufacture_serial'] ?? 'N/A' }}
                                </div>
                            </div>
                        </div>

                        <!-- ITIR Serial -->
                        <div class="mt-4 space-y-1.5 pr-8">
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">ITIR Asset Serial Number</label>
                            <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-mono font-semibold text-slate-700">
                                {{ $item['itir_serial'] ?? $item['serial_number'] ?? 'N/A' }}
                            </div>
                        </div>

                        <!-- Description & Count -->
                        <div class="mt-4 pt-4 border-t border-slate-200 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Description</label>
                                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700">
                                    {{ $item['description'] ?? 'N/A' }}
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Estimated Item Count</label>
                                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-bold text-emerald-700">
                                    {{ $item['estimated_item_count'] ?? $item['quantity'] ?? 0 }} PCS
                                </div>
                            </div>
                        </div>

                        <!-- Weight Section -->
                        <div class="mt-4 pt-4 border-t border-slate-200 space-y-2">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="bg-white border border-slate-200 rounded-lg p-3">
                                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Gross Weight (lbs)</p>
                                    <p class="text-lg font-black text-slate-800">{{ number_format($item['gross_weight'] ?? 0, 2) }}</p>
                                </div>
                                <div class="bg-white border border-slate-200 rounded-lg p-3">
                                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Tare Weight (lbs)</p>
                                    <p class="text-lg font-black text-slate-800">{{ number_format($item['tare_weight'] ?? 0, 2) }}</p>
                                </div>
                                <div class="bg-blue-600 rounded-lg p-3">
                                    <p class="text-xs font-bold text-blue-200 uppercase tracking-wider mb-1">Net Weight (lbs)</p>
                                    <p class="text-lg font-black text-white">{{ number_format(max(0, ($item['gross_weight'] ?? 0) - ($item['tare_weight'] ?? 0)), 2) }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Category Section -->
                        <div class="mt-4 pt-4 border-t border-slate-200 grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Category</label>
                                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700">
                                    {{ $item['category'] ?? 'N/A' }}
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Sub Category</label>
                                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700">
                                    {{ $item['sub_category'] ?? 'N/A' }}
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Sub Sub Category</label>
                                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700">
                                    {{ $item['sub_sub_category'] ?? 'N/A' }}
                                </div>
                            </div>
                        </div>

                        <!-- Location & Notes -->
                        <div class="mt-4 pt-4 border-t border-slate-200 space-y-3">
                            <div class="space-y-1.5">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Put-away Location</label>
                                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700">
                                    {{ $item['item_placement'] ?? $item['put_away_location'] ?? 'N/A' }}
                                </div>
                            </div>
                            @if($item['notes'] ?? null)
                                <div class="space-y-1.5">
                                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider">Notes / Additional Notes</label>
                                    <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700">
                                        {{ $item['notes'] }}
                                    </div>
                                </div>
                            @endif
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
                <div class="w-full p-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold text-slate-700">
                    {{ $items[0]['universal_waste_employee'] ?? $items[0]['intake_employee'] ?? 'N/A' }}
                </div>
            </div>
        </div>

        <!-- Totals Section -->
        <div class="bg-gradient-to-r from-emerald-50 to-blue-50 border border-emerald-200 rounded-2xl p-6 shadow-sm">
            <h2 class="text-xl font-bold text-slate-900 flex items-center gap-2 mb-6">
                <i class="fas fa-chart-pie text-emerald-600"></i>
                Summary Totals
            </h2>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <!-- Total Quantity -->
                <div class="bg-white rounded-lg p-3.5 border border-emerald-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Total Quantity</p>
                    <p class="text-2xl font-black text-emerald-600" id="total-qty">
                        {{ collect($items)->sum(function($item) { return (int)($item['estimated_item_count'] ?? $item['quantity'] ?? 0); }) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1">PCS</p>
                </div>

                <!-- Reuse Quantity -->
                <div class="bg-white rounded-lg p-3.5 border border-blue-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Reuse Quantity</p>
                    <p class="text-2xl font-black text-blue-600" id="reuse-qty">
                        {{ collect($items)->sum(function($item) { return (int)($item['reuse_quantity'] ?? 0); }) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1">PCS</p>
                </div>

                <!-- Scrap Quantity -->
                <div class="bg-white rounded-lg p-3.5 border border-orange-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Scrap Quantity</p>
                    <p class="text-2xl font-black text-orange-600" id="scrap-qty">
                        {{ collect($items)->sum(function($item) { return (int)($item['scrap_quantity'] ?? 0); }) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1">PCS</p>
                </div>

                <!-- Net Available -->
                <div class="bg-white rounded-lg p-3.5 border border-purple-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Net Available</p>
                    <p class="text-2xl font-black text-purple-600" id="net-available">
                        @php
                            $totalQty = collect($items)->sum(function($item) { return (int)($item['estimated_item_count'] ?? $item['quantity'] ?? 0); });
                            $reuseQty = collect($items)->sum(function($item) { return (int)($item['reuse_quantity'] ?? 0); });
                            $scrapQty = collect($items)->sum(function($item) { return (int)($item['scrap_quantity'] ?? 0); });
                            echo max(0, $totalQty - $reuseQty - $scrapQty);
                        @endphp
                    </p>
                    <p class="text-xs text-slate-500 mt-1">PCS</p>
                </div>
            </div>

            <div class="mt-6 pt-6 border-t border-emerald-200 grid grid-cols-2 md:grid-cols-4 gap-3">
                <!-- Total Weight -->
                <div class="bg-white rounded-lg p-3.5 border border-emerald-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Total Weight</p>
                    <p class="text-2xl font-black text-emerald-600" id="total-weight">
                        {{ number_format(collect($items)->sum(function($item) { return (float)($item['weight'] ?? 0); }), 2) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1">Lbs</p>
                </div>

                <!-- Reuse Weight -->
                <div class="bg-white rounded-lg p-3.5 border border-blue-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Reuse Weight</p>
                    <p class="text-2xl font-black text-blue-600" id="reuse-weight">
                        {{ number_format(collect($items)->sum(function($item) { return (float)($item['reuse_weight'] ?? 0); }), 2) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1">Lbs</p>
                </div>

                <!-- Scrap Weight -->
                <div class="bg-white rounded-lg p-3.5 border border-orange-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Scrap Weight</p>
                    <p class="text-2xl font-black text-orange-600" id="scrap-weight">
                        {{ number_format(collect($items)->sum(function($item) { return (float)($item['scrap_weight'] ?? 0); }), 2) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1">Lbs</p>
                </div>

                <!-- Net Weight -->
                <div class="bg-white rounded-lg p-3.5 border border-purple-100 shadow-sm">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-wider mb-1">Net Weight</p>
                    <p class="text-2xl font-black text-purple-600" id="net-weight">
                        @php
                            $totalWeight = collect($items)->sum(function($item) { return (float)($item['weight'] ?? 0); });
                            $reuseWeight = collect($items)->sum(function($item) { return (float)($item['reuse_weight'] ?? 0); });
                            $scrapWeight = collect($items)->sum(function($item) { return (float)($item['scrap_weight'] ?? 0); });
                            echo number_format(max(0, $totalWeight - $reuseWeight - $scrapWeight), 2);
                        @endphp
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
                <i class="fas fa-arrow-left"></i>
                Back to Listing
            </a>
            <a href="{{ route('admin.universal-waste-entries.edit-page', ['id' => $items[0]['id'] ?? 0]) }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-2 font-semibold transition-colors">
                <i class="fas fa-edit"></i>
                Edit Items
            </a>
        </div>
    </div>
</div>
@endsection
