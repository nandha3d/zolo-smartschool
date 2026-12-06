# Phase 09 — External services, notifications and payment integrations

**Priority:** P0  
**Prerequisites:** 01, 03, 07, 08; coordinate 06  
**Results file:** [results/09_integrations_results.md](../results/09_integrations_results.md)

## Objective

Verify external services, notifications and payment integrations with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

Provider integrations are candidates to verify, not assumed implemented. Missing sandbox access must be BLOCKED, not PASS.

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
| ZQ-09-01 | Integration inventory | List actual providers, webhooks, callbacks, credentials, queues, environments and fallback behavior from config/code/specs. | All integrations classified active, optional, legacy, missing or approved excluded. |
| ZQ-09-02 | Razorpay and Stripe | Verify initiation, amount validation, success/failure/cancel, signature, replay, refunds, reconciliation and plan renewals where implemented. | Sandbox financial state and provider records agree; no duplicate postings. |
| ZQ-09-03 | FCM and messaging | Test push, email, SMS and WhatsApp if implemented; opt-in, template, recipient isolation, retry and failure handling. | Correct recipient and message once; no real customer notifications. |
| ZQ-09-04 | Maps and GPS | Test registration, telemetry, route history, delayed/out-of-order points, invalid location and provider outage. | Correct tenant/device binding and recovery; private tracking data protected. |
| ZQ-09-05 | Files and exports | Test PDF generation, Excel import/export, object storage and signed/private downloads if implemented. | Correct content, validation, storage isolation and large-file handling. |
| ZQ-09-06 | Queues, scheduler and realtime | Exercise worker restart, retries, failed jobs, scheduler overlap and WebSocket connection/reconnect where applicable. | No duplicate effects; recoverable errors and observable failures. |
| ZQ-09-07 | Provider outage and contract drift | Simulate timeout, malformed responses, rate limits and unavailable providers; use sandbox end-to-end checks in addition to mocked tests. | Safe fallback and recovery; no fabricated successful external operation. |

## Execution commands

```bash
# Use test/sandbox service configuration only.
cd PHP_CODE
php artisan schedule:list
php artisan queue:failed
php artisan test
# Run configured provider contract and integration tests with sandbox credentials.
```

## Mandatory evidence

Sandbox provider IDs (redacted), webhook event logs, reconciliation report, delivery receipts, job logs, failure/retry evidence.

Store sanitized evidence under `docs/quality/evidence/09-integrations/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
