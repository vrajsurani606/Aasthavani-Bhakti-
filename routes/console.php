<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('autopay:process-recurring')->dailyAt('04:00');
Schedule::command('payment:expire-stale-orders')->everyThirtyMinutes();
