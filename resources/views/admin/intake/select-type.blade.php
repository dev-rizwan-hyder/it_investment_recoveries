@extends('layouts.admin')

@section('content')
<div>
    <div class="w-full animate-in fade-in duration-300 p-2 md:p-0">
        {{-- Stepper Navigation (2 Steps) --}}
        <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-4 md:p-8 mb-6">
            @php $steps = ['Type', 'Details']; @endphp

            <div class="relative flex items-center justify-between w-full max-w-2xl mx-auto px-4 md:px-12">
                <div class="absolute top-4 md:top-5 left-12 right-12 h-[2px] bg-[#e2e8f0] -z-0">
                    <div class="h-full bg-[#10b981] transition-all duration-500" style="width: 0%;"></div>
                </div>

                @foreach ($steps as $index => $label)
                    @php $currentLoopStep = $index + 1; @endphp
                    <div class="relative z-10 flex flex-col items-center">
                        <div class="w-8 h-8 md:w-10 md:h-10 rounded-full flex items-center justify-center font-bold text-[12px] md:text-[14px] {{ $currentLoopStep === 1 ? 'bg-[#2563eb] text-white' : 'bg-[#f8fafc] border border-[#e2e8f0] text-[#94a3b8]' }}">
                            <span>{{ $currentLoopStep }}</span>
                        </div>
                        <span class="text-[9px] md:text-[11px] font-bold uppercase tracking-tighter md:tracking-widest mt-2 md:mt-3 whitespace-nowrap {{ $currentLoopStep === 1 ? 'text-[#2563eb]' : 'text-[#cbd5e1]' }}">
                            {{ $label }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- STEP 1: Select Intake Type (Zero JS / Direct Links) --}}
        <div class="bg-white rounded-xl shadow-sm border border-[#f1f5f9] p-6 md:p-12 mb-6">
            <h3 class="text-[16px] md:text-[18px] font-bold text-[#1e293b] mb-1">Select Intake Type</h3>
            <p class="text-[12px] md:text-[13px] text-[#94a3b8] mb-6 md:mb-10 font-medium">Please select the type of intake to help organize your items.</p>

            <div class="space-y-4 md:space-y-6">
                {{-- Row 1: 3 Intake Types --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 md:gap-6 text-center">
                    <a href="{{ route('admin.items-lot.intake.refurb') }}" class="block border border-[#f1f5f9] rounded-2xl p-6 md:p-8 transition-all hover:border-[#2563eb] hover:bg-[#f0f7ff]/40 shadow-sm">
                        <div class="w-12 h-12 md:w-16 md:h-16 bg-[#f8fafc] rounded-2xl flex items-center justify-center mx-auto mb-4 md:mb-6">
                            <i class="fas fa-tools text-[#2563eb] text-xl md:text-2xl"></i>
                        </div>
                        <h4 class="text-[14px] md:text-[16px] font-bold text-[#1e293b] mb-1">Refurb/E-commerce Intake</h4>
                        <p class="text-[11px] md:text-[12px] text-[#94a3b8] font-medium leading-relaxed">Items intended for refurbishing &amp; store.</p>
                    </a>

                    <a href="{{ route('admin.items-lot.intake.nist') }}" class="block border border-[#f1f5f9] rounded-2xl p-6 md:p-8 transition-all hover:border-[#ef4444] hover:bg-[#fef2f2]/40 shadow-sm">
                        <div class="w-12 h-12 md:w-16 md:h-16 bg-[#f8fafc] rounded-2xl flex items-center justify-center mx-auto mb-4 md:mb-6">
                            <i class="fas fa-eraser text-[#ef4444] text-xl md:text-2xl"></i>
                        </div>
                        <h4 class="text-[14px] md:text-[16px] font-bold text-[#1e293b] mb-1">Nist / Data Intake</h4>
                        <p class="text-[11px] md:text-[12px] text-[#94a3b8] font-medium leading-relaxed">Items for data wiping &amp; shredding.</p>
                    </a>

                    <a href="{{ route('admin.items-lot.intake.it-assets') }}" class="block border border-[#f1f5f9] rounded-2xl p-6 md:p-8 transition-all hover:border-[#8b5cf6] hover:bg-[#f5f3ff]/40 shadow-sm">
                        <div class="w-12 h-12 md:w-16 md:h-16 bg-[#f8fafc] rounded-2xl flex items-center justify-center mx-auto mb-4 md:mb-6">
                            <i class="fas fa-desktop text-[#8b5cf6] text-xl md:text-2xl"></i>
                        </div>
                        <h4 class="text-[14px] md:text-[16px] font-bold text-[#1e293b] mb-1">IT Assets Intake</h4>
                        <p class="text-[11px] md:text-[12px] text-[#94a3b8] font-medium leading-relaxed">Items for IT asset management.</p>
                    </a>
                </div>

                {{-- Row 2: 3 Intake Types --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 md:gap-6 text-center">
                    <a href="{{ route('admin.items-lot.intake.repair') }}" class="block border border-[#f1f5f9] rounded-2xl p-6 md:p-8 transition-all hover:border-[#f59e0b] hover:bg-[#fffbeb]/40 shadow-sm">
                        <div class="w-12 h-12 md:w-16 md:h-16 bg-[#f8fafc] rounded-2xl flex items-center justify-center mx-auto mb-4 md:mb-6">
                            <i class="fas fa-wrench text-[#f59e0b] text-xl md:text-2xl"></i>
                        </div>
                        <h4 class="text-[14px] md:text-[16px] font-bold text-[#1e293b] mb-1">Repair Intake</h4>
                        <p class="text-[11px] md:text-[12px] text-[#94a3b8] font-medium leading-relaxed">Items for diagnostics, repair &amp; servicing.</p>
                    </a>

                    <a href="{{ route('admin.items-lot.intake.universal-waste') }}" class="block border border-[#f1f5f9] rounded-2xl p-6 md:p-8 transition-all hover:border-[#10b981] hover:bg-[#f0fdf4]/40 shadow-sm">
                        <div class="w-12 h-12 md:w-16 md:h-16 bg-[#f8fafc] rounded-2xl flex items-center justify-center mx-auto mb-4 md:mb-6">
                            <i class="fas fa-recycle text-[#10b981] text-xl md:text-2xl"></i>
                        </div>
                        <h4 class="text-[14px] md:text-[16px] font-bold text-[#1e293b] mb-1">Universal Waste Intake</h4>
                        <p class="text-[11px] md:text-[12px] text-[#94a3b8] font-medium leading-relaxed">Items for recycling/processing.</p>
                    </a>

                    <a href="{{ route('admin.items-lot.intake.consignment') }}" class="block border border-[#f1f5f9] rounded-2xl p-6 md:p-8 transition-all hover:border-[#0d9488] hover:bg-[#f0fdfa]/40 shadow-sm">
                        <div class="w-12 h-12 md:w-16 md:h-16 bg-[#f8fafc] rounded-2xl flex items-center justify-center mx-auto mb-4 md:mb-6">
                            <i class="fas fa-handshake text-[#0d9488] text-xl md:text-2xl"></i>
                        </div>
                        <h4 class="text-[14px] md:text-[16px] font-bold text-[#1e293b] mb-1">Consignment Intake</h4>
                        <p class="text-[11px] md:text-[12px] text-[#94a3b8] font-medium leading-relaxed">Client-owned items sold on consignment.</p>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
