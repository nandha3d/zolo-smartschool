<?php

namespace Tests\Feature;

use App\Models\ControlPlane\BillingPlan;
use App\Models\ControlPlane\TenantFeatureOverride;
use App\Models\ControlPlane\TenantSubscription;
use App\Models\ControlPlane\WebhookEvent;
use App\Services\ControlPlane\EntitlementService;
use App\Services\ControlPlane\GstInvoiceService;
use App\Services\ControlPlane\WebhookEventService;
use Tests\TestCase;

class Phase2ControlPlaneTest extends TestCase
{
    public function test_gst_split_calculates_intra_state_and_inter_state_in_paise(): void
    {
        $gst = app(GstInvoiceService::class);

        $intra = $gst->calculateGstSplit(100000, '33', '33', 1800);
        $this->assertSame(9000, $intra['cgst_paise']);
        $this->assertSame(9000, $intra['sgst_paise']);
        $this->assertSame(0, $intra['igst_paise']);
        $this->assertSame(118000, $intra['total_paise']);

        $inter = $gst->calculateGstSplit(100000, '33', '29', 1800);
        $this->assertSame(0, $inter['cgst_paise']);
        $this->assertSame(0, $inter['sgst_paise']);
        $this->assertSame(18000, $inter['igst_paise']);
        $this->assertSame(118000, $inter['total_paise']);
    }

    public function test_webhook_event_deduplicates_duplicate_external_id(): void
    {
        $service = app(WebhookEventService::class);
        $eventId = 'evt_test_' . uniqid('', true);

        $first = $service->recordInbound('razorpay_saas', $eventId, 'subscription.charged', true, [], ['event' => 'subscription.charged']);
        $this->assertSame('received', $first->status);

        $second = $service->recordInbound('razorpay_saas', $eventId, 'subscription.charged', true, [], ['event' => 'subscription.charged']);
        $this->assertSame('ignored_duplicate', $second->status);

        WebhookEvent::where('id', $first->id)->delete();
    }

    public function test_entitlement_resolver_applies_plan_and_overrides(): void
    {
        $plan = BillingPlan::create([
            'code' => 'TEST-PRO-' . uniqid(),
            'name' => 'Test Pro Plan',
            'billing_model' => 'prepaid_recurring',
            'period' => 'yearly',
            'interval_count' => 1,
            'base_amount_paise' => 1200000,
            'max_students' => 1000,
            'max_staff' => 100,
            'features_json' => ['Timetable', 'Attendance'],
        ]);

        $schoolId = 999999;
        $sub = TenantSubscription::create([
            'school_id' => $schoolId,
            'billing_plan_id' => $plan->id,
            'payment_mode' => 'bank_transfer_utr',
            'status' => 'active',
            'current_start' => now(),
            'current_end' => now()->addYear(),
            'grace_until' => now()->addYear()->addDays(7),
        ]);

        $override = TenantFeatureOverride::create([
            'school_id' => $schoolId,
            'feature_key' => 'Library',
            'effect' => 'grant',
            'reason' => '30-day complimentary trial',
            'granted_by' => 1,
        ]);

        $entitlements = app(EntitlementService::class);
        $entitlements->invalidateSchoolCache($schoolId);

        $this->assertTrue($entitlements->hasFeature($schoolId, 'Timetable'));
        $this->assertTrue($entitlements->hasFeature($schoolId, 'Library'));
        $this->assertFalse($entitlements->hasFeature($schoolId, 'Hostel'));

        $override->delete();
        $sub->delete();
        $plan->forceDelete();
        $entitlements->invalidateSchoolCache($schoolId);
    }

    public function test_developer_portal_requires_authenticated_operator(): void
    {
        $response = $this->get('/developer');
        $this->assertTrue(in_array($response->getStatusCode(), [302, 401, 403], true));
    }
}
