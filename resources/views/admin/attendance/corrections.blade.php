@extends('layouts.admin')

@section('content')
<div class="w-full px-3 sm:px-5 py-4 space-y-5">
    @if(session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-xs font-bold">{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-xs font-bold">{{ session('warning') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-bold">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-black text-slate-900">Attendance Correction Requests</h1>
            <p class="text-xs text-slate-500 mt-0.5">Review employee punch correction requests. Pending: <span class="font-bold text-amber-600">{{ $pendingCount }}</span></p>
        </div>
        <div class="flex items-center gap-2 text-xs font-bold">
            @foreach(['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                <a href="{{ route('admin.attendance.corrections.index', array_filter(['status' => $key])) }}"
                   class="px-3 py-1.5 rounded-lg border {{ $status === $key ? 'bg-[#153d77] text-white border-[#153d77]' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Employee</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Requested Times</th>
                        <th class="px-4 py-3">Reason</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($corrections as $corr)
                        @php
                            $badge = match ($corr->status) {
                                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $corr->employee?->name ?: 'Unknown' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $corr->employee?->employee_id }}</div>
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-700 whitespace-nowrap">{{ $corr->attendance_date->format('M d, Y') }}</td>
                            <td class="px-4 py-3 font-mono text-slate-600 whitespace-nowrap">
                                {{ $corr->requested_check_in ?: '-' }} &rarr; {{ $corr->requested_check_out ?: '-' }}
                            </td>
                            <td class="px-4 py-3 text-slate-600 max-w-xs">{{ $corr->reason }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase {{ $badge }}">{{ $corr->status }}</span>
                                @if($corr->admin_notes)
                                    <div class="text-[10px] text-slate-400 mt-1">{{ $corr->admin_notes }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if($corr->status === 'pending')
                                    <div class="inline-flex flex-col sm:flex-row items-end sm:items-center gap-1.5">
                                        <form method="POST" action="{{ route('admin.attendance.corrections.approve', $corr) }}" class="inline-flex items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="admin_notes" placeholder="Optional note"
                                                   class="w-28 h-8 px-2 rounded-lg border border-slate-200 text-[11px]">
                                            <button type="submit" class="h-8 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.attendance.corrections.reject', $corr) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="h-8 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-[11px] font-bold">Reject</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-[10px] text-slate-400">
                                        {{ $corr->reviewer?->name ?: 'Admin' }} &bull; {{ optional($corr->reviewed_at)->format('M d, Y') }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">No attendance correction requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($corrections->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $corrections->links() }}</div>
        @endif
    </div>
</div>
@endsection
