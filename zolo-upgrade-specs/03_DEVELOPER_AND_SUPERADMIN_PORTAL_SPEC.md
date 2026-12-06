# 03 — Industry-Standard Developer & SaaS Control Plane Portal Specification

> **Status:** Specification Only — **Pending Approval (No Code Changed Yet)**
> **Billing Scope Rule:** Indian Schools SaaS Billing via **Razorpay Plan Builder + Razorpay Subscriptions API + Payment Links + Bank Transfer (NEFT/RTGS/IMPS UTR)** + **18% GST Tax Invoicing**. **Explicitly excluded:** Coupons, Retail/SaaS POS, PayPal.
> **Recommended UI Stack:** Inertia.js v2 + React 18 + TypeScript + Tailwind v4 + `shadcn/ui` isolated under `/developer` (`react.css` bridged to Zolo `--zolo-*` tokens — see Docs 01 & 08).

---

## 1. Current Super Admin & Razorpay Forensic Baseline

Verified audit of `PHP_CODE` confirms Zolo currently lacks an industry-standard Developer / SaaS Control Plane:

1. **Razorpay SDK Under-Utilized (`razorpay/razorpay` v2.9.3):**
   - `vendor/razorpay/razorpay/src/` already ships `Plan`, `Subscription`, `Addon`, `Customer`, `Invoice`, `PaymentLink`, `Order`, `Payment`, `Refund`, `Utility`, and `Webhook`.
   - Current code uses **only one-time `$api->order->create()`** via JS checkout (`subscription/index.blade.php`, `subscription/subscription.blade.php`, `addons/plan.blade.php`, `footer_js.blade.php`), and omits Razorpay entirely in server-side payment redirects (`SubscriptionController::store`, `prepaid_plan`, `SubscriptionService::prepaid_addon_payment`).
   - Webhooks (`SubscriptionWebhookController::razorpay`) handle only `payment.captured`, `payment.failed`, `payment.authorized` — **zero** `subscription.*`, `invoice.*`, or `refund.*` handlers exist.
   - **Critical Bugs:** `SubscriptionController.php:1491` logs decrypted secrets; `:1496-1521` accepts client-supplied `$request->amount`; `:1545-1591` skips `verifyPaymentSignature()` and inserts an unpaid duplicate order; `SubscriptionWebhookController.php:173,271` reads nonexistent `webhook_public_key`.
2. **Broken Entitlements:** `config/app.php:236` sets `'animazon_license' => env('ANIMAZON_LICENSE', true)` so `FeaturesService` (`:20-57`) bypasses all paid plan and overdue gating globally.
3. **Missing Operations Tooling:**
   - `DatabaseBackupController.php` only backs up master `mysql` (cannot back up/restore a specific school tenant) and `show()` queries missing `database_backups` columns (`title/description/date`).
   - `SystemUpdateController.php:22` calls `abort_if(app()->isProduction(), 404)` and has no tenant migration orchestrator UI (`migrate:school` is CLI-only).
   - `StaffController::support()` only prints static phone/email — no ticketing/helpdesk.
   - **Zero** webhook event log/replay, **zero** audit logs (`saas_audit_logs`), **zero** impersonation, **zero** queue/cron/WebSocket health dashboard, **zero** API key manager.
   - `SchoolController::update:625` & `SchoolDataService::switchToMainDatabase:799` call `Session::flush()` logging out the Super Admin!

---

## 2. Control Plane Architecture, Isolation & Security

```mermaid
flowchart LR
    OP["SaaS Operator (Owner / Billing / SRE / Support)"] --> MFA["Separate Auth Guard + TOTP 2FA + Optional IP Allowlist"]
    MFA --> CP["Developer Control Plane (/developer) - React + Inertia"]
    CP --> MDB[("Master DB (mysql)")]
    CP --> RZP["Razorpay API (Plan / Sub / Invoice / PaymentLink)"]
    CP --> S3["S3 / Cloudflare R2 (Encrypted Tenant Backups)"]
    CP --> Q["Horizon / Redis Queues + Cron Heartbeat"]
    CP -. "Time-Boxed Audited Impersonation (Max 30m)" .-> TDB[("Selected School Tenant DB")]
    RZP -- "Signed Webhook (X-Razorpay-Signature)" --> WH["/webhooks/razorpay -> webhook_events Ledger"]
    WH --> Q
```

### 2.1 Security & Access Boundaries
- **Dedicated Guard & Session:** Separate `control_plane` auth guard on `mysql` (`control_plane_users` or dedicated guard over Super Admin roles) so tenant database switching (`SwitchDatabase`) **NEVER** mutates or flushes operator session state.
- **Mandatory TOTP MFA:** Google Authenticator / TOTP (`pragmarx/google2fa-laravel` + hashed recovery codes) enforced on every `/developer/*` route — fixing Zolo's insecure pre-login Email OTP.
- **Control Plane RBAC Roles:**
  1. `Platform Owner` — Full access, billing config, dangerous tenant purge, API root keys.
  2. `Billing Ops` — Razorpay Plan Builder, Subscriptions, UTR Bank Transfer approvals, GST Invoices, Refunds/Credit Notes, Dunning.
  3. `Support Engineer` — Read tenant metadata, B2B Helpdesk tickets, time-boxed Impersonation, Complimentary Feature Overrides.
  4. `DevOps / SRE` — Queue/Horizon, Cron Heartbeats, Tenant Schema Migrations, Offsite Backups & Restore, Webhook Replay.
  5. `Read-Only Auditor` — Export MRR/GSTR-1 reports, view `saas_audit_logs` & `webhook_events`.

---

## 3. Core Functional Modules

### Module 1 — Razorpay Plan Builder, Subscriptions & Indian GST Invoicing

#### 1.1 Razorpay Plan Builder (No Coupons / No PayPal / No Retail POS)
Supports Indian SaaS pricing models natively synced with Razorpay `$api->plan->create()` (`mysql` master DB):
- **Plan Types:**
  - `Prepaid Recurring` (Monthly `period: monthly, interval: 1`, Quarterly `interval: 3`, Half-Yearly `interval: 6`, Annual `period: yearly, interval: 1` via Razorpay Plan + Subscription UPI Autopay / Card Mandate / eMandate).
  - `Academic-Year / Institutional Fixed` (One-time Payment Link / PO + NEFT/RTGS/IMPS Bank Transfer UTR approval — essential because many Indian CBSE/ICSE schools pay ₹50k–₹3L annually via NEFT/cheque rather than ₹15k+ UPI limits).
  - `Postpaid Metered` (Fixed Base Platform Fee + Per-Active-Student + Per-Staff + Addons billed via Razorpay Addon / Invoice API at cycle close, retaining Zolo's postpaid strength while fixing `SubscriptionBillCron`).
- **Builder Fields:**
  - Internal SKU code (`ZOLO-PRO-ANN`), Display Name, Billing Period & Interval, Base Amount in **paise** (server-side tax-exclusive base), HSN/SAC code (`998314`), GST Rate (`18.00%`), Trial Days, Grace Days (`7` default), Seat Caps (`max_students`, `max_staff`, `max_storage_gb`, `included_sms_credits`, `included_whatsapp_credits`), Included Features matrix + Addon bundles.
  - **One-Click Razorpay Sync:** Creates immutable Plan on Razorpay (`razorpay_plan_id`), stores JSON snapshot; editing price creates a **new** plan version (Razorpay plans are immutable once created) and offers clean migration for new signups vs grandfathered schools.

#### 1.2 Razorpay Subscriptions & Payment Links Lifecycle
- Server creates or links `$api->customer->create()`, creates `$api->subscription->create(['plan_id' => ..., 'customer_notify' => 1, 'total_count' => ..., 'notes' => ['school_id' => ..., 'plan_version_id' => ...]])`.
- Supports **Plan Upgrades / Downgrades** (immediate proration calculation on server or `schedule_change_at => 'cycle_end'`), **Pause/Resume**, **Grace Period Warning**, **Dunning Retries** (`subscription.pending`), **Halt (`subscription.halted` -> grace -> read-only suspended)**, and **Cancel (`cancel_at_cycle_end`)**.
- **Bank Transfer / UTR Approval Queue:** School Admin uploads UTR reference, bank name, amount, date, and proof PDF/image; `Billing Ops` verifies against bank statement -> approves -> creates `PaymentTransaction`, activates/extends `Subscription`, and issues GST Tax Invoice.

#### 1.3 Webhook State Machine (`POST /api/webhooks/razorpay`)
1. Read raw body `$payload = $request->getContent()` and verify `X-Razorpay-Signature` via `hash_hmac('sha256', $payload, $decryptedWebhookSecret)` (using constant-time `hash_equals`). Reject invalid signatures with `400` and still record redacted failure in `webhook_events`!
2. Deduplicate immediately via `UNIQUE (gateway, external_event_id)` using `X-Razorpay-Event-Id` header so retries are 100% idempotent.
3. Dispatch asynchronous handler (keeping raw record in `webhook_events`):
   - `subscription.authenticated` -> mark mandate authorized.
   - `subscription.activated` / `subscription.charged` / `invoice.paid` -> extend `end_date` from Razorpay `current_start`/`current_end`, verify `amount_paid` matches plan + GST, generate GST invoice PDF, clear overdue blocks, invalidate Entitlement cache.
   - `subscription.pending` -> enter dunning state (`billing_status = past_due`), notify School Admin + Platform Billing Ops via Email/WhatsApp/Alert.
   - `subscription.halted` -> transition school after grace window to `grace` / `suspended` (block student/staff writes while preserving read/export access).
   - `subscription.cancelled` / `subscription.completed` -> mark `auto_renew = false`, expire cleanly at `current_end`.
   - `payment.captured` (for Payment Links / Addons / Postpaid Bills) -> cross-check `order_id`/`payment_link_id` + `amount` in paise + `currency == 'INR'` before unlocking features.
   - `refund.processed` -> record credit note and reverse invoice balance.

#### 1.4 Indian GST Tax Invoice Engine
- Platform Seller Profile (`SystemSetting`): Legal Entity Name, GSTIN, Registered State Code (e.g., `33` Tamil Nadu / `29` Karnataka), PAN, SAC `998314`, Signatory Seal.
- Automatic Tax Split:
  - School State Code == Seller State Code -> **`CGST 9%` + `SGST 9%`**.
  - Different State Code or School unregistered -> **`IGST 18%`**.
- Sequential Financial-Year Invoice Numbering under DB lock (`ZOLO/2026-27/00001`), immutable stored PDF (`storage/app/private/invoices/...`), Credit Note on refunds, and 1-click **GSTR-1 B2B/B2CS CSV & JSON Export** by month/quarter.

---

### Module 2 — Layered Entitlement & Feature Flag Resolver

Replaces the `ANIMAZON_LICENSE=true` global bypass cleanly:
1. **Resolution Precedence (Evaluated & Cached in Redis `entitlements:school:{id}` for 15 min, busted on any subscription/override/addon change):**
   - Step 1: Global Module Kill-Switch (`features.is_globally_enabled`).
   - Step 2: School Lifecycle Gate (`active` / `trial` / `grace` allowed; `suspended` / `archived` -> read-only / billing-only portal).
   - Step 3: Active Subscription Plan Features + Purchased Addons (`Library`, `Hostel`, `Canteen`, `GpsTransport`, `PhotoBooth`, `AdmissionPortal`, `StaffGeofence`).
   - Step 4: Active `tenant_feature_overrides` (time-boxed complimentary trial/extension or explicit revocation with mandatory reason + operator ID).
   - Step 5: Metered Hard/Soft Quotas (`max_students`, `max_staff`, `max_storage_bytes`, `sms_credits`, `whatsapp_credits`).
2. **Single Source of Truth:** Used identically by Web middleware, API middleware, Blade/Inertia sidebar `NavigationRegistry`, `Controller::index()`, `AddonRegistry`, and Student/Staff limit checks.

---

### Module 3 — Tenant Lifecycle & Provisioning / Migration Orchestrator

- **Tenant State Machine:**
  `provisioning -> trial -> active -> past_due -> grace -> suspended -> offboarding -> archived`
- **Provisioning Monitor:** Tracks each step of `SetupSchoolDatabase` (`create_db`, `run_tenant_migrations`, `seed_permissions`, `seed_defaults`, `create_admin`, `activate`), shows exact stack trace on failure, and offers safe **Retry Step** (idempotent).
- **Schema Drift & Bulk Migration Orchestrator (Replaces disabled `SystemUpdateController`):**
  - Lists every active school DB alongside `pending_migrations_count` comparing `database/migrations/schools/` + enabled `app/Addons/*/Database/Migrations/`.
  - Supports **Dry-Run (`--pretend`)**, **Canary Wave** (run on 1 demo/test school first), **Staged Batch Queue Rollout** across all tenants with concurrency lock, live progress bar, per-tenant failure isolation, and 1-click retry on individual failed schools.
- **Usage & Quota Telemetry:** Nightly job records per-school row counts (`students`, `staff`, `timetables`), tenant DB size (MB via `information_schema.TABLES`), and file storage bytes (`local`/`s3`) to alert before hitting quotas.

---

### Module 4 — Webhook Inspector & Replay Console

- Captures every inbound gateway webhook (`razorpay_saas`, `razorpay_school_fee`, `whatsapp`, `msg91_sms`) into `webhook_events`.
- **UI Capabilities:** Filter by gateway, event type (`subscription.halted`), status (`received`, `processed`, `failed`, `ignored_duplicate`), school, or date; inspect raw headers & formatted JSON payload; view signature verification result & exception trace; **Safe Replay** button (`POST /developer/webhooks/{id}/replay`) with idempotency lock.

---

### Module 5 — Audited Tenant Impersonation, Audit Logs & Login History

- **Time-Boxed Impersonation:**
  - Support Engineer clicks `Impersonate School Admin` -> must enter mandatory ticket ID / reason -> server logs `impersonation.started` in `saas_audit_logs`, issues a **30-minute signed impersonation token** switching tenant view context while preserving a separate signed `impersonator_operator_id` cookie/claim (ZERO `Session::flush()`!).
  - School UI displays a **non-dismissible high-contrast banner**: *"Platform Support Session (Reason: Ticket #412) — Expires in 24m — [Exit Impersonation]"*.
  - Destructive mutations (delete school, export full raw PII DB, change bank settlement details, delete all students) are blocked unless explicitly elevated.
- **Immutable `saas_audit_logs`:** Append-only table (no update/delete UI or model mutation) capturing every plan edit, invoice/UTR approval, entitlement override, migration run, backup restore, secret rotation, and impersonation with `before_json`, `after_json`, `ip_address`, `user_agent`, and `correlation_id`.
- **Geo-IP Login History:** `login_histories` recording operator + School Admin/Staff logins (user, school_id, role, IP, country/city via local GeoIP2/MaxMind database, browser/OS, device fingerprint, 2FA status, success/failed reason).

---

### Module 6 — Offsite Tenant Backup & Restore Orchestrator

Fixes `DatabaseBackupController.php` completely:
- Supports `mysql` master **OR** any specific `school_{id}` tenant DB + optional tenant media ZIP.
- Streams mysqldump -> gzip -> AES-256 encryption + HMAC-SHA256 manifest signature directly to **S3 / Cloudflare R2 / Wasabi** (or encrypted local private storage).
- **Scheduled Retention Policies:** Nightly automated backup via queued jobs (configurable per tier: e.g., `7 daily + 4 weekly + 3 monthly`), automatic pruning of expired snapshots, and clean `database_backups` ledger recording `school_id`, `scope`, `disk`, `object_key`, `size_bytes`, `sha256`, `hmac_signature`, `status`, `expires_at`.
- **Verified Restore Flow:** Super Admin can trigger download or point-in-time restore onto a target/staging tenant DB with mandatory pre-restore safety snapshot + `ConfirmDangerDialog` typing the exact tenant code.

---

### Module 7 — Queue, Cron, WebSocket & System Health Monitor

- **Live Telemetry Panel (`/developer/health`):**
  - DB status (`mysql` + failed tenant probe count), Redis latency, Storage disk free space & S3/R2 connectivity test.
  - Queue depths (`default`, `provisioning`, `billing`, `migrations`, `notifications`, `backups`) + `failed_jobs` table viewer with stack trace preview, **Retry**, **Retry All**, and **Delete**.
  - **Cron Heartbeat Registry (`cron_heartbeats`):** Every scheduled command (`subscriptionBill:cron`, `tokens:prune-expired`, `admission:expire-offers`, `backup:nightly`, `attendance:purge-raw-geo`) records `started_at`, `finished_at`, `duration_ms`, `status`, `summary_json` and raises an alert if overdue.
  - Ratchet/Reverb WebSocket active connection & uptime gauge; live SMTP / FCM v1 / Razorpay / WhatsApp credential ping button.

---

### Module 8 — Scoped API Keys & B2B Helpdesk Console

- **Scoped API Keys (`developer_api_keys`):** Prefix (`zolo_live_...`), SHA-256 hashed secret shown **once** at creation, granular scopes (`tenants:read`, `billing:read`, `admissions:write`, `webhooks:read`), IP allowlist CIDR, expiry, per-key rate-limit policy (`60/min` default, replacing global `1000/min`), instant revoke/rotate.
- **B2B Support Helpdesk (`support_tickets`, `support_ticket_messages`):**
  - School Admins submit tickets directly from School Admin panel (auto-attaching `school_id`, current plan, PHP/app version, recent error correlation ID).
  - Control Plane triage console with Category (`Billing`, `Timetable`, `Admissions`, `Mobile`, `Bug`, `Data Request`), Priority (`Low/Medium/High/Urgent`), SLA countdown timers, `is_internal` developer-only notes (strictly HTML-sanitized with HTMLPurifier — never raw `dangerouslySetInnerHTML`!), and 1-click jump to Tenant Overview or Audited Impersonation.

---

### Module 9 — SaaS Revenue & Executive Analytics

- **Cards & Charts (`.zolo-tabular`, Recharts using semantic Zolo tokens):**
  - **MRR & ARR** (split by Base Plans vs Addons vs Postpaid Metered).
  - **Trial-to-Paid Conversion %**, **Gross & Net Logo Churn %**, **Active Paying Schools**, **Total Enrolled Students Across Platform**.
  - **Dunning / Past-Due Aging Buckets:** `0–7 days`, `8–15 days`, `16–30 days`, `30+ days` with 1-click Payment Link resend or WhatsApp nudge.
  - **GST Summary & GSTR-1 Export** by Financial Year & Quarter.

---

## 4. Master Database (`mysql`) DDL Blueprint

```sql
-- 1. Razorpay Plan Definitions (extends/replaces legacy packages pricing gaps)
CREATE TABLE billing_plans (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    package_id BIGINT UNSIGNED NULL,
    code VARCHAR(64) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    billing_model ENUM('prepaid_recurring','prepaid_fixed','postpaid_metered') NOT NULL,
    period ENUM('monthly','quarterly','half_yearly','yearly','custom_days') NOT NULL,
    interval_count SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    custom_days INT UNSIGNED NULL,
    currency CHAR(3) NOT NULL DEFAULT 'INR',
    base_amount_paise BIGINT UNSIGNED NOT NULL DEFAULT 0,
    per_student_paise BIGINT UNSIGNED NOT NULL DEFAULT 0,
    per_staff_paise BIGINT UNSIGNED NOT NULL DEFAULT 0,
    gst_rate_bps SMALLINT UNSIGNED NOT NULL DEFAULT 1800, -- 18.00%
    sac_code VARCHAR(16) NOT NULL DEFAULT '998314',
    razorpay_plan_id VARCHAR(64) NULL UNIQUE,
    max_students INT UNSIGNED NOT NULL DEFAULT 500,
    max_staff INT UNSIGNED NOT NULL DEFAULT 50,
    max_storage_mb BIGINT UNSIGNED NOT NULL DEFAULT 5120,
    grace_days SMALLINT UNSIGNED NOT NULL DEFAULT 7,
    features_json JSON NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL
);

-- 2. Tenant Billing Subscriptions (links School -> Razorpay Customer & Subscription)
CREATE TABLE tenant_subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    billing_plan_id BIGINT UNSIGNED NOT NULL,
    razorpay_customer_id VARCHAR(64) NULL,
    razorpay_subscription_id VARCHAR(64) NULL UNIQUE,
    payment_mode ENUM('razorpay_subscription','razorpay_payment_link','bank_transfer_utr','cash_cheque') NOT NULL,
    status ENUM('created','authenticated','active','past_due','grace','halted','paused','cancelled','completed') NOT NULL,
    current_start TIMESTAMP NULL,
    current_end TIMESTAMP NULL,
    grace_until TIMESTAMP NULL,
    next_charge_at TIMESTAMP NULL,
    cancel_at_cycle_end TINYINT(1) NOT NULL DEFAULT 0,
    metadata_json JSON NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    INDEX idx_ts_school_status (school_id, status),
    FOREIGN KEY (billing_plan_id) REFERENCES billing_plans(id)
);

-- 3. Bank Transfer / NEFT / RTGS / IMPS Proofs
CREATE TABLE bank_transfer_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    tenant_subscription_id BIGINT UNSIGNED NULL,
    billing_plan_id BIGINT UNSIGNED NOT NULL,
    utr_number VARCHAR(64) NOT NULL UNIQUE,
    bank_name VARCHAR(120) NOT NULL,
    transfer_date DATE NOT NULL,
    amount_paise BIGINT UNSIGNED NOT NULL,
    proof_path VARCHAR(255) NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at TIMESTAMP NULL,
    rejection_reason VARCHAR(500) NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    INDEX idx_btr_school_status (school_id, status)
);

-- 4. Indian GST Invoices & Credit Notes
CREATE TABLE gst_invoices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(40) NOT NULL UNIQUE, -- e.g., ZOLO/2026-27/00001
    invoice_type ENUM('tax_invoice','credit_note') NOT NULL DEFAULT 'tax_invoice',
    parent_invoice_id BIGINT UNSIGNED NULL,
    school_id BIGINT UNSIGNED NOT NULL,
    tenant_subscription_id BIGINT UNSIGNED NULL,
    payment_transaction_id BIGINT UNSIGNED NULL,
    seller_gstin VARCHAR(20) NOT NULL,
    buyer_gstin VARCHAR(20) NULL,
    buyer_state_code CHAR(2) NOT NULL,
    place_of_supply CHAR(2) NOT NULL,
    sac_code VARCHAR(16) NOT NULL DEFAULT '998314',
    subtotal_paise BIGINT UNSIGNED NOT NULL,
    cgst_paise BIGINT UNSIGNED NOT NULL DEFAULT 0,
    sgst_paise BIGINT UNSIGNED NOT NULL DEFAULT 0,
    igst_paise BIGINT UNSIGNED NOT NULL DEFAULT 0,
    total_paise BIGINT UNSIGNED NOT NULL,
    pdf_path VARCHAR(255) NULL,
    issued_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    INDEX idx_gi_school_issued (school_id, issued_at)
);

-- 5. Per-Tenant Feature Overrides
CREATE TABLE tenant_feature_overrides (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    feature_key VARCHAR(100) NOT NULL,
    effect ENUM('grant','revoke') NOT NULL,
    reason VARCHAR(500) NOT NULL,
    expires_at TIMESTAMP NULL,
    granted_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_tfo_school_feature (school_id, feature_key)
);

-- 6. Webhook Events Ledger (Idempotency + Inspector + Replay)
CREATE TABLE webhook_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    gateway VARCHAR(40) NOT NULL, -- razorpay_saas, razorpay_school, whatsapp, msg91
    school_id BIGINT UNSIGNED NULL,
    external_event_id VARCHAR(128) NOT NULL,
    event_type VARCHAR(100) NOT NULL,
    signature_valid TINYINT(1) NOT NULL DEFAULT 0,
    headers_json JSON NULL,
    payload_json JSON NOT NULL,
    status ENUM('received','processing','processed','failed','ignored_duplicate') NOT NULL DEFAULT 'received',
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    latency_ms INT UNSIGNED NULL,
    last_error TEXT NULL,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_webhook_dedupe (gateway, external_event_id),
    INDEX idx_webhook_status_type (status, event_type, created_at)
);

-- 7. Immutable SaaS Audit Logs
CREATE TABLE saas_audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id BIGINT UNSIGNED NULL,
    actor_role VARCHAR(64) NOT NULL,
    impersonated_user_id BIGINT UNSIGNED NULL,
    school_id BIGINT UNSIGNED NULL,
    action VARCHAR(120) NOT NULL,
    entity_type VARCHAR(120) NULL,
    entity_id VARCHAR(64) NULL,
    before_json JSON NULL,
    after_json JSON NULL,
    reason VARCHAR(500) NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(512) NULL,
    correlation_id CHAR(36) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_school_action (school_id, action, created_at),
    INDEX idx_audit_actor (actor_id, created_at)
);

-- 8. Geo-IP Login Histories
CREATE TABLE login_histories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    school_id BIGINT UNSIGNED NULL,
    guard_name VARCHAR(32) NOT NULL,
    identifier VARCHAR(191) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    country_code CHAR(2) NULL,
    city VARCHAR(100) NULL,
    user_agent VARCHAR(512) NULL,
    two_factor_used TINYINT(1) NOT NULL DEFAULT 0,
    outcome ENUM('success','failed_credentials','failed_2fa','blocked_suspended','throttled') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lh_school_created (school_id, created_at),
    INDEX idx_lh_ip (ip_address, created_at)
);

-- 9. Tenant Migration Tracking & Cron Heartbeats
CREATE TABLE tenant_migration_runs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_uuid CHAR(36) NOT NULL,
    school_id BIGINT UNSIGNED NOT NULL,
    migration_name VARCHAR(255) NOT NULL,
    status ENUM('queued','running','succeeded','failed') NOT NULL,
    duration_ms INT UNSIGNED NULL,
    error_message TEXT NULL,
    executed_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    INDEX idx_tmr_batch_school (batch_uuid, school_id)
);

CREATE TABLE cron_heartbeats (
    command_name VARCHAR(120) PRIMARY KEY,
    last_started_at TIMESTAMP NULL,
    last_finished_at TIMESTAMP NULL,
    last_status ENUM('running','ok','failed') NOT NULL,
    duration_ms INT UNSIGNED NULL,
    summary_json JSON NULL
);

-- 10. Scoped Developer API Keys & B2B Support Tickets
CREATE TABLE developer_api_keys (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NULL, -- NULL = platform-wide SRE/automation key
    name VARCHAR(120) NOT NULL,
    key_prefix VARCHAR(16) NOT NULL,
    key_hash CHAR(64) NOT NULL UNIQUE,
    scopes_json JSON NOT NULL,
    allowed_ips_json JSON NULL,
    rate_limit_per_min SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    last_used_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    revoked_at TIMESTAMP NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
);

CREATE TABLE support_tickets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ticket_no VARCHAR(32) NOT NULL UNIQUE,
    school_id BIGINT UNSIGNED NOT NULL,
    requester_user_id BIGINT UNSIGNED NOT NULL,
    assigned_operator_id BIGINT UNSIGNED NULL,
    category ENUM('billing','timetable','admissions','mobile','bug','data_request','onboarding') NOT NULL,
    priority ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
    status ENUM('open','in_progress','waiting_school','resolved','closed') NOT NULL DEFAULT 'open',
    subject VARCHAR(200) NOT NULL,
    context_json JSON NULL,
    sla_due_at TIMESTAMP NULL,
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    INDEX idx_st_school_status (school_id, status)
);

CREATE TABLE support_ticket_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    support_ticket_id BIGINT UNSIGNED NOT NULL,
    sender_type ENUM('school_admin','operator') NOT NULL,
    sender_id BIGINT UNSIGNED NOT NULL,
    is_internal TINYINT(1) NOT NULL DEFAULT 0,
    body_sanitized TEXT NOT NULL,
    attachments_json JSON NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    FOREIGN KEY (support_ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE
);
```

---

## 5. Control Plane Endpoint Map

| Prefix `/developer/...` | Responsibility | Key Endpoints |
|---|---|---|
| `/developer/dashboard` | SaaS Executive & Health Overview | `GET /` (MRR, ARR, Churn, Dunning, Queues, Health) |
| `/developer/plans` | Razorpay Plan Builder | `GET /`, `POST /`, `POST /{plan}/sync-razorpay`, `POST /{plan}/archive` |
| `/developer/subscriptions` | Subscriptions & Dunning | `GET /`, `POST /tenants/{school}/subscribe`, `POST /{sub}/change-plan`, `POST /{sub}/pause`, `POST /{sub}/cancel` |
| `/developer/bank-transfers` | NEFT/RTGS/IMPS UTR Queue | `GET /`, `POST /{id}/approve`, `POST /{id}/reject` |
| `/developer/invoices` | GST Invoices & GSTR-1 | `GET /`, `GET /{id}/pdf`, `GET /export/gstr1`, `POST /{id}/credit-note` |
| `/developer/tenants` | Lifecycle, Entitlements & Impersonation | `GET /`, `GET /{school}`, `POST /{school}/state`, `POST /{school}/overrides`, `POST /{school}/impersonate`, `POST /impersonate/exit` |
| `/developer/migrations` | Tenant Schema Drift & Rollout | `GET /status`, `POST /run` (`dry_run`, `school_ids`, `wave`) |
| `/developer/backups` | Per-Tenant & Master Backups | `GET /`, `POST /trigger`, `GET /{id}/download`, `POST /{id}/restore` |
| `/developer/webhooks` | Webhook Inspector & Replay | `GET /`, `GET /{id}`, `POST /{id}/replay` |
| `/developer/health` | Queues, Cron, Redis, DB, WS | `GET /`, `POST /failed-jobs/{id}/retry`, `POST /self-test` |
| `/developer/security` | Audit Logs, Login History, API Keys | `GET /audit-logs`, `GET /login-histories`, `GET/POST/DELETE /api-keys` |
| `/developer/support` | B2B Helpdesk Desk | `GET /`, `GET /{ticket}`, `POST /{ticket}/messages`, `PATCH /{ticket}/status` |

---

## 6. Verification & Acceptance Criteria

1. **Razorpay Sandbox End-to-End:** Creating a Plan in UI registers a valid `razorpay_plan_id` on Razorpay; Checkout + Subscription charge triggers webhook -> `webhook_events` deduplicates duplicate deliveries -> generates GST Tax Invoice (`CGST+SGST` intra-state / `IGST` inter-state) -> updates school subscription dates -> never logs decrypted secrets and rejects manipulated client amounts.
2. **Entitlement Enforcement:** With `ANIMAZON_LICENSE` removed, toggling an addon or letting a subscription halt immediately updates cached entitlements across Web routes, API routes, and Flutter menu visibility.
3. **Impersonation Safety:** Impersonating a school logs `saas_audit_logs` start/end, never calls `Session::flush()`, maintains Super Admin return path, and blocks tenant-deletion actions.
4. **Migration & Backup Orchestration:** Triggering a tenant backup produces a verified encrypted S3/local archive with valid HMAC manifest; dry-run & wave tenant migrations execute across all demo schools without leaving `DB::connection()` mutated.
