<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Services\Hr\AttendanceHoursCalculator;
use App\Services\Hr\InvalidAttendanceTimes;
use App\Services\Hr\SquareHrException;
use App\Services\Hr\SquareTimecardPusher;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AttendanceCorrectionController extends Controller
{
    public function __construct(
        private AttendanceHoursCalculator $hours,
        private SquareTimecardPusher $pusher,
    ) {}

    public function index(Request $request)
    {
        $status = trim((string) $request->input('status', ''));

        $query = AttendanceCorrection::with(['employee', 'reviewer', 'attendance']);
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        $corrections = $query->latest('id')->paginate(20)->withQueryString();
        $pendingCount = AttendanceCorrection::where('status', 'pending')->count();

        return view('admin.attendance.corrections', compact('corrections', 'status', 'pendingCount'));
    }

    public function approve(Request $request, AttendanceCorrection $correction)
    {
        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $alreadyProcessed = false;
        $attendance = null;
        $employee = null;
        $tz = (string) config('hr.timezone', 'America/Denver');

        try {
            DB::transaction(function () use ($correction, $data, $tz, &$alreadyProcessed, &$attendance, &$employee) {
                $locked = AttendanceCorrection::lockForUpdate()->findOrFail($correction->id);
                if ($locked->status !== 'pending') {
                    $alreadyProcessed = true;

                    return;
                }

                $employee = Employee::withTrashed()->findOrFail($locked->employee_id);
                $dateStr = $locked->attendance_date->format('Y-m-d');

                $attendance = Attendance::where('employee_id', $employee->id)
                    ->whereDate('attendance_date', $dateStr)
                    ->lockForUpdate()
                    ->first();

                if (! $attendance) {
                    $attendance = new Attendance([
                        'employee_id' => $employee->id,
                        'attendance_date' => $dateStr,
                    ]);
                }

                $checkIn = $locked->requested_check_in ?: $attendance->check_in;
                $checkOut = $locked->requested_check_out ?: $attendance->check_out;

                $checkIn = $checkIn && strlen($checkIn) === 5 ? "{$checkIn}:00" : $checkIn;
                $checkOut = $checkOut && strlen($checkOut) === 5 ? "{$checkOut}:00" : $checkOut;

                $entries = [];
                if ($checkIn) {
                    $entries[] = $this->hours->entry('checkin', CarbonImmutable::parse("{$dateStr} {$checkIn}", $tz));
                }
                if ($checkOut) {
                    $outAt = CarbonImmutable::parse("{$dateStr} {$checkOut}", $tz);
                    if ($checkIn && $outAt->lessThan(CarbonImmutable::parse("{$dateStr} {$checkIn}", $tz))) {
                        $outAt = $outAt->addDay();
                    }
                    $entries[] = $this->hours->entry('checkout', $outAt);
                }

                $attendance->fill([
                    'attendance' => 'Present',
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'entries' => $entries,
                    'manually_edited_at' => now(),
                    'square_conflict_at' => null,
                ]);
                $this->hours->applyHours($attendance);
                $attendance->save();

                $locked->update([
                    'attendance_id' => $attendance->id,
                    'status' => 'approved',
                    'admin_notes' => $data['admin_notes'] ?? null,
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now(),
                ]);
            });
        } catch (InvalidAttendanceTimes $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        if ($alreadyProcessed) {
            return redirect()->back()->with('error', 'This correction request has already been reviewed.');
        }

        // Post-commit Square push (never roll back local approval on failure)
        $pushError = null;
        if ($attendance && $employee && config('hr.square.push_timecards') && $employee->square_team_member_id) {
            try {
                $this->pusher->pushUpdate($employee, $attendance);
            } catch (SquareHrException $e) {
                $pushError = $e->getMessage();
                $attendance->forceFill([
                    'square_push_status' => 'failed',
                    'square_push_error' => $pushError,
                ])->save();
            }
        }

        if ($pushError !== null) {
            return redirect()->back()->with('warning', "Correction approved locally, but Square sync failed: {$pushError}");
        }

        return redirect()->back()->with('success', 'Attendance correction approved and applied.');
    }

    public function reject(Request $request, AttendanceCorrection $correction)
    {
        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($correction->status !== 'pending') {
            return redirect()->back()->with('error', 'This correction request has already been reviewed.');
        }

        $correction->update([
            'status' => 'rejected',
            'admin_notes' => $data['admin_notes'] ?? null,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Attendance correction rejected.');
    }
}
