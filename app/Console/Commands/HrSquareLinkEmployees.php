<?php

namespace App\Console\Commands;

use App\Services\Hr\SquareHrException;
use App\Services\Hr\SquareTeamSync;
use Illuminate\Console\Command;

class HrSquareLinkEmployees extends Command
{
    protected $signature = 'hr:square-link-employees {--dry-run : Show the matches without saving them}';

    protected $description = 'Link employees to Square team members by email, then phone. Changes nothing in Square.';

    public function handle(SquareTeamSync $sync): int
    {
        try {
            $members = $sync->teamMembers();
        } catch (SquareHrException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $plan = $sync->plan($members);
        $dryRun = $this->option('dry-run');
        $rows = [];
        $failed = 0;

        foreach ($plan['link'] as $match) {
            $result = $dryRun ? 'Would link' : 'Linked';

            if (! $dryRun) {
                try {
                    $sync->link($match['employee'], $match['member']['id'], $members);
                } catch (SquareHrException $e) {
                    $result = $e->getMessage();
                    $failed++;
                }
            }

            $rows[] = [...$this->employee($match), $this->member($match['member']), $match['by'], $result];
        }

        $this->section('Matched by email or phone', ['ID', 'Employee', 'Square team member', 'Matched by', 'Result'], $rows);
        $this->section('Please confirm on the employee profile', ['ID', 'Employee', 'Possible team members', 'Why'], array_map(
            fn ($item) => [...$this->employee($item), implode(', ', array_map($this->member(...), $item['members'])), $item['reason']],
            $plan['confirm']
        ));
        $this->section('No match in Square', ['ID', 'Employee'], array_map($this->employee(...), $plan['unmatched']));
        $this->section('Linked, but needs attention', ['ID', 'Employee', 'Problem'], array_map(
            fn ($item) => [...$this->employee($item), $item['reason']],
            $plan['broken']
        ));

        $this->info(sprintf(
            '%s: %d. To confirm: %d. No match: %d. Needs attention: %d.%s',
            $dryRun ? 'Would link' : 'Linked',
            count($plan['link']) - $failed,
            count($plan['confirm']),
            count($plan['unmatched']),
            count($plan['broken']),
            $dryRun ? ' Nothing was saved.' : ''
        ));

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function section(string $title, array $headers, array $rows): void
    {
        if ($rows) {
            $this->line("\n{$title}");
            $this->table($headers, $rows);
        }
    }

    private function employee(array $item): array
    {
        return [$item['employee']->id, $item['employee']->name];
    }

    private function member(array $member): string
    {
        return ($member['name'] ?: 'No name')." ({$member['id']})";
    }
}
