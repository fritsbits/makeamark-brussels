<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('applications:weekly-update')
    ->weeklyOn(1, '09:00')
    ->timezone('Europe/Brussels')
    ->when(fn (): bool => (bool) config('services.weekly_update.enabled'));
