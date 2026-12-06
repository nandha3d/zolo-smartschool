<?php

namespace Tests\Feature\Quality;

use App\Models\ControlPlane\WebhookEvent;
use App\Models\PaymentConfiguration;
use App\Services\ControlPlane\WebhookEventService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Phase09IntegrationsTest extends TestCase
{
    public function test_zq_09_02_razorpay_valid_hmac_signature_accepted_and_invalid_rejected(): void
    {
        DB::setDefaultConnection('mysql');
        $rzp = PaymentConfiguration::on('mysql')
            ->whereNull('school_id')
            ->where('payment_method', 'Razorpay')
            ->firstOrFail();

        $body = json_encode([
            'event' => 'ping.test',
            'payload' => ['synthetic' => true],
        ], JSON_THROW_ON_ERROR);

        // Invalid signature -> 400
        $this->call('POST', '/api/subscription/webhook/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => 'bad_hmac_signature',
        ], $body)->assertStatus(400);

        // Valid HMAC-SHA256 signature using configured webhook_secret_key -> passes signature gate
        $validSig = hash_hmac('sha256', $body, (string) $rzp->webhook_secret_key);
        $validResp = $this->call('POST', '/api/subscription/webhook/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $validSig,
        ], $body);

        $this->assertNotSame(400, $validResp->getStatusCode(), 'Valid HMAC should pass Razorpay signature verification.');
    }

    public function test_zq_09_02_stripe_webhook_fails_closed_with_400_without_500_crash(): void
    {
        $resp = $this->postJson('/api/subscription/webhook/stripe', ['type' => 'invoice.paid']);
        $resp->assertStatus(400);

        $invalidSig = $this->postJson('/api/subscription/webhook/stripe', ['type' => 'invoice.paid'], [
            'Stripe-Signature' => 't=123,v1=invalid',
        ]);
        $invalidSig->assertStatus(400);
    }

    public function test_zq_09_02_06_webhook_event_deduplication_prevents_replay(): void
    {
        $service = app(WebhookEventService::class);
        $extId = 'evt_zq09_' . uniqid('', true);

        $first = $service->recordInbound('razorpay_saas', $extId, 'invoice.paid', true, [], ['synthetic' => true]);
        $this->assertSame('received', $first->status);

        $replay = $service->recordInbound('razorpay_saas', $extId, 'invoice.paid', true, [], ['synthetic' => true]);
        $this->assertSame('ignored_duplicate', $replay->status);

        WebhookEvent::where('id', $first->id)->delete();
    }

    public function test_zq_09_03_07_mail_notification_and_http_fakes_isolated(): void
    {
        Mail::fake();
        Notification::fake();
        Http::fake([
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/test/messages/1'], 200),
        ]);

        $res = Http::post('https://fcm.googleapis.com/v1/projects/test/messages:send', [
            'message' => ['token' => 'synthetic-device-token'],
        ]);

        $this->assertTrue($res->successful());
        Mail::assertNothingSent();
        Notification::assertNothingSent();
    }
}
