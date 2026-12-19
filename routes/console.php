<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('content:cleanup-files')->hourly()->withoutOverlapping();

Schedule::command('seo:refresh-cache')->everyFiveMinutes()->withoutOverlapping();
