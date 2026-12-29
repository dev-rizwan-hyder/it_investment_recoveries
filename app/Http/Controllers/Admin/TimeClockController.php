<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\TimeClockActionRequest;
use App\Models\Employee;
use App\Services\Hr\AttendanceHoursCalculator;
use App\Services\Hr\SquareHrException;
use App\Services\Hr\SquareTimecardSync;
use App\Services\Hr\TimeClockService;

class TimeClockController extends Controller
{
    public function __construct(
        private AttendanceHoursCalculator $hours,
        private TimeClockService $clock,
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
        $result = $this->clock->performAction(
            (int) $request->validated('employee_id'),
            $request->validated('action'),
        );

        if ($result['status'] === 'error') {
            return $this->fail($request, $result['message'], $result['http_code']);
        }

        if ($result['status'] === 'warning') {
            return $request->expectsJson()
                ? response()->json(['status' => 'warning', 'message' => $result['message']], 200)
                : redirect()->route('admin.attendance.clock')->with('warning', $result['message']);
        }

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => $result['message']], 200)
            : redirect()->route('admin.attendance.clock')->with('success', $result['message']);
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
