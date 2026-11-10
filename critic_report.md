# Stage 7: Critic Review Report

**Target Document:** `zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md`  
**Scope:** `FeatureRange` (Lines 1–150)  
**Standard:** Feature Specification Standard (`feature-spec-standard.md`)  
**Execution Preset:** Consolidated Report (Uninterrupted Full Flow)  

---

## Reviewer Status

| Reviewer | Persona | Status |
| :--- | :--- | :--- |
| `egm-design` | Hostile Design Critic | Completed |
| `egm-structural` | Document Architect | Completed |
| `egm-style` | Technical Copy Editor | Completed |

---

## Executive Summary

Stage 7 evaluated the high-level specification against the **Feature Specification Standard**. While the runbook accurately captures existing repository artifacts and dependencies, the specification suffers from **critical architectural gaps, severe scalability bottlenecks, violations of the Alternatives Rule, structural omission of mandatory sections, and editorial inconsistencies**.

---

## Prioritized Findings

### 🔴 Blocker Findings

#### 1. Violation of the Alternatives Rule: Missing Staged Migration & Runtime Evaluation
* **Reviewer Lens:** `egm-design` & `egm-structural`
* **Affected Scope:** Lines 10–14, 18–28 (Section 1), 78–94 (Section 3)
* **Discrepancy Description:**  
  The specification mandates a high-risk "big-bang" jump: upgrading *both* the framework (Laravel 12 → 13) and runtime (PHP 8.2/8.4 → PHP 8.5.12) simultaneously in a single transition. Under the Feature Specification Standard, a specification MUST formally evaluate alternative architectures, upgrade trajectories, and rejected options with concrete trade-off analyses. The document completely lacks an `Alternatives Considered` section evaluating:
  1. **Decoupled Two-Phase Migration vs. Atomic Cutover**: Conflating PHP language engine changes with Laravel 13 core changes doubles the triage surface when regressions occur.
  2. **PHP 8.4 LTS Baseline vs. Bleeding-Edge PHP 8.5.12**: Laravel 13 officially supports PHP 8.4; security CVEs are backported across all active PHP branches. Mandating PHP 8.5.12 without evaluating third-party C-extensions and legacy library stability creates unnecessary deployment risk.
  3. **In-place VPS Modification vs. Blue/Green Immutable Staging**.
* **Actionable Guidance:** Add a dedicated `## Alternatives Considered` section evaluating decoupled two-phase migration, PHP 8.4 LTS as primary target vs fallback, and immutable blue/green deployments with concrete trade-offs.

#### 2. Scalability Bottleneck & Worker Starvation: Flawed Queue Timeout Fix
* **Reviewer Lens:** `egm-design`
* **Affected Scope:** Lines 39, 71, 144 (Section 5 & Section 2)
* **Discrepancy Description:**  
  `SetupSchoolDatabase.php` executes the entire tenant migration suite (~28 minutes). Line 144 identifies that `config/queue.php` has `retry_after = 90`, which causes a second worker to pick up the job mid-migration. However, the proposed resolution—globally bumping `retry_after > 3600s` on the database queue—starves the worker pool: any transient job failure (emails, fee receipts, SMS) will remain locked and invisible for over an hour. Furthermore, a 28-minute monolithic migration job holding MySQL locks risks connection drops and resource exhaustion.
* **Actionable Guidance:** Enforce queue segregation by isolating `SetupSchoolDatabase` to a dedicated `provisioning` queue with isolated workers (`--timeout=3600`, `stopwaitsecs=3660`), keeping the `default` queue on fast SLAs (`retry_after=90`, `--timeout=60`). Architect template-cloning (`mysqldump` snapshot template) to reduce tenant creation to sub-second provisioning.

#### 3. Unmitigated Security Invariants: Administrative RCE Backdoor & Raw SQL Restore
* **Reviewer Lens:** `egm-design`
* **Affected Scope:** Lines 74–75, 139, 142
* **Discrepancy Description:**  
  Line 142 flags `SystemUpdateController` as extracting uploaded ZIPs and directly executing unvetted PHP files via `require($ver_file1)`, yet only recommends "Disable in production or replace with signed, reviewed deployment." Line 139 notes that `DatabaseBackupController` executes raw SQL using `DB::unprepared()`. In a multi-tenant platform where the MySQL user has global `CREATE`/`DROP` permissions, leaving arbitrary PHP file-upload execution and raw SQL restoration in the web codebase completely invalidates the document's claim of being a "Security Upgrade".
* **Actionable Guidance:** Establish a hard security invariant: permanently decommission `SystemUpdateController` in production (remove routes or add `abort_if(app()->environment('production'), 404)`). Updates must only occur via version-controlled CI/CD. Deprecate web-based SQL upload and raw `DB::unprepared()`; database restores must be managed out-of-band via infrastructure snapshot tools.

#### 4. Missing Mandatory Sections: Segregated Goals, Non-Goals, and Risks & Mitigations
* **Reviewer Lens:** `egm-structural`
* **Affected Scope:** Section 1 (Lines 17–29) & Document Architecture (Lines 128–150)
* **Discrepancy Description:**  
  Section 1 conflates high-level goals, execution constraints, and out-of-scope boundaries into a single 10-point numbered list. The standard requires explicit, separate sections or subheadings for `Goals` and `Non-Goals`. Furthermore, critical hazards, security threats, and operational traps are scattered across inventory tables and loose paragraphs without a unified, structured `Risks and Mitigations` section detailing risk description, likelihood/severity, blast radius, and concrete mitigations.
* **Actionable Guidance:** Refactor Section 1 into explicit `### Goals` and `### Non-Goals` subsections. Consolidate scattered threat model items into a dedicated `## Risks and Mitigations` section.

#### 5. Editorial Non-Compliance: Informal Lecturing Tone & Subjective Admonitions
* **Reviewer Lens:** `egm-style`
* **Affected Scope:** Section 4 (Line 126) & Section 5 (Line 139)
* **Discrepancy Description:**  
  Line 126 employs an informal, lecturing tone ("Constraint discipline", "without need", "fake config.platform.php and call it validation", "real patched PHP 8.5"). Line 139 includes subjective commentary ("despite still using DB::unprepared") and an ambiguous noun cluster lacking actionable verbs.
* **Actionable Guidance:** Rewrite line 126 to: "Upgrade packages only when necessary to achieve Laravel 13 or PHP 8.5 compatibility. Do not mock runtime versions using config.platform.php; execute Composer dependency resolution and test suites against the target PHP 8.5 runtime." Standardize line 139 to: "Status: Implemented in repository. Verification: Validate HMAC verification, SQL parser statement filtering, table allowlists, archive size limits, and path traversal protections during backup restoration."

---

### 🟡 Major Findings

#### 6. Single Point of Failure (SPOF) & Connection Exhaustion in `APISwitchDatabase`
* **Reviewer Lens:** `egm-design`
* **Affected Scope:** Lines 38, 41, 147
* **Discrepancy Description:**  
  `APISwitchDatabase.php` executes an uncached query on the central `mysql` database for every mobile API request (`School::on('mysql')->where('code', $schoolCode)->first()`), followed by `DB::purge('school')` and `reconnect()`. Under peak mobile traffic, this destroys PDO connection reuse, exhausts MySQL `max_connections`, introduces high latency spikes, and turns the central database into an unmitigated Single Point of Failure.
* **Actionable Guidance:** Mandate persistent caching for school code resolution (e.g. `Cache::rememberForever("school:code:{$schoolCode}", ...)`) with invalidation listeners, and document connection pool caching rules to prevent per-request connection tearing.

#### 7. Unresolved Multi-Tenant Sanctum Token Isolation & IDOR Vulnerability
* **Reviewer Lens:** `egm-design`
* **Affected Scope:** Lines 41, 106, 147
* **Discrepancy Description:**  
  `personal_access_tokens` reside inside tenant databases. If token IDs overlap across schools or if tenant isolation fails during route dispatching, bearer tokens could be replayed across schools. The specification lists this in a threat model checklist but provides zero normative design specification, database schema invariant, or middleware assertions to mitigate it.
* **Actionable Guidance:** Specify normative architecture for Sanctum tokens: mandate cryptographic tenant binding (e.g. prefixing tokens with tenant hash or validating `tokenable_id` against the authenticated school context), and add automated regression tests verifying cross-tenant token replay returns `401 Unauthorized`.

#### 8. Incomplete Dependency Audit Matrix & Phantom Version Constraints
* **Reviewer Lens:** `egm-design`
* **Affected Scope:** Lines 95–127 (Section 4)
* **Discrepancy Description:**  
  `composer.json` declares production dependencies that are omitted from Table 4: `konekt/html` (`^6.8`), `guzzlehttp/guzzle` (`^7.9`), and `psr/simple-cache` (`^3.0`). Furthermore, Line 102 recommends upgrading `laravel/tinker` to `^3.0` (which does not exist; Tinker is on `^2.10`), and marks unmaintained `cboden/ratchet` (`0.4.x-dev`) merely as "Review" despite severe PHP 8.5 deprecation hazards.
* **Actionable Guidance:** Audit 100% of declared packages in `composer.json` in the matrix, correct `laravel/tinker` constraint to `^2.10`, and designate `cboden/ratchet` as an immediate blocker requiring replacement with a supported WebSocket engine (e.g., Laravel Reverb).

#### 9. Missing SLIs/SLOs, Resource Budgets & Backward-Compatible Rollback Architecture
* **Reviewer Lens:** `egm-design`
* **Affected Scope:** Lines 17–29 (Section 1), 78–94 (Section 3)
* **Discrepancy Description:**  
  The specification contains zero quantitative SLIs/SLOs (target API latency p95 < 200ms, max allowable maintenance downtime < 15 mins, zero dropped payment webhooks), zero compute/memory sizing for PHP 8.5 (OPcache JIT buffer sizing, FPM worker ceilings), and lacks an "Expand/Contract" migration rule ensuring schema changes are backward-compatible with Laravel 12 for immediate rollback.
* **Actionable Guidance:** Define explicit quantitative SLOs, server resource budgeting, and enforce the Expand/Contract migration pattern.

#### 10. Structural Asymmetry, Missing Section Headings, and Table Inconsistencies
* **Reviewer Lens:** `egm-structural`
* **Affected Scope:** Lines 1–16, 17–150 (Sections 1–5)
* **Discrepancy Description:**  
  Missing `## Overview` heading after H1; Sections 1, 3, 4, 5 use inline bold pseudo-headers rather than formal H3 subsections; Section 4 `Gate` column conflates gate statuses, verification tools, and test types; Section 5 intermittently applies bold status classifications.
* **Actionable Guidance:** Standardize heading hierarchies, elevate bold pseudo-headers to formal H3 subsections, and separate verification tool columns from release gate status columns in data tables.

#### 11. Editorial Non-Compliance: Subjective Claims, Narrative Filler, and Unquantified Thresholds
* **Reviewer Lens:** `egm-style`
* **Affected Scope:** Lines 19, 40, 47, 124, 138, 149
* **Discrepancy Description:**  
  Includes cross-project narrative filler (`ZoloERP`), uncalibrated assertions ("Legacy application structure works today; preserve it"), unquantified assertions ("Some coverage exists, but not enough"), colloquial jargon ("older webpack-era dependencies"), subjective evaluation ("no inappropriate wildcard"), and defensive negative imperatives ("Do not claim all vulnerabilities patched").
* **Actionable Guidance:** Drop `ZoloERP` clause; replace subjective phrases with objective, quantified engineering standards.

---

### 🟢 Nit Findings

#### 12. EOL Frontend JavaScript Stack Contradiction
* **Reviewer Lens:** `egm-design`
* **Affected Scope:** Lines 44, 73, 124
* **Discrepancy Description:** Postponing modernization of Vue 2.6 (EOL Dec 2023) and Mix in a document titled "Security Upgrade" requires an explicit security waiver.
* **Actionable Guidance:** Add an explicit Security Exception waiver for Vue 2 / Mix with compensatory controls (strict CSP headers).

#### 13. Markdown Link and Callout Syntax Gaps
* **Reviewer Lens:** `egm-structural`
* **Affected Scope:** Lines 4, 10–13, 91
* **Discrepancy Description:** Bare URLs without markdown links; decision blockquote uses generic `>` rather than GitHub-style `> [!IMPORTANT]`.
* **Actionable Guidance:** Format all links as `[Label](url)` and standardize callouts with `> [!IMPORTANT]`.

#### 14. Decorative Adverbs & Redundant Modifiers
* **Reviewer Lens:** `egm-style`
* **Affected Scope:** Lines 21, 25, 86–89, 104, 116, 122, 140, 144
* **Discrepancy Description:** Decorative adverbs ("correctly", "merely", "indiscriminately", "safely greater than").
* **Actionable Guidance:** Strip decorative adverbs and state technical requirements directly.

