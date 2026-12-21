@extends('layouts.admin')

@section('content')
<div class="w-full px-3 sm:px-5 py-4 space-y-5">
    @if(session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
            <i class="fas fa-check-circle text-emerald-500"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
            <i class="fas fa-exclamation-circle text-rose-500"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Header -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-black text-slate-900 tracking-tight">Leaves &amp; PTO Management</h1>
            <p class="text-xs text-slate-500 font-medium mt-0.5">Track paid, sick, and unpaid leave requests. Approved paid leaves feed into payroll at regular rate.</p>
        </div>
        <a href="{{ route('admin.leaves.create') }}"
           class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black uppercase tracking-wider shadow-sm inline-flex items-center gap-2 transition-colors">
            <i class="fas fa-plus"></i> Request Leave
        </a>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pending Requests</p>
            <p class="text-2xl font-black text-amber-600 mt-1">{{ $stats['pending'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Approved</p>
            <p class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['approved'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Rejected</p>
            <p class="text-2xl font-black text-rose-600 mt-1">{{ $stats['rejected'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Approved Leave Hours</p>
            <p class="text-2xl font-black text-indigo-700 mt-1">{{ number_format($stats['approved_hours'], 2) }}h</p>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" action="{{ route('admin.leaves.index') }}"
          class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="lg:col-span-4 space-y-1">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Employee</label>
            <select name="employee_id" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-indigo-500 focus:bg-white">
                <option value="">All Employees</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" @selected($employeeId == $emp->id)>{{ $emp->name }} ({{ $emp->employee_id }})</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-3 space-y-1">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Type</label>
            <select name="type" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-indigo-500 focus:bg-white">
                <option value="">All Types</option>
                <option value="paid" @selected($type === 'paid')>Paid PTO</option>
                <option value="sick" @selected($type === 'sick')>Sick Leave</option>
                <option value="unpaid" @selected($type === 'unpaid')>Unpaid Leave</option>
            </select>
        </div>
        <div class="lg:col-span-3 space-y-1">
            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Status</label>
            <select name="status" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-indigo-500 focus:bg-white">
                <option value="">All Statuses</option>
                <option value="pending" @selected($status === 'pending')>Pending</option>
                <option value="approved" @selected($status === 'approved')>Approved</option>
                <option value="rejected" @selected($status === 'rejected')>Rejected</option>
            </select>
        </div>
        <div class="lg:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 h-10 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">Filter</button>
            <a href="{{ route('admin.leaves.index') }}" class="h-10 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold inline-flex items-center">Reset</a>
        </div>
    </form>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Employee</th>
                        <th class="px-5 py-3.5">Type</th>
                        <th class="px-5 py-3.5">Dates</th>
                        <th class="px-5 py-3.5 text-right">Hours</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Notes</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($leaves as $leave)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $leave->employee?->name ?? 'Unknown' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $leave->employee?->employee_id }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase
                                    {{ $leave->type === 'paid' ? 'bg-indigo-50 text-indigo-700' : ($leave->type === 'sick' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                    {{ $leave->type }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700">
                                {{ $leave->start_date->format('M d, Y') }}
                                @if(!$leave->start_date->equalTo($leave->end_date))
                                    &rarr; {{ $leave->end_date->format('M d, Y') }}
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right font-black text-slate-900">{{ number_format((float) $leave->hours, 2) }}h</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase
                                    {{ $leave->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($leave->status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                    {{ $leave->status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-500 max-w-xs truncate">{{ $leave->notes ?: '---' }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($leave->status !== 'approved')
                                        <form method="POST" action="{{ route('admin.leaves.approve', $leave) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold">Approve</button>
                                        </form>
                                    @endif
                                    @if($leave->status !== 'rejected')
                                        <form method="POST" action="{{ route('admin.leaves.reject', $leave) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-bold">Reject</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.leaves.destroy', $leave) }}" onsubmit="return confirm('Delete this leave request?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-bold">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400 font-semibold">No leave requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($leaves->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100">
                {{ $leaves->links('pagination::simple-tailwind') }}
            </div>
        @endif
    </div>
</div>
@endsection
