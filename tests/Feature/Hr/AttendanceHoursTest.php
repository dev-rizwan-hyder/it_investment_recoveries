<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;
use App\Models\Employee;

class AttendanceHoursTest extends HrTestCase
{
    private const DAY = '2026-12-01';

    private function clock(Employee $employee, string $action, string $at, array $extra = [])
    {
        $this->atDenver($at);

        return $this->postJson('/admin/attendance/store', $extra + [
            'employee_id' => $employee->id,
            'attendance_date' => self::DAY,
            'action' => $action,
        ]);
    }

    private function workedDay(Employee $employee): Attendance
    {
        foreach (['checkin' => '08:00', 'break' => '12:00', 'resume' => '13:00', 'checkout' => '17:00'] as $action => $time) {
            $this->clock($employee, $action, self::DAY.' '.$time)->assertOk();
        }

        return $this->record($employee);
    }

    private function record(Employee $employee): Attendance
    {
        return Attendance::where('employee_id', $employee->id)->firstOrFail();
    }

    private function payrollHours(Employee $employee): float
    {
        return (float) $this->getJson("/admin/hr/payrolls/employee-summary?employee_id={$employee->id}&start=2026-12-01&end=2026-12-31")
            ->assertOk()->json('attendance.total_hours_worked');
    }

    private function assertHours(Attendance $record, ?string $work, ?string $break, ?string $stay): void
    {
        $this->assertSame([$work, $break, $stay], [$record->working_hours, $record->total_break_hours, $record->stay_hours]);
    }

    public function test_a_normal_day(): void
    {
        $this->assertHours($this->workedDay($this->employee()), '8.00', '1.00', '9.00');
    }

    public function test_every_break_is_totalled(): void
    {
        $employee = $this->employee();
        foreach ([['checkin', '08:00'], ['break', '10:00'], ['resume', '10:30'], ['break', '12:00'], ['resume', '13:00']] as [$action, $time]) {
            $this->clock($employee, $action, self::DAY.' '.$time)->assertOk();
        }
        $this->assertSame('1.50', $this->record($employee)->total_break_hours);

        $this->clock($employee, 'checkout', self::DAY.' 17:00')->assertOk();
        $this->assertHours($this->record($employee), '7.50', '1.50', '9.00');
    }

    public function test_an_overnight_shift(): void
    {
        $employee = $this->employee();
        $this->clock($employee, 'checkin', '2026-12-01 22:00')->assertOk();
        $this->clock($employee, 'break', '2026-12-02 01:00')->assertOk();
        $this->clock($employee, 'resume', '2026-12-02 01:30')->assertOk();
        $this->clock($employee, 'checkout', '2026-12-02 06:00')->assertOk();

        $this->assertHours($this->record($employee), '7.50', '0.50', '8.00');
        $this->assertSame(7.5, $this->payrollHours($employee));
    }

    public function test_an_overnight_shift_can_check_out_at_half_past_midnight(): void
    {
        $employee = $this->employee();
        $this->clock($employee, 'checkin', '2026-12-01 16:00')->assertOk();
        $this->clock($employee, 'checkout', '2026-12-02 00:30')->assertOk();

        $this->assertHours($this->record($employee), '8.50', '0.00', '8.50');
        $this->assertSame('00:30:00', $this->record($employee)->check_out);
    }

    public function test_a_correction_replaces_hours_entries_and_payroll(): void
    {
        $employee = $this->employee();
        $record = $this->workedDay($employee);

        $this->put("/admin/attendance/{$record->id}", ['attendance' => 'Present', 'check_in' => '09:00', 'check_out' => '18:30'])
            ->assertSessionHasNoErrors();

        $record->refresh();
        $this->assertHours($record, '8.50', '1.00', '9.50');
        $this->assertSame(
            [['checkin', '09:00:00'], ['break', '12:00:00'], ['resume', '13:00:00'], ['checkout', '18:30:00']],
            array_map(fn ($e) => [$e['type'], $e['time']], $record->entries)
        );
        $this->assertSame(8.5, $this->payrollHours($employee));
        $this->get('/admin/attendance/list?date='.self::DAY)->assertSee('8h 30m 0s')->assertSee('1h 0m 0s');
        $this->get("/admin/employees/{$employee->id}/profile-report?from_date=".self::DAY.'&to_date='.self::DAY)->assertSee('8h 30m 0s');
    }

    public function test_correcting_an_absence_to_nine_to_five_gives_eight_hours(): void
    {
        $employee = $this->employee();
        $this->clock($employee, 'absent', self::DAY.' 08:00')->assertOk();
        $record = $this->record($employee);

        $this->put("/admin/attendance/{$record->id}", ['attendance' => 'Present', 'check_in' => '09:00', 'check_out' => '17:00']);

        $this->assertHours($record->refresh(), '8.00', '0.00', '8.00');
        $this->assertSame(8.0, $this->payrollHours($employee));
    }

    public function test_an_overnight_correction_needs_the_next_day_flag(): void
    {
        $record = $this->workedDay($this->employee());
        $times = ['attendance' => 'Present', 'check_in' => '22:00', 'check_out' => '06:00'];

        $this->put("/admin/attendance/{$record->id}", $times)->assertSessionHasErrors('check_out');
        $this->assertHours($record->refresh(), '8.00', '1.00', '9.00');

        $this->put("/admin/attendance/{$record->id}", $times + ['checkout_next_day' => '1'])->assertSessionHasNoErrors();
        $this->assertHours($record->refresh(), '8.00', '0.00', '8.00');
    }

    public function test_marking_absent_clears_the_hours(): void
    {
        $viaStore = $this->employee();
        $this->workedDay($viaStore);
        $this->clock($viaStore, 'absent', self::DAY.' 18:00')->assertOk();

        $viaCorrection = $this->employee();
        $record = $this->workedDay($viaCorrection);
        $this->put("/admin/attendance/{$record->id}", ['attendance' => 'Absent', 'check_in' => '08:00', 'check_out' => '17:00']);

        foreach ([$viaStore, $viaCorrection] as $employee) {
            $record = $this->record($employee);
            $this->assertSame('Absent', $record->attendance);
            $this->assertHours($record, null, null, null);
            $this->assertSame([null, null, []], [$record->check_in, $record->check_out, $record->entries]);
            $this->assertSame(0.0, $this->payrollHours($employee));
        }
    }

    public function test_check_out_without_check_in_is_rejected(): void
    {
        $employee = $this->employee();
        $this->clock($employee, 'checkout', self::DAY.' 17:00')->assertStatus(422)->assertJson(['status' => 'error']);
        $this->assertSame(0, Attendance::where('employee_id', $employee->id)->count());

        $record = $this->workedDay($employee);
        $this->put("/admin/attendance/{$record->id}", ['attendance' => 'Present', 'check_in' => '', 'check_out' => '17:00'])
            ->assertSessionHasErrors('check_out');
        $this->assertHours($record->refresh(), '8.00', '1.00', '9.00');
    }

    public function test_a_forgotten_check_out_cannot_be_made_days_later(): void
    {
        $employee = $this->employee();
        $this->clock($employee, 'checkin', '2026-12-01 08:00')->assertOk();
        $this->clock($employee, 'checkout', '2026-12-04 17:00')->assertStatus(422);

        $this->assertNull($this->record($employee)->working_hours);
    }

    public function test_the_list_page_shows_why_a_correction_was_rejected(): void
    {
        $record = $this->workedDay($this->employee());

        $this->from('/admin/attendance/list')->followingRedirects()
            ->put("/admin/attendance/{$record->id}", ['attendance' => 'Present', 'check_in' => '17:00', 'check_out' => '09:00'])
            ->assertSee('Check-out is before check-in');
    }
}
