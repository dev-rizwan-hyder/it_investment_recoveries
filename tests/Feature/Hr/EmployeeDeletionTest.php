<?php

namespace Tests\Feature\Hr;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Payroll;
use Illuminate\Database\QueryException;

class EmployeeDeletionTest extends HrTestCase
{
    private function trashedEmployee(): Employee
    {
        $employee = $this->employee();
        $employee->delete();

        return $employee;
    }

    private function payrollFor(Employee $employee): Payroll
    {
        return Payroll::create([
            'payroll_number' => 'PAY-'.uniqid(),
            'employee_id' => $employee->id,
            'pay_period_start' => '2026-11-01',
            'pay_period_end' => '2026-11-30',
            'pay_month' => '2026-11',
            'net_salary' => 1000,
            'payment_status' => 'Paid',
        ]);
    }

    private function attendanceFor(Employee $employee): Attendance
    {
        return Attendance::create(['employee_id' => $employee->id, 'attendance_date' => '2026-11-02', 'attendance' => 'Present', 'entries' => []]);
    }

    public function test_an_employee_with_payroll_cannot_be_permanently_deleted(): void
    {
        $employee = $this->trashedEmployee();
        $payroll = $this->payrollFor($employee);

        $response = $this->deleteJson("/admin/trash/employees/{$employee->id}/force-delete")->assertStatus(422)->assertJson(['success' => false]);

        $this->assertStringContainsString('1 payroll', $response->json('message'));
        $this->assertModelExists($payroll);
        $this->assertSoftDeleted($employee);
    }

    public function test_attendance_and_trashed_payroll_also_block_deletion(): void
    {
        $withAttendance = $this->trashedEmployee();
        $attendance = $this->attendanceFor($withAttendance);
        $withTrashedPayroll = $this->trashedEmployee();
        $payroll = $this->payrollFor($withTrashedPayroll);
        $payroll->delete();

        $this->deleteJson("/admin/trash/employees/{$withAttendance->id}/force-delete")->assertStatus(422);
        $this->deleteJson("/admin/trash/employees/{$withTrashedPayroll->id}/force-delete")->assertStatus(422);

        $this->assertModelExists($attendance);
        $this->assertSoftDeleted($payroll);
    }

    public function test_bulk_delete_and_empty_trash_skip_protected_employees(): void
    {
        foreach (['bulk', 'empty'] as $way) {
            $protected = $this->trashedEmployee();
            $payroll = $this->payrollFor($protected);
            $free = $this->trashedEmployee();

            $response = $way === 'bulk'
                ? $this->deleteJson('/admin/trash/bulk-force-delete', ['items' => [
                    ['id' => $protected->id, 'section' => 'employees'],
                    ['id' => $free->id, 'section' => 'employees'],
                ]])
                : $this->deleteJson('/admin/trash/employees/empty');

            $response->assertOk()->assertJson(['success' => true]);
            $this->assertStringContainsString('kept', $response->json('message'));
            $this->assertModelExists($payroll);
            $this->assertSoftDeleted($protected);
            $this->assertModelMissing($free);
        }
    }

    public function test_bulk_delete_of_only_protected_employees_reports_failure(): void
    {
        $employee = $this->trashedEmployee();
        $this->payrollFor($employee);

        $this->deleteJson('/admin/trash/bulk-force-delete', ['items' => [['id' => $employee->id, 'section' => 'employees']]])
            ->assertStatus(422)->assertJson(['success' => false]);
        $this->assertSoftDeleted($employee);
    }

    public function test_trash_restore_and_deleting_an_employee_without_records_still_work(): void
    {
        $employee = $this->employee();
        $payroll = $this->payrollFor($employee);

        $this->delete("/admin/employees/{$employee->id}")->assertRedirect();
        $this->assertSoftDeleted($employee);
        $this->postJson("/admin/trash/employees/{$employee->id}/restore")->assertOk();
        $this->assertNotSoftDeleted($employee);
        $this->assertModelExists($payroll);

        $free = $this->trashedEmployee();
        $this->deleteJson("/admin/trash/employees/{$free->id}/force-delete")->assertOk();
        $this->assertModelMissing($free);
    }

    public function test_the_database_itself_refuses(): void
    {
        foreach (['payrollFor', 'attendanceFor'] as $make) {
            $employee = $this->trashedEmployee();
            $record = $this->$make($employee);

            try {
                $employee->forceDelete();
                $this->fail("The database allowed the delete ({$make}).");
            } catch (QueryException $e) {
                $this->assertStringContainsString('foreign key constraint', $e->getMessage());
            }
            $this->assertModelExists($record);
        }
    }
}
