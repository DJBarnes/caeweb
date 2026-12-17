<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

/*
| caeweb:reset puts the database back to the demo data, undoing
| every change. For a public demo, set CAEWEB_NIGHTLY_RESET=true
| and it runs every night at CAEWEB_RESET_TIME (default 03:00; the scheduler
| container runs it).
|
| It never drops tables. It empties them and reloads the starting data in one
| transaction, so if the database is busy (another request is reading it) the
| reset rolls back and the site keeps working with the old data. The previous
| version used migrate:fresh, which dropped every table first and left the
| database empty when the rebuild after it hit "database is locked".
*/
Artisan::command('caeweb:reset {--force : Skip the confirmation}', function () {
    if (! $this->option('force') && ! $this->confirm('Erase all changes and reload the demo data?')) {
        return 1;
    }

    // Create any missing tables (normally nothing to do).
    $this->call('migrate', ['--force' => true]);

    DB::transaction(function () {
        // Check foreign keys at the end, so the tables can be emptied in any order.
        DB::statement('PRAGMA defer_foreign_keys = ON');

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            if ($table !== 'migrations') {
                DB::table($table)->delete();
            }
        }
        // Start the ids at 1 again.
        if (DB::selectOne("select 1 from sqlite_master where name = 'sqlite_sequence'")) {
            DB::statement('delete from sqlite_sequence');
        }

        $this->call('db:seed', ['--force' => true]);
    });

    $this->info('The database is back to the demo data.');

    return 0;
})->purpose('Reset the database to the demo data');

// The output goes to the scheduler container's log (its process 1), so a failed
// reset shows its error in "docker compose logs scheduler".
Schedule::command('caeweb:reset --force')
    ->dailyAt(config('caeweb.reset_time'))
    ->when(fn () => config('caeweb.nightly_reset'))
    ->appendOutputTo('/proc/1/fd/1');
