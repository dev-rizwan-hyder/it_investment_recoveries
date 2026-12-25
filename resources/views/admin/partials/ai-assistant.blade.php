@php
    $geminiConfigured = !empty(config('services.gemini.api_key'));
    $aiEnabled = app(\App\Services\Ai\AdminAiAssistantService::class)->isEnabled();
@endphp

<!-- Floating Bottom-Right Robot Launcher -->
<button type="button" id="adminAiTrigger" title="AI Operations Assistant"
    class="no-print fixed bottom-6 right-6 z-[88] w-14 h-14 rounded-2xl text-white shadow-[0_12px_32px_-8px_rgba(15,23,42,0.45)] border border-white/20 flex items-center justify-center transition-all duration-200 hover:scale-105 active:scale-95 cursor-pointer group"
    style="background-color: var(--app-accent, #2563eb);">
    <span class="absolute -top-1 -right-1 flex h-3.5 w-3.5">
        <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $geminiConfigured ? 'bg-emerald-400' : 'bg-amber-400' }} opacity-75"></span>
        <span class="relative inline-flex rounded-full h-3.5 w-3.5 {{ $geminiConfigured ? 'bg-emerald-500' : 'bg-amber-500' }} border-2 border-white"></span>
    </span>
    <i id="adminAiFabIcon" class="fas fa-robot text-xl text-white transition-transform duration-200 group-hover:-rotate-6"></i>
</button>

<!-- Floating Chat Widget Window -->
<section id="adminAiWidget" aria-label="AI Operations Assistant"
    class="no-print hidden fixed bottom-24 right-6 z-[90] w-[400px] max-w-[calc(100vw-2rem)] h-[560px] max-h-[calc(100vh-7.5rem)] bg-white rounded-3xl shadow-[0_24px_60px_-12px_rgba(15,23,42,0.32)] border border-slate-200/90 flex flex-col overflow-hidden">

    <!-- Chat Header -->
    <div class="relative overflow-hidden px-4 py-3.5 text-white shrink-0"
         style="background-color: var(--app-accent, #2563eb);">
        <div class="relative z-10 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shadow border border-white/20 shrink-0">
                    <i class="fas fa-robot text-sm text-white"></i>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <h3 class="text-[13px] font-black tracking-tight text-white">AI Operations Assistant</h3>
                        <span class="px-1.5 py-0.5 rounded-full text-[8px] font-extrabold uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                            Safe
                        </span>
                    </div>
                    <p class="text-[10px] text-slate-300 font-medium flex items-center gap-1.5 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full {{ $geminiConfigured ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                        <span>{{ $geminiConfigured ? 'Online · Gemini Ready' : 'API Key Needed' }}</span>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <button type="button" id="adminAiToggle" title="Turn AI ON/OFF"
                    class="h-7 px-2 rounded-lg text-[10px] font-bold transition-colors cursor-pointer inline-flex items-center gap-1 {{ $aiEnabled ? 'bg-emerald-500/25 text-emerald-100' : 'bg-rose-500/30 text-rose-100' }}">
                    <span id="adminAiToggleDot" class="w-1.5 h-1.5 rounded-full {{ $aiEnabled ? 'bg-emerald-300' : 'bg-rose-300' }}"></span>
                    <span id="adminAiToggleLabel">{{ $aiEnabled ? 'ON' : 'OFF' }}</span>
                </button>
                <button type="button" id="adminAiClear" title="New Chat"
                    class="h-7 px-2 rounded-lg text-[10px] font-bold text-slate-300 hover:text-white hover:bg-white/10 transition-colors cursor-pointer inline-flex items-center gap-1">
                    <i class="fas fa-redo-alt text-[9px]"></i>
                    <span>New</span>
                </button>
                <button type="button" id="adminAiClose" title="Minimize"
                    class="w-7 h-7 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 transition-colors cursor-pointer flex items-center justify-center">
                    <i class="fas fa-minus text-xs"></i>
                </button>
            </div>
        </div>
    </div>

    @if(!$geminiConfigured)
        <div class="mx-3 mt-3 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 shrink-0 flex items-start gap-2">
            <i class="fas fa-key text-amber-600 mt-0.5 shrink-0"></i>
            <div>
                <span class="font-bold">Gemini API Key missing:</span> get a free key at <span class="font-semibold">aistudio.google.com</span> and set <code class="font-mono bg-amber-100 px-1 rounded">GEMINI_API_KEY</code> in <code class="font-mono bg-amber-100 px-1 rounded">.env</code>.
            </div>
        </div>
    @endif

    <!-- Quick Prompt Chips -->
    <div class="px-3 py-2 border-b border-slate-100 bg-slate-50/70 flex items-center gap-1.5 overflow-x-auto shrink-0">
        <button type="button" class="ai-quick-prompt shrink-0 px-2.5 py-1 rounded-full bg-white hover:bg-slate-100 border border-slate-200 text-[10.5px] font-bold text-slate-700 transition-colors cursor-pointer inline-flex items-center gap-1"
                data-prompt="Give me a quick dashboard & this month's sales summary.">
            <i class="fas fa-chart-line text-emerald-600 text-[9px]"></i> Sales
        </button>
        <button type="button" class="ai-quick-prompt shrink-0 px-2.5 py-1 rounded-full bg-white hover:bg-slate-100 border border-slate-200 text-[10.5px] font-bold text-slate-700 transition-colors cursor-pointer inline-flex items-center gap-1"
                data-prompt="Search inventory items that are currently In Stock.">
            <i class="fas fa-boxes text-blue-600 text-[9px]"></i> Stock
        </button>
        <button type="button" class="ai-quick-prompt shrink-0 px-2.5 py-1 rounded-full bg-white hover:bg-slate-100 border border-slate-200 text-[10.5px] font-bold text-slate-700 transition-colors cursor-pointer inline-flex items-center gap-1"
                data-prompt="Propose creating a new client named Acme Tech with email contact@acmetech.com.">
            <i class="fas fa-user-plus text-violet-600 text-[9px]"></i> Add Client
        </button>
        <button type="button" class="ai-quick-prompt shrink-0 px-2.5 py-1 rounded-full bg-white hover:bg-slate-100 border border-slate-200 text-[10.5px] font-bold text-slate-700 transition-colors cursor-pointer inline-flex items-center gap-1"
                data-prompt="Propose adding a paid company holiday for New Year's Day on 2027-01-01.">
            <i class="fas fa-calendar-check text-amber-600 text-[9px]"></i> Holiday
        </button>
    </div>

    <!-- Messages -->
    <div id="adminAiMessages" class="flex-1 overflow-y-auto p-3.5 space-y-3 bg-[#f8fafc] text-xs">
        <div class="flex items-start gap-2">
            <div class="w-6 h-6 rounded-lg text-white flex items-center justify-center shrink-0 mt-0.5"
                 style="background-color: var(--app-accent, #2563eb);">
                <i class="fas fa-robot text-[10px]"></i>
            </div>
            <div class="bg-white border border-slate-200/80 text-slate-700 rounded-2xl rounded-tl-sm px-3.5 py-2.5 max-w-[85%] leading-relaxed shadow-sm">
                Hello! I am your AI Operations Assistant. Ask me about sales, inventory, orders, or clients, or ask me to create or update records (every write requires your confirmation, and deletions are disabled).
            </div>
        </div>
    </div>

    <!-- Composer -->
    <form id="adminAiForm" class="p-3 border-t border-slate-200/80 bg-white shrink-0">
        <div class="flex items-end gap-2 bg-slate-50 border border-slate-200 rounded-2xl p-1 focus-within:bg-white focus-within:border-slate-400 transition-all">
            <textarea id="adminAiInput" rows="1" placeholder="Type a message..."
                class="flex-1 resize-none bg-transparent px-2.5 py-1.5 text-xs font-medium text-slate-800 placeholder:text-slate-400 outline-none max-h-24"></textarea>
            <button type="submit" id="adminAiSend"
                class="h-8 w-8 rounded-xl text-white text-xs flex items-center justify-center shrink-0 cursor-pointer transition-opacity hover:opacity-90"
                style="background-color: var(--app-accent, #2563eb);">
                <i class="fas fa-paper-plane text-[11px]"></i>
            </button>
        </div>
    </form>
</section>

<script>
(function () {
    const widget = document.getElementById('adminAiWidget');
    const trigger = document.getElementById('adminAiTrigger');
    const fabIcon = document.getElementById('adminAiFabIcon');
    const closeBtn = document.getElementById('adminAiClose');
    const clearBtn = document.getElementById('adminAiClear');
    const form = document.getElementById('adminAiForm');
    const input = document.getElementById('adminAiInput');
    const sendBtn = document.getElementById('adminAiSend');
    const box = document.getElementById('adminAiMessages');
    if (!widget || !trigger) return;

    const chatUrl = @json(route('admin.ai.chat'));
    const confirmUrl = @json(route('admin.ai.confirm'));
    const toggleUrl = @json(route('admin.ai.toggle'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const storageKey = 'it_admin_ai_history_u' + @json(auth()->id());
    const toggleBtn = document.getElementById('adminAiToggle');
    const toggleDot = document.getElementById('adminAiToggleDot');
    const toggleLabel = document.getElementById('adminAiToggleLabel');
    let aiEnabled = @json((bool) $aiEnabled);
    const history = [];
    const initialHtml = box.innerHTML;

    function applyWidgetAiState(enabled) {
        aiEnabled = !!enabled;
        if (input) {
            input.disabled = !aiEnabled;
            input.placeholder = aiEnabled ? 'Type a message...' : 'AI is turned OFF (click ON above)';
        }
        if (sendBtn) {
            sendBtn.disabled = !aiEnabled;
            sendBtn.classList.toggle('opacity-50', !aiEnabled);
        }
        document.querySelectorAll('.ai-quick-prompt').forEach(b => {
            b.disabled = !aiEnabled;
            b.classList.toggle('opacity-50', !aiEnabled);
        });
        if (toggleBtn && toggleDot && toggleLabel) {
            toggleBtn.className = 'h-7 px-2 rounded-lg text-[10px] font-bold transition-colors cursor-pointer inline-flex items-center gap-1 '
                + (aiEnabled ? 'bg-emerald-500/25 text-emerald-100' : 'bg-rose-500/30 text-rose-100');
            toggleDot.className = 'w-1.5 h-1.5 rounded-full ' + (aiEnabled ? 'bg-emerald-300' : 'bg-rose-300');
            toggleLabel.textContent = aiEnabled ? 'ON' : 'OFF';
        }
    }
    applyWidgetAiState(aiEnabled);

    toggleBtn?.addEventListener('click', async () => {
        const next = !aiEnabled;
        try {
            const res = await fetch(toggleUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ enabled: next }),
            });
            const data = await res.json();
            if (res.ok && data.success) applyWidgetAiState(data.enabled);
        } catch (e) {}
    });

    function esc(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    }

    function saveHistory() {
        try {
            localStorage.setItem(storageKey, JSON.stringify(history.slice(-30)));
        } catch (e) {}
    }

    function toggleWidget(forceOpen) {
        const isOpen = !widget.classList.contains('hidden');
        const nextOpen = typeof forceOpen === 'boolean' ? forceOpen : !isOpen;
        widget.classList.toggle('hidden', !nextOpen);
        if (fabIcon) {
            fabIcon.className = nextOpen
                ? 'fas fa-times text-lg text-white transition-transform duration-200'
                : 'fas fa-robot text-xl text-white transition-transform duration-200 group-hover:-rotate-6';
        }
        if (nextOpen) {
            setTimeout(() => { input?.focus(); box.scrollTop = box.scrollHeight; }, 60);
        }
    }

    trigger.addEventListener('click', () => toggleWidget());
    closeBtn?.addEventListener('click', () => toggleWidget(false));
    clearBtn?.addEventListener('click', () => {
        history.length = 0;
        try { localStorage.removeItem(storageKey); } catch (e) {}
        box.innerHTML = initialHtml;
    });

    document.querySelectorAll('.ai-quick-prompt').forEach(btn => {
        btn.addEventListener('click', () => {
            input.value = btn.dataset.prompt || '';
            form.dispatchEvent(new Event('submit'));
        });
    });

    function appendBubble(role, text, isThinking = false) {
        const wrap = document.createElement('div');
        if (role === 'user') {
            wrap.className = 'flex justify-end';
            wrap.innerHTML = `<div class="text-white rounded-2xl rounded-tr-sm px-3.5 py-2 max-w-[82%] whitespace-pre-wrap leading-relaxed shadow-sm" style="background-color: var(--app-accent, #2563eb);">${esc(text)}</div>`;
        } else {
            wrap.className = 'flex items-start gap-2';
            const content = isThinking
                ? `<span class="inline-flex items-center gap-1.5 text-slate-500 font-semibold"><i class="fas fa-circle-notch fa-spin" style="color: var(--app-accent, #2563eb);"></i> Thinking...</span>`
                : esc(text);
            wrap.innerHTML = `
                <div class="w-6 h-6 rounded-lg text-white flex items-center justify-center shrink-0 mt-0.5" style="background-color: var(--app-accent, #2563eb);">
                    <i class="fas fa-robot text-[10px]"></i>
                </div>
                <div class="ai-msg-body bg-white border border-slate-200/80 text-slate-800 rounded-2xl rounded-tl-sm px-3.5 py-2 max-w-[85%] whitespace-pre-wrap leading-relaxed shadow-sm">${content}</div>
            `;
        }
        box.appendChild(wrap);
        box.scrollTop = box.scrollHeight;
        return wrap.querySelector('.ai-msg-body') || wrap;
    }

    function appendPendingCard(action) {
        const wrap = document.createElement('div');
        wrap.className = 'pl-8';
        const card = document.createElement('div');
        card.className = 'bg-amber-50/90 border border-amber-200 rounded-2xl p-3 space-y-2 shadow-sm';
        const rows = Object.entries(action.fields || {})
            .filter(([, v]) => v !== '' && v !== null && v !== undefined)
            .map(([k, v]) => `<div class="flex justify-between gap-2 text-[10.5px] py-0.5"><span class="font-bold text-slate-500 uppercase">${esc(k)}</span><span class="font-semibold text-slate-900 text-right">${esc(v)}</span></div>`)
            .join('');

        card.innerHTML = `
            <div class="text-[11px] font-black text-amber-950 flex items-center gap-1.5">
                <i class="fas fa-shield-alt text-amber-600"></i>
                <span>Confirm: ${esc(action.title)}</span>
            </div>
            <div class="bg-white rounded-xl p-2 border border-amber-100 divide-y divide-slate-100">${rows}</div>
            <div class="flex items-center gap-2">
                <button type="button" class="ai-confirm-btn px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10.5px] font-bold cursor-pointer">Confirm &amp; Execute</button>
                <button type="button" class="ai-cancel-btn px-3 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-[10.5px] font-bold cursor-pointer">Cancel</button>
            </div>
        `;
        wrap.appendChild(card);

        const confirmBtn = card.querySelector('.ai-confirm-btn');
        const cancelBtn = card.querySelector('.ai-cancel-btn');

        cancelBtn.addEventListener('click', () => {
            card.className = 'bg-slate-100 border border-slate-200 rounded-2xl p-2.5 text-[11px] font-bold text-slate-500';
            card.textContent = 'Action cancelled.';
        });

        confirmBtn.addEventListener('click', async () => {
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Executing...';
            try {
                const res = await fetch(confirmUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ action_token: action.token }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Execution failed');
                card.className = 'bg-emerald-50 border border-emerald-200 rounded-2xl p-2.5 text-[11px] font-bold text-emerald-800';
                card.textContent = data.message;
            } catch (err) {
                card.className = 'bg-rose-50 border border-rose-200 rounded-2xl p-2.5 text-[11px] font-bold text-rose-700';
                card.textContent = err.message;
            }
            box.scrollTop = box.scrollHeight;
        });

        box.appendChild(wrap);
        box.scrollTop = box.scrollHeight;
    }

    input?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.dispatchEvent(new Event('submit'));
        }
    });

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const msg = (input.value || '').trim();
        if (!msg) return;

        input.value = '';
        appendBubble('user', msg);
        const thinkingBody = appendBubble('model', '', true);
        sendBtn.disabled = true;

        try {
            const res = await fetch(chatUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ message: msg, history: history.slice(-10) }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || `Error (${res.status})`);

            thinkingBody.textContent = data.reply;
            history.push({ role: 'user', text: msg }, { role: 'model', text: data.reply });
            saveHistory();

            if (data.pending_action) {
                appendPendingCard(data.pending_action);
            }
        } catch (err) {
            thinkingBody.className = 'ai-msg-body bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl rounded-tl-sm px-3 py-2 max-w-[85%] text-[11px] font-semibold';
            thinkingBody.textContent = err.message;
        } finally {
            sendBtn.disabled = false;
            box.scrollTop = box.scrollHeight;
        }
    });
    try {
        const saved = JSON.parse(localStorage.getItem(storageKey) || '[]');
        if (Array.isArray(saved)) {
            saved.forEach(item => {
                if (item && (item.role === 'user' || item.role === 'model') && item.text) {
                    history.push({ role: item.role, text: item.text });
                    appendBubble(item.role, item.text);
                }
            });
        }
    } catch (e) {}
})();
</script>
