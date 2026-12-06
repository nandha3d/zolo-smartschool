<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mysql';

    public function up(): void
    {
        if (!Schema::connection('mysql')->hasTable('billing_plans')) {
            Schema::connection('mysql')->create('billing_plans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('package_id')->nullable();
                $table->string('code', 64)->unique();
                $table->string('name', 150);
                $table->enum('billing_model', ['prepaid_recurring', 'prepaid_fixed', 'postpaid_metered']);
                $table->enum('period', ['monthly', 'quarterly', 'half_yearly', 'yearly', 'custom_days']);
                $table->unsignedSmallInteger('interval_count')->default(1);
                $table->unsignedInteger('custom_days')->nullable();
                $table->char('currency', 3)->default('INR');
                $table->unsignedBigInteger('base_amount_paise')->default(0);
                $table->unsignedBigInteger('per_student_paise')->default(0);
                $table->unsignedBigInteger('per_staff_paise')->default(0);
                $table->unsignedSmallInteger('gst_rate_bps')->default(1800);
                $table->string('sac_code', 16)->default('998314');
                $table->string('razorpay_plan_id', 64)->nullable()->unique();
                $table->unsignedInteger('max_students')->default(500);
                $table->unsignedInteger('max_staff')->default(50);
                $table->unsignedBigInteger('max_storage_mb')->default(5120);
                $table->unsignedSmallInteger('grace_days')->default(7);
                $table->json('features_json');
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('version')->default(1);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::connection('mysql')->hasTable('tenant_subscriptions')) {
            Schema::connection('mysql')->create('tenant_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->foreignId('billing_plan_id')->constrained('billing_plans');
                $table->string('razorpay_customer_id', 64)->nullable();
                $table->string('razorpay_subscription_id', 64)->nullable()->unique();
                $table->enum('payment_mode', ['razorpay_subscription', 'razorpay_payment_link', 'bank_transfer_utr', 'cash_cheque']);
                $table->enum('status', ['created', 'authenticated', 'active', 'past_due', 'grace', 'halted', 'paused', 'cancelled', 'completed']);
                $table->timestamp('current_start')->nullable();
                $table->timestamp('current_end')->nullable();
                $table->timestamp('grace_until')->nullable();
                $table->timestamp('next_charge_at')->nullable();
                $table->boolean('cancel_at_cycle_end')->default(false);
                $table->json('metadata_json')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'status'], 'idx_ts_school_status');
            });
        }

        if (!Schema::connection('mysql')->hasTable('bank_transfer_requests')) {
            Schema::connection('mysql')->create('bank_transfer_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('tenant_subscription_id')->nullable();
                $table->unsignedBigInteger('billing_plan_id');
                $table->string('utr_number', 64)->unique();
                $table->string('bank_name', 120);
                $table->date('transfer_date');
                $table->unsignedBigInteger('amount_paise');
                $table->string('proof_path', 255);
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('rejection_reason', 500)->nullable();
                $table->timestamps();
                $table->index(['school_id', 'status'], 'idx_btr_school_status');
            });
        }

        if (!Schema::connection('mysql')->hasTable('gst_invoices')) {
            Schema::connection('mysql')->create('gst_invoices', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_number', 40)->unique();
                $table->enum('invoice_type', ['tax_invoice', 'credit_note'])->default('tax_invoice');
                $table->unsignedBigInteger('parent_invoice_id')->nullable();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('tenant_subscription_id')->nullable();
                $table->unsignedBigInteger('payment_transaction_id')->nullable();
                $table->string('seller_gstin', 20);
                $table->string('buyer_gstin', 20)->nullable();
                $table->char('buyer_state_code', 2);
                $table->char('place_of_supply', 2);
                $table->string('sac_code', 16)->default('998314');
                $table->unsignedBigInteger('subtotal_paise');
                $table->unsignedBigInteger('cgst_paise')->default(0);
                $table->unsignedBigInteger('sgst_paise')->default(0);
                $table->unsignedBigInteger('igst_paise')->default(0);
                $table->unsignedBigInteger('total_paise');
                $table->string('pdf_path', 255)->nullable();
                $table->timestamp('issued_at');
                $table->timestamps();
                $table->index(['school_id', 'issued_at'], 'idx_gi_school_issued');
            });
        }

        if (!Schema::connection('mysql')->hasTable('tenant_feature_overrides')) {
            Schema::connection('mysql')->create('tenant_feature_overrides', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->string('feature_key', 100);
                $table->enum('effect', ['grant', 'revoke']);
                $table->string('reason', 500);
                $table->timestamp('expires_at')->nullable();
                $table->unsignedBigInteger('granted_by');
                $table->timestamps();
                $table->unique(['school_id', 'feature_key'], 'uq_tfo_school_feature');
            });
        }

        if (!Schema::connection('mysql')->hasTable('webhook_events')) {
            Schema::connection('mysql')->create('webhook_events', function (Blueprint $table) {
                $table->id();
                $table->string('gateway', 40);
                $table->unsignedBigInteger('school_id')->nullable();
                $table->string('external_event_id', 128);
                $table->string('event_type', 100);
                $table->boolean('signature_valid')->default(false);
                $table->json('headers_json')->nullable();
                $table->json('payload_json');
                $table->enum('status', ['received', 'processing', 'processed', 'failed', 'ignored_duplicate'])->default('received');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->unsignedInteger('latency_ms')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
                $table->unique(['gateway', 'external_event_id'], 'uq_webhook_dedupe');
                $table->index(['status', 'event_type', 'created_at'], 'idx_webhook_status_type');
            });
        }

        if (!Schema::connection('mysql')->hasTable('saas_audit_logs')) {
            Schema::connection('mysql')->create('saas_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_role', 64);
                $table->unsignedBigInteger('impersonated_user_id')->nullable();
                $table->unsignedBigInteger('school_id')->nullable();
                $table->string('action', 120);
                $table->string('entity_type', 120)->nullable();
                $table->string('entity_id', 64)->nullable();
                $table->json('before_json')->nullable();
                $table->json('after_json')->nullable();
                $table->string('reason', 500)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 512)->nullable();
                $table->char('correlation_id', 36)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['school_id', 'action', 'created_at'], 'idx_audit_school_action');
                $table->index(['actor_id', 'created_at'], 'idx_audit_actor');
            });
        }

        if (!Schema::connection('mysql')->hasTable('login_histories')) {
            Schema::connection('mysql')->create('login_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('school_id')->nullable();
                $table->string('guard_name', 32);
                $table->string('identifier', 191);
                $table->string('ip_address', 45);
                $table->char('country_code', 2)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('user_agent', 512)->nullable();
                $table->boolean('two_factor_used')->default(false);
                $table->enum('outcome', ['success', 'failed_credentials', 'failed_2fa', 'blocked_suspended', 'throttled']);
                $table->timestamp('created_at')->useCurrent();
                $table->index(['school_id', 'created_at'], 'idx_lh_school_created');
                $table->index(['ip_address', 'created_at'], 'idx_lh_ip');
            });
        }

        if (!Schema::connection('mysql')->hasTable('tenant_migration_runs')) {
            Schema::connection('mysql')->create('tenant_migration_runs', function (Blueprint $table) {
                $table->id();
                $table->char('batch_uuid', 36);
                $table->unsignedBigInteger('school_id');
                $table->string('migration_name', 255);
                $table->enum('status', ['queued', 'running', 'succeeded', 'failed']);
                $table->unsignedInteger('duration_ms')->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedBigInteger('executed_by')->nullable();
                $table->timestamps();
                $table->index(['batch_uuid', 'school_id'], 'idx_tmr_batch_school');
            });
        }

        if (!Schema::connection('mysql')->hasTable('cron_heartbeats')) {
            Schema::connection('mysql')->create('cron_heartbeats', function (Blueprint $table) {
                $table->string('command_name', 120)->primary();
                $table->timestamp('last_started_at')->nullable();
                $table->timestamp('last_finished_at')->nullable();
                $table->enum('last_status', ['running', 'ok', 'failed']);
                $table->unsignedInteger('duration_ms')->nullable();
                $table->json('summary_json')->nullable();
            });
        }

        if (!Schema::connection('mysql')->hasTable('developer_api_keys')) {
            Schema::connection('mysql')->create('developer_api_keys', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->nullable();
                $table->string('name', 120);
                $table->string('key_prefix', 16);
                $table->char('key_hash', 64)->unique();
                $table->json('scopes_json');
                $table->json('allowed_ips_json')->nullable();
                $table->unsignedSmallInteger('rate_limit_per_min')->default(60);
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('created_by');
                $table->timestamps();
            });
        }

        if (!Schema::connection('mysql')->hasTable('support_tickets')) {
            Schema::connection('mysql')->create('support_tickets', function (Blueprint $table) {
                $table->id();
                $table->string('ticket_no', 32)->unique();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('requester_user_id');
                $table->unsignedBigInteger('assigned_operator_id')->nullable();
                $table->enum('category', ['billing', 'timetable', 'admissions', 'mobile', 'bug', 'data_request', 'onboarding']);
                $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
                $table->enum('status', ['open', 'in_progress', 'waiting_school', 'resolved', 'closed'])->default('open');
                $table->string('subject', 200);
                $table->json('context_json')->nullable();
                $table->timestamp('sla_due_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'status'], 'idx_st_school_status');
            });
        }

        if (!Schema::connection('mysql')->hasTable('support_ticket_messages')) {
            Schema::connection('mysql')->create('support_ticket_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('support_ticket_id')->constrained('support_tickets')->cascadeOnDelete();
                $table->enum('sender_type', ['school_admin', 'operator']);
                $table->unsignedBigInteger('sender_id');
                $table->boolean('is_internal')->default(false);
                $table->text('body_sanitized');
                $table->json('attachments_json')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'support_ticket_messages',
            'support_tickets',
            'developer_api_keys',
            'cron_heartbeats',
            'tenant_migration_runs',
            'login_histories',
            'saas_audit_logs',
            'webhook_events',
            'tenant_feature_overrides',
            'gst_invoices',
            'bank_transfer_requests',
            'tenant_subscriptions',
            'billing_plans',
        ] as $table) {
            Schema::connection('mysql')->dropIfExists($table);
        }
    }
};
