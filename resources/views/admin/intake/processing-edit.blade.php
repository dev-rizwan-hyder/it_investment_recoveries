@extends('layouts.admin')

@section('content')
<div class="w-full p-6 bg-[#f8fafc] min-h-screen">
    <div class="w-full space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
            <div>
                <nav class="flex items-center text-[11px] font-bold uppercase tracking-widest text-blue-600 mb-1.5">
                    <a href="{{ route('admin.processing-intake.index') }}" class="hover:underline">Processing Intake</a>
                    <span class="mx-2 text-slate-300">/</span>
                    <span class="text-slate-500">Edit Pallet</span>
                </nav>
                <h1 class="text-2xl font-extrabold text-slate-900">
                    Edit Pallet #{{ $pallet->barcode_number }} <span class="text-sm font-bold text-slate-400">(ID: {{ $pallet->id }})</span>
                </h1>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.processing-intake.view-pallet', $pallet->id) }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold transition-all">
                    View Details
                </a>
                <a href="{{ route('admin.processing-intake.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold transition-all">
                    &larr; Back to List
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm font-semibold">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.processing-intake.update-pallet', $pallet->id) }}" enctype="multipart/form-data" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="editStatus" class="block text-xs font-bold text-slate-700 mb-1.5">Status</label>
                    <select id="editStatus" name="editStatus" class="w-full rounded-xl border border-slate-200 p-3 text-sm font-semibold bg-white">
                        @php $currStatus = $pallet->status === 'pending' || empty($pallet->status) ? 'Received' : $pallet->status; @endphp
                        @foreach(['Draft', 'Received', 'Processing', 'Completed'] as $st)
                            <option value="{{ $st }}" {{ $currStatus === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="editIntakeDate" class="block text-xs font-bold text-slate-700 mb-1.5">Intake Date</label>
                    <input type="date" id="editIntakeDate" name="editIntakeDate" value="{{ $pallet->created_at ? $pallet->created_at->format('Y-m-d') : '' }}" class="w-full rounded-xl border border-slate-200 p-3 text-sm font-semibold bg-white">
                </div>

                <div>
                    <label for="editVendor" class="block text-xs font-bold text-slate-700 mb-1.5">Client / Vendor</label>
                    <select id="editVendor" name="editVendor" class="w-full rounded-xl border border-slate-200 p-3 text-sm font-semibold bg-white">
                        <option value="">-- Select Client --</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" {{ (int)$pallet->client_id === (int)$client->id ? 'selected' : '' }}>
                                {{ $client->name }}{{ $client->company ? ' — ' . $client->company : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Weights & Quantities --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-200/80">
                <div>
                    <label for="editGrossWeight" class="block text-xs font-bold text-slate-700 mb-1.5">Gross Weight (lbs)</label>
                    <input type="number" step="0.01" min="0" id="editGrossWeight" name="editGrossWeight" value="{{ $pallet->gross_weight ?? 0 }}" class="w-full rounded-xl border border-slate-200 p-2.5 text-sm font-bold bg-white">
                </div>
                <div>
                    <label for="editTareWeight" class="block text-xs font-bold text-slate-700 mb-1.5">Tare Weight (lbs)</label>
                    <input type="number" step="0.01" min="0" id="editTareWeight" name="editTareWeight" value="{{ $pallet->tare_weight ?? 0 }}" class="w-full rounded-xl border border-slate-200 p-2.5 text-sm font-bold bg-white">
                </div>
                <div>
                    <label for="editEstimatedCount" class="block text-xs font-bold text-slate-700 mb-1.5">Total Items</label>
                    <input type="number" min="0" id="editEstimatedCount" name="editEstimatedCount" value="{{ $pallet->estimated_count ?? 0 }}" class="w-full rounded-xl border border-slate-200 p-2.5 text-sm font-bold bg-white">
                </div>
            </div>

            {{-- Read-only Breakdown (updated automatically on transfer from Item/Lot) --}}
            @php
                $breakdownTooltip = 'Read-only: Updates automatically on transfer from Item/Lot';
                $qtyFields = [
                    ['label' => 'Total Qty', 'value' => number_format($breakdown['total_quantity'] ?? 0), 'color' => 'text-slate-800'],
                    ['label' => 'Remain Qty', 'value' => number_format($breakdown['remaining_quantity'] ?? 0), 'color' => 'text-emerald-700'],
                    ['label' => 'Refurb/E-commerce Qty', 'value' => number_format($breakdown['refurb_quantity'] ?? 0), 'color' => 'text-purple-600'],
                    ['label' => 'Nist / Data Qty', 'value' => number_format($breakdown['nist_quantity'] ?? 0), 'color' => 'text-blue-600'],
                    ['label' => 'IT Assets Qty', 'value' => number_format($breakdown['it_assets_quantity'] ?? 0), 'color' => 'text-orange-600'],
                    ['label' => 'Consignment Qty', 'value' => number_format($breakdown['consignment_quantity'] ?? 0), 'color' => 'text-teal-600'],
                    ['label' => 'Repair Qty', 'value' => number_format($breakdown['repair_quantity'] ?? 0), 'color' => 'text-rose-600'],
                    ['label' => 'E-waste Recycling Qty', 'value' => number_format($breakdown['ewaste_quantity'] ?? 0), 'color' => 'text-amber-700'],
                ];
                $wtFields = [
                    ['label' => 'Total Wt', 'value' => number_format((float) ($breakdown['total_weight'] ?? 0), 1) . ' lbs', 'color' => 'text-slate-800'],
                    ['label' => 'Remain Wt', 'value' => number_format((float) ($breakdown['remaining_weight'] ?? 0), 1) . ' lbs', 'color' => 'text-emerald-700'],
                    ['label' => 'Refurb/E-commerce Wt', 'value' => number_format((float) ($breakdown['refurb_weight'] ?? 0), 1) . ' lbs', 'color' => 'text-purple-600'],
                    ['label' => 'Nist / Data Wt', 'value' => number_format((float) ($breakdown['nist_weight'] ?? 0), 1) . ' lbs', 'color' => 'text-blue-600'],
                    ['label' => 'IT Assets Wt', 'value' => number_format((float) ($breakdown['it_assets_weight'] ?? 0), 1) . ' lbs', 'color' => 'text-orange-600'],
                    ['label' => 'Consignment Wt', 'value' => number_format((float) ($breakdown['consignment_weight'] ?? 0), 1) . ' lbs', 'color' => 'text-teal-600'],
                    ['label' => 'Repair Wt', 'value' => number_format((float) ($breakdown['repair_weight'] ?? 0), 1) . ' lbs', 'color' => 'text-rose-600'],
                    ['label' => 'E-waste Recycling Wt', 'value' => number_format((float) ($breakdown['ewaste_weight'] ?? 0), 1) . ' lbs', 'color' => 'text-amber-700'],
                ];
            @endphp
            <div class="bg-slate-50 rounded-xl border border-slate-200 p-4 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-600">Quantity &amp; Weight Breakdown (View Only)</h3>
                    <span class="text-[11px] font-semibold text-slate-400">
                        <i class="fas fa-lock mr-1"></i> On transfer from Item/Lot it updates automatically
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5">
                    @foreach($qtyFields as $field)
                        <div title="{{ $breakdownTooltip }}">
                            <label class="block text-[9px] font-black uppercase text-slate-400 mb-1 truncate" title="{{ $field['label'] }}">{{ $field['label'] }}</label>
                            <input type="text" value="{{ $field['value'] }}" disabled title="{{ $breakdownTooltip }}"
                                class="w-full rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-2 text-xs font-black {{ $field['color'] }} cursor-not-allowed">
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5">
                    @foreach($wtFields as $field)
                        <div title="{{ $breakdownTooltip }}">
                            <label class="block text-[9px] font-black uppercase text-slate-400 mb-1 truncate" title="{{ $field['label'] }}">{{ $field['label'] }}</label>
                            <input type="text" value="{{ $field['value'] }}" disabled title="{{ $breakdownTooltip }}"
                                class="w-full rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-2 text-xs font-black {{ $field['color'] }} cursor-not-allowed">
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Metadata --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="editLocation" class="block text-xs font-bold text-slate-700 mb-1.5">Put-Away Location</label>
                    <input type="text" id="editLocation" name="editLocation" value="{{ $pallet->put_away_location }}" class="w-full rounded-xl border border-slate-200 p-3 text-sm bg-white">
                </div>
                <div>
                    <label for="editJobNo" class="block text-xs font-bold text-slate-700 mb-1.5">Job No</label>
                    <input type="text" id="editJobNo" name="editJobNo" value="{{ $pallet->job_no }}" class="w-full rounded-xl border border-slate-200 p-3 text-sm bg-white">
                </div>
                <div>
                    <label for="editMarketingReference" class="block text-xs font-bold text-slate-700 mb-1.5">Marketing Reference</label>
                    <select id="editMarketingReference" name="editMarketingReference" class="w-full rounded-xl border border-slate-200 p-3 text-sm bg-white">
                        @foreach($marketingRefs as $ref)
                            <option value="{{ $ref }}" {{ ($pallet->marketing_reference ?? 'No reference') === $ref ? 'selected' : '' }}>{{ $ref }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="editReceivingEmployee" class="block text-xs font-bold text-slate-700 mb-1.5">Receiving Employee</label>
                    <input type="text" list="employeesList" id="editReceivingEmployee" name="editReceivingEmployee" value="{{ $pallet->receiving_employee }}" class="w-full rounded-xl border border-slate-200 p-3 text-sm bg-white">
                </div>
                <div>
                    <label for="editProcessingEmployee" class="block text-xs font-bold text-slate-700 mb-1.5">Processing Employee</label>
                    <input type="text" list="employeesList" id="editProcessingEmployee" name="editProcessingEmployee" value="{{ $pallet->processing_employee }}" class="w-full rounded-xl border border-slate-200 p-3 text-sm bg-white">
                </div>
            </div>

            <datalist id="employeesList">
                @foreach($employees as $emp)
                    <option value="{{ $emp->name }}"></option>
                @endforeach
            </datalist>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="editDescription" class="block text-xs font-bold text-slate-700 mb-1.5">Material Description</label>
                    <textarea id="editDescription" name="editDescription" rows="3" class="w-full rounded-xl border border-slate-200 p-3 text-sm bg-white">{{ $pallet->description }}</textarea>
                </div>
                <div>
                    <label for="editNotes" class="block text-xs font-bold text-slate-700 mb-1.5">Notes / Additional Notes</label>
                    <textarea id="editNotes" name="editNotes" rows="3" class="w-full rounded-xl border border-slate-200 p-3 text-sm bg-white">{{ $pallet->notes }}</textarea>
                </div>
            </div>

            {{-- Existing Photos --}}
            @if(!empty($photos))
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">Existing Photos (check to delete)</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3">
                        @foreach($photos as $photo)
                            @php
                                $meta = \App\Support\ThumbnailHelper::attachmentMeta((string) $photo);
                            @endphp
                            <label class="relative block border border-slate-200 rounded-xl overflow-hidden cursor-pointer group bg-white">
                                @if($meta['isImage'])
                                    <img src="{{ $meta['url'] }}" alt="Pallet photo" class="w-full h-24 object-cover">
                                @else
                                    <div class="w-full h-24 {{ $meta['bg'] }} flex flex-col items-center justify-center p-2 text-center">
                                        <i class="fas {{ $meta['icon'] }} {{ $meta['color'] }} text-2xl mb-1"></i>
                                        <span class="text-[10px] font-bold text-slate-700 truncate w-full" title="{{ $meta['filename'] }}">{{ $meta['filename'] }}</span>
                                        <div class="flex items-center gap-1 mt-1">
                                            @if($meta['isZip'])
                                                <button type="button" onclick="event.preventDefault(); event.stopPropagation(); window.openZipPreview && window.openZipPreview(@js($meta['url']), @js($meta['filename']));" class="px-1.5 py-0.5 rounded bg-amber-500 text-white text-[9px] font-bold">Preview</button>
                                            @endif
                                            <a href="{{ $meta['url'] }}" download="{{ $meta['filename'] }}" onclick="event.stopPropagation();" class="px-1.5 py-0.5 rounded bg-blue-600 text-white text-[9px] font-bold">Download</a>
                                        </div>
                                    </div>
                                @endif
                                <div class="p-1.5 bg-slate-50 flex items-center gap-1.5 text-[11px] font-bold text-rose-600">
                                    <input type="checkbox" name="photos_to_delete[]" value="{{ $photo }}" class="rounded border-slate-300">
                                    <span>Delete</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Upload New Photos --}}
            <div>
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label for="new_photos" class="block text-xs font-bold text-slate-700">Add New Photos</label>
                    <button type="button" id="clearNewPhotosBtn" class="hidden text-[11px] font-bold text-rose-600 hover:underline cursor-pointer">
                        Clear selected
                    </button>
                </div>
                <input type="file" id="new_photos" name="new_photos[]" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.zip" class="w-full rounded-xl border border-slate-200 p-2.5 text-sm bg-slate-50">
                <div id="newPhotosPreview" class="hidden mt-3 grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3"></div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('admin.processing-intake.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-sm font-bold hover:bg-slate-50">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('new_photos');
    const preview = document.getElementById('newPhotosPreview');
    const clearBtn = document.getElementById('clearNewPhotosBtn');
    if (!input || !preview) return;

    let objectUrls = [];

    const revokeUrls = () => {
        objectUrls.forEach((url) => URL.revokeObjectURL(url));
        objectUrls = [];
    };

    const fileMeta = (file) => {
        const type = (file.type || '').toLowerCase();
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        if (type.startsWith('image/') || ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'ico', 'avif'].includes(ext)) {
            return { isImage: true };
        }
        if (type.includes('pdf') || ext === 'pdf') {
            return { isImage: false, icon: 'fa-file-pdf', color: 'text-red-500', bg: 'bg-red-50', label: 'PDF' };
        }
        if (type.includes('word') || ['doc', 'docx'].includes(ext)) {
            return { isImage: false, icon: 'fa-file-word', color: 'text-blue-600', bg: 'bg-blue-50', label: 'DOC' };
        }
        if (type.includes('excel') || type.includes('spreadsheet') || ['xls', 'xlsx', 'csv'].includes(ext)) {
            return { isImage: false, icon: 'fa-file-excel', color: 'text-emerald-600', bg: 'bg-emerald-50', label: ext.toUpperCase() || 'XLS' };
        }
        if (type.includes('zip') || type.includes('compressed') || ['zip', 'rar', '7z', 'tar', 'gz'].includes(ext)) {
            return { isImage: false, icon: 'fa-file-archive', color: 'text-amber-500', bg: 'bg-amber-50', label: 'ZIP' };
        }
        return { isImage: false, icon: 'fa-file-alt', color: 'text-slate-500', bg: 'bg-slate-50', label: (ext || 'FILE').toUpperCase() };
    };

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[ch]));

    const removeAtIndex = (removeIdx) => {
        const dt = new DataTransfer();
        Array.from(input.files || []).forEach((file, idx) => {
            if (idx !== removeIdx) dt.items.add(file);
        });
        input.files = dt.files;
        renderPreview();
    };

    const renderPreview = () => {
        revokeUrls();
        const files = Array.from(input.files || []);
        if (!files.length) {
            preview.innerHTML = '';
            preview.classList.add('hidden');
            if (clearBtn) clearBtn.classList.add('hidden');
            return;
        }

        preview.innerHTML = files.map((file, idx) => {
            const meta = fileMeta(file);
            const safeName = escapeHtml(file.name);
            const body = meta.isImage
                ? (() => {
                    const url = URL.createObjectURL(file);
                    objectUrls.push(url);
                    return `<img src="${url}" alt="${safeName}" class="w-full h-24 object-cover">`;
                })()
                : `<div class="w-full h-24 ${meta.bg} flex flex-col items-center justify-center p-2 text-center">
                        <i class="fas ${meta.icon} ${meta.color} text-2xl mb-1"></i>
                        <span class="text-[9px] font-extrabold ${meta.color} uppercase">${escapeHtml(meta.label)}</span>
                   </div>`;

            return `
                <div class="relative border border-slate-200 rounded-xl overflow-hidden bg-white shadow-sm">
                    <button type="button" data-remove-index="${idx}" title="Remove"
                        class="absolute top-1 right-1 z-10 w-6 h-6 rounded-full bg-slate-900/75 hover:bg-rose-600 text-white text-xs flex items-center justify-center cursor-pointer transition-colors">
                        &times;
                    </button>
                    ${body}
                    <div class="p-1.5 bg-slate-50 text-[10px] font-bold text-slate-600 truncate" title="${safeName}">
                        ${safeName}
                    </div>
                </div>
            `;
        }).join('');

        preview.classList.remove('hidden');
        if (clearBtn) clearBtn.classList.remove('hidden');
    };

    input.addEventListener('change', renderPreview);

    preview.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-remove-index]');
        if (!btn) return;
        const idx = parseInt(btn.getAttribute('data-remove-index'), 10);
        if (!Number.isNaN(idx)) removeAtIndex(idx);
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            input.value = '';
            renderPreview();
        });
    }
});
</script>
@endpush
