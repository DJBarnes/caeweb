<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| caeweb:reset puts the database back to the demo data, undoing every
| change. For a public demo, set CAEWEB_NIGHTLY_RESET=true and it runs
| every night at 3:00 (the scheduler container runs it).
*/
Artisan::command('caeweb:reset {--force : Skip the confirmation}', function () {
    if (! $this->option('force') && ! $this->confirm('Erase all changes and reload the demo data?')) {
        return 1;
    }

    $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
    $this->info('The database is back to the demo data.');

    return 0;
})->purpose('Reset the database to the demo data');

Schedule::command('caeweb:reset --force')
    ->dailyAt('03:00')
    ->when(fn () => config('caeweb.nightly_reset'));
