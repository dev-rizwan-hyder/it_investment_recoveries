<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\ResolveSquareConflictRequest;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Policy;
use App\Services\Hr\AttendanceHoursCalculator;
use App\Services\Hr\InvalidAttendanceTimes;
use App\Services\Hr\OpenSquareTimecardException;
use App\Services\Hr\SquareHrException;
use App\Services\Hr\SquareTimecardPusher;
use App\Services\Hr\SquareTimecardSync;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDF;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceHoursCalculator $hours)
    {
    }

    public function index(Request $request)
    {
        Carbon::setLocale('en');
        $tz = config('hr.timezone');

        $nowInDenver = Carbon::now($tz);

        // Agar user ne month filter nahi kiya toh Denver ka current month uthayen
        $selectedMonth = $request->input('month', $nowInDenver->format('Y-m'));

        $startDate = Carbon::createFromFormat('!Y-m', $selectedMonth, $tz)->startOfMonth();
        $endDate = Carbon::createFromFormat('!Y-m', $selectedMonth, $tz)->endOfMonth();

        $employees = Employee::where('is_resigned', 0)
            ->with([
                'attendances' => function ($query) use ($startDate, $endDate) {
                    $query->whereBetween('attendance_date', [
                        $startDate->format('Y-m-d'),
                        $endDate->format('Y-m-d')
                    ]);
                }
            ])
            ->get();

        $daysInMonth = $startDate->daysInMonth;

        // Yeh line "Today" highlight ko Friday (March 6) par rakhegi
        $today = $nowInDenver->format('Y-m-d');

        $isCurrentMonth = ($selectedMonth === $nowInDenver->format('Y-m'));

        $holidays = \Illuminate\Support\Facades\Schema::hasTable('holidays')
            ? Holiday::whereBetween('holiday_date', [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d'),
            ])->get()->keyBy(fn ($h) => $h->holiday_date->format('Y-m-d'))
            : collect();

        $daysMeta = [];
        for ($i = 1; $i <= $daysInMonth; $i++) {
            $dayCarbon = $startDate->copy()->day($i);
            $dateStr = $dayCarbon->format('Y-m-d');
            $daysMeta[$i] = [
                'day' => $i,
                'date' => $dateStr,
                'dow' => $dayCarbon->format('D'),
                'is_sunday' => $dayCarbon->isSunday(),
                'is_today' => $dateStr === $today,
                'holiday' => $holidays->get($dateStr),
            ];
        }

        // Get all policies for the dropdown
        $policies = Policy::all();

        return view('admin.attendance.index', compact(
            'employees',
            'selectedMonth',
            'daysInMonth',
            'today',
            'isCurrentMonth',
            'policies',
            'daysMeta',
            'holidays'
        ));
    }

    public function store(Request $request, SquareTimecardPusher $pusher)
    {
        try {
            $data = $request->validate([
                'employee_id' => 'required|integer|exists:employees,id',
                'attendance_date' => 'required|date_format:Y-m-d',
                'action' => 'required|in:checkin,checkout,absent,break,resume',
                'absence_reason' => 'nullable|string|max:500',
                'policy_id' => 'nullable|integer|exists:policies,id',
            ]);

            $tz = config('hr.timezone');
            $nowInDenver = $this->hours->now();
            $currentTime = $nowInDenver->format('H:i:s');

            $earlyError = null;
            $pushError = null;
            $employee = null;
            $attendance = null;
            $shouldPush = false;

            DB::transaction(function () use (
                $data,
                $nowInDenver,
                $currentTime,
                $pusher,
                &$earlyError,
                &$pushError,
                &$employee,
                &$attendance,
                &$shouldPush
            ) {
                $employee = Employee::lockForUpdate()->findOrFail($data['employee_id']);
                $attendance = Attendance::where('employee_id', $employee->id)
                    ->whereDate('attendance_date', $data['attendance_date'])
                    ->lockForUpdate()
                    ->first();

                if (! $attendance) {
                    $attendance = new Attendance();
                    $attendance->employee_id = $employee->id;
                    $attendance->attendance_date = $data['attendance_date'];
                    $attendance->entries = [];
                    $attendance->attendance = 'Present';
                }

                $entries = is_array($attendance->entries) ? $attendance->entries : [];
                $state = $attendance->exists ? $this->hours->currentState($attendance)['state'] : 'none';

                if ($data['action'] === 'checkin' && ! in_array($state, ['none', 'out'], true)) {
                    $earlyError = 'Employee is already clocked in.';

                    return;
                }
                if ($data['action'] === 'break' && $state !== 'working') {
                    $earlyError = 'Employee must be clocked in to start a break.';

                    return;
                }
                if ($data['action'] === 'resume' && $state !== 'break') {
                    $earlyError = 'Employee is not currently on a break.';

                    return;
                }
                if ($data['action'] === 'checkout') {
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

                if ($data['action'] === 'checkin' && $shouldPush) {
                    try {
                        $pusher->assertNoOpenTimecard($employee);
                    } catch (OpenSquareTimecardException $e) {
                        $earlyError = $e->getMessage();

                        return;
                    } catch (SquareHrException $e) {
                        $pushError = $e->getMessage();
                    }
                }

                if ($data['action'] === 'checkin') {
                    $entries[] = $this->hours->entry('checkin', $nowInDenver);
                    $attendance->entries = $entries;
                    $attendance->attendance = 'Present';
                    if (! $attendance->check_in) {
                        $attendance->check_in = $currentTime;
                    }
                } elseif ($data['action'] === 'checkout') {
                    $this->hours->assertCanCheckOut($attendance, $nowInDenver);
                    $entries[] = $this->hours->entry('checkout', $nowInDenver);
                    $attendance->entries = $entries;
                    $attendance->check_out = $currentTime;
                    $this->hours->applyHours($attendance);
                } elseif ($data['action'] === 'break') {
                    $entries[] = $this->hours->entry('break', $nowInDenver);
                    $attendance->entries = $entries;
                    $attendance->break_start_time = $currentTime;
                } elseif ($data['action'] === 'resume') {
                    $entries[] = $this->hours->entry('resume', $nowInDenver);
                    $attendance->entries = $entries;
                    $attendance->break_end_time = $currentTime;
                    $this->hours->applyHours($attendance);
                } else {
                    $attendance->markAbsent();
                    $attendance->absence_reason = $data['absence_reason'] ?? null;
                    $attendance->policy_id = $data['policy_id'] ?? null;
                }

                $attendance->save();
            });

            if ($earlyError !== null) {
                return response()->json(['status' => 'error', 'message' => $earlyError], 422);
            }

            if ($shouldPush && in_array($data['action'], ['checkin', 'checkout', 'break', 'resume'], true)) {
                if ($pushError !== null) {
                    $attendance->forceFill([
                        'square_push_status' => 'failed',
                        'square_push_error' => $pushError,
                    ])->save();
                } else {
                    try {
                        if ($data['action'] === 'checkin') {
                            $pusher->pushCheckIn($employee, $attendance, $nowInDenver, checkOpen: false);
                        } else {
                            $pusher->pushUpdate($employee, $attendance);
                        }
                    } catch (SquareHrException $e) {
                        $attendance->forceFill([
                            'square_push_status' => 'failed',
                            'square_push_error' => $e->getMessage(),
                        ])->save();
                    }
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Attendance updated in Denver Time'
            ]);

        } catch (InvalidAttendanceTimes $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            \Log::error('Attendance store error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $request->all()
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getStatus(Request $request)
    {
        try {
            $tz = config('hr.timezone');

            $attendance = Attendance::where('employee_id', $request->employee_id)
                ->where('attendance_date', $request->attendance_date)
                ->first();

            if (!$attendance) {
                return response()->json([
                    'type' => null,
                    'last_action' => null,
                    'records' => []
                ]);
            }

            // Determine last action from entries array
            $lastAction = null;
            $records = [];
            
            // Get entries as array to avoid indirect modification issues
            $entriesArray = is_array($attendance->entries) ? $attendance->entries : [];

            if (count($entriesArray) > 0) {
                // Get the last entry
                $lastEntry = end($entriesArray);
                $lastAction = $lastEntry['type']; // 'checkin' or 'checkout'

                // Format records for display
                foreach ($entriesArray as $entry) {
                    try {
                        $time = \Carbon\Carbon::createFromFormat('H:i:s', $entry['time'], $tz)->format('h:i A');
                    } catch (\Exception $e) {
                        // If time format is invalid, use the entry time as-is
                        $time = $entry['time'];
                    }
                    
                    if ($entry['type'] === 'checkin') {
                        $records[] = [
                            'action' => 'Check In',
                            'time' => $time,
                            'type' => 'checkin'
                        ];
                    } elseif ($entry['type'] === 'break') {
                        $records[] = [
                            'action' => 'Break',
                            'time' => $time,
                            'type' => 'break'
                        ];
                    } elseif ($entry['type'] === 'resume') {
                        $records[] = [
                            'action' => 'Resume',
                            'time' => $time,
                            'type' => 'resume'
                        ];
                    } else {
                        $records[] = [
                            'action' => 'Check Out',
                            'time' => $time,
                            'type' => 'checkout'
                        ];
                    }
                }
            }

            // Get check_in and check_out times from the last recorded entries
            // These were already formatted above in the records loop
            $checkInTime = null;
            $checkOutTime = null;

            if (count($records) > 0) {
                // Get first check-in time
                $firstCheckin = collect($records)->firstWhere('type', 'checkin');
                if ($firstCheckin) {
                    $checkInTime = $firstCheckin['time'];
                }
                
                // Get last check-out time
                $lastCheckout = collect($records)->reverse()->firstWhere('type', 'checkout');
                if ($lastCheckout) {
                    $checkOutTime = $lastCheckout['time'];
                }
            }

            return response()->json([
                'type' => $attendance->attendance, // 'Present' or 'Absent'
                'last_action' => $lastAction, // 'checkin' or 'checkout'
                'check_in' => $checkInTime,
                'check_out' => $checkOutTime,
                'absence_reason' => $attendance->absence_reason,
                'policy_name' => $attendance->policy ? $attendance->policy->name : null,
                'records' => $records
            ]);
        } catch (\Exception $e) {
            \Log::error('getStatus error: ' . $e->getMessage());
            return response()->json([
                'type' => null,
                'last_action' => null,
                'records' => [],
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Saari attendance history dekhne ke liye
    public function list(Request $request)
    {
        $query = Attendance::with('employee', 'policy');

        // Filter by Employee
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // Default to Current Day if no date is provided
        $selectedDate = $request->input('date', now(config('hr.timezone'))->format('Y-m-d'));
        $query->whereDate('attendance_date', $selectedDate);

        $attendances = $query->orderBy('attendance_date', 'desc')->paginate(20);
        $employees = Employee::where('is_resigned', 0)->get();

        return view('admin.attendance.list', compact('attendances', 'employees', 'selectedDate'));
    }

    // Edit Form dikhane ke liye
    public function edit($id)
    {
        $attendance = Attendance::with('employee')->findOrFail($id);
        return response()->json($attendance);
    }

    // Update karne ke liye
    public function update(Request $request, $id, SquareTimecardPusher $pusher)
    {
        $attendance = Attendance::with('employee')->findOrFail($id);

        $data = $request->validate([
            'attendance' => 'required|in:Present,Absent',
            'check_in' => 'nullable|date_format:H:i,H:i:s',
            'check_out' => 'nullable|date_format:H:i,H:i:s',
            'checkout_next_day' => 'nullable|boolean',
        ]);

        if ($data['attendance'] === 'Absent') {
            $attendance->markAbsent();
            $attendance->manually_edited_at = now();
            $attendance->square_conflict_at = null;
            $attendance->save();

            return redirect()->back()->with('success', 'Record updated successfully');
        }

        $checkIn = $this->keepSeconds($data['check_in'] ?? null, $attendance->check_in);
        $checkOut = $this->keepSeconds($data['check_out'] ?? null, $attendance->check_out);

        try {
            $entries = $this->hours->correctedEntries($attendance, $checkIn, $checkOut, $request->boolean('checkout_next_day'));
        } catch (InvalidAttendanceTimes $e) {
            throw ValidationException::withMessages(['check_out' => $e->getMessage()]);
        }

        $breakTimes = fn (string $type) => collect($entries)->where('type', $type)->last()['time'] ?? null;

        $attendance->fill([
            'attendance' => 'Present',
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'entries' => $entries,
            'break_start_time' => $breakTimes('break'),
            'break_end_time' => $breakTimes('resume'),
            'manually_edited_at' => now(),
            'square_conflict_at' => null,
        ]);
        $this->hours->applyHours($attendance);
        $attendance->save();

        $pushError = $this->pushManualUpdateToSquare($attendance, $pusher);

        if ($pushError !== null) {
            return redirect()->back()->with('error', "Record updated locally, but Square sync failed: {$pushError}");
        }

        return redirect()->back()->with('success', 'Record updated successfully');
    }

    public function resolveSquareConflict(ResolveSquareConflictRequest $request, $id, SquareTimecardSync $sync, SquareTimecardPusher $pusher)
    {
        $attendance = Attendance::with('employee')->findOrFail($id);

        if ($request->validated('action') === 'keep_manual') {
            $attendance->update(['square_conflict_at' => null]);
            $pushError = $this->pushManualUpdateToSquare($attendance, $pusher);

            if ($pushError !== null) {
                return redirect()->back()->with('error', "Kept manual attendance times locally, but Square sync failed: {$pushError}");
            }

            return redirect()->back()->with('success', 'Kept manual attendance times and synced to Square.');
        }

        $attendance->update([
            'manually_edited_at' => null,
            'square_conflict_at' => null,
        ]);

        $sync->rebuildAttendanceFor(
            (int) $attendance->employee_id,
            substr((string) $attendance->attendance_date, 0, 10)
        );

        return redirect()->back()->with('success', 'Updated attendance with Square timecard times.');
    }

    public function retrySquarePush($id, SquareTimecardPusher $pusher)
    {
        $attendance = Attendance::with('employee')->findOrFail($id);

        try {
            $pusher->retry($attendance);
        } catch (SquareHrException $e) {
            $attendance->forceFill([
                'square_push_status' => 'failed',
                'square_push_error' => $e->getMessage(),
            ])->save();

            return redirect()->back()->with('error', 'Square sync failed: '.$e->getMessage());
        }

        return redirect()->back()->with('success', 'Attendance pushed to Square.');
    }

    public function syncSquare(Request $request, SquareTimecardSync $sync)
    {
        $tz = config('hr.timezone');
        $days = max(1, (int) config('hr.square.sync_days', 14));
        $to = \Carbon\CarbonImmutable::now($tz)->endOfDay();
        $from = $to->subDays($days - 1)->startOfDay();

        try {
            $summary = $sync->syncRange($from, $to);
        } catch (SquareHrException $e) {
            return redirect()->back()->with('error', 'Square sync failed: '.$e->getMessage());
        }

        $parts = [
            "{$summary['created']} created",
            "{$summary['updated']} updated",
            "{$summary['unchanged']} unchanged",
        ];
        if (count($summary['conflicts']) > 0) {
            $parts[] = count($summary['conflicts']).' conflict(s)';
        }

        return redirect()->back()->with('success', 'Synced from Square: '.implode(', ', $parts).'.');
    }

    private function pushManualUpdateToSquare(Attendance $attendance, SquareTimecardPusher $pusher): ?string
    {
        $employee = $attendance->employee;
        if (! (bool) config('hr.square.push_timecards') || ! $employee?->square_team_member_id) {
            return null;
        }

        try {
            $pusher->pushUpdate($employee, $attendance);

            return null;
        } catch (SquareHrException $e) {
            $attendance->forceFill([
                'square_push_status' => 'failed',
                'square_push_error' => $e->getMessage(),
            ])->save();

            return $e->getMessage();
        }
    }

    /** The time picker has no seconds, so don't lose them when the minute wasn't changed. */
    private function keepSeconds(?string $submitted, ?string $stored): ?string
    {
        return $submitted && $stored && str_starts_with($stored, $submitted) ? $stored : $submitted;
    }

    // Delete karne ke liye
    public function destroy($id)
    {
        Attendance::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Record deleted successfully');
    }

    public function reportPdf(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'month' => 'required',
        ]);

        $tz = config('hr.timezone');
        $employee = Employee::findOrFail($request->employee_id);
        $monthYear = $request->month;

        $startDate = Carbon::parse($monthYear, $tz)->startOfMonth();
        $endDate = Carbon::parse($monthYear, $tz)->endOfMonth();

        $dates = CarbonPeriod::create($startDate, $endDate);

        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->get()
            ->keyBy(function ($item) {
                return Carbon::parse($item->attendance_date)->format('Y-m-d');
            });

        // Make sure this view exists at resources/views/attendance/report_pdf.blade.php
        return Pdf::loadView('admin.attendance.report_pdf', compact(
            'employee',
            'dates',
            'attendances',
            'monthYear'
        ))
            ->download('Attendance_Report_' . $employee->employee_id . '_' . $monthYear . '.pdf');
    }
}