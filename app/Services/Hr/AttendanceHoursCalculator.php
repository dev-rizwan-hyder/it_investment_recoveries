<?php

namespace App\Services\Hr;

use App\Models\Attendance;
use Carbon\CarbonImmutable;

/**
 * The only place attendance hours are worked out.
 *
 * Entries are the attendance log: [['type' => 'checkin|break|resume|checkout', 'time' => 'H:i:s', 'date' => 'Y-m-d'], ...].
 * Older entries have no date. They were logged in order, so a time earlier than the one before it means the next day.
 */
class AttendanceHoursCalculator
{
    /** @return array{working_seconds: int, break_seconds: int} */
    public function summarize(Attendance $attendance): array
    {
        // Records from before the log existed only have the stored totals.
        if ($this->storedEntries($attendance) === [] && $attendance->working_hours !== null) {
            return [
                'working_seconds' => max(0, (int) round($attendance->working_hours * 3600)),
                'break_seconds' => max(0, (int) round($attendance->total_break_hours * 3600)),
            ];
        }

        $day = $this->walk($attendance);

        return ['working_seconds' => $day['working'], 'break_seconds' => $day['break']];
    }

    /**
     * Detailed break breakdown for display (includes paid breaks and active break state).
     *
     * @return array{unpaid_seconds: int, paid_seconds: int, total_seconds: int, on_break: bool}
     */
    public function breakSummary(Attendance $attendance): array
    {
        if ($this->storedEntries($attendance) === [] && $attendance->working_hours !== null) {
            $unpaid = max(0, (int) round($attendance->total_break_hours * 3600));

            return [
                'unpaid_seconds' => $unpaid,
                'paid_seconds' => 0,
                'total_seconds' => $unpaid,
                'on_break' => false,
            ];
        }

        $day = $this->walk($attendance);
        $paid = $day['paid_break'];
        $unpaid = $day['break'];

        if ($day['state'] === 'break' && $day['since']) {
            $openElapsed = max(0, $this->now()->getTimestamp() - $day['since']->getTimestamp());
            if ($day['break_is_paid']) {
                $paid += $openElapsed;
            } else {
                $unpaid += $openElapsed;
            }
        }

        return [
            'unpaid_seconds' => $unpaid,
            'paid_seconds' => $paid,
            'total_seconds' => $unpaid + $paid,
            'on_break' => $day['state'] === 'break',
        ];
    }

    /** Set the hour columns from the log. An unfinished shift has no worked hours yet. */
    public function applyHours(Attendance $attendance): void
    {
        $day = $this->walk($attendance);
        $finished = $day['state'] === 'out';

        $attendance->working_hours = $finished ? $this->toHours($day['working']) : null;
        $attendance->stay_hours = $finished ? $this->toHours($day['working'] + $day['break']) : null;
        $attendance->total_break_hours = $this->toHours($day['break']);
    }

    /** @throws InvalidAttendanceTimes */
    public function assertCanCheckOut(Attendance $attendance, CarbonImmutable $at): void
    {
        $day = $this->walk($attendance);

        if (! in_array($day['state'], ['working', 'break'], true)) {
            throw new InvalidAttendanceTimes('Check-out needs a check-in first.');
        }

        $this->assertOrder($day['started'], $at);

        if ($at->lessThan($day['since'])) {
            throw new InvalidAttendanceTimes('Check-out is before the last recorded entry.');
        }
    }

    /**
     * Rebuild the log for a manual correction. Breaks inside the new times are kept;
     * the parts that fall outside are dropped.
     *
     * @return array<int, array{type: string, time: string, date: string}>
     *
     * @throws InvalidAttendanceTimes
     */
    public function correctedEntries(Attendance $attendance, ?string $checkIn, ?string $checkOut, bool $checkOutNextDay): array
    {
        if (! $checkIn) {
            if ($checkOut) {
                throw new InvalidAttendanceTimes('Check-out needs a check-in time.');
            }

            return [];
        }

        $date = $this->attendanceDate($attendance);
        $in = $this->at($date, $checkIn);
        $out = $checkOut ? $this->at($date, $checkOut) : null;

        if ($out && $checkOutNextDay) {
            $out = $out->addDay();
        }
        if ($out) {
            $this->assertOrder($in, $out);
        }

        $entries = [$this->entry('checkin', $in)];

        foreach ($this->walk($attendance)['breaks'] as [$start, $end, $isPaid]) {
            $start = $start->max($in);
            $end = $out ? ($end ?? $out)->min($out) : $end;

            if ($end && $end->lessThanOrEqualTo($start)) {
                continue;
            }

            $entries[] = $this->entry('break', $start, $isPaid);
            if ($end) {
                $entries[] = $this->entry('resume', $end);
            }
        }

        if ($out) {
            $entries[] = $this->entry('checkout', $out);
        }

        return $entries;
    }

    /** @return array{state: string, shift_started_at: ?CarbonImmutable, working_seconds: int, break_seconds: int} */
    public function currentState(Attendance $attendance): array
    {
        $day = $this->walk($attendance);

        return [
            'state' => $day['state'],
            'shift_started_at' => $day['shift_started'],
            'working_seconds' => $day['working'],
            'break_seconds' => $day['break'],
        ];
    }

    /** @return array{type: string, time: string, date: string, is_paid?: bool} */
    public function entry(string $type, CarbonImmutable $at, ?bool $isPaid = null): array
    {
        $entry = ['type' => $type, 'time' => $at->format('H:i:s'), 'date' => $at->toDateString()];
        if ($isPaid !== null) {
            $entry['is_paid'] = $isPaid;
        }

        return $entry;
    }

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('hr.timezone'));
    }

    public function format(int $seconds): string
    {
        return sprintf('%dh %dm %ds', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    private function assertOrder(CarbonImmutable $in, CarbonImmutable $out): void
    {
        if ($out->lessThan($in)) {
            throw new InvalidAttendanceTimes('Check-out is before check-in. If the shift ended the next day, tick "Checked out the next day".');
        }
        if ($out->greaterThan($in->addDay())) {
            throw new InvalidAttendanceTimes('Check-out is more than 24 hours after check-in. Please correct the times manually.');
        }
    }

    /**
     * Follow the log from start to end.
     *
     * @return array{state: string, started: ?CarbonImmutable, shift_started: ?CarbonImmutable, since: ?CarbonImmutable, working: int, break: int, pauses: array}
     */
    private function walk(Attendance $attendance): array
    {
        $state = 'none';
        $started = $shiftStarted = $since = null;
        $working = $break = $paidBreak = 0;
        $breakIsPaid = false;
        $pauses = []; // unpaid breaks, and any time between checking out and back in
        $breaks = []; // all breaks (paid and unpaid) with is_paid flag

        foreach ($this->timeline($attendance) as [$type, $at, $entry]) {
            $elapsed = $since ? max(0, $at->getTimestamp() - $since->getTimestamp()) : 0;

            if ($state === 'working' && in_array($type, ['break', 'checkout'], true)) {
                $working += $elapsed;
                $state = $type === 'break' ? 'break' : 'out';
                $breakIsPaid = $type === 'break' && (bool) ($entry['is_paid'] ?? false);
            } elseif ($state === 'break' && in_array($type, ['resume', 'checkin', 'checkout'], true)) {
                $breaks[] = [$since, $at, $breakIsPaid];
                if ($breakIsPaid) {
                    $working += $elapsed;
                    $paidBreak += $elapsed;
                } else {
                    $break += $elapsed;
                    $pauses[] = [$since, $at];
                }
                $breakIsPaid = false;
                $state = $type === 'checkout' ? 'out' : 'working';
            } elseif ($state === 'out' && $type === 'checkin') {
                $pauses[] = [$since, $at];
                $shiftStarted = $at;
                $state = 'working';
            } elseif ($state === 'none' && $type === 'checkin') {
                $started = $shiftStarted = $at;
                $state = 'working';
            } else {
                continue; // out of sequence, e.g. a repeated check-in
            }

            $since = $at;
        }

        if ($state === 'break') {
            $breaks[] = [$since, null, $breakIsPaid];
            if (! $breakIsPaid) {
                $pauses[] = [$since, null];
            }
        }

        return [
            'state' => $state,
            'started' => $started,
            'shift_started' => $shiftStarted,
            'since' => $since,
            'working' => $working,
            'break' => $break,
            'paid_break' => $paidBreak,
            'break_is_paid' => $breakIsPaid,
            'pauses' => $pauses,
            'breaks' => $breaks,
        ];
    }

    /** @return array<int, array{0: string, 1: CarbonImmutable, 2: array}> */
    private function timeline(Attendance $attendance): array
    {
        $entries = $this->storedEntries($attendance);

        if ($entries === [] && $attendance->check_in) {
            $entries[] = ['type' => 'checkin', 'time' => $attendance->check_in];
            if ($attendance->check_out) {
                $entries[] = ['type' => 'checkout', 'time' => $attendance->check_out];
            }
        }

        $date = $this->attendanceDate($attendance);
        $previous = null;
        $timeline = [];

        foreach ($entries as $entry) {
            $at = $this->at($entry['date'] ?? $date, $entry['time']);

            if (! isset($entry['date']) && $previous && $at->lessThan($previous)) {
                $at = $at->addDay();
            }

            $timeline[] = [$entry['type'], $at, $entry];
            $previous = $at;
            $date = $at->toDateString();
        }

        return $timeline;
    }

    private function storedEntries(Attendance $attendance): array
    {
        $entries = $attendance->entries;

        if (is_string($entries)) {
            $entries = json_decode($entries, true);
        }

        return is_array($entries) ? $entries : [];
    }

    private function attendanceDate(Attendance $attendance): string
    {
        return substr((string) $attendance->attendance_date, 0, 10);
    }

    private function at(string $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::parse("{$date} {$time}", config('hr.timezone'));
    }

    private function toHours(int $seconds): float
    {
        return round($seconds / 3600, 2);
    }
}
