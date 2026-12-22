<?php

namespace App\Services\Hr;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\SquareTimecard;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Square\Labor\Requests\RetrieveTimecardRequest;
use Square\Labor\Requests\SearchTimecardsRequest;
use Square\Types\Timecard;
use Square\Types\TimecardFilter;
use Square\Types\TimecardQuery;
use Square\Types\TimeRange;

class SquareTimecardSync
{
    public function __construct(
        private SquareHrClient $square,
        private AttendanceHoursCalculator $hours,
    ) {}

    /**
     * @return Collection<int, Timecard>
     *
     * @throws SquareHrException
     */
    public function searchTimecards(CarbonImmutable $from, CarbonImmutable $to, ?string $locationId = null): Collection
    {
        $tz = config('hr.timezone');
        $filterValues = [
            'start' => new TimeRange([
                'startAt' => $from->timezone($tz)->startOfDay()->toRfc3339String(),
                'endAt' => $to->timezone($tz)->endOfDay()->toRfc3339String(),
            ]),
        ];

        if ($locationId) {
            $filterValues['locationIds'] = [$locationId];
        }

        $query = new TimecardQuery(['filter' => new TimecardFilter($filterValues)]);

        return $this->square->call(function ($client) use ($query) {
            $timecards = collect();
            $cursor = null;

            do {
                $response = $client->labor->searchTimecards(new SearchTimecardsRequest([
                    'query' => $query,
                    'limit' => 200,
                    'cursor' => $cursor,
                ]));

                foreach ($response->getTimecards() ?? [] as $timecard) {
                    $timecards->push($timecard);
                }

                $cursor = $response->getCursor();
            } while ($cursor);

            return $timecards;
        });
    }

    /** @throws SquareHrException */
    public function retrieveTimecard(string $timecardId): ?Timecard
    {
        return $this->square->call(fn ($client) => $client->labor->retrieveTimecard(
            new RetrieveTimecardRequest(['id' => $timecardId])
        )->getTimecard());
    }

    /**
     * @return array{created: int, updated: int, unchanged: int, open: int, skipped_unlinked: array, conflicts: array}
     *
     * @throws SquareHrException
     */
    public function syncRange(CarbonImmutable $from, CarbonImmutable $to, ?string $locationId = null, bool $dryRun = false): array
    {
        return $this->syncTimecards($this->searchTimecards($from, $to, $locationId), $dryRun);
    }

    /**
     * @param  iterable<int, Timecard>  $timecards
     * @return array{created: int, updated: int, unchanged: int, open: int, skipped_unlinked: array, conflicts: array}
     */
    public function syncTimecards(iterable $timecards, bool $dryRun = false): array
    {
        $summary = [
            'created' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'open' => 0,
            'skipped_unlinked' => [],
            'conflicts' => [],
        ];

        $touchedDays = [];

        foreach ($timecards as $timecard) {
            $outcome = $this->upsertTimecard($timecard, $dryRun);

            if ($outcome['status'] === 'skipped_unlinked') {
                $summary['skipped_unlinked'][] = $outcome['meta'];
                continue;
            }

            if ($outcome['open']) {
                $summary['open']++;
            }

            if ($dryRun) {
                $summary[$outcome['status']]++;
                continue;
            }

            $touchedDays["{$outcome['employee_id']}:{$outcome['attendance_date']}"] = [
                'employee_id' => $outcome['employee_id'],
                'attendance_date' => $outcome['attendance_date'],
                'timecard_status' => $outcome['status'],
            ];
        }

        if ($dryRun) {
            return $summary;
        }

        foreach ($touchedDays as $day) {
            $result = $this->rebuildAttendanceFor($day['employee_id'], $day['attendance_date']);

            if ($result === 'conflict') {
                $summary['conflicts'][] = [
                    'employee_id' => $day['employee_id'],
                    'attendance_date' => $day['attendance_date'],
                ];
            } else {
                $summary[$result]++;
            }
        }

        return $summary;
    }

    public function syncSingleTimecard(Timecard $timecard): string
    {
        $summary = $this->syncTimecards([$timecard]);

        if ($summary['skipped_unlinked'] !== []) {
            return 'skipped_unlinked';
        }
        if ($summary['conflicts'] !== []) {
            return 'conflict';
        }
        if ($summary['created'] > 0) {
            return 'created';
        }
        if ($summary['updated'] > 0) {
            return 'updated';
        }

        return 'unchanged';
    }

    public function deleteTimecardBySquareId(string $squareTimecardId): void
    {
        $record = SquareTimecard::where('square_timecard_id', $squareTimecardId)->first();
        if (! $record) {
            return;
        }

        $employeeId = $record->employee_id;
        $attendanceDate = $record->attendance_date?->toDateString();

        $record->delete();

        if ($employeeId && $attendanceDate) {
            $this->rebuildAttendanceFor($employeeId, $attendanceDate);
        }
    }

    /** @return 'created'|'updated'|'unchanged'|'conflict' */
    public function rebuildAttendanceFor(int $employeeId, string $attendanceDate): string
    {
        return DB::transaction(function () use ($employeeId, $attendanceDate) {
            $timecards = SquareTimecard::where('employee_id', $employeeId)
                ->whereDate('attendance_date', $attendanceDate)
                ->orderBy('start_at')
                ->get();

            $attendance = Attendance::where('employee_id', $employeeId)
                ->whereDate('attendance_date', $attendanceDate)
                ->first();

            if ($attendance && $attendance->manually_edited_at !== null) {
                $attendance->forceFill(['square_conflict_at' => now()])->save();
                SquareTimecard::whereIn('id', $timecards->pluck('id'))->update(['attendance_id' => $attendance->id]);

                return 'conflict';
            }

            if ($timecards->isEmpty()) {
                if ($attendance && $attendance->source === 'square') {
                    $attendance->delete();

                    return 'updated';
                }

                return 'unchanged';
            }

            $tz = config('hr.timezone');
            $entries = [];
            $lastUnpaidBreak = null;
            $lastUnpaidResume = null;

            foreach ($timecards as $tc) {
                $start = CarbonImmutable::parse($tc->start_at)->timezone($tz);
                $entries[] = $this->hours->entry('checkin', $start);

                $breaks = collect($tc->breaks ?? [])
                    ->sortBy(fn ($b) => $b['start_at'] ?? '')
                    ->values();

                foreach ($breaks as $break) {
                    $isPaid = (bool) ($break['is_paid'] ?? false);

                    $bStart = CarbonImmutable::parse($break['start_at'])->timezone($tz);
                    $entries[] = $this->hours->entry('break', $bStart, $isPaid);
                    if (! $isPaid) {
                        $lastUnpaidBreak = $bStart->format('H:i:s');
                    }

                    if (! empty($break['end_at'])) {
                        $bEnd = CarbonImmutable::parse($break['end_at'])->timezone($tz);
                        $entries[] = $this->hours->entry('resume', $bEnd);
                        if (! $isPaid) {
                            $lastUnpaidResume = $bEnd->format('H:i:s');
                        }
                    }
                }

                if ($tc->end_at) {
                    $end = CarbonImmutable::parse($tc->end_at)->timezone($tz);
                    $entries[] = $this->hours->entry('checkout', $end);
                }
            }

            $firstIn = collect($entries)->firstWhere('type', 'checkin')['time'] ?? null;
            $lastTimecard = $timecards->last();
            $lastOut = $lastTimecard?->end_at
                ? CarbonImmutable::parse($lastTimecard->end_at)->timezone($tz)->format('H:i:s')
                : null;

            $isNew = ! $attendance;
            if (! $attendance) {
                $attendance = new Attendance([
                    'employee_id' => $employeeId,
                    'attendance_date' => $attendanceDate,
                ]);
            }

            $attendance->fill([
                'attendance' => 'Present',
                'source' => 'square',
                'check_in' => $firstIn,
                'check_out' => $lastOut,
                'entries' => $entries,
                'break_start_time' => $lastUnpaidBreak,
                'break_end_time' => $lastUnpaidResume,
                'square_conflict_at' => null,
            ]);
            $this->hours->applyHours($attendance);

            $dirty = $isNew
                || $attendance->isDirty([
                    'attendance',
                    'source',
                    'check_in',
                    'check_out',
                    'entries',
                    'break_start_time',
                    'break_end_time',
                    'square_conflict_at',
                ])
                || $this->hoursChanged($attendance);

            if ($dirty) {
                $attendance->square_synced_at = now();
                $attendance->save();
            }

            SquareTimecard::whereIn('id', $timecards->pluck('id'))
                ->where(fn ($q) => $q->whereNull('attendance_id')->orWhere('attendance_id', '!=', $attendance->id))
                ->update(['attendance_id' => $attendance->id]);

            if ($isNew) {
                return 'created';
            }

            return $dirty ? 'updated' : 'unchanged';
        });
    }

    private function hoursChanged(Attendance $attendance): bool
    {
        foreach (['working_hours', 'total_break_hours', 'stay_hours'] as $column) {
            $original = $attendance->getOriginal($column);
            $current = $attendance->getAttribute($column);

            if (($original === null) !== ($current === null)) {
                return true;
            }
            if ($original !== null && round((float) $original, 2) !== round((float) $current, 2)) {
                return true;
            }
        }

        return false;
    }

    /** @return array{status: string, open: bool, employee_id?: int, attendance_date?: string, meta?: array} */
    private function upsertTimecard(Timecard $timecard, bool $dryRun): array
    {
        $teamMemberId = $timecard->getTeamMemberId();
        $employee = Employee::where('square_team_member_id', $teamMemberId)->first();

        if (! $employee) {
            return [
                'status' => 'skipped_unlinked',
                'open' => false,
                'meta' => [
                    'square_timecard_id' => $timecard->getId(),
                    'square_team_member_id' => $teamMemberId,
                    'start_at' => $timecard->getStartAt(),
                ],
            ];
        }

        $tz = config('hr.timezone');
        $startAt = CarbonImmutable::parse($timecard->getStartAt());
        $endAt = $timecard->getEndAt() ? CarbonImmutable::parse($timecard->getEndAt()) : null;
        $attendanceDate = $startAt->timezone($tz)->toDateString();
        $isOpen = $endAt === null || strtoupper((string) $timecard->getStatus()) === 'OPEN';

        $breaks = [];
        foreach ($timecard->getBreaks() ?? [] as $break) {
            $breaks[] = [
                'id' => $break->getId(),
                'break_type_id' => $break->getBreakTypeId(),
                'name' => $break->getName(),
                'start_at' => $break->getStartAt(),
                'end_at' => $break->getEndAt(),
                'is_paid' => $break->getIsPaid(),
            ];
        }

        $wage = $timecard->getWage();
        $hourlyRate = $wage?->getHourlyRate();

        $existing = SquareTimecard::withTrashed()
            ->where('square_timecard_id', $timecard->getId())
            ->first();

        if ($dryRun) {
            return [
                'status' => $existing ? 'updated' : 'created',
                'open' => $isOpen,
                'employee_id' => $employee->id,
                'attendance_date' => $attendanceDate,
            ];
        }

        $attributes = [
            'employee_id' => $employee->id,
            'square_team_member_id' => $teamMemberId,
            'square_location_id' => $timecard->getLocationId(),
            'attendance_date' => $attendanceDate,
            'status' => strtoupper((string) ($timecard->getStatus() ?: ($isOpen ? 'OPEN' : 'CLOSED'))),
            'start_at' => $startAt->utc(),
            'end_at' => $endAt?->utc(),
            'breaks' => $breaks,
            'hourly_rate_cents' => $hourlyRate?->getAmount(),
            'hourly_rate_currency' => $hourlyRate?->getCurrency(),
            'job_title' => $wage?->getTitle(),
            'square_version' => $timecard->getVersion(),
            'square_synced_at' => now(),
            'deleted_at' => null,
        ];

        if ($existing) {
            $existing->fill($attributes)->save();
        } else {
            SquareTimecard::create(['square_timecard_id' => $timecard->getId()] + $attributes);
        }

        return [
            'status' => $existing ? 'updated' : 'created',
            'open' => $isOpen,
            'employee_id' => $employee->id,
            'attendance_date' => $attendanceDate,
        ];
    }
}
