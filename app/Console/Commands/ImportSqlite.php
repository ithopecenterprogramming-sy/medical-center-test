<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** نقل البيانات من قاعدة SQLite القديمة إلى MySQL */
class ImportSqlite extends Command
{
    protected $signature = 'db:import-sqlite {path? : مسار ملف SQLite}';

    protected $description = 'نقل بيانات ملف database.sqlite إلى قاعدة MySQL الحالية';

    /** جداول مؤقتة لا داعي لنقلها */
    private const SKIP = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    public function handle(): int
    {
        $path = $this->argument('path') ?? database_path('database.sqlite');

        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('اضبط DB_CONNECTION=mysql في ملف .env أولاً.');

            return self::FAILURE;
        }
        if (! is_file($path)) {
            $this->error("الملف غير موجود: $path");

            return self::FAILURE;
        }
        if (! Schema::hasTable('users')) {
            $this->error('شغّل php artisan migrate أولاً.');

            return self::FAILURE;
        }
        if (DB::table('users')->exists()) {
            $this->error('قاعدة MySQL تحتوي بيانات مسبقاً، لم يُنقل شيء.');

            return self::FAILURE;
        }

        config(['database.connections.sqlite_import' => ['driver' => 'sqlite', 'database' => $path, 'prefix' => '']]);
        $source = DB::connection('sqlite_import');
        $tables = collect($source->select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%'"))
            ->pluck('name')->reject(fn ($t) => in_array($t, self::SKIP, true) || ! Schema::hasTable($t));

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($source, $tables) {
                foreach ($tables as $table) {
                    $columns = array_flip(Schema::getColumnListing($table));
                    DB::table($table)->delete();

                    $rows = $source->table($table)->get()->map(fn ($row) => array_intersect_key((array) $row, $columns));
                    foreach ($rows->chunk(200) as $chunk) {
                        DB::table($table)->insert($chunk->values()->all());
                    }
                    if ($rows->isNotEmpty()) {
                        $this->line("$table: {$rows->count()}");
                    }
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->info('تم نقل البيانات.');

        return self::SUCCESS;
    }
}
