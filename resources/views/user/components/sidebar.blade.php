<!-- Sidebar Navigation -->
<aside id="sidebar"
    class="hidden lg:flex fixed lg:sticky top-0 lg:top-20 bottom-0 left-0 z-40 w-72 max-w-[86vw] lg:w-68 lg:max-w-none bg-white text-slate-700 h-screen lg:h-[calc(100vh-5rem)] flex-col overflow-hidden border-r border-slate-200/90 shadow-[4px_0_24px_-12px_rgba(15,23,42,0.12)] transition-all duration-300 select-none">

    <!-- Instant Menu Filter -->
    <div class="px-3 pt-3 pb-2 border-b border-slate-100/80 bg-white shrink-0">
        <div class="relative">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[11px] pointer-events-none"></i>
            <input type="text" id="user-sidebar-quick-filter" autocomplete="off"
                placeholder="Quick find menu..."
                class="w-full pl-8 pr-3 py-1.5 text-xs font-medium bg-slate-50 border border-slate-200/80 rounded-lg text-slate-700 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition-all">
        </div>
    </div>

    <!-- Navigation -->
    <nav id="user-sidebar-nav" class="flex-1 overflow-y-auto overflow-x-hidden py-3 px-2.5 space-y-4"
        style="scrollbar-width: thin; scrollbar-color: rgba(148,163,184,0.35) transparent;">
        @php
            $sections = [
                'Overview' => [
                    ['icon' => 'fa-chart-line', 'label' => 'Dashboard', 'route' => 'dashboard', 'match' => ['dashboard']],
                ],
                'Operations & Assets' => [
                    ['icon' => 'fa-boxes-stacked', 'label' => 'Receiving / Processing', 'route' => 'user.received-intake.index', 'match' => ['user.received-intake.*']],
                    ['icon' => 'fa-laptop-code', 'label' => 'IT Asset Management', 'route' => 'user.it-assets.index', 'match' => ['user.it-assets.*']],
                    ['icon' => 'fa-handshake', 'label' => 'Consignment', 'route' => 'user.consignment.index', 'match' => ['user.consignment.*']],
                    ['icon' => 'fa-shield-halved', 'label' => 'Data Destruction / Cert', 'route' => 'user.data-destruction.index', 'match' => ['user.data-destruction.*']],
                    ['icon' => 'fa-recycle', 'label' => 'E-Waste / Certificate', 'route' => 'user.universal-waste.index', 'match' => ['user.universal-waste.*']],
                    ['icon' => 'fa-wrench', 'label' => 'Repair Order', 'route' => 'user.repair-orders.index', 'match' => ['user.repair-orders.*']],
                ],
                'Reports & Billing' => [
                    ['icon' => 'fa-leaf', 'label' => 'ESG Report', 'route' => 'user.esg-report.index', 'match' => ['user.esg-report.*']],
                    ['icon' => 'fa-file-invoice-dollar', 'label' => 'Paid / Unpaid Invoices', 'route' => 'user.invoices.index', 'match' => ['user.invoices.*']],
                ],
            ];
        @endphp

        @foreach ($sections as $sectionTitle => $menus)
            <div class="user-sidebar-section space-y-0.5">
                <div class="px-2.5 pb-1 flex items-center gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">{{ $sectionTitle }}</span>
                    <span class="flex-1 h-px bg-slate-100"></span>
                </div>

                @foreach ($menus as $menu)
                    @php
                        $patterns = $menu['match'] ?? [$menu['route']];
                        $isActive = request()->routeIs(...$patterns);
                    @endphp
                    <a href="{{ route($menu['route']) }}"
                        data-label="{{ strtolower($menu['label']) }}"
                        class="user-sidebar-menu-item group relative flex items-center px-2.5 py-2 rounded-xl transition-all duration-150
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
                @endforeach
            </div>
        @endforeach

        <div class="user-sidebar-section space-y-0.5 pt-1">
            <div class="px-2.5 pb-1 flex items-center gap-2">
                <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">Account</span>
                <span class="flex-1 h-px bg-slate-100"></span>
            </div>
            <form id="logout-form-sidebar" action="{{ route('logout') }}" method="POST" class="hidden">@csrf</form>
            <a href="{{ route('logout') }}"
               onclick="event.preventDefault(); document.getElementById('logout-form-sidebar').submit();"
               data-label="logout"
               class="user-sidebar-menu-item group relative flex items-center px-2.5 py-2 rounded-xl transition-all duration-150 text-rose-600 hover:bg-rose-50 hover:text-rose-700 font-medium">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 bg-rose-50 text-rose-500 group-hover:bg-rose-100 transition-all">
                    <i class="fas fa-right-from-bracket text-[11px]"></i>
                </div>
                <span class="ml-2.5 text-[13px] flex-1 leading-tight">Logout</span>
            </a>
        </div>
    </nav>

    <script>
        (() => {
            const filterInput = document.getElementById('user-sidebar-quick-filter');
            if (filterInput) {
                filterInput.addEventListener('input', () => {
                    const q = filterInput.value.trim().toLowerCase();
                    document.querySelectorAll('#user-sidebar-nav .user-sidebar-section').forEach(section => {
                        let visibleInSection = 0;
                        section.querySelectorAll('.user-sidebar-menu-item').forEach(item => {
                            const label = item.dataset.label || item.textContent.toLowerCase();
                            const match = !q || label.includes(q);
                            item.style.display = match ? '' : 'none';
                            if (match) visibleInSection++;
                        });
                        section.style.display = visibleInSection > 0 ? '' : 'none';
                    });
                });
            }
        })();
    </script>
</aside>
