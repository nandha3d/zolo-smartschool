# Phase 07 — Database migration, tenancy and reconciliation: execution results

**Status: NOT RUN — template, not test evidence**

**Specification:** [checks/07_database-tenancy_checks.md](../checks/07_database-tenancy_checks.md)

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
| ZQ-07-01 | Schema and connection inventory | All schemas and tenant connection paths accounted for. | Not executed | NOT RUN | Pending | — |
| ZQ-07-02 | Fresh installation | Clean schema and tenants boot successfully; fixture setup reproducible. | Not executed | NOT RUN | Pending | — |
| ZQ-07-03 | Existing installation upgrade | No missing or failed migration; rerun does not corrupt data. | Not executed | NOT RUN | Pending | — |
| ZQ-07-04 | Data reconciliation | Zero unexplained differences; exact financial reconciliation. | Not executed | NOT RUN | Pending | — |
| ZQ-07-05 | Tenant isolation | Zero cross-tenant data leakage or unauthorized modifications. | Not executed | NOT RUN | Pending | — |
| ZQ-07-06 | Failure and concurrency | Failed tenant identified and recoverable; no other tenant affected. | Not executed | NOT RUN | Pending | — |
| ZQ-07-07 | Backup and recovery | Restored state and critical workflows verified; recovery time and data-loss window measured. | Not executed | NOT RUN | Pending | — |

Add subcase rows (`ZQ-07-01.a`, etc.) for every discovered endpoint, screen, role, scenario or fixture where applicable. Do not use a single parent PASS to conceal untested required subcases.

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
