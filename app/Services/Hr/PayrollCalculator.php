<?php

namespace App\Services\Hr;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\SquareTimecard;
use Carbon\CarbonImmutable;

class PayrollCalculator
{
    public function __construct(private AttendanceHoursCalculator $hours) {}

    /**
     * Calculate regular hours, overtime hours (Colorado COMPS rules from config/hr.php),
     * weighted-average regular rate, and suggested gross pay for an employee and period.
     *
     * @return array{
     *   regular_hours: float,
     *   overtime_hours: float,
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

        // Group attendance days by workweek start date (no averaging across weeks).
        $weeks = [];

        foreach ($attendances as $attendance) {
            $summary = $this->hours->summarize($attendance);
            $dayHours = $summary['working_seconds'] / 3600;
            if ($dayHours <= 0) {
                continue;
            }

            $day = CarbonImmutable::parse(substr((string) $attendance->attendance_date, 0, 10), $tz);
            $weekKey = $day->startOfWeek($workweekStart)->toDateString();

            $dayCards = $timecardsByAttendance->get($attendance->id, collect());
            $dayEarnings = 0.0;
            $consecutiveOt = 0.0;

            if ($dayCards->isNotEmpty()) {
                $cardHoursTotal = 0.0;
                foreach ($dayCards as $tc) {
                    $tcHours = $this->timecardWorkedHours($tc);
                    $rate = $tc->hourly_rate_cents !== null ? ($tc->hourly_rate_cents / 100) : $fallbackRate;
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

        $totalHours = $totalRegularHours + $totalOvertimeHours;
        $avgHourlyRate = $totalHours > 0
            ? (($totalBasicSalary + ($totalOvertimeHours > 0 ? ($totalOvertimePay / $multiplier) : 0.0)) / $totalHours)
            : $fallbackRate;

        $regularHours = round($totalRegularHours, 2);
        $overtimeHours = round($totalOvertimeHours, 2);
        $hourlyRate = round($avgHourlyRate, 2);
        $overtimeRate = round($hourlyRate * $multiplier, 2);
        $basicSalary = round($totalBasicSalary, 2);
        $overtimePay = round($totalOvertimePay, 2);

        return [
            'regular_hours' => $regularHours,
            'overtime_hours' => $overtimeHours,
            'total_hours' => round($totalHours, 2),
            'hourly_rate' => $hourlyRate,
            'overtime_rate' => $overtimeRate,
            'basic_salary' => $basicSalary,
            'overtime_pay' => $overtimePay,
            'gross_pay' => round($basicSalary + $overtimePay, 2),
        ];
    }

    private function fallbackHourlyRate(Employee $employee): float
    {
        $latestCents = SquareTimecard::where('employee_id', $employee->id)
            ->whereNotNull('hourly_rate_cents')
            ->orderByDesc('start_at')
            ->value('hourly_rate_cents');

        if ($latestCents !== null) {
            return round($latestCents / 100, 2);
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
