<?php

namespace App\Services\Hr;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\SquareTimecard;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Square\Labor\BreakTypes\Requests\CreateBreakTypeRequest;
use Square\Labor\BreakTypes\Requests\ListBreakTypesRequest;
use Square\Labor\Requests\CreateTimecardRequest;
use Square\Labor\Requests\RetrieveTimecardRequest;
use Square\Labor\Requests\SearchTimecardsRequest;
use Square\Labor\Requests\UpdateTimecardRequest;
use Square\Labor\TeamMemberWages\Requests\ListTeamMemberWagesRequest;
use Square\Types\Break_;
use Square\Types\BreakType;
use Square\Types\Money;
use Square\Types\Timecard;
use Square\Types\TimecardFilter;
use Square\Types\TimecardQuery;
use Square\Types\TimecardWage;

class SquareTimecardPusher
{
    public function __construct(private SquareHrClient $square) {}

    /** @throws OpenSquareTimecardException|SquareHrException */
    public function assertNoOpenTimecard(Employee $employee): void
    {
        if (! $employee->square_team_member_id) {
            return;
        }

        $open = $this->findOpenTimecard($employee->square_team_member_id);
        if ($open) {
            throw new OpenSquareTimecardException(
                'This employee already has an OPEN timecard in Square. Close it before checking in again.'
            );
        }
    }

    /** @throws OpenSquareTimecardException|SquareHrException */
    public function pushCheckIn(Employee $employee, Attendance $attendance, CarbonImmutable $at, bool $checkOpen = true): void
    {
        if (! $employee->square_team_member_id) {
            return;
        }

        if ($checkOpen) {
            $this->assertNoOpenTimecard($employee);
        }

        $created = $this->square->call(function ($client) use ($employee, $at) {
            $locationId = $this->locationId($client);
            $wage = $this->wageFor($client, $employee->square_team_member_id);

            $payload = [
                'locationId' => $locationId,
                'teamMemberId' => $employee->square_team_member_id,
                'timezone' => config('hr.timezone'),
                'startAt' => $at->toRfc3339String(),
            ];
            if ($wage) {
                $payload['wage'] = $wage;
            }

            return $client->labor->createTimecard(new CreateTimecardRequest([
                'idempotencyKey' => (string) Str::uuid(),
                'timecard' => new Timecard($payload),
            ]))->getTimecard();
        });

        if ($created) {
            $this->storeLocalTimecard($employee, $attendance, $created);
        }

        $attendance->forceFill([
            'square_push_status' => 'synced',
            'square_push_error' => null,
            'square_synced_at' => now(),
        ])->save();
    }

    /** @throws SquareHrException */
    public function pushUpdate(Employee $employee, Attendance $attendance): void
    {
        if (! $employee->square_team_member_id) {
            return;
        }

        $local = SquareTimecard::where('attendance_id', $attendance->id)
            ->orderByDesc('start_at')
            ->first();

        if (! $local) {
            $open = $this->findOpenTimecard($employee->square_team_member_id);
            if (! $open) {
                $firstIn = $this->firstEntryTime($attendance, 'checkin');
                if ($firstIn) {
                    $this->pushCheckIn($employee, $attendance, $firstIn, checkOpen: false);
                    if (count($attendance->entries ?? []) <= 1) {
                        return;
                    }
                    $local = SquareTimecard::where('attendance_id', $attendance->id)
                        ->orderByDesc('start_at')
                        ->first();
                }
            } else {
                $local = $this->storeLocalTimecard($employee, $attendance, $open);
            }
        }

        if (! $local) {
            return;
        }

        try {
            $updated = $this->sendUpdateTimecard($employee, $attendance, $local);
        } catch (SquareHrException $e) {
            if ($e->getCode() !== 409) {
                throw $e;
            }

            $latest = $this->square->call(fn ($client) => $client->labor->retrieveTimecard(
                new RetrieveTimecardRequest(['id' => $local->square_timecard_id])
            )->getTimecard());

            if (! $latest) {
                throw $e;
            }

            $local = $this->storeLocalTimecard($employee, $attendance, $latest);
            $updated = $this->sendUpdateTimecard($employee, $attendance, $local);
        }

        if ($updated) {
            $this->storeLocalTimecard($employee, $attendance, $updated);
        }

        $attendance->forceFill([
            'square_push_status' => 'synced',
            'square_push_error' => null,
            'square_synced_at' => now(),
        ])->save();
    }

    /** @throws SquareHrException */
    private function sendUpdateTimecard(Employee $employee, Attendance $attendance, SquareTimecard $local): ?Timecard
    {
        return $this->square->call(function ($client) use ($employee, $attendance, $local) {
            $locationId = $local->square_location_id ?: $this->locationId($client);
            $wage = $this->wageFor($client, $employee->square_team_member_id) ?? $this->fallbackWage($local);
            $startAt = $this->firstEntryTime($attendance, 'checkin')
                ?? CarbonImmutable::parse($local->start_at)->timezone(config('hr.timezone'));
            $endAt = $this->lastEntryTime($attendance, 'checkout');
            $breaks = $this->buildBreaks($client, $locationId, $attendance);

            $payload = [
                'id' => $local->square_timecard_id,
                'locationId' => $locationId,
                'teamMemberId' => $employee->square_team_member_id,
                'timezone' => config('hr.timezone'),
                'startAt' => $startAt->toRfc3339String(),
                'version' => $local->square_version,
            ];
            if ($endAt) {
                $payload['endAt'] = $endAt->toRfc3339String();
            }
            if ($breaks !== []) {
                $payload['breaks'] = $breaks;
            }
            if ($wage) {
                $payload['wage'] = $wage;
            }

            return $client->labor->updateTimecard(new UpdateTimecardRequest([
                'id' => $local->square_timecard_id,
                'timecard' => new Timecard($payload),
            ]))->getTimecard();
        });
    }

    /** @throws SquareHrException */
    public function retry(Attendance $attendance): void
    {
        $employee = $attendance->employee;
        if (! $employee || ! $employee->square_team_member_id) {
            return;
        }

        $this->pushUpdate($employee, $attendance);
    }

    private function findOpenTimecard(string $teamMemberId): ?Timecard
    {
        return $this->square->call(function ($client) use ($teamMemberId) {
            $response = $client->labor->searchTimecards(new SearchTimecardsRequest([
                'query' => new TimecardQuery([
                    'filter' => new TimecardFilter([
                        'status' => 'OPEN',
                        'teamMemberIds' => [$teamMemberId],
                    ]),
                ]),
                'limit' => 1,
            ]));

            $timecards = $response->getTimecards() ?? [];

            return $timecards[0] ?? null;
        });
    }

    private function locationId($client): string
    {
        $configured = config('services.square.location_id');
        if ($configured) {
            return $configured;
        }

        $locations = $client->locations->list()->getLocations() ?? [];
        $id = $locations[0]?->getId();

        if (! $id) {
            throw new SquareHrException('No Square location configured. Set SQUARE_LOCATION_ID.');
        }

        return $id;
    }

    private function wageFor($client, string $teamMemberId): ?TimecardWage
    {
        $wages = iterator_to_array($client->labor->teamMemberWages->list(
            new ListTeamMemberWagesRequest(['teamMemberId' => $teamMemberId, 'limit' => 1])
        ));

        $wage = $wages[0] ?? null;
        if (! $wage) {
            // Square requires a wage object on timecard updates even if no job/wage is configured yet in Square.
            return new TimecardWage([
                'title' => 'Staff',
                'hourlyRate' => new Money([
                    'amount' => 0,
                    'currency' => 'USD',
                ]),
            ]);
        }

        $rate = $wage->getHourlyRate();

        return new TimecardWage([
            'title' => $wage->getTitle(),
            'hourlyRate' => $rate ? new Money([
                'amount' => $rate->getAmount(),
                'currency' => $rate->getCurrency(),
            ]) : null,
        ]);
    }

    private function fallbackWage(SquareTimecard $local): TimecardWage
    {
        return new TimecardWage([
            'title' => $local->job_title ?: 'Staff',
            'hourlyRate' => new Money([
                'amount' => $local->hourly_rate_cents ?? 0,
                'currency' => $local->hourly_rate_currency ?: 'USD',
            ]),
        ]);
    }

    /** @return array<int, Break_> */
    private function buildBreaks($client, string $locationId, Attendance $attendance): array
    {
        $tz = config('hr.timezone');
        $entries = is_array($attendance->entries) ? $attendance->entries : [];
        $pairs = [];
        $openStart = null;
        $openPaid = false;

        foreach ($entries as $entry) {
            $type = $entry['type'] ?? null;
            $date = $entry['date'] ?? substr((string) $attendance->attendance_date, 0, 10);
            $time = $entry['time'] ?? null;
            if (! $time) {
                continue;
            }

            $at = CarbonImmutable::parse("{$date} {$time}", $tz);
            if ($type === 'break') {
                $openStart = $at;
                $openPaid = (bool) ($entry['is_paid'] ?? false);
            } elseif ($type === 'resume' && $openStart) {
                $pairs[] = [$openStart, $at, $openPaid];
                $openStart = null;
                $openPaid = false;
            }
        }

        if ($openStart) {
            $pairs[] = [$openStart, null, $openPaid];
        }

        if ($pairs === []) {
            return [];
        }

        $breakTypes = iterator_to_array($client->labor->breakTypes->list(
            new ListBreakTypesRequest(['locationId' => $locationId])
        ));
        $paidBreakType = collect($breakTypes)->first(fn ($bt) => $bt->getIsPaid());
        $unpaidBreakType = collect($breakTypes)->first(fn ($bt) => ! $bt->getIsPaid());

        $needsPaid = collect($pairs)->contains(fn ($pair) => $pair[2] === true);
        $needsUnpaid = collect($pairs)->contains(fn ($pair) => $pair[2] === false);

        if ($needsPaid && ! $paidBreakType) {
            $paidBreakType = $this->createBreakType($client, $locationId, true);
        }
        if ($needsUnpaid && ! $unpaidBreakType) {
            $unpaidBreakType = $this->createBreakType($client, $locationId, false);
        }

        return array_map(function ($pair) use ($paidBreakType, $unpaidBreakType) {
            [$start, $end, $isPaid] = $pair;
            $bt = $isPaid ? ($paidBreakType ?? $unpaidBreakType) : ($unpaidBreakType ?? $paidBreakType);
            $data = [
                'breakTypeId' => $bt?->getId() ?: ($isPaid ? 'paid-break' : 'unpaid-break'),
                'name' => $bt?->getBreakName() ?: ($isPaid ? 'Paid Break' : 'Unpaid Break'),
                'expectedDuration' => $bt?->getExpectedDuration() ?: ($isPaid ? 'PT10M' : 'PT30M'),
                'isPaid' => $isPaid,
                'startAt' => $start->toRfc3339String(),
            ];
            if ($end) {
                $data['endAt'] = $end->toRfc3339String();
            }

            return new Break_($data);
        }, $pairs);
    }

    private function createBreakType($client, string $locationId, bool $isPaid): ?BreakType
    {
        return $client->labor->breakTypes->create(new CreateBreakTypeRequest([
            'idempotencyKey' => (string) Str::uuid(),
            'breakType' => new BreakType([
                'locationId' => $locationId,
                'breakName' => $isPaid ? 'Paid Break' : 'Unpaid Break',
                'expectedDuration' => $isPaid ? 'PT10M' : 'PT30M',
                'isPaid' => $isPaid,
            ]),
        ]))->getBreakType();
    }

    private function firstEntryTime(Attendance $attendance, string $type): ?CarbonImmutable
    {
        $tz = config('hr.timezone');
        $entries = is_array($attendance->entries) ? $attendance->entries : [];
        foreach ($entries as $entry) {
            if (($entry['type'] ?? null) === $type && ! empty($entry['time'])) {
                $date = $entry['date'] ?? substr((string) $attendance->attendance_date, 0, 10);

                return CarbonImmutable::parse("{$date} {$entry['time']}", $tz);
            }
        }

        return null;
    }

    private function lastEntryTime(Attendance $attendance, string $type): ?CarbonImmutable
    {
        $tz = config('hr.timezone');
        $entries = array_reverse(is_array($attendance->entries) ? $attendance->entries : []);
        foreach ($entries as $entry) {
            if (($entry['type'] ?? null) === $type && ! empty($entry['time'])) {
                $date = $entry['date'] ?? substr((string) $attendance->attendance_date, 0, 10);

                return CarbonImmutable::parse("{$date} {$entry['time']}", $tz);
            }
        }

        return null;
    }

    private function storeLocalTimecard(Employee $employee, Attendance $attendance, Timecard $timecard): SquareTimecard
    {
        $tz = config('hr.timezone');
        $startAt = CarbonImmutable::parse($timecard->getStartAt());
        $endAt = $timecard->getEndAt() ? CarbonImmutable::parse($timecard->getEndAt()) : null;
        $wage = $timecard->getWage();
        $hourlyRate = $wage?->getHourlyRate();

        return SquareTimecard::withTrashed()->updateOrCreate(
            ['square_timecard_id' => $timecard->getId()],
            [
                'employee_id' => $employee->id,
                'attendance_id' => $attendance->id,
                'square_team_member_id' => $employee->square_team_member_id,
                'square_location_id' => $timecard->getLocationId(),
                'attendance_date' => $startAt->timezone($tz)->toDateString(),
                'status' => strtoupper((string) ($timecard->getStatus() ?: ($endAt ? 'CLOSED' : 'OPEN'))),
                'start_at' => $startAt->utc(),
                'end_at' => $endAt?->utc(),
                'hourly_rate_cents' => $hourlyRate?->getAmount(),
                'hourly_rate_currency' => $hourlyRate?->getCurrency(),
                'job_title' => $wage?->getTitle(),
                'square_version' => $timecard->getVersion(),
                'square_synced_at' => now(),
                'deleted_at' => null,
            ]
        );
    }
}
