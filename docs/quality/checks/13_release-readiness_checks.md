# Phase 13 — Staging, deployment, rollback and final release decision

**Priority:** P0  
**Prerequisites:** All applicable phases 01–12  
**Results file:** [results/13_release-readiness_results.md](../results/13_release-readiness_results.md)

## Objective

Verify staging, deployment, rollback and final release decision with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

Current review was read-only and prior CI failure is a release blocker until reverified. Existing sign-off covers older commits and is not current approval.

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
| ZQ-13-01 | Release scope and artifacts | Freeze target SHA; verify all feature changes, approved exclusions, lockfiles, built assets, deployment configuration and checksums. | One immutable tested release candidate; no untracked differences. |
| ZQ-13-02 | Staging rehearsal | Deploy same artifacts into production-like staging; configure PHP 8.5 runtime, DB, cache, queues, scheduler, filesystem and sandbox credentials. | Staging deployment succeeds; health and smoke checks pass. |
| ZQ-13-03 | Migration and restoration | Rehearse anonymized existing DB upgrades and backup restoration; verify central and all tenant schemas/data; define forward-fix vs rollback decision. | Zero unexplained data differences; measured restore/recovery evidence. |
| ZQ-13-04 | Operational readiness | Verify metrics, alerts, error logs, queue depth, health endpoints, cron, capacity and incident ownership; redact sensitive data. | Operational checks pass; rollback thresholds and responsibilities explicit. |
| ZQ-13-05 | Final regression | Re-run all required suites and verify outcomes match exact release SHA; aggregate failures, skipped cases, blockers and exceptions. | No unresolved P0/P1, critical/high security issue, cross-tenant leak or unapproved parity difference. |
| ZQ-13-06 | Sign-off and production gate | Prepare release evidence index and decision with approver, scope, residual risks, rollout plan and post-deployment smoke checks. | GO only with all required gates and actual approval; otherwise NO-GO. No production changes without approval. |

## Execution commands

```bash
# In staging only: execute approved deployment runbook with exact artifact/SHA.
# Verify health checks, central/tenant migrations, queues, scheduler and smoke tests.
# Restore an isolated backup and rehearse rollback; do not deploy production without approval.
```

## Mandatory evidence

Deployment runbook; staging logs; migration/reconciliation evidence; backup/restore rehearsal; monitoring checklist; release decision and approval.

Store sanitized evidence under `docs/quality/evidence/13-release-readiness/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
