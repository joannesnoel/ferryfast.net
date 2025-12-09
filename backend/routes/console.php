<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
*/

// Clean up expired booking reservations every 5 minutes
Schedule::command('bookings:cleanup-expired')->everyFiveMinutes();

// Release expired seat reservations every minute
Schedule::command('reservations:release-expired')->everyMinute();

// Generate daily reports at midnight
Schedule::command('reports:generate-daily')->dailyAt('00:00');
