<aside id="main-sidebar"
    class="fixed inset-y-0 left-0 w-68 bg-white text-slate-700 flex flex-col z-[20] h-screen overflow-hidden border-r border-slate-200/90 shadow-[4px_0_24px_-12px_rgba(15,23,42,0.12)] transition-transform duration-300 ease-in-out -translate-x-full lg:translate-x-0 select-none">

    <!-- Brand Header (Original Full Logo) -->
    <div class="p-4 flex items-center justify-center border-b border-slate-100 relative shrink-0" style="height: 150px;">
        <div class="absolute -top-10 -left-10 w-32 h-32 bg-blue-100/50 blur-[40px] rounded-full"></div>

        <a href="{{ route('admin.dashboard') }}" class="relative z-10 flex items-center justify-center w-full">
            <img src="{{ asset('images/it_logo.png') }}" alt="IT Logo"
                class="w-[85%] max-h-[130px] object-contain transition-transform duration-300 hover:scale-105">
        </a>

        <button id="sidebar-close"
            class="p-2 lg:hidden text-slate-400 hover:text-slate-900 transition-colors focus:outline-none absolute right-4 top-4 z-20">
            <i class="fas fa-times text-xl"></i>
        </button>
    </div>

    <!-- Instant Menu Filter -->
    <div class="px-3 pt-3 pb-2 border-b border-slate-100/80 bg-white shrink-0">
        <div class="relative">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[11px] pointer-events-none"></i>
            <input type="text" id="sidebar-quick-filter" autocomplete="off"
                placeholder="Quick find menu..."
                class="w-full pl-8 pr-3 py-1.5 text-xs font-medium bg-slate-50 border border-slate-200/80 rounded-lg text-slate-700 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition-all">
        </div>
    </div>

    <!-- Navigation -->
    <nav id="sidebar-nav" class="flex-1 overflow-y-auto overflow-x-hidden py-3 px-2.5 space-y-4"
        style="scrollbar-width: thin; scrollbar-color: rgba(148,163,184,0.35) transparent;">
        @php
            $sections = [
                'Overview' => [
                    ['icon' => 'fa-th-large', 'label' => 'Dashboard', 'route' => 'admin.dashboard', 'match' => ['admin.dashboard']],
                ],
                'Intake & Logistics' => [
                    ['icon' => 'fa-recycle', 'label' => 'Receiving Intake', 'route' => 'admin.recycling.intake', 'match' => ['admin.recycling.*']],
                    ['icon' => 'fa-microchip', 'label' => 'Processing Intake', 'route' => 'admin.processing-intake.index', 'match' => ['admin.processing-intake.*']],
                    ['icon' => 'fa-boxes', 'label' => 'Items / Lot Intake', 'route' => 'admin.items-lot.intake', 'match' => ['admin.items-lot.intake*']],
                ],
                'Operations & Entries' => [
                    ['icon' => 'fa-box-open', 'label' => 'Refurb / E-commerce', 'route' => 'admin.ebay-products.index', 'match' => ['admin.ebay-products.*']],
                    ['icon' => 'fa-eraser', 'label' => 'NIST / Data Intake', 'route' => 'admin.data-destruction-entries.index', 'match' => ['admin.data-destruction-entries.*']],
                    ['icon' => 'fa-desktop', 'label' => 'IT Assets Intake', 'route' => 'admin.it-assets-entries.index', 'match' => ['admin.it-assets-entries.*']],
                    ['icon' => 'fa-wrench', 'label' => 'Repair Intake', 'route' => 'admin.repair-intake.index', 'match' => ['admin.repair-intake.*']],
                    ['icon' => 'fa-dumpster', 'label' => 'Universal Waste Intake', 'route' => 'admin.universal-waste-entries.index', 'match' => ['admin.universal-waste-entries.*']],
                    ['icon' => 'fa-handshake', 'label' => 'Consignment Intake', 'route' => 'admin.consignment-entries.index', 'match' => ['admin.consignment-entries.*']],
                    ['icon' => 'fa-shipping-fast', 'label' => 'Shipment Intake', 'route' => 'admin.shipment-intake.index', 'match' => ['admin.shipment-intake.*']],
                    ['icon' => 'fa-truck', 'label' => 'Downstream Vendor', 'route' => 'admin.downstream-vendor.index', 'match' => ['admin.downstream-vendor.*']],
                ],
                'Inventory & Sales' => [
                    ['icon' => 'fa-warehouse', 'label' => 'Inventory', 'route' => 'admin.inventory.index', 'match' => ['admin.inventory.*']],
                    [
                        'icon' => 'fa-sitemap',
                        'label' => 'Categories',
                        'is_dropdown' => true,
                        'submenu' => [
                            ['label' => 'Category Management', 'route' => 'admin.categories.index'],
                        ],
                    ],
                    [
                        'icon' => 'fa-file-invoice-dollar',
                        'label' => 'Invoices',
                        'is_dropdown' => true,
                        'submenu' => [
                            ['label' => 'All Invoices', 'route' => 'admin.sales.invoices'],
                            ['label' => 'Create Invoice', 'route' => 'admin.sales.invoices.create'],
                        ],
                    ],
                    ['icon' => 'fa-shopping-cart', 'label' => 'Orders', 'route' => 'admin.orders.index', 'match' => ['admin.orders.*']],
                    ['icon' => 'fa-users', 'label' => 'Clients', 'route' => 'admin.clients', 'match' => ['admin.clients*']],
                    [
                        'icon' => 'fa-chart-bar',
                        'label' => 'Reports',
                        'is_dropdown' => true,
                        'submenu' => [
                            ['label' => 'ESG / Processing Report', 'route' => 'admin.report.index'],
                            ['label' => 'Vendor Intake Report', 'route' => 'admin.report.vendor'],
                            ['label' => 'Stock Report', 'route' => 'admin.report.stock'],
                            ['label' => 'Employee Report', 'route' => 'admin.report.employees'],
                            ['label' => 'Profit & Loss Report', 'route' => 'admin.report.profit-loss'],
                            ['label' => 'Sales & Receivables', 'route' => 'admin.report.sales'],
                            ['label' => 'NIST & E-Waste Compliance', 'route' => 'admin.report.compliance'],
                            ['label' => 'eBay Sales & Profit', 'route' => 'admin.report.ebay-sales'],
                        ],
                    ],
                ],
                'HR & System' => [
                    [
                        'icon' => 'fa-user-shield',
                        'label' => 'HR Management',
                        'is_dropdown' => true,
                        'submenu' => [
                            ['label' => 'Employees', 'route' => 'admin.employees.index'],
                            ['label' => 'Attendance Sheet', 'route' => 'admin.attendance'],
                            ['label' => 'Time Clock', 'route' => 'admin.attendance.clock'],
                            ['label' => 'Attendance Detail', 'route' => 'admin.attendance.list'],
                            ['label' => 'Holidays', 'route' => 'admin.hr.holidays.index'],
                            ['label' => 'Leaves & PTO', 'route' => 'admin.leaves.index'],
                            ['label' => 'Payroll & Slips', 'route' => 'admin.payrolls.index'],
                            // Hidden until Square HR integration is completed for these modules:
                            // ['label' => 'Departments', 'route' => 'admin.departments.index'],
                        ],
                    ],
                    [
                        'icon' => 'fa-file-contract',
                        'label' => 'Policies',
                        'is_dropdown' => true,
                        'submenu' => [
                            ['label' => 'Company Policy', 'route' => 'admin.policies.index', 'params' => ['type' => 'company']],
                            ['label' => 'Company Procedure', 'route' => 'admin.policies.index', 'params' => ['type' => 'procedure']],
                            ['label' => 'Policy & Procedure', 'route' => 'admin.policies.index', 'params' => ['type' => 'policy_procedure']],
                        ],
                    ],
                    ['icon' => 'fa-clock', 'label' => 'Time Tracking', 'route' => 'admin.time-tracking', 'match' => ['admin.time-tracking*']],
                    ['icon' => 'fa-wallet', 'label' => 'Expenses', 'route' => 'admin.expenses', 'match' => ['admin.expenses*']],
                    ['icon' => 'fa-trash-alt', 'label' => 'Trash', 'route' => 'admin.trash.index', 'match' => ['admin.trash.*']],
                    ['icon' => 'fa-cog', 'label' => 'Settings', 'route' => 'admin.settings', 'match' => ['admin.settings*']],
                ],
            ];
        @endphp

        @foreach ($sections as $sectionTitle => $menus)
            <div class="sidebar-section space-y-0.5">
                <div class="px-2.5 pb-1 flex items-center gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">{{ $sectionTitle }}</span>
                    <span class="flex-1 h-px bg-slate-100"></span>
                </div>

                @foreach ($menus as $menu)
                    @if (isset($menu['is_dropdown']) && $menu['is_dropdown'])
                        @php
                            $isSubActive = false;
                            foreach ($menu['submenu'] as $sub) {
                                $itemActive = request()->routeIs($sub['route']);
                                if ($itemActive && isset($sub['params']['type'])) {
                                    $itemActive = request('type') === $sub['params']['type'];
                                }
                                if ($itemActive) {
                                    $isSubActive = true;
                                }
                            }
                        @endphp
                        <div x-data="{ open: {{ $isSubActive ? 'true' : 'false' }} }" class="sidebar-menu-item space-y-0.5" data-label="{{ strtolower($menu['label']) }}">
                            <button @click="open = !open"
                                @if ($isSubActive) data-sidebar-active-parent="true" @endif
                                class="w-full group flex items-center px-2.5 py-2 rounded-xl transition-all duration-150
                                {{ $isSubActive ? 'bg-slate-100 text-slate-900 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                                <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-all
                                    {{ $isSubActive ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100/90 text-slate-500 group-hover:bg-blue-50 group-hover:text-blue-600' }}">
                                    <i class="fas {{ $menu['icon'] }} text-[11px]"></i>
                                </div>
                                <span class="ml-2.5 text-[13px] flex-1 text-left leading-tight">{{ $menu['label'] }}</span>
                                <i class="fas fa-chevron-right text-[9px] text-slate-400 shrink-0 transition-transform duration-200"
                                   :class="open ? 'rotate-90 text-slate-700' : ''"></i>
                            </button>

                            <div x-show="open"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-cloak
                                class="relative ml-5 pl-3.5 border-l border-slate-200/80 space-y-0.5 my-1">
                                @foreach ($menu['submenu'] as $sub)
                                    @php
                                        $subActive = request()->routeIs($sub['route']);
                                        if ($subActive && isset($sub['params']['type'])) {
                                            $subActive = request('type') === $sub['params']['type'];
                                        }
                                    @endphp
                                    <a href="{{ route($sub['route'], $sub['params'] ?? []) }}"
                                        @if ($subActive) data-sidebar-active="true" @endif
                                        class="group flex items-center py-1.5 px-2.5 rounded-lg text-[12.5px] transition-colors relative
                                        {{ $subActive ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 font-medium' }}">
                                        <span class="absolute -left-[1.125rem] w-1.5 h-1.5 rounded-full
                                            {{ $subActive ? 'bg-blue-600 ring-2 ring-blue-100' : 'bg-slate-300 group-hover:bg-slate-500' }}"></span>
                                        <span>{{ $sub['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        @php
                            $patterns = $menu['match'] ?? [$menu['route']];
                            $isActive = request()->routeIs(...$patterns);
                        @endphp
                        <a href="{{ route($menu['route']) }}"
                            @if ($isActive) data-sidebar-active="true" @endif
                            data-label="{{ strtolower($menu['label']) }}"
                            class="sidebar-menu-item group relative flex items-center px-2.5 py-2 rounded-xl transition-all duration-150
                            {{ $isActive
                                ? 'bg-gradient-to-r from-blue-50 to-indigo-50/70 text-blue-700 font-semibold ring-1 ring-blue-200/70 shadow-sm'
                                : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                            @if ($isActive)
                                <span class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-5 bg-blue-600 rounded-r-full"></span>
                            @endif
                            <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-all
                                {{ $isActive ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100/90 text-slate-500 group-hover:bg-blue-50 group-hover:text-blue-600' }}">
                                <i class="fas {{ $menu['icon'] }} text-[11px]"></i>
                            </div>
                            <span class="ml-2.5 text-[13px] flex-1 leading-tight">{{ $menu['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </div>
        @endforeach
    </nav>

    <script>
        (() => {
            const filterInput = document.getElementById('sidebar-quick-filter');
            if (filterInput) {
                filterInput.addEventListener('input', () => {
                    const q = filterInput.value.trim().toLowerCase();
                    document.querySelectorAll('#sidebar-nav .sidebar-section').forEach(section => {
                        let visibleInSection = 0;
                        section.querySelectorAll('.sidebar-menu-item').forEach(item => {
                            const label = item.dataset.label || item.textContent.toLowerCase();
                            const match = !q || label.includes(q);
                            item.style.display = match ? '' : 'none';
                            if (match) visibleInSection++;
                        });
                        section.style.display = visibleInSection > 0 ? '' : 'none';
                    });
                });
            }

            const scrollActiveSidebarItem = () => {
                const sidebarNav = document.getElementById('sidebar-nav');
                const activeItem = sidebarNav?.querySelector('[data-sidebar-active="true"]')
                    || sidebarNav?.querySelector('[data-sidebar-active-parent="true"]');

                if (!sidebarNav || !activeItem) return;

                requestAnimationFrame(() => {
                    const navRect = sidebarNav.getBoundingClientRect();
                    const itemRect = activeItem.getBoundingClientRect();
                    const offset = itemRect.top - navRect.top - (navRect.height / 2) + (itemRect.height / 2);

                    sidebarNav.scrollTo({
                        top: Math.max(0, sidebarNav.scrollTop + offset),
                        behavior: 'auto',
                    });
                });
            };

            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(scrollActiveSidebarItem, 75);
                setTimeout(scrollActiveSidebarItem, 275);
            });
            document.addEventListener('alpine:initialized', () => {
                setTimeout(scrollActiveSidebarItem, 75);
            });
            window.addEventListener('load', () => {
                setTimeout(scrollActiveSidebarItem, 75);
            }, { once: true });
        })();
    </script>

    <!-- User Footer -->
    <div class="p-3 mt-auto border-t border-slate-100 bg-slate-50/80 shrink-0">
        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">@csrf</form>
        <div class="px-2.5 py-2 rounded-xl bg-white border border-slate-200/80 shadow-sm flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="relative shrink-0">
                    <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()?->name ?? 'User') }}&background=1d4ed8&color=fff&bold=true"
                        class="w-8 h-8 rounded-lg ring-1 ring-slate-200/80" alt="avatar">
                    <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 bg-emerald-500 border-2 border-white rounded-full"></span>
                </div>
                <div class="min-w-0">
                    <p class="text-slate-900 font-bold text-xs truncate leading-tight">{{ Auth::user()?->name ?? 'User' }}</p>
                    <p class="text-[9.5px] text-blue-600 font-bold tracking-wider uppercase truncate">{{ Auth::user()?->role ?? 'ADMIN' }}</p>
                </div>
            </div>

            <a href="{{ route('logout') }}" title="Sign Out"
                onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-rose-500 text-slate-500 hover:text-white flex items-center justify-center transition-colors shrink-0">
                <i class="fas fa-sign-out-alt text-xs"></i>
            </a>
        </div>
    </div>
</aside>
