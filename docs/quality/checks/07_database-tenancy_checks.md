# Phase 07 — Database migration, tenancy and reconciliation

**Priority:** P0  
**Prerequisites:** 01; coordinate 03, 04, 08  
**Results file:** [results/07_database-tenancy_results.md](../results/07_database-tenancy_results.md)

## Objective

Verify database migration, tenancy and reconciliation with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

Previous sign-off left staging database dry-run unchecked. Do not run migrate:fresh, destructive SQL or bulk tenant operations against customer databases.

These are historical review observations, not fresh test results. Recheck the current branch before execution.

## Execution rules (apply to every phase)

- Work on `upgrade/laravel13-php85` or an approved remediation branch; record baseline `main` SHA and target SHA. Do not merge or deploy to production without approval.
- Use disposable databases, synthetic student/staff data, test credentials and authorized staging services. Never run destructive commands against customer databases. Redact evidence and never store secrets or personal data in reports.
- Read existing specs, implementation, tests and configuration first. Commands are examples to run from the stated directory; install/configure missing tools deliberately. Do not claim an example command already exists as a repo script.
- Establish baseline behavior, execute positive/negative and relevant permission/tenant/failure cases, record actual outcome, fix defects, retest and rerun affected regression suites.
- Preserve approved API contracts, feature parity and global UI. Do not remove features, weaken assertions, bypass checks or fabricate results to obtain a green pipeline.
- Status values: `NOT RUN`, `PASS`, `FAIL`, `BLOCKED`, `N/A`. `N/A` requires evidence and approval; `BLOCKED` remains unresolved. A phase passes only when all mandatory applicable checks pass and any exclusions are approved.
- Attach reproducible evidence to the exact tested commit; report the first failed run and post-fix run separately. Do not overwrite failures with a success narrative.

## Check matrix

| Check ID | Area | Execution instructions | Expected outcome / acceptance |
|---|---|---|---|
| ZQ-07-01 | Schema and connection inventory | Identify central and tenant database configurations, migrations, tables, indexes and foreign keys; record MySQL version and SQL modes. | All schemas and tenant connection paths accounted for. |
| ZQ-07-02 | Fresh installation | Provision isolated central and at least two tenant databases with deterministic test fixtures; run migrations and seeders. | Clean schema and tenants boot successfully; fixture setup reproducible. |
| ZQ-07-03 | Existing installation upgrade | Clone/anonymize baseline data, capture pre-upgrade snapshot, run actual central and tenant migrations in staging, rerun safe migration command. | No missing or failed migration; rerun does not corrupt data. |
| ZQ-07-04 | Data reconciliation | Compare record counts, business keys, orphans, duplicate records, student/staff data, marks, fees, receipts, payroll, balances and attendance; identify approved transforms. | Zero unexplained differences; exact financial reconciliation. |
| ZQ-07-05 | Tenant isolation | Use at least two schools with overlapping record IDs and different users; test read/write, export, file, cache, queue and token operations across schools. | Zero cross-tenant data leakage or unauthorized modifications. |
| ZQ-07-06 | Failure and concurrency | Simulate provisioning/migration failure, duplicate jobs, partial outage, parallel tenant switching and connection reuse. | Failed tenant identified and recoverable; no other tenant affected. |
| ZQ-07-07 | Backup and recovery | Rehearse encrypted central/tenant backups and restore into separate environment; compare records and run smoke tests. | Restored state and critical workflows verified; recovery time and data-loss window measured. |

## Execution commands

```bash
cd PHP_CODE
php artisan migrate:status
php artisan migrate --pretend
php artisan list
# Discover actual tenant migration command options before using:
php artisan help migrate:school
# Execute real migrations only in approved disposable/staging clones.
```

## Mandatory evidence

Redacted schema diff; migration logs; before/after counts and reconciliation; tenant isolation report; backup checksums and restore evidence.

Store sanitized evidence under `docs/quality/evidence/07-database-tenancy/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
