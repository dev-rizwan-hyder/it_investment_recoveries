@extends('layouts.admin')

@section('content')
    <div class="p-8 bg-slate-50/50 min-h-screen">
        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Daily check in</h1>
                <p class="text-sm text-slate-500 font-medium">
                    {{ \Carbon\CarbonImmutable::parse($today, $timezone)->format('l, d M Y') }}
                    &middot;
                    <span id="denver-live-clock" class="font-bold text-slate-700">{{ \Carbon\CarbonImmutable::parse($nowIso)->timezone($timezone)->format('h:i:s A') }}</span>
                    <span class="text-xs text-slate-400">({{ $timezone }})</span>
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    @if (!($squarePushEnabled ?? false))
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                            <i class="fas fa-exclamation-triangle"></i>
                            Square Push Disabled (set <code>HR_SQUARE_PUSH_TIMECARDS=true</code> in .env)
                        </span>
                    @elseif (($squareEnvironment ?? '') === 'production' && !($squareAllowProduction ?? false))
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                            <i class="fas fa-lock"></i>
                            Square Production Blocked (set <code>HR_SQUARE_ALLOW_PRODUCTION=true</code> in .env)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <i class="fas fa-check-circle"></i>
                            Square Push Active ({{ ucfirst($squareEnvironment ?: 'sandbox') }})
                        </span>
                    @endif
                </div>
            </div>
            <div class="flex items-center gap-3">
                <form method="POST" action="{{ route('admin.attendance.clock.sync') }}">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-sm transition-all cursor-pointer">
                        <i class="fas fa-sync-alt mr-2"></i>
                        Sync Record
                    </button>
                </form>
                <a href="{{ route('admin.attendance.list') }}"
                    class="inline-flex items-center px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-sm font-bold rounded-xl shadow-sm hover:bg-slate-50 transition-all">
                    <i class="fas fa-history mr-2 text-blue-600"></i>
                    View Attendance History
                </a>
            </div>
        </div>

        {{-- Flash / Warning / Error Messages --}}
        @if (session('success'))
            <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-sm font-bold text-emerald-700">
                {{ session('success') }}
            </div>
        @endif
        @if (session('warning'))
            <div class="mb-5 p-4 bg-amber-50 border border-amber-200 rounded-2xl text-sm font-bold text-amber-800">
                {{ session('warning') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-5 p-4 bg-rose-50 border border-rose-200 rounded-2xl text-sm font-bold text-rose-700">
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-5 p-4 bg-rose-50 border border-rose-200 rounded-2xl text-sm font-bold text-rose-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Filters --}}
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 mb-6 space-y-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-[220px] relative">
                    <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" id="clock-search" placeholder="Search employee by name..."
                        class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border-none rounded-xl text-sm font-semibold text-slate-700 focus:ring-2 focus:ring-indigo-500">
                </div>
                <div class="min-w-[200px]">
                    <select id="clock-department"
                        class="w-full px-4 py-2.5 bg-slate-50 border-none rounded-xl text-sm font-semibold text-slate-700 focus:ring-2 focus:ring-indigo-500">
                        <option value="">All Departments</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept }}">{{ $dept }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2" id="clock-status-pills">
                @php
                    $pills = [
                        'all' => 'All',
                        'clocked_in' => 'Clocked In',
                        'on_break' => 'On Break',
                        'not_clocked_in' => 'Not Clocked In',
                        'clocked_out' => 'Clocked Out',
                    ];
                @endphp
                @foreach ($pills as $key => $label)
                    <button type="button" data-status="{{ $key }}"
                        class="clock-pill px-3.5 py-1.5 rounded-full text-xs font-bold transition-all {{ $key === 'all' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Employee Clock List --}}
        <div class="space-y-3" id="clock-employee-list">
            @forelse ($rows as $row)
                @php
                    $emp = $row['employee'];
                    $att = $row['attendance'];
                    $status = $row['status'];
                    $badgeClasses = match ($status) {
                        'clocked_in' => 'bg-emerald-100 text-emerald-700',
                        'on_break' => 'bg-amber-100 text-amber-800',
                        'clocked_out' => 'bg-slate-200 text-slate-700',
                        default => 'bg-slate-100 text-slate-500',
                    };
                    $statusLabel = match ($status) {
                        'clocked_in' => 'Clocked In',
                        'on_break' => $row['break_is_paid'] ? 'On Break (Paid)' : 'On Break (Unpaid)',
                        'clocked_out' => 'Clocked Out',
                        default => 'Not Clocked In',
                    };
                @endphp
                <div class="clock-row bg-white rounded-2xl border border-slate-100 shadow-sm p-4 flex flex-col md:flex-row md:items-center justify-between gap-4"
                    data-name="{{ mb_strtolower($emp->name) }}"
                    data-status="{{ $status }}"
                    data-department="{{ $row['department'] }}">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-full bg-indigo-50 text-indigo-700 flex items-center justify-center font-black text-sm">
                            {{ strtoupper(substr($emp->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-800">{{ $emp->name }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClasses }}">
                                    {{ $statusLabel }}
                                </span>
                                @if (!$emp->square_team_member_id)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">Not linked to Square</span>
                                @elseif ($att && $att->square_push_status === 'synced')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">Synced</span>
                                @elseif ($att && $att->square_push_status === 'failed')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200" title="{{ $att->square_push_error }}">Not synced</span>
                                    <form method="POST" action="{{ route('admin.attendance.retry-square-push', $att->id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-bold text-indigo-600 hover:underline">Retry</button>
                                    </form>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $row['department'] }}
                                @if (in_array($status, ['clocked_in', 'on_break'], true) && $row['shift_started_iso'])
                                    &middot; Elapsed:
                                    <span class="clock-elapsed font-bold text-slate-700" data-start="{{ $row['shift_started_iso'] }}">0h 0m 0s</span>
                                @elseif ($status === 'clocked_out')
                                    &middot; Today: <span class="font-bold text-slate-700">{{ $row['worked_formatted'] }}</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($status === 'not_clocked_in')
                            <form method="POST" action="{{ route('admin.attendance.clock.action') }}">
                                @csrf
                                <input type="hidden" name="employee_id" value="{{ $emp->id }}">
                                <input type="hidden" name="action" value="checkin">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                                    Check In
                                </button>
                            </form>
                        @elseif ($status === 'clocked_in')
                            <form method="POST" action="{{ route('admin.attendance.clock.action') }}">
                                @csrf
                                <input type="hidden" name="employee_id" value="{{ $emp->id }}">
                                <input type="hidden" name="action" value="paid_break">
                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-bold">
                                    Start Paid Break
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.attendance.clock.action') }}">
                                @csrf
                                <input type="hidden" name="employee_id" value="{{ $emp->id }}">
                                <input type="hidden" name="action" value="unpaid_break">
                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold">
                                    Start Unpaid Break
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.attendance.clock.action') }}">
                                @csrf
                                <input type="hidden" name="employee_id" value="{{ $emp->id }}">
                                <input type="hidden" name="action" value="checkout">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                                    Check Out
                                </button>
                            </form>
                        @elseif ($status === 'on_break')
                            <form method="POST" action="{{ route('admin.attendance.clock.action') }}">
                                @csrf
                                <input type="hidden" name="employee_id" value="{{ $emp->id }}">
                                <input type="hidden" name="action" value="end_break">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold">
                                    End Break
                                </button>
                            </form>
                        @elseif ($status === 'clocked_out')
                            <form method="POST" action="{{ route('admin.attendance.clock.action') }}">
                                @csrf
                                <input type="hidden" name="employee_id" value="{{ $emp->id }}">
                                <input type="hidden" name="action" value="checkin">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                                    Start Another Shift
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-100 p-8 text-center text-sm text-slate-500">
                    No active employees found.
                </div>
            @endforelse
        </div>
    </div>

    <script>
        (function () {
            const tz = @json($timezone);
            const serverNowMs = Date.parse(@json($nowIso));
            const offsetMs = Number.isNaN(serverNowMs) ? 0 : (serverNowMs - Date.now());

            function currentServerNow() {
                return new Date(Date.now() + offsetMs);
            }

            function updateClockAndElapsed() {
                const now = currentServerNow();
                const clockEl = document.getElementById('denver-live-clock');
                if (clockEl) {
                    clockEl.textContent = now.toLocaleTimeString('en-US', {
                        timeZone: tz,
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: true
                    });
                }

                document.querySelectorAll('.clock-elapsed').forEach(function (el) {
                    const startMs = Date.parse(el.dataset.start);
                    if (Number.isNaN(startMs)) return;
                    const diff = Math.max(0, Math.floor((now.getTime() - startMs) / 1000));
                    const h = Math.floor(diff / 3600);
                    const m = Math.floor((diff % 3600) / 60);
                    const s = diff % 60;
                    el.textContent = `${h}h ${m}m ${s}s`;
                });
            }

            updateClockAndElapsed();
            setInterval(updateClockAndElapsed, 1000);

            let activeStatus = 'all';
            const searchInput = document.getElementById('clock-search');
            const deptSelect = document.getElementById('clock-department');

            function applyFilters() {
                const query = (searchInput?.value || '').trim().toLowerCase();
                const dept = deptSelect?.value || '';

                document.querySelectorAll('.clock-row').forEach(function (row) {
                    const matchesName = !query || (row.dataset.name || '').includes(query);
                    const matchesStatus = activeStatus === 'all' || row.dataset.status === activeStatus;
                    const matchesDept = !dept || row.dataset.department === dept;
                    row.style.display = (matchesName && matchesStatus && matchesDept) ? '' : 'none';
                });
            }

            document.querySelectorAll('.clock-pill').forEach(function (pill) {
                pill.addEventListener('click', function () {
                    activeStatus = pill.dataset.status;
                    document.querySelectorAll('.clock-pill').forEach(function (p) {
                        p.className = 'clock-pill px-3.5 py-1.5 rounded-full text-xs font-bold transition-all ' +
                            (p === pill ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200');
                    });
                    applyFilters();
                });
            });

            searchInput?.addEventListener('input', applyFilters);
            deptSelect?.addEventListener('change', applyFilters);

            document.querySelectorAll('form[action*="attendance/clock/action"]').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (form.dataset.submitting === 'true') {
                        event.preventDefault();
                        return;
                    }
                    form.dataset.submitting = 'true';

                    const submitter = event.submitter;
                    const row = form.closest('.clock-row') || form;
                    row.querySelectorAll('button[type="submit"]').forEach(function (btn) {
                        btn.disabled = true;
                        btn.classList.add('opacity-60', 'cursor-not-allowed');
                        if (btn === submitter) {
                            btn.textContent = 'Saving...';
                        }
                    });
                });
            });
        })();
    </script>
@endsection
