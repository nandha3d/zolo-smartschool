# Phase 12 — Permanent CI/CD quality gates

**Priority:** P0  
**Prerequisites:** 01; integrate all phases progressively  
**Results file:** [results/12_ci-cd_results.md](../results/12_ci-cd_results.md)

## Objective

Verify permanent ci/cd quality gates with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

Previous CI had only laravel-tests and excluded tenant-mutating. Two observed runs failed at Composer validation before tests.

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
| ZQ-12-01 | Workflow trigger and runtime | Inspect .github/workflows/ci.yml; enforce PR checks for main and relevant integration branch; pin supported runtimes and actions. | CI runs on intended changes and exact SHA; no outdated unapproved actions. |
| ZQ-12-02 | Backend jobs | Add strict Composer validation/install/audit, PHP 8.5 checks, static analysis, unit/feature suites and separate tenant-mutating job. | All required backend tests run and fail pipeline on defects. |
| ZQ-12-03 | Frontend jobs | Add npm ci/build, UI checks, type/lint checks, component tests and browser regression with evidence. | No skipped required frontend checks; artifacts uploaded on failure. |
| ZQ-12-04 | API and database jobs | Provision isolated MySQL/central/tenant fixtures; execute contract, migrations, reconciliation and integration tests. | No shared/customer DB use; test data reproducible. |
| ZQ-12-05 | Mobile jobs | Configure both Flutter projects, Android build, analyze/widget/integration; macOS iOS job where available. | Required supported platform checks pass or release blocked with explicit exception approval. |
| ZQ-12-06 | Security and performance gates | Add secret/dependency/static scans, authorized staging DAST and performance smoke; schedule heavier runs as mandatory pre-release evidence. | No unapproved vulnerability or performance bypass. |
| ZQ-12-07 | Branch and artifact policies | Require stable check names and branch protection where authorized; upload logs, JUnit, traces, scan reports and commit metadata with redaction. | Required gates enforced; no continue-on-error/skip hiding failures. |
| ZQ-12-08 | Reproducibility | Re-run complete pipeline on final target SHA after fixes; verify failures trigger red status and evidence remains available. | All required jobs pass on same SHA; branch protection evidence or owner action recorded. |

## Execution commands

```bash
# Validate workflow syntax with an approved workflow linter after configuration.
# Run GitHub Actions on PR and target branch; record run IDs and tested SHA.
# Use repository-specific commands from phases 01–11 in isolated jobs.
```

## Mandatory evidence

Workflow YAML diff; action run/job IDs; JUnit artifacts; branch protection evidence; final green pipeline URLs.

Store sanitized evidence under `docs/quality/evidence/12-ci-cd/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
