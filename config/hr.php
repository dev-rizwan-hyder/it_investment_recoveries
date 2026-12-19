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
    ],

];
