<?php

namespace App\Services\Hr;

use App\Models\Employee;
use Square\Team\Requests\CreateJobRequest;
use Square\Team\Requests\ListJobsRequest;
use Square\TeamMembers\WageSetting\Requests\GetWageSettingRequest;
use Square\TeamMembers\WageSetting\Requests\UpdateWageSettingRequest;
use Square\Types\Job;
use Square\Types\JobAssignment;
use Square\Types\Money;
use Square\Types\WageSetting;
use Illuminate\Support\Str;

class SquareWageService
{
    public function __construct(private SquareHrClient $square) {}

    /**
     * List jobs configured in Square (Team API).
     *
     * @return array<int, array{id: string, title: string, is_tip_eligible: bool}>
     *
     * @throws SquareHrException
     */
    public function listJobs(): array
    {
        return $this->square->call(function ($client) {
            $res = $client->team->listJobs(new ListJobsRequest());
            $jobs = [];
            foreach ($res->getJobs() ?? [] as $job) {
                $id = $job->getId();
                $title = $job->getTitle();
                if (! $id || ! $title) {
                    continue;
                }
                $jobs[] = [
                    'id' => $id,
                    'title' => $title,
                    'is_tip_eligible' => (bool) ($job->getIsTipEligible() ?? false),
                ];
            }

            usort($jobs, fn ($a, $b) => strcasecmp($a['title'], $b['title']));

            return $jobs;
        });
    }

    /**
     * Create a new job in Square (Team API).
     *
     * @return array{id: string, title: string, is_tip_eligible: bool}
     *
     * @throws SquareHrException
     */
    public function createJob(string $title, bool $isTipEligible = false): array
    {
        $cleanTitle = trim($title);
        if ($cleanTitle === '') {
            throw new SquareHrException('Job title cannot be empty.');
        }

        // Reuse existing Square job with the same title (case-insensitive) to avoid duplicate-title errors
        foreach ($this->listJobs() as $existing) {
            if (strcasecmp($existing['title'], $cleanTitle) === 0) {
                return $existing;
            }
        }

        return $this->square->call(function ($client) use ($cleanTitle, $isTipEligible) {
            $job = $client->team->createJob(new CreateJobRequest([
                'idempotencyKey' => (string) Str::uuid(),
                'job' => new Job([
                    'title' => $cleanTitle,
                    'isTipEligible' => $isTipEligible,
                ]),
            ]))->getJob();

            if (! $job || ! $job->getId()) {
                throw new SquareHrException('Square did not return a created job.');
            }

            return [
                'id' => $job->getId(),
                'title' => $job->getTitle() ?? $cleanTitle,
                'is_tip_eligible' => (bool) ($job->getIsTipEligible() ?? $isTipEligible),
            ];
        });
    }

    /**
     * Fetch the current Square WageSetting for a linked employee.
     *
     * @return ?array{
     *   job_id: ?string,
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
            'job_id' => $primary?->getJobId(),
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
        $isExempt = (bool) ($input['is_overtime_exempt'] ?? false);

        $jobId = trim((string) ($input['job_id'] ?? ''));
        $newJobTitle = trim((string) ($input['new_job_title'] ?? ''));
        $jobTitle = trim((string) ($input['job_title'] ?? ''));

        if ($newJobTitle !== '') {
            $createdJob = $this->createJob($newJobTitle);
            $jobId = $createdJob['id'];
            $jobTitle = $createdJob['title'];
        } elseif ($jobId !== '' && $jobId !== '__new__' && $jobTitle === '') {
            foreach ($this->listJobs() as $existing) {
                if ($existing['id'] === $jobId) {
                    $jobTitle = $existing['title'];
                    break;
                }
            }
        }

        if ($jobId === '__new__') {
            $jobId = '';
        }
        $jobTitle = $jobTitle !== '' ? $jobTitle : 'Staff';

        $assignmentData = [
            'jobTitle' => $jobTitle,
            'payType' => $payType,
        ];
        if ($jobId !== '') {
            $assignmentData['jobId'] = $jobId;
        }

        if ($payType === 'SALARY') {
            $annualCents = max(0, (int) round(((float) ($input['annual_rate'] ?? 0)) * 100));
            $weeklyHours = max(1, min(168, (int) ($input['weekly_hours'] ?? 40)));
            $assignmentData['annualRate'] = new Money(['amount' => $annualCents, 'currency' => 'USD']);
            $assignmentData['weeklyHours'] = $weeklyHours;
        } else {
            $hourlyCents = max(0, (int) round(((float) ($input['hourly_rate'] ?? 0)) * 100));
            $assignmentData['hourlyRate'] = new Money(['amount' => $hourlyCents, 'currency' => 'USD']);
        }

        $assignment = new JobAssignment($assignmentData);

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
            'job_id' => $primary?->getJobId() ?? ($jobId !== '' ? $jobId : null),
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
