# Phase 04 — Laravel backend, business logic and code quality

**Priority:** P0  
**Prerequisites:** 01; coordinate 03 and 07  
**Results file:** [results/04_backend_results.md](../results/04_backend_results.md)

## Objective

Verify laravel backend, business logic and code quality with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

Earlier review found eight feature test files and two unit test files. CI excluded tenant-mutating tests; no successful current run was observed.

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
| ZQ-04-01 | Backend inventory | Map controllers, services, models, repositories, middleware, policies, events/listeners, notifications, commands and jobs to features. | No untracked critical code or unexplained dead/placeholder handlers. |
| ZQ-04-02 | Unit and feature coverage | Expand existing tests for validation, calculations, model casts/relationships, state transitions, error paths and data writes. | All critical business rules have passing assertions, not just status-code checks. |
| ZQ-04-03 | Transactions and consistency | Test rollback on partial failure, simultaneous writes, locks, uniqueness, idempotency and duplicate job delivery. | No partial committed operations or inconsistent records. |
| ZQ-04-04 | Queue and event behavior | Use real test queue in integration suite as well as fakes; exercise retries, timeouts, failed jobs, replay and transaction boundaries. | Correct effects occur once; errors are observable and recoverable. |
| ZQ-04-05 | Middleware and service boot | Check middleware order, providers, settings helpers, session and cache scoping, exception handling, maintenance and licensing. | No auth bypass, stale configuration or cross-tenant contamination. |
| ZQ-04-06 | Static analysis | Configure Larastan/PHPStan and Pint; inspect new violations and security-sensitive legacy paths; no blanket suppression. | Agreed static-analysis gate passes; baseline exceptions documented. |
| ZQ-04-07 | Excluded test suites | Identify tenant-mutating tests and any skips/incomplete tests; run them in separately provisioned disposable central and tenant databases. | No required test remains silently skipped or excluded. |
| ZQ-04-08 | Financial calculation rules | Verify fees, discounts, refunds, payroll, invoices, GST and rounding against independent fixtures, not implementation-derived expected values. | Exact reconciliation in smallest currency unit; no unauthorized adjustments. |

## Execution commands

```bash
cd PHP_CODE
php artisan test
php artisan schedule:list
# After adding/configuring compatible tools:
vendor/bin/phpstan analyse
vendor/bin/pint --test
```

## Mandatory evidence

PHPUnit JUnit output; coverage report; static analysis logs; inventory and test-to-rule mapping; excluded suite output.

Store sanitized evidence under `docs/quality/evidence/04-backend/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
