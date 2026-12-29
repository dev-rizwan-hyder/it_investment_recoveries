@extends('employee.layouts.app')

@section('title', 'My Attendance — Employee Portal')
@section('page_title', 'My Attendance')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-wrap items-center justify-between gap-4">
    <form method="GET" action="{{ route('employee.attendance') }}" class="flex items-center gap-2">
        <input type="month" name="month" value="{{ $selectedMonth }}"
               class="h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-[#153d77]">
        <button type="submit" class="h-10 px-4 rounded-xl bg-[#153d77] hover:bg-[#0f2d59] text-white text-xs font-bold">
            Filter
        </button>
    </form>

    <div class="flex flex-wrap items-center gap-3 text-xs font-bold">
        <span class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">Present: {{ $presentDays }}</span>
        <span class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200">Absent: {{ $absentDays }}</span>
        <span class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">Hours: {{ $totalHoursFormatted }}</span>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Check In</th>
                    <th class="px-4 py-3">Check Out</th>
                    <th class="px-4 py-3 text-right">Break (hrs)</th>
                    <th class="px-4 py-3 text-right">Working (hrs)</th>
                    <th class="px-4 py-3 text-right">Correction</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($attendances as $row)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-bold text-slate-800 whitespace-nowrap">{{ $row->attendance_date }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase {{ $row->attendance === 'Present' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                                {{ $row->attendance }}
                            </span>
                        </td>
                        <td class="px-4 py-3 font-mono text-slate-600">{{ $row->check_in ?: '-' }}</td>
                        <td class="px-4 py-3 font-mono text-slate-600">{{ $row->check_out ?: '-' }}</td>
                        <td class="px-4 py-3 text-right text-slate-600">{{ $row->total_break_hours !== null ? number_format((float) $row->total_break_hours, 2) : '-' }}</td>
                        <td class="px-4 py-3 text-right font-bold text-slate-900">{{ $row->working_hours !== null ? number_format((float) $row->working_hours, 2) : '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button"
                                onclick="prefillCorrection('{{ substr((string) $row->attendance_date, 0, 10) }}', '{{ $row->check_in ? substr($row->check_in, 0, 5) : '' }}', '{{ $row->check_out ? substr($row->check_out, 0, 5) : '' }}')"
                                class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-[#153d77] text-slate-700 hover:text-white text-[10px] font-bold transition-colors">
                                Fix
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">No attendance records for {{ $selectedMonth }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Request Attendance Correction -->
<div id="correctionFormCard" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 mb-4">Request Attendance Correction</h3>

    @if($errors->any())
        <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('employee.attendance.corrections.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
        @csrf
        <div class="space-y-1">
            <label for="corr_date" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Date</label>
            <input type="date" id="corr_date" name="attendance_date" value="{{ old('attendance_date') }}" required
                   class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold">
        </div>
        <div class="space-y-1">
            <label for="corr_in" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Requested Check In</label>
            <input type="time" id="corr_in" name="requested_check_in" value="{{ old('requested_check_in') }}"
                   class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold">
        </div>
        <div class="space-y-1">
            <label for="corr_out" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Requested Check Out</label>
            <input type="time" id="corr_out" name="requested_check_out" value="{{ old('requested_check_out') }}"
                   class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold">
        </div>
        <div>
            <button type="submit" class="w-full h-10 px-4 rounded-xl bg-[#153d77] hover:bg-[#0f2d59] text-white text-xs font-black uppercase tracking-wider shadow-sm transition-colors">
                Submit Request
            </button>
        </div>
        <div class="sm:col-span-2 lg:col-span-4 space-y-1">
            <label for="corr_reason" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Reason</label>
            <input type="text" id="corr_reason" name="reason" value="{{ old('reason') }}" required placeholder="e.g. Forgot to clock out at end of shift"
                   class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold">
        </div>
    </form>
</div>

<!-- My Correction History -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">My Correction Requests</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Requested Times</th>
                    <th class="px-4 py-3">Reason</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Admin Notes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($corrections as $corr)
                    @php
                        $cBadge = match ($corr->status) {
                            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                        };
                    @endphp
                    <tr>
                        <td class="px-4 py-3 font-bold text-slate-800 whitespace-nowrap">{{ $corr->attendance_date->format('M d, Y') }}</td>
                        <td class="px-4 py-3 font-mono text-slate-600 whitespace-nowrap">
                            {{ $corr->requested_check_in ?: '-' }} &rarr; {{ $corr->requested_check_out ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $corr->reason }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase {{ $cBadge }}">{{ $corr->status }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-500">{{ $corr->admin_notes ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">No correction requests submitted yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
    function prefillCorrection(date, checkIn, checkOut) {
        const d = document.getElementById('corr_date');
        const i = document.getElementById('corr_in');
        const o = document.getElementById('corr_out');
        if (d) d.value = date || '';
        if (i) i.value = checkIn || '';
        if (o) o.value = checkOut || '';
        document.getElementById('correctionFormCard')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
</script>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Holidays (Recent &amp; Upcoming)</h3>
    </div>
    @if($holidays->isEmpty())
        <p class="p-5 text-xs text-slate-500">No holidays found in this window.</p>
    @else
        <div class="divide-y divide-slate-100">
            @foreach($holidays as $holiday)
                <div class="px-5 py-3 flex items-center justify-between text-xs">
                    <div>
                        <p class="font-bold text-slate-800">{{ $holiday->name }}</p>
                        <p class="text-[10px] text-slate-400">{{ $holiday->is_paid ? 'Paid (' . number_format($holiday->paid_hours, 1) . ' hrs)' : 'Unpaid' }}</p>
                    </div>
                    <span class="font-semibold text-amber-700">{{ $holiday->holiday_date->format('D, M d, Y') }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
