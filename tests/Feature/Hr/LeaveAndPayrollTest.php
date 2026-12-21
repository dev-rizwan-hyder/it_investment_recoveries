<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Payroll;
use App\Models\SquareTimecard;
use App\Services\Hr\PayrollCalculator;
use Carbon\CarbonImmutable;

class LeaveAndPayrollTest extends HrTestCase
{
    public function test_leave_create_approve_reject_and_delete_updates_and_reverses_balances(): void
    {
        $employee = $this->employee([
            'total_leaves' => '40',
            'used_leaves' => '0',
            'remaining_leaves' => '40',
        ]);

        // 1. Create pending leave
        $this->post(route('admin.leaves.store'), [
            'employee_id' => $employee->id,
            'type' => 'paid',
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-15',
            'hours' => '8.00',
            'notes' => 'Personal day',
        ])->assertRedirect(route('admin.leaves.index'));

        $leave = Leave::where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame('pending', $leave->status);
        $this->assertSame('0', $employee->fresh()->used_leaves);

        // 2. Approve updates used_leaves and remaining_leaves
        $this->patch(route('admin.leaves.approve', $leave))
            ->assertRedirect();

        $this->assertSame('approved', $leave->fresh()->status);
        $this->assertSame('8', $employee->fresh()->used_leaves);
        $this->assertSame('32', $employee->fresh()->remaining_leaves);

        // 3. Double-approval is prevented
        $this->patch(route('admin.leaves.approve', $leave))
            ->assertSessionHas('error', 'This leave request is already approved.');
        $this->assertSame('8', $employee->fresh()->used_leaves);

        // 4. Rejecting an approved leave reverses the balance
        $this->patch(route('admin.leaves.reject', $leave))
            ->assertRedirect();

        $this->assertSame('rejected', $leave->fresh()->status);
        $this->assertSame('0', $employee->fresh()->used_leaves);
        $this->assertSame('40', $employee->fresh()->remaining_leaves);

        // 5. Re-approve then delete also reverses the balance
        $this->patch(route('admin.leaves.approve', $leave));
        $this->assertSame('8', $employee->fresh()->used_leaves);

        $this->delete(route('admin.leaves.destroy', $leave))
            ->assertRedirect(route('admin.leaves.index'));

        $this->assertDatabaseMissing('leaves', ['id' => $leave->id]);
        $this->assertSame('0', $employee->fresh()->used_leaves);
        $this->assertSame('40', $employee->fresh()->remaining_leaves);
    }

    public function test_paid_leave_hours_pay_at_regular_rate_without_triggering_overtime(): void
    {
        $employee = $this->employee(['square_team_member_id' => 'TM-LEAVE-1']);

        // 36 worked hours across 4 days (Mon-Thu, 9h/day) at $20/hr
        foreach (['2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17'] as $date) {
            $att = Attendance::create([
                'employee_id' => $employee->id,
                'attendance_date' => $date,
                'attendance' => 'Present',
                'entries' => [
                    ['type' => 'checkin', 'time' => '09:00:00', 'date' => $date],
                    ['type' => 'checkout', 'time' => '18:00:00', 'date' => $date],
                ],
                'working_hours' => 9.0,
            ]);

            SquareTimecard::create([
                'square_timecard_id' => 'TC-' . $date,
                'employee_id' => $employee->id,
                'attendance_id' => $att->id,
                'square_team_member_id' => 'TM-LEAVE-1',
                'square_location_id' => 'LOC-1',
                'attendance_date' => $date,
                'status' => 'CLOSED',
                'start_at' => CarbonImmutable::parse("{$date} 09:00:00", 'America/Denver')->utc(),
                'end_at' => CarbonImmutable::parse("{$date} 18:00:00", 'America/Denver')->utc(),
                'hourly_rate_cents' => 2000,
                'hourly_rate_currency' => 'USD',
            ]);
        }

        // Approved 8h paid leave on Friday -> 36 + 8 = 44h total, 0h overtime!
        Leave::create([
            'employee_id' => $employee->id,
            'type' => 'paid',
            'start_date' => '2026-12-18',
            'end_date' => '2026-12-18',
            'hours' => 8.0,
            'status' => 'approved',
        ]);

        // Unpaid, pending, and rejected leaves must contribute $0
        Leave::create([
            'employee_id' => $employee->id,
            'type' => 'unpaid',
            'start_date' => '2026-12-19',
            'end_date' => '2026-12-19',
            'hours' => 8.0,
            'status' => 'approved',
        ]);
        Leave::create([
            'employee_id' => $employee->id,
            'type' => 'paid',
            'start_date' => '2026-12-19',
            'end_date' => '2026-12-19',
            'hours' => 4.0,
            'status' => 'pending',
        ]);
        Leave::create([
            'employee_id' => $employee->id,
            'type' => 'sick',
            'start_date' => '2026-12-19',
            'end_date' => '2026-12-19',
            'hours' => 4.0,
            'status' => 'rejected',
        ]);

        $result = app(PayrollCalculator::class)->suggest(
            $employee,
            CarbonImmutable::parse('2026-12-14', 'America/Denver'),
            CarbonImmutable::parse('2026-12-20', 'America/Denver')
        );

        $this->assertSame(44.0, $result['regular_hours']);
        $this->assertSame(0.0, $result['overtime_hours']);
        $this->assertSame(8.0, $result['paid_leave_hours']);
        $this->assertSame(160.0, $result['paid_leave_pay']);
        $this->assertSame(720.0, $result['basic_salary']);
        $this->assertSame(0.0, $result['overtime_pay']);
        $this->assertSame(880.0, $result['gross_pay']);
    }

    public function test_payroll_store_persists_and_displays_paid_leave_on_slip(): void
    {
        $employee = $this->employee();

        $response = $this->post(route('admin.payrolls.store'), [
            'employee_id' => $employee->id,
            'pay_period_start' => '2026-12-14',
            'pay_period_end' => '2026-12-20',
            'basic_salary' => '720.00',
            'overtime_hours' => '0',
            'overtime_rate' => '0',
            'paid_leave_hours' => '8.00',
            'paid_leave_pay' => '160.00',
            'bonus' => '0',
            'allowances' => '0',
            'tax_deduction' => '0',
            'advance_deduction' => '0',
            'other_deductions' => '0',
            'payment_method' => 'Bank Transfer',
            'payment_status' => 'Pending',
        ]);

        $payroll = Payroll::where('employee_id', $employee->id)->firstOrFail();
        $response->assertRedirect(route('admin.payrolls.slip', $payroll->id));

        $this->assertSame('8.00', $payroll->paid_leave_hours);
        $this->assertSame('160.00', $payroll->paid_leave_pay);
        $this->assertSame('880.00', $payroll->gross_salary);

        $this->get(route('admin.payrolls.slip', $payroll->id))
            ->assertOk()
            ->assertSee('Paid Leave / PTO')
            ->assertSee('$160.00');
    }
}
