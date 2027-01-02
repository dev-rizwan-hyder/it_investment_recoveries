@extends('layouts.admin')

@section('content')
<div class="w-full animate-in fade-in duration-500 px-8 py-6">
    <div class="mb-8">
        <h1 class="text-[28px] font-bold text-[#1e293b] tracking-tight">Settings</h1>
        <p class="text-[14px] text-[#64748b] font-medium mt-1">Manage system configuration and preferences</p>
    </div>

    <div class="flex items-center gap-10 border-b border-slate-200 mb-8">
        <button class="pb-4 text-[14px] font-bold text-[#2563eb] border-b-2 border-[#2563eb] flex items-center gap-2">
            <i class="fas fa-cog text-xs"></i> General
        </button>
        <button class="pb-4 text-[14px] font-bold text-[#94a3b8] hover:text-[#64748b] flex items-center gap-2 transition-colors">
            <i class="fas fa-link text-xs"></i> Integrations
        </button>
        <button class="pb-4 text-[14px] font-bold text-[#94a3b8] hover:text-[#64748b] flex items-center gap-2 transition-colors">
            <i class="fas fa-users text-xs"></i> Users
        </button>
        <button class="pb-4 text-[14px] font-bold text-[#94a3b8] hover:text-[#64748b] flex items-center gap-2 transition-colors">
            <i class="fas fa-bell text-xs"></i> Notifications
        </button>
    </div>

    <div class="space-y-12">
        <section>
            <h3 class="text-[18px] font-bold text-[#1e293b] mb-4">Account Information</h3>
            <div class="bg-white rounded-xl border border-slate-100 divide-y divide-slate-100 shadow-sm">
                <div class="flex justify-between items-center p-5">
                    <span class="text-[14px] font-medium text-slate-500">Email</span>
                    <span class="text-[14px] font-medium text-slate-700">{{ auth()->user()->email ?? 'sal@it-investmentrecoveries.com' }}</span>
                </div>
                <div class="flex justify-between items-center p-5">
                    <span class="text-[14px] font-medium text-slate-500">Name</span>
                    <span class="text-[14px] font-medium text-slate-700">{{ auth()->user()->name ?? 'Sal' }}</span>
                </div>
                <div class="flex justify-between items-center p-5">
                    <span class="text-[14px] font-medium text-slate-500">Role</span>
                    <span class="bg-blue-50 text-[#2563eb] px-3 py-1 rounded-lg text-[11px] font-black uppercase tracking-wider">{{ ucfirst(auth()->user()->role ?? 'Admin') }}</span>
                </div>
            </div>
        </section>

        <section id="change-password-section">
            <h3 class="text-[18px] font-bold text-[#1e293b] mb-4">Change Admin Password</h3>
            <div class="bg-white rounded-xl border border-slate-100 shadow-sm p-6 space-y-5">
                @if(session('password_success'))
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 text-sm font-semibold flex items-center gap-2">
                        <i class="fas fa-check-circle"></i>
                        <span>{{ session('password_success') }}</span>
                    </div>
                @endif

                @if(session('secret_success'))
                    <div class="rounded-xl bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 text-sm font-semibold flex items-center gap-2">
                        <i class="fas fa-unlock"></i>
                        <span>{{ session('secret_success') }}</span>
                    </div>
                @endif

                @if($errors->has('secret_code') || $errors->has('new_password'))
                    <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 text-sm font-semibold space-y-1">
                        @foreach($errors->all() as $error)
                            <div class="flex items-center gap-2">
                                <i class="fas fa-exclamation-circle"></i>
                                <span>{{ $error }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div id="secret-feedback" class="hidden rounded-xl px-4 py-3 text-sm font-semibold border"></div>

                {{-- Step 1: Verify Secret Code --}}
                <form id="verify-secret-form" method="POST" action="{{ route('admin.settings.verify-secret') }}" class="{{ !empty($secretVerified) ? 'hidden' : '' }} space-y-4">
                    @csrf
                    <div>
                        <label for="secret_code" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Step 1: Enter Secret Code
                        </label>
                        <p class="text-xs text-slate-400 mb-2">Enter the authorized secret code to unlock the admin password change form.</p>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <input type="password" id="secret_code" name="secret_code" required autocomplete="off"
                                placeholder="Enter secret code"
                                class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-800 bg-slate-50 focus:bg-white focus:border-[#2563eb] focus:outline-none">
                            <button type="submit" id="verify-secret-btn"
                                class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-sm font-bold transition-colors flex items-center justify-center gap-2 shrink-0 cursor-pointer">
                                <i class="fas fa-shield-alt text-xs"></i> Verify Code
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Step 2: Change Password Form (unlocked after secret verification) --}}
                <form id="change-password-form" method="POST" action="{{ route('admin.settings.password') }}" class="{{ !empty($secretVerified) ? '' : 'hidden' }} space-y-4">
                    @csrf
                    <div class="flex items-center gap-2 text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
                        <i class="fas fa-lock-open"></i>
                        <span>Secret code verified. Enter your new admin password below.</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="new_password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                New Password
                            </label>
                            <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password"
                                placeholder="Minimum 8 characters"
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-800 bg-slate-50 focus:bg-white focus:border-[#2563eb] focus:outline-none">
                        </div>
                        <div>
                            <label for="new_password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                Confirm New Password
                            </label>
                            <input type="password" id="new_password_confirmation" name="new_password_confirmation" required minlength="8" autocomplete="new-password"
                                placeholder="Re-enter new password"
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-800 bg-slate-50 focus:bg-white focus:border-[#2563eb] focus:outline-none">
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-[#2563eb] hover:bg-blue-700 text-white text-sm font-bold shadow-sm transition-colors flex items-center gap-2 cursor-pointer">
                            <i class="fas fa-key text-xs"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section>
            <h3 class="text-[18px] font-bold text-[#1e293b] mb-4">System Information</h3>
            <div class="bg-white rounded-xl border border-slate-100 divide-y divide-slate-100 shadow-sm">
                <div class="flex justify-between items-center p-5">
                    <span class="text-[14px] font-medium text-slate-500">Application Version</span>
                    <span class="text-[14px] font-medium text-slate-700">1.0.0</span>
                </div>
                <div class="flex justify-between items-center p-5">
                    <span class="text-[14px] font-medium text-slate-500">Environment</span>
                    <span class="text-[14px] font-medium text-slate-700">Production</span>
                </div>
            </div>
        </section>

        <section>
            <h3 class="text-[18px] font-bold text-[#1e293b] mb-4">Preferences</h3>
            <div class="bg-white rounded-xl border border-slate-100 divide-y divide-slate-100 shadow-sm">
                <div class="flex justify-between items-center p-6">
                    <div>
                        <p class="text-[15px] font-bold text-slate-800">Dark Mode</p>
                        <p class="text-[12px] text-slate-400">Switch to dark theme</p>
                    </div>
                    <button class="w-12 h-6 bg-slate-200 rounded-full relative transition-colors">
                        <div class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full shadow-sm"></div>
                    </button>
                </div>
                <div class="flex justify-between items-center p-6">
                    <div>
                        <p class="text-[15px] font-bold text-slate-800">Email Notifications</p>
                        <p class="text-[12px] text-slate-400">Receive email updates</p>
                    </div>
                    <button class="w-12 h-6 bg-[#2563eb] rounded-full relative transition-colors">
                        <div class="absolute right-1 top-1 w-4 h-4 bg-white rounded-full shadow-sm"></div>
                    </button>
                </div>
            </div>
        </section>

        <div class="pt-4">
            <button class="bg-[#f1f5f9] hover:bg-slate-200 text-slate-700 px-6 py-2.5 rounded-lg font-bold text-[14px] transition-colors">
                Logout
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const verifyForm = document.getElementById('verify-secret-form');
    const changeForm = document.getElementById('change-password-form');
    const feedback = document.getElementById('secret-feedback');
    const verifyBtn = document.getElementById('verify-secret-btn');
    const secretInput = document.getElementById('secret_code');

    if (!verifyForm || !changeForm) return;

    verifyForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const code = (secretInput?.value || '').trim();
        if (!code) return;

        const originalHtml = verifyBtn.innerHTML;
        verifyBtn.disabled = true;
        verifyBtn.innerHTML = '<i class="fas fa-spinner fa-spin text-xs"></i> Verifying...';
        feedback.className = 'hidden rounded-xl px-4 py-3 text-sm font-semibold border';

        try {
            const res = await fetch(verifyForm.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': verifyForm.querySelector('input[name="_token"]').value,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ secret_code: code }),
            });
            const data = await res.json();

            if (!res.ok || !data.success) {
                feedback.textContent = data.message || 'Invalid secret code. Please try again.';
                feedback.className = 'rounded-xl px-4 py-3 text-sm font-semibold border bg-rose-50 border-rose-200 text-rose-700';
                return;
            }

            verifyForm.classList.add('hidden');
            changeForm.classList.remove('hidden');
            document.getElementById('new_password')?.focus();
        } catch (err) {
            feedback.textContent = 'Unable to verify secret code. Please try again.';
            feedback.className = 'rounded-xl px-4 py-3 text-sm font-semibold border bg-rose-50 border-rose-200 text-rose-700';
        } finally {
            verifyBtn.disabled = false;
            verifyBtn.innerHTML = originalHtml;
        }
    });
});
</script>
@endpush