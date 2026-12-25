@extends('layouts.admin')

@section('content')
@php
    $geminiConfigured = !empty(config('services.gemini.api_key'));
    $aiEnabled = $aiEnabled ?? app(\App\Services\Ai\AdminAiAssistantService::class)->isEnabled();
@endphp
<div class="max-w-[1400px] mx-auto">
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col lg:flex-row h-[calc(100vh-11rem)] min-h-[560px]">
        <!-- Left Capabilities & Quick Prompts Panel -->
        <aside class="w-full lg:w-72 border-b lg:border-b-0 lg:border-r border-slate-200/80 bg-slate-50/70 p-4 flex flex-col gap-4 shrink-0 overflow-y-auto">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl text-white flex items-center justify-center shadow-sm"
                         style="background-color: var(--app-accent, #2563eb);">
                        <i class="fas fa-robot text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-black text-slate-900">AI Assistant</h2>
                        <p class="text-[11px] font-semibold {{ $geminiConfigured ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $geminiConfigured ? 'Gemini Connected' : 'API Key Required' }}
                        </p>
                    </div>
                </div>
                <button type="button" id="aiPageClear"
                    class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-bold text-slate-600 cursor-pointer">
                    New Chat
                </button>
            </div>

            @if(!$geminiConfigured)
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 space-y-1">
                    <p class="font-bold"><i class="fas fa-key mr-1"></i> Setup Required</p>
                    <p>Add <code class="font-mono bg-amber-100 px-1 rounded">GEMINI_API_KEY</code> from <span class="font-semibold">aistudio.google.com</span> in <code class="font-mono bg-amber-100 px-1 rounded">.env</code>.</p>
                </div>
            @endif

            <div class="space-y-1.5">
                <p class="text-[10px] font-black uppercase tracking-wider text-slate-400 px-1">Quick Prompts</p>
                <button type="button" class="ai-page-prompt w-full text-left px-3 py-2 rounded-xl bg-white hover:bg-blue-50/60 border border-slate-200/80 text-xs font-semibold text-slate-700 transition-colors cursor-pointer flex items-center gap-2"
                        data-prompt="Give me a quick dashboard & this month's sales summary.">
                    <i class="fas fa-chart-line text-emerald-600 text-xs w-4"></i>
                    <span>Monthly Sales Summary</span>
                </button>
                <button type="button" class="ai-page-prompt w-full text-left px-3 py-2 rounded-xl bg-white hover:bg-blue-50/60 border border-slate-200/80 text-xs font-semibold text-slate-700 transition-colors cursor-pointer flex items-center gap-2"
                        data-prompt="Search inventory items that are currently In Stock.">
                    <i class="fas fa-boxes text-blue-600 text-xs w-4"></i>
                    <span>Check In-Stock Inventory</span>
                </button>
                <button type="button" class="ai-page-prompt w-full text-left px-3 py-2 rounded-xl bg-white hover:bg-blue-50/60 border border-slate-200/80 text-xs font-semibold text-slate-700 transition-colors cursor-pointer flex items-center gap-2"
                        data-prompt="Search recent store orders.">
                    <i class="fas fa-shopping-bag text-purple-600 text-xs w-4"></i>
                    <span>Recent Store Orders</span>
                </button>
                <button type="button" class="ai-page-prompt w-full text-left px-3 py-2 rounded-xl bg-white hover:bg-blue-50/60 border border-slate-200/80 text-xs font-semibold text-slate-700 transition-colors cursor-pointer flex items-center gap-2"
                        data-prompt="Propose creating a new client named Acme Tech with email contact@acmetech.com.">
                    <i class="fas fa-user-plus text-indigo-600 text-xs w-4"></i>
                    <span>Create New Client</span>
                </button>
                <button type="button" class="ai-page-prompt w-full text-left px-3 py-2 rounded-xl bg-white hover:bg-blue-50/60 border border-slate-200/80 text-xs font-semibold text-slate-700 transition-colors cursor-pointer flex items-center gap-2"
                        data-prompt="Propose adding a paid company holiday for New Year's Day on 2027-01-01.">
                    <i class="fas fa-calendar-check text-amber-600 text-xs w-4"></i>
                    <span>Add Company Holiday</span>
                </button>
            </div>

            <div class="mt-auto p-3 rounded-xl bg-white border border-slate-200/80 text-[11px] text-slate-500 space-y-1">
                <p class="font-bold text-slate-700"><i class="fas fa-shield-alt text-emerald-600 mr-1"></i> Security Guardrails</p>
                <p>Read queries run immediately. Create/update actions require your confirmation click. Deletions &amp; raw SQL are disabled.</p>
            </div>
        </aside>

        <!-- Main Chat Workspace -->
        <div class="flex-1 flex flex-col min-w-0 bg-white">
            <div class="px-6 py-3.5 border-b border-slate-100 flex items-center justify-between shrink-0">
                <div>
                    <h1 class="text-base font-black text-slate-900">AI Operations Workspace</h1>
                    <p class="text-xs text-slate-400 font-medium">Ask questions or instruct the assistant to prepare entries and updates</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="aiPageToggleBtn" data-enabled="{{ $aiEnabled ? '1' : '0' }}"
                        class="px-3 py-1 rounded-full text-[11px] font-bold border cursor-pointer transition-colors inline-flex items-center gap-1.5 {{ $aiEnabled ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' }}">
                        <span class="w-2 h-2 rounded-full {{ $aiEnabled ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                        <span id="aiPageToggleLabel">{{ $aiEnabled ? 'AI ON' : 'AI OFF' }}</span>
                    </button>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold">
                        Safe Mode Active
                    </span>
                </div>
            </div>

            <div id="aiPageMessages" class="flex-1 overflow-y-auto p-6 space-y-4 bg-[#f8fafc] text-sm">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-xl text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm"
                         style="background-color: var(--app-accent, #2563eb);">
                        <i class="fas fa-robot text-xs"></i>
                    </div>
                    <div class="bg-white border border-slate-200/80 text-slate-700 rounded-2xl rounded-tl-sm px-4 py-3 max-w-2xl leading-relaxed shadow-sm text-xs md:text-sm">
                        Hello! I am your AI Operations Assistant. You can ask me about sales, inventory, orders, or clients, or ask me to create or update records. Every write action shows a confirmation preview before saving, and deletions are disabled.
                    </div>
                </div>
            </div>

            <form id="aiPageForm" class="p-4 border-t border-slate-200/80 bg-white shrink-0">
                <div class="flex items-end gap-2 bg-slate-50 border border-slate-200 rounded-2xl p-2 focus-within:bg-white focus-within:border-slate-400 transition-all">
                    <textarea id="aiPageInput" rows="1" placeholder="Ask anything or request an entry / update..."
                        class="flex-1 resize-none bg-transparent px-3 py-2 text-sm font-medium text-slate-800 placeholder:text-slate-400 outline-none max-h-32"></textarea>
                    <button type="submit" id="aiPageSend"
                        class="h-10 px-5 rounded-xl text-white text-xs font-bold inline-flex items-center gap-2 shrink-0 cursor-pointer transition-all hover:opacity-90 shadow-sm"
                        style="background-color: var(--app-accent, #2563eb);">
                        <span>Send</span>
                        <i class="fas fa-paper-plane text-[11px]"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const form = document.getElementById('aiPageForm');
    const input = document.getElementById('aiPageInput');
    const sendBtn = document.getElementById('aiPageSend');
    const box = document.getElementById('aiPageMessages');
    const clearBtn = document.getElementById('aiPageClear');
    if (!form || !box) return;

    const chatUrl = @json(route('admin.ai.chat'));
    const confirmUrl = @json(route('admin.ai.confirm'));
    const toggleUrl = @json(route('admin.ai.toggle'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const storageKey = 'it_admin_ai_history_u' + @json(auth()->id());
    const toggleBtn = document.getElementById('aiPageToggleBtn');
    const toggleLabel = document.getElementById('aiPageToggleLabel');
    let aiEnabled = @json((bool) $aiEnabled);
    const history = [];
    const initialHtml = box.innerHTML;

    function applyAiEnabledUi(enabled) {
        aiEnabled = !!enabled;
        if (input) {
            input.disabled = !aiEnabled;
            input.placeholder = aiEnabled ? 'Ask anything or request an entry / update...' : 'AI Assistant is turned OFF. Switch AI ON above to chat.';
        }
        if (sendBtn) {
            sendBtn.disabled = !aiEnabled;
            sendBtn.classList.toggle('opacity-50', !aiEnabled);
        }
        document.querySelectorAll('.ai-page-prompt').forEach(b => {
            b.disabled = !aiEnabled;
            b.classList.toggle('opacity-50', !aiEnabled);
        });
        if (toggleBtn && toggleLabel) {
            toggleBtn.dataset.enabled = aiEnabled ? '1' : '0';
            toggleBtn.className = 'px-3 py-1 rounded-full text-[11px] font-bold border cursor-pointer transition-colors inline-flex items-center gap-1.5 '
                + (aiEnabled ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700');
            const dot = toggleBtn.querySelector('span');
            if (dot) dot.className = 'w-2 h-2 rounded-full ' + (aiEnabled ? 'bg-emerald-500' : 'bg-rose-500');
            toggleLabel.textContent = aiEnabled ? 'AI ON' : 'AI OFF';
        }
    }
    applyAiEnabledUi(aiEnabled);

    toggleBtn?.addEventListener('click', async () => {
        const next = !aiEnabled;
        try {
            const res = await fetch(toggleUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ enabled: next }),
            });
            const data = await res.json();
            if (res.ok && data.success) applyAiEnabledUi(data.enabled);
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

    clearBtn?.addEventListener('click', () => {
        history.length = 0;
        try { localStorage.removeItem(storageKey); } catch (e) {}
        box.innerHTML = initialHtml;
    });

    document.querySelectorAll('.ai-page-prompt').forEach(btn => {
        btn.addEventListener('click', () => {
            input.value = btn.dataset.prompt || '';
            form.dispatchEvent(new Event('submit'));
        });
    });

    function appendBubble(role, text, isThinking = false) {
        const wrap = document.createElement('div');
        if (role === 'user') {
            wrap.className = 'flex justify-end';
            wrap.innerHTML = `<div class="text-white rounded-2xl rounded-tr-sm px-4 py-2.5 max-w-xl whitespace-pre-wrap leading-relaxed shadow-sm text-xs md:text-sm" style="background-color: var(--app-accent, #2563eb);">${esc(text)}</div>`;
        } else {
            wrap.className = 'flex items-start gap-3';
            const content = isThinking
                ? `<span class="inline-flex items-center gap-2 text-slate-500 font-semibold"><i class="fas fa-circle-notch fa-spin" style="color: var(--app-accent, #2563eb);"></i> Thinking...</span>`
                : esc(text);
            wrap.innerHTML = `
                <div class="w-8 h-8 rounded-xl text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm" style="background-color: var(--app-accent, #2563eb);">
                    <i class="fas fa-robot text-xs"></i>
                </div>
                <div class="ai-msg-body bg-white border border-slate-200/80 text-slate-800 rounded-2xl rounded-tl-sm px-4 py-3 max-w-2xl whitespace-pre-wrap leading-relaxed shadow-sm text-xs md:text-sm">${content}</div>
            `;
        }
        box.appendChild(wrap);
        box.scrollTop = box.scrollHeight;
        return wrap.querySelector('.ai-msg-body') || wrap;
    }

    function appendPendingCard(action) {
        const wrap = document.createElement('div');
        wrap.className = 'pl-11 max-w-xl';
        const card = document.createElement('div');
        card.className = 'bg-amber-50/90 border border-amber-200 rounded-2xl p-4 space-y-2.5 shadow-sm';
        const rows = Object.entries(action.fields || {})
            .filter(([, v]) => v !== '' && v !== null && v !== undefined)
            .map(([k, v]) => `<div class="flex justify-between gap-2 text-xs py-1"><span class="font-bold text-slate-500 uppercase">${esc(k)}</span><span class="font-semibold text-slate-900 text-right">${esc(v)}</span></div>`)
            .join('');

        card.innerHTML = `
            <div class="text-xs font-black text-amber-950 flex items-center gap-1.5">
                <i class="fas fa-shield-alt text-amber-600"></i>
                <span>Confirm Action: ${esc(action.title)}</span>
            </div>
            <div class="bg-white rounded-xl p-3 border border-amber-100 divide-y divide-slate-100">${rows}</div>
            <div class="flex items-center gap-2">
                <button type="button" class="ai-confirm-btn px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">Confirm &amp; Execute</button>
                <button type="button" class="ai-cancel-btn px-4 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">Cancel</button>
            </div>
        `;
        wrap.appendChild(card);

        card.querySelector('.ai-cancel-btn').addEventListener('click', () => {
            card.className = 'bg-slate-100 border border-slate-200 rounded-2xl p-3 text-xs font-bold text-slate-500';
            card.textContent = 'Action cancelled.';
        });

        const confirmBtn = card.querySelector('.ai-confirm-btn');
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
                card.className = 'bg-emerald-50 border border-emerald-200 rounded-2xl p-3 text-xs font-bold text-emerald-800';
                card.textContent = data.message;
            } catch (err) {
                card.className = 'bg-rose-50 border border-rose-200 rounded-2xl p-3 text-xs font-bold text-rose-700';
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

    form.addEventListener('submit', async (e) => {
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
            thinkingBody.className = 'ai-msg-body bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl rounded-tl-sm px-4 py-3 max-w-2xl text-xs font-semibold';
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
@endsection
