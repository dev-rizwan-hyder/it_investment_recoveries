<!-- Reusable Company Report Letterhead Header -->
<div class="px-8 py-6 border-b-2 border-slate-900 bg-gradient-to-r from-slate-50 via-white to-slate-50">
    <div class="flex flex-wrap items-start justify-between gap-6">
        <!-- Left: Logo, Company Name & Official Contact Details -->
        <div class="flex items-start gap-4">
            <img src="{{ asset('images/it_logo.png') }}" alt="IT Investment Recoveries"
                class="h-16 w-auto object-contain shrink-0">
            <div class="space-y-1">
                <p class="text-[11px] font-black uppercase tracking-[0.16em] text-blue-700">
                    IT Investment Recoveries
                </p>
                <h1 class="text-xl font-black uppercase tracking-tight text-slate-900 leading-tight">
                    {{ $reportTitle ?? 'Official Report' }}
                </h1>
                @if(!empty($reportSubtitle))
                    <p class="text-xs font-semibold text-slate-500">{{ $reportSubtitle }}</p>
                @endif
                <div class="pt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] font-semibold text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fas fa-phone-alt text-blue-600 text-[10px]"></i>
                        <span>+1-303-472-4701</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fas fa-map-marker-alt text-blue-600 text-[10px]"></i>
                        <span>5765 W 52nd Ave, Denver, CO 80212, USA</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fas fa-globe text-blue-600 text-[10px]"></i>
                        <span>it-investmentrecoveries.com</span>
                    </span>
                </div>
            </div>
        </div>

        <!-- Right: Document Reference / Barcode & Timestamp -->
        <div class="text-left sm:text-right shrink-0 space-y-0.5">
            @if(!empty($metaLabel))
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $metaLabel }}</p>
            @endif
            @if(!empty($metaValue))
                <p class="text-lg font-mono font-black text-blue-700">{{ $metaValue }}</p>
            @endif
            <p class="text-[11px] font-semibold text-slate-500">
                Generated: {{ $metaDate ?? now()->format('M d, Y h:i A') }}
            </p>
        </div>
    </div>
</div>
