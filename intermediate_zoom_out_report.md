# Stage 8: Intermediate Zoom Out Review Report

**Target Document:** `zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md`  
**Scope:** Full Document (Lines 1–521)  
**Standard:** Zoom-Out & Architectural Simplicity (`zoom-out-standard.md`)  
**Auditor:** `egm-zoom-out` (Skeptical Architect)  
**Execution Preset:** Consolidated Report (Uninterrupted Full Flow)  

---

## 1. Executive Viability Assessment

**Is the proposed Laravel 13 & PHP 8.5 upgrade viable when factoring in the discovered blockers?**

**Verdict: Conditionally Viable, but architecturally flawed as currently written.**

The foundational motivation (moving to an active, secure framework and runtime) is sound. However, the runbook as drafted attempts an atomic, all-or-nothing cutover while simultaneously introducing architectural hazards, ignoring critical missing execution mechanics, and permitting an in-app RCE backdoor to remain operational:
1. **Queue Starvation**: Inflating global database queue `retry_after > 3600s` to accommodate the 28-minute `SetupSchoolDatabase` job will cripple normal transactional queues (emails, receipts, notifications) across the entire platform.
2. **In-App RCE Backdoor**: The runbook obsesses over runtime PHP engine CVEs while tolerating `SystemUpdateController`, which extracts uploaded ZIP files and runs `require()` on unvetted PHP files in production.
3. **Missing Tenant Migration CLI Command**: The guide warns against running `artisan migrate --force`, but provides zero CLI command or script to execute migrations across existing school schemas. In the codebase, tenant migrations are only triggered programmatically inside `SchoolDataService` and `DatabaseBackupController`. Without an orchestration command, operators cannot migrate existing schools during cutover.
4. **Fragile Big-Bang Coupling**: Hardcoding `"php": ">=8.5.12 <8.6"` into `composer.json` conflates deployment runtime policies with package solver dependencies, precluding clean staging triage and developer portability.

With the architectural corrections detailed below, the upgrade becomes viable, minimal, and safe.

---

## 2. Prioritized Findings

### 🔴 Blocker Findings

#### 1. Queue Starvation via Global `retry_after` Inflation vs. Dedicated Queue Segregation
* **Severity:** Blocker
* **Affected Scope:** Section 5 (Line 144) & Section 10.3 (Lines 327–336)
* **Simplicity Rationale:**  
  The guide recognizes that `SetupSchoolDatabase` takes ~28 minutes to run tenant migrations against a new database, clashing with the default `retry_after = 90` in `config/queue.php`. The runbook’s proposed solution—globally increasing the database queue `retry_after` beyond 3600 seconds—is an over-engineered and destructive compromise. If any routine worker crashes or a transient job fails (fee receipts, attendance SMS, welcome emails), that job remains locked and invisible in the queue for over an hour.
* **Architectural Recommendation:**  
  Apply the principle of separation of concerns. Do not alter the global `default` queue retry latency. Instead, isolate tenant provisioning to a dedicated queue (e.g., `provisioning`) running on a dedicated worker with its own timeout profile (`--timeout=3600`, `retry_after=3660`), keeping the transactional application queue on tight, responsive retries (`retry_after=90`, `--timeout=60`). Longer term, replace the 28-minute migration job with template database snapshot cloning (`CREATE DATABASE ... TEMPLATE` or base schema SQL dump).

#### 2. Administrative RCE Backdoor Retained in a "Security Upgrade"
* **Severity:** Blocker
* **Affected Scope:** Table 2.3 (Line 74), Section 5 (Line 142), Section 13.3 (Line 437)
* **Simplicity Rationale:**  
  The document titles itself a "Security Upgrade Runbook" aimed at mitigating PHP remote code execution CVEs (CVE-2026-109618/19). Yet, it allows `SystemUpdateController` to remain in the codebase with a vague recommendation to "Disable in production or replace with signed, reviewed deployment." In `SystemUpdateController::update()`, uploaded ZIP archives are extracted directly over the codebase and executed via `require($ver_file1)`. Leaving an unverified in-app PHP code execution vector in production while contorting Composer solver constraints over an engine patch level is an architectural contradiction.
* **Architectural Recommendation:**  
  Establish a hard architectural invariant: in-app file uploads must never modify source code. Permanently decommission `SystemUpdateController` in production (delete the route or enforce `abort_if(app()->isProduction(), 404)`). All code deployments must be strictly managed out-of-band via Git and CI/CD pipelines.

#### 3. Omission of Tenant Migration Orchestration CLI Command
* **Severity:** Blocker
* **Affected Scope:** Section 2.1 (Lines 45–46), Section 10.2 (Lines 318–326), Section 13.2 (Line 424)
* **Simplicity Rationale:**  
  The runbook insists that tenant migrations (`database/migrations/schools/`) are completely distinct from central migrations (`database/migrations/`) and sternly instructs: *"Run only approved, verified central and tenant migration commands (tenant migrations are separate) with explicit DB selection. Do not indiscriminately call `php artisan migrate --force` on the wrong default DB"*. However, the document fails to provide the actual command or syntax to migrate existing tenant databases. In the codebase, there is no `php artisan schools:migrate` command; migrations are only run dynamically via `SchoolDataService::createDatabaseMigration`. An operator following this runbook is physically blocked during production cutover.
* **Architectural Recommendation:**  
  Provide an explicit, lightweight Artisan orchestration command or tenant loop script in the runbook. For example:
  ```bash
  php artisan migrate --database=school --path=database/migrations/schools --force
  ```
  Clearly document how the tenant connection is selected and iterated across all registered schools in the central database.

---

### 🟡 Major Findings

#### 4. Rigid Manifest Coupling (`>=8.5.12`) & Missing Staged Alternatives
* **Severity:** Major
* **Affected Scope:** Section 1 (Lines 10–14), Section 3 (Lines 83–84), Section 8.1 (Lines 234–248)
* **Simplicity Rationale:**  
  Hardcoding `"php": ">=8.5.12 <8.6"` directly inside `composer.json` conflates platform packaging with deployment runtime governance. Standard Composer manifests declare language syntax capability (`^8.4|^8.5`), whereas hyper-specific patch constraints (`.12`) belong in container tags, server provisioning manifests, and CI preflight scripts. Furthermore, forcing a simultaneous "big-bang" jump across both the framework (Laravel 12 → 13) and runtime (PHP 8.2/8.4 → 8.5) doubles regression triage complexity when issues emerge in legacy extensions or serialization.
* **Architectural Recommendation:**  
  Keep standard semantic language constraints in `composer.json` (`"php": "^8.4|^8.5"`), enforcing PHP 8.5.12+ via CI checks, deployment preflight verification, and `config/installer.php`. Formally document a staged alternative in an `Alternatives Considered` section: verifying Laravel 13 on PHP 8.4 in staging first allows isolating framework-specific regressions before switching the production runtime engine.

#### 5. Scope Inflation: Whole-Application Test Suite Gating an Urgent Framework Patch
* **Severity:** Major
* **Affected Scope:** Section 12.1–12.3 (Lines 365–403, Acceptance Matrix C01–C15)
* **Simplicity Rationale:**  
  Repository inspection reveals that existing automated test coverage is near-zero outside timetable generation (`TimetableV2GenerationTest`). Demanding that the upgrade team build comprehensive automated regression suites covering all 15 acceptance domains (hostel, canteen, library, photobooth, fees, transport) before executing the framework upgrade violates YAGNI. It transforms an urgent framework bump into a months-long legacy modernization effort.
* **Architectural Recommendation:**  
  Right-size the upgrade gate: require automated coverage strictly for framework boot, multi-tenant database isolation, Sanctum authentication, and core fee/webhook reconciliation. Relegate peripheral add-on checks (canteen, hostel, photo booth) to targeted manual UAT scripts during the staging rehearsal.

#### 6. Phantom Package Constraints & Unaddressed Abandoned WebSocket Stack
* **Severity:** Major
* **Affected Scope:** Section 4 (Lines 102, 116), Section 5 (Line 147)
* **Simplicity Rationale:**  
  1. Section 4 dictates upgrading `laravel/tinker` to `^3.0`. Tinker 3 does not exist (Tinker is maintained on the `^2.10` track, as seen in `PHP_CODE/composer.json`).
  2. Section 4 notes `cboden/ratchet` (`0.4.x-dev`) merely as "Review". Ratchet 0.4.x is unmaintained and contains deprecated property declarations and event signatures that emit fatal errors or deprecation noise under PHP 8.5. Marking it as non-blocking while blocking on dev-only tools like Debugbar is an inverted priority.
* **Architectural Recommendation:**  
  Correct `laravel/tinker` constraint to `^2.10`. Evaluate `cboden/ratchet` actively: either verify its runtime stability under PHP 8.5 E_ALL error reporting or decommission it in favor of Laravel 13 native broadcasting (e.g., Laravel Reverb).

---

### 🟢 Nit Findings

#### 7. Process Sprawl: Proliferation of Markdown Artifacts
* **Severity:** Nit
* **Affected Scope:** Section 15 (Lines 455–467)
* **Simplicity Rationale:**  
  Mandating six separate markdown tracking files (`baseline.md`, `dependency-matrix.md`, `security-findings.md`, `migration-matrix.md`, `uat-signoff.md`, `deployment.md`) inside `docs/upgrade/` creates redundant paperwork. Git commit logs, Pull Request descriptions, and automated CI summaries already provide an auditable single source of truth.
* **Architectural Recommendation:**  
  Consolidate the documentation deliverables into the PR template and a single staging signoff document.

#### 8. Altitude Drops into Trivial Terminal Scripting
* **Severity:** Nit
* **Affected Scope:** Section 6.1 (Lines 157–163), Section 6.2 (Lines 169–190), Section 7 (Lines 217–224)
* **Simplicity Rationale:**  
  The guide clutters high-altitude architectural strategy with tutorial-level shell commands (`git checkout main`, `git pull`, `php -v`, `npm -v`, `npm ci`, and inline `php -r` snippets). This distracts readers from structural principles, database safety, and tenant invariants.
* **Architectural Recommendation:**  
  Replace verbose terminal command lists with concise prerequisite checklists and exit criteria.

