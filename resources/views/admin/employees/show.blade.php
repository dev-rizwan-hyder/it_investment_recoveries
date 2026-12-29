@extends('layouts.admin')

@push('styles')
<style>
    @media print {
        nav, header, aside, .no-print, a, button, .flex.items-center.justify-end {
            display: none !important;
        }
        body, main {
            background: white !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .lg\:ml-68 {
            margin-left: 0 !important;
        }
        .max-w-7xl, .w-full {
            max-width: 100% !important;
            width: 100% !important;
        }
        .grid {
            display: block !important;
        }
        .lg\:col-span-8, .lg\:col-span-4, .lg\:col-span-12 {
            width: 100% !important;
            display: block !important;
            margin-bottom: 20px !important;
        }
        .shadow-sm, .shadow-xl {
            box-shadow: none !important;
        }
        .border {
            border: 1px solid #e2e8f0 !important;
        }
        .rounded-\[2rem\], .rounded-3xl {
            border-radius: 0.5rem !important;
        }
    }
</style>
@endpush

@section('content')
<div class="min-h-screen bg-slate-50/80 p-4 sm:p-6 lg:p-8 antialiased text-slate-900 font-sans w-full">

    <!-- Top Action & Header Bar -->
    <div class="w-full mb-6 bg-white rounded-2xl border border-slate-200/80 shadow-sm px-6 py-5 flex flex-col md:flex-row md:items-center justify-between gap-4 no-print">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.employees.index') }}"
               class="h-10 w-10 flex items-center justify-center bg-slate-50 border border-slate-200 rounded-xl text-slate-500 hover:text-indigo-600 hover:border-indigo-200 hover:bg-indigo-50/50 transition-all"
               title="Back to Employees">
                <i class="fa-solid fa-chevron-left text-xs"></i>
            </a>
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900">Employee File</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                        {{ $employee->employee_id }}
                    </span>
                </div>
                <p class="text-xs font-medium text-slate-500 mt-0.5">Employee , Square integration, and signed policy records</p>
            </div>
        </div>

        <div class="flex items-center flex-wrap gap-3">
            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider px-3 py-1.5 rounded-lg border {{ $employee->is_resigned ? 'text-rose-700 bg-rose-50 border-rose-200' : 'text-emerald-700 bg-emerald-50 border-emerald-200' }}">
                <span class="w-2 h-2 rounded-full {{ $employee->is_resigned ? 'bg-rose-500' : 'bg-emerald-500' }}"></span>
                {{ $employee->is_resigned ? 'Offboarded' : 'Active Member' }}
            </span>

            <a href="{{ route('admin.employees.profile-report', $employee->id) }}"
               class="px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider rounded-xl hover:bg-slate-50 hover:border-slate-300 transition-all flex items-center shadow-sm">
                <i class="fa-solid fa-file-lines mr-2 text-slate-400"></i> Profile Report
            </a>

            <a href="{{ route('admin.employees.edit', $employee->id) }}"
               class="px-5 py-2.5 bg-indigo-600 text-white text-xs font-bold uppercase tracking-wider rounded-xl hover:bg-indigo-700 transition-all flex items-center shadow-sm">
                <i class="fa-solid fa-pen-to-square mr-2"></i> Edit Record
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="w-full mb-6 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-500"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->has('email') || $errors->has('login_account') || $errors->has('password'))
        <div class="w-full mb-6 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-rose-500"></i>
            <span>{{ $errors->first('login_account') ?: ($errors->first('email') ?: $errors->first('password')) }}</span>
        </div>
    @endif

    <!-- Main Full-Width Grid -->
    <div class="w-full grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left Sidebar Dossier -->
        <div class="lg:col-span-4 xl:col-span-3 space-y-6">

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="h-20 bg-gradient-to-r from-indigo-600 via-indigo-500 to-blue-600"></div>
                <div class="px-6 pb-6 -mt-12 flex flex-col items-center">
                    <div class="relative mb-4">
                        @if($employee->employee_picture)
                            @php
                                $pictureUrl = (strpos($employee->employee_picture, '/') !== false || strpos($employee->employee_picture, 'employees/') === 0)
                                    ? asset('storage/' . $employee->employee_picture)
                                    : asset('employee-profile/' . $employee->employee_picture);
                            @endphp
                            <img src="{{ $pictureUrl }}"
                                 class="w-28 h-28 rounded-2xl object-cover border-4 border-white shadow-md bg-white">
                        @else
                            @php
                                $bgColors = ['bg-indigo-600', 'bg-purple-600', 'bg-blue-600', 'bg-teal-600', 'bg-emerald-600', 'bg-pink-600', 'bg-amber-600'];
                                $bgIndex = crc32($employee->name) % count($bgColors);
                                $avatarBg = $bgColors[$bgIndex];
                            @endphp
                            <div class="w-28 h-28 rounded-2xl {{ $avatarBg }} flex items-center justify-center text-white text-4xl font-bold border-4 border-white shadow-md">
                                {{ strtoupper(substr($employee->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="absolute -bottom-1 -right-1 bg-white p-1 rounded-full shadow border border-slate-100">
                            <div class="w-3 h-3 rounded-full {{ $employee->is_resigned ? 'bg-slate-400' : 'bg-emerald-500' }}"></div>
                        </div>
                    </div>

                    <h2 class="text-lg font-extrabold text-slate-900 text-center">{{ $employee->name }}</h2>
                    <p class="text-xs font-semibold text-indigo-600 mt-1 uppercase tracking-wider text-center">
                        {{ data_get($employee->application_data, 'selected_policy_title', $employee->designation_id ?? 'Unassigned Role') }}
                    </p>
                    @if(data_get($employee->application_data, 'selected_policy_department'))
                        <span class="mt-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                            {{ data_get($employee->application_data, 'selected_policy_department') }}
                        </span>
                    @endif

                    <div class="w-full mt-5 pt-4 border-t border-slate-100 space-y-2 text-xs text-slate-500">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-400">Joined</span>
                            <span class="font-bold text-slate-700">{{ $employee->joining_date ? \Carbon\Carbon::parse($employee->joining_date)->format('d M Y') : '---' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-400">Created</span>
                            <span class="font-bold text-slate-700">{{ $employee->created_at->format('d M Y') }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-400">Updated</span>
                            <span class="font-bold text-slate-700">{{ $employee->updated_at->diffForHumans() }}</span>
                        </div>
                    </div>
                </div>
            </div>

            @include('admin.employees.partials.square-card')
            @include('admin.employees.partials.login-account-card')
        </div>

        <!-- Main Body Particulars -->
        <div class="lg:col-span-8 xl:col-span-9 space-y-6">

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 sm:px-8 py-5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs border border-indigo-100">
                            <i class="fa-solid fa-id-card"></i>
                        </span>
                        <h3 class="text-xs font-black text-slate-900 uppercase tracking-[0.18em]">Employee Particulars</h3>
                    </div>
                    <span class="text-[10px] font-black px-2.5 py-1 bg-indigo-50 text-indigo-700 border border-indigo-200/70 rounded-md uppercase tracking-wider">Confidential</span>
                </div>

                <div class="p-6 sm:p-8">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 text-sm">
                        <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-100">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Father's Name</label>
                            <p class="font-bold text-slate-800 leading-tight">{{ $employee->father_name ?: '---' }}</p>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-100">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">CNIC / ID Number</label>
                            <p class="font-bold text-slate-800">{{ $employee->cnic ?: '---' }}</p>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-100">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Date of Birth</label>
                            <p class="font-bold text-slate-800">{{ $employee->dob ?: '---' }}</p>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-100">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Email Address</label>
                            <p class="font-bold text-slate-800 break-all">{{ $employee->email }}</p>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-100">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Mobile Contact</label>
                            <p class="font-bold text-slate-800">{{ $employee->mobile_number ?: '---' }}</p>
                        </div>

                        <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-100">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Employee ID</label>
                            <p class="font-bold text-indigo-700">{{ $employee->employee_id }}</p>
                        </div>
                    </div>

                    @if($employee->comment)
                        <div class="mt-6 p-4 rounded-xl bg-amber-50/60 border border-amber-200/70 text-xs text-slate-700">
                            <span class="block text-[10px] font-black text-amber-700 uppercase tracking-wider mb-1">Notes / Comments</span>
                            <p class="font-medium leading-relaxed">{{ $employee->comment }}</p>
                        </div>
                    @endif
                </div>
            </div>

    <!-- Application Dossier Card -->
    @if($employee->application_data)
    @php
        $appData = $employee->application_data;
    @endphp
    <div id="applicationDossierCard" class="w-full bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 sm:px-8 py-5 border-b border-slate-100 flex items-center justify-between no-print bg-slate-50/50">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs border border-indigo-100">
                    <i class="fa-solid fa-file-signature"></i>
                </span>
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-[0.18em]">Employment Application & Policy</h3>
            </div>
            <button onclick="window.print()" class="text-xs bg-indigo-600 text-white px-4 py-2 rounded-xl hover:bg-indigo-700 transition font-bold shadow-sm flex items-center gap-1.5">
                <i class="fa-solid fa-print"></i> Print Application
            </button>
        </div>

        <div class="p-6 sm:p-8 space-y-8">
            <!-- Policy Details and Signature -->
            <div class="bg-slate-50/80 rounded-2xl p-6 border border-slate-200/70">
                <h4 class="text-xs font-black text-slate-900 mb-4 border-b border-slate-200 pb-2.5 uppercase tracking-wider">Policy Acknowledgment</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 text-sm mb-6">
                    <div>
                        <span class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">Policy Title</span>
                        <p class="font-bold text-slate-800 mt-1">{{ $appData['selected_policy_title'] ?? '---' }}</p>
                    </div>
                    <div>
                        <span class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">Department</span>
                        <p class="font-bold text-slate-800 mt-1">{{ $appData['selected_policy_department'] ?? '---' }}</p>
                    </div>
                    <div>
                        <span class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">Effective Date</span>
                        <p class="font-bold text-slate-800 mt-1">{{ $appData['policy_effective_date'] ?? '---' }}</p>
                    </div>
                    <div>
                        <span class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">Signed At</span>
                        <p class="font-bold text-slate-800 mt-1">{{ $appData['signed_at'] ?? '---' }}</p>
                    </div>
                </div>

                @if($policy)
                    <div class="mt-6 pt-6 border-t border-slate-200 space-y-4 text-xs text-slate-700 leading-relaxed max-h-96 overflow-y-auto bg-white p-5 rounded-xl border border-slate-200/60 shadow-inner">
                        <h5 class="font-bold text-slate-950 border-b pb-2 uppercase tracking-wider text-[10px]">Signed Policy Document Terms</h5>
                        
                        @if($policy->sections && count($policy->sections) > 0)
                            @foreach($policy->sections as $sec)
                                @if(!empty($sec['title']) && !empty($sec['content']))
                                    <div>
                                        <h6 class="font-bold text-slate-900 mb-1">{{ $sec['title'] }}</h6>
                                        @if(($sec['type'] ?? 'paragraph') === 'bullet')
                                            <ul class="list-disc pl-6 space-y-2 text-[11px] text-slate-600">
                                                @foreach(explode("\n", str_replace("\r", "", $sec['content'])) as $line)
                                                    @if(trim($line) !== '')
                                                        <li>{{ ltrim(trim($line), '•-* ') }}</li>
                                                    @endif
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="whitespace-pre-line text-[11px] text-slate-600">{{ $sec['content'] }}</p>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        @else
                            <!-- Fallback to Legacy Fields if sections JSON is empty -->
                            <!-- 1. Purpose -->
                            @if($policy->purpose)
                                <div>
                                    <h6 class="font-bold text-slate-900 mb-1">1. Purpose</h6>
                                    <p class="whitespace-pre-line text-[11px] text-slate-600">{{ $policy->purpose }}</p>
                                </div>
                            @endif

                            <!-- 2. Scope -->
                            @if($policy->scope)
                                <div>
                                    <h6 class="font-bold text-slate-900 mb-1">2. Scope</h6>
                                    <p class="whitespace-pre-line text-[11px] text-slate-600">{{ $policy->scope }}</p>
                                </div>
                            @endif

                            <!-- 3. Warehouse Objectives -->
                            @if($policy->objectives)
                                <div>
                                    <h6 class="font-bold text-slate-900 mb-1">3. Warehouse Objectives</h6>
                                    <p class="whitespace-pre-line text-[11px] text-slate-600">{{ $policy->objectives }}</p>
                                </div>
                            @endif

                            <!-- 4. Employee Responsibilities -->
                            @if($policy->responsibilities)
                                <div>
                                    <h6 class="font-bold text-slate-900 mb-1">4. Employee Responsibilities</h6>
                                    <p class="whitespace-pre-line text-[11px] text-slate-600">{{ $policy->responsibilities }}</p>
                                </div>
                            @endif

                            <!-- 5. Receiving Procedures -->
                            @if($policy->receiving_procedures)
                                <div>
                                    <h6 class="font-bold text-slate-900 mb-1">5. Receiving Procedures</h6>
                                    <p class="whitespace-pre-line text-[11px] text-slate-600">{{ $policy->receiving_procedures }}</p>
                                </div>
                            @endif

                            <!-- 6. Staging Procedures -->
                            @if($policy->staging_procedures)
                                <div>
                                    <h6 class="font-bold text-slate-900 mb-1">6. Staging Procedures</h6>
                                    <p class="whitespace-pre-line text-[11px] text-slate-600">{{ $policy->staging_procedures }}</p>
                                </div>
                            @endif

                            <!-- 7. Policy Violations -->
                            @if($policy->violations)
                                <div>
                                    <h6 class="font-bold text-slate-900 mb-1">7. Policy Violations</h6>
                                    <p class="whitespace-pre-line text-[11px] text-slate-600">{{ $policy->violations }}</p>
                                </div>
                            @endif

                            <!-- Legacy fallback -->
                            @if(!$policy->purpose && ($policy->content || $policy->description || $policy->body))
                                <div>
                                    <p class="whitespace-pre-line text-[11px] text-slate-600">{!! nl2br(e($policy->content ?? $policy->description ?? $policy->body)) !!}</p>
                                </div>
                            @endif
                        @endif
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mt-6 pt-6 border-t border-slate-200">
                    <!-- Employee Policy Signature -->
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase mb-2">Employee Signature</span>
                        @if(!empty($appData['policy_signature_path']))
                            <div class="border border-slate-200 bg-white rounded-xl p-4 inline-block shadow-sm">
                                <img src="{{ asset('employee-signature/' . basename($appData['policy_signature_path'])) }}" class="max-h-20 object-contain">
                            </div>
                        @else
                            <p class="text-xs font-bold text-rose-600 italic">Not Signed</p>
                        @endif
                    </div>

                    <!-- Manager Signature -->
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Manager Countersign</span>
                        <div class="mt-2 text-xs">
                            <p class="font-bold text-slate-700">Name: {{ $appData['policy_manager_name'] ?? 'Sal Daniel' }}</p>
                            <p class="font-serif italic font-bold text-slate-600 mt-1">Sig: {{ $appData['policy_manager_signature'] ?? 'Sal Daniel' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Application Details -->
            <div class="space-y-8">
                <h4 class="text-sm font-bold text-slate-900 border-b border-slate-200 pb-2 uppercase tracking-wide">Employment Application Details</h4>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
                    <div class="md:col-span-3">
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Primary Address</span>
                        <p class="font-bold text-slate-700 mt-0.5">
                            {{ $appData['address'] ?? '' }}, {{ $appData['city'] ?? '' }}, {{ $appData['state'] ?? '' }} {{ $appData['zip'] ?? '' }}
                        </p>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Legally Authorized to Work?</span>
                        <p class="font-bold text-slate-700 mt-0.5">{{ $appData['authorized_to_work'] ?? 'No' }}</p>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase">At Least 18 Years Old?</span>
                        <p class="font-bold text-slate-700 mt-0.5">{{ $appData['age_18_or_above'] ?? 'No' }}</p>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Worked for Us Before?</span>
                        <p class="font-bold text-slate-700 mt-0.5">
                            {{ $appData['worked_before'] ?? 'No' }} 
                            @if(!empty($appData['worked_before_when'])) (When: {{ $appData['worked_before_when'] }}) @endif
                        </p>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Valid Driver's License?</span>
                        <p class="font-bold text-slate-700 mt-0.5">
                            {{ $appData['valid_driver_license'] ?? 'No' }}
                            @if(!empty($appData['driver_license_number'])) (No: {{ $appData['driver_license_number'] }} - {{ $appData['state_issued'] ?? '' }}) @endif
                        </p>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Reliable Transportation?</span>
                        <p class="font-bold text-slate-700 mt-0.5">{{ $appData['reliable_transportation'] ?? 'No' }}</p>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Overtime Willingness?</span>
                        <p class="font-bold text-slate-700 mt-0.5">{{ $appData['overtime'] ?? 'No' }}</p>
                    </div>
                </div>

                <!-- Position details -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 border-t border-slate-100 pt-6 text-sm">
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Position Desired</span>
                        <p class="font-bold text-slate-700 mt-0.5">
                            @if(!empty($appData['position_desired']))
                                {{ is_array($appData['position_desired']) ? implode(', ', $appData['position_desired']) : $appData['position_desired'] }}
                            @else
                                ---
                            @endif
                            @if(!empty($appData['position_other'])) (Other: {{ $appData['position_other'] }}) @endif
                        </p>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Desired Pay Rate</span>
                        <p class="font-bold text-slate-700 mt-0.5">
                            {{ $appData['desired_pay_rate'] ?? '---' }}
                        </p>
                    </div>
                </div>

                <!-- Availability -->
                <div class="border-t border-slate-100 pt-6 text-sm">
                    <span class="block text-[9px] font-black text-slate-400 uppercase mb-1">Availability Schedule</span>
                    <p class="font-bold text-slate-700">
                        @if(!empty($appData['availability']))
                            {{ is_array($appData['availability']) ? implode(', ', $appData['availability']) : $appData['availability'] }}
                        @else
                            Not Specified
                        @endif
                    </p>
                </div>

                <!-- Education -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 border-t border-slate-100 pt-6 text-sm">
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase mb-2">High School</span>
                        <div class="bg-slate-50/50 p-4 rounded-xl border border-slate-200 space-y-1">
                            <p class="font-bold text-slate-700">Name: {{ data_get($appData, 'high_school.school_name') ?: '---' }}</p>
                            <p class="text-xs text-slate-500">Location: {{ data_get($appData, 'high_school.city_state') ?: '---' }}</p>
                            <p class="text-xs text-slate-500">Graduated: {{ data_get($appData, 'high_school.graduated') ?: '---' }} (Year: {{ data_get($appData, 'high_school.year') ?: '---' }})</p>
                        </div>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase mb-2">College / Trade School</span>
                        <div class="bg-slate-50/50 p-4 rounded-xl border border-slate-200 space-y-1">
                            <p class="font-bold text-slate-700">Name: {{ data_get($appData, 'college.school_name') ?: '---' }}</p>
                            <p class="text-xs text-slate-500">Degree: {{ data_get($appData, 'college.degree') ?: '---' }}</p>
                            <p class="text-xs text-slate-500">Graduated: {{ data_get($appData, 'college.graduated') ?: '---' }} (Year: {{ data_get($appData, 'college.year') ?: '---' }})</p>
                        </div>
                    </div>
                </div>

                <!-- Experience -->
                @if(!empty($appData['employers']))
                    <div class="border-t border-slate-100 pt-6 text-sm space-y-4">
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Work Experience</span>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @foreach($appData['employers'] as $idx => $employer)
                                @if(!empty($employer['company_name']))
                                    <div class="bg-slate-50/50 p-4 rounded-xl border border-slate-200/60 space-y-2">
                                        <div class="flex justify-between items-start">
                                            <p class="font-bold text-slate-700">{{ $employer['company_name'] }}</p>
                                            <span class="text-[9px] font-bold bg-slate-200 px-2 py-0.5 rounded text-slate-600">Supervisor: {{ $employer['supervisor'] ?? '---' }}</span>
                                        </div>
                                        <p class="text-xs text-slate-500 text-slate-500">Role: {{ $employer['position'] ?? '---' }} ({{ $employer['from'] ?? '' }} - {{ $employer['to'] ?? '' }})</p>
                                        <p class="text-xs text-slate-500 text-slate-500 italic">Responsibilities: {{ $employer['responsibilities'] ?? '---' }}</p>
                                        <p class="text-xs text-slate-500 italic">Reason for Leaving: {{ $employer['reason_for_leaving'] ?? '---' }}</p>
                                        <p class="text-xs text-slate-600 font-bold">Contact Allowed: {{ $employer['may_contact'] ?? 'No' }}</p>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Skills and Certifications -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 border-t border-slate-100 pt-6 text-sm">
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Technical Skills</span>
                        <p class="font-bold text-slate-700 mt-1">
                            @if(!empty($appData['skills']))
                                {{ is_array($appData['skills']) ? implode(', ', $appData['skills']) : $appData['skills'] }}
                            @else
                                Not specified
                            @endif
                            @if(!empty($appData['skills_other'])) (Other: {{ $appData['skills_other'] }}) @endif
                        </p>
                    </div>
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Certifications & Licenses</span>
                        <p class="font-bold text-slate-700 mt-1 whitespace-pre-line">{{ $appData['certifications'] ?? 'None listed' }}</p>
                    </div>
                </div>

                <!-- References -->
                @if(!empty($appData['references']))
                    <div class="border-t border-slate-100 pt-6 text-sm space-y-4">
                        <span class="block text-[9px] font-black text-slate-400 uppercase">Professional References</span>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @foreach($appData['references'] as $ref)
                                @if(!empty($ref['name']))
                                    <div class="bg-slate-50/50 p-4 rounded-xl border border-slate-200 space-y-1">
                                        <p class="font-bold text-slate-700">{{ $ref['name'] }} ({{ $ref['relationship'] ?? 'Reference' }})</p>
                                        <p class="text-xs text-slate-500">Phone: {{ $ref['phone'] ?? '---' }} | Email: {{ $ref['email'] ?? '---' }}</p>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Emergency Contact -->
                @if(!empty($appData['emergency_contact']))
                    <div class="border-t border-slate-100 pt-6 text-sm">
                        <span class="block text-[9px] font-black text-slate-400 uppercase mb-2">Emergency Contact</span>
                        <div class="bg-indigo-50/50 p-4 rounded-xl border border-indigo-100 inline-block space-y-1">
                            <p class="font-bold text-indigo-950">{{ data_get($appData, 'emergency_contact.name') ?: '---' }} ({{ data_get($appData, 'emergency_contact.relationship') ?: '---' }})</p>
                            <p class="text-xs text-indigo-800 font-bold">Phone: {{ data_get($appData, 'emergency_contact.phone') ?: '---' }}</p>
                        </div>
                    </div>
                @endif

                <!-- Applicant Statement & Signature -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 border-t border-slate-100 pt-6 text-sm">
                    <div>
                        <span class="block text-[9px] font-black text-slate-400 uppercase mb-2">Applicant Signature Acknowledgment</span>
                        @if(!empty($appData['applicant_signature_path']))
                            <div class="border border-slate-200 bg-white rounded-xl p-4 inline-block shadow-sm">
                                <img src="{{ asset('employee-signature/' . basename($appData['applicant_signature_path'])) }}" class="max-h-20 object-contain">
                            </div>
                            <p class="text-xs text-slate-400 mt-2">Signed on: {{ $appData['applicant_signature_date'] ?? '---' }}</p>
                        @else
                            <p class="text-xs font-bold text-rose-600 italic">Not Signed</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
        </div>
    </div>
</div>
@endsection