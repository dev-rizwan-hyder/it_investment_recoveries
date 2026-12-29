<?php

namespace App\Services\Hr;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class TimeClockService
{
    public function __construct(
        private AttendanceHoursCalculator $hours,
        private SquareTimecardPusher $pusher,
    ) {}

    /**
     * Execute a clock action for the given employee with row locking, overnight shift
     * lookup, state transition validation, and optional post-commit Square push.
     *
     * @return array{
     *   status: 'success'|'warning'|'error',
     *   message: string,
     *   http_code: int,
     *   employee: ?Employee,
     *   attendance: ?Attendance,
     *   pushed_to_square: bool,
     *   square_linked: bool,
     * }
     */
    public function performAction(int $employeeId, string $action): array
    {
        $now = $this->hours->now();
        $today = $now->toDateString();
        $yesterday = $now->subDay()->toDateString();
        $time = $now->format('H:i:s');

        $earlyError = null;
        $pushError = null;
        $employee = null;
        $attendance = null;
        $shouldPush = false;

        try {
            DB::transaction(function () use (
                $employeeId,
                $action,
                $now,
                $today,
                $yesterday,
                $time,
                &$earlyError,
                &$pushError,
                &$employee,
                &$attendance,
                &$shouldPush
            ) {
                $employee = Employee::lockForUpdate()->findOrFail($employeeId);

                if (in_array($action, ['paid_break', 'unpaid_break', 'end_break', 'checkout'], true)) {
                    $yesterdayAttendance = Attendance::where('employee_id', $employee->id)
                        ->whereDate('attendance_date', $yesterday)
                        ->lockForUpdate()
                        ->first();

                    if ($yesterdayAttendance && in_array($this->hours->currentState($yesterdayAttendance)['state'], ['working', 'break'], true)) {
                        $attendance = $yesterdayAttendance;
                    }
                }

                if (! $attendance) {
                    $attendance = Attendance::where('employee_id', $employee->id)
                        ->whereDate('attendance_date', $today)
                        ->lockForUpdate()
                        ->first();
                }

                if (! $attendance) {
                    $attendance = new Attendance([
                        'employee_id' => $employee->id,
                        'attendance_date' => $today,
                        'entries' => [],
                        'attendance' => 'Present',
                    ]);
                }

                $entries = is_array($attendance->entries) ? $attendance->entries : [];
                $state = $attendance->exists ? $this->hours->currentState($attendance)['state'] : 'none';

                if ($action === 'checkin' && ! in_array($state, ['none', 'out'], true)) {
                    $earlyError = 'Employee is already clocked in.';

                    return;
                }
                if (in_array($action, ['paid_break', 'unpaid_break'], true) && $state !== 'working') {
                    $earlyError = 'Employee must be clocked in to start a break.';

                    return;
                }
                if ($action === 'end_break' && $state !== 'break') {
                    $earlyError = 'Employee is not currently on a break.';

                    return;
                }
                if ($action === 'checkout') {
                    if ($state === 'break') {
                        $earlyError = 'End the active break before checking out.';

                        return;
                    }
                    if ($state !== 'working') {
                        $earlyError = 'Check-out needs a check-in first.';

                        return;
                    }
                }

                $shouldPush = (bool) config('hr.square.push_timecards') && (bool) $employee->square_team_member_id;

                if ($action === 'checkin' && $shouldPush) {
                    try {
                        $this->pusher->assertNoOpenTimecard($employee);
                    } catch (OpenSquareTimecardException $e) {
                        $earlyError = $e->getMessage();

                        return;
                    } catch (SquareHrException $e) {
                        $pushError = $e->getMessage();
                    }
                }

                if ($action === 'checkin') {
                    $entries[] = $this->hours->entry('checkin', $now);
                    $attendance->entries = $entries;
                    $attendance->attendance = 'Present';
                    if (! $attendance->check_in) {
                        $attendance->check_in = $time;
                    }
                } elseif (in_array($action, ['paid_break', 'unpaid_break'], true)) {
                    $entries[] = $this->hours->entry('break', $now, $action === 'paid_break');
                    $attendance->entries = $entries;
                    $attendance->break_start_time = $time;
                } elseif ($action === 'end_break') {
                    $entries[] = $this->hours->entry('resume', $now);
                    $attendance->entries = $entries;
                    $attendance->break_end_time = $time;
                    $this->hours->applyHours($attendance);
                } elseif ($action === 'checkout') {
                    $this->hours->assertCanCheckOut($attendance, $now);
                    $entries[] = $this->hours->entry('checkout', $now);
                    $attendance->entries = $entries;
                    $attendance->check_out = $time;
                    $this->hours->applyHours($attendance);
                }

                $attendance->save();
            });
        } catch (InvalidAttendanceTimes $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage(),
                'http_code' => 422,
                'employee' => $employee,
                'attendance' => $attendance,
                'pushed_to_square' => false,
                'square_linked' => (bool) $employee?->square_team_member_id,
            ];
        }

        if ($earlyError !== null) {
            return [
                'status' => 'error',
                'message' => $earlyError,
                'http_code' => 422,
                'employee' => $employee,
                'attendance' => $attendance,
                'pushed_to_square' => false,
                'square_linked' => (bool) $employee?->square_team_member_id,
            ];
        }

        $pushed = false;
        if ($shouldPush) {
            if ($pushError !== null) {
                $attendance->forceFill([
                    'square_push_status' => 'failed',
                    'square_push_error' => $pushError,
                ])->save();
            } else {
                try {
                    if ($action === 'checkin') {
                        $this->pusher->pushCheckIn($employee, $attendance, $now, checkOpen: false);
                    } else {
                        $this->pusher->pushUpdate($employee, $attendance);
                    }
                    $pushed = true;
                } catch (SquareHrException $e) {
                    $pushError = $e->getMessage();
                    $attendance->forceFill([
                        'square_push_status' => 'failed',
                        'square_push_error' => $pushError,
                    ])->save();
                }
            }
        }

        $label = match ($action) {
            'checkin' => 'Checked in',
            'paid_break' => 'Started paid break',
            'unpaid_break' => 'Started unpaid break',
            'end_break' => 'Ended break',
            'checkout' => 'Checked out',
        };

        if ($pushError !== null) {
            return [
                'status' => 'warning',
                'message' => "{$employee->name}: {$label} locally, but Square sync failed ({$pushError}).",
                'http_code' => 200,
                'employee' => $employee,
                'attendance' => $attendance,
                'pushed_to_square' => false,
                'square_linked' => true,
            ];
        }

        return [
            'status' => 'success',
            'message' => "{$employee->name}: {$label}.",
            'http_code' => 200,
            'employee' => $employee,
            'attendance' => $attendance,
            'pushed_to_square' => $pushed,
            'square_linked' => (bool) $employee->square_team_member_id,
        ];
    }

    /**
     * Resolve the active (today or open overnight) attendance & state for a single employee.
     *
     * @return array{
     *   attendance: ?Attendance,
     *   state: string,
     *   status: string,
     *   break_is_paid: bool,
     *   shift_started_iso: ?string,
     *   worked_formatted: string,
     *   break_formatted: string,
     *   entries: array,
     * }
     */
    public function statusForEmployee(Employee $employee): array
    {
        $now = $this->hours->now();
        $today = $now->toDateString();
        $yesterday = $now->subDay()->toDateString();

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if (! $attendance) {
            $yesterdayAttendance = Attendance::where('employee_id', $employee->id)
                ->whereDate('attendance_date', $yesterday)
                ->first();

            if ($yesterdayAttendance && in_array($this->hours->currentState($yesterdayAttendance)['state'], ['working', 'break'], true)) {
                $attendance = $yesterdayAttendance;
            }
        }

        $entries = is_array($attendance?->entries) ? $attendance->entries : [];
        $state = $attendance ? $this->hours->currentState($attendance) : [
            'state' => 'none',
            'shift_started_at' => null,
            'working_seconds' => 0,
            'break_seconds' => 0,
        ];

        $lastBreak = collect($entries)->where('type', 'break')->last();
        $breakIsPaid = $state['state'] === 'break' && (bool) ($lastBreak['is_paid'] ?? false);

        $status = match ($state['state']) {
            'working' => 'clocked_in',
            'break' => 'on_break',
            'out' => 'clocked_out',
            default => 'not_clocked_in',
        };

        return [
            'attendance' => $attendance,
            'state' => $state['state'],
            'status' => $status,
            'break_is_paid' => $breakIsPaid,
            'shift_started_iso' => $state['shift_started_at']?->toIso8601String(),
            'worked_formatted' => $this->hours->format($state['working_seconds']),
            'break_formatted' => $this->hours->format($state['break_seconds']),
            'entries' => $entries,
        ];
    }
}
