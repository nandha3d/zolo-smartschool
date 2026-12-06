<?php

namespace App\Services\ControlPlane;

use App\Models\ControlPlane\BankTransferRequest;
use App\Models\ControlPlane\BillingPlan;
use App\Models\ControlPlane\TenantSubscription;
use App\Models\PaymentConfiguration;
use App\Models\School;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Razorpay\Api\Api;

class RazorpayPlanService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly GstInvoiceService $gstInvoices
    ) {}

    public function getRazorpayClient(): ?Api
    {
        $cfg = PaymentConfiguration::on('mysql')
            ->whereNull('school_id')
            ->where('payment_method', 'Razorpay')
            ->where('status', 1)
            ->first();

        if (!$cfg || empty($cfg->api_key) || empty($cfg->secret_key)) {
            return null;
        }

        return new Api($cfg->api_key, $cfg->secret_key);
    }

    public function syncPlanToRazorpay(BillingPlan $plan): BillingPlan
    {
        if ($plan->razorpay_plan_id) {
            return $plan;
        }

        $api = $this->getRazorpayClient();
        if (!$api) {
            throw new \RuntimeException('Razorpay credentials are not configured in PaymentConfiguration.');
        }

        [$rzpPeriod, $rzpInterval] = match ($plan->period) {
            'monthly' => ['monthly', max(1, (int) $plan->interval_count)],
            'quarterly' => ['monthly', 3],
            'half_yearly' => ['monthly', 6],
            'yearly' => ['yearly', max(1, (int) $plan->interval_count)],
            default => ['daily', max(7, (int) ($plan->custom_days ?? 30))],
        };

        $gstMultiplier = 1 + ($plan->gst_rate_bps / 10000);
        $taxInclusivePaise = max(100, (int) round($plan->base_amount_paise * $gstMultiplier));

        $rzpPlan = $api->plan->create([
            'period' => $rzpPeriod,
            'interval' => $rzpInterval,
            'item' => [
                'name' => $plan->name . " ({$plan->code})",
                'amount' => $taxInclusivePaise,
                'currency' => $plan->currency ?: 'INR',
                'description' => "Zolo SmartSchool {$plan->billing_model} plan (SAC {$plan->sac_code})",
            ],
            'notes' => [
                'billing_plan_id' => $plan->id,
                'code' => $plan->code,
            ],
        ]);

        $plan->update(['razorpay_plan_id' => $rzpPlan->id]);
        $this->audit->record('billing_plan.synced_razorpay', null, BillingPlan::class, $plan->id, null, [
            'razorpay_plan_id' => $rzpPlan->id,
        ]);

        return $plan->fresh();
    }

    public function createSubscriptionForSchool(School $school, BillingPlan $plan, int $totalCount = 12): TenantSubscription
    {
        if (!$plan->razorpay_plan_id) {
            $plan = $this->syncPlanToRazorpay($plan);
        }

        $api = $this->getRazorpayClient();
        if (!$api) {
            throw new \RuntimeException('Razorpay credentials are not configured.');
        }

        $customer = $api->customer->create([
            'name' => $school->name,
            'email' => $school->support_email ?: ($school->user?->email ?? "billing+{$school->id}@zoloschools.in"),
            'contact' => $school->support_phone ?: ($school->user?->mobile ?? ''),
            'fail_existing' => 0,
            'notes' => ['school_id' => $school->id, 'school_code' => $school->code],
        ]);

        $rzpSub = $api->subscription->create([
            'plan_id' => $plan->razorpay_plan_id,
            'customer_id' => $customer->id,
            'customer_notify' => 1,
            'total_count' => $totalCount,
            'notes' => [
                'school_id' => $school->id,
                'billing_plan_id' => $plan->id,
            ],
        ]);

        $sub = TenantSubscription::create([
            'school_id' => $school->id,
            'billing_plan_id' => $plan->id,
            'razorpay_customer_id' => $customer->id,
            'razorpay_subscription_id' => $rzpSub->id,
            'payment_mode' => 'razorpay_subscription',
            'status' => 'created',
            'metadata_json' => ['short_url' => $rzpSub->short_url ?? null],
        ]);

        $this->audit->record('tenant_subscription.created', $school->id, TenantSubscription::class, $sub->id, null, [
            'razorpay_subscription_id' => $rzpSub->id,
            'plan_code' => $plan->code,
        ]);

        return $sub;
    }

    public function approveBankTransfer(BankTransferRequest $request, int $reviewerId, string $buyerStateCode = '33'): TenantSubscription
    {
        return DB::connection('mysql')->transaction(function () use ($request, $reviewerId, $buyerStateCode) {
            $locked = BankTransferRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw new \RuntimeException('Bank transfer request has already been processed.');
            }

            $plan = BillingPlan::findOrFail($locked->billing_plan_id);
            $days = match ($plan->period) {
                'monthly' => 30 * max(1, $plan->interval_count),
                'quarterly' => 90,
                'half_yearly' => 180,
                'yearly' => 365 * max(1, $plan->interval_count),
                default => max(1, (int) ($plan->custom_days ?? 30)),
            };

            $start = Carbon::now();
            $end = $start->copy()->addDays($days);

            $sub = TenantSubscription::create([
                'school_id' => $locked->school_id,
                'billing_plan_id' => $plan->id,
                'payment_mode' => 'bank_transfer_utr',
                'status' => 'active',
                'current_start' => $start,
                'current_end' => $end,
                'grace_until' => $end->copy()->addDays($plan->grace_days),
                'metadata_json' => ['utr_number' => $locked->utr_number, 'bank_name' => $locked->bank_name],
            ]);

            $locked->update([
                'tenant_subscription_id' => $sub->id,
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            $subtotalPaise = (int) round($locked->amount_paise / (1 + ($plan->gst_rate_bps / 10000)));
            $this->gstInvoices->issueInvoice([
                'school_id' => $locked->school_id,
                'tenant_subscription_id' => $sub->id,
                'buyer_state_code' => $buyerStateCode,
                'sac_code' => $plan->sac_code,
                'subtotal_paise' => $subtotalPaise,
                'gst_rate_bps' => $plan->gst_rate_bps,
            ]);

            $this->audit->record('bank_transfer.approved', $locked->school_id, BankTransferRequest::class, $locked->id, ['status' => 'pending'], [
                'status' => 'approved',
                'utr_number' => $locked->utr_number,
                'subscription_id' => $sub->id,
            ]);

            return $sub;
        });
    }
}
