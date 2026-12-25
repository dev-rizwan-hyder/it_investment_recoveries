<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\SquareTimecard;
use App\Services\Hr\AttendanceHoursCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class EmployeeMonthlyAttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $tz = (string) config('hr.timezone', 'America/Denver');
        $month = '2026-12';
        $employeeCode = 'EMP-004';
        $hourlyRateCents = 1000; // $10.00/hr
        $squareLocationId = 'L5RAZ2CBJ9WRZ';

        $employee = Employee::where('employee_id', $employeeCode)->first()
            ?? Employee::whereNotNull('square_team_member_id')->orderBy('id')->first();

        if (! $employee) {
            $this->command?->error('No employee found to seed attendance for.');
            return;
        }

        // Seed holidays (one unworked paid holiday + one worked holiday to test multiplier)
        $holidays = [
            [
                'holiday_date' => '2026-12-25',
                'name' => 'Christmas Day',
                'is_paid' => true,
                'paid_hours' => 8.00,
                'worked_multiplier' => 1.50,
                'notes' => 'US Federal Holiday (unworked paid holiday)',
            ],
            [
                'holiday_date' => '2026-12-11',
                'name' => 'Company Winter Holiday (Test)',
                'is_paid' => true,
                'paid_hours' => 8.00,
                'worked_multiplier' => 1.50,
                'notes' => 'Seeded test holiday (worked at 1.5x multiplier)',
            ],
        ];

        foreach ($holidays as $h) {
            Holiday::updateOrCreate(
                ['holiday_date' => $h['holiday_date']],
                [
                    'name' => $h['name'],
                    'is_paid' => $h['is_paid'],
                    'paid_hours' => $h['paid_hours'],
                    'worked_multiplier' => $h['worked_multiplier'],
                    'notes' => $h['notes'],
                ]
            );
        }

        $absentDates = [
            '2026-12-03' => 'Sick (seeded absent day)',
            '2026-12-15' => 'Personal leave (seeded absent day)',
            '2026-12-22' => 'No show (seeded absent day)',
        ];

        $unworkedHolidayDates = ['2026-12-25'];

        // Custom shifts to test overtime (week of Dec 6-12 totals 46h -> 6h OT) and short shift
        $customShifts = [
            '2026-12-07' => ['in' => '08:00:00', 'break_in' => '12:30:00', 'break_out' => '13:00:00', 'out' => '18:30:00'], // 10h
            '2026-12-08' => ['in' => '08:00:00', 'break_in' => '12:30:00', 'break_out' => '13:00:00', 'out' => '18:30:00'], // 10h
            '2026-12-09' => ['in' => '08:00:00', 'break_in' => '12:30:00', 'break_out' => '13:00:00', 'out' => '18:30:00'], // 10h
            '2026-12-29' => ['in' => '09:00:00', 'break_in' => null, 'break_out' => null, 'out' => '13:00:00'], // 4h short shift
        ];

        $hoursCalc = app(AttendanceHoursCalculator::class);
        $start = CarbonImmutable::parse("{$month}-01", $tz);
        $end = $start->endOfMonth();

        $presentCount = 0;
        $absentCount = 0;
        $weekendCount = 0;
        $holidayUnworkedCount = 0;

        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $dateStr = $day->toDateString();

            // Leave weekends (Sunday only) empty with no attendance row
            if ($day->isSunday()) {
                $weekendCount++;
                continue;
            }

            // Leave unworked paid holiday without an attendance row so PayrollCalculator adds paid holiday hours
            if (in_array($dateStr, $unworkedHolidayDates, true)) {
                $holidayUnworkedCount++;
                continue;
            }

            // Absent days
            if (isset($absentDates[$dateStr])) {
                $attendance = Attendance::withTrashed()->firstOrNew([
                    'employee_id' => $employee->id,
                    'attendance_date' => $dateStr,
                ]);
                $attendance->deleted_at = null;
                $attendance->source = 'manual';
                $attendance->absence_reason = $absentDates[$dateStr];
                $attendance->square_synced_at = null;
                $attendance->square_conflict_at = null;
                $attendance->markAbsent();
                $attendance->save();

                $absentCount++;
                continue;
            }

            // Present days (Square-synced)
            $shift = $customShifts[$dateStr] ?? [
                'in' => '09:00:00',
                'break_in' => '12:30:00',
                'break_out' => '13:00:00',
                'out' => '17:30:00',
            ];

            $entries = [
                ['type' => 'checkin', 'time' => $shift['in'], 'date' => $dateStr],
            ];
            $breaks = [];

            if ($shift['break_in'] && $shift['break_out']) {
                $entries[] = ['type' => 'break', 'time' => $shift['break_in'], 'date' => $dateStr];
                $entries[] = ['type' => 'resume', 'time' => $shift['break_out'], 'date' => $dateStr];

                $breakStartUtc = CarbonImmutable::parse("{$dateStr} {$shift['break_in']}", $tz)->utc();
                $breakEndUtc = CarbonImmutable::parse("{$dateStr} {$shift['break_out']}", $tz)->utc();
                $breaks[] = [
                    'id' => 'SEED-BRK-' . str_replace('-', '', $dateStr),
                    'break_type_id' => 'SEED-UNPAID',
                    'name' => 'Unpaid Break',
                    'start_at' => $breakStartUtc->toIso8601ZuluString(),
                    'end_at' => $breakEndUtc->toIso8601ZuluString(),
                    'is_paid' => false,
                ];
            }

            $entries[] = ['type' => 'checkout', 'time' => $shift['out'], 'date' => $dateStr];

            $attendance = Attendance::withTrashed()->firstOrNew([
                'employee_id' => $employee->id,
                'attendance_date' => $dateStr,
            ]);
            $attendance->deleted_at = null;
            $attendance->fill([
                'attendance' => 'Present',
                'source' => 'square',
                'check_in' => $shift['in'],
                'check_out' => $shift['out'],
                'entries' => $entries,
                'break_start_time' => $shift['break_in'],
                'break_end_time' => $shift['break_out'],
                'absence_reason' => null,
                'square_push_status' => 'synced',
                'square_push_error' => null,
                'square_conflict_at' => null,
                'square_synced_at' => now(),
            ]);
            $hoursCalc->applyHours($attendance);
            $attendance->save();

            $startUtc = CarbonImmutable::parse("{$dateStr} {$shift['in']}", $tz)->utc();
            $endUtc = CarbonImmutable::parse("{$dateStr} {$shift['out']}", $tz)->utc();
            $tcId = 'SEED-' . str_replace('-', '', $month) . '-' . $employee->id . '-' . str_replace('-', '', $dateStr);

            SquareTimecard::withTrashed()->updateOrCreate(
                ['square_timecard_id' => $tcId],
                [
                    'employee_id' => $employee->id,
                    'attendance_id' => $attendance->id,
                    'square_team_member_id' => $employee->square_team_member_id,
                    'square_location_id' => $squareLocationId,
                    'attendance_date' => $dateStr,
                    'status' => 'CLOSED',
                    'start_at' => $startUtc,
                    'end_at' => $endUtc,
                    'breaks' => $breaks,
                    'hourly_rate_cents' => $hourlyRateCents,
                    'hourly_rate_currency' => 'USD',
                    'job_title' => 'Staff',
                    'square_version' => 1,
                    'square_synced_at' => now(),
                    'deleted_at' => null,
                ]
            );

            $presentCount++;
        }

        $this->command?->info(sprintf(
            'Seeded %s (%s) for %s: %d present, %d absent, %d weekend days, %d unworked paid holiday.',
            $employee->name,
            $employee->employee_id,
            $month,
            $presentCount,
            $absentCount,
            $weekendCount,
            $holidayUnworkedCount
        ));
    }
}
