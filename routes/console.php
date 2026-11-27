<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Delete expired API tokens. Needs the scheduler running on the server:
// * * * * * php /path/to/artisan schedule:run
Schedule::command('sanctum:prune-expired --hours=24')->daily();
