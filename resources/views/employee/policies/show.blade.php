@extends('employee.layouts.app')

@section('title', $policy->name . ' — Employee Portal')
@section('page_title', 'Policy Details')

@section('content')
<div class="flex items-center justify-between gap-3">
    <a href="{{ route('employee.policies.index') }}" class="text-xs font-bold text-[#153d77] hover:underline">
        <i class="fa-solid fa-arrow-left mr-1"></i> Back to Policies
    </a>
    @if($acknowledgment)
        <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
            <i class="fa-solid fa-circle-check mr-1"></i>
            Acknowledged on {{ $acknowledgment->acknowledged_at->timezone(config('hr.timezone', 'America/Denver'))->format('M d, Y h:i A') }}
        </span>
    @endif
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
    <div class="border-b border-slate-100 pb-4">
        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">{{ $policy->type ?: 'Policy' }} &bull; ID: {{ $policy->policy_id ?: $policy->id }}</p>
        <h2 class="text-xl font-black text-slate-900 mt-1">{{ $policy->name }}</h2>
        @if($policy->effective_date)
            <p class="text-xs text-slate-500 mt-1">Effective Date: {{ \Carbon\Carbon::parse($policy->effective_date)->format('M d, Y') }}</p>
        @endif
    </div>

    @php
        $fields = [
            'Purpose' => $policy->purpose,
            'Scope' => $policy->scope,
            'Objectives' => $policy->objectives,
            'Responsibilities' => $policy->responsibilities,
            'Safety' => $policy->safety,
            'Violations' => $policy->violations,
            'Employee Acknowledgment' => $policy->employee_acknowledgment,
        ];
    @endphp

    @foreach($fields as $label => $value)
        @if(!empty($value))
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-500 mb-1">{{ $label }}</h3>
                <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $value }}</p>
            </div>
        @endif
    @endforeach

    @if(!empty($policy->sections) && is_array($policy->sections))
        <div class="space-y-4 pt-2 border-t border-slate-100">
            @foreach($policy->sections as $section)
                @if(!empty($section['title']) || !empty($section['content']))
                    <div>
                        @if(!empty($section['title']))
                            <h3 class="text-xs font-black uppercase tracking-wider text-slate-700 mb-1">{{ $section['title'] }}</h3>
                        @endif
                        @if(!empty($section['content']))
                            <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $section['content'] }}</p>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    @if(!$acknowledgment)
        <div class="pt-5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-4">
            <p class="text-xs text-slate-500">By clicking below, you confirm that you have read and understood this policy.</p>
            <form method="POST" action="{{ route('employee.policies.acknowledge', $policy) }}">
                @csrf
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider shadow-sm transition-colors">
                    <i class="fa-solid fa-signature mr-1.5"></i> Acknowledge Policy
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
