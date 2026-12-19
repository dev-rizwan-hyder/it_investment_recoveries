<?php

namespace App\Console\Commands;

use App\Services\Hr\SquareHrException;
use App\Services\Hr\SquareTimecardSync;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class HrSquareSyncTimecards extends Command
{
    protected $signature = 'hr:square-sync-timecards
        {--from= : Start date in Denver time (Y-m-d)}
        {--to= : End date in Denver time (Y-m-d)}
        {--location= : Square location ID (defaults to SQUARE_LOCATION_ID)}
        {--dry-run : Preview changes without saving}';

    protected $description = 'Sync Square Labor timecards into HR attendance records.';

    public function handle(SquareTimecardSync $sync): int
    {
        $tz = config('hr.timezone');
        $today = CarbonImmutable::now($tz);

        $to = $this->parseDate($this->option('to'), $tz) ?? $today;
        $days = max(1, (int) config('hr.square.sync_days', 14));
        $from = $this->parseDate($this->option('from'), $tz) ?? $to->subDays($days - 1);

        if ($from === false || $to === false) {
            $this->error('Dates must use the Y-m-d format (e.g. 2026-12-19).');

            return self::FAILURE;
        }

        if ($from->greaterThan($to)) {
            $this->error('--from must be on or before --to.');

            return self::FAILURE;
        }

        $locationId = $this->option('location') ?: (config('services.square.location_id') ?: null);
        $dryRun = (bool) $this->option('dry-run');

        try {
            $summary = $sync->syncRange($from, $to, $locationId, $dryRun);
        } catch (SquareHrException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            '%s %s to %s: created %d, updated %d, unchanged %d, open %d, conflicts %d, skipped unlinked %d.%s',
            $dryRun ? 'Dry run' : 'Synced',
            $from->toDateString(),
            $to->toDateString(),
            $summary['created'],
            $summary['updated'],
            $summary['unchanged'],
            $summary['open'],
            count($summary['conflicts']),
            count($summary['skipped_unlinked']),
            $dryRun ? ' Nothing was saved.' : ''
        ));

        if ($summary['skipped_unlinked'] !== []) {
            $this->warn('Skipped timecards for unlinked Square team members:');
            $this->table(
                ['Timecard ID', 'Square Team Member ID', 'Start At'],
                array_map(fn ($item) => [
                    $item['square_timecard_id'],
                    $item['square_team_member_id'],
                    $item['start_at'],
                ], $summary['skipped_unlinked'])
            );
        }

        if ($summary['conflicts'] !== []) {
            $this->warn('Manual correction conflicts (not overwritten):');
            $this->table(
                ['Employee ID', 'Attendance Date'],
                array_map(fn ($item) => [$item['employee_id'], $item['attendance_date']], $summary['conflicts'])
            );
        }

        return self::SUCCESS;
    }

    private function parseDate(?string $value, string $tz): CarbonImmutable|false|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $value, $tz) ?: false;
    }
}
