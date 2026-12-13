<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('routines:close-missed')->dailyAt('00:05');
Schedule::command('tasks:notify-due')->dailyAt('07:00');
Schedule::command('reports:generate-activity --range=daily')->dailyAt('23:55');
Schedule::command('reports:generate-activity --range=weekly')->weeklyOn(5, '23:50'); // Friday
Schedule::command('reports:generate-activity --range=monthly')->monthlyOn(1, '00:30');
