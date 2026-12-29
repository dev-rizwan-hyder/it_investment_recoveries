<?php

return [

    /*
    | The timezone the business works in. HR uses it to decide what "today" is
    | and to record attendance dates and times. Timestamps such as created_at
    | are unaffected: they keep using config('app.timezone').
    */
    'timezone' => 'America/Denver',

    /*
    | HR uses the same Square credentials as payments (config/services.php).
    | When those are for production, HR refuses to call Square unless this is on.
    */
    'square' => [
        'allow_production' => env('HR_SQUARE_ALLOW_PRODUCTION', false),
        'sync_timecards_enabled' => env('HR_SQUARE_SYNC_TIMECARDS', true),
        'sync_days' => (int) env('HR_SQUARE_SYNC_DAYS', 14),
        'push_timecards' => env('HR_SQUARE_PUSH_TIMECARDS', false),
    ],

    /*
    | Overtime rules (Colorado COMPS defaults; configurable per business).
    */
    'payroll' => [
        'workweek_start' => env('HR_WORKWEEK_START', 'Sunday'),
        'paid_leave_types' => ['paid', 'sick'],
        'overtime' => [
            'weekly_threshold' => (float) env('HR_OT_WEEKLY_THRESHOLD', 40),
            'daily_threshold' => (float) env('HR_OT_DAILY_THRESHOLD', 12),
            'consecutive_threshold' => (float) env('HR_OT_CONSECUTIVE_THRESHOLD', 12),
            'multiplier' => (float) env('HR_OT_MULTIPLIER', 1.5),
        ],
    ],

    /*
    | Single-location GPS geofencing for the Employee Self-Service time clock
    | (/employee/clock). Admin /admin/attendance/clock is never restricted.
    */
    'geofence' => [
        'enabled' => (bool) env('HR_GEOFENCE_ENABLED', false),
        'label' => env('HR_GEOFENCE_LABEL', 'Main Office'),
        'latitude' => env('HR_GEOFENCE_LAT') !== null && env('HR_GEOFENCE_LAT') !== '' ? (float) env('HR_GEOFENCE_LAT') : null,
        'longitude' => env('HR_GEOFENCE_LNG') !== null && env('HR_GEOFENCE_LNG') !== '' ? (float) env('HR_GEOFENCE_LNG') : null,
        'radius_meters' => (int) env('HR_GEOFENCE_RADIUS_METERS', 150),
        'check_actions' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('HR_GEOFENCE_CHECK_ACTIONS', 'checkin'))
        ))),
    ],

];
