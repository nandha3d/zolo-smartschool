# Phase 03 — API and backward compatibility: execution results

**Status: NOT RUN — template, not test evidence**

**Specification:** [checks/03_api-contracts_checks.md](../checks/03_api-contracts_checks.md)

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
| ZQ-03-01 | Runtime endpoint inventory | Every removed/changed endpoint has approved migration or backward-compatible handling. | Not executed | NOT RUN | Pending | — |
| ZQ-03-02 | Consumer mapping | No orphan client calls; existing supported app contracts pass. | Not executed | NOT RUN | Pending | — |
| ZQ-03-03 | Contract and schema | No unapproved breaking changes; contract checks are executable. | Not executed | NOT RUN | Pending | — |
| ZQ-03-04 | Positive and negative tests | Correct status, schema and side effects; no unexpected 5xx. | Not executed | NOT RUN | Pending | — |
| ZQ-03-05 | Authentication and authorization | No unauthorized read/write or data leakage. | Not executed | NOT RUN | Pending | — |
| ZQ-03-06 | Concurrency and retry | No duplicate business effects or lost updates; expected limits enforced. | Not executed | NOT RUN | Pending | — |
| ZQ-03-07 | Files and errors | No unauthorized file access, raw stack traces or sensitive data in responses. | Not executed | NOT RUN | Pending | — |

Add subcase rows (`ZQ-03-01.a`, etc.) for every discovered endpoint, screen, role, scenario or fixture where applicable. Do not use a single parent PASS to conceal untested required subcases.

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
