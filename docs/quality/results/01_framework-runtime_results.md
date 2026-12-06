# Phase 01 — Framework, runtime and dependency verification: execution results

**Status: NOT RUN — template, not test evidence**

**Specification:** [checks/01_framework-runtime_checks.md](../checks/01_framework-runtime_checks.md)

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
| ZQ-01-01 | Composer strict validation | Strict validation exits 0; no suppressed warning; lock diff reviewed. | Not executed | NOT RUN | Pending | — |
| ZQ-01-02 | Clean dependency install | Reproducible install and platform check pass. | Not executed | NOT RUN | Pending | — |
| ZQ-01-03 | Application boot and caching | No fatal errors or unapproved deprecations; cached and uncached behavior equivalent. | Not executed | NOT RUN | Pending | — |
| ZQ-01-04 | Framework compatibility | All applicable incompatibilities remediated and evidenced. | Not executed | NOT RUN | Pending | — |
| ZQ-01-05 | Installer and updater | Install/upgrade succeeds without losing configuration or data. | Not executed | NOT RUN | Pending | — |
| ZQ-01-06 | Commands and jobs | All expected commands register; no duplicate or missing jobs. | Not executed | NOT RUN | Pending | — |
| ZQ-01-07 | Dependency security | No unresolved high/critical vulnerability; dependency decisions documented. | Not executed | NOT RUN | Pending | — |

Add subcase rows (`ZQ-01-01.a`, etc.) for every discovered endpoint, screen, role, scenario or fixture where applicable. Do not use a single parent PASS to conceal untested required subcases.

## 3. Execution summary

| Metric | Count |
|---|---:|
| Planned parent checks | 7 |
| PASS | 0 |
| FAIL | 0 |
| BLOCKED | 0 |
| N/A (approved) | 0 |
| NOT RUN | 7 |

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
