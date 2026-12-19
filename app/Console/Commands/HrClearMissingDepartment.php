<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * One-off repair: employee 21 points to department 565, which doesn't exist.
 * A command rather than a migration, because /admin/system/run-migrations runs every pending migration.
 */
class HrClearMissingDepartment extends Command
{
    private const EMPLOYEE_ID = 21;

    private const EMPLOYEE_CODE = '001';

    private const DEPARTMENT_ID = 565;

    private const UNDO_FILE = 'hr/employee-21-department.json';

    protected $signature = 'hr:clear-missing-department {--rollback : Put the old department ID back}';

    protected $description = 'Clear the non-existent department 565 from employee 21. Touches no other record and refuses to run in production.';

    public function handle(): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('Refusing to run in production.');

            return self::FAILURE;
        }

        return $this->option('rollback') ? $this->rollback() : $this->clear();
    }

    private function clear(): int
    {
        if (DB::table('departments')->where('id', self::DEPARTMENT_ID)->exists()) {
            return $this->refuse('Department '.self::DEPARTMENT_ID.' exists here, so there is nothing to repair.');
        }
        if (! $this->employee(self::DEPARTMENT_ID)->exists()) {
            return $this->refuse('Employee 21 (code 001) with department 565 was not found.');
        }

        // Saved first, so the change can always be undone.
        $saved = Storage::disk('local')->put(self::UNDO_FILE, json_encode([
            'employee_id' => self::EMPLOYEE_ID,
            'employee_department_id' => self::DEPARTMENT_ID,
            'cleared_at' => now()->toIso8601String(),
        ]));
        if (! $saved) {
            return $this->refuse('Could not save the undo file.');
        }

        $this->employee(self::DEPARTMENT_ID)->update(['employee_department_id' => null]);

        return $this->report(self::DEPARTMENT_ID, null);
    }

    private function rollback(): int
    {
        if (! Storage::disk('local')->exists(self::UNDO_FILE)) {
            return $this->refuse('This command has not changed anything here, so there is nothing to roll back.');
        }
        if ($this->employee(null)->update(['employee_department_id' => self::DEPARTMENT_ID]) === 0) {
            return $this->refuse('Employee 21 was changed or removed since, so it was left alone.');
        }

        Storage::disk('local')->delete(self::UNDO_FILE);

        return $this->report(null, self::DEPARTMENT_ID);
    }

    private function employee(?int $departmentId)
    {
        return DB::table('employees')
            ->where('id', self::EMPLOYEE_ID)
            ->where('employee_id', self::EMPLOYEE_CODE)
            ->where('employee_department_id', $departmentId);
    }

    private function report(?int $from, ?int $to): int
    {
        Log::info('hr:clear-missing-department changed employee_department_id', ['employee_id' => self::EMPLOYEE_ID, 'from' => $from, 'to' => $to]);
        $this->info(sprintf('Employee 21: department changed from %s to %s.', $from ?? 'NULL', $to ?? 'NULL'));

        return self::SUCCESS;
    }

    private function refuse(string $reason): int
    {
        $this->warn("{$reason} Nothing was changed.");

        return self::FAILURE;
    }
}
