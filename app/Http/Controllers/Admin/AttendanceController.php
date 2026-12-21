<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\ResolveSquareConflictRequest;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Policy;
use App\Services\Hr\AttendanceHoursCalculator;
use App\Services\Hr\InvalidAttendanceTimes;
use App\Services\Hr\OpenSquareTimecardException;
use App\Services\Hr\SquareHrException;
use App\Services\Hr\SquareTimecardPusher;
use App\Services\Hr\SquareTimecardSync;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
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

        // Get all policies for the dropdown
        $policies = Policy::all();

        return view('admin.attendance.index', compact(
            'employees',
            'selectedMonth',
            'daysInMonth',
            'today',
            'isCurrentMonth',
            'policies'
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

            // Find or create attendance record for this employee on this date
            $attendance = Attendance::where('employee_id', $data['employee_id'])
                ->where('attendance_date', $data['attendance_date'])
                ->first();

            if (!$attendance) {
                $attendance = new Attendance();
                $attendance->employee_id = $data['employee_id'];
                $attendance->attendance_date = $data['attendance_date'];
                $attendance->entries = [];
                $attendance->attendance = 'Present'; // Default to Present
            }

            // Get current entries (fix for indirect modification issue)
            $entries = is_array($attendance->entries) ? $attendance->entries : [];

            if ($data['action'] === 'checkin') {
                // Add checkin entry
                $entries[] = $this->hours->entry('checkin', $nowInDenver);
                $attendance->entries = $entries;
                $attendance->attendance = 'Present';
                // Set check_in if not already set (for backward compatibility)
                if (!$attendance->check_in) {
                    $attendance->check_in = $currentTime;
                }
            } elseif ($data['action'] === 'checkout') {
                $this->hours->assertCanCheckOut($attendance, $nowInDenver);

                // Add checkout entry
                $entries[] = $this->hours->entry('checkout', $nowInDenver);
                $attendance->entries = $entries;
                // Set check_out to latest checkout time
                $attendance->check_out = $currentTime;

                $this->hours->applyHours($attendance);
            } elseif ($data['action'] === 'break') {
                // Check if already on break
                if (count($entries) > 0) {
                    $lastEntry = end($entries);
                    if ($lastEntry['type'] === 'break') {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'You are already on break. Please resume work first before taking another break.',
                            'alreadyOnBreak' => true
                        ], 400);
                    }
                }
                
                // Add break entry and track start time
                $entries[] = $this->hours->entry('break', $nowInDenver);
                $attendance->entries = $entries;
                $attendance->break_start_time = $currentTime;
            } elseif ($data['action'] === 'resume') {
                // Add resume entry and calculate break duration
                $entries[] = $this->hours->entry('resume', $nowInDenver);
                $attendance->entries = $entries;
                $attendance->break_end_time = $currentTime;
                
                $this->hours->applyHours($attendance);
            } else {
                // Mark as Absent
                $attendance->markAbsent();
                $attendance->absence_reason = $data['absence_reason'] ?? null;
                $attendance->policy_id = $data['policy_id'] ?? null;
            }

            $pushError = null;
            $employee = Employee::find($data['employee_id']);
            $shouldPush = (bool) config('hr.square.push_timecards') && $employee?->square_team_member_id;

            if ($data['action'] === 'checkin' && $shouldPush) {
                try {
                    $pusher->assertNoOpenTimecard($employee);
                } catch (OpenSquareTimecardException $e) {
                    return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
                } catch (SquareHrException $e) {
                    $pushError = $e->getMessage();
                }
            }

            // Save the record - will automatically detect changes
            $attendance->save();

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
    public function update(Request $request, $id)
    {
        $attendance = Attendance::findOrFail($id);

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

        return redirect()->back()->with('success', 'Record updated successfully');
    }

    public function resolveSquareConflict(ResolveSquareConflictRequest $request, $id, SquareTimecardSync $sync)
    {
        $attendance = Attendance::findOrFail($id);

        if ($request->validated('action') === 'keep_manual') {
            $attendance->update(['square_conflict_at' => null]);

            return redirect()->back()->with('success', 'Kept manual attendance times.');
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

    public function workingHoursReport(Request $request)
    {
        $month = $request->input('month', now(config('hr.timezone'))->format('Y-m'));
        $search = $request->input('employee_name');

        // Query ko yahan complete karein aur semi-colon lagayein
        $employees = Employee::where('is_resigned', 0)
            ->when($search, function ($q) use ($search) {
                $q->where('name', 'like', "%$search%");
            })
            ->with([
                'attendances' => function ($q) use ($month) {
                    $q->where('attendance_date', 'like', "$month%");
                }
            ])
            ->get();

        return view('admin.attendance.working_report', compact('employees', 'month'));
    }

    public function reportPdf(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'month' => 'required',
        ]);

        $employee = Employee::findOrFail($request->employee_id);
        $monthYear = $request->month;

        $startDate = Carbon::parse($monthYear)->startOfMonth();
        $endDate = Carbon::parse($monthYear)->endOfMonth();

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