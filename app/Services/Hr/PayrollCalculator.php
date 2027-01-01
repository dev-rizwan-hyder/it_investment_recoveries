<?php

namespace App\Services\Hr;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\SquareTimecard;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

class PayrollCalculator
{
    public function __construct(
        private AttendanceHoursCalculator $hours,
        private SquareTeamSync $squareTeam,
    ) {}

    /**
     * Calculate regular hours, overtime hours (Colorado COMPS rules from config/hr.php),
     * weighted-average regular rate, and suggested gross pay for an employee and period.
     *
     * @return array{
     *   regular_hours: float,
     *   overtime_hours: float,
     *   paid_leave_hours: float,
     *   paid_leave_pay: float,
     *   total_hours: float,
     *   hourly_rate: float,
     *   overtime_rate: float,
     *   basic_salary: float,
     *   overtime_pay: float,
     *   gross_pay: float
     * }
     */
    public function suggest(Employee $employee, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $tz = config('hr.timezone');
        $startDate = $start->timezone($tz)->toDateString();
        $endDate = $end->timezone($tz)->toDateString();

        $weeklyThreshold = (float) config('hr.payroll.overtime.weekly_threshold', 40);
        $dailyThreshold = (float) config('hr.payroll.overtime.daily_threshold', 12);
        $consecutiveThreshold = (float) config('hr.payroll.overtime.consecutive_threshold', 12);
        $multiplier = (float) config('hr.payroll.overtime.multiplier', 1.5);
        $workweekStart = $this->carbonDay((string) config('hr.payroll.workweek_start', 'Sunday'));

        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->orderBy('attendance_date')
            ->get();

        $timecardsByAttendance = SquareTimecard::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->orderBy('start_at')
            ->get()
            ->groupBy('attendance_id');

        $fallbackRate = $this->fallbackHourlyRate($employee);

        $holidays = \Illuminate\Support\Facades\Schema::hasTable('holidays')
            ? Holiday::whereBetween('holiday_date', [$startDate, $endDate])
                ->get()
                ->keyBy(fn ($h) => $h->holiday_date->format('Y-m-d'))
            : collect();

        // Group attendance days by workweek start date (no averaging across weeks).
        $weeks = [];
        $workedDates = [];

        foreach ($attendances as $attendance) {
            $summary = $this->hours->summarize($attendance);
            $dayHours = $summary['working_seconds'] / 3600;
            if ($dayHours <= 0) {
                continue;
            }

            $day = CarbonImmutable::parse(substr((string) $attendance->attendance_date, 0, 10), $tz);
            $dayKey = $day->toDateString();
            $workedDates[$dayKey] = true;
            $weekKey = $day->startOfWeek($workweekStart)->toDateString();

            $dayCards = $timecardsByAttendance->get($attendance->id, collect());
            $dayEarnings = 0.0;
            $consecutiveOt = 0.0;

            if ($dayCards->isNotEmpty()) {
                $cardHoursTotal = 0.0;
                foreach ($dayCards as $tc) {
                    $tcHours = $this->timecardWorkedHours($tc);
                    $rate = ($tc->hourly_rate_cents !== null && $tc->hourly_rate_cents > 0)
                        ? ($tc->hourly_rate_cents / 100)
                        : $fallbackRate;
                    $dayEarnings += $tcHours * $rate;
                    $cardHoursTotal += $tcHours;

                    if ($tcHours > $consecutiveThreshold) {
                        $consecutiveOt += ($tcHours - $consecutiveThreshold);
                    }
                }
                // Scale earnings to AttendanceHoursCalculator's authoritative dayHours if needed
                if ($cardHoursTotal > 0 && abs($cardHoursTotal - $dayHours) > 0.02) {
                    $dayEarnings = ($dayEarnings / $cardHoursTotal) * $dayHours;
                }
            } else {
                $dayEarnings = $dayHours * $fallbackRate;
                $maxShift = $this->maxContinuousWorkHours($attendance);
                if ($maxShift > $consecutiveThreshold) {
                    $consecutiveOt = $maxShift - $consecutiveThreshold;
                }
            }

            $holiday = $holidays->get($dayKey);
            if ($holiday && $holiday->worked_multiplier > 1) {
                $dayEarnings *= (float) $holiday->worked_multiplier;
            }

            $dailyOt = max(0.0, $dayHours - $dailyThreshold);
            $dayOt = max($dailyOt, $consecutiveOt);

            $weeks[$weekKey]['hours'] = ($weeks[$weekKey]['hours'] ?? 0.0) + $dayHours;
            $weeks[$weekKey]['daily_ot'] = ($weeks[$weekKey]['daily_ot'] ?? 0.0) + $dayOt;
            $weeks[$weekKey]['earnings'] = ($weeks[$weekKey]['earnings'] ?? 0.0) + $dayEarnings;
        }

        $totalRegularHours = 0.0;
        $totalOvertimeHours = 0.0;
        $totalBasicSalary = 0.0;
        $totalOvertimePay = 0.0;

        foreach ($weeks as $week) {
            $weekHours = $week['hours'];
            $weeklyOt = max(0.0, $weekHours - $weeklyThreshold);
            $weekOt = min($weekHours, max($weeklyOt, $week['daily_ot']));
            $weekRegular = max(0.0, $weekHours - $weekOt);
            $weekRegularRate = $weekHours > 0 ? ($week['earnings'] / $weekHours) : 0.0;

            $totalRegularHours += $weekRegular;
            $totalOvertimeHours += $weekOt;
            $totalBasicSalary += $weekRegular * $weekRegularRate;
            $totalOvertimePay += $weekOt * $weekRegularRate * $multiplier;
        }

        $holidayHours = 0.0;
        $holidayPay = 0.0;
        foreach ($holidays as $hDate => $holiday) {
            if ($holiday->is_paid && ! isset($workedDates[$hDate]) && $holiday->paid_hours > 0) {
                $holidayHours += (float) $holiday->paid_hours;
                $holidayPay += (float) $holiday->paid_hours * $fallbackRate;
            }
        }

        $totalHours = $totalRegularHours + $totalOvertimeHours + $holidayHours;
        $avgHourlyRate = ($totalRegularHours + $totalOvertimeHours) > 0
            ? (($totalBasicSalary + ($totalOvertimeHours > 0 ? ($totalOvertimePay / $multiplier) : 0.0)) / ($totalRegularHours + $totalOvertimeHours))
            : $fallbackRate;

        // Approved paid leaves are paid at the regular rate and never trigger daily/weekly overtime (Colorado COMPS).
        $paidLeaveHours = $this->approvedPaidLeaveHours($employee, $startDate, $endDate);
        $hourlyRate = round($avgHourlyRate, 2);
        $paidLeavePay = round($paidLeaveHours * $hourlyRate, 2);

        $regularHours = round($totalRegularHours + $holidayHours + $paidLeaveHours, 2);
        $overtimeHours = round($totalOvertimeHours, 2);
        $overtimeRate = round($hourlyRate * $multiplier, 2);
        $basicSalary = round($totalBasicSalary + $holidayPay, 2);
        $overtimePay = round($totalOvertimePay, 2);

        return [
            'regular_hours' => $regularHours,
            'overtime_hours' => $overtimeHours,
            'paid_leave_hours' => round($paidLeaveHours, 2),
            'paid_leave_pay' => $paidLeavePay,
            'holiday_hours' => round($holidayHours, 2),
            'holiday_pay' => round($holidayPay, 2),
            'total_hours' => round($totalHours + $paidLeaveHours, 2),
            'hourly_rate' => $hourlyRate,
            'overtime_rate' => $overtimeRate,
            'basic_salary' => $basicSalary,
            'overtime_pay' => $overtimePay,
            'gross_pay' => round($basicSalary + $overtimePay + $paidLeavePay, 2),
        ];
    }

    private function approvedPaidLeaveHours(Employee $employee, string $startDate, string $endDate): float
    {
            if (! \Illuminate\Support\Facades\Schema::hasTable('leaves')) {
            return 0.0;
        }

        $paidTypes = config('hr.payroll.paid_leave_types', ['paid', 'sick']);
        if (! is_array($paidTypes) || $paidTypes === []) {
            return 0.0;
        }

        $leaves = Leave::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereIn('type', $paidTypes)
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->get(['start_date', 'end_date', 'hours']);

        $periodStart = CarbonImmutable::parse($startDate);
        $periodEnd = CarbonImmutable::parse($endDate);
        $total = 0.0;

        foreach ($leaves as $leave) {
            $leaveStart = CarbonImmutable::parse($leave->start_date->toDateString());
            $leaveEnd = CarbonImmutable::parse($leave->end_date->toDateString());
            $leaveDays = max(1, $leaveStart->diffInDays($leaveEnd) + 1);

            $overlapStart = $leaveStart->greaterThan($periodStart) ? $leaveStart : $periodStart;
            $overlapEnd = $leaveEnd->lessThan($periodEnd) ? $leaveEnd : $periodEnd;

            if ($overlapEnd->lessThan($overlapStart)) {
                continue;
            }

            $overlapDays = $overlapStart->diffInDays($overlapEnd) + 1;
            $hours = (float) $leave->hours;

            $total += $overlapDays >= $leaveDays
                ? $hours
                : round($hours * ($overlapDays / $leaveDays), 2);
        }

        return round($total, 2);
    }

    private function fallbackHourlyRate(Employee $employee): float
    {
        $latestCents = SquareTimecard::where('employee_id', $employee->id)
            ->whereNotNull('hourly_rate_cents')
            ->orderByDesc('start_at')
            ->value('hourly_rate_cents');

        if ($latestCents !== null && $latestCents > 0) {
            return round($latestCents / 100, 2);
        }

        if ($employee->square_team_member_id) {
            try {
                $ws = app(SquareWageService::class)->getWageSetting($employee);
                if ($ws) {
                    if (($ws['pay_type'] ?? 'HOURLY') === 'SALARY' && ($ws['annual_rate'] ?? 0) > 0) {
                        $weeklyHours = max(1, (int) ($ws['weekly_hours'] ?? 40));

                        return round($ws['annual_rate'] / 52 / $weeklyHours, 2);
                    }
                    if (($ws['hourly_rate'] ?? 0) > 0) {
                        return round((float) $ws['hourly_rate'], 2);
                    }
                }
            } catch (SquareHrException $e) {
                Log::warning('Could not fetch fallback Square wage for payroll', [
                    'employee_id' => $employee->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return 0.0;
    }

    private function timecardWorkedHours(SquareTimecard $tc): float
    {
        if (! $tc->start_at || ! $tc->end_at) {
            return 0.0;
        }

        $totalSeconds = max(0, $tc->end_at->getTimestamp() - $tc->start_at->getTimestamp());
        $unpaidBreakSeconds = 0;

        foreach ($tc->breaks ?? [] as $break) {
            if (($break['is_paid'] ?? false) || empty($break['start_at']) || empty($break['end_at'])) {
                continue;
            }
            $bStart = CarbonImmutable::parse($break['start_at'])->getTimestamp();
            $bEnd = CarbonImmutable::parse($break['end_at'])->getTimestamp();
            $unpaidBreakSeconds += max(0, $bEnd - $bStart);
        }

        return max(0.0, ($totalSeconds - $unpaidBreakSeconds) / 3600);
    }

    private function maxContinuousWorkHours(Attendance $attendance): float
    {
        $entries = is_array($attendance->entries) ? $attendance->entries : [];
        $tz = config('hr.timezone');
        $date = substr((string) $attendance->attendance_date, 0, 10);

        $maxSeconds = 0;
        $segmentStart = null;

        foreach ($entries as $entry) {
            $type = $entry['type'] ?? null;
            $time = $entry['time'] ?? null;
            if (! $time) {
                continue;
            }
            $at = CarbonImmutable::parse(($entry['date'] ?? $date).' '.$time, $tz);

            if ($type === 'checkin') {
                $segmentStart = $at;
            } elseif ($type === 'checkout' && $segmentStart) {
                $maxSeconds = max($maxSeconds, max(0, $at->getTimestamp() - $segmentStart->getTimestamp()));
                $segmentStart = null;
            }
        }

        return $maxSeconds / 3600;
    }

    private function carbonDay(string $name): int
    {
        return match (strtolower(trim($name))) {
            'monday' => CarbonImmutable::MONDAY,
            'tuesday' => CarbonImmutable::TUESDAY,
            'wednesday' => CarbonImmutable::WEDNESDAY,
            'thursday' => CarbonImmutable::THURSDAY,
            'friday' => CarbonImmutable::FRIDAY,
            'saturday' => CarbonImmutable::SATURDAY,
            default => CarbonImmutable::SUNDAY,
        };
    }
}
