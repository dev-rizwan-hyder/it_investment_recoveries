@php
    $routeName = request()->route()?->getName() ?? '';
    $pageMeta = match (true) {
        str_starts_with($routeName, 'admin.dashboard') => ['Overview', 'Dashboard', 'fa-th-large'],
        str_starts_with($routeName, 'admin.recycling') => ['Intake & Logistics', 'Receiving Intake', 'fa-recycle'],
        str_starts_with($routeName, 'admin.processing-intake') => ['Intake & Logistics', 'Processing Intake', 'fa-microchip'],
        str_starts_with($routeName, 'admin.items-lot') => ['Intake & Logistics', 'Items / Lot Intake', 'fa-boxes'],
        str_starts_with($routeName, 'admin.ebay-products') => ['Operations', 'Refurb / E-commerce', 'fa-box-open'],
        str_starts_with($routeName, 'admin.data-destruction-entries') => ['Operations', 'NIST / Data Destruction', 'fa-eraser'],
        str_starts_with($routeName, 'admin.it-assets-entries') => ['Operations', 'IT Assets', 'fa-desktop'],
        str_starts_with($routeName, 'admin.repair-intake') => ['Operations', 'Repair Intake', 'fa-wrench'],
        str_starts_with($routeName, 'admin.universal-waste-entries') => ['Operations', 'Universal Waste', 'fa-dumpster'],
        str_starts_with($routeName, 'admin.consignment-entries') => ['Operations', 'Consignment', 'fa-handshake'],
        str_starts_with($routeName, 'admin.shipment-intake') => ['Intake & Logistics', 'Shipment Intake', 'fa-shipping-fast'],
        str_starts_with($routeName, 'admin.downstream-vendor') => ['Intake & Logistics', 'Downstream Vendor', 'fa-truck'],
        str_starts_with($routeName, 'admin.inventory') => ['Inventory & Sales', 'Inventory Management', 'fa-warehouse'],
        str_starts_with($routeName, 'admin.categories') => ['Inventory & Sales', 'Categories', 'fa-sitemap'],
        str_starts_with($routeName, 'admin.sales.invoices') => ['Inventory & Sales', 'Sales Invoices', 'fa-file-invoice-dollar'],
        str_starts_with($routeName, 'admin.orders') => ['Inventory & Sales', 'Orders', 'fa-shopping-cart'],
        str_starts_with($routeName, 'admin.clients') => ['Inventory & Sales', 'Clients', 'fa-users'],
        str_starts_with($routeName, 'admin.report') => ['Inventory & Sales', 'Reports', 'fa-chart-bar'],
        str_starts_with($routeName, 'admin.payrolls') => ['HR Management', 'Payroll & Salary Slips', 'fa-money-check-alt'],
        str_starts_with($routeName, 'admin.employees'),
        str_starts_with($routeName, 'admin.attendance'),
        str_starts_with($routeName, 'admin.departments') => ['HR & System', 'HR Management', 'fa-user-shield'],
        str_starts_with($routeName, 'admin.policies') => ['HR & System', 'Policies & Procedures', 'fa-file-contract'],
        str_starts_with($routeName, 'admin.time-tracking') => ['HR & System', 'Time Tracking', 'fa-clock'],
        str_starts_with($routeName, 'admin.expenses') => ['HR & System', 'Expenses', 'fa-wallet'],
        str_starts_with($routeName, 'admin.trash') => ['HR & System', 'Trash Bin', 'fa-trash-alt'],
        str_starts_with($routeName, 'admin.settings') => ['HR & System', 'System Settings', 'fa-cog'],
        default => ['Workspace', 'Admin Panel', 'fa-layer-group'],
    };
    [$sectionLabel, $pageTitle, $pageIcon] = $pageMeta;
@endphp

<header
    class="h-16 bg-white/90 backdrop-blur-xl border-b border-slate-200/80 flex items-center justify-between px-4 md:px-8 sticky top-0 z-40 shadow-sm">

    <!-- Left: Sidebar Toggle + Breadcrumb & Page Title -->
    <div class="flex items-center gap-3 min-w-0">
        <button type="button" id="desktop-sidebar-toggle"
            title="Toggle Sidebar"
            aria-label="Toggle Sidebar"
            class="h-9 w-9 rounded-xl border border-slate-200 bg-slate-50 hover:bg-blue-600 hover:border-blue-600 text-slate-600 hover:text-white flex items-center justify-center transition-all shadow-2xs shrink-0 cursor-pointer">
            <i id="desktop-sidebar-toggle-icon" class="fas fa-bars-staggered text-sm"></i>
        </button>
        <div class="hidden sm:flex w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white items-center justify-center shadow-sm shrink-0">
            <i class="fas {{ $pageIcon }} text-sm"></i>
        </div>
        <div class="min-w-0">
            <div class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 leading-none mb-1">
                <span>Admin</span>
                <i class="fas fa-chevron-right text-[8px] text-slate-300"></i>
                <span class="text-blue-600">{{ $sectionLabel }}</span>
            </div>
            <div class="flex items-center gap-2.5 min-w-0">
                <h1 class="text-slate-900 text-sm md:text-base font-extrabold tracking-tight leading-none truncate">
                    {{ $pageTitle }}
                </h1>
                <span class="hidden md:inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Live
                </span>
            </div>
        </div>
    </div>

    <!-- Center: Global Search Everything -->
    <div id="adminGlobalSearchRoot" class="relative hidden md:block w-52 lg:w-64 xl:w-80 shrink min-w-0 mx-2 lg:mx-4"
         data-search-url="{{ route('admin.global-search') }}">
        <div class="relative flex items-center">
            <i class="fas fa-search absolute left-3.5 text-slate-400 text-xs pointer-events-none"></i>
            <input type="text" id="adminGlobalSearchInput" autocomplete="off"
                placeholder="Search modules, orders, inventory, clients, invoices..."
                class="w-full h-9 pl-9 pr-16 rounded-xl border border-slate-200 bg-slate-50/90 text-xs font-semibold text-slate-800 placeholder:text-slate-400 outline-none transition-all focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15">
            <button type="button" id="adminGlobalSearchClear"
                class="hidden absolute right-11 text-slate-400 hover:text-slate-700 text-xs px-1 cursor-pointer" aria-label="Clear search">
                <i class="fas fa-times"></i>
            </button>
            <kbd class="hidden lg:inline-flex items-center px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-400 absolute right-2.5 pointer-events-none">Ctrl K</kbd>
        </div>

        <div id="adminGlobalSearchPanel"
            class="hidden absolute left-0 right-0 top-full mt-2 rounded-2xl border border-slate-200 bg-white shadow-2xl z-[80] overflow-hidden">
            <div id="adminGlobalSearchBody" class="max-h-[420px] overflow-y-auto divide-y divide-slate-100"></div>
        </div>
    </div>

    <!-- Right: Mobile Search + Quick Shortcuts + Live Date/Time + User Dropdown -->
    <div class="flex items-center gap-2 md:gap-3 shrink-0">
        <!-- Mobile Global Search Trigger -->
        <button type="button" id="adminMobileSearchTrigger"
            title="Global Search"
            class="md:hidden h-9 w-9 rounded-xl bg-slate-100 hover:bg-blue-600 text-slate-600 hover:text-white flex items-center justify-center transition-colors cursor-pointer">
            <i class="fas fa-search text-xs"></i>
        </button>
        <!-- Quick Action Pills (Desktop) -->
        <div class="hidden xl:flex items-center gap-1.5">
            <a href="{{ route('admin.items-lot.intake') }}"
               class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-xs font-semibold transition-colors inline-flex items-center gap-1.5">
                <i class="fas fa-plus-circle text-[11px] text-blue-600"></i> New Intake
            </a>
            <a href="{{ route('admin.inventory.index') }}"
               class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-xs font-semibold transition-colors inline-flex items-center gap-1.5">
                <i class="fas fa-warehouse text-[11px] text-slate-500"></i> Inventory
            </a>
        </div>

        <!-- Live Date & Time Widget -->
        <div class="hidden md:flex items-center gap-2.5 px-3 py-1.5 rounded-xl text-white shadow-sm"
             style="background-color: var(--app-accent, #2563eb);">
            <div class="flex items-center gap-1.5 text-[11.5px] font-semibold text-white/90">
                <i class="far fa-calendar-alt text-white/80 text-[11px]"></i>
                <span id="navbar-live-date">{{ now()->format('D, M d, Y') }}</span>
            </div>
            <span class="h-3.5 w-px bg-white/25"></span>
            <div class="flex items-center gap-1.5 text-[11.5px] font-bold text-white tabular-nums">
                <i class="far fa-clock text-white/90 text-[11px]"></i>
                <span id="navbar-live-time">{{ now()->format('h:i:s A') }}</span>
            </div>
        </div>

        <!-- Navigation Layout Switch (Left Sidebar vs Top Header Nav) -->
        <button type="button" id="nav-layout-switch" title="Switch between Left Sidebar and Top Header Navigation"
            class="hidden lg:inline-flex h-9 px-2.5 lg:px-3 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200/80 text-slate-700 text-xs font-bold items-center gap-1.5 transition-colors cursor-pointer">
            <i id="nav-layout-switch-icon" class="fas fa-window-maximize text-xs" style="color: var(--app-accent, #2563eb);"></i>
            <span id="nav-layout-switch-label" class="hidden xl:inline">Top Nav</span>
        </button>

        <!-- Theme Customizer Trigger -->
        <button type="button" onclick="window.adminThemeCustomizer?.open()" title="Customize Theme & Sidebar Colors"
            class="h-9 px-2.5 lg:px-3 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200/80 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5 transition-colors">
            <i class="fas fa-palette text-xs" style="color: var(--app-accent, #2563eb);"></i>
            <span class="hidden lg:inline">Theme</span>
        </button>

        <!-- User Profile Dropdown -->
        <div x-data="{ userMenuOpen: false }" class="relative">
            <button type="button" @click="userMenuOpen = !userMenuOpen" @click.away="userMenuOpen = false"
                class="flex items-center gap-2.5 pl-1.5 pr-2.5 py-1 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 transition-colors">
                <div class="relative shrink-0">
                    <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()?->name ?? 'User') }}&background=1d4ed8&color=fff&bold=true"
                        class="w-8 h-8 rounded-lg object-cover shadow-sm" alt="User">
                    <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 bg-emerald-500 border-2 border-white rounded-full"></span>
                </div>
                <div class="hidden xs:flex flex-col text-left overflow-hidden max-w-[130px] md:max-w-[170px]">
                    <span class="text-slate-900 text-xs font-bold leading-tight truncate">
                        {{ Auth::user()?->name ?? 'User' }}
                    </span>
                    <span class="text-slate-500 text-[10px] font-medium leading-tight truncate">
                        {{ Auth::user()?->role ?? 'ADMIN' }}
                    </span>
                </div>
                <i class="fas fa-chevron-down text-[9px] text-slate-400 ml-0.5 hidden sm:inline"></i>
            </button>

            <div x-show="userMenuOpen" x-transition x-cloak
                class="absolute right-0 mt-2 w-52 bg-white rounded-xl border border-slate-200 shadow-lg py-1.5 z-50">
                <div class="px-3.5 py-2 border-b border-slate-100">
                    <p class="text-xs font-bold text-slate-900 truncate">{{ Auth::user()?->name ?? 'User' }}</p>
                    <p class="text-[11px] text-slate-500 truncate">{{ Auth::user()?->email ?? '' }}</p>
                </div>
                <a href="{{ route('admin.settings') }}"
                   class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600">
                    <i class="fas fa-cog text-slate-400 w-4"></i> Settings
                </a>
                <a href="{{ route('logout') }}"
                   onclick="event.preventDefault(); document.getElementById('logout-form')?.submit();"
                   class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                    <i class="fas fa-sign-out-alt w-4"></i> Sign Out
                </a>
            </div>
        </div>
    </div>
</header>

<script>
    (function () {
        const dateEl = document.getElementById('navbar-live-date');
        const timeEl = document.getElementById('navbar-live-time');
        if (!dateEl || !timeEl) return;

        function updateNavbarClock() {
            const now = new Date();
            dateEl.textContent = now.toLocaleDateString('en-US', {
                weekday: 'short',
                month: 'short',
                day: '2-digit',
                year: 'numeric',
            });
            timeEl.textContent = now.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true,
            });
        }

        updateNavbarClock();
        setInterval(updateNavbarClock, 1000);
    })();

    // Admin Global Search (Modules + Live Database Records)
    (function () {
        const root = document.getElementById('adminGlobalSearchRoot');
        const input = document.getElementById('adminGlobalSearchInput');
        const clearBtn = document.getElementById('adminGlobalSearchClear');
        const panel = document.getElementById('adminGlobalSearchPanel');
        const body = document.getElementById('adminGlobalSearchBody');
        const mobileTrigger = document.getElementById('adminMobileSearchTrigger');
        if (!root || !input || !panel || !body) return;

        const searchUrl = root.getAttribute('data-search-url');
        let debounceTimer = null;
        let abortCtrl = null;
        let activeIdx = -1;

        function escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, s => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[s]));
        }

        function openPanel() {
            panel.classList.remove('hidden');
        }

        function closePanel() {
            panel.classList.add('hidden');
            activeIdx = -1;
        }

        function updateActiveRow() {
            const rows = body.querySelectorAll('.global-search-row');
            rows.forEach((row, idx) => {
                row.classList.toggle('bg-blue-50', idx === activeIdx);
                if (idx === activeIdx) {
                    row.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function renderGroups(groups, query) {
            activeIdx = -1;
            if (!groups || groups.length === 0) {
                body.innerHTML = `<div class="px-4 py-6 text-center text-xs font-semibold text-slate-400">
                    <i class="fas fa-search text-slate-300 text-lg mb-2 block"></i>
                    No matches found for "<span class="text-slate-600">${escapeHtml(query)}</span>"
                </div>`;
                openPanel();
                return;
            }

            let html = '';
            groups.forEach(group => {
                html += `<div class="py-1.5">
                    <div class="px-3.5 py-1 text-[10px] font-black uppercase tracking-wider text-slate-400 bg-slate-50/70">${escapeHtml(group.group)}</div>`;
                group.items.forEach(item => {
                    html += `<a href="${escapeHtml(item.url)}" class="global-search-row flex items-center justify-between gap-3 px-3.5 py-2 hover:bg-blue-50/80 transition-colors">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 text-xs">
                                <i class="fas ${escapeHtml(item.icon || 'fa-link')}"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-800 truncate">${escapeHtml(item.title)}</p>
                                ${item.subtitle ? `<p class="text-[10.5px] font-medium text-slate-500 truncate">${escapeHtml(item.subtitle)}</p>` : ''}
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold shrink-0">${escapeHtml(item.badge || '')}</span>
                    </a>`;
                });
                html += `</div>`;
            });
            body.innerHTML = html;
            openPanel();
        }

        async function runSearch(query) {
            if (abortCtrl) abortCtrl.abort();
            abortCtrl = new AbortController();

            try {
                const res = await fetch(`${searchUrl}?q=${encodeURIComponent(query)}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: abortCtrl.signal
                });
                if (!res.ok) return;
                const data = await res.json();
                renderGroups(data.groups || [], query);
            } catch (e) {
                if (e.name !== 'AbortError') {
                    body.innerHTML = '<div class="px-4 py-4 text-xs text-rose-500 font-semibold">Search error. Please try again.</div>';
                    openPanel();
                }
            }
        }

        input.addEventListener('focus', function () {
            if (!body.innerHTML.trim()) {
                runSearch(input.value.trim());
            } else {
                openPanel();
            }
        });

        input.addEventListener('input', function () {
            const val = input.value.trim();
            clearBtn?.classList.toggle('hidden', val.length === 0);
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => runSearch(val), 200);
        });

        input.addEventListener('keydown', function (e) {
            const rows = body.querySelectorAll('.global-search-row');
            if (e.key === 'ArrowDown' && rows.length) {
                e.preventDefault();
                activeIdx = (activeIdx + 1) % rows.length;
                updateActiveRow();
            } else if (e.key === 'ArrowUp' && rows.length) {
                e.preventDefault();
                activeIdx = (activeIdx - 1 + rows.length) % rows.length;
                updateActiveRow();
            } else if (e.key === 'Enter' && activeIdx >= 0 && rows[activeIdx]) {
                e.preventDefault();
                window.location.href = rows[activeIdx].getAttribute('href');
            } else if (e.key === 'Escape') {
                closePanel();
                input.blur();
            }
        });

        clearBtn?.addEventListener('click', function () {
            input.value = '';
            clearBtn.classList.add('hidden');
            runSearch('');
            input.focus();
        });

        mobileTrigger?.addEventListener('click', function () {
            root.classList.toggle('hidden');
            root.classList.toggle('fixed');
            root.classList.toggle('inset-x-3');
            root.classList.toggle('top-2.5');
            root.classList.toggle('z-[90]');
            root.classList.toggle('bg-white');
            root.classList.toggle('p-1.5');
            root.classList.toggle('rounded-2xl');
            root.classList.toggle('shadow-xl');
            if (!root.classList.contains('hidden')) {
                input.focus();
                runSearch(input.value.trim());
            }
        });

        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (window.innerWidth < 768 && window.getComputedStyle(root).display === 'none') {
                    mobileTrigger?.click();
                } else {
                    input.focus();
                    input.select();
                    if (!body.innerHTML.trim()) {
                        runSearch(input.value.trim());
                    } else {
                        openPanel();
                    }
                }
            }
        });

        document.addEventListener('click', function (e) {
            if (!root.contains(e.target) && e.target !== mobileTrigger && !mobileTrigger?.contains(e.target)) {
                closePanel();
                if (window.innerWidth < 768 && !root.classList.contains('hidden')) {
                    root.classList.add('hidden');
                    root.classList.remove('fixed', 'inset-x-3', 'top-2.5', 'z-[90]', 'bg-white', 'p-1.5', 'rounded-2xl', 'shadow-xl');
                }
            }
        });
    })();
</script>

<style>
    @media (min-width: 1024px) {
        .lg\:ml-68 {
            margin-left: var(--sidebar-width, 16.25rem) !important;
        }
    }

    @media (max-width: 380px) {
        .xs\:flex {
            display: none !important;
        }
    }
</style>
