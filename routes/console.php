<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('forum:cancel-expired-orders')->everyMinute()->withoutOverlapping();
Schedule::command('forum:retry-deliveries')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('forum:remind-memberships')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('forum:prune-images')->dailyAt('03:30')->withoutOverlapping();
Schedule::command('model:prune')->dailyAt('04:00')->withoutOverlapping();
Schedule::command('ai-cs:reindex')->everyMinute()->withoutOverlapping();
Schedule::command('distribution:settle')->hourly()->withoutOverlapping();
Schedule::command('distribution:reconcile-levels')->dailyAt('02:30')->withoutOverlapping();
