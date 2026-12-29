<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs border border-blue-100">
                <i class="fa-solid fa-user-lock"></i>
            </span>
            <h3 class="text-[11px] font-black text-slate-900 uppercase tracking-[0.16em]">Employee Portal Login</h3>
        </div>
        @if($employee->user)
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Linked</span>
        @else
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Not Linked</span>
        @endif
    </div>

    <div class="p-5 space-y-3 text-xs">
        @error('login_account')
            <p class="text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 font-semibold">{{ $message }}</p>
        @enderror
        @error('email')
            <p class="text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 font-semibold">{{ $message }}</p>
        @enderror
        @error('password')
            <p class="text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 font-semibold">{{ $message }}</p>
        @enderror

        @if($employee->user)
            <div class="space-y-1">
                <p class="font-bold text-slate-800">{{ $employee->user->name }}</p>
                <p class="text-slate-500 break-all">{{ $employee->user->email }}</p>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Role: {{ $employee->user->role }}</p>
            </div>
            <form method="POST" action="{{ route('admin.employees.login-account.destroy', $employee) }}"
                  onsubmit="return confirm('Unlink this login account from the employee?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 font-bold transition-colors">
                    Unlink Account
                </button>
            </form>
        @else
            <p class="text-slate-500">Create a self-service login (<code class="text-[11px] bg-slate-100 px-1 rounded">role = employee</code>) so this employee can access <code class="text-[11px] bg-slate-100 px-1 rounded">/employee/dashboard</code>.</p>
            <form method="POST" action="{{ route('admin.employees.login-account.store', $employee) }}" class="space-y-2.5">
                @csrf
                <div>
                    <label for="login_account_email" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Login Email</label>
                    <input type="email" id="login_account_email" name="email" value="{{ old('email', $employee->email) }}" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white text-xs font-semibold outline-none focus:border-blue-500">
                </div>
                <div>
                    <label for="login_account_password" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Password <span class="font-normal normal-case text-slate-400">(optional, auto-generated if blank)</span></label>
                    <input type="password" id="login_account_password" name="password" minlength="8" placeholder="Leave blank to auto-generate"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white text-xs font-semibold outline-none focus:border-blue-500">
                </div>
                <button type="submit" class="w-full px-3.5 py-2 rounded-lg bg-[#153d77] hover:bg-[#0f2d59] text-white font-bold transition-colors">
                    Create &amp; Link Login Account
                </button>
            </form>
        @endif
    </div>
</div>
