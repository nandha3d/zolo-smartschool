<?php

namespace Tests\Feature\Quality;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase01FrameworkRuntimeTest extends TestCase
{
    public function test_zq_01_03_application_boot_and_isolated_test_database(): void
    {
        $this->assertSame('testing', app()->environment());
        $dbName = (string) Config::get('database.connections.mysql.database');
        $this->assertStringStartsWith('zolo_test', $dbName);
        $this->assertSame($dbName, DB::connection('mysql')->getDatabaseName());
        $this->assertStringStartsWith('13.', app()->version());
    }

    public function test_zq_01_04_php85_compatibility_and_no_deprecated_pdo_constant_in_config(): void
    {
        $this->assertGreaterThanOrEqual(80400, PHP_VERSION_ID);
        $options = Config::get('database.connections.mysql.options', []);
        $this->assertIsArray($options);

        if (PHP_VERSION_ID >= 80500 && class_exists(\Pdo\Mysql::class)) {
            $configSource = file_get_contents(config_path('database.php'));
            $this->assertStringContainsString('\Pdo\Mysql::ATTR_SSL_CA', (string) $configSource);
        }
    }

    public function test_zq_01_05_installer_routes_registered_and_guarded_when_installed(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('LaravelWizardInstaller::install.index'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('LaravelWizardInstaller::install.database'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('LaravelWizardInstaller::install.migrations'));

        $response = $this->get('/install');
        if (file_exists(storage_path('installed'))) {
            $response->assertStatus(404);
        } else {
            $response->assertStatus(200);
        }
    }

    public function test_zq_01_06_expected_artisan_commands_and_scheduler_registered(): void
    {
        $commands = array_keys(Artisan::all());
        foreach ([
            'subscriptionBill:cron',
            'tokens:prune-expired',
            'attendance:purge-raw-geo',
            'library:refresh',
            'migrate:school',
            'migrate:school:rollback',
            'quality:provision-test-fixtures',
        ] as $expectedCommand) {
            $this->assertContains($expectedCommand, $commands, "Missing Artisan command: {$expectedCommand}");
        }

        $schedule = app(Schedule::class);
        $scheduledCommands = array_map(
            static fn ($event) => (string) $event->command,
            $schedule->events()
        );
        $joined = implode("\n", $scheduledCommands);

        $this->assertStringContainsString('subscriptionBill:cron', $joined);
        $this->assertStringContainsString('tokens:prune-expired', $joined);
        $this->assertStringContainsString('attendance:purge-raw-geo', $joined);
        $this->assertStringContainsString('library:refresh', $joined);
    }
}
