<?php

namespace Database\Seeders;

use App\Support\SampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Loads the demo data from database/data/*.csv (see SampleData), then the
 * demo calendars (DemoScheduleSeeder). Every user gets the demo password
 * (config caeweb.demo_password).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make(config('caeweb.demo_password'));

        DB::transaction(function () use ($password) {
            foreach (array_keys(SampleData::TABLES) as $table) {
                $this->loadCsv($table, $table === 'users' ? ['password' => $password] : []);
            }
            $this->call(DemoScheduleSeeder::class);
        });
    }

    private function loadCsv(string $table, array $extra): void
    {
        $path = SampleData::path($table);
        $file = fopen($path, 'r') ?: throw new RuntimeException("Cannot read {$path}");
        $columns = fgetcsv($file, escape: '');

        $rows = [];
        while (($values = fgetcsv($file, escape: '')) !== false) {
            // Empty CSV fields (e.g. no clock-out yet) load as NULL where the column allows it.
            $row = array_combine($columns, array_map(fn ($value) => $value === '' ? null : $value, $values));
            $rows[] = $this->fillBlanks($row) + $extra;

            // Stay under SQLite's limit on bound values per statement.
            if (count($rows) === 20) {
                DB::table($table)->insert($rows);
                $rows = [];
            }
        }
        if ($rows !== []) {
            DB::table($table)->insert($rows);
        }

        fclose($file);
    }

    /** Text columns that can't be NULL get '' instead. */
    private function fillBlanks(array $row): array
    {
        foreach (['Host', 'RecurrenceId', 'RecurrenceRule', 'RecurrenceException', 'email', 'phone', 'schedule_color', 'description', 'item_url'] as $column) {
            if (array_key_exists($column, $row) && $row[$column] === null) {
                $row[$column] = '';
            }
        }

        return $row;
    }
}
