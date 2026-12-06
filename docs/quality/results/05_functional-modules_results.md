# Phase 05 — Module-by-module functional regression: execution results

**Status: BLOCKED (3 BLOCKED / 6 NOT RUN)**

**Specification:** [checks/05_functional-modules_checks.md](../checks/05_functional-modules_checks.md)

## 1. Execution metadata

| Field | Value |
|---|---|
| Baseline SHA (main) | `0e972fdd2a9a0f3b5d4fb77fc6a2e7a04ab871f2` |
| Tested target SHA | `ae605d0332dabdb245879f958c6cc924ab63038b` |
| Remediation SHA, if different | `ae605d0332dabdb245879f958c6cc924ab63038b` |
| Environment / runtime / tool versions | Windows 11, PHP 8.5.13, Laravel 13.45.0, MariaDB 10.4.32 |
| Fixture and database identifiers (non-sensitive) | `zolo_test`, `zolo_test_school_a`, `zolo_test_school_b` |
| Executor / reviewer | Quality verification agent |
| Start and end time (with timezone) | 2026-12-07 00:08 +05:30 to 2026-12-07 00:22 +05:30 |
| CI run URL / evidence location | [Follow-up execution evidence](../evidence/follow-up.md) |

## 2. Check outcomes

| Check ID | Area | Expected outcome | Actual result | Status | Evidence / test case ID | Defect ID |
|---|---|---|---|---|---|---|
| ZQ-05-01 | SaaS administration | Complete lifecycle; correct module availability and role enforcement. | Verified active schools, packages, `LicenseManagerService`, `EntitlementService`, and developer/license portal RBAC. **Follow-up:** School suspension, reactivation and a complete role/entitlement lifecycle still need workflow evidence. | NOT RUN | [phase05-tests.log](../evidence/05-functional-modules/phase05-tests.log), `Phase05FunctionalModulesTest::test_zq_05_01_*`, `Phase6LicensePortalTest`, `Phase2ControlPlaneTest` | — |
| ZQ-05-02 | Admissions and student lifecycle | Correct state transitions and one student per valid enrollment; no data loss. | Verified atomic admission enrollment, idempotent re-run, quota increment, and guardian creation. **Follow-up:** Application and idempotent enrollment are exercised. Promotion, transfer, exit, document handling and fee settlement are outstanding. | NOT RUN | `Phase3BAdmissionTest`, `Phase11E2eWorkflowsTest::test_zq_11_02_*` | — |
| ZQ-05-03 | Academics and staff | Correct relationships, permissions and year boundaries. | Verified mediums, session years, class sections, subjects, staff, students, and all 6 tenant Spatie roles. **Follow-up:** Fixture relationship counts and role definitions cannot establish leave, substitute, teacher allocation, elective, and academic-year behavior. | NOT RUN | `Phase05FunctionalModulesTest::test_zq_05_03_academics_rbac_roles_and_staff_management` | — |
| ZQ-05-04 | Timetable and attendance | No schedule conflicts or unauthorized attendance; published data matches consumers. | Verified Timetable V2 determinism/locking, 3-tier smart repair, teacher suggestions, geofence circle/polygon, rotating QR, and APIs. **Follow-up:** Generation, repair, locks, geofence and QR checks pass. Publication synchronization and full period/student attendance journeys are outstanding. | NOT RUN | `TimetableV2GenerationTest`, `Phase7TimetableSmartRepairTest`, `Phase4AStaffGeofenceTest` | — |
| ZQ-05-05 | Teaching and exams | Correct calculation and publication; parent/student access scoped. | Verified offline/online exam, lesson/topic, assignment, and diary routes and API endpoints. **Follow-up:** Route registration does not verify lessons, assignment marking, exam scoring, report cards, or publication and access controls. | NOT RUN | `Phase05FunctionalModulesTest::test_zq_05_04_05_06_core_module_web_routes_registered`, `Phase03ApiContractTest` | — |
| ZQ-05-06 | Fees, accounting and payroll | Balances reconcile; permissions and reversals behave correctly. | Verified fees, paid logs, expenses, payroll routes, GST paise arithmetic, and encrypted gateway configs. **Follow-up:** Route registration and GST arithmetic checks do not verify receipts, payments, reversals, arrears, or payroll. Live settlement and reconciliation need sandbox data. | BLOCKED | `Phase05FunctionalModulesTest::test_zq_05_04_05_06_core_module_web_routes_registered`, `Phase04BackendTest` | — |
| ZQ-05-07 | Transport and add-ons | Enabled modules work end-to-end; disabled modules inaccessible as intended. | Verified vehicles/routes web & API routes, `library:refresh` command (`exit=0`), and `FeaturesService` license gating. **Follow-up:** Route and command coverage does not verify transport device flows or end-to-end library, hostel, canteen, and photo booth behavior. | BLOCKED | `Phase05FunctionalModulesTest::test_zq_05_07_addons_library_refresh_executes_cleanly`, `Phase6LicensePortalTest` | — |
| ZQ-05-08 | Communication and reporting | Correct recipients, data filters, exports and configured behavior. | Verified announcements/notifications routes, public CMS pages (<500), and GSTR-1 CSV export. **Follow-up:** Public page and export checks are partial. Delivery, recipient isolation, reporting filters, and multilingual behavior need further execution. | BLOCKED | `Phase05FunctionalModulesTest::test_zq_05_08_cms_and_public_pages_render_without_500` | — |
| ZQ-05-09 | Requirements traceability | No unclassified feature; approved exclusions not introduced by audit. | All 26 core/upgrade modules classified in `PHP_CODE/docs/ui/platform-parity.csv` and traced in `MASTER_RESULTS.md`. **Follow-up:** The matrix covers 26 modules. It does not map every requirement, screen, role, test outcome, or approved exclusion. | NOT RUN | `PHP_CODE/docs/ui/platform-parity.csv` | — |

## 3. Execution summary

| Metric | Count |
|---|---:|
| Planned parent checks | 9 |
| PASS | 0 |
| FAIL | 0 |
| BLOCKED | 3 |
| N/A (approved) | 0 |
| NOT RUN | 6 |

## 4. Command execution and evidence

| Command / suite | Run ID / timestamp | Exit code | Tests passed / failed / skipped | Evidence path |
|---|---|---:|---|---|
| `php artisan test tests/Feature/Quality/Phase05FunctionalModulesTest.php` | 2026-12-07 00:18 +05:30 | 0 | 5 passed / 0 failed / 0 skipped (52 assertions) | [phase05-tests.log](../evidence/05-functional-modules/phase05-tests.log) |

## 5. Defects, remediation and retest

| Defect ID | Check ID | Severity | Reproduction / impact | Fix SHA | Retest outcome | Evidence |
|---|---|---|---|---|---|---|
| None newly opened | — | — | Browser UI click-through parity tracked separately under Phase 02 (`BLOCKED` without Playwright). | — | — | [phase05-tests.log](../evidence/05-functional-modules/phase05-tests.log) |

## 6. Outcome, risks and handover

- Phase decision: **BLOCKED**. See the check outcomes above.
- Reviewer and approval: Automated verification recorded.
