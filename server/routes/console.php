<?php
use Illuminate\Support\Facades\Schedule;
Schedule::command('sync:purge')->everyTenMinutes()->withoutOverlapping();
Schedule::command('sync:backup')->daily()->withoutOverlapping();
Schedule::command('sync:prune')->daily()->withoutOverlapping();

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
