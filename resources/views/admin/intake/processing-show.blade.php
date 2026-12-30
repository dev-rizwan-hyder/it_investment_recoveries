@extends('layouts.admin')

@section('content')
<div class="w-full p-6 bg-[#f8fafc] min-h-screen space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
        <div>
            <nav class="flex items-center text-[11px] font-bold uppercase tracking-widest text-blue-600 mb-1.5">
                <a href="{{ route('admin.processing-intake.index') }}" class="hover:underline">Processing Intake</a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-slate-500">Pallet Details</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 flex items-center gap-3">
                <span>#{{ $pallet->barcode_number }}</span>
                <span class="px-3 py-1 rounded-lg text-xs font-black uppercase {{ $pallet->status === 'Completed' ? 'bg-emerald-100 text-emerald-700' : ($pallet->status === 'Processing' ? 'bg-orange-100 text-orange-700' : ($pallet->status === 'Draft' ? 'bg-slate-200 text-slate-700' : 'bg-blue-100 text-blue-700')) }}">
                    {{ $pallet->status ?: 'Received' }}
                </span>
            </h1>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.processing-intake.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold transition-all">
                &larr; Back to List
            </a>
            <a href="{{ route('admin.processing-intake.edit-pallet', $pallet->id) }}" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-sm transition-all flex items-center gap-2">
                <i class="fas fa-edit text-xs"></i> Edit Pallet
            </a>
        </div>
    </div>

    {{-- Top Grid: Client/Logistics + Barcode --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
            <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4">Logistics &amp; Client Information</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="border-b border-slate-100 pb-2">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Customer / Vendor</span>
                    <span class="font-bold text-slate-800">{{ $pallet->client?->name ?: 'N/A' }}</span>
                </div>
                <div class="border-b border-slate-100 pb-2">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Company</span>
                    <span class="font-bold text-slate-800">{{ $pallet->client?->company ?: 'N/A' }}</span>
                </div>
                <div class="border-b border-slate-100 pb-2">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Email</span>
                    <span class="font-bold text-slate-800 break-all">{{ $pallet->client?->email ?: 'N/A' }}</span>
                </div>
                <div class="border-b border-slate-100 pb-2">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Phone</span>
                    <span class="font-bold text-slate-800">{{ $pallet->client?->phone ?: 'N/A' }}</span>
                </div>
                <div class="border-b border-slate-100 pb-2">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Put-Away Location</span>
                    <span class="font-bold text-slate-800">{{ $pallet->put_away_location ?: 'N/A' }}</span>
                </div>
                <div class="border-b border-slate-100 pb-2">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Job No</span>
                    <span class="font-bold text-slate-800">{{ $pallet->job_no ?: 'N/A' }}</span>
                </div>
                <div class="border-b border-slate-100 pb-2">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Receiving Employee</span>
                    <span class="font-bold text-slate-800">{{ $pallet->receiving_employee ?: 'N/A' }}</span>
                </div>
                <div class="border-b border-slate-100 pb-2">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Processing Employee</span>
                    <span class="font-bold text-slate-800">{{ $pallet->processing_employee ?: 'N/A' }}</span>
                </div>
                <div class="border-b border-slate-100 pb-2">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Marketing Reference</span>
                    <span class="font-bold text-slate-800">{{ $pallet->marketing_reference ?: 'None' }}</span>
                </div>
                <div class="border-b border-slate-100 pb-2">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Created</span>
                    <span class="font-bold text-slate-800">{{ $pallet->created_at ? $pallet->created_at->format('M d, Y h:i A') : 'N/A' }}</span>
                </div>
            </div>
            @if($pallet->description || $pallet->notes)
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Description</span>
                        <p class="text-sm font-semibold text-slate-700">{{ $pallet->description ?: 'N/A' }}</p>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block mb-1">Notes / Additional Notes</span>
                        <p class="text-sm font-semibold text-slate-700">{{ $pallet->notes ?: 'N/A' }}</p>
                    </div>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 flex flex-col items-center justify-center text-center">
            <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4">Pallet Barcode</h2>
            <div class="p-4 border border-slate-200 rounded-xl bg-white max-w-full overflow-x-auto">
                {!! $barcodeSvg !!}
            </div>
            <p class="font-mono text-sm font-black text-slate-800 mt-3">{{ $pallet->barcode_number }}</p>
        </div>
    </div>

    {{-- Quantity & Weight Breakdown --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
            <h2 class="text-xs font-black uppercase tracking-widest text-slate-500">Quantity &amp; Weight Breakdown</h2>
            <span class="text-[10px] font-semibold text-slate-400">Updated automatically on transfer from Item/Lot</span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 bg-slate-50/50 border-b border-slate-100">
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Total Qty</p><p class="mt-1 font-black text-slate-800 text-sm">{{ number_format($breakdown['total_quantity'] ?? 0) }}</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Remain Qty</p><p class="mt-1 font-black text-emerald-700 text-sm">{{ number_format($breakdown['remaining_quantity'] ?? 0) }}</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Refurb/E-commerce Qty</p><p class="mt-1 font-black text-purple-600 text-sm">{{ number_format($breakdown['refurb_quantity'] ?? 0) }}</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Nist / Data Qty</p><p class="mt-1 font-black text-blue-600 text-sm">{{ number_format($breakdown['nist_quantity'] ?? 0) }}</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">IT Assets Qty</p><p class="mt-1 font-black text-orange-600 text-sm">{{ number_format($breakdown['it_assets_quantity'] ?? 0) }}</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Consignment Qty</p><p class="mt-1 font-black text-teal-600 text-sm">{{ number_format($breakdown['consignment_quantity'] ?? 0) }}</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Repair Qty</p><p class="mt-1 font-black text-rose-600 text-sm">{{ number_format($breakdown['repair_quantity'] ?? 0) }}</p></div>
            <div class="p-4"><p class="text-[9px] font-black text-slate-400 uppercase">E-waste Recycling Qty</p><p class="mt-1 font-black text-amber-700 text-sm">{{ number_format($breakdown['ewaste_quantity'] ?? 0) }}</p></div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 bg-white">
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Total Wt</p><p class="mt-1 font-black text-slate-800 text-sm">{{ number_format((float) ($breakdown['total_weight'] ?? 0), 1) }} lbs</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Remain Wt</p><p class="mt-1 font-black text-emerald-700 text-sm">{{ number_format((float) ($breakdown['remaining_weight'] ?? 0), 1) }} lbs</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Refurb/E-commerce Wt</p><p class="mt-1 font-black text-purple-600 text-sm">{{ number_format((float) ($breakdown['refurb_weight'] ?? 0), 1) }} lbs</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Nist / Data Wt</p><p class="mt-1 font-black text-blue-600 text-sm">{{ number_format((float) ($breakdown['nist_weight'] ?? 0), 1) }} lbs</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">IT Assets Wt</p><p class="mt-1 font-black text-orange-600 text-sm">{{ number_format((float) ($breakdown['it_assets_weight'] ?? 0), 1) }} lbs</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Consignment Wt</p><p class="mt-1 font-black text-teal-600 text-sm">{{ number_format((float) ($breakdown['consignment_weight'] ?? 0), 1) }} lbs</p></div>
            <div class="p-4 border-r border-slate-100"><p class="text-[9px] font-black text-slate-400 uppercase">Repair Wt</p><p class="mt-1 font-black text-rose-600 text-sm">{{ number_format((float) ($breakdown['repair_weight'] ?? 0), 1) }} lbs</p></div>
            <div class="p-4"><p class="text-[9px] font-black text-slate-400 uppercase">E-waste Recycling Wt</p><p class="mt-1 font-black text-amber-700 text-sm">{{ number_format((float) ($breakdown['ewaste_weight'] ?? 0), 1) }} lbs</p></div>
        </div>
    </div>

    {{-- Photos --}}
    @if(!empty($allBarcodePhotos))
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
            <h2 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4">Photos ({{ count($allBarcodePhotos) }})</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-4">
                @foreach($allBarcodePhotos as $photo)
                    @php
                        $meta = \App\Support\ThumbnailHelper::attachmentMeta((string) $photo);
                    @endphp
                    @if($meta['isImage'])
                        <a href="{{ $meta['url'] }}" target="_blank" class="block aspect-square rounded-xl overflow-hidden border border-slate-200 bg-slate-50 hover:opacity-90 transition">
                            <img src="{{ $meta['url'] }}" alt="Pallet photo" class="w-full h-full object-cover">
                        </a>
                    @else
                        <div class="aspect-square rounded-xl overflow-hidden border border-slate-200 {{ $meta['bg'] }} p-3 flex flex-col items-center justify-center text-center gap-1.5">
                            <i class="fas {{ $meta['icon'] }} {{ $meta['color'] }} text-3xl"></i>
                            <span class="text-[11px] font-bold text-slate-700 truncate w-full" title="{{ $meta['filename'] }}">{{ $meta['filename'] }}</span>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                @if($meta['isZip'])
                                    <button type="button" onclick="window.openZipPreview && window.openZipPreview(@js($meta['url']), @js($meta['filename']))" class="px-2 py-1 rounded-md bg-amber-500 hover:bg-amber-600 text-white text-[10px] font-bold transition-colors">
                                        Preview
                                    </button>
                                @else
                                    <a href="{{ $meta['url'] }}" target="_blank" class="px-2 py-1 rounded-md bg-slate-200 hover:bg-slate-300 text-slate-700 text-[10px] font-bold transition-colors">
                                        Open
                                    </a>
                                @endif
                                <a href="{{ $meta['url'] }}" download="{{ $meta['filename'] }}" class="px-2 py-1 rounded-md bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-bold transition-colors">
                                    Download
                                </a>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- Related Pallet Records --}}
    @if($relatedPallets->count() > 1)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-4">
            <h2 class="text-xs font-black uppercase tracking-widest text-slate-400">Itemized Pallet Records ({{ $relatedPallets->count() }})</h2>
            <div class="space-y-3">
                @foreach($relatedPallets as $idx => $rel)
                    @php $rp = $rel['pallet']; $rb = $rel['breakdown']; @endphp
                    <div class="p-4 rounded-xl border {{ $rp->id === $pallet->id ? 'border-blue-500 bg-blue-50/20' : 'border-slate-200 bg-slate-50/50' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-black text-slate-500">Record #{{ $idx + 1 }} (ID: {{ $rp->id }})</p>
                            <p class="text-sm font-bold text-slate-800">{{ $rp->description ?: 'N/A' }}</p>
                            <p class="text-xs text-slate-500">Total: {{ $rb['total_quantity'] }} | Remain: {{ $rb['remaining_quantity'] }} | Wt: {{ number_format($rb['total_weight'], 2) }} lbs</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.processing-intake.view-pallet', $rp->id) }}" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50">View</a>
                            <a href="{{ route('admin.processing-intake.edit-pallet', $rp->id) }}" class="px-3 py-1.5 rounded-lg bg-blue-600 text-xs font-bold text-white hover:bg-blue-700">Edit</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
