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
@endphp

<div class="w-full p-4 md:p-6 bg-slate-50 min-h-screen">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-800 tracking-tight flex items-center gap-3">
                <span class="w-9 h-9 bg-blue-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-200">
                    <i class="fas fa-pen-to-square text-white text-sm"></i>
                </span>
                Edit Shipment
            </h2>
            <p class="text-slate-400 text-sm mt-1 ml-12">#{{ $shipment->id }} · {{ $shipment->barcode_number ?: 'No barcode' }}</p>
        </div>
        <a href="{{ route('admin.downstream-vendor.show', $shipment->id) }}"
            class="inline-flex items-center gap-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 px-5 py-2.5 rounded-xl font-bold text-sm transition-all shadow-sm">
            <i class="fas fa-arrow-left text-blue-500"></i> Back
        </a>
    </div>

    @if (session()->has('error'))
        <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl font-bold flex items-center shadow-sm text-sm">
            <i class="fas fa-exclamation-triangle mr-2 text-base text-red-500"></i> {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.downstream-vendor.update', $shipment->id) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        {{-- Pallet Details --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white">
                <span class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center shrink-0 shadow shadow-blue-200">
                    <i class="fas fa-box text-white text-sm"></i>
                </span>
                <div>
                    <h3 class="text-[15px] font-black text-slate-800">Item #1 — Pallet Details</h3>
                    <p class="text-[11px] text-slate-400 font-medium">Weight, description and location details</p>
                </div>
            </div>

            <div class="p-6 md:p-8 space-y-6">
                {{-- Description & Count --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Description</label>
                        <input type="text" name="description" value="{{ old('description', $shipment->description) }}"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Estimated Item Count</label>
                        <input type="number" name="estimated_count" min="0" value="{{ old('estimated_count', $shipment->estimated_count) }}"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                    </div>
                </div>

                {{-- Weights --}}
                <div>
                    <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-3">Weight</label>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Gross Weight (lbs)</p>
                            <input type="number" step="0.1" min="0" name="gross_weight" value="{{ old('gross_weight', $shipment->gross_weight) }}"
                                class="w-full bg-transparent border-none outline-none text-lg font-black text-slate-800 p-0">
                        </div>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Tare Weight (lbs)</p>
                            <input type="number" step="0.1" min="0" name="tare_weight" value="{{ old('tare_weight', $shipment->tare_weight) }}"
                                class="w-full bg-transparent border-none outline-none text-lg font-black text-slate-800 p-0">
                        </div>
                        <div class="bg-blue-600 rounded-xl p-4 flex flex-col justify-between">
                            <p class="text-[10px] font-black text-blue-200 uppercase tracking-widest mb-2">Calculated Net</p>
                            <p class="text-lg font-black text-white">{{ $shipment->net_weight != null ? number_format($shipment->net_weight, 2) . ' lbs' : '0.00 lbs' }}</p>
                            <input type="hidden" name="net_weight" value="{{ old('net_weight', $shipment->net_weight) }}">
                        </div>
                    </div>
                </div>

                {{-- Location & Marketing --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Put-away Location *</label>
                        <input type="text" name="put_away_location" required value="{{ old('put_away_location', $shipment->put_away_location) }}"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Marketing Reference</label>
                        <div class="relative">
                            <select name="marketing_reference"
                                class="w-full px-4 py-3 pr-10 border border-slate-200 rounded-xl bg-white text-sm font-semibold text-slate-700 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none appearance-none transition-all">
                                @foreach ($marketingRefs as $ref)
                                    <option value="{{ $ref }}" @selected(old('marketing_reference', $shipment->marketing_reference) === $ref)>{{ $ref }}</option>
                                @endforeach
                            </select>
                            <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                        </div>
                    </div>
                </div>

                {{-- Receiving Employee & Serial Number --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Receiving Employee</label>
                        <input type="text" name="receiving_employee" list="employeesList" value="{{ old('receiving_employee', $shipment->receiving_employee) }}"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                        <datalist id="employeesList">
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->name }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Serial Number</label>
                        <input type="text" name="serial_number" value="{{ old('serial_number', $shipment->serial_number) }}"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                    </div>
                </div>

                {{-- Barcode / Pallet / Job --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Barcode #</label>
                        <input type="text" name="barcode_number" value="{{ old('barcode_number', $shipment->barcode_number) }}"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-mono font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Pallet #</label>
                        <input type="text" name="pallet_number" value="{{ old('pallet_number', $shipment->pallet_number) }}"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-mono font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Job #</label>
                        <input type="text" name="job_no" value="{{ old('job_no', $shipment->job_no) }}"
                            class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                    </div>
                </div>

                {{-- Notes --}}
                <div>
                    <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Notes / Additional Notes</label>
                    <textarea name="notes" rows="3"
                        class="w-full border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none resize-none transition-all">{{ old('notes', $shipment->notes) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Downstream Vendor --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white">
                <span class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center shrink-0 shadow shadow-blue-200">
                    <i class="fas fa-truck text-white text-sm"></i>
                </span>
                <div>
                    <h3 class="text-[15px] font-black text-slate-800">Downstream Vendor</h3>
                    <p class="text-[11px] text-slate-400 font-medium">Client / Vendor & status</p>
                </div>
            </div>
            <div class="p-6 md:p-8 grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Client / Vendor *</label>
                    <div class="relative">
                        <select name="client_id" required
                            class="w-full px-4 py-3 pr-10 border border-slate-200 rounded-xl bg-white text-sm font-semibold text-slate-700 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none appearance-none transition-all">
                            <option value="">-- Select Client --</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected(old('client_id', $shipment->client_id) == $client->id)>{{ $client->name }}{{ $client->company ? ' — ' . $client->company : '' }}</option>
                            @endforeach
                        </select>
                        <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                    </div>
                </div>
                <div>
                    <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Intake Date *</label>
                    <input type="date" name="intake_date" value="{{ old('intake_date', $shipment->intake_date?->format('Y-m-d')) }}"
                        class="w-full border border-slate-200 rounded-xl px-4 py-3 bg-white text-sm font-semibold text-slate-800 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-[12px] font-black text-slate-500 uppercase tracking-widest mb-2">Status</label>
                    <div class="relative">
                        <select name="status"
                            class="w-full px-4 py-3 pr-10 border border-slate-200 rounded-xl bg-white text-sm font-semibold text-slate-700 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-400 outline-none appearance-none transition-all">
                            @foreach (['Received','Processing','Completed'] as $st)
                                <option value="{{ $st }}" @selected(old('status', $shipment->status) === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                        <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                    </div>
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
                    <p class="text-[11px] text-slate-400 font-medium">Remove existing or add new</p>
                </div>
            </div>
            <div class="p-6 md:p-8 space-y-4">
                @if (count($photos) > 0)
                    <div class="grid grid-cols-3 md:grid-cols-5 gap-3" id="existingPhotosGrid">
                        @foreach ($photos as $p)
                            @php $meta = \App\Support\ThumbnailHelper::attachmentMeta((string) $p); @endphp
                            <div class="relative w-full h-24 rounded-xl overflow-hidden border border-slate-200 {{ $meta['bg'] }} group" data-photo="{{ $p }}">
                                @if ($meta['isImage'])
                                    <img src="{{ $meta['url'] }}" class="w-full h-full object-cover" onerror="this.src='/images/placeholder.png'">
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center p-2 text-center">
                                        <i class="fas {{ $meta['icon'] }} {{ $meta['color'] }} text-2xl mb-1"></i>
                                        <span class="text-[10px] font-bold text-slate-700 truncate w-full" title="{{ $meta['filename'] }}">{{ $meta['filename'] }}</span>
                                    </div>
                                @endif
                                <div class="absolute inset-0 bg-slate-900/75 opacity-0 group-hover:opacity-100 transition-all flex items-center justify-center gap-1.5">
                                    @if ($meta['isZip'])
                                        <button type="button" onclick="window.openZipPreview && window.openZipPreview(@js($meta['url']), @js($meta['filename']))" class="w-7 h-7 rounded-lg bg-amber-500 hover:bg-amber-600 text-white flex items-center justify-center text-xs" title="Preview ZIP"><i class="fas fa-eye"></i></button>
                                    @endif
                                    <a href="{{ $meta['url'] }}" download="{{ $meta['filename'] }}" class="w-7 h-7 rounded-lg bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center text-xs" title="Download"><i class="fas fa-download"></i></a>
                                    <button type="button" class="removePhotoBtn w-7 h-7 rounded-lg bg-red-600 hover:bg-red-700 text-white flex items-center justify-center text-xs" title="Remove">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div>
                    <label class="cursor-pointer bg-slate-50 hover:bg-blue-50 border-2 border-dashed border-slate-200 hover:border-blue-300 px-6 py-5 rounded-2xl font-black text-[10px] text-slate-500 hover:text-blue-600 transition-all inline-flex items-center gap-2">
                        <i class="fas fa-cloud-upload-alt text-lg"></i>
                        <span class="uppercase tracking-wider">Upload Image or File</span>
                        <input type="file" name="new_photos[]" multiple class="hidden" accept="*/*">
                    </label>
                </div>
            </div>
        </div>

        {{-- Submit --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 px-6 py-4 flex flex-col sm:flex-row gap-3 items-center justify-between">
            <p class="text-xs text-slate-400 font-medium flex items-center gap-2">
                <i class="fas fa-info-circle text-slate-300"></i> Fields marked * are required.
            </p>
            <div class="flex gap-3 w-full sm:w-auto">
                <a href="{{ route('admin.downstream-vendor.show', $shipment->id) }}"
                    class="flex-1 sm:flex-none bg-slate-100 hover:bg-slate-200 text-slate-700 px-6 py-3 rounded-xl font-bold text-sm transition-all text-center">
                    Cancel
                </a>
                <button type="submit"
                    class="flex-1 sm:flex-none bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-xl font-bold text-sm shadow-lg shadow-blue-200 transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.removePhotoBtn').forEach(btn => {
        btn.addEventListener('click', () => {
            const wrap = btn.closest('[data-photo]');
            const photo = wrap.dataset.photo;
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'removed_photos[]';
            input.value = photo;
            wrap.parentElement.appendChild(input);
            wrap.remove();
        });
    });
});
</script>
@endpush
@endsection