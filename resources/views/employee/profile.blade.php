@extends('employee.layouts.app')

@section('title', 'My Profile — Employee Portal')
@section('page_title', 'My Profile')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 mb-4">Employment Details (Read-Only)</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Name</p>
            <p class="font-bold text-slate-900 mt-1">{{ $employee->name }}</p>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Employee ID</p>
            <p class="font-bold text-slate-900 mt-1">{{ $employee->employee_id }}</p>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Email</p>
            <p class="font-bold text-slate-900 mt-1 break-all">{{ $employee->email }}</p>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Department</p>
            <p class="font-bold text-slate-900 mt-1">{{ $employee->department?->department ?: '-' }}</p>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Joining Date</p>
            <p class="font-bold text-slate-900 mt-1">{{ $employee->joining_date ? \Carbon\Carbon::parse($employee->joining_date)->format('M d, Y') : '-' }}</p>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Square Sync Status</p>
            <p class="mt-1">
                @if($employee->square_team_member_id)
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Linked</span>
                @else
                    <span class="px-2 py-0.5 rounded-md bg-slate-200 text-slate-600 text-[10px] font-bold">Not linked</span>
                @endif
            </p>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-4 mt-4 text-xs">
        <div class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-100">
            <p class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Total Leaves</p>
            <p class="text-lg font-black text-slate-900 mt-0.5">{{ number_format((float) ($employee->total_leaves ?? 0), 1) }} hrs</p>
        </div>
        <div class="p-3.5 rounded-xl bg-amber-50/60 border border-amber-100">
            <p class="text-[10px] font-bold uppercase tracking-wider text-amber-600">Used Leaves</p>
            <p class="text-lg font-black text-slate-900 mt-0.5">{{ number_format((float) ($employee->used_leaves ?? 0), 1) }} hrs</p>
        </div>
        <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-100">
            <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Remaining Leaves</p>
            <p class="text-lg font-black text-slate-900 mt-0.5">{{ number_format((float) ($employee->remaining_leaves ?? 0), 1) }} hrs</p>
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 mb-4">Personal Contact Details</h3>

    @if($errors->any())
        <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('employee.profile.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1">
                <label for="mobile_number" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Mobile Number</label>
                <input type="text" id="mobile_number" name="mobile_number" value="{{ old('mobile_number', $employee->mobile_number) }}"
                       class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs font-semibold">
            </div>
            <div class="space-y-1">
                <label for="dob" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Date of Birth</label>
                <input type="date" id="dob" name="dob" value="{{ old('dob', $employee->dob ? substr((string) $employee->dob, 0, 10) : '') }}"
                       class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs font-semibold">
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100">
            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-3">Emergency Contact</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1">
                    <label for="emergency_contact_name" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Contact Name</label>
                    <input type="text" id="emergency_contact_name" name="emergency_contact_name" value="{{ old('emergency_contact_name', $emergencyContact['name']) }}"
                           class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs font-semibold">
                </div>
                <div class="space-y-1">
                    <label for="emergency_contact_phone" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Contact Phone</label>
                    <input type="text" id="emergency_contact_phone" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $emergencyContact['phone']) }}"
                           class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs font-semibold">
                </div>
                <div class="space-y-1">
                    <label for="emergency_contact_relation" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Relationship</label>
                    <input type="text" id="emergency_contact_relation" name="emergency_contact_relation" value="{{ old('emergency_contact_relation', $emergencyContact['relation']) }}"
                           class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs font-semibold">
                </div>
            </div>
        </div>

        <div class="pt-2">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#153d77] hover:bg-[#0f2d59] text-white text-xs font-black uppercase tracking-wider shadow-sm transition-colors">
                Save Profile Changes
            </button>
        </div>
    </form>
</div>
@endsection
