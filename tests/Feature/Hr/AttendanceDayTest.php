<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;

class AttendanceDayTest extends HrTestCase
{
    /** @return array<int, string> dates of the cells that open the attendance modal */
    private function clickableDates(string $url = '/admin/attendance'): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match_all("/onclick=\"openAttendanceModal\([^\"]*'(\d{4}-\d{2}-\d{2})'\)\"/", html_entity_decode($html, ENT_QUOTES), $matches);

        return $matches[1];
    }

    public function test_today_is_clickable_on_the_last_evening_of_a_month(): void
    {
        $this->employee();
        $this->atDenver('2026-12-31 18:30');

        $this->assertSame(['2026-12-31'], $this->clickableDates());
    }

    public function test_summer_evening_uses_the_denver_day(): void
    {
        $this->employee();
        $this->atDenver('2026-07-15 18:30');

        $this->assertSame(['2026-07-15'], $this->clickableDates());
    }

    public function test_a_shorter_month_can_be_opened_on_the_31st(): void
    {
        $employee = $this->employee();
        Attendance::create(['employee_id' => $employee->id, 'attendance_date' => '2026-11-10', 'attendance' => 'Present', 'entries' => []]);
        $this->atDenver('2026-12-31 12:00');

        $response = $this->get('/admin/attendance?month=2026-11')->assertOk();

        $this->assertSame(30, $response->viewData('daysInMonth'));
        $this->assertCount(1, $response->viewData('employees')->firstWhere('id', $employee->id)->attendances);
        $this->assertSame([], $this->clickableDates('/admin/attendance?month=2026-11'));
    }

    public function test_profile_payroll_and_report_defaults_use_the_denver_day(): void
    {
        $employee = $this->employee();
        foreach (['2026-12-28', '2026-12-31'] as $date) {
            Attendance::create(['employee_id' => $employee->id, 'attendance_date' => $date, 'attendance' => 'Present', 'entries' => []]);
        }
        $this->atDenver('2026-12-31 18:30');

        $profile = $this->get("/admin/employees/{$employee->id}/profile-report")->assertOk();
        $this->assertSame('2026-12-31', $profile->viewData('toDate')->format('Y-m-d'));
        $this->assertSame(['2026-12-31', '2026-12-28'], $profile->viewData('attendances')->pluck('attendance_date')->all());

        $payroll = $this->get('/admin/hr/payrolls/create')->assertOk();
        $this->assertSame('2026-12-01', $payroll->viewData('defaultStart'));
        $payroll->assertSee('name="payment_date" value="2026-12-31"', false);

        $this->assertSame('2026-12-01', $this->get('/admin/reports/employees')->assertOk()->viewData('filters')['start_date']);
    }

    public function test_monthly_pdf_covers_the_requested_denver_month(): void
    {
        $employee = $this->employee();
        $this->atDenver('2026-12-31 18:30');

        $this->get('/admin/attendance')->assertSee('value="2026-12" required', false);
        $this->get("/admin/attendance/report-pdf?employee_id={$employee->id}&month=2026-12")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
