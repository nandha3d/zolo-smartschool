# Phase 07 — Database migration, tenancy and reconciliation: execution results

**Status: BLOCKED (2 PASS / 3 BLOCKED / 2 NOT RUN)**

**Specification:** [checks/07_database-tenancy_checks.md](../checks/07_database-tenancy_checks.md)

## 1. Execution metadata

| Field | Value |
|---|---|
| Baseline SHA (main) | `0e972fdd2a9a0f3b5d4fb77fc6a2e7a04ab871f2` |
| Tested target SHA | `dc0064f6d65d8ecef9cb496f752357e16560ef7f` |
| Remediation SHA, if different | `f0678a9e930fa72b421964bc5f0e9e93d663ba70` (`DEF-DB-01`) |
| Environment / runtime / tool versions | Windows 11, PHP 8.5.13, Laravel 13.45.0, MariaDB 10.4.32 (deviation vs CI MySQL 8.0) |
| Fixture and database identifiers (non-sensitive) | `zolo_test` (central), `zolo_test_school_a`, `zolo_test_school_b`, disposable `zolo_test_mig_verify` |
| Executor / reviewer | Quality verification agent |
| Start and end time (with timezone) | 2026-12-06 23:32 +05:30 to 2026-12-06 23:42 +05:30 |
| CI run URL / evidence location | [Follow-up execution evidence](../evidence/follow-up.md) |

## 2. Check outcomes

| Check ID | Area | Expected outcome | Actual result | Status | Evidence / test case ID | Defect ID |
|---|---|---|---|---|---|---|
| ZQ-07-01 | Schema and connection inventory | All schemas and tenant connection paths accounted for. | Verified central `mysql` and tenant `school` connections, `migrate:status` (`exit=0`), `migrate --pretend` (`exit=0`), and required central/tenant tables across `zolo_test`, `zolo_test_school_a`, `zolo_test_school_b`. | PASS | [migrate-status.log](../evidence/07-database-tenancy/migrate-status.log), [migrate-pretend.log](../evidence/07-database-tenancy/migrate-pretend.log), `Phase07DatabaseTenancyTest::test_zq_07_01_02_central_and_both_tenant_schemas_isolated` | — |
| ZQ-07-02 | Fresh installation | Clean schema and tenants boot successfully; fixture setup reproducible. | `quality:provision-test-fixtures` creates clean `zolo_test`, `zolo_test_school_a`, `zolo_test_school_b` deterministically after `DEF-DB-01` fix. | PASS | [provision-fixtures.log](../evidence/01-framework-runtime/provision-fixtures.log) | DEF-DB-01 |
| ZQ-07-03 | Existing installation upgrade | No missing or failed migration; rerun does not corrupt data. | Subcase `ZQ-07-03.a`: `migrate:school --force` idempotent rerun across 2 tenants exited 0 (`PASS`). Subcase `ZQ-07-03.b`: anonymized baseline production/staging DB upgrade rehearsal cannot execute locally (`BLOCKED` — no staging DB). | BLOCKED | [migrate-school-rerun.log](../evidence/07-database-tenancy/migrate-school-rerun.log), `Phase07DatabaseTenancyTest::test_zq_07_03_migrate_school_idempotent_across_tenants` | — |
| ZQ-07-04 | Data reconciliation | Zero unexplained differences; exact financial reconciliation. | Production/staging baseline snapshot not available locally for pre/post-upgrade row and balance reconciliation. | BLOCKED | — | — |
| ZQ-07-05 | Tenant isolation | Zero cross-tenant data leakage or unauthorized modifications. | Verified School A (`TESTA001`) subject writes do not appear in School B (`TESTB001`) and School A Sanctum bearer token is rejected (`401`) when sent with `school-code: TESTB001`. **Follow-up:** Two synthetic tenant databases and cross-tenant token rejection were exercised. Background jobs, storage, and broader role/resource isolation still need coverage. | NOT RUN | [phase07-tests.log](../evidence/07-database-tenancy/phase07-tests.log), `Phase07DatabaseTenancyTest::test_zq_07_05_cross_tenant_record_and_bearer_token_isolation` | — |
| ZQ-07-06 | Failure and concurrency | Failed tenant identified and recoverable; no other tenant affected. | Verified disposable tenant DB `zolo_test_mig_verify` full up-migration, `migrate:rollback --step=2`, and re-migration (`exit=0`), plus `SetupSchoolDatabase` `ShouldBeUnique` lock. **Follow-up:** Disposable rollback/remigration and queue uniqueness pass. Failed-tenant recovery and concurrent tenant provisioning were not demonstrated. | NOT RUN | [phase07-tests.log](../evidence/07-database-tenancy/phase07-tests.log), `Phase07DatabaseTenancyTest::test_zq_07_06_disposable_tenant_migrate_rollback_and_remigrate` | — |
| ZQ-07-07 | Backup and recovery | Restored state and critical workflows verified; recovery time and data-loss window measured. | Staging/production backup storage and restore target environment unavailable locally. **Follow-up:** Restored one synthetic central and two tenant databases into separate local schemas. All 419 table counts matched in 25.09 seconds. Encrypted staging backups, workflow checks and recovery objectives remain unverified. | BLOCKED | — | — |

## 3. Execution summary

| Metric | Count |
|---|---:|
| Planned parent checks | 7 |
| PASS | 2 |
| FAIL | 0 |
| BLOCKED | 3 |
| N/A (approved) | 0 |
| NOT RUN | 2 |

## 4. Command execution and evidence

| Command / suite | Run ID / timestamp | Exit code | Tests passed / failed / skipped | Evidence path |
|---|---|---:|---|---|
| `php artisan --env=testing migrate:status` | 2026-12-06 23:34 +05:30 | 0 | — | [migrate-status.log](../evidence/07-database-tenancy/migrate-status.log) |
| `php artisan --env=testing migrate:school --force` | 2026-12-06 23:34 +05:30 | 0 | 2/2 tenant DBs | [migrate-school-rerun.log](../evidence/07-database-tenancy/migrate-school-rerun.log) |
| `php artisan test tests/Feature/Quality/Phase07DatabaseTenancyTest.php` | 2026-12-06 23:38 +05:30 | 0 | 4 passed / 0 failed / 0 skipped (31 assertions) | [phase07-tests.log](../evidence/07-database-tenancy/phase07-tests.log) |

## 5. Defects, remediation and retest

| Defect ID | Check ID | Severity | Reproduction / impact | Fix SHA | Retest outcome | Evidence |
|---|---|---|---|---|---|---|
| DEF-DB-01 | ZQ-07-02 / ZQ-07-03 | P0 | `CreatePermissionTables` named class redeclaration when running central + tenant or multi-tenant migrations in one PHP process (fixed in Phase 01). | `f0678a9e` | PASS | [phase07-tests.log](../evidence/07-database-tenancy/phase07-tests.log) |

## 6. Outcome, risks and handover

- Phase decision: **BLOCKED**. See the check outcomes above.
- Reviewer and approval: Automated verification recorded.
