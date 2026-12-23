@php
    $sections = config('admin_menu.sections', []);
    $sectionIcons = [
        'Intake & Logistics' => 'fa-boxes-stacked',
        'Operations & Entries' => 'fa-cogs',
        'Inventory & Sales' => 'fa-store',
        'HR & System' => 'fa-user-shield',
    ];
    $itemActive = function (array $menu): bool {
        if (!empty($menu['is_dropdown'])) {
            foreach ($menu['submenu'] as $sub) {
                $ok = request()->routeIs($sub['route']);
                if ($ok && isset($sub['params'])) {
                    foreach ($sub['params'] as $pk => $pv) {
                        if (request()->query($pk) != $pv) {
                            $ok = false;
                        }
                    }
                }
                if ($ok) {
                    return true;
                }
            }
            return false;
        }
        foreach ($menu['match'] ?? [$menu['route']] as $pat) {
            if (request()->routeIs($pat)) {
                return true;
            }
        }
        return false;
    };
@endphp

<div id="top-header-nav" class="hidden sticky top-16 z-20 w-full border-b border-slate-200/80 shadow-sm px-4 lg:px-6 py-2 transition-colors"
     x-data="{ openGroup: null }" @keydown.escape.window="openGroup = null">
    <div class="w-full flex items-center gap-2 flex-wrap">
        {{-- Brand Mini Logo when left sidebar is hidden --}}
        <a href="{{ route('admin.dashboard') }}" class="mr-2 pr-3 border-r border-slate-200/60 flex items-center gap-2 shrink-0">
            <img src="{{ asset('images/it_logo.png') }}" alt="IT Logo" class="h-7 w-auto object-contain">
        </a>

        @foreach ($sections as $sectionTitle => $menus)
            @if ($sectionTitle === 'Overview')
                @foreach ($menus as $menu)
                    @php $active = $itemActive($menu); @endphp
                    <a href="{{ route($menu['route']) }}"
                       @if ($active) data-top-nav-active="true" @endif
                       class="top-nav-pill px-3 py-1.5 rounded-xl text-xs font-bold inline-flex items-center gap-2 transition-all {{ $active ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' }}">
                        <i class="fas {{ $menu['icon'] }} text-[11px]"></i>
                        <span>{{ $menu['label'] }}</span>
                    </a>
                @endforeach
            @else
                @php
                    $groupActive = false;
                    foreach ($menus as $m) {
                        if ($itemActive($m)) {
                            $groupActive = true;
                            break;
                        }
                    }
                @endphp
                <div class="relative" @click.outside="if (openGroup === '{{ $sectionTitle }}') openGroup = null">
                    <button type="button" @click="openGroup = (openGroup === '{{ $sectionTitle }}' ? null : '{{ $sectionTitle }}')"
                        @if ($groupActive) data-top-nav-active="true" @endif
                        class="top-nav-pill px-3 py-1.5 rounded-xl text-xs font-bold inline-flex items-center gap-2 transition-all cursor-pointer {{ $groupActive ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100' }}">
                        <i class="fas {{ $sectionIcons[$sectionTitle] ?? 'fa-folder' }} text-[11px]"></i>
                        <span>{{ $sectionTitle }}</span>
                        <i class="fas fa-chevron-down text-[9px] opacity-75 transition-transform" :class="{ 'rotate-180': openGroup === '{{ $sectionTitle }}' }"></i>
                    </button>

                    <div x-show="openGroup === '{{ $sectionTitle }}'" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="absolute left-0 top-full mt-1.5 w-64 max-h-[75vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-2xl py-2 z-[75]">
                        @foreach ($menus as $menu)
                            @php $isAct = $itemActive($menu); @endphp
                            @if (!empty($menu['is_dropdown']))
                                <div x-data="{ subOpen: {{ $isAct ? 'true' : 'false' }} }" class="px-1.5">
                                    <button type="button" @click="subOpen = !subOpen"
                                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition-colors {{ $isAct ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-50' }}">
                                        <span class="flex items-center gap-2.5">
                                            <i class="fas {{ $menu['icon'] }} w-4 text-center text-[11px]"></i>
                                            {{ $menu['label'] }}
                                        </span>
                                        <i class="fas fa-chevron-down text-[9px] transition-transform" :class="{ 'rotate-180': subOpen }"></i>
                                    </button>
                                    <div x-show="subOpen" class="ml-4 pl-2.5 border-l border-slate-200 my-1 space-y-0.5">
                                        @foreach ($menu['submenu'] as $sub)
                                            @php
                                                $subActive = request()->routeIs($sub['route']);
                                                if ($subActive && isset($sub['params'])) {
                                                    foreach ($sub['params'] as $pk => $pv) {
                                                        if (request()->query($pk) != $pv) {
                                                            $subActive = false;
                                                        }
                                                    }
                                                }
                                            @endphp
                                            <a href="{{ route($sub['route'], $sub['params'] ?? []) }}"
                                               class="block px-2.5 py-1.5 rounded-lg text-[11.5px] font-semibold transition-colors {{ $subActive ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                                {{ $sub['label'] }}
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div class="px-1.5">
                                    <a href="{{ route($menu['route']) }}"
                                       class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold transition-colors {{ $isAct ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-50' }}">
                                        <i class="fas {{ $menu['icon'] }} w-4 text-center text-[11px]"></i>
                                        <span>{{ $menu['label'] }}</span>
                                    </a>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</div>
