<?php

namespace App\Services\ControlPlane;

use App\Models\ControlPlane\TenantSubscription;
use App\Models\ControlPlane\WebhookEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class WebhookEventService
{
    public function __construct(
        private readonly GstInvoiceService $gstInvoices,
        private readonly EntitlementService $entitlements
    ) {}

    public function recordInbound(
        string $gateway,
        string $externalEventId,
        string $eventType,
        bool $signatureValid,
        array $headers,
        array $payload,
        ?int $schoolId = null
    ): WebhookEvent {
        $existing = WebhookEvent::where('gateway', $gateway)
            ->where('external_event_id', $externalEventId)
            ->first();

        if ($existing) {
            $existing->update(['status' => 'ignored_duplicate']);
            return $existing;
        }

        return WebhookEvent::create([
            'gateway' => $gateway,
            'school_id' => $schoolId,
            'external_event_id' => $externalEventId,
            'event_type' => $eventType,
            'signature_valid' => $signatureValid,
            'headers_json' => $headers,
            'payload_json' => $payload,
            'status' => $signatureValid ? 'received' : 'failed',
            'last_error' => $signatureValid ? null : 'Invalid webhook signature',
        ]);
    }

    public function processRazorpaySubscriptionEvent(WebhookEvent $event): WebhookEvent
    {
        if (!$event->signature_valid) {
            return $event;
        }

        $started = microtime(true);
        $event->increment('attempts');
        $event->update(['status' => 'processing']);

        try {
            DB::connection('mysql')->transaction(function () use ($event) {
                $payload = $event->payload_json;
                $subEntity = $payload['payload']['subscription']['entity'] ?? [];
                $payEntity = $payload['payload']['payment']['entity'] ?? [];
                $rzpSubId = $subEntity['id'] ?? ($payEntity['subscription_id'] ?? null);

                if (!$rzpSubId) {
                    return;
                }

                $sub = TenantSubscription::with('plan')->where('razorpay_subscription_id', $rzpSubId)->lockForUpdate()->first();
                if (!$sub) {
                    return;
                }

                $event->update(['school_id' => $sub->school_id]);

                match ($event->event_type) {
                    'subscription.authenticated' => $sub->update(['status' => 'authenticated']),
                    'subscription.activated', 'subscription.charged', 'invoice.paid' => $this->activateOrRenew($sub, $subEntity, $payEntity),
                    'subscription.pending' => $sub->update(['status' => 'past_due']),
                    'subscription.halted' => $sub->update(['status' => 'halted']),
                    'subscription.paused' => $sub->update(['status' => 'paused']),
                    'subscription.cancelled' => $sub->update(['status' => 'cancelled', 'cancel_at_cycle_end' => true]),
                    'subscription.completed' => $sub->update(['status' => 'completed']),
                    default => null,
                };

                $this->entitlements->invalidateSchoolCache($sub->school_id);
            });

            $latencyMs = (int) round((microtime(true) - $started) * 1000);
            $event->update([
                'status' => 'processed',
                'latency_ms' => $latencyMs,
                'processed_at' => now(),
                'last_error' => null,
            ]);
        } catch (\Throwable $e) {
            $event->update([
                'status' => 'failed',
                'last_error' => substr($e->getMessage(), 0, 2000),
            ]);
        }

        return $event->fresh();
    }

    private function activateOrRenew(TenantSubscription $sub, array $subEntity, array $payEntity): void
    {
        $start = !empty($subEntity['current_start']) ? Carbon::createFromTimestamp($subEntity['current_start']) : now();
        $end = !empty($subEntity['current_end']) ? Carbon::createFromTimestamp($subEntity['current_end']) : $start->copy()->addDays(30);
        $graceDays = $sub->plan?->grace_days ?? 7;

        $sub->update([
            'status' => 'active',
            'current_start' => $start,
            'current_end' => $end,
            'grace_until' => $end->copy()->addDays($graceDays),
            'next_charge_at' => !empty($subEntity['charge_at']) ? Carbon::createFromTimestamp($subEntity['charge_at']) : $end,
        ]);

        if (!empty($payEntity['amount'])) {
            $paidPaise = (int) $payEntity['amount'];
            $rateBps = $sub->plan?->gst_rate_bps ?? 1800;
            $subtotalPaise = (int) round($paidPaise / (1 + ($rateBps / 10000)));
            $this->gstInvoices->issueInvoice([
                'school_id' => $sub->school_id,
                'tenant_subscription_id' => $sub->id,
                'sac_code' => $sub->plan?->sac_code ?? '998314',
                'subtotal_paise' => $subtotalPaise,
                'gst_rate_bps' => $rateBps,
            ]);
        }
    }
}
