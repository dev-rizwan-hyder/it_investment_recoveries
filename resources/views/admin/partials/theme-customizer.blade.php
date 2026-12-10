<!-- Right-Side Theme Customizer Drawer -->
<div id="theme-customizer-overlay"
    class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-[115] transition-opacity"
    onclick="window.adminThemeCustomizer?.close()"></div>

<aside id="theme-customizer-drawer"
    class="fixed inset-y-0 right-0 w-80 max-w-[92vw] bg-white border-l border-slate-200 shadow-2xl z-[120] transform translate-x-full transition-transform duration-300 ease-in-out flex flex-col">

    <!-- Drawer Header -->
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70 shrink-0">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-slate-900 text-white flex items-center justify-center shadow-sm">
                <i class="fas fa-palette text-xs"></i>
            </div>
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 leading-tight">Theme Studio</h2>
                <p class="text-[11px] text-slate-500 font-medium">Customize software & sidebar colors</p>
            </div>
        </div>
        <button type="button" onclick="window.adminThemeCustomizer?.close()"
            class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-500 hover:text-slate-900 hover:bg-slate-100 flex items-center justify-center transition-colors">
            <i class="fas fa-times text-xs"></i>
        </button>
    </div>

    <!-- Drawer Body -->
    <div class="flex-1 overflow-y-auto p-5 space-y-6">

        <!-- 1. Software Primary Accent Color -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">1. Software Accent Color</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Buttons, active states, links & badges</p>
                </div>
                <span id="tc-accent-hex-label" class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700">#2563EB</span>
            </div>

            <div class="grid grid-cols-4 gap-2">
                @php
                    $accentPresets = [
                        ['name' => 'Ocean', 'hex' => '#2563eb'],
                        ['name' => 'Indigo', 'hex' => '#4f46e5'],
                        ['name' => 'Emerald', 'hex' => '#059669'],
                        ['name' => 'Teal', 'hex' => '#0d9488'],
                        ['name' => 'Violet', 'hex' => '#7c3aed'],
                        ['name' => 'Amber', 'hex' => '#d97706'],
                        ['name' => 'Rose', 'hex' => '#e11d48'],
                        ['name' => 'Slate', 'hex' => '#0f172a'],
                    ];
                @endphp
                @foreach($accentPresets as $preset)
                    <button type="button"
                        onclick="window.adminThemeCustomizer?.setAccent('{{ $preset['hex'] }}')"
                        data-tc-accent="{{ $preset['hex'] }}"
                        class="tc-accent-swatch group flex flex-col items-center gap-1 p-2 rounded-xl border border-slate-200 hover:border-slate-400 transition-all">
                        <span class="w-7 h-7 rounded-lg shadow-sm ring-1 ring-black/10" style="background-color: {{ $preset['hex'] }};"></span>
                        <span class="text-[10px] font-bold text-slate-600">{{ $preset['name'] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                <label for="tc-accent-picker" class="text-xs font-bold text-slate-700">Custom Accent Color</label>
                <input id="tc-accent-picker" type="color" value="#2563eb"
                    oninput="window.adminThemeCustomizer?.setAccent(this.value)"
                    class="w-10 h-7 rounded-lg border border-slate-300 cursor-pointer bg-white p-0.5">
            </div>
        </div>

        <div class="h-px bg-slate-100"></div>

        <!-- 2. Sidebar Color / Mode -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">2. Sidebar Color Theme</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Auto-adjusts text contrast for readability</p>
                </div>
                <span id="tc-sidebar-hex-label" class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700">#FFFFFF</span>
            </div>

            <div class="grid grid-cols-2 gap-2">
                @php
                    $sidebarPresets = [
                        ['name' => 'Pure White', 'hex' => '#ffffff', 'previewText' => 'Light'],
                        ['name' => 'Soft Slate', 'hex' => '#f1f5f9', 'previewText' => 'Soft'],
                        ['name' => 'Midnight Navy', 'hex' => '#0f172a', 'previewText' => 'Dark'],
                        ['name' => 'Carbon Black', 'hex' => '#18181b', 'previewText' => 'Dark'],
                        ['name' => 'Royal Indigo', 'hex' => '#1e1b4b', 'previewText' => 'Rich'],
                        ['name' => 'Deep Forest', 'hex' => '#064e3b', 'previewText' => 'Rich'],
                    ];
                @endphp
                @foreach($sidebarPresets as $sp)
                    <button type="button"
                        onclick="window.adminThemeCustomizer?.setSidebar('{{ $sp['hex'] }}')"
                        data-tc-sidebar="{{ $sp['hex'] }}"
                        class="tc-sidebar-swatch flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:border-slate-400 transition-all text-left">
                        <span class="w-7 h-7 rounded-lg border border-slate-300/70 shadow-sm shrink-0" style="background-color: {{ $sp['hex'] }};"></span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold text-slate-800 truncate">{{ $sp['name'] }}</p>
                            <p class="text-[9.5px] font-semibold text-slate-400 uppercase">{{ $sp['previewText'] }}</p>
                        </div>
                    </button>
                @endforeach
            </div>

            <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                <label for="tc-sidebar-picker" class="text-xs font-bold text-slate-700">Custom Sidebar Color</label>
                <input id="tc-sidebar-picker" type="color" value="#ffffff"
                    oninput="window.adminThemeCustomizer?.setSidebar(this.value)"
                    class="w-10 h-7 rounded-lg border border-slate-300 cursor-pointer bg-white p-0.5">
            </div>
        </div>

        <!-- Live Mini Preview -->
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Active Theme Summary</p>
            <div class="flex items-center gap-2">
                <span id="tc-preview-badge" class="px-3 py-1 rounded-lg text-white text-xs font-bold shadow-sm" style="background-color: var(--app-accent, #2563eb);">
                    Primary Action
                </span>
                <span id="tc-sidebar-mode-pill" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-700">
                    Sidebar: Light
                </span>
            </div>
        </div>
    </div>

    <!-- Drawer Footer -->
    <div class="p-4 border-t border-slate-100 bg-slate-50/80 flex items-center justify-between gap-2 shrink-0">
        <button type="button" onclick="window.adminThemeCustomizer?.reset()"
            class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold transition-colors">
            <i class="fas fa-undo mr-1"></i> Reset Default
        </button>
        <button type="button" onclick="window.adminThemeCustomizer?.close()"
            class="px-4 py-2 rounded-xl text-white text-xs font-bold shadow-sm transition-colors"
            style="background-color: var(--app-accent, #2563eb);">
            Done
        </button>
    </div>
</aside>

<script>
    (function () {
        const STORAGE_KEY = 'it_admin_theme_v1';
        const DEFAULTS = { accent: '#2563eb', sidebar: '#ffffff' };

        function readConfig() {
            try {
                const raw = localStorage.getItem(STORAGE_KEY);
                if (!raw) return { ...DEFAULTS };
                const parsed = JSON.parse(raw);
                return {
                    accent: /^#[0-9a-fA-F]{6}$/.test(parsed.accent || '') ? parsed.accent : DEFAULTS.accent,
                    sidebar: /^#[0-9a-fA-F]{6}$/.test(parsed.sidebar || '') ? parsed.sidebar : DEFAULTS.sidebar,
                };
            } catch (e) {
                return { ...DEFAULTS };
            }
        }

        function saveConfig(cfg) {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(cfg));
            } catch (e) {}
        }

        function syncUI(cfg) {
            const accentHex = cfg.accent.toUpperCase();
            const sidebarHex = cfg.sidebar.toUpperCase();

            const accentLabel = document.getElementById('tc-accent-hex-label');
            const sidebarLabel = document.getElementById('tc-sidebar-hex-label');
            const accentPicker = document.getElementById('tc-accent-picker');
            const sidebarPicker = document.getElementById('tc-sidebar-picker');
            const modePill = document.getElementById('tc-sidebar-mode-pill');

            if (accentLabel) accentLabel.textContent = accentHex;
            if (sidebarLabel) sidebarLabel.textContent = sidebarHex;
            if (accentPicker) accentPicker.value = cfg.accent;
            if (sidebarPicker) sidebarPicker.value = cfg.sidebar;

            const isDark = window.__isHexColorDark ? window.__isHexColorDark(cfg.sidebar) : false;
            if (modePill) modePill.textContent = isDark ? 'Sidebar: Dark Mode' : 'Sidebar: Light Mode';

            document.querySelectorAll('.tc-accent-swatch').forEach(el => {
                const active = (el.dataset.tcAccent || '').toLowerCase() === cfg.accent.toLowerCase();
                el.classList.toggle('ring-2', active);
                el.classList.toggle('ring-blue-500', active);
                el.classList.toggle('bg-blue-50/40', active);
            });

            document.querySelectorAll('.tc-sidebar-swatch').forEach(el => {
                const active = (el.dataset.tcSidebar || '').toLowerCase() === cfg.sidebar.toLowerCase();
                el.classList.toggle('ring-2', active);
                el.classList.toggle('ring-blue-500', active);
                el.classList.toggle('bg-blue-50/40', active);
            });
        }

        window.adminThemeCustomizer = {
            open() {
                document.getElementById('theme-customizer-overlay')?.classList.remove('hidden');
                document.getElementById('theme-customizer-drawer')?.classList.remove('translate-x-full');
                syncUI(readConfig());
            },
            close() {
                document.getElementById('theme-customizer-overlay')?.classList.add('hidden');
                document.getElementById('theme-customizer-drawer')?.classList.add('translate-x-full');
            },
            setAccent(hex) {
                if (!/^#[0-9a-fA-F]{6}$/.test(hex)) return;
                const cfg = readConfig();
                cfg.accent = hex;
                saveConfig(cfg);
                if (window.__applyAdminTheme) window.__applyAdminTheme(cfg);
                syncUI(cfg);
            },
            setSidebar(hex) {
                if (!/^#[0-9a-fA-F]{6}$/.test(hex)) return;
                const cfg = readConfig();
                cfg.sidebar = hex;
                saveConfig(cfg);
                if (window.__applyAdminTheme) window.__applyAdminTheme(cfg);
                syncUI(cfg);
            },
            reset() {
                const cfg = { ...DEFAULTS };
                saveConfig(cfg);
                if (window.__applyAdminTheme) window.__applyAdminTheme(cfg);
                syncUI(cfg);
            }
        };

        document.addEventListener('DOMContentLoaded', () => syncUI(readConfig()));
    })();
</script>
