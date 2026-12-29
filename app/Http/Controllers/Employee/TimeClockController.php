<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Services\Hr\AttendanceHoursCalculator;
use App\Services\Hr\GeofenceService;
use App\Services\Hr\TimeClockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TimeClockController extends Controller
{
    public function __construct(
        private TimeClockService $clock,
        private AttendanceHoursCalculator $hours,
        private GeofenceService $geofence,
    ) {}

    public function index()
    {
        $employee = Auth::user()->employee;
        $tz = (string) config('hr.timezone', 'America/Denver');
        $now = $this->hours->now();
        $clockStatus = $this->clock->statusForEmployee($employee);

        return view('employee.clock', [
            'employee' => $employee,
            'clockStatus' => $clockStatus,
            'today' => $now->toDateString(),
            'nowIso' => $now->toIso8601String(),
            'timezone' => $tz,
            'squareLinked' => (bool) $employee->square_team_member_id,
            'geofence' => [
                'enabled' => $this->geofence->isActive(),
                'label' => (string) config('hr.geofence.label', 'Main Office'),
                'latitude' => config('hr.geofence.latitude'),
                'longitude' => config('hr.geofence.longitude'),
                'radius_meters' => (int) config('hr.geofence.radius_meters', 150),
                'check_actions' => config('hr.geofence.check_actions', ['checkin']),
            ],
        ]);
    }

    public function store(Request $request)
    {
        // Always resolve strictly from the authenticated user; never trust request employee_id.
        $employee = Auth::user()->employee;

        $validated = $request->validate([
            'action' => ['required', 'in:checkin,checkout,paid_break,unpaid_break,end_break'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $action = $validated['action'];
        $geoResult = null;

        if ($this->geofence->shouldCheckAction($action)) {
            $request->validate([
                'latitude' => ['required', 'numeric', 'between:-90,90'],
                'longitude' => ['required', 'numeric', 'between:-180,180'],
            ], [
                'latitude.required' => 'Location access is required to clock in. Please allow GPS in your browser and try again.',
                'longitude.required' => 'Location access is required to clock in. Please allow GPS in your browser and try again.',
            ]);

            $lat = (float) $request->input('latitude');
            $lng = (float) $request->input('longitude');
            $geoResult = $this->geofence->check($lat, $lng);

            if (! $geoResult['allowed']) {
                $message = "You must be within {$geoResult['radius_meters']}m of {$geoResult['label']} to {$action} (currently {$geoResult['distance_meters']}m away).";

                return $request->expectsJson()
                    ? response()->json(['status' => 'error', 'message' => $message], 422)
                    : redirect()->route('employee.clock')->with('error', $message);
            }
        }

        $result = $this->clock->performAction($employee->id, $action);

        if ($result['status'] === 'error') {
            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $result['message']], $result['http_code'])
                : redirect()->route('employee.clock')->with('error', $result['message']);
        }

        // Persist GPS audit metadata on check-in when verified
        if ($action === 'checkin' && $geoResult !== null && $result['attendance']) {
            $result['attendance']->forceFill([
                'check_in_lat' => round((float) $request->input('latitude'), 7),
                'check_in_lng' => round((float) $request->input('longitude'), 7),
                'check_in_distance_meters' => $geoResult['distance_meters'],
            ])->save();
        }

        $message = $result['message'];
        if (! $employee->square_team_member_id) {
            $message .= ' Timecard saved locally (account not linked to Square).';
        }

        if ($result['status'] === 'warning') {
            return $request->expectsJson()
                ? response()->json(['status' => 'warning', 'message' => $message], 200)
                : redirect()->route('employee.clock')->with('warning', $message);
        }

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'message' => $message], 200)
            : redirect()->route('employee.clock')->with('success', $message);
    }
}
