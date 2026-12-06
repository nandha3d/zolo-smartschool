<?php

namespace App\Console\Commands;

use App\Models\ControlPlane\CronHeartbeat;
use App\Models\School;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PurgeRawGeofenceCoordinates extends Command
{
    protected $signature = 'attendance:purge-raw-geo {--days=90}';
    protected $description = 'Purge raw GPS coordinates and selfies from staff_attendance_punches older than retention days';

    public function handle(): int
    {
        $days = max(30, (int) $this->option('days'));
        $cutoff = now()->subDays($days);
        $startedAt = now();
        $purgedRows = 0;

        CronHeartbeat::updateOrCreate(
            ['command_name' => 'attendance:purge-raw-geo'],
            ['last_started_at' => $startedAt, 'last_status' => 'running']
        );

        try {
            $schools = School::on('mysql')->where('installed', 1)->whereNull('deleted_at')->get();
            foreach ($schools as $school) {
                Config::set('database.connections.school.database', $school->database_name);
                DB::purge('school');
                DB::connection('school')->reconnect();
                DB::setDefaultConnection('school');

                if (!Schema::connection('school')->hasTable('staff_attendance_punches')) {
                    continue;
                }

                $selfiePaths = DB::connection('school')
                    ->table('staff_attendance_punches')
                    ->where('created_at', '<', $cutoff)
                    ->whereNotNull('selfie_path')
                    ->pluck('selfie_path');

                foreach ($selfiePaths as $p) {
                    Storage::disk('local')->delete($p);
                }

                $purgedRows += DB::connection('school')
                    ->table('staff_attendance_punches')
                    ->where('created_at', '<', $cutoff)
                    ->where(function ($q) {
                        $q->whereNotNull('latitude')
                            ->orWhereNotNull('longitude')
                            ->orWhereNotNull('wifi_bssid')
                            ->orWhereNotNull('selfie_path');
                    })
                    ->update([
                        'latitude' => null,
                        'longitude' => null,
                        'wifi_bssid' => null,
                        'selfie_path' => null,
                    ]);
            }

            DB::setDefaultConnection('mysql');
            CronHeartbeat::updateOrCreate(
                ['command_name' => 'attendance:purge-raw-geo'],
                [
                    'last_finished_at' => now(),
                    'last_status' => 'ok',
                    'duration_ms' => (int) $startedAt->diffInMilliseconds(now()),
                    'summary_json' => ['purged_rows' => $purgedRows, 'retention_days' => $days],
                ]
            );
            $this->info("Purged raw coordinates from {$purgedRows} punch rows older than {$days} days.");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::setDefaultConnection('mysql');
            CronHeartbeat::updateOrCreate(
                ['command_name' => 'attendance:purge-raw-geo'],
                [
                    'last_finished_at' => now(),
                    'last_status' => 'failed',
                    'summary_json' => ['error' => $e->getMessage()],
                ]
            );
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
