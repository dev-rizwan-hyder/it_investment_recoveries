<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 no-print">
    <h3 class="text-[11px] font-black text-slate-900 uppercase tracking-[0.2em] mb-4">Square</h3>

    @if(session('success'))
        <p class="mb-4 text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-100 rounded-lg px-3 py-2">{{ session('success') }}</p>
    @endif
    @error('square_team_member_id')
        <p class="mb-4 text-xs font-bold text-rose-700 bg-rose-50 border border-rose-100 rounded-lg px-3 py-2">{{ $message }}</p>
    @enderror

    <div id="squareLink" data-url="{{ route('admin.employees.square.show', $employee) }}">
        <p class="text-xs text-slate-500">Loading from Square&hellip;</p>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const box = document.getElementById('squareLink');

        fetch(box.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (response) {
                if (!response.ok || response.redirected) throw new Error();
                return response.text();
            })
            .then(function (html) { box.innerHTML = html; })
            .catch(function () { box.textContent = 'Could not load the Square link. Reload the page to try again.'; });
    })();
</script>
@endpush
