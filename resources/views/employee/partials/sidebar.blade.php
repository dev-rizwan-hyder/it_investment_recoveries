@php
    $navItems = [
        ['label' => 'Dashboard', 'route' => 'employee.dashboard', 'icon' => 'fa-gauge-high', 'match' => 'employee.dashboard'],
        ['label' => 'My Time Clock', 'route' => 'employee.clock', 'icon' => 'fa-clock', 'match' => 'employee.clock*'],
        ['label' => 'My Attendance', 'route' => 'employee.attendance', 'icon' => 'fa-calendar-check', 'match' => 'employee.attendance*'],
        ['label' => 'My Leaves', 'route' => 'employee.leaves', 'icon' => 'fa-umbrella-beach', 'match' => 'employee.leaves*'],
        ['label' => 'My Payslips', 'route' => 'employee.payroll', 'icon' => 'fa-file-invoice-dollar', 'match' => 'employee.payroll*'],
        ['label' => 'My Policies', 'route' => 'employee.policies.index', 'icon' => 'fa-file-contract', 'match' => 'employee.policies*'],
        ['label' => 'My Profile', 'route' => 'employee.profile', 'icon' => 'fa-user', 'match' => 'employee.profile*'],
    ];
@endphp

<aside id="employeeSidebar"
    class="fixed inset-y-0 left-0 z-40 w-[var(--sidebar-width)] bg-[var(--sidebar-bg)] border-r border-slate-200 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200">
    <div class="h-16 px-5 border-b border-slate-100 flex items-center gap-3">
        <span class="w-9 h-9 rounded-xl bg-[var(--app-accent)] text-white flex items-center justify-center text-sm shadow-sm">
            <i class="fa-solid fa-id-badge"></i>
        </span>
        <div>
            <p class="text-xs font-black text-slate-900 tracking-tight uppercase">Employee Portal</p>
            <p class="text-[10px] font-semibold text-slate-400">Self-Service</p>
        </div>
    </div>

    <nav class="flex-1 p-3 space-y-1 overflow-y-auto">
        @foreach($navItems as $item)
            @php $active = request()->routeIs($item['match']); @endphp
            <a href="{{ route($item['route']) }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-colors {{ $active ? 'bg-[var(--app-accent-soft)] text-[var(--app-accent)]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs {{ $active ? 'bg-[var(--app-accent)] text-white' : 'bg-slate-100 text-slate-500' }}">
                    <i class="fa-solid {{ $item['icon'] }}"></i>
                </span>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="p-3 border-t border-slate-100">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors">
                <span class="w-7 h-7 rounded-lg bg-rose-50 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </span>
                <span>Logout</span>
            </button>
        </form>
    </div>
</aside>
