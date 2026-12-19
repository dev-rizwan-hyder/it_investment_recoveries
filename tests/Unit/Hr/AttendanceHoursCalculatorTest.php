<?php

namespace Tests\Unit\Hr;

use App\Models\Attendance;
use App\Services\Hr\AttendanceHoursCalculator;
use Tests\TestCase;

class AttendanceHoursCalculatorTest extends TestCase
{
    /** @param array<int, array<int, string>> $log [type, time, optional date] */
    private function attendance(array $log, string $date = '2026-12-01'): Attendance
    {
        return new Attendance([
            'attendance_date' => $date,
            'entries' => array_map(fn ($e) => ['type' => $e[0], 'time' => $e[1]] + (isset($e[2]) ? ['date' => $e[2]] : []), $log),
        ]);
    }

    private function hours(Attendance $attendance): array
    {
        return array_map(fn ($s) => $s / 3600, array_values((new AttendanceHoursCalculator)->summarize($attendance)));
    }

    public function test_old_entries_without_dates_roll_over_midnight_once(): void
    {
        $this->assertSame([7.5, 0.5], array_map('floatval', $this->hours($this->attendance([
            ['checkin', '22:00:00'], ['break', '23:45:00'], ['resume', '00:15:00'], ['checkout', '06:00:00'],
        ]))));
    }

    public function test_checking_out_during_a_break_counts_the_break(): void
    {
        $this->assertSame([4.0, 1.0], array_map('floatval', $this->hours($this->attendance([
            ['checkin', '08:00:00'], ['break', '12:00:00'], ['checkout', '13:00:00'],
        ]))));
    }

    public function test_a_repeated_check_in_does_not_lose_time(): void
    {
        $this->assertSame([9.0, 0.0], array_map('floatval', $this->hours($this->attendance([
            ['checkin', '08:00:00'], ['checkin', '10:00:00'], ['checkout', '17:00:00'],
        ]))));
    }

    public function test_hours_are_never_negative(): void
    {
        $this->assertSame([0.0, 0.0], array_map('floatval', $this->hours($this->attendance([
            ['checkin', '17:00:00', '2026-12-01'], ['checkout', '09:00:00', '2026-12-01'],
        ]))));

        $stored = new Attendance(['attendance_date' => '2026-12-01', 'entries' => [], 'working_hours' => -8]);
        $this->assertSame([0.0, 0.0], array_map('floatval', $this->hours($stored)));
    }

    public function test_a_shift_across_the_clock_change_counts_real_hours(): void
    {
        $this->assertSame([9.0, 0.0], array_map('floatval', $this->hours($this->attendance([
            ['checkin', '22:00:00'], ['checkout', '06:00:00'],
        ], '2026-10-31'))));
    }

    public function test_a_correction_keeps_only_the_breaks_inside_the_new_times(): void
    {
        $attendance = $this->attendance([
            ['checkin', '08:00:00'], ['break', '08:30:00'], ['resume', '09:30:00'],
            ['break', '12:00:00'], ['resume', '12:30:00'], ['break', '17:30:00'], ['checkout', '18:00:00'],
        ]);
        $attendance->entries = (new AttendanceHoursCalculator)->correctedEntries($attendance, '09:00', '17:00', false);

        $this->assertSame(['09:00:00', '09:00:00', '09:30:00', '12:00:00', '12:30:00', '17:00:00'], array_column($attendance->entries, 'time'));
        $this->assertSame([7.0, 1.0], array_map('floatval', $this->hours($attendance)));
    }
}
