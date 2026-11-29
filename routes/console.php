<?php

use Illuminate\Support\Facades\Schedule;

/*
| Shared hosting has no long-running queue worker. A cPanel cron job runs
| `php artisan schedule:run` every minute, and this drains the queue
| (mention and registration emails) then exits.
*/
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping(5);

Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('model:prune')->daily();
