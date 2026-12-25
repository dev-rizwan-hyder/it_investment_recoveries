<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\SquareTimecard;
use App\Services\Hr\SquareHrClient;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Square\Labor\BreakTypes\Requests\ListBreakTypesRequest;
use Square\Labor\Requests\CreateTimecardRequest;
use Square\Labor\Requests\SearchTimecardsRequest;
use Square\Types\Break_;
use Square\Types\Money;
use Square\Types\Timecard;
use Square\Types\TimecardFilter;
use Square\Types\TimecardQuery;
use Square\Types\TimecardWage;

class PushSeededAttendanceToSquareSeeder extends Seeder
{
    public function run(): void
    {
        $tz = (string) config('hr.timezone', 'America/Denver');
        $month = '2026-12';
        $employeeCode = 'EMP-004';
        $locationId = (string) config('services.square.location_id');
        $nowUtc = CarbonImmutable::now('UTC');

        $employee = Employee::where('employee_id', $employeeCode)->first();
        if (! $employee || ! $employee->square_team_member_id) {
            $this->command?->error("Employee {$employeeCode} not found or not linked to Square.");
            return;
        }

        if ($locationId === '') {
            $this->command?->error('services.square.location_id is empty.');
            return;
        }

        $seededCards = SquareTimecard::where('employee_id', $employee->id)
            ->where('square_timecard_id', 'like', "SEED-" . str_replace('-', '', $month) . "-{$employee->id}-%")
            ->orderBy('attendance_date')
            ->get();

        if ($seededCards->isEmpty()) {
            $this->command?->info('No local SEED timecards found to push. Run EmployeeMonthlyAttendanceSeeder first.');
            return;
        }

        $square = app(SquareHrClient::class);

        $createdCount = 0;
        $skippedFuture = 0;
        $skippedExisting = 0;

        $square->call(function ($client) use ($employee, $locationId, $tz, $nowUtc, $seededCards, &$createdCount, &$skippedFuture, &$skippedExisting) {
            // Find unpaid break type in Square
            $breakTypes = iterator_to_array($client->labor->breakTypes->list(
                new ListBreakTypesRequest(['locationId' => $locationId])
            ));
            $unpaidBreakType = collect($breakTypes)->first(fn ($bt) => ! $bt->getIsPaid());

            // Fetch existing Square timecards for this employee so we never create duplicates
            $existingRes = $client->labor->searchTimecards(new SearchTimecardsRequest([
                'query' => new TimecardQuery([
                    'filter' => new TimecardFilter([
                        'teamMemberIds' => [$employee->square_team_member_id],
                    ]),
                ]),
            ]));
            $existingByDate = [];
            foreach ($existingRes->getTimecards() ?? [] as $tc) {
                $d = CarbonImmutable::parse($tc->getStartAt())->timezone($tz)->toDateString();
                $existingByDate[$d] = $tc;
            }

            foreach ($seededCards as $localCard) {
                $dateStr = $localCard->attendance_date->format('Y-m-d');
                $startUtc = CarbonImmutable::parse($localCard->start_at, 'UTC');
                $endUtc = $localCard->end_at ? CarbonImmutable::parse($localCard->end_at, 'UTC') : null;

                // Square Labor API rejects future timecards
                if (! $endUtc || $endUtc->greaterThan($nowUtc)) {
                    $skippedFuture++;
                    continue;
                }

                // If Square already has a timecard for this date, link local row to it instead of duplicating
                if (isset($existingByDate[$dateStr])) {
                    $existing = $existingByDate[$dateStr];
                    $localCard->update([
                        'square_timecard_id' => $existing->getId(),
                        'square_version' => $existing->getVersion() ?? 1,
                        'square_synced_at' => now(),
                    ]);
                    $skippedExisting++;
                    continue;
                }

                $breaksPayload = [];
                foreach ($localCard->breaks ?? [] as $brk) {
                    if (empty($brk['start_at']) || empty($brk['end_at'])) {
                        continue;
                    }
                    $breaksPayload[] = new Break_([
                        'breakTypeId' => $unpaidBreakType?->getId() ?: 'unpaid-break',
                        'name' => $unpaidBreakType?->getBreakName() ?: 'Unpaid Break',
                        'expectedDuration' => $unpaidBreakType?->getExpectedDuration() ?: 'PT30M',
                        'isPaid' => (bool) ($brk['is_paid'] ?? false),
                        'startAt' => CarbonImmutable::parse($brk['start_at'])->utc()->toRfc3339String(),
                        'endAt' => CarbonImmutable::parse($brk['end_at'])->utc()->toRfc3339String(),
                    ]);
                }

                $payload = [
                    'locationId' => $locationId,
                    'teamMemberId' => $employee->square_team_member_id,
                    'timezone' => $tz,
                    'startAt' => $startUtc->toRfc3339String(),
                    'endAt' => $endUtc->toRfc3339String(),
                    'wage' => new TimecardWage([
                        'title' => $localCard->job_title ?: 'Staff',
                        'hourlyRate' => new Money([
                            'amount' => (int) ($localCard->hourly_rate_cents ?: 1000),
                            'currency' => $localCard->hourly_rate_currency ?: 'USD',
                        ]),
                    ]),
                ];
                if ($breaksPayload !== []) {
                    $payload['breaks'] = $breaksPayload;
                }

                $created = $client->labor->createTimecard(new CreateTimecardRequest([
                    'idempotencyKey' => (string) Str::uuid(),
                    'timecard' => new Timecard($payload),
                ]))->getTimecard();

                if ($created) {
                    $localCard->update([
                        'square_timecard_id' => $created->getId(),
                        'square_location_id' => $created->getLocationId() ?: $locationId,
                        'status' => $created->getStatus() ?: 'CLOSED',
                        'square_version' => $created->getVersion() ?? 1,
                        'square_synced_at' => now(),
                    ]);

                    if ($localCard->attendance_id) {
                        Attendance::where('id', $localCard->attendance_id)->update([
                            'source' => 'square',
                            'square_push_status' => 'synced',
                            'square_push_error' => null,
                            'square_conflict_at' => null,
                            'square_synced_at' => now(),
                        ]);
                    }

                    $createdCount++;
                }
            }
        });

        $this->command?->info(sprintf(
            'Square Sandbox push complete for %s (%s): %d created, %d already existed, %d skipped (future dates).',
            $employee->name,
            $employee->employee_id,
            $createdCount,
            $skippedExisting,
            $skippedFuture
        ));
    }
}
