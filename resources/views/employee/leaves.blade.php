@extends('employee.layouts.app')

@section('title', 'My Leaves — Employee Portal')
@section('page_title', 'My Leaves & PTO')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Allowance</p>
        <p class="text-2xl font-black text-[#153d77] mt-1">{{ number_format((float) ($employee->total_leaves ?? 0), 1) }} hrs</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Used</p>
        <p class="text-2xl font-black text-amber-600 mt-1">{{ number_format((float) ($employee->used_leaves ?? 0), 1) }} hrs</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Remaining</p>
        <p class="text-2xl font-black text-emerald-600 mt-1">{{ number_format((float) ($employee->remaining_leaves ?? 0), 1) }} hrs</p>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 mb-4">Request Leave</h3>

    @if($errors->any())
        <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('employee.leaves.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
        @csrf
        <div class="space-y-1">
            <label for="type" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Type</label>
            <select id="type" name="type" required class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold">
                <option value="paid" @selected(old('type') === 'paid')>Paid Time Off</option>
                <option value="sick" @selected(old('type') === 'sick')>Sick Leave</option>
                <option value="unpaid" @selected(old('type') === 'unpaid')>Unpaid Leave</option>
            </select>
        </div>
        <div class="space-y-1">
            <label for="start_date" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Start Date</label>
            <input type="date" id="start_date" name="start_date" value="{{ old('start_date') }}" required
                   class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold">
        </div>
        <div class="space-y-1">
            <label for="end_date" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">End Date</label>
            <input type="date" id="end_date" name="end_date" value="{{ old('end_date') }}" required
                   class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold">
        </div>
        <div class="space-y-1">
            <label for="hours" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Total Hours</label>
            <input type="number" step="0.25" min="0.25" max="999" id="hours" name="hours" value="{{ old('hours', '8') }}" required
                   class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold">
        </div>
        <div class="sm:col-span-2 lg:col-span-3 space-y-1">
            <label for="notes" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Notes (optional)</label>
            <input type="text" id="notes" name="notes" value="{{ old('notes') }}" placeholder="Reason or scheduling note..."
                   class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold">
        </div>
        <div>
            <button type="submit" class="w-full h-10 px-4 rounded-xl bg-[#153d77] hover:bg-[#0f2d59] text-white text-xs font-black uppercase tracking-wider shadow-sm transition-colors">
                Submit Request
            </button>
        </div>
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">My Leave History</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Dates</th>
                    <th class="px-4 py-3 text-right">Hours</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Notes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($leaves as $leave)
                    @php
                        $badge = match ($leave->status) {
                            'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                        };
                    @endphp
                    <tr>
                        <td class="px-4 py-3 font-bold text-slate-800 uppercase">{{ $leave->type }}</td>
                        <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $leave->start_date->format('M d, Y') }} – {{ $leave->end_date->format('M d, Y') }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-slate-700">{{ number_format((float) $leave->hours, 2) }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase {{ $badge }}">{{ $leave->status }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-500">{{ $leave->notes ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">You have no leave requests yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($leaves->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $leaves->links() }}</div>
    @endif
</div>
@endsection
