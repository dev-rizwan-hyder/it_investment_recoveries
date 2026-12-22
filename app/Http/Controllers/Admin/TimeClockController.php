<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\TimeClockActionRequest;
use App\Models\Attendance;
use App\Models\Employee;
use App\Services\Hr\AttendanceHoursCalculator;
use App\Services\Hr\InvalidAttendanceTimes;
use App\Services\Hr\OpenSquareTimecardException;
use App\Services\Hr\SquareHrException;
use App\Services\Hr\SquareTimecardPusher;
use App\Services\Hr\SquareTimecardSync;

class TimeClockController extends Controller
{
    public function __construct(
        private AttendanceHoursCalculator $hours,
        private SquareTimecardPusher $pusher,
    ) {}

    public function index()
    {
        $tz = config('hr.timezone');
        $now = $this->hours->now();
        $today = $now->toDateString();

        $employees = Employee::where('is_resigned', 0)
            ->with([
                'department',
                'attendances' => fn ($q) => $q->whereDate('attendance_date', $today),
            ])
            ->orderBy('name')
            ->get();

        $rows = $employees->map(function (Employee $employee) {
            $attendance = $employee->attendances->first();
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
                'employee' => $employee,
                'attendance' => $attendance,
                'department' => $employee->department?->department ?: ($employee->department?->name ?: 'Unassigned'),
                'status' => $status,
                'break_is_paid' => $breakIsPaid,
                'shift_started_iso' => $state['shift_started_at']?->toIso8601String(),
                'worked_formatted' => $this->hours->format($state['working_seconds']),
            ];
        });

        $departments = $rows->pluck('department')->unique()->sort()->values();

        return view('admin.attendance.clock', [
            'rows' => $rows,
            'departments' => $departments,
            'today' => $today,
            'nowIso' => $now->toIso8601String(),
            'timezone' => $tz,
            'squarePushEnabled' => (bool) config('hr.square.push_timecards'),
            'squareEnvironment' => strtolower(trim((string) config('services.square.environment'))),
            'squareAllowProduction' => (bool) config('hr.square.allow_production'),
        ]);
    }

    public function store(TimeClockActionRequest $request)
    {
        $employee = Employee::findOrFail($request->validated('employee_id'));
        $action = $request->validated('action');
        $now = $this->hours->now();
        $today = $now->toDateString();
        $time = $now->format('H:i:s');

        $attendance = Attendance::firstOrNew([
            'employee_id' => $employee->id,
            'attendance_date' => $today,
        ]);

        if (! $attendance->exists) {
            $attendance->entries = [];
            $attendance->attendance = 'Present';
        }

        $entries = is_array($attendance->entries) ? $attendance->entries : [];
        $state = $attendance->exists ? $this->hours->currentState($attendance)['state'] : 'none';

        if ($action === 'checkin' && ! in_array($state, ['none', 'out'], true)) {
            return $this->fail($request, 'Employee is already clocked in.', 422);
        }
        if (in_array($action, ['paid_break', 'unpaid_break'], true) && $state !== 'working') {
            return $this->fail($request, 'Employee must be clocked in to start a break.', 422);
        }
        if ($action === 'end_break' && $state !== 'break') {
            return $this->fail($request, 'Employee is not currently on a break.', 422);
        }
        if ($action === 'checkout') {
            if ($state === 'break') {
                return $this->fail($request, 'End the active break before checking out.', 422);
            }
            if ($state !== 'working') {
                return $this->fail($request, 'Check-out needs a check-in first.', 422);
            }
        }

        $shouldPush = (bool) config('hr.square.push_timecards') && (bool) $employee->square_team_member_id;
        $pushError = null;

        if ($action === 'checkin' && $shouldPush) {
            try {
                $this->pusher->assertNoOpenTimecard($employee);
            } catch (OpenSquareTimecardException $e) {
                return $this->fail($request, $e->getMessage(), 422);
            } catch (SquareHrException $e) {
                $pushError = $e->getMessage();
            }
        }

        try {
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
        } catch (InvalidAttendanceTimes $e) {
            return $this->fail($request, $e->getMessage(), 422);
        }

        $attendance->save();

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
            $message = "{$employee->name}: {$label} locally, but Square sync failed ({$pushError}).";

            return $request->expectsJson()
                ? response()->json(['status' => 'warning', 'message' => $message], 200)
                : redirect()->route('admin.attendance.clock')->with('warning', $message);
        }

        $message = "{$employee->name}: {$label}.";

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => $message], 200)
            : redirect()->route('admin.attendance.clock')->with('success', $message);
    }

    public function syncSquare(SquareTimecardSync $sync)
    {
        $tz = config('hr.timezone');
        $to = $this->hours->now();
        $days = max(1, (int) config('hr.square.sync_days', 14));
        $from = $to->subDays($days - 1);
        $locationId = config('services.square.location_id') ?: null;

        try {
            $summary = $sync->syncRange($from, $to, $locationId);
        } catch (SquareHrException $e) {
            return redirect()->route('admin.attendance.clock')->with('error', 'Square sync failed: ' . $e->getMessage());
        }

        $message = sprintf(
            'Square sync complete (%s to %s): %d created, %d updated, %d unchanged, %d open.',
            $from->toDateString(),
            $to->toDateString(),
            $summary['created'],
            $summary['updated'],
            $summary['unchanged'],
            $summary['open']
        );

        return redirect()->route('admin.attendance.clock')->with('success', $message);
    }

    private function fail(TimeClockActionRequest $request, string $message, int $status)
    {
        return $request->expectsJson()
            ? response()->json(['status' => 'error', 'message' => $message], $status)
            : redirect()->route('admin.attendance.clock')->with('error', $message);
    }
}
