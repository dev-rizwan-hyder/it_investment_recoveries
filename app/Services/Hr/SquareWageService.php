<?php

namespace App\Services\Hr;

use App\Models\Employee;
use Square\TeamMembers\WageSetting\Requests\GetWageSettingRequest;
use Square\TeamMembers\WageSetting\Requests\UpdateWageSettingRequest;
use Square\Types\JobAssignment;
use Square\Types\Money;
use Square\Types\WageSetting;

class SquareWageService
{
    public function __construct(private SquareHrClient $square) {}

    /**
     * Fetch the current Square WageSetting for a linked employee.
     *
     * @return ?array{
     *   job_title: string,
     *   pay_type: string,
     *   hourly_rate: ?float,
     *   annual_rate: ?float,
     *   weekly_hours: ?int,
     *   is_overtime_exempt: bool,
     *   version: ?int
     * }
     *
     * @throws SquareHrException
     */
    public function getWageSetting(Employee $employee): ?array
    {
        if (! $employee->square_team_member_id) {
            return null;
        }

        $ws = $this->square->call(function ($client) use ($employee) {
            return $client->teamMembers->wageSetting
                ->get(new GetWageSettingRequest(['teamMemberId' => $employee->square_team_member_id]))
                ->getWageSetting();
        });

        if (! $ws) {
            return null;
        }

        $assignments = $ws->getJobAssignments() ?? [];
        $primary = $assignments[0] ?? null;

        return [
            'job_title' => $primary?->getJobTitle() ?? 'Staff',
            'pay_type' => $primary?->getPayType() ?? 'HOURLY',
            'hourly_rate' => $primary?->getHourlyRate()?->getAmount() !== null
                ? round($primary->getHourlyRate()->getAmount() / 100, 2)
                : null,
            'annual_rate' => $primary?->getAnnualRate()?->getAmount() !== null
                ? round($primary->getAnnualRate()->getAmount() / 100, 2)
                : null,
            'weekly_hours' => $primary?->getWeeklyHours(),
            'is_overtime_exempt' => (bool) ($ws->getIsOvertimeExempt() ?? false),
            'version' => $ws->getVersion(),
        ];
    }

    /**
     * Create or update a Square WageSetting (Hourly or Fixed/Salary) for a linked employee.
     *
     * @throws SquareHrException
     */
    public function updateWageSetting(Employee $employee, array $input): array
    {
        if (! $employee->square_team_member_id) {
            throw new SquareHrException('Link this employee to a Square team member first.');
        }

        $payType = strtoupper((string) ($input['pay_type'] ?? 'HOURLY')) === 'SALARY' ? 'SALARY' : 'HOURLY';
        $jobTitle = trim((string) ($input['job_title'] ?? 'Staff')) ?: 'Staff';
        $isExempt = (bool) ($input['is_overtime_exempt'] ?? false);

        if ($payType === 'SALARY') {
            $annualCents = max(0, (int) round(((float) ($input['annual_rate'] ?? 0)) * 100));
            $weeklyHours = max(1, min(168, (int) ($input['weekly_hours'] ?? 40)));
            $assignment = new JobAssignment([
                'jobTitle' => $jobTitle,
                'payType' => 'SALARY',
                'annualRate' => new Money(['amount' => $annualCents, 'currency' => 'USD']),
                'weeklyHours' => $weeklyHours,
            ]);
        } else {
            $hourlyCents = max(0, (int) round(((float) ($input['hourly_rate'] ?? 0)) * 100));
            $assignment = new JobAssignment([
                'jobTitle' => $jobTitle,
                'payType' => 'HOURLY',
                'hourlyRate' => new Money(['amount' => $hourlyCents, 'currency' => 'USD']),
            ]);
        }

        $updated = $this->square->call(function ($client) use ($employee, $assignment, $isExempt) {
            return $client->teamMembers->wageSetting->update(new UpdateWageSettingRequest([
                'teamMemberId' => $employee->square_team_member_id,
                'wageSetting' => new WageSetting([
                    'jobAssignments' => [$assignment],
                    'isOvertimeExempt' => $isExempt,
                ]),
            ]))->getWageSetting();
        });

        $primary = ($updated?->getJobAssignments() ?? [])[0] ?? null;

        return [
            'job_title' => $primary?->getJobTitle() ?? $jobTitle,
            'pay_type' => $primary?->getPayType() ?? $payType,
            'hourly_rate' => $primary?->getHourlyRate()?->getAmount() !== null
                ? round($primary->getHourlyRate()->getAmount() / 100, 2)
                : null,
            'annual_rate' => $primary?->getAnnualRate()?->getAmount() !== null
                ? round($primary->getAnnualRate()->getAmount() / 100, 2)
                : null,
            'weekly_hours' => $primary?->getWeeklyHours(),
            'is_overtime_exempt' => (bool) ($updated?->getIsOvertimeExempt() ?? $isExempt),
            'version' => $updated?->getVersion(),
        ];
    }
}
