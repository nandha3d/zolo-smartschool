# Phase 03 — API and backward compatibility

**Priority:** P0  
**Prerequisites:** 01; coordinate 02, 06, 07  
**Results file:** [results/03_api-contracts_results.md](../results/03_api-contracts_results.md)

## Objective

Verify api and backward compatibility with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

api.php and web.php route reference line counts are not actual endpoint totals. Runtime inventory is required.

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
| ZQ-03-01 | Runtime endpoint inventory | Export actual registered routes from baseline/target, including package/add-on routes; capture methods, paths, names, middleware, controllers and API versions. | Every removed/changed endpoint has approved migration or backward-compatible handling. |
| ZQ-03-02 | Consumer mapping | Trace web calls and both Flutter apps to API endpoints, request fields, response shapes, auth and errors; use released app versions if available. | No orphan client calls; existing supported app contracts pass. |
| ZQ-03-03 | Contract and schema | Create/validate versioned OpenAPI definitions from observed behavior; compare response types, nullability, pagination, enum and status codes. | No unapproved breaking changes; contract checks are executable. |
| ZQ-03-04 | Positive and negative tests | For each endpoint cover valid requests, missing/invalid input, nonexistent resources, invalid methods and application error cases. | Correct status, schema and side effects; no unexpected 5xx. |
| ZQ-03-05 | Authentication and authorization | Check missing, expired and revoked tokens; permissions, school status, parent-child binding and cross-tenant records. | No unauthorized read/write or data leakage. |
| ZQ-03-06 | Concurrency and retry | Test repeated submissions, duplicate payments/events, simultaneous writes, pagination stability and throttling. | No duplicate business effects or lost updates; expected limits enforced. |
| ZQ-03-07 | Files and errors | Validate MIME/size, private access, signed URLs, uploads/downloads; confirm safe error response and correlation IDs where implemented. | No unauthorized file access, raw stack traces or sensitive data in responses. |

## Execution commands

```bash
cd PHP_CODE
php artisan route:list --json
php artisan route:list --path=api -v
php artisan test
# After configuring contract tooling: run the versioned OpenAPI contract suite.
```

## Mandatory evidence

Baseline/target route exports; API matrix; OpenAPI diff; request/response fixtures with redaction; test logs and coverage by endpoint.

Store sanitized evidence under `docs/quality/evidence/03-api-contracts/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
