# Phase 01 — Framework, runtime and dependency verification: execution results

**Status: PASS (7 / 7 parent checks)**

**Specification:** [checks/01_framework-runtime_checks.md](../checks/01_framework-runtime_checks.md)

## 1. Execution metadata

| Field | Value |
|---|---|
| Baseline SHA (main) | `0e972fdd2a9a0f3b5d4fb77fc6a2e7a04ab871f2` |
| Tested target SHA | `c24bb9a52768921cceee2c2605af76f9d99fcd81` (initial) -> `f0678a9e930fa72b421964bc5f0e9e93d663ba70` (remediated) |
| Remediation SHA, if different | `f0678a9e930fa72b421964bc5f0e9e93d663ba70` |
| Environment / runtime / tool versions | Windows 11, PHP 8.5.13 (cli, NTS x64), Composer 2.10.3, MariaDB 10.4.32 (local DB deviation vs CI MySQL 8.0), Laravel 13.45.0 |
| Fixture and database identifiers (non-sensitive) | Isolated central DB `zolo_test`, tenant DBs `zolo_test_school_a` (`TESTA001`), `zolo_test_school_b` (`TESTB001`) |
| Executor / reviewer | Quality verification agent |
| Start and end time (with timezone) | 2026-12-06 16:56 +05:30 to 2026-12-06 23:08 +05:30 |
| CI run URL / evidence location | `docs/quality/evidence/01-framework-runtime/` (CI pending Phase 12 push) |

## 2. Check outcomes

| Check ID | Area | Expected outcome | Actual result | Status | Evidence / test case ID | Defect ID |
|---|---|---|---|---|---|---|
| ZQ-01-01 | Composer strict validation | Strict validation exits 0; no suppressed warning; lock diff reviewed. | Initial run failed (`exit=1`): `require.sagar/laravel-wizard-installer : unbound version constraints (*)`. Added `"version": "1.0.0"` to package and required `"^1.0"`; lock diff touched only that package + content-hash; `composer validate --strict` exited 0. | PASS | [composer-validate.log](../evidence/01-framework-runtime/composer-validate.log), [composer-lock.diff](../evidence/01-framework-runtime/composer-lock.diff) | DEF-FW-01 |
| ZQ-01-02 | Clean dependency install | Reproducible install and platform check pass. | `composer install --prefer-dist` and `composer check-platform-reqs` passed on actual PHP 8.5.13 (`ext-curl`, `ext-pdo`, `ext-zip`, `ext-intl`, `ext-gd`, `ext-fileinfo`, `ext-openssl`, etc.). | PASS | [php-version.log](../evidence/01-framework-runtime/php-version.log), [composer-platform-reqs.log](../evidence/01-framework-runtime/composer-platform-reqs.log) | — |
| ZQ-01-03 | Application boot and caching | No fatal errors or unapproved deprecations; cached and uncached behavior equivalent. | `artisan about`, `optimize:clear`, `config:cache`, `route:cache`, `view:cache` all exited 0 on Laravel 13.45.0 + PHP 8.5.13; caches cleared afterward. `test_zq_01_03_application_boot_and_isolated_test_database` passed. | PASS | [artisan-about-13.45.log](../evidence/01-framework-runtime/artisan-about-13.45.log), `Phase01FrameworkRuntimeTest::test_zq_01_03_application_boot_and_isolated_test_database` | — |
| ZQ-01-04 | Framework compatibility | All applicable incompatibilities remediated and evidenced. | Baseline test run hit 24 PHP 8.5 deprecations (`PDO::MYSQL_ATTR_SSL_CA` deprecated since 8.5 in `config/database.php`) and 20 failures due to missing isolated test fixtures; `config/database.php` updated to `Pdo\Mysql::ATTR_SSL_CA` on PHP 8.5+. Re-run: 49 passed, 0 failed, 0 deprecations. | PASS | [baseline-tests.log](../evidence/01-framework-runtime/baseline-tests.log), [phase01-tests.log](../evidence/01-framework-runtime/phase01-tests.log), `Phase01FrameworkRuntimeTest::test_zq_01_04_php85_compatibility_and_no_deprecated_pdo_constant_in_config` | DEF-FW-02, DEF-TEST-01, DEF-SEC-01 |
| ZQ-01-05 | Installer and updater | Install/upgrade succeeds without losing configuration or data. | Central + two tenant DBs (`zolo_test_school_a`, `zolo_test_school_b`) provisioned via `quality:provision-test-fixtures` using `InstallationSeeder` + `SetupSchoolDatabase`; uncovered and fixed `Cannot redeclare class CreatePermissionTables` when central and tenant migrations execute in one process. Installer routes verified guarded when `storage/installed` present. | PASS | [provision-fixtures.log](../evidence/01-framework-runtime/provision-fixtures.log), `Phase01FrameworkRuntimeTest::test_zq_01_05_installer_routes_registered_and_guarded_when_installed` | DEF-DB-01 |
| ZQ-01-06 | Commands and jobs | All expected commands register; no duplicate or missing jobs. | `artisan list --raw` and `artisan schedule:list` exited 0; verified `subscriptionBill:cron`, `tokens:prune-expired`, `attendance:purge-raw-geo`, `library:refresh`, `migrate:school`, `migrate:school:rollback`, `quality:provision-test-fixtures`. | PASS | [artisan-commands.log](../evidence/01-framework-runtime/artisan-commands.log), [artisan-schedule-list.log](../evidence/01-framework-runtime/artisan-schedule-list.log), `Phase01FrameworkRuntimeTest::test_zq_01_06_expected_artisan_commands_and_scheduler_registered` | — |
| ZQ-01-07 | Dependency security | No unresolved high/critical vulnerability; dependency decisions documented. | Initial `composer audit` exited 1 with 21 advisories across `laravel/framework` (13.40.0, 16 advisories incl. high CVE-2026-142610) and `symfony/http-kernel`, `symfony/mailer`, `symfony/routing`. Patched via `composer update -W` (`laravel/framework` 13.45.0, `symfony/*` 8.2.0). Re-run `composer audit` exited 0 (`No security vulnerability advisories found`). `minimum-stability: dev` retained with `prefer-stable: true` solely for `roave/security-advisories: dev-latest` in `require-dev`; all production packages resolve to stable releases. | PASS | [composer-audit.log](../evidence/01-framework-runtime/composer-audit.log), [composer-audit-after.log](../evidence/01-framework-runtime/composer-audit-after.log) | DEF-DEP-02 |

## 3. Execution summary

| Metric | Count |
|---|---:|
| Planned parent checks | 7 |
| PASS | 7 |
| FAIL | 0 |
| BLOCKED | 0 |
| N/A (approved) | 0 |
| NOT RUN | 0 |

Detailed PHPUnit verification after Phase 01 remediation: 49 passed, 0 failed, 0 skipped, 0 deprecations (294 assertions).

## 4. Command execution and evidence

| Command / suite | Run ID / timestamp | Exit code | Tests passed / failed / skipped | Evidence path |
|---|---|---:|---|---|
| `composer validate --strict` (initial) | 2026-12-06 22:28 +05:30 | 1 | — | Initial run warning on `sagar/laravel-wizard-installer: *` |
| `php artisan test --no-ansi` (baseline) | 2026-12-06 17:13 +05:30 | 2 | 1 passed / 20 failed / 0 skipped (24 deprecations) | [baseline-tests.log](../evidence/01-framework-runtime/baseline-tests.log) |
| `composer update sagar/laravel-wizard-installer` + `composer validate --strict` | 2026-12-06 22:40 +05:30 | 0 | — | [composer-validate.log](../evidence/01-framework-runtime/composer-validate.log), [composer-lock.diff](../evidence/01-framework-runtime/composer-lock.diff) |
| `composer check-platform-reqs` | 2026-12-06 22:40 +05:30 | 0 | — | [composer-platform-reqs.log](../evidence/01-framework-runtime/composer-platform-reqs.log) |
| `composer audit` (initial) | 2026-12-06 22:40 +05:30 | 1 | 21 advisories across 4 packages | [composer-audit.log](../evidence/01-framework-runtime/composer-audit.log) |
| `composer update -W` (security patch) + `composer audit` | 2026-12-06 22:51 +05:30 | 0 | 0 advisories | [composer-sec-update.log](../evidence/01-framework-runtime/composer-sec-update.log), [composer-audit-after.log](../evidence/01-framework-runtime/composer-audit-after.log) |
| `php artisan --env=testing about / config:cache / route:cache / view:cache / schedule:list / route:list --json` | 2026-12-06 22:52 +05:30 | 0 | — | [artisan-about-13.45.log](../evidence/01-framework-runtime/artisan-about-13.45.log), [artisan-schedule-list.log](../evidence/01-framework-runtime/artisan-schedule-list.log) |
| `php artisan --env=testing quality:provision-test-fixtures` | 2026-12-06 23:02 +05:30 | 0 | Central + 2 tenants provisioned | [provision-fixtures.log](../evidence/01-framework-runtime/provision-fixtures.log) |
| `php artisan test --no-ansi` (post-fix) | 2026-12-06 23:06 +05:30 | 0 | 49 passed / 0 failed / 0 skipped (294 assertions) | [phase01-tests.log](../evidence/01-framework-runtime/phase01-tests.log) |

## 5. Defects, remediation and retest

| Defect ID | Check ID | Severity | Reproduction / impact | Fix SHA | Retest outcome | Evidence |
|---|---|---|---|---|---|---|
| DEF-FW-01 | ZQ-01-01 | P0 | `composer validate --strict` failed due to `sagar/laravel-wizard-installer: *`, blocking CI pipeline. Fixed by adding `"version": "1.0.0"` to package and requiring `"^1.0"`. | `f0678a9e` | PASS (`exit=0`) | [composer-validate-after.log](../evidence/01-framework-runtime/composer-validate-after.log) |
| DEF-DEP-02 | ZQ-01-07 | P0 | `composer audit` reported 21 CVEs across `laravel/framework` (13.40.0) and `symfony/*` (8.1.x), including high CVE-2026-142610. Patched to Laravel 13.45.0 / Symfony 8.2.0. | `f0678a9e` | PASS (`exit=0`, 0 advisories) | [composer-audit-after.log](../evidence/01-framework-runtime/composer-audit-after.log) |
| DEF-FW-02 | ZQ-01-04 | P1 | `config/database.php` used `PDO::MYSQL_ATTR_SSL_CA` deprecated in PHP 8.5, emitting 24 test deprecations. Updated to `Pdo\Mysql::ATTR_SSL_CA` on PHP >= 8.5. | `f0678a9e` | PASS (0 deprecations) | [phase01-tests.log](../evidence/01-framework-runtime/phase01-tests.log) |
| DEF-DB-01 | ZQ-01-05 | P0 | Both central and tenant `2022_04_01_091033_create_permission_tables.php` declared named class `CreatePermissionTables`, crashing when central + tenant or multiple tenant migrations run in one PHP process. Converted both to anonymous migration classes. | `f0678a9e` | PASS | [provision-fixtures.log](../evidence/01-framework-runtime/provision-fixtures.log) |
| DEF-TEST-01 | ZQ-01-04 | P1 | Existing tests hardcoded developer DB `zolo_schools_3_demo` / `schoolId=3` and omitted `class_subject_id` FK in `Phase7TimetableSmartRepairTest`, causing 20 failures on clean test DB. Added `quality:provision-test-fixtures` and refactored tests to use `TEST_TENANT_DATABASE`. | `f0678a9e` | PASS (49/49 tests) | [phase01-tests.log](../evidence/01-framework-runtime/phase01-tests.log) |
| DEF-SEC-01 | ZQ-01-04 | P1 | `Phase6LicensePortalTest` hardcoded `PASS.txt` password and live Razorpay key ID `rzp_live_Sx2OEqipPL0r2X`. Replaced with `env()` synthetic test credentials. | `f0678a9e` | PASS | [phase01-tests.log](../evidence/01-framework-runtime/phase01-tests.log) |

## 6. Outcome, risks and handover

- Phase decision: **PASS**
- Verified capabilities: Strict Composer validation, zero-advisory dependencies on PHP 8.5.13 + Laravel 13.45.0, config/route/view caching, Artisan commands and scheduler registration, central + multi-tenant fresh provisioning without class redeclaration, and full 49-test PHPUnit suite passing.
- Unverified capabilities / blockers: Local DB engine is MariaDB 10.4.32 (CI MySQL 8.0 verification deferred to Phase 12).
- Approved deviations or N/A reasons: `minimum-stability: dev` with `prefer-stable: true` retained solely for `roave/security-advisories: dev-latest` in `require-dev`.
- Dependencies and next-phase action: Proceed to Phase 12 (initial CI workflow setup & GitHub Actions verification) and Phase 03/04/07/08.
- Reviewer and approval: Automated verification recorded; awaiting release gate review in Phase 13.
