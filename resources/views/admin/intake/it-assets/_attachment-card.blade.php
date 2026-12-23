@php
    $rawPath = (string) ($photo ?? '');
    $isDataUri = str_starts_with($rawPath, 'data:');
    $isImage = str_starts_with($rawPath, 'data:image/')
        || preg_match('/\.(jpg|jpeg|png|webp|gif|svg|bmp)(\?.*)?$/i', $rawPath) === 1;

    if ($isDataUri || preg_match('/^https?:\/\//i', $rawPath) === 1) {
        $resolvedUrl = $rawPath;
    } elseif (str_starts_with($rawPath, '/')) {
        $resolvedUrl = $rawPath;
    } elseif (str_starts_with($rawPath, 'it-assets/') || str_starts_with($rawPath, 'it_assets_files/') || file_exists(public_path($rawPath))) {
        $resolvedUrl = asset($rawPath);
    } else {
        $resolvedUrl = asset('storage/' . ltrim($rawPath, '/'));
    }

    if ($isDataUri) {
        $mime = strtolower(substr($rawPath, 5, max(0, (int) strpos($rawPath, ';') - 5)));
        if (str_contains($mime, 'pdf')) {
            $filename = 'document.pdf';
        } elseif (str_contains($mime, 'csv')) {
            $filename = 'document.csv';
        } elseif (str_contains($mime, 'excel') || str_contains($mime, 'spreadsheet') || str_contains($mime, 'sheet')) {
            $filename = 'document.xlsx';
        } elseif (str_contains($mime, 'word') || str_contains($mime, 'document')) {
            $filename = 'document.docx';
        } elseif (str_contains($mime, 'zip')) {
            $filename = 'archive.zip';
        } else {
            $filename = 'attachment';
        }
    } else {
        $filename = basename(parse_url($rawPath, PHP_URL_PATH) ?: $rawPath) ?: 'attachment';
    }

    $lowerPath = strtolower($rawPath);
    $iconClass = 'fa-file-alt';
    $iconColor = 'text-blue-500';
    if (str_contains($lowerPath, 'pdf') || str_ends_with($lowerPath, '.pdf')) {
        $iconClass = 'fa-file-pdf';
        $iconColor = 'text-red-500';
    } elseif (str_contains($lowerPath, 'csv') || str_contains($lowerPath, 'excel') || str_contains($lowerPath, 'spreadsheet') || str_ends_with($lowerPath, '.csv') || str_ends_with($lowerPath, '.xlsx') || str_ends_with($lowerPath, '.xls')) {
        $iconClass = 'fa-file-excel';
        $iconColor = 'text-emerald-600';
    } elseif (str_contains($lowerPath, 'word') || str_ends_with($lowerPath, '.doc') || str_ends_with($lowerPath, '.docx')) {
        $iconClass = 'fa-file-word';
        $iconColor = 'text-blue-600';
    } elseif (str_contains($lowerPath, 'zip') || str_ends_with($lowerPath, '.zip')) {
        $iconClass = 'fa-file-archive';
        $iconColor = 'text-amber-500';
    }

    $isZip = str_contains($lowerPath, 'zip') || str_ends_with($lowerPath, '.zip');
    $editable = $editable ?? false;
@endphp

<div class="relative rounded-xl overflow-hidden border border-[#e2e8f0] bg-[#f8fafc] hover:shadow-md transition-all group" data-photo="{{ $rawPath }}">
    @if ($isImage)
        <a href="{{ $resolvedUrl }}" target="_blank" rel="noopener noreferrer" class="block w-full h-32">
            <img src="{{ $resolvedUrl }}" alt="{{ $filename }}" class="w-full h-full object-cover" onerror="this.src='/images/placeholder.png'">
        </a>
    @else
        @if ($isZip)
            <div class="flex flex-col items-center justify-center w-full h-32 p-3 text-center hover:bg-white transition-colors">
                <i class="fas {{ $iconClass }} {{ $iconColor }} text-3xl mb-2"></i>
                <span class="text-[11px] font-bold text-[#334155] truncate w-full px-1" title="{{ $filename }}">{{ $filename }}</span>
                <div class="flex items-center gap-2 mt-1.5">
                    <button type="button" onclick="window.openZipPreview && window.openZipPreview(@js($resolvedUrl), @js($filename))"
                            class="text-[10px] font-bold px-2 py-0.5 rounded bg-amber-100 hover:bg-amber-200 text-amber-800 transition-colors">
                        Preview
                    </button>
                    <a href="{{ $resolvedUrl }}" download="{{ $filename }}"
                       class="text-[10px] font-bold px-2 py-0.5 rounded bg-blue-100 hover:bg-blue-200 text-blue-700 transition-colors">
                        Download
                    </a>
                </div>
            </div>
        @else
            <a href="{{ $resolvedUrl }}" target="_blank" rel="noopener noreferrer" download="{{ $filename }}"
               class="flex flex-col items-center justify-center w-full h-32 p-3 text-center hover:bg-white transition-colors">
                <i class="fas {{ $iconClass }} {{ $iconColor }} text-3xl mb-2"></i>
                <span class="text-[11px] font-bold text-[#334155] truncate w-full px-1" title="{{ $filename }}">{{ $filename }}</span>
                <span class="text-[10px] font-semibold text-[#2563eb] mt-1">Open / Download</span>
            </a>
        @endif
    @endif

    @if ($editable)
        <button type="button"
                class="remove-existing-photo-btn absolute top-2 right-2 w-7 h-7 rounded-full bg-red-600 hover:bg-red-700 text-white shadow-sm flex items-center justify-center transition-all opacity-90 hover:opacity-100"
                title="Remove attachment">
            <i class="fas fa-trash-alt text-[11px]"></i>
        </button>
    @endif
</div>
