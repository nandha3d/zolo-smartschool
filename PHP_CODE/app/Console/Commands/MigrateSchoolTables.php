<?php

namespace App\Console\Commands;

use App\Models\School;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Throwable;

class MigrateSchoolTables extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:school {--school= : Optional school ID to migrate} {--force : Force execution in production}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run migrations across all tenant school databases';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $schoolId = $this->option('school');
        $query = School::withTrashed()->whereNotNull('database_name');

        if ($schoolId) {
            $query->where('id', $schoolId);
        }

        $schools = $query->get();
        $this->info("Found {$schools->count()} tenant database(s) to migrate.");

        foreach ($schools as $school) {
            $this->line("==> Migrating School ID {$school->id} [{$school->name}] DB: {$school->database_name}...");
            try {
                Config::set('database.connections.school.database', $school->database_name);
                DB::purge('school');
                DB::connection('school')->reconnect();
                DB::setDefaultConnection('school');

                $exitCode = Artisan::call('migrate', [
                    '--database' => 'school',
                    '--path' => 'database/migrations/schools',
                    '--force' => true,
                ], $this->output);

                if ($exitCode === 0) {
                    $this->info("  [PASS] Migrated {$school->database_name}");
                } else {
                    $this->error("  [FAIL] Migration error on {$school->database_name}");
                }
            } catch (Throwable $e) {
                $this->error("  [ERROR] {$school->database_name}: " . $e->getMessage());
            }
        }

        DB::setDefaultConnection('mysql');
        $this->info("Tenant migration execution completed.");

        return self::SUCCESS;
    }
}
