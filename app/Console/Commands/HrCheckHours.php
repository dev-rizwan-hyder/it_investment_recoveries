<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HrCheckHours extends Command
{
    private const HOUR_COLUMNS = ['working_hours', 'total_break_hours', 'stay_hours'];

    protected $signature = 'hr:check-hours';

    protected $description = 'List attendance with negative or over-24 hours, and the payrolls covering it. Read-only: changes nothing.';

    public function handle(): int
    {
        $attendances = $this->impossibleAttendances();

        if ($attendances->isEmpty()) {
            $this->info('No attendance records have hours below 0 or above 24.');

            return self::SUCCESS;
        }

        $this->warn("{$attendances->count()} attendance record(s) with hours below 0 or above 24:");
        $this->table(
            ['ID', 'Employee', 'Date', 'Status', 'In', 'Out', 'Worked', 'Break', 'Stay', 'In trash'],
            $attendances->map(fn ($a) => [
                $a->id, $this->employee($a), $a->attendance_date, $a->attendance, $a->check_in, $a->check_out,
                $a->working_hours, $a->total_break_hours, $a->stay_hours, $a->deleted_at ? 'yes' : 'no',
            ])
        );

        $payrolls = $this->payrollsCovering($attendances);

        if ($payrolls->isEmpty()) {
            $this->info('No payroll covers these records.');
        } else {
            $this->warn("{$payrolls->count()} payroll(s) whose period includes such a record:");
            $this->table(
                ['ID', 'Number', 'Employee', 'Period', 'Status', 'Hours', 'Net', 'Attendance IDs', 'In trash'],
                $payrolls->map(fn ($p) => [
                    $p->id, $p->payroll_number, $this->employee($p), "{$p->pay_period_start} to {$p->pay_period_end}",
                    $p->payment_status, $p->total_hours_worked, $p->net_salary, $p->attendance_ids, $p->deleted_at ? 'yes' : 'no',
                ])
            );
        }

        $this->line('Nothing was changed.');

        return self::SUCCESS;
    }

    private function impossibleAttendances(): Collection
    {
        return DB::table('attendances as a')
            ->leftJoin('employees as e', 'e.id', '=', 'a.employee_id')
            ->where(function ($query) {
                foreach (self::HOUR_COLUMNS as $column) {
                    $query->orWhere("a.{$column}", '<', 0)->orWhere("a.{$column}", '>', 24);
                }
            })
            ->orderBy('a.attendance_date')->orderBy('a.id')
            ->get(['a.*', 'e.name', 'e.employee_id as employee_code']);
    }

    private function payrollsCovering(Collection $attendances): Collection
    {
        return DB::table('payrolls as p')
            ->join('attendances as a', function ($join) {
                $join->on('a.employee_id', '=', 'p.employee_id')
                    ->on('a.attendance_date', '>=', 'p.pay_period_start')
                    ->on('a.attendance_date', '<=', 'p.pay_period_end');
            })
            ->leftJoin('employees as e', 'e.id', '=', 'p.employee_id')
            ->whereIn('a.id', $attendances->pluck('id'))
            ->orderBy('p.id')->orderBy('a.id')
            ->get(['p.*', 'e.name', 'e.employee_id as employee_code', 'a.id as attendance_id'])
            ->groupBy('id')
            ->map(function (Collection $rows) {
                $payroll = $rows->first();
                $payroll->attendance_ids = $rows->pluck('attendance_id')->implode(', ');

                return $payroll;
            })
            ->values();
    }

    private function employee(object $row): string
    {
        return $row->name === null ? "#{$row->employee_id} (missing)" : "#{$row->employee_id} {$row->name} ({$row->employee_code})";
    }
}
