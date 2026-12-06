<?php

namespace Tests\Feature\Quality;

use App\Models\School;
use App\Models\Subject;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class Phase07DatabaseTenancyTest extends TestCase
{
    protected function tearDown(): void
    {
        DB::setDefaultConnection('mysql');
        parent::tearDown();
    }

    private function switchToTenant(string $dbName): void
    {
        Config::set('database.connections.school.database', $dbName);
        DB::purge('school');
        DB::connection('school')->reconnect();
        DB::setDefaultConnection('school');
    }

    private function loginTeacherInSubprocess(string $schoolCode, string $email): string
    {
        $payload = json_encode([
            'school_code' => $schoolCode,
            'email' => $email,
            'password' => 'TestPass!2026',
        ], JSON_THROW_ON_ERROR);

        $script = <<<'PHP'
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$in = json_decode(file_get_contents('php://stdin'), true);
$request = Illuminate\Http\Request::create('/api/teacher/login', 'POST', $in, [], [], ['HTTP_ACCEPT' => 'application/json']);
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
PHP;

        $process = new Process([PHP_BINARY, '-r', $script], base_path());
        $process->setInput($payload);
        $process->setTimeout(20);
        $process->run();

        $decoded = json_decode(trim($process->getOutput()), true);
        $this->assertIsArray($decoded, 'Expected JSON login response: ' . $process->getOutput());
        $this->assertFalse($decoded['error'] ?? true);

        return (string) ($decoded['token'] ?? '');
    }

    public function test_zq_07_01_02_central_and_both_tenant_schemas_isolated(): void
    {
        $centralDb = DB::connection('mysql')->getDatabaseName();
        $this->assertStringStartsWith('zolo_test', (string) $centralDb);
        $this->assertTrue(Schema::connection('mysql')->hasTable('schools'));
        $this->assertTrue(Schema::connection('mysql')->hasTable('payment_configurations'));

        $dbA = (string) env('TEST_TENANT_DATABASE', 'zolo_test_school_a');
        $dbB = (string) env('TEST_TENANT_DATABASE_B', 'zolo_test_school_b');

        foreach ([$dbA, $dbB] as $db) {
            $this->switchToTenant($db);
            $this->assertSame($db, DB::connection('school')->getDatabaseName());
            foreach (['users', 'students', 'staffs', 'timetables', 'personal_access_tokens', 'school_settings', 'admission_cycles'] as $table) {
                $this->assertTrue(Schema::connection('school')->hasTable($table), "Missing table {$table} in {$db}");
            }
        }
    }

    #[Group('tenant-mutating')]
    public function test_zq_07_03_migrate_school_idempotent_across_tenants(): void
    {
        $exit = Artisan::call('migrate:school', ['--force' => true]);
        $this->assertSame(0, $exit);
    }

    #[Group('tenant-mutating')]
    public function test_zq_07_05_cross_tenant_record_and_bearer_token_isolation(): void
    {
        $dbA = (string) env('TEST_TENANT_DATABASE', 'zolo_test_school_a');
        $dbB = (string) env('TEST_TENANT_DATABASE_B', 'zolo_test_school_b');
        $schoolA = School::on('mysql')->where('database_name', $dbA)->firstOrFail();

        $uniqueSubjectName = 'TenantIsoSubj_' . uniqid();
        $this->switchToTenant($dbA);
        $mediumId = DB::connection('school')->table('mediums')->value('id');
        $createdId = DB::connection('school')->table('subjects')->insertGetId([
            'name' => $uniqueSubjectName,
            'code' => 'ISO01',
            'bg_color' => '#22577A',
            'medium_id' => $mediumId,
            'type' => 'Compulsory',
            'school_id' => $schoolA->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            // School B must NOT see School A's subject
            $this->switchToTenant($dbB);
            $existsInB = DB::connection('school')->table('subjects')->where('name', $uniqueSubjectName)->exists();
            $this->assertFalse($existsInB, 'Cross-tenant subject leakage detected in School B.');
        } finally {
            $this->switchToTenant($dbA);
            DB::connection('school')->table('subjects')->where('id', $createdId)->delete();
            DB::setDefaultConnection('mysql');
        }

        // Token issued for School A (TESTA001) must be rejected when sent with School B header (TESTB001)
        $tokenA = $this->loginTeacherInSubprocess('TESTA001', 'teacher1@testa001.local');
        $this->assertNotEmpty($tokenA);

        $this->getJson('/api/staff/attendance/config', [
            'school-code' => 'TESTA001',
            'Authorization' => 'Bearer ' . $tokenA,
        ])->assertStatus(200);

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/staff/attendance/config', [
            'school-code' => 'TESTB001',
            'Authorization' => 'Bearer ' . $tokenA,
        ])->assertStatus(401);
    }

    #[Group('tenant-mutating')]
    public function test_zq_07_06_disposable_tenant_migrate_rollback_and_remigrate(): void
    {
        $tempDb = 'zolo_test_mig_verify';
        DB::connection('mysql')->statement("DROP DATABASE IF EXISTS `{$tempDb}`");
        DB::connection('mysql')->statement("CREATE DATABASE `{$tempDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        try {
            $this->switchToTenant($tempDb);
            $upExit = Artisan::call('migrate', [
                '--database' => 'school',
                '--path' => 'database/migrations/schools',
                '--force' => true,
            ]);
            $this->assertSame(0, $upExit);
            $this->assertTrue(Schema::connection('school')->hasTable('users'));
            $this->assertTrue(Schema::connection('school')->hasTable('timetables'));

            // Verify rollback step + re-migrate works cleanly
            $rollbackExit = Artisan::call('migrate:rollback', [
                '--database' => 'school',
                '--path' => 'database/migrations/schools',
                '--step' => 2,
                '--force' => true,
            ]);
            $this->assertSame(0, $rollbackExit);

            $remigrateExit = Artisan::call('migrate', [
                '--database' => 'school',
                '--path' => 'database/migrations/schools',
                '--force' => true,
            ]);
            $this->assertSame(0, $remigrateExit);
        } finally {
            DB::setDefaultConnection('mysql');
            DB::connection('mysql')->statement("DROP DATABASE IF EXISTS `{$tempDb}`");
        }
    }
}
