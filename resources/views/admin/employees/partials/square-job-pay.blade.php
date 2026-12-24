@php
    $sqJobs = $squareJobs ?? [];
    $sqWage = $squareWage ?? null;
    $sqError = $squareJobsError ?? null;

    $selectedJobId = old('square_job_id');
    if ($selectedJobId === null) {
        if (!empty($sqWage['job_id'])) {
            $selectedJobId = $sqWage['job_id'];
        } elseif (!empty($sqWage['job_title'])) {
            foreach ($sqJobs as $j) {
                if (strcasecmp($j['title'], $sqWage['job_title']) === 0) {
                    $selectedJobId = $j['id'];
                    break;
                }
            }
        }
    }
    if ($selectedJobId === null && !empty($sqJobs)) {
        $selectedJobId = '';
    }

    $sqNewJobTitle = old('square_new_job_title', '');
    $sqPayType = old('square_pay_type', $sqWage['pay_type'] ?? 'HOURLY');
    $sqHourly = old('square_hourly_rate', $sqWage['hourly_rate'] ?? '');
    $sqAnnual = old('square_annual_rate', $sqWage['annual_rate'] ?? '');
    $sqWeekly = old('square_weekly_hours', $sqWage['weekly_hours'] ?? 40);
    $sqExempt = old('square_is_overtime_exempt', $sqWage['is_overtime_exempt'] ?? false);
@endphp

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" id="squareJobPayCard">
    <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-200 flex items-center justify-between">
        <div>
            <h3 class="text-[11px] font-black text-slate-900 uppercase tracking-[0.2em]">Square Primary Job &amp; Pay Type</h3>
            <p class="text-[11px] text-slate-500 mt-0.5">Synced directly to Square Team &amp; Wage Settings when saved.</p>
        </div>
        <i class="fa-solid fa-dollar-sign text-emerald-600"></i>
    </div>

    <div class="p-6 space-y-5 text-sm">
        @if($sqError)
            <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-800 px-3.5 py-2.5 text-xs font-semibold">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                Could not load jobs from Square: {{ $sqError }} — you can still enter a new job title below.
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="space-y-2">
                <label for="square_job_id" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest ml-1">
                    Primary Job (Square)
                </label>
                <select name="square_job_id" id="square_job_id"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white focus:border-[#153d77] focus:ring-0 text-sm font-medium text-slate-800">
                    <option value="">-- Select Job --</option>
                    @foreach($sqJobs as $job)
                        <option value="{{ $job['id'] }}" @selected((string) $selectedJobId === (string) $job['id'])>
                            {{ $job['title'] }}
                        </option>
                    @endforeach
                    <option value="__new__" @selected($selectedJobId === '__new__' || $sqNewJobTitle !== '')>
                        + Create New Job
                    </option>
                </select>
            </div>

            <div class="space-y-2">
                <label for="square_pay_type" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest ml-1">
                    Pay Type (Square)
                </label>
                <select name="square_pay_type" id="square_pay_type"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white focus:border-[#153d77] focus:ring-0 text-sm font-medium text-slate-800">
                    <option value="HOURLY" @selected(strtoupper((string) $sqPayType) === 'HOURLY')>Hourly</option>
                    <option value="SALARY" @selected(strtoupper((string) $sqPayType) === 'SALARY')>Salary / Fixed</option>
                </select>
            </div>
        </div>

        <div id="squareNewJobWrap" class="{{ ($selectedJobId === '__new__' || $sqNewJobTitle !== '') ? '' : 'hidden' }} space-y-2">
            <label for="square_new_job_title" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest ml-1">
                New Job Title (will be created in Square)
            </label>
            <input type="text" name="square_new_job_title" id="square_new_job_title"
                value="{{ $sqNewJobTitle }}" placeholder="e.g. Warehouse Supervisor"
                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-[#153d77] focus:ring-0 text-sm font-medium text-slate-800">
        </div>

        <div id="squareHourlyWrap" class="{{ strtoupper((string) $sqPayType) === 'SALARY' ? 'hidden' : '' }} grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="space-y-2">
                <label for="square_hourly_rate" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest ml-1">
                    Hourly Rate (USD)
                </label>
                <input type="number" step="0.01" min="0" name="square_hourly_rate" id="square_hourly_rate"
                    value="{{ $sqHourly }}" placeholder="e.g. 15.00"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-[#153d77] focus:ring-0 text-sm font-medium text-slate-800">
            </div>
        </div>

        <div id="squareSalaryWrap" class="{{ strtoupper((string) $sqPayType) === 'SALARY' ? '' : 'hidden' }} grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="space-y-2">
                <label for="square_annual_rate" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest ml-1">
                    Annual Salary (USD)
                </label>
                <input type="number" step="0.01" min="0" name="square_annual_rate" id="square_annual_rate"
                    value="{{ $sqAnnual }}" placeholder="e.g. 52000.00"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-[#153d77] focus:ring-0 text-sm font-medium text-slate-800">
            </div>
            <div class="space-y-2">
                <label for="square_weekly_hours" class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest ml-1">
                    Weekly Hours
                </label>
                <input type="number" min="1" max="168" name="square_weekly_hours" id="square_weekly_hours"
                    value="{{ $sqWeekly }}"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-[#153d77] focus:ring-0 text-sm font-medium text-slate-800">
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
            <input type="checkbox" name="square_is_overtime_exempt" value="1" @checked($sqExempt)
                class="rounded border-slate-300 text-[#153d77] focus:ring-[#153d77]">
            Overtime Exempt
        </label>
    </div>
</div>

<script>
    (function () {
        function initSquareJobPay() {
            const jobSelect = document.getElementById('square_job_id');
            const newJobWrap = document.getElementById('squareNewJobWrap');
            const newJobInput = document.getElementById('square_new_job_title');
            const paySelect = document.getElementById('square_pay_type');
            const hourlyWrap = document.getElementById('squareHourlyWrap');
            const salaryWrap = document.getElementById('squareSalaryWrap');

            function syncJobVisibility() {
                if (!jobSelect || !newJobWrap) return;
                const isNew = jobSelect.value === '__new__';
                newJobWrap.classList.toggle('hidden', !isNew);
                if (isNew && newJobInput) {
                    newJobInput.focus();
                }
            }

            function syncPayVisibility() {
                if (!paySelect || !hourlyWrap || !salaryWrap) return;
                const isSalary = paySelect.value === 'SALARY';
                hourlyWrap.classList.toggle('hidden', isSalary);
                salaryWrap.classList.toggle('hidden', !isSalary);
            }

            jobSelect?.addEventListener('change', syncJobVisibility);
            paySelect?.addEventListener('change', syncPayVisibility);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initSquareJobPay);
        } else {
            initSquareJobPay();
        }
    })();
</script>
