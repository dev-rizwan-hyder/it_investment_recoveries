@extends('layouts.admin')

@section('content')
@php
    $geminiConfigured = !empty(config('services.gemini.api_key'));
    $aiEnabled = $aiEnabled ?? app(\App\Services\Ai\AdminAiAssistantService::class)->isEnabled();
@endphp

<div id="aiScannerWorkspace" class="bg-slate-950 text-white rounded-3xl border border-slate-800 shadow-2xl overflow-hidden flex flex-col min-h-[calc(100vh-10.5rem)]">
    <!-- Top Scanner Toolbar -->
    <div class="px-5 py-3.5 bg-slate-900/90 border-b border-white/10 flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl text-white flex items-center justify-center shadow-lg" style="background-color: var(--app-accent, #2563eb);">
                <i class="fas fa-camera text-base"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-base font-black tracking-tight text-white">AI Visual Product Scanner</h1>
                    <button type="button" id="scannerAiToggleBtn"
                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold cursor-pointer transition-colors inline-flex items-center gap-1.5 {{ $aiEnabled ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-rose-500/20 text-rose-300 border border-rose-400/30' }}">
                        <span id="scannerAiToggleDot" class="w-1.5 h-1.5 rounded-full {{ $aiEnabled ? 'bg-emerald-400' : 'bg-rose-400' }}"></span>
                        <span id="scannerAiToggleLabel">{{ $aiEnabled ? 'AI ON' : 'AI OFF (Click to Enable)' }}</span>
                    </button>
                </div>
                <p class="text-[11px] text-slate-400 font-medium">Hold any hardware, board, cable, or device in front of the camera to identify name, specs, value &amp; recycling stream.</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="scannerResumeBtn"
                class="hidden px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-white/10 text-xs font-bold text-slate-200 inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                <i class="fas fa-video text-[11px] text-emerald-400"></i>
                <span>Live Camera</span>
            </button>
            <button type="button" id="scannerFlipBtn"
                class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-white/10 text-xs font-bold text-slate-200 inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                <i class="fas fa-sync-alt text-[11px]"></i>
                <span>Switch Camera</span>
            </button>
            <button type="button" id="scannerFullscreenBtn"
                class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-white/10 text-xs font-bold text-slate-200 inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                <i class="fas fa-expand text-[11px]"></i>
                <span id="scannerFsLabel">Full Screen</span>
            </button>
        </div>
    </div>

    <!-- Main Split: Live Camera Left + AI Identification Right -->
    <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 min-h-0">
        <!-- Camera / Upload Viewport -->
        <div class="lg:col-span-7 p-5 flex flex-col gap-4 border-b lg:border-b-0 lg:border-r border-white/10 bg-black/40">
            <div class="relative flex-1 min-h-[340px] rounded-2xl overflow-hidden bg-slate-900 border border-white/10 flex items-center justify-center">
                <video id="scannerVideo" autoplay playsinline muted class="w-full h-full object-cover"></video>
                <img id="scannerPreviewImg" alt="Captured preview" class="hidden w-full h-full object-contain bg-black">
                <canvas id="scannerCanvas" class="hidden"></canvas>

                <!-- Viewfinder Corners -->
                <div class="pointer-events-none absolute inset-6 border border-white/15 rounded-2xl">
                    <div class="absolute -top-0.5 -left-0.5 w-8 h-8 border-t-4 border-l-4 rounded-tl-xl" style="border-color: var(--app-accent, #3b82f6);"></div>
                    <div class="absolute -top-0.5 -right-0.5 w-8 h-8 border-t-4 border-r-4 rounded-tr-xl" style="border-color: var(--app-accent, #3b82f6);"></div>
                    <div class="absolute -bottom-0.5 -left-0.5 w-8 h-8 border-b-4 border-l-4 rounded-bl-xl" style="border-color: var(--app-accent, #3b82f6);"></div>
                    <div class="absolute -bottom-0.5 -right-0.5 w-8 h-8 border-b-4 border-r-4 rounded-br-xl" style="border-color: var(--app-accent, #3b82f6);"></div>
                </div>

                <!-- Camera Fallback Message -->
                <div id="scannerCamFallback" class="hidden absolute inset-0 flex flex-col items-center justify-center text-center p-6 bg-slate-900/95">
                    <i class="fas fa-video-slash text-3xl text-slate-500 mb-3"></i>
                    <p class="text-sm font-bold text-slate-200">Camera not active or permission denied</p>
                    <p class="text-xs text-slate-400 mt-1 max-w-sm">Allow camera access in your browser, or click "Upload Photo" below to identify any product image.</p>
                </div>

                <!-- One-Shot Laser Scan Animation Overlay -->
                <div id="scannerLoadingOverlay" class="hidden absolute inset-0 bg-slate-950/60 backdrop-blur-[1px] flex flex-col items-center justify-center gap-3 z-20 overflow-hidden">
                    <div class="ai-laser-line absolute left-4 right-4 h-1 rounded-full shadow-[0_0_18px_4px_rgba(59,130,246,0.85)]" style="background-color: var(--app-accent, #3b82f6);"></div>
                    <div class="px-4 py-2 rounded-full bg-slate-900/90 border border-white/15 inline-flex items-center gap-2.5 shadow-xl">
                        <i class="fas fa-circle-notch fa-spin text-sm" style="color: var(--app-accent, #3b82f6);"></i>
                        <span class="text-xs font-extrabold uppercase tracking-widest text-white">Scanning Item...</span>
                    </div>
                </div>
            </div>

            <style>
                @keyframes aiLaserSweep {
                    0% { top: 8%; opacity: 0.95; }
                    50% { top: 88%; opacity: 1; }
                    100% { top: 8%; opacity: 0.95; }
                }
                .ai-laser-line {
                    animation: aiLaserSweep 1.6s ease-in-out infinite;
                }
            </style>

            <!-- Controls Bar -->
            <div class="flex flex-wrap items-center gap-3">
                <input type="text" id="scannerNotes" placeholder="Optional hint (e.g. 'front label', 'came from Dell lot')..."
                    class="flex-1 min-w-[200px] px-4 py-2.5 rounded-xl bg-slate-900 border border-white/10 text-xs font-medium text-white placeholder:text-slate-500 outline-none focus:border-blue-500">

                <label class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-white/10 text-xs font-bold text-white cursor-pointer inline-flex items-center gap-2">
                    <i class="fas fa-upload"></i>
                    <span>Upload Photo</span>
                    <input type="file" id="scannerFileInput" accept="image/*" class="hidden">
                </label>

                <button type="button" id="scannerCaptureBtn"
                    class="px-5 py-2.5 rounded-xl text-white text-xs font-black uppercase tracking-wider cursor-pointer inline-flex items-center gap-2 shadow-lg hover:opacity-90 transition-opacity"
                    style="background-color: var(--app-accent, #2563eb);">
                    <i class="fas fa-crosshairs"></i>
                    <span>Scan &amp; Identify</span>
                </button>
            </div>
        </div>

        <!-- Identification Result Panel -->
        <div class="lg:col-span-5 p-5 flex flex-col gap-4 overflow-y-auto bg-slate-900/60">
            <div id="scannerEmptyState" class="flex-1 flex flex-col items-center justify-center text-center p-6 border border-dashed border-white/10 rounded-2xl">
                <div class="w-14 h-14 rounded-2xl bg-slate-800 text-slate-400 flex items-center justify-center mb-3">
                    <i class="fas fa-microchip text-2xl"></i>
                </div>
                <h3 class="text-sm font-black text-white">Ready to Identify Hardware</h3>
                <p class="text-xs text-slate-400 mt-1.5 max-w-xs leading-relaxed">
                    Place any laptop, server, switch, board, cable, or unknown electronic item in front of the camera and click <span class="text-white font-bold">Scan &amp; Identify</span>.
                </p>
            </div>

            <div id="scannerErrorBox" class="hidden p-3.5 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-xs font-bold text-rose-200"></div>

            <div id="scannerResultCard" class="hidden space-y-4">
                <div class="p-4 rounded-2xl bg-slate-900 border border-white/10 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span id="resCategory" class="text-[10px] font-black uppercase tracking-wider text-blue-400">Category</span>
                            <h2 id="resName" class="text-lg font-black text-white leading-snug mt-0.5">Product Name</h2>
                        </div>
                        <span id="resConfidence" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 shrink-0">High</span>
                    </div>
                    <div class="flex flex-wrap gap-2 text-[11px] text-slate-300 pt-1">
                        <span class="px-2.5 py-1 rounded-lg bg-slate-800 border border-white/5">Brand: <strong id="resBrand" class="text-white">-</strong></span>
                        <span class="px-2.5 py-1 rounded-lg bg-slate-800 border border-white/5">Model: <strong id="resModel" class="text-white">-</strong></span>
                        <span class="px-2.5 py-1 rounded-lg bg-slate-800 border border-white/5">P/N: <strong id="resPart" class="text-white">-</strong></span>
                        <span id="resInvBadge" class="hidden px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 font-bold"></span>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-slate-900 border border-white/10 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Suggested eBay / Listing Title</p>
                        <button type="button" id="resCopyTitleBtn" class="text-[10px] font-bold text-blue-400 hover:underline cursor-pointer">Copy Title</button>
                    </div>
                    <p id="resEbayTitle" class="text-xs font-bold text-white select-all">-</p>
                </div>

                <div class="p-4 rounded-2xl bg-slate-900 border border-white/10 space-y-1.5">
                    <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">What Is This Item?</p>
                    <p id="resWhatItIs" class="text-xs text-slate-200 leading-relaxed"></p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-2xl bg-slate-900 border border-white/10">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Recommended Stream</p>
                        <p id="resStream" class="text-xs font-black text-emerald-400 mt-1">-</p>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-900 border border-white/10">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Est. Resale Value</p>
                        <p id="resValue" class="text-xs font-black text-amber-300 mt-1">-</p>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-900 border border-white/10">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Material / Scrap Class</p>
                        <p id="resScrap" class="text-xs font-bold text-slate-200 mt-1">-</p>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-900 border border-white/10">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Condition Estimate</p>
                        <p id="resCondition" class="text-xs font-bold text-slate-200 mt-1">-</p>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-slate-900 border border-white/10 space-y-2">
                    <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Key Specs &amp; Visible Labels</p>
                    <ul id="resSpecs" class="list-disc list-inside text-xs text-slate-200 space-y-1"></ul>
                    <p class="text-[11px] text-slate-400 pt-1">Labels/Serials: <span id="resSerials" class="text-slate-200 font-mono">-</span></p>
                </div>

                <div class="p-3.5 rounded-2xl bg-amber-500/10 border border-amber-400/25 space-y-1">
                    <p class="text-[10px] font-black uppercase tracking-wider text-amber-300"><i class="fas fa-exclamation-triangle mr-1"></i> Recycling &amp; Safety Notes</p>
                    <p id="resRecycling" class="text-xs text-amber-100 leading-relaxed"></p>
                </div>

                <div class="flex flex-wrap gap-2 pt-1">
                    <a href="{{ route('admin.items-lot.intake') }}" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-white/10 text-xs font-bold text-white inline-flex items-center gap-1.5">
                        <i class="fas fa-boxes text-blue-400"></i> Go to Items/Lot Intake
                    </a>
                    <a href="{{ route('admin.ebay-products.index') }}" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-white/10 text-xs font-bold text-white inline-flex items-center gap-1.5">
                        <i class="fas fa-box-open text-emerald-400"></i> Go to Refurb / E-commerce
                    </a>
                </div>
            </div>

            <!-- Recent Scans -->
            <div class="mt-auto pt-3 border-t border-white/10">
                <p class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-2">Recent Scans</p>
                <div id="scannerHistoryList" class="space-y-1.5 max-h-36 overflow-y-auto text-xs text-slate-400">
                    <p class="text-[11px] text-slate-500">No items scanned yet in this session.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const workspace = document.getElementById('aiScannerWorkspace');
    const video = document.getElementById('scannerVideo');
    const previewImg = document.getElementById('scannerPreviewImg');
    const canvas = document.getElementById('scannerCanvas');
    const fallback = document.getElementById('scannerCamFallback');
    const loading = document.getElementById('scannerLoadingOverlay');
    const captureBtn = document.getElementById('scannerCaptureBtn');
    const fileInput = document.getElementById('scannerFileInput');
    const notesInput = document.getElementById('scannerNotes');
    const flipBtn = document.getElementById('scannerFlipBtn');
    const resumeBtn = document.getElementById('scannerResumeBtn');
    const fsBtn = document.getElementById('scannerFullscreenBtn');
    const fsLabel = document.getElementById('scannerFsLabel');

    const emptyState = document.getElementById('scannerEmptyState');
    const errBox = document.getElementById('scannerErrorBox');
    const resCard = document.getElementById('scannerResultCard');
    const historyList = document.getElementById('scannerHistoryList');

    const identifyUrl = @json(route('admin.ai.scanner.identify'));
    const toggleUrl = @json(route('admin.ai.toggle'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const aiToggleBtn = document.getElementById('scannerAiToggleBtn');
    const aiToggleDot = document.getElementById('scannerAiToggleDot');
    const aiToggleLabel = document.getElementById('scannerAiToggleLabel');
    let aiEnabled = @json((bool) $aiEnabled);

    aiToggleBtn?.addEventListener('click', async () => {
        const next = !aiEnabled;
        try {
            const res = await fetch(toggleUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ enabled: next }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                aiEnabled = !!data.enabled;
                aiToggleBtn.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold cursor-pointer transition-colors inline-flex items-center gap-1.5 '
                    + (aiEnabled ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-rose-500/20 text-rose-300 border border-rose-400/30');
                aiToggleDot.className = 'w-1.5 h-1.5 rounded-full ' + (aiEnabled ? 'bg-emerald-400' : 'bg-rose-400');
                aiToggleLabel.textContent = aiEnabled ? 'AI ON' : 'AI OFF (Click to Enable)';
                if (aiEnabled) errBox?.classList.add('hidden');
            }
        } catch (e) {}
    });

    let stream = null;
    let facingMode = 'environment';
    let isScanning = false;
    const scanHistory = [];

    async function startCamera() {
        if (stream) {
            stream.getTracks().forEach(t => t.stop());
            stream = null;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            fallback?.classList.remove('hidden');
            return;
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: facingMode }, width: { ideal: 1280 }, height: { ideal: 720 } },
                audio: false,
            });
            video.srcObject = stream;
            video.classList.remove('hidden');
            previewImg.classList.add('hidden');
            fallback?.classList.add('hidden');
        } catch (e) {
            fallback?.classList.remove('hidden');
        }
    }
    startCamera();

    flipBtn?.addEventListener('click', () => {
        facingMode = facingMode === 'environment' ? 'user' : 'environment';
        startCamera();
    });

    fsBtn?.addEventListener('click', () => {
        if (!document.fullscreenElement) {
            workspace.requestFullscreen?.().catch(() => {});
        } else {
            document.exitFullscreen?.().catch(() => {});
        }
    });
    document.addEventListener('fullscreenchange', () => {
        if (fsLabel) fsLabel.textContent = document.fullscreenElement ? 'Exit Full Screen' : 'Full Screen';
    });

    resumeBtn?.addEventListener('click', () => {
        previewImg.classList.add('hidden');
        video.classList.remove('hidden');
        resumeBtn.classList.add('hidden');
        if (!stream) startCamera();
    });

    async function sendImage(base64Data, mimeType) {
        if (isScanning) return;
        isScanning = true;
        captureBtn.disabled = true;
        captureBtn.classList.add('opacity-60');
        loading?.classList.remove('hidden');
        errBox?.classList.add('hidden');

        try {
            const res = await fetch(identifyUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({
                    image: base64Data,
                    mime_type: mimeType,
                    notes: notesInput?.value || '',
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || `Scan failed (${res.status})`);
            renderResult(data.item);
        } catch (err) {
            errBox.textContent = err.message;
            errBox.classList.remove('hidden');
        } finally {
            isScanning = false;
            captureBtn.disabled = false;
            captureBtn.classList.remove('opacity-60');
            loading?.classList.add('hidden');
        }
    }

    function captureAndIdentify() {
        if (isScanning) return;
        if (!video || !video.videoWidth) {
            errBox.textContent = 'Camera feed is not ready. Please allow camera access or upload a photo.';
            errBox.classList.remove('hidden');
            return;
        }
        const maxW = 1600;
        const scale = Math.min(1, maxW / video.videoWidth);
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const dataUrl = canvas.toDataURL('image/jpeg', 0.92);

        // Freeze captured frame cleanly during & after single scan
        previewImg.src = dataUrl;
        previewImg.classList.remove('hidden');
        video.classList.add('hidden');
        resumeBtn?.classList.remove('hidden');

        sendImage(dataUrl, 'image/jpeg');
    }

    captureBtn?.addEventListener('click', () => {
        if (!video.classList.contains('hidden')) {
            captureAndIdentify();
        } else {
            // Switch back to live camera for next scan
            previewImg.classList.add('hidden');
            video.classList.remove('hidden');
            resumeBtn?.classList.add('hidden');
            setTimeout(captureAndIdentify, 150);
        }
    });

    fileInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = () => {
            const dataUrl = String(reader.result || '');
            previewImg.src = dataUrl;
            previewImg.classList.remove('hidden');
            video.classList.add('hidden');
            fallback?.classList.add('hidden');
            resumeBtn?.classList.remove('hidden');
            const mime = ['image/png', 'image/webp'].includes(file.type) ? file.type : 'image/jpeg';
            sendImage(dataUrl, mime);
        };
        reader.readAsDataURL(file);
        e.target.value = '';
    });

    function renderResult(item) {
        emptyState?.classList.add('hidden');
        resCard?.classList.remove('hidden');

        document.getElementById('resCategory').textContent = item.category || 'Electronics';
        document.getElementById('resName').textContent = item.product_name || 'Unknown Item';
        document.getElementById('resConfidence').textContent = (item.confidence || 'Medium') + ' Confidence';
        document.getElementById('resBrand').textContent = item.brand || '-';
        document.getElementById('resModel').textContent = item.model_number || '-';
        document.getElementById('resPart').textContent = item.part_number || '-';
        document.getElementById('resEbayTitle').textContent = item.suggested_ebay_title || item.product_name || '-';
        document.getElementById('resWhatItIs').textContent = item.what_it_is || '-';
        document.getElementById('resStream').textContent = item.recommended_stream || 'Refurb / E-commerce';
        document.getElementById('resValue').textContent = item.estimated_resale_usd || 'N/A';
        document.getElementById('resScrap').textContent = item.scrap_classification || '-';
        document.getElementById('resCondition').textContent = item.condition_guess || '-';
        document.getElementById('resSerials').textContent = item.visible_text_or_serials || '-';
        document.getElementById('resRecycling').textContent = item.recycling_notes || '-';

        const invBadge = document.getElementById('resInvBadge');
        if (item.inventory_match && item.inventory_match.count > 0) {
            invBadge.textContent = `In Stock: ${item.inventory_match.count}` + (item.inventory_match.avg_price ? ` (Avg $${item.inventory_match.avg_price})` : '');
            invBadge.classList.remove('hidden');
        } else {
            invBadge.classList.add('hidden');
        }

        const copyBtn = document.getElementById('resCopyTitleBtn');
        if (copyBtn) {
            copyBtn.onclick = () => {
                navigator.clipboard?.writeText(document.getElementById('resEbayTitle').textContent || '');
                copyBtn.textContent = 'Copied!';
                setTimeout(() => { copyBtn.textContent = 'Copy Title'; }, 1200);
            };
        }

        const specsEl = document.getElementById('resSpecs');
        specsEl.innerHTML = '';
        const specs = Array.isArray(item.key_specs) ? item.key_specs : [];
        if (specs.length === 0) {
            specsEl.innerHTML = '<li class="text-slate-400">No detailed specs detected</li>';
        } else {
            specs.forEach(s => {
                const li = document.createElement('li');
                li.textContent = s;
                specsEl.appendChild(li);
            });
        }

        scanHistory.unshift({
            name: item.product_name || 'Unknown Item',
            stream: item.recommended_stream || '-',
            value: item.estimated_resale_usd || '-',
            item,
        });
        if (scanHistory.length > 8) scanHistory.pop();

        historyList.innerHTML = '';
        scanHistory.forEach(entry => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'w-full text-left px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 border border-white/5 flex items-center justify-between gap-2 cursor-pointer';
            btn.innerHTML = `<span class="font-bold text-slate-200 truncate"></span><span class="text-[10px] font-bold text-emerald-400 shrink-0"></span>`;
            btn.children[0].textContent = entry.name;
            btn.children[1].textContent = entry.value;
            btn.addEventListener('click', () => renderResult(entry.item));
            historyList.appendChild(btn);
        });
    }
})();
</script>
@endsection
