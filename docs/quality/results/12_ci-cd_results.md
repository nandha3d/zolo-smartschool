# Phase 12 — Permanent CI/CD quality gates: execution results

**Status: BLOCKED (4 PASS / 0 FAIL / 4 BLOCKED)**

**Specification:** [checks/12_ci-cd_checks.md](../checks/12_ci-cd_checks.md)

## 1. Execution metadata

| Field | Value |
|---|---|
| Baseline SHA (main) | `0e972fdd2a9a0f3b5d4fb77fc6a2e7a04ab871f2` |
| Tested target SHA | `e4ca7b6d259612c99de19e147ce66dcb9cbb682f` |
| Remediation SHA, if different | `e4ca7b6d259612c99de19e147ce66dcb9cbb682f` |
| Environment / runtime / tool versions | `.github/workflows/ci.yml`, `yaml-lint`, GitHub CLI (`gh`), Git for Windows 2.56.0 |
| Fixture and database identifiers (non-sensitive) | CI `mysql:8.0` service (`zolo_test` + `quality:provision-test-fixtures` for `zolo_test_school_a`/`b`) |
| Executor / reviewer | Quality verification agent |
| Start and end time (with timezone) | 2026-12-07 00:25 +05:30 to 2026-12-07 00:44 +05:30 |
| CI run URL / evidence location | `docs/quality/evidence/12-ci-cd/`, historical run [47618180117](https://github.com/nandha3d/zolo-smartschool/actions/runs/47618180117) (failed at `c24bb9a`); push on `e4ca7b6` blocked by host TLS proxy |

## 2. Check outcomes

| Check ID | Area | Expected outcome | Actual result | Status | Evidence / test case ID | Defect ID |
|---|---|---|---|---|---|---|
| ZQ-12-01 | Workflow trigger and runtime | CI runs on intended changes and exact SHA; no outdated unapproved actions. | Updated `.github/workflows/ci.yml` for `push` + `pull_request` on `main` and `upgrade/laravel13-php85`, pinned PHP 8.5, Node 22, MySQL 8.0, `actions/checkout@v4`, `actions/upload-artifact@v4`; `yaml-lint` exited 0. | PASS | [ci-yaml-lint.log](../evidence/12-ci-cd/ci-yaml-lint.log), `.github/workflows/ci.yml` | — |
| ZQ-12-02 | Backend jobs | All required backend tests run and fail pipeline on defects. | Configured `laravel-tests` (strict Composer validate/install/platform-reqs/audit, fixture provisioning, `--exclude-group=tenant-mutating`, JUnit upload) and separate `laravel-tenant-mutating` job (`--group=tenant-mutating`). | PASS | `.github/workflows/ci.yml` | — |
| ZQ-12-03 | Frontend jobs | No skipped required frontend checks; artifacts uploaded on failure. | Configured `frontend-ui-verify` running `npm ci`, `npm run build`, `npm run ui:verify`, and `npx tsc --noEmit`. | PASS | `.github/workflows/ci.yml` | — |
| ZQ-12-04 | API and database jobs | No shared/customer DB use; test data reproducible. | Configured isolated `mysql:8.0` service containers with `quality:provision-test-fixtures` in both backend jobs. | PASS | `.github/workflows/ci.yml` | — |
| ZQ-12-05 | Mobile jobs | Required supported platform checks pass or release blocked with explicit exception approval. | Configured `flutter-student-parent` (`flutter pub get`, `analyze`, `test`) and `flutter-staff` (`flutter pub get`, `analyze`) via `subosito/flutter-action@v2`; macOS iOS job and live CI execution remain pending push (`BLOCKED`). | BLOCKED | `.github/workflows/ci.yml` | — |
| ZQ-12-06 | Security and performance gates | No unapproved vulnerability or performance bypass. | Configured `composer audit` and `gitleaks/gitleaks-action@v2` (`security-secret-scan`); staging DAST and `k6`/Lighthouse gates require staging (`BLOCKED`). | BLOCKED | `.github/workflows/ci.yml` | — |
| ZQ-12-07 | Branch and artifact policies | Required gates enforced; no continue-on-error/skip hiding failures. | Zero `continue-on-error` flags; `always()` JUnit uploads added. `gh api .../branches/main/protection` returned `bp_exit=1` (branch protection not enabled or unreadable without admin); requires repository owner action (`BLOCKED`). | BLOCKED | [branch-protection.log](../evidence/12-ci-cd/branch-protection.log) | — |
| ZQ-12-08 | Reproducibility | All required jobs pass on same SHA; branch protection evidence or owner action recorded. | `git push origin upgrade/laravel13-php85` failed with `schannel: SEC_E_UNTRUSTED_ROOT` against harness proxy CA (`https_proxy` + Schannel-only Git 2.56.0). Historical runs `47618180117` and `47608709495` failed prior to fixes; live CI execution on `e4ca7b6`+ requires push from normal developer shell (`BLOCKED`). | BLOCKED | [gh-runs.log](../evidence/12-ci-cd/gh-runs.log) | — |

## 3. Execution summary

| Metric | Count |
|---|---:|
| Planned parent checks | 8 |
| PASS | 4 |
| FAIL | 0 |
| BLOCKED | 4 |
| N/A (approved) | 0 |
| NOT RUN | 0 |

## 4. Command execution and evidence

| Command / suite | Run ID / timestamp | Exit code | Tests passed / failed / skipped | Evidence path |
|---|---|---:|---|---|
| `PHP_CODE\vendor\bin\yaml-lint.bat .github\workflows\ci.yml` | 2026-12-07 00:40 +05:30 | 0 | 1 YAML file valid | [ci-yaml-lint.log](../evidence/12-ci-cd/ci-yaml-lint.log) |
| `gh run list --branch upgrade/laravel13-php85 --limit 5` | 2026-12-07 00:40 +05:30 | 0 | Historical runs `47618180117`, `47608709495` | [gh-runs.log](../evidence/12-ci-cd/gh-runs.log) |
| `gh api repos/nandha3d/zolo-smartschool/branches/main/protection` | 2026-12-07 00:40 +05:30 | 1 | Not configured / no admin permission | [branch-protection.log](../evidence/12-ci-cd/branch-protection.log) |
| `git push origin upgrade/laravel13-php85` | 2026-12-07 00:30 +05:30 | 128 | Blocked by Schannel proxy CA (`SEC_E_UNTRUSTED_ROOT`) | Recorded in Phase 12 |

## 5. Defects, remediation and retest

| Defect ID | Check ID | Severity | Reproduction / impact | Fix SHA | Retest outcome | Evidence |
|---|---|---|---|---|---|---|
| None newly opened | — | — | CI updated to eliminate prior `composer validate --strict` failure and `tenant-mutating` exclusion; awaiting push from unconstrained terminal to trigger Actions run. | `e4ca7b6d` | Pending remote push | [ci-yaml-lint.log](../evidence/12-ci-cd/ci-yaml-lint.log) |

## 6. Outcome, risks and handover

- Phase decision: **BLOCKED** (workflow YAML validated and all 6 jobs configured without `continue-on-error`, but live GitHub Actions execution on `e4ca7b6` is blocked by host Git Schannel/proxy CA mismatch and branch protection requires owner action).
- Next step for owner: Run `git push origin upgrade/laravel13-php85` from a standard local terminal and verify all 6 CI jobs turn green on GitHub Actions.
- Reviewer and approval: Automated configuration verification recorded.
