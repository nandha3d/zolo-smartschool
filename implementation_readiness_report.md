# Stage 9: Implementation Readiness Test Report

**Target Document:** `zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md`  
**Scope:** `DetailedRange` (Lines 151–521)  
**Standard:** Implementation Readiness Standard (`implementation-readiness-standard.md`)  
**Execution Preset:** Consolidated Report (Uninterrupted Full Flow)  

---

## Reviewer Status

| Reviewer | Persona | Status |
| :--- | :--- | :--- |
| `egm-implementation-readiness` | Pragmatic Tech Lead & Implementing Engineer | Completed |
| `egm-codebase-details` | Technical Quality Auditor & Codebase Verifier | Completed |
| `egm-style` | Technical Copy Editor | Completed |

---

## Executive Summary

Stage 9 audited the execution runbook (Phases 0 through 7, Evidence Checklists, and Implementation Brief) against the **Zero-Decision Rule** and checked all referenced code symbols and paths against the actual codebase in `PHP_CODE`. 

The runbook displays deep knowledge of the project's multi-tenant architecture and security constraints. However, **it fails the Implementation Readiness Standard in its current form**. An implementing engineer or AI session cannot execute the upgrade without having to invent migration execution commands, design queue concurrency locking, fix a broken comparison operator in the installer package, decipher non-existent Artisan commands, and invent rollback scripts.

---

## Prioritized Findings

### 🔴 Blocker Findings

#### 1. Multi-Tenant Migration Execution CLI Commands and Scripts Omitted
* **Reviewer Lens:** `egm-implementation-readiness` & `egm-codebase-details`
* **Affected Scope:** Phase 4 (§10.2, Lines 318–326) & Phase 7 (§13.1 Line 411, §13.2 Step 6 Line 424)
* **Discrepancy Description:**  
  The plan warns against running `php artisan migrate --force` on the default DB, but provides zero CLI command or script to execute tenant migrations against existing school databases. In `PHP_CODE/config/database.php`, the `'school'` connection defaults to an empty database name (`'database' => ''`). Tenant migrations live in `database/migrations/schools/`. In the codebase, tenant migrations are only triggered programmatically inside `SchoolDataService::createDatabaseMigration` and `DatabaseBackupController`. There is no `php artisan schools:migrate` command in the repository. An operator following this guide cannot migrate existing schools during staging or production cutover.
* **Actionable Guidance:** Provide the exact execution mechanism in the plan:
  1. Either specify the creation of an Artisan command `php artisan tenants:migrate {--school=}` that loads tenant DB configs and runs `Artisan::call('migrate', ['--database' => 'school', '--path' => 'database/migrations/schools', '--force' => true])`.
  2. Or provide a standalone Bash/PHP script to query `SELECT database_name FROM schools WHERE status = 1` and loop through each tenant database.

#### 2. Non-Existent Command Referenced for Schedule Validation & Tenant Token Prune Mismatch
* **Reviewer Lens:** `egm-codebase-details`
* **Affected Scope:** Section 10.3 (Line 335)
* **Discrepancy Description:**  
  Line 335 directs: *"Validate scheduling of `subscriptionBill:cron` and `tokens:prune-expired` on the selected PHP 8.5 binary."* The Artisan command `tokens:prune-expired` does not exist in Laravel Sanctum or the codebase; the actual command is `sanctum:prune-expired`. In `app/Console/Kernel.php` Line 23, the application schedules `$schedule->command('tokens:prune-expired --hours=24')->daily();`, which will trigger a fatal `Command not defined` exception upon execution. Furthermore, Sanctum's `sanctum:prune-expired` only prunes tokens on the default central database connection (`mysql`), whereas student/guardian tokens live inside tenant databases.
* **Actionable Guidance:** Instruct fixing `app/Console/Kernel.php` Line 23 to call `sanctum:prune-expired`, and document that tenant token pruning requires a custom tenant-iterating pruning command.

#### 3. Installer Requirement Checker Strict Inequality (`>`) Will Fail Target PHP 8.5.12
* **Reviewer Lens:** `egm-implementation-readiness` & `egm-codebase-details`
* **Affected Scope:** Phase 2 (§8.1, Line 251)
* **Discrepancy Description:**  
  Line 251 directs: *"In `PHP_CODE/config/installer.php`, update the displayed PHP version and the actual `php` requirement check to your validated PHP 8.5 policy."* In `PHP_CODE/packages/laravel-wizard-installer/src/RequirementChecker.php` (Line 26), the requirement evaluation is:
  ```php
  'php' => version_compare(PHP_VERSION, $argument, '>')
  ```
  It strictly uses `>` (greater than). If an engineer configures `'check' => 'php:8.5.12'`, then on PHP 8.5.12, `version_compare('8.5.12', '8.5.12', '>')` evaluates to `false`, causing the wizard installer preflight check to hard-fail on the exact target binary.
* **Actionable Guidance:** Provide the exact code diff for `PHP_CODE/packages/laravel-wizard-installer/src/RequirementChecker.php`:
  ```php
  - 'php' => version_compare(PHP_VERSION, $argument, '>'),
  + 'php' => version_compare(PHP_VERSION, $argument, '>='),
  ```
  And specify the exact dictionary configuration for `PHP_CODE/config/installer.php`.

#### 4. Undefined Idempotency & Concurrency Architecture for School Provisioning (`SetupSchoolDatabase`)
* **Reviewer Lens:** `egm-implementation-readiness`
* **Affected Scope:** Phase 4 (§10.3, Lines 327–336)
* **Discrepancy Description:**  
  The plan notes that `SetupSchoolDatabase` takes ~28 minutes and instructs: *"Set database queue retry_after greater than the longest effective worker/job timeout... Make provisioning idempotent; protect against two workers creating or migrating the same school concurrently."* This leaves the entire concurrency locking design to the developer without providing configuration values or code.
* **Actionable Guidance:** Specify the exact queue configuration diff in `config/queue.php`, and update `SetupSchoolDatabase.php` to implement `ShouldBeUnique` with `$uniqueFor = 7200`, returning `$this->schoolId` as `uniqueId()`, with an initial guard checking `$school->installed === 1`.

#### 5. Rollback Procedures Completely Lack Executable CLI Commands and Recovery Scripts
* **Reviewer Lens:** `egm-implementation-readiness`
* **Affected Scope:** Phase 7 / Rollback (§14, Lines 443–454)
* **Discrepancy Description:**  
  Section 14 consists entirely of narrative advice without executable shell commands. Under emergency production rollback conditions, an operator cannot act on conceptual prose.
* **Actionable Guidance:** Provide a numbered, copy-pasteable operational runbook in Section 14 containing exact commands: `php artisan down`, Git commit checkout, Composer reinstall, MySQL restore commands for central and all tenant databases, and FPM/Supervisor service restarts.

#### 6. Non-Imperative Noun Fragments in Core Verification Steps
* **Reviewer Lens:** `egm-style`
* **Affected Scope:** Lines 300–303, 349–351, 356–361
* **Discrepancy Description:** Core verification steps degrade into comma-separated noun lists lacking operational verbs (e.g., `- ZIP extraction and SQL import/restore, CSV/Excel import...`).
* **Actionable Guidance:** Rephrase every bullet into direct, active imperative instructions.

---

### 🟡 Major Findings

#### 7. Missing Class Replacement for `VerifyCsrfToken` Inheritance Under Laravel 13
* **Reviewer Lens:** `egm-codebase-details` & `egm-implementation-readiness`
* **Affected Scope:** Lines 277 & 296
* **Discrepancy Description:**  
  In Laravel 13, `Illuminate\Foundation\Http\Middleware\VerifyCsrfToken` is renamed to `Illuminate\Foundation\Http\Middleware\PreventRequestForgery`. A passive instruction to "review" will cause an immediate fatal `Class not found` exception on every web request.
* **Actionable Guidance:** Specify the exact import diff in `app/Http/Middleware/VerifyCsrfToken.php`:
  ```php
  - use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;
  + use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Middleware;
  ```

#### 8. Scheduled Addon Task `library:refresh` Omitted from Operational Verification
* **Reviewer Lens:** `egm-codebase-details`
* **Affected Scope:** Lines 335, 399, 427
* **Discrepancy Description:**  
  `LibraryServiceProvider.php` (Lines 38–41) dynamically schedules `library:refresh` daily at `00:30`. The operational scheduling verification checklist omits this command entirely.
* **Actionable Guidance:** Add `library:refresh` to the Phase 4 and Phase 7 schedule verification checklists alongside `subscriptionBill:cron`.

#### 9. PHPUnit 12 Migration Schema Incompatibility in `phpunit.xml`
* **Reviewer Lens:** `egm-codebase-details` & `egm-implementation-readiness`
* **Affected Scope:** Line 368
* **Discrepancy Description:**  
  `PHP_CODE/phpunit.xml` contains `<coverage processUncoveredFiles="true">`, which is deprecated and removed in PHPUnit 12, triggering immediate schema validation failure.
* **Actionable Guidance:** Supply the migrated XML snippet replacing `<coverage>` with `<source><include><directory suffix=".php">./app</directory></include></source>`.

#### 10. Open-Ended Laravel 13 Framework Breaking Change Directives
* **Reviewer Lens:** `egm-implementation-readiness`
* **Affected Scope:** Phase 3 (§9, Lines 275–288)
* **Discrepancy Description:**  
  Cache class serialization allowlists (`config/cache.php`), session serialization settings (`config/session.php`), and upsert unique-key arguments are presented as open-ended investigation tasks without concrete configuration keys or code snippets.
* **Actionable Guidance:** Provide explicit configuration diffs for `config/cache.php` and `config/session.php`, and list the audited files containing `upsert()`.

#### 11. Unresolved Developer Dependency Decision (`laravel-debugbar`)
* **Reviewer Lens:** `egm-implementation-readiness`
* **Affected Scope:** Line 253
* **Discrepancy Description:** Violates the Zero-Decision Rule by asking the developer to choose between updating Debugbar or removing it.
* **Actionable Guidance:** Make an unambiguous decision in the text: instruct the developer to run `composer remove --dev barryvdh/laravel-debugbar --no-update`.

#### 12. Omission of GitHub Actions CI Workflow Manifest
* **Reviewer Lens:** `egm-implementation-readiness`
* **Affected Scope:** Lines 375–381
* **Discrepancy Description:** Section 12.2 outlines CI requirements as conceptual bullets. No `.github/workflows/` directory exists. The implementer must invent the entire YAML workflow from scratch.
* **Actionable Guidance:** Provide the complete `.github/workflows/ci.yml` manifest directly in the plan.

#### 13. Misplaced Local Development Guidance in Production Cutover
* **Reviewer Lens:** `egm-style`
* **Affected Scope:** Lines 431–432
* **Discrepancy Description:** Notes regarding local Herd directory mapping are placed inside the production cutover checklist.
* **Actionable Guidance:** Relocate Herd notes to Phase 0 or Phase 1.

#### 14. Conversational Lecturing and Moralizing Tone
* **Reviewer Lens:** `egm-style`
* **Affected Scope:** Lines 192, 249, 253, 267, 296, 424
* **Discrepancy Description:** Uses patronizing phrases ("record the failure honestly", "Do not blindly update", "fake composer.lock edits", "indiscriminately call").
* **Actionable Guidance:** Rephrase into objective, neutral engineering constraints.

---

### 🟢 Nit Findings

#### 15. Baseline Snapshot & Metric SQL Queries Omitted
* **Reviewer Lens:** `egm-implementation-readiness`
* **Affected Scope:** Lines 198–200
* **Discrepancy Description:** Instructs capturing record counts across central and tenant tables without supplying the SQL query.
* **Actionable Guidance:** Provide a consolidated SQL count query.

#### 16. Web Server FPM Configuration Snippet Missing
* **Reviewer Lens:** `egm-implementation-readiness`
* **Affected Scope:** Lines 206–210, 425
* **Discrepancy Description:** References pointing vhosts to PHP 8.5 pools without supplying sample Nginx configuration blocks.
* **Actionable Guidance:** Provide a sample Nginx `fastcgi_pass` snippet.

#### 17. Dual Webhook Registration Across Web and API Routes
* **Reviewer Lens:** `egm-codebase-details`
* **Affected Scope:** Lines 277, 295, 343
* **Discrepancy Description:** Stripe and Razorpay webhooks are registered in both `routes/web.php` (subject to CSRF) and `routes/api.php` (bypasses CSRF).
* **Actionable Guidance:** Clarify the exact URL path expected by external payment providers.

#### 18. Wordiness, Redundancies, and Non-Imperative Phrasing
* **Reviewer Lens:** `egm-style`
* **Affected Scope:** Lines 155, 189, 206, 208, 212, 213, 247, 289, 320, 324, 329–331
* **Discrepancy Description:** Conversational storytelling and repetitive phrasing ("authorized", "real target binary").
* **Actionable Guidance:** Condense and prune wordy exposition.

