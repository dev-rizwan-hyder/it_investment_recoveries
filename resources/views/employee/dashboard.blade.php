@extends('employee.layouts.app')

@section('title', 'Dashboard — Employee Portal')
@section('page_title', 'My Dashboard')

@section('content')
@php
    $statusMeta = match ($clockStatus['status']) {
        'clocked_in' => ['label' => 'Clocked In', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'icon' => 'fa-circle-play'],
        'on_break' => ['label' => 'On Break' . ($clockStatus['break_is_paid'] ? ' (Paid)' : ' (Unpaid)'), 'badge' => 'bg-amber-50 text-amber-700 border-amber-200', 'icon' => 'fa-mug-hot'],
        'clocked_out' => ['label' => 'Clocked Out', 'badge' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => 'fa-circle-stop'],
        default => ['label' => 'Not Clocked In', 'badge' => 'bg-rose-50 text-rose-700 border-rose-200', 'icon' => 'fa-clock'],
    };
@endphp

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Welcome back</p>
        <h2 class="text-xl font-black text-slate-900 mt-0.5">{{ $employee->name }}</h2>
        <div class="mt-2 inline-flex items-center gap-2 px-3 py-1 rounded-full border text-xs font-bold {{ $statusMeta['badge'] }}">
            <i class="fa-solid {{ $statusMeta['icon'] }}"></i>
            <span>{{ $statusMeta['label'] }}</span>
            <span class="text-slate-400">&bull;</span>
            <span>Today: {{ $clockStatus['worked_formatted'] }}</span>
        </div>
    </div>
    <a href="{{ route('employee.clock') }}"
       class="px-5 py-2.5 rounded-xl bg-[#153d77] hover:bg-[#0f2d59] text-white text-xs font-black uppercase tracking-wider shadow-sm inline-flex items-center gap-2 transition-colors">
        <i class="fa-solid fa-clock"></i> Open Time Clock
    </a>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">This Week Hours</p>
        <p class="text-2xl font-black text-slate-900 mt-1">{{ $weekHoursFormatted }}</p>
        <p class="text-[10px] text-slate-400 font-semibold mt-1">{{ $weekStart }} – {{ $weekEnd }}</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Leave Allowance</p>
        <p class="text-2xl font-black text-[#153d77] mt-1">{{ number_format((float) ($employee->total_leaves ?? 0), 1) }} hrs</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Used Leaves</p>
        <p class="text-2xl font-black text-amber-600 mt-1">{{ number_format((float) ($employee->used_leaves ?? 0), 1) }} hrs</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Remaining Leaves</p>
        <p class="text-2xl font-black text-emerald-600 mt-1">{{ number_format((float) ($employee->remaining_leaves ?? 0), 1) }} hrs</p>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Upcoming Holidays</h3>
        <a href="{{ route('employee.attendance') }}" class="text-[11px] font-bold text-[#153d77] hover:underline">View Attendance</a>
    </div>
    @if($upcomingHolidays->isEmpty())
        <p class="p-5 text-xs text-slate-500">No upcoming holidays scheduled.</p>
    @else
        <div class="divide-y divide-slate-100">
            @foreach($upcomingHolidays as $holiday)
                <div class="px-5 py-3 flex items-center justify-between gap-3 text-xs">
                    <div>
                        <p class="font-bold text-slate-800">{{ $holiday->name }}</p>
                        <p class="text-[10px] text-slate-400">{{ $holiday->is_paid ? 'Paid Holiday (' . number_format($holiday->paid_hours, 1) . ' hrs)' : 'Unpaid Holiday' }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 font-bold">
                        {{ $holiday->holiday_date->format('D, M d, Y') }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
