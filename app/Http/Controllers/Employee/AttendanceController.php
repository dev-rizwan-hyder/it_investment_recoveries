<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Holiday;
use App\Services\Hr\AttendanceHoursCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceHoursCalculator $hours) {}

    public function index(Request $request)
    {
        $employee = Auth::user()->employee;
        $tz = (string) config('hr.timezone', 'America/Denver');
        $now = CarbonImmutable::now($tz);

        $selectedMonth = trim((string) $request->input('month', $now->format('Y-m')));
        if (! preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = $now->format('Y-m');
        }

        $startDate = CarbonImmutable::createFromFormat('!Y-m', $selectedMonth, $tz)->startOfMonth();
        $endDate = $startDate->endOfMonth();

        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderByDesc('attendance_date')
            ->get();

        $presentDays = $attendances->where('attendance', 'Present')->count();
        $absentDays = $attendances->where('attendance', 'Absent')->count();
        $totalWorkingSeconds = $attendances->sum(
            fn (Attendance $a) => $this->hours->summarize($a)['working_seconds']
        );

        $holidays = Schema::hasTable('holidays')
            ? Holiday::whereBetween('holiday_date', [
                $now->subDays(30)->toDateString(),
                $now->addDays(90)->toDateString(),
            ])->orderBy('holiday_date')->get()
            : collect();

        $corrections = Schema::hasTable('attendance_corrections')
            ? AttendanceCorrection::where('employee_id', $employee->id)
                ->latest('id')
                ->take(20)
                ->get()
            : collect();

        return view('employee.attendance', [
            'employee' => $employee,
            'selectedMonth' => $selectedMonth,
            'attendances' => $attendances,
            'presentDays' => $presentDays,
            'absentDays' => $absentDays,
            'totalHoursFormatted' => $this->hours->format($totalWorkingSeconds),
            'holidays' => $holidays,
            'corrections' => $corrections,
        ]);
    }

    public function storeCorrection(Request $request)
    {
        // Always resolve strictly from the authenticated user; never trust request employee_id.
        $employee = Auth::user()->employee;

        $validated = $request->validate([
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'requested_check_in' => ['nullable', 'date_format:H:i,H:i:s'],
            'requested_check_out' => ['nullable', 'date_format:H:i,H:i:s'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if (empty($validated['requested_check_in']) && empty($validated['requested_check_out'])) {
            return redirect()
                ->route('employee.attendance')
                ->withInput()
                ->withErrors(['requested_check_in' => 'Please provide at least a requested check-in or check-out time.']);
        }

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $validated['attendance_date'])
            ->first();

        AttendanceCorrection::create([
            'employee_id' => $employee->id,
            'attendance_id' => $attendance?->id,
            'attendance_date' => $validated['attendance_date'],
            'requested_check_in' => $validated['requested_check_in'] ?? null,
            'requested_check_out' => $validated['requested_check_out'] ?? null,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return redirect()
            ->route('employee.attendance')
            ->with('success', 'Attendance correction request submitted and is pending admin review.');
    }
}
