<?php

use Illuminate\Support\Facades\Schedule;

// A copy of the database every day. On a server, cron runs "php artisan schedule:run" every minute.
Schedule::command('khata:backup')->dailyAt('02:15');
