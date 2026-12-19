<?php

namespace App\Console\Commands;

use App\Services\Hr\SquareHrClient;
use App\Services\Hr\SquareHrException;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Square\Labor\BreakTypes\Requests\CreateBreakTypeRequest;
use Square\Labor\BreakTypes\Requests\ListBreakTypesRequest;
use Square\Labor\Requests\CreateTimecardRequest;
use Square\Types\Break_;
use Square\Types\BreakType;
use Square\Types\CreateTeamMemberRequest;
use Square\Types\JobAssignment;
use Square\Types\Money;
use Square\Types\TeamMember;
use Square\Types\Timecard;
use Square\Types\TimecardWage;
use Square\Types\WageSetting;

class HrSquareSeedSandbox extends Command
{
    protected $signature = 'hr:square-seed-sandbox {--location= : Square sandbox location ID}';

    protected $description = 'Seed 2 test team members and a week of test timecards in the Square SANDBOX only.';

    public function handle(SquareHrClient $square): int
    {
        if (strtolower(trim((string) config('services.square.environment'))) !== 'sandbox') {
            $this->error('Refused: hr:square-seed-sandbox only runs when SQUARE_ENVIRONMENT=sandbox.');

            return self::FAILURE;
        }

        $tz = config('hr.timezone');
        $today = CarbonImmutable::now($tz)->startOfDay();

        try {
            $result = $square->call(function ($client) use ($today, $tz) {
                $locationId = $this->option('location') ?: (config('services.square.location_id') ?: null);
                if (! $locationId) {
                    $locations = $client->locations->list()->getLocations() ?? [];
                    $locationId = $locations[0]?->getId() ?? null;
                }

                if (! $locationId) {
                    throw new SquareHrException('No Square sandbox location found. Pass --location= or set SQUARE_LOCATION_ID.');
                }

                [$paidBreakTypeId, $unpaidBreakTypeId] = $this->ensureBreakTypes($client, $locationId);

                $members = [
                    $this->createTeamMember($client, 'Alex', 'Rivera', 'alex.rivera.sandbox@example.test', '+13035550111', $locationId, 'Cashier', 2250),
                    $this->createTeamMember($client, 'Samira', 'Patel', 'samira.patel.sandbox@example.test', '+13035550112', $locationId, 'Technician', 2500),
                ];

                $timecardsCreated = 0;

                // 5 regular days + 1 day with paid + unpaid break + 1 overnight shift + 1 day with 2 shifts
                for ($offset = 6; $offset >= 2; $offset--) {
                    $day = $today->subDays($offset);
                    $breaks = $offset === 4 ? [
                        new Break_([
                            'breakTypeId' => $paidBreakTypeId,
                            'name' => 'Paid Rest Break',
                            'expectedDuration' => 'PT10M',
                            'isPaid' => true,
                            'startAt' => $day->setTime(11, 0)->toRfc3339String(),
                            'endAt' => $day->setTime(11, 10)->toRfc3339String(),
                        ]),
                        new Break_([
                            'breakTypeId' => $unpaidBreakTypeId,
                            'name' => 'Unpaid Lunch',
                            'expectedDuration' => 'PT30M',
                            'isPaid' => false,
                            'startAt' => $day->setTime(13, 0)->toRfc3339String(),
                            'endAt' => $day->setTime(13, 30)->toRfc3339String(),
                        ]),
                    ] : [];

                    $this->createTimecard($client, $locationId, $members[0]['id'], 'Cashier', 2250, $day->setTime(9, 0), $day->setTime(17, 0), $tz, $breaks);
                    $timecardsCreated++;
                }

                // Overnight shift for Alex (yesterday 22:00 -> today 06:00)
                $overnightStart = $today->subDay()->setTime(22, 0);
                $overnightEnd = $today->setTime(6, 0);
                $this->createTimecard($client, $locationId, $members[0]['id'], 'Cashier', 2250, $overnightStart, $overnightEnd, $tz);
                $timecardsCreated++;

                // Two shifts on one day for Samira
                $twoShiftDay = $today->subDays(2);
                $this->createTimecard($client, $locationId, $members[1]['id'], 'Technician', 2500, $twoShiftDay->setTime(8, 0), $twoShiftDay->setTime(12, 0), $tz);
                $this->createTimecard($client, $locationId, $members[1]['id'], 'Technician', 2500, $twoShiftDay->setTime(13, 0), $twoShiftDay->setTime(17, 0), $tz);
                $timecardsCreated += 2;

                // Additional regular shifts for Samira
                for ($offset = 5; $offset >= 3; $offset--) {
                    $day = $today->subDays($offset);
                    $this->createTimecard($client, $locationId, $members[1]['id'], 'Technician', 2500, $day->setTime(9, 0), $day->setTime(17, 0), $tz);
                    $timecardsCreated++;
                }

                return compact('locationId', 'members', 'timecardsCreated');
            });
        } catch (SquareHrException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Seeded Square sandbox location {$result['locationId']}: 2 team members, {$result['timecardsCreated']} timecards.");
        $this->table(
            ['Square Team Member ID', 'Name', 'Email'],
            array_map(fn ($m) => [$m['id'], $m['name'], $m['email']], $result['members'])
        );

        return self::SUCCESS;
    }

    /** @return array{0: string, 1: string} */
    private function ensureBreakTypes($client, string $locationId): array
    {
        $existing = collect(iterator_to_array(
            $client->labor->breakTypes->list(new ListBreakTypesRequest(['locationId' => $locationId]))
        ));

        $paid = $existing->first(fn (BreakType $b) => $b->getIsPaid());
        if (! $paid) {
            $paid = $client->labor->breakTypes->create(new CreateBreakTypeRequest([
                'idempotencyKey' => (string) Str::uuid(),
                'breakType' => new BreakType([
                    'locationId' => $locationId,
                    'breakName' => 'Paid Rest Break',
                    'expectedDuration' => 'PT10M',
                    'isPaid' => true,
                ]),
            ]))->getBreakType();
        }

        $unpaid = $existing->first(fn (BreakType $b) => ! $b->getIsPaid());
        if (! $unpaid) {
            $unpaid = $client->labor->breakTypes->create(new CreateBreakTypeRequest([
                'idempotencyKey' => (string) Str::uuid(),
                'breakType' => new BreakType([
                    'locationId' => $locationId,
                    'breakName' => 'Unpaid Lunch',
                    'expectedDuration' => 'PT30M',
                    'isPaid' => false,
                ]),
            ]))->getBreakType();
        }

        return [$paid->getId(), $unpaid->getId()];
    }

    private function createTeamMember($client, string $first, string $last, string $email, string $phone, string $locationId, string $jobTitle, int $hourlyCents): array
    {
        $member = $client->teamMembers->create(new CreateTeamMemberRequest([
            'idempotencyKey' => (string) Str::uuid(),
            'teamMember' => new TeamMember([
                'givenName' => $first,
                'familyName' => $last,
                'emailAddress' => $email,
                'phoneNumber' => $phone,
                'status' => 'ACTIVE',
                'wageSetting' => new WageSetting([
                    'isJobExempt' => false,
                    'jobAssignments' => [
                        new JobAssignment([
                            'jobTitle' => $jobTitle,
                            'payType' => 'HOURLY',
                            'hourlyRate' => new Money(['amount' => $hourlyCents, 'currency' => 'USD']),
                        ]),
                    ],
                ]),
            ]),
        ]))->getTeamMember();

        return [
            'id' => $member->getId(),
            'name' => trim($first.' '.$last),
            'email' => $email,
        ];
    }

    private function createTimecard(
        $client,
        string $locationId,
        string $teamMemberId,
        string $jobTitle,
        int $hourlyCents,
        CarbonImmutable $start,
        CarbonImmutable $end,
        string $tz,
        array $breaks = []
    ): void {
        $client->labor->createTimecard(new CreateTimecardRequest([
            'idempotencyKey' => (string) Str::uuid(),
            'timecard' => new Timecard([
                'locationId' => $locationId,
                'teamMemberId' => $teamMemberId,
                'timezone' => $tz,
                'startAt' => $start->toRfc3339String(),
                'endAt' => $end->toRfc3339String(),
                'breaks' => $breaks ?: null,
                'wage' => new TimecardWage([
                    'title' => $jobTitle,
                    'hourlyRate' => new Money(['amount' => $hourlyCents, 'currency' => 'USD']),
                ]),
            ]),
        ]));
    }
}
