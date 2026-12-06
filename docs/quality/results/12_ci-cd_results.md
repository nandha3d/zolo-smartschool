# Phase 12 — Permanent CI/CD quality gates: execution results

**Status: NOT RUN — template, not test evidence**

**Specification:** [checks/12_ci-cd_checks.md](../checks/12_ci-cd_checks.md)

## 1. Execution metadata

| Field | Value |
|---|---|
| Baseline SHA (main) | TBD |
| Tested target SHA | TBD |
| Remediation SHA, if different | TBD |
| Environment / runtime / tool versions | TBD |
| Fixture and database identifiers (non-sensitive) | TBD |
| Executor / reviewer | TBD |
| Start and end time (with timezone) | TBD |
| CI run URL / evidence location | TBD |

## 2. Check outcomes

| Check ID | Area | Expected outcome | Actual result | Status | Evidence / test case ID | Defect ID |
|---|---|---|---|---|---|---|
| ZQ-12-01 | Workflow trigger and runtime | CI runs on intended changes and exact SHA; no outdated unapproved actions. | Not executed | NOT RUN | Pending | — |
| ZQ-12-02 | Backend jobs | All required backend tests run and fail pipeline on defects. | Not executed | NOT RUN | Pending | — |
| ZQ-12-03 | Frontend jobs | No skipped required frontend checks; artifacts uploaded on failure. | Not executed | NOT RUN | Pending | — |
| ZQ-12-04 | API and database jobs | No shared/customer DB use; test data reproducible. | Not executed | NOT RUN | Pending | — |
| ZQ-12-05 | Mobile jobs | Required supported platform checks pass or release blocked with explicit exception approval. | Not executed | NOT RUN | Pending | — |
| ZQ-12-06 | Security and performance gates | No unapproved vulnerability or performance bypass. | Not executed | NOT RUN | Pending | — |
| ZQ-12-07 | Branch and artifact policies | Required gates enforced; no continue-on-error/skip hiding failures. | Not executed | NOT RUN | Pending | — |
| ZQ-12-08 | Reproducibility | All required jobs pass on same SHA; branch protection evidence or owner action recorded. | Not executed | NOT RUN | Pending | — |

Add subcase rows (`ZQ-12-01.a`, etc.) for every discovered endpoint, screen, role, scenario or fixture where applicable. Do not use a single parent PASS to conceal untested required subcases.

## 3. Execution summary

| Metric | Count |
|---|---:|
| Planned parent checks | 8 |
| PASS | 0 |
| FAIL | 0 |
| BLOCKED | 0 |
| N/A (approved) | 0 |
| NOT RUN | 8 |

After execution, reconcile parent and detailed case counts separately. Record actual commands, exit codes, assertions and artifact paths below.

## 4. Command execution and evidence

| Command / suite | Run ID / timestamp | Exit code | Tests passed / failed / skipped | Evidence path |
|---|---|---|---|---|
| Pending | — | — | — | — |

## 5. Defects, remediation and retest

| Defect ID | Check ID | Severity | Reproduction / impact | Fix SHA | Retest outcome | Evidence |
|---|---|---|---|---|---|---|
| None assessed yet | — | — | — | — | — | — |

## 6. Outcome, risks and handover

- Phase decision: NOT RUN
- Verified capabilities: Pending execution.
- Unverified capabilities / blockers: All checks pending.
- Approved deviations or N/A reasons: None recorded.
- Dependencies and next-phase action: Pending.
- Reviewer and approval: Not obtained.

Do not replace NOT RUN with PASS until required checks are executed on the recorded SHA and linked evidence is available. A failed or blocked check cannot be hidden by a passing aggregate.
