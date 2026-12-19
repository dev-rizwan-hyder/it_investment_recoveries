<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Shippo transaction & tracking synchronization schedule
// Runs every 15 minutes to refresh WAITING/QUEUED transactions and tracking.
Schedule::command('shippo:sync-transactions')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->onSuccess(function () {
        \Illuminate\Support\Facades\Log::info('Shippo scheduled sync completed successfully.');
    })
    ->onFailure(function () {
        \Illuminate\Support\Facades\Log::error('Shippo scheduled sync failed.');
    });

Schedule::command('hr:square-sync-timecards')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->when(fn () => (bool) config('hr.square.sync_timecards_enabled', true));
