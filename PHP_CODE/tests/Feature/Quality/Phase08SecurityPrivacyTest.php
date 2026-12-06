<?php

namespace Tests\Feature\Quality;

use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class Phase08SecurityPrivacyTest extends TestCase
{
    protected function tearDown(): void
    {
        DB::setDefaultConnection('mysql');
        parent::tearDown();
    }

    public function test_zq_08_01_login_page_hides_demo_credentials_when_demo_mode_disabled(): void
    {
        Config::set('app.demo_mode', false);

        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertDontSee('Zolo!Schools2026x', false);
        $response->assertDontSee('Demo@12345', false);
        $response->assertDontSee('switchDemoRole', false);
    }

    public function test_zq_08_01_school_model_hides_internal_database_name(): void
    {
        $school = School::on('mysql')->firstOrFail();
        $array = $school->toArray();

        $this->assertArrayNotHasKey('database_name', $array);
    }

    public function test_zq_08_02_auth_throttling_and_2fa_fail_closed(): void
    {
        $this->assertNotNull(RateLimiter::limiter('auth-login'));

        $response = $this->post('/2fa-code', ['two_factor_secret' => '000000']);
        $response->assertRedirect('/login');

        $badLogin = $this->post('/login', [
            'email' => 'nonexistent@test.local',
            'password' => 'WrongPass123!',
        ]);
        $this->assertGuest();
        $this->assertTrue(in_array($badLogin->getStatusCode(), [302, 422], true));
    }

    public function test_zq_08_03_portals_and_admin_routes_deny_guests_and_non_super_admins(): void
    {
        foreach (['/developer', '/license-portal'] as $protectedPath) {
            $guestResp = $this->get($protectedPath);
            $this->assertTrue(
                in_array($guestResp->getStatusCode(), [302, 401, 403], true),
                "Guest should be denied on {$protectedPath}, got {$guestResp->getStatusCode()}"
            );
        }

        // CheckRole middleware intercepts guests with the login view rather than exposing /schools data
        $schoolsGuest = $this->get('/schools');
        $schoolsGuest->assertSee('frmLogin', false);
        $schoolsGuest->assertDontSee('Zolo Test School A', false);

        // Authenticate a non-Super-Admin tenant teacher and verify denial on central portals
        $dbA = (string) env('TEST_TENANT_DATABASE', 'zolo_test_school_a');
        Config::set('database.connections.school.database', $dbA);
        DB::purge('school');
        DB::connection('school')->reconnect();
        DB::setDefaultConnection('school');

        $teacher = User::on('school')->where('email', 'teacher1@testa001.local')->firstOrFail();
        $this->actingAs($teacher);

        foreach (['/developer', '/license-portal'] as $centralPortal) {
            $resp = $this->get($centralPortal);
            $this->assertTrue(
                in_array($resp->getStatusCode(), [302, 401, 403], true),
                "Tenant teacher should be denied on {$centralPortal}, got {$resp->getStatusCode()}"
            );
        }
    }

    public function test_zq_08_04_web_middleware_enforces_csrf_verification(): void
    {
        $router = app('router');
        $webGroup = $router->getMiddlewareGroups()['web'] ?? [];
        $joined = implode(',', array_map('strval', $webGroup));

        $this->assertStringContainsString('VerifyCsrfToken', $joined);

        $loginHtml = $this->get('/login')->getContent();
        $this->assertStringContainsString('name="_token"', (string) $loginHtml);
    }

    public function test_zq_08_05_raw_geofence_retention_purge_command_runs_cleanly(): void
    {
        $exit = Artisan::call('attendance:purge-raw-geo', ['--days' => 90]);
        $this->assertSame(0, $exit);
    }

    public function test_zq_08_06_payment_webhooks_reject_missing_and_invalid_signatures(): void
    {
        $this->postJson('/api/subscription/webhook/razorpay', ['event' => 'payment.captured'])
            ->assertStatus(400);

        $this->postJson('/api/subscription/webhook/razorpay', ['event' => 'payment.captured'], [
            'X-Razorpay-Signature' => 'invalid_signature_hmac',
        ])->assertStatus(400);

        $stripeMissing = $this->postJson('/api/subscription/webhook/stripe', ['type' => 'invoice.paid']);
        $this->assertTrue(in_array($stripeMissing->getStatusCode(), [400, 403, 500], true));
        $this->assertNotSame(200, $stripeMissing->getStatusCode());
    }
}
