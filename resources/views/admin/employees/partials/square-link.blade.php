@if($error)
    <p class="mb-4 text-xs font-bold text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">{{ $error }}</p>
@endif

@if($employee->square_team_member_id)
    <div class="text-sm mb-4">
        <p class="font-bold text-slate-700">{{ $linked ? ($linked['name'] ?: 'No name') : 'Linked team member' }}</p>
        @if($linked && $linked['email'])
            <p class="text-xs text-slate-500 break-all">{{ $linked['email'] }}</p>
        @endif
        <p class="text-xs text-slate-500 break-all">ID: {{ $employee->square_team_member_id }}</p>
        <p class="text-xs text-slate-500">Linked {{ $employee->square_synced_at?->timezone(config('hr.timezone'))->format('d M Y, h:i A') }}</p>
        @if(!$error && !($linked['active'] ?? false))
            <p class="mt-2 text-xs font-bold text-rose-600">{{ $linked ? 'This team member is inactive in Square.' : 'This team member was not found in Square.' }}</p>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.employees.square.destroy', $employee) }}" class="mb-4" onsubmit="return confirm('Unlink this employee from Square?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Unlink</button>
    </form>

    @php
        $wsPayType = old('pay_type', $wageSetting['pay_type'] ?? 'HOURLY');
        $wsJobTitle = old('job_title', $wageSetting['job_title'] ?? 'Staff');
        $wsHourly = old('hourly_rate', $wageSetting['hourly_rate'] ?? '');
        $wsAnnual = old('annual_rate', $wageSetting['annual_rate'] ?? '');
        $wsWeekly = old('weekly_hours', $wageSetting['weekly_hours'] ?? 40);
        $wsExempt = old('is_overtime_exempt', $wageSetting['is_overtime_exempt'] ?? false);
    @endphp
    <form method="POST" action="{{ route('admin.employees.square.wage', $employee) }}" class="mb-5 pt-4 border-t border-slate-100 space-y-3"
          x-data="{ payType: '{{ $wsPayType }}' }">
        @csrf
        @method('PUT')
        <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Square Wage &amp; Pay Type</p>

        <div>
            <label class="block text-[10px] font-bold text-slate-500 mb-1">Job Title</label>
            <input type="text" name="job_title" value="{{ $wsJobTitle }}" required
                   class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700">
        </div>

        <div>
            <label class="block text-[10px] font-bold text-slate-500 mb-1">Pay Type</label>
            <select name="pay_type" x-model="payType"
                    class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700">
                <option value="HOURLY">Hourly</option>
                <option value="SALARY">Fixed / Salary</option>
            </select>
        </div>

        <div x-show="payType === 'HOURLY'">
            <label class="block text-[10px] font-bold text-slate-500 mb-1">Hourly Rate (USD)</label>
            <input type="number" step="0.01" min="0" name="hourly_rate" value="{{ $wsHourly }}" placeholder="e.g. 20.00"
                   class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700">
        </div>

        <div x-show="payType === 'SALARY'" class="grid grid-cols-2 gap-2">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Annual Salary ($)</label>
                <input type="number" step="0.01" min="0" name="annual_rate" value="{{ $wsAnnual }}" placeholder="e.g. 52000"
                       class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 mb-1">Weekly Hours</label>
                <input type="number" min="1" max="168" name="weekly_hours" value="{{ $wsWeekly }}"
                       class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700">
            </div>
        </div>

        <label class="flex items-center gap-2 text-xs text-slate-600 font-semibold">
            <input type="checkbox" name="is_overtime_exempt" value="1" @checked($wsExempt) class="rounded border-slate-300">
            Overtime Exempt
        </label>

        <button type="submit" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg">
            Save Wage to Square
        </button>
    </form>
@else
    <div class="mb-4">
        <p class="text-sm font-bold text-slate-700">Not linked</p>
        @if($employee->square_link_locked_at)
            <div class="mt-2 flex items-center gap-3">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Auto-link off</span>
                <form method="POST" action="{{ route('admin.employees.square.auto-link', $employee) }}">
                    @csrf
                    <button type="submit" class="text-xs font-bold text-indigo-600 hover:underline">Turn auto-link on</button>
                </form>
            </div>
        @endif
    </div>
@endif

@if(!$error)
    @if($choices->isEmpty())
        <p class="text-xs text-slate-500">No active team members are available to link.</p>
    @else
        <form method="POST" action="{{ route('admin.employees.square.update', $employee) }}" class="space-y-3">
            @csrf
            @method('PUT')
            <label for="square_team_member_id" class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Square team member</label>
            <select id="square_team_member_id" name="square_team_member_id" required class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm">
                <option value="">Choose&hellip;</option>
                @foreach($choices as $member)
                    <option value="{{ $member['id'] }}" @selected($member['id'] === $employee->square_team_member_id)>{{ $member['name'] ?: 'No name' }}{{ $member['email'] ? ' – '.$member['email'] : '' }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-lg">{{ $employee->square_team_member_id ? 'Change link' : 'Link' }}</button>
        </form>
    @endif
@endif
