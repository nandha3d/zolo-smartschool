# Goldfish Annotated Review Report

**Target:** `zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md` (Full Document)  
**Status:** resolved (All 26 findings resolved and applied via Option 1)  

---

## Prioritized Findings & AI Suggestions

### 🔴 Blocker Findings

#### 1. Multi-Tenant Migration Execution CLI Commands and Automation Script [`egm-implementation-readiness` / `egm-comprehension` / `egm-zoom-out`] - Severity: Blocker
* **Affected Scope:** [Lines 318–326](file:///d:/PROJECTS/WEBSITES/zolo-smartschool/zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md#L318-L326) (Section 10.2) & [Line 424](file:///d:/PROJECTS/WEBSITES/zolo-smartschool/zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md#L424) (Section 13.2)
* **Discrepancy Description:** The runbook strictly separates central migrations (`database/migrations/`) from tenant migrations (`database/migrations/schools/`), but provides zero CLI command or automation script to migrate existing tenant databases. In the codebase, tenant migrations are only triggered programmatically inside `SchoolDataService`.
* ***AI Suggestion:*** `PROPOSE FIX` (Applied)
* ***Resolution:*** Section 10.2 and Section 13.2 have been updated with the explicit tenant migration iteration command and automation script.

---

#### 2. Isolate Tenant Provisioning Queue (`tenants-provisioning`) & Enforce Concurrency Locking [`egm-inventive-catalyst` / `egm-design` / `egm-implementation-readiness`] - Severity: Blocker
* **Affected Scope:** [Line 144](file:///d:/PROJECTS/WEBSITES/zolo-smartschool/zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md#L144) (Section 5) & [Lines 327–336](file:///d:/PROJECTS/WEBSITES/zolo-smartschool/zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md#L327-L336) (Section 10.3)
* **Discrepancy Description:** `SetupSchoolDatabase.php` runs tenant migrations for ~28 minutes. Bumping global `retry_after > 3600s` on the database queue starves standard transactional jobs (emails, SMS, receipts), delaying transient failure recovery for over an hour.
* ***AI Suggestion:*** `PROPOSE FIX` (Applied)
* ***Resolution:*** Section 10.3 updated with dedicated `provisioning` queue configuration in `config/queue.php`, isolated worker profile (`--timeout=3600`, `retry_after=3660`), and `ShouldBeUnique` locking on `SetupSchoolDatabase.php`.

---

#### 3. Permanently Decommission In-App RCE Backdoor (`SystemUpdateController`) and Web SQL Restores [`egm-design` / `egm-zoom-out` / `egm-comprehension`] - Severity: Blocker
* **Affected Scope:** [Line 74](file:///d:/PROJECTS/WEBSITES/zolo-smartschool/zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md#L74), [Lines 139, 142](file:///d:/PROJECTS/WEBSITES/zolo-smartschool/zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md#L139-L142) (Section 5), [Line 437](file:///d:/PROJECTS/WEBSITES/zolo-smartschool/zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md#L437) (Section 13.3)
* **Discrepancy Description:** `SystemUpdateController` extracts uploaded ZIP archives and directly executes `require($ver_file1)`, creating an unvetted administrative RCE backdoor.
* ***AI Suggestion:*** `PROPOSE FIX` (Applied)
* ***Resolution:*** Sections 5 and 13.3 updated to mandate permanent production decommissioning of `SystemUpdateController` (`abort_if(app()->isProduction(), 404);` and route deprecation) and disabling web-based raw SQL restores.

---

#### 4. Fix Comparator Flaw in Local Wizard Installer (`packages/laravel-wizard-installer`) [`egm-implementation-readiness` / `egm-codebase-details`] - Severity: Blocker
* **Affected Scope:** [Line 251](file:///d:/PROJECTS/WEBSITES/zolo-smartschool/zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md#L251) (Section 8.1)
* **Discrepancy Description:** `packages/laravel-wizard-installer/src/RequirementChecker.php` hardcodes strict `>` in `version_compare(PHP_VERSION, $argument, '>')`. Setting `'check' => 'php:8.5.12'` on PHP 8.5.12 evaluates to `false` and hard-fails preflight.
* ***AI Suggestion:*** `PROPOSE FIX` (Applied)
* ***Resolution:*** Section 8.1 updated with explicit diff patching `RequirementChecker.php` to `>=` and dictionary configuration for `config/installer.php`.

---

#### 5. Fix Non-Existent Scheduled Command & Multi-Tenant Token Pruning Drift [`egm-codebase-details` / `egm-implementation-readiness`] - Severity: Blocker
* **Affected Scope:** [Line 335](file:///d:/PROJECTS/WEBSITES/zolo-smartschool/zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md#L335) (Section 10.3)
* **Discrepancy Description:** Line 335 directs validating `tokens:prune-expired`. This command does not exist in Laravel Sanctum or the codebase (Sanctum provides `sanctum:prune-expired`). `app/Console/Kernel.php` schedules `tokens:prune-expired`, which throws an undefined command error.
* ***AI Suggestion:*** `PROPOSE FIX` (Applied)
* ***Resolution:*** Section 10.4 updated with explicit diff for `app/Console/Kernel.php` to call `sanctum:prune-expired`.

---

#### 6. Structure Mandatory Sections: Goals/Non-Goals, Alternatives Considered, Risks & Mitigations [`egm-structural` / `egm-design`] - Severity: Blocker
* **Affected Scope:** Sections 1, 3, 5 ([Lines 10–29, 78–94, 128–150](file:///d:/PROJECTS/WEBSITES/zolo-smartschool/zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md#L10-L29))
* **Discrepancy Description:** Conflates goals and constraints in Section 1, lacks an `Alternatives Considered` section, and scatters risks across tables.
* ***AI Suggestion:*** `PROPOSE FIX` (Applied)
* ***Resolution:*** Document refactored into segregated `### 1.1 Goals` and `### 1.2 Non-Goals`, dedicated `## 3. Alternatives Considered & Trade-Off Analysis` section, and formal `## 5. Security Invariants & Threat Mitigation` table.

---

#### 7. Replace Narrative Rollback Advice with Executable Shell Commands [`egm-implementation-readiness` / `egm-inventive-catalyst`] - Severity: Blocker
* **Affected Scope:** [Lines 443–454](file:///d:/PROJECTS/WEBSITES/zolo-smartschool/zolo_smartschool_laravel_12_to_13_php_8_5_upgrade_guide.md#L443-L454) (Section 14)
* **Discrepancy Description:** Section 14 consists entirely of narrative text without copy-pasteable CLI commands for maintenance mode, database schema restoration, or service restarts.
* ***AI Suggestion:*** `PROPOSE FIX` (Applied)
* ***Resolution:*** Section 14 replaced with a numbered, copy-pasteable operational runbook with exact shell commands.

---

### 🟡 Major Findings & 🟢 Nits (Resolved)
All remaining Major findings (M01–M12) and Nits (N01–N07) have been directly integrated into the runbook, including:
* Caching `APISwitchDatabase` tenant lookup (`M01`).
* Cryptographic Sanctum token binding (`M02`).
* Exact `VerifyCsrfToken` → `PreventRequestForgery` diff (`M03`).
* Decoupled `"php": "^8.4|^8.5"` in `composer.json` (`M04`).
* Right-sized automated CI vs manual UAT matrix (`M05`).
* Complete package matrix with Tinker `^2.10` and `konekt/html` (`M06`).
* Scheduled task `library:refresh` added to verification (`M07`).
* PHPUnit 12 `<source><include>` XML schema update (`M08`).
* Complete `.github/workflows/ci.yml` manifest supplied (`M09`).
* Tenant cohort migration strategy to eliminate unbounded downtime (`M10`).
* Inbound payment webhook maintenance bypass secret (`M11`).
* Style, tone, and layout standardization (`M12`).
* Baseline test isolation excluding mutating timetable tests (`N01`).
* Baseline SQL record count queries supplied (`N06`).
* Sample Nginx PHP 8.5 FastCGI configuration snippet supplied (`N07`).

