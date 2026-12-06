<?php

namespace App\Http\Controllers\ControlPlane;

use App\Http\Controllers\Controller;
use App\Models\ControlPlane\BankTransferRequest;
use App\Models\ControlPlane\BillingPlan;
use App\Models\ControlPlane\CronHeartbeat;
use App\Models\ControlPlane\DeveloperApiKey;
use App\Models\ControlPlane\GstInvoice;
use App\Models\ControlPlane\LoginHistory;
use App\Models\ControlPlane\SaasAuditLog;
use App\Models\ControlPlane\SupportTicket;
use App\Models\ControlPlane\SupportTicketMessage;
use App\Models\ControlPlane\TenantFeatureOverride;
use App\Models\ControlPlane\TenantSubscription;
use App\Models\ControlPlane\WebhookEvent;
use App\Models\School;
use App\Services\ControlPlane\AuditLogService;
use App\Services\ControlPlane\EntitlementService;
use App\Services\ControlPlane\GstInvoiceService;
use App\Services\ControlPlane\RazorpayPlanService;
use App\Services\ControlPlane\TenantImpersonationService;
use App\Services\ControlPlane\WebhookEventService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeveloperPortalController extends Controller
{
    public function __construct(
        private readonly RazorpayPlanService $razorpayPlans,
        private readonly GstInvoiceService $gstInvoices,
        private readonly AuditLogService $audit,
        private readonly EntitlementService $entitlements,
        private readonly TenantImpersonationService $impersonation,
        private readonly WebhookEventService $webhooks
    ) {}

    private function ensureOperator(): void
    {
        if (!Auth::check() || !Auth::user()->hasRole('Super Admin')) {
            abort(403, 'Control Plane access requires Super Admin role.');
        }
        DB::setDefaultConnection('mysql');
    }

    public function index()
    {
        $this->ensureOperator();

        $activeSubs = TenantSubscription::with('plan', 'school')
            ->whereIn('status', ['active', 'authenticated', 'grace'])
            ->get();

        $mrrPaise = 0;
        foreach ($activeSubs as $sub) {
            if (!$sub->plan) {
                continue;
            }
            $base = (int) $sub->plan->base_amount_paise;
            $mrrPaise += match ($sub->plan->period) {
                'quarterly' => intdiv($base, 3),
                'half_yearly' => intdiv($base, 6),
                'yearly' => intdiv($base, 12),
                default => $base,
            };
        }

        $stats = [
            'mrr_inr' => $mrrPaise / 100,
            'arr_inr' => ($mrrPaise * 12) / 100,
            'active_subscriptions' => $activeSubs->count(),
            'past_due_count' => TenantSubscription::whereIn('status', ['past_due', 'halted'])->count(),
            'pending_utrs' => BankTransferRequest::where('status', 'pending')->count(),
            'failed_webhooks' => WebhookEvent::where('status', 'failed')->count(),
            'open_tickets' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
            'total_schools' => School::on('mysql')->count(),
        ];

        $plans = BillingPlan::orderByDesc('id')->get();
        $schools = School::on('mysql')->orderBy('name')->get(['id', 'name', 'code', 'status', 'installed', 'database_name']);
        $pendingUtrs = BankTransferRequest::with('school', 'plan')->where('status', 'pending')->latest('id')->get();
        $recentWebhooks = WebhookEvent::latest('id')->limit(25)->get();
        $recentAudits = SaasAuditLog::latest('id')->limit(25)->get();
        $invoices = GstInvoice::with('school')->latest('id')->limit(25)->get();
        $tickets = SupportTicket::with('school')->latest('id')->limit(25)->get();
        $heartbeats = CronHeartbeat::orderBy('command_name')->get();
        $apiKeys = DeveloperApiKey::whereNull('revoked_at')->latest('id')->get();

        return view('developer.index', compact(
            'stats', 'plans', 'schools', 'pendingUtrs', 'recentWebhooks',
            'recentAudits', 'invoices', 'tickets', 'heartbeats', 'apiKeys'
        ));
    }

    public function storePlan(Request $request)
    {
        $this->ensureOperator();

        $data = $request->validate([
            'code' => ['required', 'string', 'max:64', 'unique:mysql.billing_plans,code'],
            'name' => ['required', 'string', 'max:150'],
            'billing_model' => ['required', 'in:prepaid_recurring,prepaid_fixed,postpaid_metered'],
            'period' => ['required', 'in:monthly,quarterly,half_yearly,yearly,custom_days'],
            'interval_count' => ['nullable', 'integer', 'min:1'],
            'custom_days' => ['nullable', 'integer', 'min:1'],
            'base_amount_inr' => ['required', 'numeric', 'min:0'],
            'per_student_inr' => ['nullable', 'numeric', 'min:0'],
            'per_staff_inr' => ['nullable', 'numeric', 'min:0'],
            'max_students' => ['required', 'integer', 'min:1'],
            'max_staff' => ['required', 'integer', 'min:1'],
            'max_storage_mb' => ['nullable', 'integer', 'min:256'],
            'grace_days' => ['nullable', 'integer', 'min:0', 'max:60'],
            'features' => ['nullable', 'array'],
        ]);

        $plan = BillingPlan::create([
            'code' => strtoupper(trim($data['code'])),
            'name' => $data['name'],
            'billing_model' => $data['billing_model'],
            'period' => $data['period'],
            'interval_count' => $data['interval_count'] ?? 1,
            'custom_days' => $data['custom_days'] ?? null,
            'currency' => 'INR',
            'base_amount_paise' => (int) round(((float) $data['base_amount_inr']) * 100),
            'per_student_paise' => (int) round(((float) ($data['per_student_inr'] ?? 0)) * 100),
            'per_staff_paise' => (int) round(((float) ($data['per_staff_inr'] ?? 0)) * 100),
            'gst_rate_bps' => 1800,
            'sac_code' => '998314',
            'max_students' => $data['max_students'],
            'max_staff' => $data['max_staff'],
            'max_storage_mb' => $data['max_storage_mb'] ?? 5120,
            'grace_days' => $data['grace_days'] ?? 7,
            'features_json' => $data['features'] ?? [],
            'is_active' => true,
        ]);

        $this->audit->record('billing_plan.created', null, BillingPlan::class, $plan->id, null, $plan->toArray());

        return response()->json(['error' => false, 'message' => 'Plan created', 'data' => $plan]);
    }

    public function syncPlanRazorpay(BillingPlan $plan)
    {
        $this->ensureOperator();
        $synced = $this->razorpayPlans->syncPlanToRazorpay($plan);
        return response()->json(['error' => false, 'message' => 'Synced to Razorpay', 'data' => $synced]);
    }

    public function approveBankTransfer(Request $request, BankTransferRequest $bankTransfer)
    {
        $this->ensureOperator();
        $stateCode = (string) $request->input('buyer_state_code', '33');
        $sub = $this->razorpayPlans->approveBankTransfer($bankTransfer, Auth::id(), $stateCode);
        $this->entitlements->invalidateSchoolCache($bankTransfer->school_id);

        return response()->json(['error' => false, 'message' => 'UTR approved and GST invoice issued', 'data' => $sub]);
    }

    public function rejectBankTransfer(Request $request, BankTransferRequest $bankTransfer)
    {
        $this->ensureOperator();
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $bankTransfer->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'rejection_reason' => $request->reason,
        ]);

        $this->audit->record('bank_transfer.rejected', $bankTransfer->school_id, BankTransferRequest::class, $bankTransfer->id, null, [
            'reason' => $request->reason,
        ]);

        return response()->json(['error' => false, 'message' => 'UTR request rejected']);
    }

    public function exportGstr1(Request $request)
    {
        $this->ensureOperator();
        $from = Carbon::parse($request->input('from', now()->startOfMonth()->toDateString()));
        $to = Carbon::parse($request->input('to', now()->endOfMonth()->toDateString()));

        $csv = $this->gstInvoices->exportGstr1Csv($from, $to);
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="zolo-gstr1-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv"',
        ]);
    }

    public function setFeatureOverride(Request $request, School $school)
    {
        $this->ensureOperator();
        $data = $request->validate([
            'feature_key' => ['required', 'string', 'max:100'],
            'effect' => ['required', 'in:grant,revoke'],
            'reason' => ['required', 'string', 'max:500'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $override = TenantFeatureOverride::updateOrCreate(
            ['school_id' => $school->id, 'feature_key' => $data['feature_key']],
            [
                'effect' => $data['effect'],
                'reason' => $data['reason'],
                'expires_at' => $data['expires_at'] ?? null,
                'granted_by' => Auth::id(),
            ]
        );

        $this->entitlements->invalidateSchoolCache($school->id);
        $this->audit->record('tenant.feature_override', $school->id, TenantFeatureOverride::class, $override->id, null, $override->toArray(), $data['reason']);

        return response()->json(['error' => false, 'message' => 'Entitlement override saved', 'data' => $override]);
    }

    public function replayWebhook(WebhookEvent $webhookEvent)
    {
        $this->ensureOperator();
        $replayed = $this->webhooks->processRazorpaySubscriptionEvent($webhookEvent);
        $this->audit->record('webhook.replayed', $replayed->school_id, WebhookEvent::class, $replayed->id, null, [
            'status' => $replayed->status,
        ]);

        return response()->json(['error' => false, 'message' => 'Webhook replayed', 'data' => $replayed]);
    }

    public function impersonate(Request $request, School $school)
    {
        $this->ensureOperator();
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->impersonation->start(Auth::user(), $school, $request->reason);
        return redirect('/dashboard')->with('success', "Impersonating {$school->name}");
    }

    public function exitImpersonation()
    {
        $this->impersonation->stop();
        return redirect()->route('developer.index')->with('success', 'Returned to Developer Control Plane');
    }

    public function runTenantMigrations(Request $request)
    {
        $this->ensureOperator();
        $schoolId = $request->input('school_id');

        $args = $schoolId ? ['--school' => $schoolId] : [];
        Artisan::call('migrate:school', $args);
        $output = Artisan::output();

        $this->audit->record('tenant.migrations.executed', $schoolId ? (int) $schoolId : null, null, null, null, [
            'output' => substr($output, 0, 2000),
        ]);

        return response()->json(['error' => false, 'message' => 'Tenant migrations executed', 'output' => $output]);
    }

    public function createApiKey(Request $request)
    {
        $this->ensureOperator();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'school_id' => ['nullable', 'integer'],
            'scopes' => ['required', 'array', 'min:1'],
            'rate_limit_per_min' => ['nullable', 'integer', 'min:10', 'max:600'],
        ]);

        $plainSecret = 'zolo_live_' . Str::random(40);
        $key = DeveloperApiKey::create([
            'school_id' => $data['school_id'] ?? null,
            'name' => $data['name'],
            'key_prefix' => substr($plainSecret, 0, 14),
            'key_hash' => hash('sha256', $plainSecret),
            'scopes_json' => $data['scopes'],
            'rate_limit_per_min' => $data['rate_limit_per_min'] ?? 60,
            'created_by' => Auth::id(),
        ]);

        $this->audit->record('api_key.created', $key->school_id, DeveloperApiKey::class, $key->id);

        return response()->json([
            'error' => false,
            'message' => 'API key created. Copy the secret now; it will not be shown again.',
            'plain_secret' => $plainSecret,
            'data' => $key,
        ]);
    }

    public function revokeApiKey(DeveloperApiKey $apiKey)
    {
        $this->ensureOperator();
        $apiKey->update(['revoked_at' => now()]);
        $this->audit->record('api_key.revoked', $apiKey->school_id, DeveloperApiKey::class, $apiKey->id);
        return response()->json(['error' => false, 'message' => 'API key revoked']);
    }

    public function replyTicket(Request $request, SupportTicket $ticket)
    {
        $this->ensureOperator();
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:open,in_progress,waiting_school,resolved,closed'],
        ]);

        $cleanBody = e($data['body']);
        $msg = SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_type' => 'operator',
            'sender_id' => Auth::id(),
            'is_internal' => (bool) ($data['is_internal'] ?? false),
            'body_sanitized' => $cleanBody,
        ]);

        if (!empty($data['status'])) {
            $ticket->update([
                'status' => $data['status'],
                'resolved_at' => $data['status'] === 'resolved' ? now() : $ticket->resolved_at,
            ]);
        }

        return response()->json(['error' => false, 'message' => 'Reply saved', 'data' => $msg]);
    }
}
