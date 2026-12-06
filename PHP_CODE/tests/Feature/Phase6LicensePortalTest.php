<?php

namespace Tests\Feature;

use App\Models\ControlPlane\PlatformModule;
use App\Models\PaymentConfiguration;
use App\Services\ControlPlane\LicenseManagerService;
use App\Services\FeaturesService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase6LicensePortalTest extends TestCase
{
    public function test_guest_is_redirected_to_license_portal_login(): void
    {
        $response = $this->get('/license-portal');
        $response->assertRedirect('/license-portal/login');
    }

    public function test_super_admin_can_login_to_license_portal_with_configured_credentials(): void
    {
        $response = $this->post('/license-portal/login', [
            'email' => env('SUPER_ADMIN_EMAIL', 'superadmin@test.local'),
            'password' => env('SUPER_ADMIN_PASSWORD', 'TestSuperAdmin!2026'),
        ]);

        $response->assertRedirect('/license-portal');
        $this->get('/license-portal')->assertStatus(200);
    }

    public function test_license_manager_toggling_module_controls_features_service(): void
    {
        $service = app(LicenseManagerService::class);
        $service->seedDefaultsIfEmpty();
        $service->bustCache(null);

        $this->assertTrue(FeaturesService::hasFeature('Library Management'));

        $mod = PlatformModule::where('feature_name', 'Library Management')->firstOrFail();
        $mod->update(['is_globally_enabled' => false]);
        $service->bustCache(null);

        $this->assertFalse(FeaturesService::hasFeature('Library Management'));

        // Restore
        $mod->update(['is_globally_enabled' => true]);
        $service->bustCache(null);
        $this->assertTrue(FeaturesService::hasFeature('Library Management'));
    }

    public function test_razorpay_gateway_is_configured_with_synthetic_or_env_key(): void
    {
        DB::setDefaultConnection('mysql');
        $rzp = PaymentConfiguration::on('mysql')
            ->whereNull('school_id')
            ->where('payment_method', 'Razorpay')
            ->first();

        $this->assertNotNull($rzp);
        $this->assertSame(1, (int) $rzp->status);
        $this->assertSame(env('RAZORPAY_API_KEY', 'rzp_test_synthetic_000001'), $rzp->api_key);
        $this->assertNotEmpty($rzp->secret_key);
        $this->assertNotEmpty($rzp->webhook_secret_key);
    }
}
