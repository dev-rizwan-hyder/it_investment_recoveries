<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Services\Hr\AttendanceHoursCalculator;
use App\Services\Hr\TimeClockService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __construct(
        private TimeClockService $clock,
        private AttendanceHoursCalculator $hours,
    ) {}

    public function index()
    {
        $employee = Auth::user()->employee;
        $tz = (string) config('hr.timezone', 'America/Denver');
        $now = CarbonImmutable::now($tz);

        $clockStatus = $this->clock->statusForEmployee($employee);

        $weekStart = $now->startOfWeek(CarbonImmutable::SUNDAY)->toDateString();
        $weekEnd = $now->endOfWeek(CarbonImmutable::SATURDAY)->toDateString();

        $weekAttendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$weekStart, $weekEnd])
            ->get();

        $weekWorkingSeconds = $weekAttendances->sum(
            fn (Attendance $a) => $this->hours->summarize($a)['working_seconds']
        );
        $weekHoursFormatted = $this->hours->format($weekWorkingSeconds);
        $weekHoursDecimal = round($weekWorkingSeconds / 3600, 2);

        $upcomingHolidays = Schema::hasTable('holidays')
            ? Holiday::whereDate('holiday_date', '>=', $now->toDateString())
                ->orderBy('holiday_date')
                ->take(5)
                ->get()
            : collect();

        return view('employee.dashboard', [
            'employee' => $employee,
            'clockStatus' => $clockStatus,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'weekHoursFormatted' => $weekHoursFormatted,
            'weekHoursDecimal' => $weekHoursDecimal,
            'upcomingHolidays' => $upcomingHolidays,
            'timezone' => $tz,
        ]);
    }
}
