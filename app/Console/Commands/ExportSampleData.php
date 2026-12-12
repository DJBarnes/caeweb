<?php

namespace App\Console\Commands;

use App\Support\SampleData;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Writes database/data/*.csv from a MySQL/MariaDB copy of the original
 * database. Run that database in America/Detroit time, like the original.
 */
class ExportSampleData extends Command
{
    protected $signature = 'data:export
        {--host=127.0.0.1 : MySQL/MariaDB host}
        {--port=3306 : MySQL/MariaDB port}
        {--database=caeweb : Database holding a copy of the original data}
        {--username=root}
        {--password=root}';

    protected $description = 'Export the sample data from a MySQL/MariaDB copy of the original database to database/data/*.csv';

    public function handle(): int
    {
        config(['database.connections.export_source' => [
            'driver' => 'mysql',
            'host' => $this->option('host'),
            'port' => $this->option('port'),
            'database' => $this->option('database'),
            'username' => $this->option('username'),
            'password' => $this->option('password'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            // The original stored "no date" as zero dates.
            'modes' => ['NO_ENGINE_SUBSTITUTION'],
        ]]);
        $source = DB::connection('export_source');

        foreach (SampleData::TABLES as $table => $columns) {
            $path = SampleData::path($table);
            $file = fopen($path, 'w') ?: throw new RuntimeException("Cannot write {$path}");
            fputcsv($file, $columns, escape: '');

            $count = 0;
            $query = $source->table($table)->select($columns)->orderBy($columns[0]);
            if (isset(SampleData::SKIP_ORPHANS[$table])) {
                [$column, $parent] = SampleData::SKIP_ORPHANS[$table];
                $query->whereIn($column, $source->table($parent)->select('id'));
            }
            foreach ($query->cursor() as $row) {
                // Zero dates (0000-00-00 ...) become empty, which loads as NULL.
                $values = array_map(fn ($value) => is_string($value) && str_starts_with($value, '0000-00-00') ? null : $value, (array) $row);
                fputcsv($file, array_values($values), escape: '');
                $count++;
            }

            fclose($file);
            $this->components->twoColumnDetail($table, "{$count} rows");
        }

        return self::SUCCESS;
    }
}
