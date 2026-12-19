<?php

namespace Tests\Feature\Hr;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class HrCommandsTest extends HrTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function attendance(int $id, int $employeeId, string $date, array $hours): void
    {
        DB::table('attendances')->insert(['id' => $id, 'employee_id' => $employeeId, 'attendance_date' => $date, 'attendance' => 'Present'] + $hours);
    }

    private function payroll(string $number, int $employeeId, string $start, string $end): void
    {
        DB::table('payrolls')->insert(['payroll_number' => $number, 'employee_id' => $employeeId, 'pay_period_start' => $start, 'pay_period_end' => $end, 'pay_month' => substr($start, 0, 7)]);
    }

    private function snapshot(): array
    {
        return array_map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson(), ['employees', 'attendances', 'payrolls', 'departments']);
    }

    public function test_check_hours_lists_impossible_records_and_their_payrolls_without_changing_anything(): void
    {
        $a = $this->employee()->id;
        $b = $this->employee()->id;
        $this->attendance(9001, $a, '2026-11-30', ['stay_hours' => -8]);
        $this->attendance(9002, $a, '2026-11-05', ['working_hours' => 24.5]);
        $this->attendance(9003, $a, '2026-11-06', ['working_hours' => 0, 'stay_hours' => 24]);
        $this->attendance(9004, $b, '2026-11-05', ['working_hours' => 8]);
        $this->payroll('PAY-HIT', $a, '2026-11-01', '2026-11-30');
        $this->payroll('PAY-OTHER-MONTH', $a, '2026-12-01', '2026-12-31');
        $this->payroll('PAY-OTHER-PERSON', $b, '2026-11-01', '2026-11-30');
        $before = $this->snapshot();

        $this->assertSame(0, Artisan::call('hr:check-hours'));
        $output = Artisan::output();

        $this->assertStringContainsString('2 attendance record(s)', $output);
        $this->assertStringContainsString('1 payroll(s)', $output);
        $this->assertStringContainsString('PAY-HIT', $output);
        $this->assertStringContainsString('9001, 9002', $output);
        foreach (['9003', '9004', 'PAY-OTHER'] as $absent) {
            $this->assertStringNotContainsString($absent, $output);
        }
        $this->assertSame($before, $this->snapshot());
    }

    public function test_check_hours_reports_when_all_is_well(): void
    {
        $this->artisan('hr:check-hours')->expectsOutputToContain('No attendance records')->assertSuccessful();
    }

    private function seedEmployee21(string $code = '001'): void
    {
        DB::table('employees')->insert([
            ['id' => 21, 'employee_id' => $code, 'employee_department_id' => 565, 'updated_at' => '2026-07-10 22:50:00'],
            ['id' => 22, 'employee_id' => 'OTHER', 'employee_department_id' => 565, 'updated_at' => '2026-07-10 22:50:00'],
        ]);
    }

    public function test_clearing_the_department_touches_only_employee_21_is_logged_and_can_be_rolled_back(): void
    {
        $this->seedEmployee21();
        $before = $this->snapshot();
        Log::spy();

        $this->artisan('hr:clear-missing-department')->assertSuccessful();

        $this->assertNull(DB::table('employees')->find(21)->employee_department_id);
        $this->assertSame(565, DB::table('employees')->find(22)->employee_department_id);
        Log::shouldHaveReceived('info')->once()->withArgs(fn ($message, $context) => $context === ['employee_id' => 21, 'from' => 565, 'to' => null]);

        $this->artisan('hr:clear-missing-department --rollback')->assertSuccessful();
        $this->assertSame($before, $this->snapshot());
        $this->artisan('hr:clear-missing-department --rollback')->assertFailed();
    }

    public function test_clearing_the_department_refuses_in_production_or_for_someone_else(): void
    {
        $this->seedEmployee21('SOMEONE-ELSE');
        $before = $this->snapshot();
        $this->artisan('hr:clear-missing-department')->assertFailed();

        DB::table('employees')->where('id', 21)->update(['employee_id' => '001']);
        $this->app['env'] = 'production';
        $this->artisan('hr:clear-missing-department')->expectsOutputToContain('production')->assertFailed();
        $this->app['env'] = 'testing';

        DB::table('employees')->where('id', 21)->update(['employee_id' => 'SOMEONE-ELSE']);
        $this->assertSame($before, $this->snapshot());
    }
}
