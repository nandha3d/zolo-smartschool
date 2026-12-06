# Phase 05 — Module-by-module functional regression: execution results

**Status: NOT RUN — template, not test evidence**

**Specification:** [checks/05_functional-modules_checks.md](../checks/05_functional-modules_checks.md)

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
| ZQ-05-01 | SaaS administration | Complete lifecycle; correct module availability and role enforcement. | Not executed | NOT RUN | Pending | — |
| ZQ-05-02 | Admissions and student lifecycle | Correct state transitions and one student per valid enrollment; no data loss. | Not executed | NOT RUN | Pending | — |
| ZQ-05-03 | Academics and staff | Correct relationships, permissions and year boundaries. | Not executed | NOT RUN | Pending | — |
| ZQ-05-04 | Timetable and attendance | No schedule conflicts or unauthorized attendance; published data matches consumers. | Not executed | NOT RUN | Pending | — |
| ZQ-05-05 | Teaching and exams | Correct calculation and publication; parent/student access scoped. | Not executed | NOT RUN | Pending | — |
| ZQ-05-06 | Fees, accounting and payroll | Balances reconcile; permissions and reversals behave correctly. | Not executed | NOT RUN | Pending | — |
| ZQ-05-07 | Transport and add-ons | Enabled modules work end-to-end; disabled modules inaccessible as intended. | Not executed | NOT RUN | Pending | — |
| ZQ-05-08 | Communication and reporting | Correct recipients, data filters, exports and configured behavior. | Not executed | NOT RUN | Pending | — |
| ZQ-05-09 | Requirements traceability | No unclassified feature; approved exclusions (e.g. coupons/retail POS/PayPal) not introduced by audit. | Not executed | NOT RUN | Pending | — |

Add subcase rows (`ZQ-05-01.a`, etc.) for every discovered endpoint, screen, role, scenario or fixture where applicable. Do not use a single parent PASS to conceal untested required subcases.

## 3. Execution summary

| Metric | Count |
|---|---:|
| Planned parent checks | 9 |
| PASS | 0 |
| FAIL | 0 |
| BLOCKED | 0 |
| N/A (approved) | 0 |
| NOT RUN | 9 |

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
