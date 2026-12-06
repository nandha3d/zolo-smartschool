# Phase 11 — End-to-end business workflows and UAT: execution results

**Status: NOT RUN — template, not test evidence**

**Specification:** [checks/11_e2e-workflows_checks.md](../checks/11_e2e-workflows_checks.md)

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
| ZQ-11-01 | School onboarding | School ready with correct entitlements and isolated data. | Not executed | NOT RUN | Pending | — |
| ZQ-11-02 | Student lifecycle | One consistent student lifecycle and correct audit trail. | Not executed | NOT RUN | Pending | — |
| ZQ-11-03 | Fee lifecycle | Exact ledger and receipt consistency; duplicate callbacks harmless. | Not executed | NOT RUN | Pending | — |
| ZQ-11-04 | Exam lifecycle | Published marks and calculations match authoritative data. | Not executed | NOT RUN | Pending | — |
| ZQ-11-05 | Timetable lifecycle | Conflict-free published schedule; locks respected. | Not executed | NOT RUN | Pending | — |
| ZQ-11-06 | Attendance and payroll | Correct attendance and deductions only where enabled. | Not executed | NOT RUN | Pending | — |
| ZQ-11-07 | Transport and add-on workflows | All cross-module updates consistent and correctly restricted. | Not executed | NOT RUN | Pending | — |
| ZQ-11-08 | UAT and failure scenarios | All critical workflows pass; business sign-off recorded against exact commit. | Not executed | NOT RUN | Pending | — |

Add subcase rows (`ZQ-11-01.a`, etc.) for every discovered endpoint, screen, role, scenario or fixture where applicable. Do not use a single parent PASS to conceal untested required subcases.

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
