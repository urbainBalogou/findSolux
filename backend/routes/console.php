<?php

use Illuminate\Support\Facades\Schedule;

/*
 * En production, lancées à côté d'Apache par docker/entrypoint.sh
 * (`php artisan schedule:work`). Ailleurs, une seule entrée cron :
 * `* * * * * php artisan schedule:run`.
 */
Schedule::command('requests:expire')->everyMinute()->withoutOverlapping(5)->onOneServer();
Schedule::command('subscriptions:process')->everyFiveMinutes()->withoutOverlapping(15)->onOneServer();
