# Phase 11 — End-to-end business workflows and UAT

**Priority:** P0  
**Prerequisites:** 02–09; coordinate 10  
**Results file:** [results/11_e2e-workflows_results.md](../results/11_e2e-workflows_results.md)

## Objective

Verify end-to-end business workflows and uat with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

Do not infer UAT sign-off from prior document or from passing unit tests. Capture actual business workflow evidence.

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
| ZQ-11-01 | School onboarding | Super admin creates school, provisions DB, assigns subscription, admin signs in and configures academic session. | School ready with correct entitlements and isolated data. |
| ZQ-11-02 | Student lifecycle | Applicant submits, staff reviews, fee is processed where applicable, enrollment creates student, guardian accesses child, student is promoted/transferred. | One consistent student lifecycle and correct audit trail. |
| ZQ-11-03 | Fee lifecycle | Create fee structure, allocate, collect via sandbox, verify receipt, refund/reversal where supported, reconcile balance/report. | Exact ledger and receipt consistency; duplicate callbacks harmless. |
| ZQ-11-04 | Exam lifecycle | Configure assessment and timetable, teacher enters marks, admin publishes, student/parent receives result/report card. | Published marks and calculations match authoritative data. |
| ZQ-11-05 | Timetable lifecycle | Configure constraints, generate, detect/repair conflict, lock, publish, verify teacher/student/parent synchronization. | Conflict-free published schedule; locks respected. |
| ZQ-11-06 | Attendance and payroll | Record student/staff attendance, geofence/QR check-in, approve exception/leave, verify reports and optional payroll linkage. | Correct attendance and deductions only where enabled. |
| ZQ-11-07 | Transport and add-on workflows | Assign route/student/driver, start trip, GPS updates, attendance, end trip; exercise library/hostel/canteen/photo booth if enabled. | All cross-module updates consistent and correctly restricted. |
| ZQ-11-08 | UAT and failure scenarios | Run business-role UAT with real interactions and synthetic data; test network outage, invalid state transitions, cancellation, retries and role/feature changes. | All critical workflows pass; business sign-off recorded against exact commit. |

## Execution commands

```bash
# Execute configured Playwright/API/Flutter suites with deterministic fixtures.
# Example after setup:
cd PHP_CODE
npx playwright test
php artisan test
# Run mobile integration suites in both Flutter projects.
```

## Mandatory evidence

Playwright traces; mobile recordings; database assertions; workflow IDs; UAT results and named approval when actually obtained.

Store sanitized evidence under `docs/quality/evidence/11-e2e-workflows/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
