<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('ticker:sync')->everyMinute()->withoutOverlapping();
// Auto-sync paused so Inventory Bank stays empty until manual Sync Inventory or Parser approval:
// Schedule::command('inventory:sync')->everyMinute()->withoutOverlapping();
