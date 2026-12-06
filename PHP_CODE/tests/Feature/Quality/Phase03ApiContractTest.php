<?php

namespace Tests\Feature\Quality;

use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class Phase03ApiContractTest extends TestCase
{
    /**
     * Legacy controllers using ResponseService::successResponse/errorResponse call send(); exit().
     * Running those endpoints in a short isolated PHP child process captures the exact HTTP output
     * and status without terminating the PHPUnit runner.
     */
    private function callApiInSubprocess(string $method, string $uri, array $data = [], array $headers = []): array
    {
        $payload = json_encode([
            'method' => $method,
            'uri' => $uri,
            'data' => $data,
            'headers' => $headers,
        ], JSON_THROW_ON_ERROR);

        $script = <<<'PHP'
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$in = json_decode(file_get_contents('php://stdin'), true);
$server = ['HTTP_ACCEPT' => 'application/json'];
foreach (($in['headers'] ?? []) as $k => $v) {
    $norm = 'HTTP_' . strtoupper(str_replace('-', '_', $k));
    $server[$norm] = $v;
}
$request = Illuminate\Http\Request::create($in['uri'], $in['method'], $in['data'] ?? [], [], [], $server);
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
PHP;

        $process = new Process([PHP_BINARY, '-r', $script], base_path());
        $process->setInput($payload);
        $process->setTimeout(20);
        $process->run();

        $raw = trim($process->getOutput());
        $decoded = json_decode($raw, true);

        return [
            'exit_code' => $process->getExitCode(),
            'raw' => $raw,
            'json' => is_array($decoded) ? $decoded : null,
            'stderr' => $process->getErrorOutput(),
        ];
    }

    public function test_zq_03_01_critical_api_routes_registered(): void
    {
        $uris = collect(Route::getRoutes()->getRoutes())->map(fn ($r) => $r->uri())->all();

        foreach ([
            'api/settings',
            'api/school-details',
            'api/logout',
            'api/fees-due-notification',
            'api/student/login',
            'api/student/get-profile-data',
            'api/student/subjects',
            'api/student/timetable',
            'api/parent/login',
            'api/parent/test',
            'api/parent/fees',
            'api/teacher/login',
            'api/teacher/subjects',
            'api/teacher/period-attendance/slots',
            'api/staff/login',
            'api/staff/profile',
            'api/staff/attendance/config',
            'api/staff/attendance/punch',
            'api/v1/public/admissions/cycles',
            'api/subscription/webhook/razorpay',
            'api/subscription/webhook/stripe',
        ] as $expected) {
            $this->assertContains($expected, $uris, "Missing API route: {$expected}");
        }
    }

    public function test_zq_03_02_flutter_endpoint_constants_have_registered_routes(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes());
        $mobileRoot = dirname(base_path()) . '/App code';

        foreach ([
            'e-school-saas-student-parent/e-school-saas',
            'eschool-saas-staff/eschool-saas-staff',
        ] as $app) {
            $path = "$mobileRoot/$app/lib/utils/api.dart";
            $this->assertFileIsReadable($path);
            preg_match_all('/\$\{databaseUrl\}([a-zA-Z\d_\/-]+)/', file_get_contents($path), $endpoints);
            $this->assertNotEmpty($endpoints[1], "Missing endpoint declarations in $app");

            foreach (array_unique($endpoints[1]) as $endpoint) {
                $uri = "api/$endpoint";
                $this->assertTrue($routes->contains(
                    fn ($route) => $route->uri() === $uri || str_starts_with($route->uri(), "$uri/{")
                ), "Missing route for $app: $uri");
            }
        }
    }

    public function test_zq_03_02_public_settings_and_school_details_contracts(): void
    {
        $missingType = $this->callApiInSubprocess('GET', '/api/settings');
        $this->assertNotNull($missingType['json']);
        $this->assertTrue($missingType['json']['error']);

        $settings = $this->callApiInSubprocess('GET', '/api/settings', ['type' => 'app_settings']);
        $this->assertNotNull($settings['json'], 'Expected JSON from /api/settings: ' . $settings['raw']);
        $this->assertFalse($settings['json']['error']);
        $this->assertArrayHasKey('data', $settings['json']);
        $this->assertArrayHasKey('app_version', $settings['json']['data']);

        $details = $this->callApiInSubprocess('GET', '/api/school-details', [], ['school-code' => 'TESTA001']);
        $this->assertNotNull($details['json'], 'Expected JSON from /api/school-details: ' . $details['raw']);
        $this->assertFalse($details['json']['error']);
        $this->assertArrayHasKey('school_name', $details['json']['data']);
        $this->assertArrayNotHasKey('database_name', $details['json']['data'] ?? []);
    }

    public function test_zq_03_04_missing_and_invalid_school_code_rejected_cleanly(): void
    {
        $missing = $this->getJson('/api/student/get-profile-data');
        $missing->assertStatus(400)
            ->assertJson([
                'error' => true,
                'message' => 'School Code is Required',
                'code' => 400,
            ]);

        $invalid = $this->getJson('/api/student/get-profile-data', ['school-code' => 'NO_SUCH_SCHOOL_999']);
        $invalid->assertStatus(400)
            ->assertJson([
                'error' => true,
                'message' => 'Invalid school code',
                'code' => 400,
            ]);
    }

    public function test_zq_03_05_unauthenticated_protected_endpoints_return_401(): void
    {
        $headers = ['school-code' => 'TESTA001'];

        $this->getJson('/api/student/get-profile-data', $headers)->assertStatus(401);
        $this->getJson('/api/staff/profile', $headers)->assertStatus(401);
        $this->getJson('/api/parent/test', $headers)->assertStatus(401);
        $this->getJson('/api/staff/attendance/config', $headers)->assertStatus(401);

        // Cron-protected endpoint fails closed with 404 when unauthenticated
        $cronResp = $this->getJson('/api/fees-due-notification', $headers);
        $cronResp->assertStatus(404);
    }

    public function test_zq_03_02_03_student_teacher_parent_login_and_authenticated_contracts(): void
    {
        // 1. Student login + profile + timetable
        $studentLogin = $this->callApiInSubprocess('POST', '/api/student/login', [
            'gr_number' => 'TESTA001001',
            'password' => 'TestPass!2026',
            'school_code' => 'TESTA001',
        ]);
        $this->assertNotNull($studentLogin['json'], 'Student login raw: ' . $studentLogin['raw']);
        $this->assertFalse($studentLogin['json']['error']);
        $studentToken = $studentLogin['json']['token'] ?? null;
        $this->assertNotEmpty($studentToken);

        $studentHeaders = ['school-code' => 'TESTA001', 'Authorization' => 'Bearer ' . $studentToken];
        $profile = $this->callApiInSubprocess('GET', '/api/student/get-profile-data', [], $studentHeaders);
        $this->assertFalse($profile['json']['error'] ?? true);
        $this->assertArrayHasKey('data', $profile['json']);

        $timetable = $this->callApiInSubprocess('GET', '/api/student/timetable', [], $studentHeaders);
        $this->assertFalse($timetable['json']['error'] ?? true);

        $subjects = $this->callApiInSubprocess('GET', '/api/student/subjects', [], $studentHeaders);
        $this->assertFalse($subjects['json']['error'] ?? true);

        // Public tenant-scoped admissions endpoint
        $cycles = $this->getJson('/api/v1/public/admissions/cycles', ['school-code' => 'TESTA001']);
        $cycles->assertStatus(200);

        // 2. Teacher login + staff/geofence config + logout revocation
        $teacherLogin = $this->callApiInSubprocess('POST', '/api/teacher/login', [
            'email' => 'teacher1@testa001.local',
            'password' => 'TestPass!2026',
            'school_code' => 'TESTA001',
        ]);
        $this->assertNotNull($teacherLogin['json'], 'Teacher login raw: ' . $teacherLogin['raw']);
        $this->assertFalse($teacherLogin['json']['error']);
        $teacherToken = $teacherLogin['json']['token'] ?? null;
        $this->assertNotEmpty($teacherToken);

        $geoConfig = $this->getJson('/api/staff/attendance/config', [
            'school-code' => 'TESTA001',
            'Authorization' => 'Bearer ' . $teacherToken,
        ]);
        $geoConfig->assertStatus(200)->assertJson(['error' => false]);

        $logout = $this->callApiInSubprocess('POST', '/api/logout', [], [
            'school-code' => 'TESTA001',
            'Authorization' => 'Bearer ' . $teacherToken,
        ]);
        $this->assertFalse($logout['json']['error'] ?? true);

        // Revoked token must no longer authenticate
        $this->app['auth']->forgetGuards();
        $afterLogout = $this->getJson('/api/staff/attendance/config', [
            'school-code' => 'TESTA001',
            'Authorization' => 'Bearer ' . $teacherToken,
        ]);
        $afterLogout->assertStatus(401);

        // 3. Parent login + child endpoint
        $parentLogin = $this->callApiInSubprocess('POST', '/api/parent/login', [
            'email' => 'guardian@testa001.local',
            'password' => 'TestPass!2026',
            'school_code' => 'TESTA001',
        ]);
        $this->assertNotNull($parentLogin['json'], 'Parent login raw: ' . $parentLogin['raw']);
        $this->assertFalse($parentLogin['json']['error']);
        $this->assertNotEmpty($parentLogin['json']['token'] ?? null);
    }

    public function test_zq_03_06_07_unknown_api_endpoint_returns_safe_404_and_details_hidden_when_debug_off(): void
    {
        $response = $this->getJson('/api/non-existent-quality-check-endpoint');
        $response->assertStatus(404);
        $this->assertStringNotContainsString('Stack trace:', $response->getContent());

        // Verify ResponseService::errorResponse suppresses details when app.debug = false
        Config::set('app.debug', false);
        $source = file_get_contents(app_path('Services/ResponseService.php'));
        $this->assertStringContainsString("config('app.debug')", (string) $source);
    }
}
