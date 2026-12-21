@extends('layouts.admin')

@section('content')
<div class="p-6 lg:p-8 bg-slate-50/50 min-h-screen space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Company Holidays</h1>
            <p class="text-sm text-slate-500 font-medium">Configure paid holidays &amp; worked-holiday multipliers used automatically in payroll calculations.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('admin.hr.holidays.index') }}" class="flex items-center gap-2">
                <select name="year" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-700">
                    @for($y = now()->year - 1; $y <= now()->year + 2; $y++)
                        <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                    @endfor
                </select>
            </form>
            <form method="POST" action="{{ route('admin.hr.holidays.seed-us') }}">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">
                <button type="submit" class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-sm">
                    <i class="fas fa-calendar-plus mr-1.5"></i> Add US Holidays ({{ $year }})
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-sm font-bold text-emerald-700">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-sm font-bold text-rose-700">
            @foreach($errors->all() as $err)<p>{{ $err }}</p>@endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm h-fit">
            <h2 class="text-sm font-black text-slate-800 uppercase tracking-wider mb-4">Add Holiday</h2>
            <form method="POST" action="{{ route('admin.hr.holidays.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Holiday Name</label>
                    <input type="text" name="name" required placeholder="e.g. Christmas Day"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Date</label>
                    <input type="date" name="holiday_date" required value="{{ $year }}-12-25"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Paid Hours (Off)</label>
                        <input type="number" step="0.5" min="0" max="24" name="paid_hours" value="8" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Worked Multiplier</label>
                        <input type="number" step="0.1" min="1" max="5" name="worked_multiplier" value="1.5" required
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                    <input type="checkbox" name="is_paid" value="1" checked class="rounded border-slate-300">
                    Paid Holiday (include in salary even if employee doesn't clock in)
                </label>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Notes (Optional)</label>
                    <input type="text" name="notes" placeholder="Optional note"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl">
                    Save Holiday
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-black text-slate-500 uppercase tracking-wider">
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Holiday</th>
                        <th class="px-5 py-3.5">Type</th>
                        <th class="px-5 py-3.5">Paid Off Hrs</th>
                        <th class="px-5 py-3.5">Worked Rate</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($holidays as $h)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-bold text-slate-800 whitespace-nowrap">{{ $h->holiday_date->format('D, d M Y') }}</td>
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-slate-900">{{ $h->name }}</div>
                                @if($h->notes)<div class="text-xs text-slate-400">{{ $h->notes }}</div>@endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $h->is_paid ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $h->is_paid ? 'Paid' : 'Unpaid' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700">{{ $h->is_paid ? number_format($h->paid_hours, 1) . 'h' : '-' }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700">{{ number_format($h->worked_multiplier, 2) }}x</td>
                            <td class="px-5 py-3.5 text-right">
                                <form method="POST" action="{{ route('admin.hr.holidays.destroy', $h) }}" class="inline" onsubmit="return confirm('Delete this holiday?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400 font-medium">
                                No holidays configured for {{ $year }}. Click "Add US Holidays ({{ $year }})" or add one on the left.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
