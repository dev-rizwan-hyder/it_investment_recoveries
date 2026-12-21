@extends('layouts.admin')

@section('content')
<div class="w-full px-3 sm:px-5 py-4 max-w-3xl mx-auto space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-black text-slate-900 tracking-tight">New Leave / PTO Request</h1>
            <p class="text-xs text-slate-500 font-medium mt-0.5">Submit a leave request for approval. Paid &amp; sick leaves update employee leave balances upon approval.</p>
        </div>
        <a href="{{ route('admin.leaves.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
            Back to Leaves
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-bold space-y-1">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.leaves.store') }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">Employee *</label>
                <select name="employee_id" required class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-indigo-500 focus:bg-white">
                    <option value="">Select Employee...</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" @selected(old('employee_id') == $emp->id)>
                            {{ $emp->name }} ({{ $emp->employee_id }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">Leave Type *</label>
                <select name="type" required class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-indigo-500 focus:bg-white">
                    <option value="paid" @selected(old('type') === 'paid')>Paid PTO</option>
                    <option value="sick" @selected(old('type') === 'sick')>Sick Leave (Paid)</option>
                    <option value="unpaid" @selected(old('type') === 'unpaid')>Unpaid Leave</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">Start Date *</label>
                <input type="date" name="start_date" value="{{ old('start_date', now(config('hr.timezone'))->toDateString()) }}" required
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-indigo-500 focus:bg-white">
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">End Date *</label>
                <input type="date" name="end_date" value="{{ old('end_date', now(config('hr.timezone'))->toDateString()) }}" required
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-indigo-500 focus:bg-white">
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">Total Hours *</label>
                <input type="number" step="0.25" min="0.25" max="999" name="hours" value="{{ old('hours', '8.00') }}" required
                    class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-indigo-500 focus:bg-white">
            </div>
        </div>

        <div class="space-y-1">
            <label class="block text-xs font-bold text-slate-700">Notes</label>
            <textarea name="notes" rows="3" class="w-full p-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold outline-none focus:border-indigo-500 focus:bg-white" placeholder="Optional reason or details...">{{ old('notes') }}</textarea>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('admin.leaves.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">Cancel</a>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black uppercase tracking-wider shadow-sm">
                Submit Request
            </button>
        </div>
    </form>
</div>
@endsection
