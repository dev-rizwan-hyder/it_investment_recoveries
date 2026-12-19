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
@else
    <p class="text-sm font-bold text-slate-700 mb-4">Not linked</p>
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
