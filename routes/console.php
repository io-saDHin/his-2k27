<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// HMS scheduled jobs (requires `php artisan schedule:work` or cron `schedule:run`)
Schedule::command('his:morning-summary')->dailyAt('07:00');
Schedule::command('his:roster-weekly-check')->weeklyOn(1, '08:00'); // Monday 08:00
Schedule::command('his:contract-reminders')->dailyAt('08:30');
Schedule::command('his:document-expiry')->dailyAt('08:45');
Schedule::command('his:roster-monthly-reminder')->monthlyOn(25, '09:00');
Schedule::command('his:backup')->dailyAt('02:00');
