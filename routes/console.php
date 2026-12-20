<?php

use Illuminate\Support\Facades\Schedule;

/*
 * The dispatcher is the heartbeat of the whole product: it is what turns a stored
 * reminder row into a notification on the phone. It has to run every minute.
 *
 * On Windows, run it as a long-lived worker instead of cron:
 *     php artisan schedule:work
 */
Schedule::command('reminders:dispatch')->everyMinute()->withoutOverlapping();

// Recurring series are materialised 120 days ahead; top them up nightly.
Schedule::command('schedule:extend')->dailyAt('01:10');
