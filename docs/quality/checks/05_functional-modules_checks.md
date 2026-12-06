# Phase 05 — Module-by-module functional regression

**Priority:** P0  
**Prerequisites:** 01–04; coordinate 06–09  
**Results file:** [results/05_functional-modules_results.md](../results/05_functional-modules_results.md)

## Objective

Verify module-by-module functional regression with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

Module inventory in the prior review is a starting point, not proof of completeness or implementation. Derive final scope from code, specs and baseline.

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
| ZQ-05-01 | SaaS administration | Verify super admin, developer portal, license portal, subscription/entitlement, school creation, provisioning, suspension, activation and audit trails. | Complete lifecycle; correct module availability and role enforcement. |
| ZQ-05-02 | Admissions and student lifecycle | Verify enquiry, application, documents, quota, fee, review/approval, enrollment, guardians, transfer, promotion and exit; test repeat enrollment and failure rollback. | Correct state transitions and one student per valid enrollment; no data loss. |
| ZQ-05-03 | Academics and staff | Verify academic year, classes/sections, subjects/electives, teacher and staff allocation, roles, leaves, substitute/proxy and workload. | Correct relationships, permissions and year boundaries. |
| ZQ-05-04 | Timetable and attendance | Verify timetable generation, lab/elective constraints, collision repair, locks, publishing, student/period attendance, staff geofence/QR and exceptions. | No schedule conflicts or unauthorized attendance; published data matches consumers. |
| ZQ-05-05 | Teaching and exams | Verify lessons, topics, homework, submissions, assessment, grading, exam schedules, marks, result calculation and report cards. | Correct calculation and publication; parent/student access scoped. |
| ZQ-05-06 | Fees, accounting and payroll | Verify fee structure, allocation, concession, collection, refund, receipts, arrears, income/expense, payroll and optional attendance link. | Balances reconcile; permissions and reversals behave correctly. |
| ZQ-05-07 | Transport and add-ons | Verify routes/stops/vehicle/student assignments, driver mode, GPS, library issue/return, hostel allocations, canteen, photo booth; confirm entitlement behavior. | Enabled modules work end-to-end; disabled modules inaccessible as intended. |
| ZQ-05-08 | Communication and reporting | Verify announcements, notifications, email/SMS, public website, enquiries, exports, settings, custom fields and multilingual behavior where supported. | Correct recipients, data filters, exports and configured behavior. |
| ZQ-05-09 | Requirements traceability | Cross-reference all zolo-upgrade-specs, root implementation documents, menus, routes and modules; classify implemented, partial, missing, excluded or not applicable with evidence. | No unclassified feature; approved exclusions (e.g. coupons/retail POS/PayPal) not introduced by audit. |

## Execution commands

```bash
# Generate runtime route inventory and seed role-based test fixtures first.
cd PHP_CODE
php artisan route:list --json
php artisan test
# Run configured browser/API/mobile suites by module tags.
```

## Mandatory evidence

Full feature inventory and requirement-to-test matrix; role screenshots; database assertions; gap list; module results and defects.

Store sanitized evidence under `docs/quality/evidence/05-functional-modules/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
