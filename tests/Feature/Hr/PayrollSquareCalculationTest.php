<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;
use App\Models\Payroll;
use App\Models\SquareTimecard;
use App\Services\Hr\PayrollCalculator;
use Carbon\CarbonImmutable;

class PayrollSquareCalculationTest extends HrTestCase
{
    private function addShift(int $employeeId, string $date, string $startTime, string $endTime, int $rateCents): void
    {
        $tz = config('hr.timezone');
        $start = CarbonImmutable::parse("{$date} {$startTime}", $tz);
        $end = CarbonImmutable::parse("{$date} {$endTime}", $tz);
        if ($end->lessThan($start)) {
            $end = $end->addDay();
        }
        $hours = round(($end->getTimestamp() - $start->getTimestamp()) / 3600, 2);

        $attendance = Attendance::create([
            'employee_id' => $employeeId,
            'attendance_date' => $date,
            'attendance' => 'Present',
            'source' => 'square',
            'check_in' => $start->format('H:i:s'),
            'check_out' => $end->format('H:i:s'),
            'entries' => [
                ['type' => 'checkin', 'time' => $start->format('H:i:s'), 'date' => $start->toDateString()],
                ['type' => 'checkout', 'time' => $end->format('H:i:s'), 'date' => $end->toDateString()],
            ],
            'working_hours' => $hours,
            'stay_hours' => $hours,
            'total_break_hours' => 0,
        ]);

        SquareTimecard::create([
            'square_timecard_id' => 'TC-'.uniqid(),
            'employee_id' => $employeeId,
            'attendance_id' => $attendance->id,
            'square_team_member_id' => 'TM-'.$employeeId,
            'attendance_date' => $date,
            'status' => 'CLOSED',
            'start_at' => $start->utc(),
            'end_at' => $end->utc(),
            'hourly_rate_cents' => $rateCents,
            'hourly_rate_currency' => 'USD',
        ]);
    }

    public function test_weekly_overtime_does_not_average_across_weeks(): void
    {
        $employee = $this->employee();
        // Week 1 (Sun Dec 6 - Sat Dec 12): 44 hours (4h OT)
        $this->addShift($employee->id, '2026-12-07', '08:00', '19:00', 2000); // 11h
        $this->addShift($employee->id, '2026-12-08', '08:00', '19:00', 2000); // 11h
        $this->addShift($employee->id, '2026-12-09', '08:00', '19:00', 2000); // 11h
        $this->addShift($employee->id, '2026-12-10', '08:00', '19:00', 2000); // 11h
        // Week 2 (Sun Dec 13 - Sat Dec 19): 36 hours (0h OT)
        $this->addShift($employee->id, '2026-12-14', '09:00', '18:00', 2000); // 9h
        $this->addShift($employee->id, '2026-12-15', '09:00', '18:00', 2000); // 9h
        $this->addShift($employee->id, '2026-12-16', '09:00', '18:00', 2000); // 9h
        $this->addShift($employee->id, '2026-12-17', '09:00', '18:00', 2000); // 9h

        $calc = app(PayrollCalculator::class);
        $tz = config('hr.timezone');
        $result = $calc->suggest(
            $employee,
            CarbonImmutable::parse('2026-12-06', $tz),
            CarbonImmutable::parse('2026-12-19', $tz)
        );

        $this->assertEquals(76.0, $result['regular_hours']);
        $this->assertEquals(4.0, $result['overtime_hours']);
        $this->assertEquals(20.0, $result['hourly_rate']);
        $this->assertEquals(30.0, $result['overtime_rate']);
        $this->assertEquals(1520.0, $result['basic_salary']);
        $this->assertEquals(120.0, $result['overtime_pay']);
        $this->assertEquals(1640.0, $result['gross_pay']);
    }

    public function test_daily_overtime_over_12_hours_and_weighted_average_rate(): void
    {
        $employee = $this->employee();
        // 14h on one day @ $20/hr (2h daily OT) + 6h on another day @ $30/hr = 20h total in one week
        $this->addShift($employee->id, '2026-12-14', '06:00', '20:00', 2000); // 14h * $20 = $280
        $this->addShift($employee->id, '2026-12-15', '09:00', '15:00', 3000); // 6h * $30 = $180
        // Weighted regular rate = ($280 + $180) / 20 = $23.00/hr; OT rate = $34.50/hr

        $response = $this->getJson(route('admin.payrolls.employee-summary', [
            'employee_id' => $employee->id,
            'start' => '2026-12-13',
            'end' => '2026-12-19',
        ]))->assertOk();

        $s = $response->json('payroll_suggestion');
        $this->assertEquals(18.0, $s['regular_hours']);
        $this->assertEquals(2.0, $s['overtime_hours']);
        $this->assertEquals(23.0, $s['hourly_rate']);
        $this->assertEquals(34.5, $s['overtime_rate']);
        $this->assertEquals(414.0, $s['basic_salary']);
        $this->assertEquals(69.0, $s['overtime_pay']);
        $this->assertEquals(483.0, $s['gross_pay']);
    }

    public function test_duplicate_overlapping_payroll_is_blocked_unless_cancelled(): void
    {
        $employee = $this->employee();

        $payload = [
            'employee_id' => $employee->id,
            'pay_period_start' => '2026-12-01',
            'pay_period_end' => '2026-12-15',
            'basic_salary' => 1000,
            'payment_method' => 'Bank Transfer',
            'payment_status' => 'Pending',
        ];

        $this->post(route('admin.payrolls.store'), $payload)->assertRedirect();
        $this->assertSame(1, Payroll::where('employee_id', $employee->id)->count());

        // Overlapping period is blocked
        $this->post(route('admin.payrolls.store'), [
            'pay_period_start' => '2026-12-10',
            'pay_period_end' => '2026-12-20',
        ] + $payload)->assertSessionHasErrors('pay_period_start');

        $this->assertSame(1, Payroll::where('employee_id', $employee->id)->count());

        // If cancelled, a new payroll for that period is allowed
        Payroll::where('employee_id', $employee->id)->update(['payment_status' => 'Cancelled']);
        $this->post(route('admin.payrolls.store'), $payload)->assertRedirect();
        $this->assertSame(2, Payroll::where('employee_id', $employee->id)->count());
    }

    public function test_cancelled_payroll_cannot_be_marked_paid_and_is_excluded_from_totals(): void
    {
        $employee = $this->employee();

        $cancelled = Payroll::create([
            'payroll_number' => 'PAY-202612-9001',
            'employee_id' => $employee->id,
            'pay_period_start' => '2026-12-01',
            'pay_period_end' => '2026-12-15',
            'pay_month' => '2026-12',
            'basic_salary' => 500,
            'gross_salary' => 500,
            'net_salary' => 500,
            'payment_method' => 'Cash',
            'payment_status' => 'Cancelled',
        ]);

        $this->patch(route('admin.payrolls.mark-paid', $cancelled->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('Cancelled', $cancelled->fresh()->payment_status);

        $indexResponse = $this->get(route('admin.payrolls.index'))->assertOk();
        $summary = $indexResponse->viewData('summary');
        $this->assertSame(0, $summary['total_count']);
        $this->assertEquals(0.0, $summary['total_net']);
    }
}
