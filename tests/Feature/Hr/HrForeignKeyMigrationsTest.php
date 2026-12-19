<?php

namespace Tests\Feature\Hr;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/** Runs the migrations against the schema as it was before them, with existing rows. */
class HrForeignKeyMigrationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->loadBaselineSchema();

        // Same shape as the live data: a trashed employee with a missing department, and attendance.
        DB::table('employees')->insert(['id' => 21, 'employee_id' => '001', 'employee_department_id' => 565, 'deleted_at' => '2026-07-10 22:50:00']);
        DB::table('attendances')->insert(['id' => 45, 'employee_id' => 21, 'attendance_date' => '2026-06-05']);
        DB::table('payrolls')->insert(['id' => 1, 'payroll_number' => 'P1', 'employee_id' => 21, 'pay_period_start' => '2026-06-01', 'pay_period_end' => '2026-06-30', 'pay_month' => '2026-06']);
    }

    protected function tearDown(): void
    {
        $this->loadBaselineSchema(); // the next test rebuilds the current schema
        parent::tearDown();
    }

    private function migration(string $name): object
    {
        return require database_path("migrations/{$name}.php");
    }

    private function deleteRule(string $table): ?string
    {
        return DB::table('information_schema.REFERENTIAL_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('REFERENCED_TABLE_NAME', 'employees')
            ->value('DELETE_RULE');
    }

    public function test_both_migrations_keep_existing_rows_and_can_be_rolled_back(): void
    {
        $this->assertSame(['CASCADE', null], [$this->deleteRule('payrolls'), $this->deleteRule('attendances')]);
        $rows = fn () => array_map(fn ($t) => DB::table($t)->get()->toJson(), ['employees', 'attendances', 'payrolls']);
        $before = $rows();

        $payrolls = $this->migration('2026_12_19_000001_restrict_employee_delete_on_payrolls');
        $attendances = $this->migration('2026_12_19_000002_add_employee_foreign_key_to_attendances');
        $payrolls->up();
        $attendances->up();

        $this->assertSame(['RESTRICT', 'RESTRICT'], [$this->deleteRule('payrolls'), $this->deleteRule('attendances')]);
        $this->assertSame($before, $rows());

        $attendances->down();
        $payrolls->down();
        $this->assertSame(['CASCADE', null], [$this->deleteRule('payrolls'), $this->deleteRule('attendances')]);
        $this->assertSame($before, $rows());
    }

    public function test_the_attendance_key_is_not_added_while_orphans_exist(): void
    {
        DB::table('attendances')->insert(['id' => 99, 'employee_id' => 777, 'attendance_date' => '2026-06-05']);

        try {
            $this->migration('2026_12_19_000002_add_employee_foreign_key_to_attendances')->up();
            $this->fail('The migration ran despite an orphaned row.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Attendance ids: 99', $e->getMessage());
        }

        $this->assertNull($this->deleteRule('attendances'));
        $this->assertSame(2, DB::table('attendances')->count());
    }
}
