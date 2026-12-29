@extends('employee.layouts.app')

@section('title', 'My Policies — Employee Portal')
@section('page_title', 'Company Policies')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Policies &amp; Acknowledgments</h3>
        <p class="text-[11px] text-slate-400 mt-0.5">Please review and acknowledge all active company policies.</p>
    </div>

    <div class="divide-y divide-slate-100">
        @forelse($policies as $policy)
            @php $ack = $acknowledgments->get($policy->id); @endphp
            <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3 hover:bg-slate-50/70">
                <div class="min-w-0">
                    <a href="{{ route('employee.policies.show', $policy) }}" class="text-sm font-bold text-slate-900 hover:text-[#153d77]">
                        {{ $policy->name }}
                    </a>
                    <div class="text-[11px] text-slate-400 mt-0.5 flex flex-wrap items-center gap-2">
                        <span>{{ $policy->type ?: 'Policy' }}</span>
                        @if($policy->department)
                            <span>&bull; {{ $policy->department }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    @if($ack)
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                            Acknowledged on {{ $ack->acknowledged_at->timezone(config('hr.timezone', 'America/Denver'))->format('M d, Y') }}
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">
                            Pending
                        </span>
                    @endif
                    <a href="{{ route('employee.policies.show', $policy) }}"
                       class="px-3 py-1.5 rounded-lg bg-[#153d77] hover:bg-[#0f2d59] text-white text-[11px] font-bold">
                        {{ $ack ? 'View' : 'Review & Sign' }}
                    </a>
                </div>
            </div>
        @empty
            <p class="p-6 text-center text-xs text-slate-500">No policies published yet.</p>
        @endforelse
    </div>
</div>
@endsection
