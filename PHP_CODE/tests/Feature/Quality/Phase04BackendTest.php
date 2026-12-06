<?php

namespace Tests\Feature\Quality;

use App\Jobs\SetupSchoolDatabase;
use App\Models\ControlPlane\BillingPlan;
use App\Models\ControlPlane\TenantFeatureOverride;
use App\Models\ControlPlane\TenantSubscription;
use App\Models\PaymentConfiguration;
use App\Models\School;
use App\Services\ControlPlane\EntitlementService;
use App\Services\ControlPlane\GstInvoiceService;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class Phase04BackendTest extends TestCase
{
    public function test_zq_04_02_08_gst_split_odd_paise_rounding_and_invoice_sequencing(): void
    {
        $gst = app(GstInvoiceService::class);

        // 105 paise @ 1800 bps (18%) -> round(18.9) = 19 paise -> intdiv(19,2)=9 CGST, 10 SGST, total 124
        $oddIntra = $gst->calculateGstSplit(105, '33', '33', 1800);
        $this->assertSame(105, $oddIntra['subtotal_paise']);
        $this->assertSame(9, $oddIntra['cgst_paise']);
        $this->assertSame(10, $oddIntra['sgst_paise']);
        $this->assertSame(0, $oddIntra['igst_paise']);
        $this->assertSame(124, $oddIntra['total_paise']);

        $oddInter = $gst->calculateGstSplit(105, '33', '27', 1800);
        $this->assertSame(0, $oddInter['cgst_paise']);
        $this->assertSame(0, $oddInter['sgst_paise']);
        $this->assertSame(19, $oddInter['igst_paise']);
        $this->assertSame(124, $oddInter['total_paise']);

        $school = School::on('mysql')->firstOrFail();

        DB::connection('mysql')->beginTransaction();
        try {
            $inv = $gst->issueInvoice([
                'school_id' => $school->id,
                'subtotal_paise' => 100000,
                'seller_gstin' => '33AAACZ0000A1Z5',
                'buyer_state_code' => '33',
                'issued_at' => '2026-06-15',
            ]);

            $this->assertStringStartsWith('ZOLO/2026-27/', $inv->invoice_number);
            $this->assertSame(118000, (int) $inv->total_paise);

            $csv = $gst->exportGstr1Csv(Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30'));
            $this->assertStringContainsString($inv->invoice_number, $csv);
            $this->assertStringContainsString('1180.00', $csv);
        } finally {
            DB::connection('mysql')->rollBack();
        }
    }

    public function test_zq_04_02_entitlement_revoke_and_expired_override_rules(): void
    {
        $plan = BillingPlan::create([
            'code' => 'ZQ04-PLAN-' . uniqid(),
            'name' => 'ZQ04 Plan',
            'billing_model' => 'prepaid_recurring',
            'period' => 'monthly',
            'interval_count' => 1,
            'base_amount_paise' => 50000,
            'max_students' => 300,
            'max_staff' => 30,
            'features_json' => ['Timetable', 'Library'],
        ]);

        $schoolId = 999998;
        $sub = TenantSubscription::create([
            'school_id' => $schoolId,
            'billing_plan_id' => $plan->id,
            'payment_mode' => 'razorpay_autopay',
            'status' => 'active',
            'current_start' => now(),
            'current_end' => now()->addMonth(),
            'grace_until' => now()->addMonth()->addDays(5),
        ]);

        $revoke = TenantFeatureOverride::create([
            'school_id' => $schoolId,
            'feature_key' => 'Library',
            'effect' => 'revoke',
            'reason' => 'Suspend library module',
            'granted_by' => 1,
        ]);

        $expiredGrant = TenantFeatureOverride::create([
            'school_id' => $schoolId,
            'feature_key' => 'Hostel',
            'effect' => 'grant',
            'reason' => 'Expired trial',
            'expires_at' => now()->subDay(),
            'granted_by' => 1,
        ]);

        $entitlements = app(EntitlementService::class);
        $entitlements->invalidateSchoolCache($schoolId);

        $this->assertTrue($entitlements->hasFeature($schoolId, 'Timetable'));
        $this->assertFalse($entitlements->hasFeature($schoolId, 'Library'));
        $this->assertFalse($entitlements->hasFeature($schoolId, 'Hostel'));

        $expiredGrant->delete();
        $revoke->delete();
        $sub->delete();
        $plan->forceDelete();
        $entitlements->invalidateSchoolCache($schoolId);
    }

    public function test_zq_04_03_transaction_rollback_prevents_partial_writes(): void
    {
        $code = 'ROLLBACK-' . uniqid();

        try {
            DB::connection('mysql')->transaction(function () use ($code) {
                BillingPlan::create([
                    'code' => $code,
                    'name' => 'Rollback Test Plan',
                    'billing_model' => 'prepaid_recurring',
                    'period' => 'monthly',
                    'interval_count' => 1,
                    'base_amount_paise' => 1000,
                    'max_students' => 10,
                    'max_staff' => 5,
                    'features_json' => [],
                ]);

                throw new \RuntimeException('Simulated mid-transaction failure');
            });
            $this->fail('Expected exception was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated mid-transaction failure', $e->getMessage());
        }

        $this->assertDatabaseMissing('billing_plans', ['code' => $code], 'mysql');
    }

    public function test_zq_04_04_setup_school_database_job_uses_isolated_provisioning_queue_and_unique_lock(): void
    {
        Queue::fake();

        $job = new SetupSchoolDatabase(42, 1, 'TEST');
        $this->assertInstanceOf(ShouldQueue::class, $job);
        $this->assertInstanceOf(ShouldBeUnique::class, $job);
        $this->assertSame('42', $job->uniqueId());
        $this->assertSame('provisioning', $job->queue);

        SetupSchoolDatabase::dispatch(42, 1, 'TEST');
        Queue::assertPushedOn('provisioning', SetupSchoolDatabase::class);
    }

    public function test_zq_04_05_middleware_priority_switches_tenant_before_sanctum_auth(): void
    {
        $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
        $ref = new \ReflectionClass($kernel);
        $prop = $ref->getProperty('middlewarePriority');
        $prop->setAccessible(true);
        $priority = $prop->getValue($kernel);

        $demoIdx = array_search(\App\Http\Middleware\DemoMiddleware::class, $priority, true);
        $apiSwitchIdx = array_search(\App\Http\Middleware\APISwitchDatabase::class, $priority, true);
        $webSwitchIdx = array_search(\App\Http\Middleware\SwitchDatabase::class, $priority, true);
        $authIdx = array_search(AuthenticatesRequests::class, $priority, true);

        $this->assertNotFalse($demoIdx);
        $this->assertNotFalse($apiSwitchIdx);
        $this->assertNotFalse($webSwitchIdx);
        $this->assertNotFalse($authIdx);
        $this->assertLessThan($apiSwitchIdx, $demoIdx);
        $this->assertLessThan($authIdx, $apiSwitchIdx);
        $this->assertLessThan($authIdx, $webSwitchIdx);
    }

    public function test_zq_04_08_payment_configuration_secrets_are_encrypted_at_rest(): void
    {
        $model = PaymentConfiguration::on('mysql')
            ->whereNull('school_id')
            ->where('payment_method', 'Razorpay')
            ->firstOrFail();

        $raw = DB::connection('mysql')
            ->table('payment_configurations')
            ->where('id', $model->id)
            ->first();

        $this->assertNotSame($model->secret_key, $raw->secret_key);
        $this->assertNotSame($model->webhook_secret_key, $raw->webhook_secret_key);
    }
}
