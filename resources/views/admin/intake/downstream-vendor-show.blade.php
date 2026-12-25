@extends('layouts.admin')

@section('content')
@php
    $fmt = function ($p) {
        if (!is_string($p) || $p === '') return '/images/placeholder.png';
        if (str_starts_with($p, 'data:')) return $p;
        if (preg_match('#^https?://#', $p)) return $p;
        if (str_starts_with($p, '/')) return $p;
        return '/' . $p;
    };
    $photos = is_array($shipment->photos_paths) ? $shipment->photos_paths : [];
    $barcodeUrl = $shipment->barcode_number
        ? 'https://bwipjs-api.metafloor.com/?bcid=code128&text=' . urlencode($shipment->barcode_number) . '&scale=2&height=12&includetext=true'
        : null;
    $statusColors = [
        'Received'   => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'Processing' => 'bg-orange-50 text-orange-700 border-orange-200',
        'Completed'  => 'bg-purple-50 text-purple-700 border-purple-200',
    ];
@endphp

<div class="w-full p-4 md:p-6 bg-slate-50 min-h-screen">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-800 tracking-tight flex items-center gap-3">
                <span class="w-9 h-9 bg-blue-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-200">
                    <i class="fas fa-truck text-white text-sm"></i>
                </span>
                Shipment Details
            </h2>
            <p class="text-slate-400 text-sm mt-1 ml-12">#{{ $shipment->id }} · {{ $shipment->barcode_number ?: 'No barcode' }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.downstream-vendor.index') }}"
                class="inline-flex items-center gap-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 px-5 py-2.5 rounded-xl font-bold text-sm transition-all shadow-sm">
                <i class="fas fa-arrow-left text-blue-500"></i> Back
            </a>
            <a href="{{ route('admin.downstream-vendor.edit', $shipment->id) }}"
                class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl font-bold text-sm transition-all shadow-lg shadow-blue-200">
                <i class="fas fa-pen-to-square"></i> Edit
            </a>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl font-bold flex items-center shadow-sm text-sm">
            <i class="fas fa-check-circle mr-2 text-base"></i> {{ session('message') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Left: main details --}}
        <div class="lg:col-span-2 space-y-5">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white">
                    <span class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center shrink-0 shadow shadow-blue-200">
                        <i class="fas fa-box text-white text-sm"></i>
                    </span>
                    <div>
                        <h3 class="text-[15px] font-black text-slate-800">Pallet Details</h3>
                        <p class="text-[11px] text-slate-400 font-medium">Item information</p>
                    </div>
                </div>
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Description</p>
                        <p class="text-sm font-bold text-slate-800">{{ $shipment->description ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Estimated Item Count</p>
                        <p class="text-sm font-bold text-slate-800">{{ $shipment->estimated_count ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Gross Weight (lbs)</p>
                        <p class="text-sm font-bold text-slate-800">{{ $shipment->gross_weight != null ? number_format($shipment->gross_weight, 2) : '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Tare Weight (lbs)</p>
                        <p class="text-sm font-bold text-slate-800">{{ $shipment->tare_weight != null ? number_format($shipment->tare_weight, 2) : '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Net Weight (lbs)</p>
                        <p class="text-sm font-black text-blue-600">{{ $shipment->net_weight != null ? number_format($shipment->net_weight, 2) : '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Serial Number</p>
                        <p class="text-sm font-mono font-bold text-slate-800">{{ $shipment->serial_number ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Put-away Location</p>
                        <p class="text-sm font-bold text-slate-800">{{ $shipment->put_away_location ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Marketing Reference</p>
                        <p class="text-sm font-bold text-slate-800">{{ $shipment->marketing_reference ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Receiving Employee</p>
                        <p class="text-sm font-bold text-slate-800">{{ $shipment->receiving_employee ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Status</p>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-black border {{ $statusColors[$shipment->status] ?? 'bg-slate-50 text-slate-600 border-slate-200' }}">{{ $shipment->status }}</span>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Notes / Additional Notes</p>
                        <p class="text-sm font-medium text-slate-700 whitespace-pre-wrap">{{ $shipment->notes ?: '—' }}</p>
                    </div>
                </div>
            </div>

            {{-- Photos --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white">
                    <span class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center shrink-0 shadow shadow-blue-200">
                        <i class="fas fa-images text-white text-sm"></i>
                    </span>
                    <div>
                        <h3 class="text-[15px] font-black text-slate-800">Pallet Photos & Files</h3>
                        <p class="text-[11px] text-slate-400 font-medium">{{ count($photos) }} file(s)</p>
                    </div>
                </div>
                <div class="p-6">
                    @if (count($photos) > 0)
                        <div class="grid grid-cols-3 md:grid-cols-5 gap-3">
                            @foreach ($photos as $p)
                                @php $meta = \App\Support\ThumbnailHelper::attachmentMeta((string) $p); @endphp
                                @if ($meta['isImage'])
                                    <a href="{{ $meta['url'] }}" target="_blank" class="relative w-full h-24 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 block group">
                                        <img src="{{ $meta['url'] }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300" onerror="this.src='/images/placeholder.png'">
                                    </a>
                                @else
                                    <div class="relative w-full h-24 rounded-xl overflow-hidden border border-slate-200 {{ $meta['bg'] }} p-2 flex flex-col items-center justify-center text-center">
                                        <i class="fas {{ $meta['icon'] }} {{ $meta['color'] }} text-2xl mb-1"></i>
                                        <span class="text-[10px] font-bold text-slate-700 truncate w-full" title="{{ $meta['filename'] }}">{{ $meta['filename'] }}</span>
                                        <div class="flex items-center gap-1 mt-1">
                                            @if ($meta['isZip'])
                                                <button type="button" onclick="window.openZipPreview && window.openZipPreview(@js($meta['url']), @js($meta['filename']))" class="px-1.5 py-0.5 rounded bg-amber-500 hover:bg-amber-600 text-white text-[9px] font-bold">Preview</button>
                                            @endif
                                            <a href="{{ $meta['url'] }}" download="{{ $meta['filename'] }}" class="px-1.5 py-0.5 rounded bg-blue-600 hover:bg-blue-700 text-white text-[9px] font-bold">Download</a>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <p class="text-slate-300 font-bold uppercase text-xs">No photos</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right: sidebar (client + barcode) --}}
        <div class="space-y-5">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white">
                    <span class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center shrink-0 shadow shadow-blue-200">
                        <i class="fas fa-user-tie text-white text-sm"></i>
                    </span>
                    <div>
                        <h3 class="text-[15px] font-black text-slate-800">Downstream Vendor</h3>
                        <p class="text-[11px] text-slate-400 font-medium">Client / Vendor</p>
                    </div>
                </div>
                <div class="p-6 space-y-3">
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Name</p>
                        <p class="text-sm font-black text-slate-800">{{ $shipment->client?->name ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Company</p>
                        <p class="text-sm font-bold text-slate-700">{{ $shipment->client?->company ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Email</p>
                        <p class="text-sm font-medium text-slate-600">{{ $shipment->client?->email ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Phone</p>
                        <p class="text-sm font-medium text-slate-600">{{ $shipment->client?->phone ?: '—' }}</p>
                    </div>
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Intake Date</p>
                            <p class="text-sm font-bold text-slate-700">{{ $shipment->intake_date?->format('M d, Y') ?: '—' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Job #</p>
                            <p class="text-sm font-mono font-bold text-slate-700">{{ $shipment->job_no ?: '—' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Pallet #</p>
                            <p class="text-sm font-mono font-bold text-slate-700">{{ $shipment->pallet_number ?: '—' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            @if ($barcodeUrl)
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white">
                        <h3 class="text-[15px] font-black text-slate-800">Barcode</h3>
                    </div>
                    <div class="p-6 flex flex-col items-center gap-2">
                        <img src="{{ $barcodeUrl }}" class="max-w-full" alt="barcode">
                        <p class="font-mono text-xs tracking-[0.25em] text-slate-700 font-bold uppercase">{{ $shipment->barcode_number }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection