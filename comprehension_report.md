# Stage 6: Comprehension Test Report

**Target Document:** `zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md`  
**Scope:** `FeatureRange` (Lines 1–150) & `DetailedRange` (Lines 151–521)  
**Standard:** Document Self-Containment (Zero Assumed Knowledge)  
**Reviewer:** `egm-comprehension` (Naive Reader)  
**Execution Preset:** Consolidated Report (Uninterrupted Full Flow)  

---

## What this proposes
This document specifies a comprehensive, zero-downtime-oriented upgrade runbook to transition the Zolo Smart School backend directly from Laravel 12 to Laravel 13 and deploy it under a patched PHP 8.5 runtime (version 8.5.12 or newer to mitigate critical RCE CVEs). The upgrade maintains the application's existing multi-tenant architecture, legacy Laravel structure (without adopting the Laravel 11/12/13 minimal skeleton), current Web UI, and backwards-compatible REST API contracts for two Flutter mobile apps. It establishes strict pre-upgrade baseline capture, dependency resolution rules, operational queue fixes for school provisioning, and multi-stage acceptance gates (C01–C15) across staging and production cutover.

## How the existing system works, per this document
Per this document, Zolo Smart School is a SaaS educational management platform utilizing a database-per-tenant architecture alongside a central MySQL database. Inbound requests dynamically identify the tenant via HTTP session (for Web) or the `school-code` header (for Mobile REST APIs), which middleware (`APISwitchDatabase`, `SwitchDatabase`) resolves before executing Sanctum-based authentication against the selected school database. Tenant provisioning is handled asynchronously via queued jobs (`SetupSchoolDatabase`) that create new MySQL databases and run school-specific migrations, though long provisioning runtimes currently clash with queue worker retry settings (`retry_after=90` vs worker `--timeout=3600`). The system includes five add-on modules (`Canteen`, `GpsTransport`, `Hostel`, `Library`, `PhotoBooth`), financial integrations with Stripe and Razorpay, and client interfaces spanning a Bootstrap/Mix frontend and two Flutter applications (student/parent and staff).

---

## Prioritized Audit Findings

### 🔴 Blocker Findings

#### 1. Undefined Tenant Migration Execution Command
* **Reviewer Lens:** `egm-comprehension`
* **Affected Scope:** Section 2.1 (Lines 45–46), Section 10.2 (Lines 320–326), Section 13.2 (Line 424)
* **Discrepancy Description & Rationale:**  
  The runbook establishes as non-negotiable rules that central migrations (`database/migrations/`) and tenant migrations (`database/migrations/schools/`) are completely separate schemas. In Section 13.2 (Cutover step 6), it explicitly warns: *"Run only approved, verified central and tenant migration commands (tenant migrations are separate) with explicit DB selection. Do not indiscriminately call `php artisan migrate --force` on the wrong default DB and assume it covers all tenants."* Furthermore, Section 10.2 mandates verifying `migrate:status` on existing tenant databases.
  
  However, nowhere does the runbook provide the actual Artisan command syntax or arguments required to execute migrations or check status against a tenant database. A fresh developer or automated execution agent cannot tell whether the platform uses a custom Artisan command (such as `php artisan school:migrate {id}`), standard Laravel migration flags (e.g., `php artisan migrate --database=school --path=database/migrations/schools`), or an internal service helper. An engineer following this document is physically blocked from executing tenant migrations safely.
* **Actionable Recommendation:** Explicitly provide the exact Artisan command syntax and parameters for tenant migrations (e.g., `php artisan migrate --database=school --path=database/migrations/schools`), along with how the target tenant database connection or name must be specified at runtime.

---

### 🟡 Major Findings

#### 2. Undefined Tenant Discovery and Enumeration Procedure
* **Reviewer Lens:** `egm-comprehension`
* **Affected Scope:** Section 6.3 (Line 198), Section 13.2 (Line 420)
* **Discrepancy Description & Rationale:**  
  The guide mandates taking transaction-consistent backups and baseline checksums of every tenant database before cutover (*"Export the central database, enumerate every school database and take transaction-consistent backups of all tenants"*).
  
  However, the document never states how an operator is expected to enumerate all tenant databases. There is no explanation of whether tenant databases are cataloged in a table in the central database (e.g. `SELECT id, database_name FROM schools`), whether a dedicated Artisan command exists (e.g. `php artisan school:list`), or whether a predictable schema naming pattern (e.g. `zolo_schools_{id}`) is used. A new reader with zero prior database knowledge cannot execute the pre-cutover backup or audit without unstated knowledge.
* **Actionable Recommendation:** Specify the exact method for discovering all active tenant database schemas (e.g., querying the central `schools` table or running a specific CLI command).

#### 3. Vague Instruction to "Disable" High-Risk ZIP `SystemUpdateController`
* **Reviewer Lens:** `egm-comprehension`
* **Affected Scope:** Section 5 (Line 142), Section 13.3 (Line 437)
* **Discrepancy Description & Rationale:**  
  The runbook flags `SystemUpdateController` as a *"High-risk administrative code execution surface"* and directs the operator to *"Disable in production or replace with signed, reviewed deployment."*
  
  However, it gives no actionable procedure for disabling it. The reader cannot discern whether a configuration key exists (e.g., an environment flag such as `SYSTEM_UPDATE_ENABLED=false` in `.env`), whether routes in `routes/web.php` must be deleted/commented out, or whether it should be blocked at the web server (Nginx/Apache) level. Without concrete instructions, an engineer does not know if disabling it requires codebase changes or configuration adjustments.
* **Actionable Recommendation:** Specify the exact operational or code-level mechanism to disable `SystemUpdateController` in production.

#### 4. Undefined WebSocket / Ratchet (`cboden/ratchet`) Runtime and Architecture
* **Reviewer Lens:** `egm-comprehension`
* **Affected Scope:** Section 4 (Line 116), Section 5 (Line 147)
* **Discrepancy Description & Rationale:**  
  The dependency matrix lists `cboden/ratchet` (`0.4.x-dev`) on an unmaintained development branch, and Section 5 lists *"websocket authentication"* in the security threat model.
  
  However, nowhere in the runbook is it explained how the Ratchet WebSocket server is run, supervised, or deployed. It is absent from the queue/worker configuration sections (Section 10.3) and the cutover steps (Section 13.2). A newcomer cannot determine if Ratchet runs as a dedicated Supervisor daemon (e.g., via a custom Artisan command like `php artisan ws:serve`), if it runs via Node/external proxy, or if it is deprecated dead code.
* **Actionable Recommendation:** Clarify how the WebSocket server is managed in staging/production (e.g., Supervisor service and CLI command), how to validate it under PHP 8.5, or document if it is slated for retirement.

---

### 🟢 Nit Findings

#### 5. Undefined Project Reference `ZoloERP`
* **Reviewer Lens:** `egm-comprehension`
* **Affected Scope:** Section 1 (Line 19)
* **Discrepancy Description & Rationale:**  
  Rule 1 states: *"Move from Laravel 12 directly to Laravel 13; do not repeat the Laravel 10 → 11 → 12 transition needed in ZoloERP."* To a newly joined team member, `ZoloERP` is completely unfamiliar. It is neither defined inline nor accompanied by a reference link.
* **Actionable Recommendation:** Clarify that `ZoloERP` is a separate internal product whose historical stepped-upgrade pattern does not apply to Zolo Smart School, or remove the reference.

#### 6. Ambiguous Status of HTTP Scheduler Endpoint vs `CRON_SECRET`
* **Reviewer Lens:** `egm-comprehension`
* **Affected Scope:** Section 5 (Line 140), Section 13.3 (Line 436)
* **Discrepancy Description & Rationale:**  
  Line 140 states that public scheduler routes were removed in code (*"September audit says exposed routes removed; web routes also document removed public scheduler route"*). Yet Line 436 instructs: *"Set and protect `CRON_SECRET` if using signed scheduler-driven endpoints; prefer server-side scheduler commands over unauthenticated HTTP triggers."* This creates confusion as to whether an HTTP endpoint still exists for triggering the scheduler.
* **Actionable Recommendation:** Explicitly clarify whether any HTTP scheduler route exists in `routes/web.php` or `routes/api.php`. If an endpoint remains, document its URI and signature parameter; if scheduled execution is 100% CLI (`php artisan schedule:run`), remove the reference to `CRON_SECRET`.

#### 7. Unexplained Development Environment Reference `ServBay`
* **Reviewer Lens:** `egm-comprehension`
* **Affected Scope:** Section 2.1 (Line 49), Section 6.2 (Line 194), Section 7 (Line 226)
* **Discrepancy Description & Rationale:**  
  Lines 49 and 226 reference `Laravel Herd` as the local development stack. Line 194 suddenly introduces `ServBay` (*"When the web is served by Herd/ServBay..."*). A fresh reader does not know if ServBay is an officially supported development stack or what special binary path checks apply to it.
* **Actionable Recommendation:** Either provide context/links for ServBay setup or standardize on Laravel Herd as the documented local stack.

#### 8. Unqualified Code Symbols (`PaymentConfiguration` and `DemoMiddleware`)
* **Reviewer Lens:** `egm-comprehension`
* **Affected Scope:** Section 5 (Line 137), Section 10.1 (Line 312)
* **Discrepancy Description & Rationale:**  
  Line 137 mentions `PaymentConfiguration` encrypting secrets without stating its fully qualified class name or file path (e.g., `app/Models/PaymentConfiguration.php`). Line 312 introduces `DemoMiddleware` as a critical middleware that must execute before authentication, but does not define its role or location (`app/Http/Middleware/DemoMiddleware.php`).
* **Actionable Recommendation:** Include full repository paths or namespaces for `PaymentConfiguration` and `DemoMiddleware`, and briefly define the purpose of `DemoMiddleware`.

