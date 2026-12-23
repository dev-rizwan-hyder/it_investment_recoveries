@extends('user.layouts.app')

@section('title', 'Consignment Details - ' . ($item->barcode ?: $item->id))

@section('content')
@php
    $splitList = function ($val) {
        return array_values(array_map('trim', explode(',', (string) ($val ?? ''))));
    };
    $names = array_values(array_filter($splitList($item->name), fn($v) => $v !== ''));
    $brands = $splitList($item->brand);
    $models = $splitList($item->model);
    $serials = $splitList($item->serial_number ?: $item->itir_serial);
    $prevTags = $splitList($item->previous_asset_tag);
    $mfgSerials = $splitList($item->manufacture_serial);
    $rowCount = max(count($names), count($brands), count($models), count($serials), 1);

    $rawStatus = strtolower(trim($item->status ?? ''));
    if (str_contains($rawStatus, 'complet') || str_contains($rawStatus, 'ready')) {
        $statusDisplay = 'COMPLETED';
        $badgeStyle = 'bg-[#10b981] text-white';
    } elseif (str_contains($rawStatus, 'progr') || str_contains($rawStatus, 'process')) {
        $statusDisplay = 'PROCESSING';
        $badgeStyle = 'bg-[#ff6b00] text-white';
    } else {
        $statusDisplay = 'RECEIVED';
        $badgeStyle = 'bg-[#357af6] text-white';
    }

    $totalQty = (int) ($item->quantity ?? 0);
    $reuseQty = (int) ($item->reuse_quantity ?? 0);
    $scrapQty = (int) ($item->scrap_quantity ?? 0);
    $transferredQty = (int) ($item->transferred_quantity ?? 0);
    $netQty = max(0, $totalQty - $reuseQty - $scrapQty - $transferredQty);

    $totalWt = (float) ($item->weight ?? 0);
    $reuseWt = (float) ($item->reuse_weight ?? 0);
    $scrapWt = (float) ($item->scrap_weight ?? 0);
    $netWt = max(0, $totalWt - $reuseWt - $scrapWt);

    $photos = $item->photos_paths ?? [];
    if (is_string($photos)) {
        $decoded = json_decode($photos, true);
        $photos = is_array($decoded) ? $decoded : [];
    }
@endphp

<div class="mx-auto max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8 space-y-6">
    {{-- Breadcrumb & Back --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('user.consignment.index') }}"
               class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-100 hover:text-slate-900">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Consignment Entry Details</span>
                <h1 class="text-xl font-black text-slate-900 tracking-tight">Entry # {{ $item->barcode ?: $item->id }}</h1>
            </div>
        </div>
        <div class="no-print">
            <button onclick="window.print()" type="button"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 text-white hover:bg-slate-800 text-xs font-extrabold transition shadow-xs cursor-pointer">
                <i class="fa-solid fa-print text-xs"></i>
                <span>Print / Save PDF</span>
            </button>
        </div>
    </div>

    {{-- Top Section Grid: Specs (2 cols) & Photos/Files (1 col) --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 items-start">
        {{-- Main Specs Card --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="portal-card rounded-3xl p-6 sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5 mb-6">
                    <div>
                        <div class="flex items-center gap-3 flex-wrap">
                            <h2 class="text-xl font-black text-slate-900">{{ $item->primary_name }}</h2>
                            @if ($rowCount > 1)
                                <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-violet-50 text-violet-700 border border-violet-200">
                                    Contains {{ $rowCount }} Item Models
                                </span>
                            @endif
                        </div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mt-1.5">
                            Brand: <span class="text-slate-800 font-extrabold">{{ $item->primary_brand }}</span>
                            <span class="mx-2 text-slate-200">|</span>
                            Model: <span class="text-slate-800 font-extrabold">{{ $item->primary_model }}</span>
                        </p>
                    </div>
                    <span class="inline-block px-4 py-1.5 rounded-full text-xs font-black uppercase tracking-wider shadow-xs {{ $badgeStyle }}">
                        {{ $statusDisplay }}
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-6">
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Category</p>
                        <p class="mt-1 text-sm font-extrabold text-slate-900">{{ $item->category ?: 'Consignment' }}</p>
                    </div>
                    @if ($item->sub_category)
                        <div>
                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Sub-category</p>
                            <p class="mt-1 text-sm font-extrabold text-slate-900">{{ $item->sub_category }}</p>
                        </div>
                    @endif
                    @if ($item->sub_sub_category)
                        <div>
                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Sub-sub-category</p>
                            <p class="mt-1 text-sm font-extrabold text-slate-900">{{ $item->sub_sub_category }}</p>
                        </div>
                    @endif
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Condition</p>
                        <p class="mt-1 text-sm font-extrabold text-slate-900">{{ $item->condition ?: 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Estimated Value</p>
                        <p class="mt-1 text-lg font-black text-emerald-700">${{ number_format((float) ($item->estimated_value ?? 0), 2) }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Barcode</p>
                        <p class="mt-1 text-sm font-mono font-extrabold text-slate-900">{{ $item->barcode ?: 'N/A' }}</p>
                    </div>

                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Total Quantity</p>
                        <p class="mt-1 text-lg font-black text-slate-900">{{ $totalQty }} PCS</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Reuse / Consign Qty</p>
                        <p class="mt-1 text-lg font-black text-indigo-600">{{ $reuseQty }} PCS</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Scrap Qty</p>
                        <p class="mt-1 text-lg font-black text-rose-500">{{ $scrapQty }} PCS</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Transferred Qty</p>
                        <p class="mt-1 text-lg font-black text-purple-600">{{ $transferredQty }} PCS</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Net Available Qty</p>
                        <p class="mt-1 text-lg font-black text-emerald-600">{{ $netQty }} PCS</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Total Weight</p>
                        <p class="mt-1 text-sm font-extrabold text-slate-900">{{ number_format($totalWt, 2) }} Lbs</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Reuse Weight</p>
                        <p class="mt-1 text-sm font-extrabold text-slate-900">{{ number_format($reuseWt, 2) }} Lbs</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Scrap Weight</p>
                        <p class="mt-1 text-sm font-extrabold text-slate-900">{{ number_format($scrapWt, 2) }} Lbs</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Net Available Weight</p>
                        <p class="mt-1 text-sm font-extrabold text-emerald-700">{{ number_format($netWt, 2) }} Lbs</p>
                    </div>

                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Pallet Ref</p>
                        <p class="mt-1 text-sm font-extrabold text-slate-900 flex items-center gap-1.5">
                            <i class="fa-solid fa-box text-slate-400"></i>
                            {{ $item->pallet_number ?: 'Unassigned' }}
                        </p>
                        <div class="text-[11px] font-semibold {{ $item->job_no ? 'text-slate-500' : 'text-slate-400' }} mt-0.5">Job: {{ $item->job_no ?: 'N/A' }}</div>
                    </div>
                    @if ($item->item_placement)
                        <div>
                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Placement Location</p>
                            <p class="mt-1 text-sm font-extrabold text-slate-900">{{ $item->item_placement }}</p>
                        </div>
                    @endif
                    <div>
                        <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">Registered Date</p>
                        <p class="mt-1 text-sm font-extrabold text-slate-900">{{ $item->created_at ? $item->created_at->format('M d, Y H:i') : 'N/A' }}</p>
                    </div>
                </div>

                @if ($item->description)
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <p class="text-xs font-extrabold text-slate-400 uppercase">Description</p>
                        <p class="mt-2 text-slate-700 text-xs sm:text-sm leading-relaxed font-medium bg-slate-50 p-4 rounded-2xl border border-slate-100">
                            {{ $item->description }}
                        </p>
                    </div>
                @endif

                @if ($item->notes)
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <p class="text-xs font-extrabold text-slate-400 uppercase">Notes & Special Instructions</p>
                        <p class="mt-2 text-slate-700 text-xs sm:text-sm leading-relaxed font-medium bg-slate-50 p-4 rounded-2xl border border-slate-100 whitespace-pre-wrap">{{ $item->notes }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Photos & Files Column --}}
        <div class="lg:col-span-1">
            <div class="portal-card rounded-3xl p-6">
                <h3 class="text-sm font-black text-slate-900 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-images text-slate-400"></i>
                    Photos & Files
                </h3>

                @if (!empty($photos) && is_array($photos))
                    <div class="grid grid-cols-2 gap-3 items-start">
                        @foreach ($photos as $photo)
                            @php
                                $isImage = str_starts_with($photo, 'data:image/') || preg_match('/\.(jpg|jpeg|png|webp|gif|svg|bmp)$/i', strtok($photo, '?'));
                                $photoSrc = (str_starts_with($photo, 'data:') || str_starts_with($photo, 'http'))
                                    ? $photo
                                    : (str_starts_with($photo, '/') ? $photo : asset($photo));

                                if (str_starts_with($photo, 'data:')) {
                                    $mime = substr($photo, 5, max(0, (int) strpos($photo, ';') - 5));
                                    if (str_contains($mime, 'pdf')) $filename = 'document.pdf';
                                    elseif (str_contains($mime, 'csv')) $filename = 'document.csv';
                                    elseif (str_contains($mime, 'excel') || str_contains($mime, 'spreadsheet') || str_contains($mime, 'sheet')) $filename = 'document.xlsx';
                                    elseif (str_contains($mime, 'word') || str_contains($mime, 'processing')) $filename = 'document.docx';
                                    elseif (str_contains($mime, 'zip')) $filename = 'archive.zip';
                                    else $filename = 'attachment';
                                } else {
                                    $filename = basename($photo);
                                }
                            @endphp

                            @if ($isImage)
                                <div class="group relative flex flex-col justify-between h-44 w-full rounded-2xl border border-slate-200/80 bg-slate-50 p-2.5 transition hover:border-violet-300 hover:shadow-xs">
                                    <div class="relative h-28 w-full overflow-hidden rounded-xl bg-slate-100/90 flex items-center justify-center">
                                        <img src="{{ $photoSrc }}" class="h-full w-full object-contain p-1 transition duration-300 group-hover:scale-105" alt="{{ $filename }}">
                                    </div>
                                    <div class="flex items-center justify-between gap-1.5 pt-2">
                                        <button type="button" onclick="window.openImageModal('{{ $photoSrc }}', '{{ addslashes($filename) }}')"
                                                class="flex-1 inline-flex items-center justify-center gap-1 py-1.5 px-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-violet-50 hover:border-violet-200 hover:text-violet-600 text-[11px] font-bold transition shadow-2xs">
                                            <i class="fa-solid fa-eye text-[10px]"></i> View
                                        </button>
                                        <a href="{{ $photoSrc }}" download="{{ $filename }}" target="_blank"
                                           class="flex-1 inline-flex items-center justify-center gap-1 py-1.5 px-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-emerald-50 hover:border-emerald-200 hover:text-emerald-600 text-[11px] font-bold transition shadow-2xs">
                                            <i class="fa-solid fa-download text-[10px]"></i> Download
                                        </a>
                                    </div>
                                </div>
                            @else
                                @php
                                    $iconClass = 'fa-file-lines text-violet-500';
                                    if (str_contains(strtolower($photo), 'pdf') || str_contains(strtolower($filename), 'pdf')) {
                                        $iconClass = 'fa-file-pdf text-rose-500';
                                    } elseif (str_contains(strtolower($photo), 'csv') || str_contains(strtolower($photo), 'excel') || str_contains(strtolower($filename), 'xlsx') || str_contains(strtolower($filename), 'xls')) {
                                        $iconClass = 'fa-file-excel text-emerald-500';
                                    } elseif (str_contains(strtolower($photo), 'word') || str_contains(strtolower($filename), 'doc') || str_contains(strtolower($filename), 'docx')) {
                                        $iconClass = 'fa-file-word text-blue-600';
                                    } elseif (str_contains(strtolower($photo), 'zip') || str_ends_with(strtolower($filename), '.zip')) {
                                        $iconClass = 'fa-file-zipper text-amber-500';
                                    }
                                @endphp
                                <div class="group relative flex flex-col justify-between h-44 w-full rounded-2xl border border-slate-200/80 bg-slate-50/80 p-2.5 transition hover:border-violet-300 hover:bg-slate-50 hover:shadow-xs">
                                    <div class="flex flex-col items-center justify-center h-28 w-full rounded-xl bg-white border border-slate-100 p-2 text-center">
                                        <i class="fa-solid {{ $iconClass }} text-3xl mb-1.5 transition duration-300 group-hover:scale-110"></i>
                                        <span class="text-[11px] font-extrabold text-slate-800 truncate w-full px-1" title="{{ $filename }}">{{ $filename }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-1.5 pt-2">
                                        <button type="button" onclick="window.viewDocument('{{ $photoSrc }}', '{{ addslashes($filename) }}')"
                                                class="flex-1 inline-flex items-center justify-center gap-1 py-1.5 px-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-violet-50 hover:border-violet-200 hover:text-violet-600 text-[11px] font-bold transition shadow-2xs">
                                            <i class="fa-solid fa-eye text-[10px]"></i> View
                                        </button>
                                        <a href="{{ $photoSrc }}" download="{{ $filename }}"
                                           class="flex-1 inline-flex items-center justify-center gap-1 py-1.5 px-2 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-emerald-50 hover:border-emerald-200 hover:text-emerald-600 text-[11px] font-bold transition shadow-2xs">
                                            <i class="fa-solid fa-download text-[10px]"></i> Download
                                        </a>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-10 bg-slate-50/60 rounded-2xl border border-dashed border-slate-200">
                        <i class="fa-regular fa-image text-slate-300 text-2xl mb-2"></i>
                        <p class="text-slate-400 text-xs font-semibold">No photos or files attached</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Bottom Section: Item Models Breakdown --}}
    <div class="portal-card rounded-3xl p-6 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-lg font-black text-slate-900">Consignment Items Breakdown</h3>
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-violet-50 text-violet-700 border border-violet-200">
                        {{ $rowCount }} {{ \Illuminate\Support\Str::plural('Item', $rowCount) }}
                    </span>
                </div>
                <p class="text-xs text-slate-400 font-medium mt-0.5">Individual unit specifications, asset tags, and serial numbers</p>
            </div>

            @if ($rowCount > 3)
                <div class="relative w-full sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text"
                           id="breakdownSearchInput"
                           placeholder="Filter items..."
                           class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 placeholder-slate-400 outline-none focus:border-violet-500 focus:ring-2 focus:ring-violet-100 transition">
                </div>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[900px]">
                <thead>
                    <tr class="text-[11px] uppercase font-black text-slate-400 tracking-wider bg-slate-50/70 border-b border-slate-200">
                        <th class="px-4 py-3">SEQ #</th>
                        <th class="px-4 py-3">Item Name</th>
                        <th class="px-4 py-3">Brand</th>
                        <th class="px-4 py-3">Model</th>
                        <th class="px-4 py-3">Previous Asset Tag SN</th>
                        <th class="px-4 py-3">Manufacture Serial Number</th>
                        <th class="px-4 py-3">ITIR Asset Serial Number</th>
                    </tr>
                </thead>
                <tbody id="breakdownTableBody" class="text-xs sm:text-sm font-bold text-slate-800 divide-y divide-slate-100">
                    @for ($i = 0; $i < $rowCount; $i++)
                        @php
                            $rowName = $names[$i] ?? ($names[0] ?? ($item->name ?: 'Consignment Item'));
                            $rowBrand = $brands[$i] ?? ($brands[0] ?? ($item->brand ?: '—'));
                            $rowModel = $models[$i] ?? ($models[0] ?? ($item->model ?: '—'));
                            $rowPrevTag = $prevTags[$i] ?? '—';
                            $rowMfgSerial = $mfgSerials[$i] ?? '—';
                            $rowSerial = $serials[$i] ?? '—';
                        @endphp
                        <tr class="breakdown-row hover:bg-slate-50/70 transition-colors"
                            data-text="{{ strtolower($rowName . ' ' . $rowBrand . ' ' . $rowModel . ' ' . $rowPrevTag . ' ' . $rowMfgSerial . ' ' . $rowSerial) }}">
                            <td class="px-4 py-3.5 text-slate-400 font-black">{{ $i + 1 }}</td>
                            <td class="px-4 py-3.5 font-extrabold text-slate-900">{{ $rowName }}</td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $rowBrand ?: '—' }}</td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $rowModel ?: '—' }}</td>
                            <td class="px-4 py-3.5 font-mono text-slate-600">{{ $rowPrevTag ?: '—' }}</td>
                            <td class="px-4 py-3.5 font-mono text-slate-600">{{ $rowMfgSerial ?: '—' }}</td>
                            <td class="px-4 py-3.5 font-mono text-slate-900">{{ $rowSerial ?: '—' }}</td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const search = document.getElementById('breakdownSearchInput');
    if (!search) return;
    const rows = Array.from(document.querySelectorAll('.breakdown-row'));
    search.addEventListener('input', () => {
        const q = search.value.trim().toLowerCase();
        rows.forEach(r => {
            r.style.display = (!q || (r.dataset.text || '').includes(q)) ? '' : 'none';
        });
    });
});
</script>
@endsection
