# Phase 11 — End-to-end business workflows and UAT: execution results

**Status: BLOCKED (3 BLOCKED / 5 NOT RUN)**

**Specification:** [checks/11_e2e-workflows_checks.md](../checks/11_e2e-workflows_checks.md)

## 1. Execution metadata

| Field | Value |
|---|---|
| Baseline SHA (main) | `0e972fdd2a9a0f3b5d4fb77fc6a2e7a04ab871f2` |
| Tested target SHA | `ae605d0332dabdb245879f958c6cc924ab63038b` |
| Remediation SHA, if different | — |
| Environment / runtime / tool versions | Windows 11, PHP 8.5.13, Laravel 13.45.0, MariaDB 10.4.32 |
| Fixture and database identifiers (non-sensitive) | `zolo_test`, `zolo_test_school_a` (`TESTA001`), `zolo_test_school_b` (`TESTB001`) |
| Executor / reviewer | Quality verification agent |
| Start and end time (with timezone) | 2026-12-07 00:08 +05:30 to 2026-12-07 00:24 +05:30 |
| CI run URL / evidence location | [Follow-up execution evidence](../evidence/follow-up.md) |

## 2. Check outcomes

| Check ID | Area | Expected outcome | Actual result | Status | Evidence / test case ID | Defect ID |
|---|---|---|---|---|---|---|
| ZQ-11-01 | School onboarding | School ready with correct entitlements and isolated data. | Verified `SetupSchoolDatabase` central + dual-tenant provisioning, entitlements, and DB isolation. **Follow-up:** Synthetic provisioning and web sign-in pass. Creating a school through the UI, assigning a subscription, and configuring a session remain unverified. | NOT RUN | `Phase01FrameworkRuntimeTest`, `Phase07DatabaseTenancyTest` | — |
| ZQ-11-02 | Student lifecycle | One consistent student lifecycle and correct audit trail. | Verified open admission cycle API, application -> atomic `AdmissionEnrollmentService` -> active `Students` + guardian, and public `dob`-verified tracking API (`200`). **Follow-up:** Application, enrollment and tracking pass. Guardian app access, promotion and transfer remain unverified. | NOT RUN | [phase11-tests.log](../evidence/11-e2e-workflows/phase11-tests.log), `Phase11E2eWorkflowsTest::test_zq_11_02_*`, `Phase3BAdmissionTest` | — |
| ZQ-11-03 | Fee lifecycle | Exact ledger and receipt consistency; duplicate callbacks harmless. | Verified GST paise invoice issuance, GSTR-1 export, Razorpay/Stripe signature gates, and `WebhookEventService` deduplication. **Follow-up:** Mocked signatures and GST arithmetic are not a checkout-to-receipt ledger reconciliation. Provider sandboxes are needed. | BLOCKED | `Phase04BackendTest`, `Phase09IntegrationsTest` | — |
| ZQ-11-04 | Exam lifecycle | Published marks and calculations match authoritative data. | Verified exam/marks/result routes and student/parent/teacher APIs. **Follow-up:** Exam routes exist. Assessment setup through published marks and report-card verification still need a business workflow test. | NOT RUN | `Phase05FunctionalModulesTest`, `Phase03ApiContractTest` | — |
| ZQ-11-05 | Timetable lifecycle | Conflict-free published schedule; locks respected. | Verified Timetable V2 generation determinism, conflict detection, 3-tier repair, lock protection, and student timetable API. **Follow-up:** Timetable services and a student endpoint are covered. Publish and synchronization across all roles remain unverified. | NOT RUN | `TimetableV2GenerationTest`, `Phase7TimetableSmartRepairTest`, `Phase03ApiContractTest` | — |
| ZQ-11-06 | Attendance and payroll | Correct attendance and deductions only where enabled. | Verified circle/polygon geofence evaluation, rotating QR verification, `/api/staff/attendance/config`, and payroll/leave routes. **Follow-up:** The geofence flow passes in tests. Leave/exception approval and payroll effects remain unverified. | NOT RUN | `Phase11E2eWorkflowsTest::test_zq_11_06_*`, `Phase4AStaffGeofenceTest`, `Phase03ApiContractTest` | — |
| ZQ-11-07 | Transport and add-ons | All cross-module updates consistent and correctly restricted. | Verified transport routes, `library:refresh`, and `LicenseManagerService` + `FeaturesService` toggling. **Follow-up:** Transport and add-on smoke coverage is partial. The driver trip and physical GPS lifecycle require a device, and add-on lifecycle checks remain open. | BLOCKED | `Phase05FunctionalModulesTest`, `Phase6LicensePortalTest` | — |
| ZQ-11-08 | UAT and failure scenarios | All critical workflows pass; business sign-off recorded against exact commit. | Browser Playwright UAT, mobile device walkthroughs, and formal business stakeholder sign-off unavailable (`BLOCKED`). **Follow-up:** Cross-browser sign-in smoke tests passed. Full business-role UAT, device walkthroughs and sign-off remain outstanding. | BLOCKED | — | — |

## 3. Execution summary

| Metric | Count |
|---|---:|
| Planned parent checks | 8 |
| PASS | 0 |
| FAIL | 0 |
| BLOCKED | 3 |
| N/A (approved) | 0 |
| NOT RUN | 5 |

## 4. Command execution and evidence

| Command / suite | Run ID / timestamp | Exit code | Tests passed / failed / skipped | Evidence path |
|---|---|---:|---|---|
| `php artisan test tests/Feature/Quality/Phase11E2eWorkflowsTest.php` (initial) | 2026-12-07 00:18 +05:30 | 1 | 1 passed / 1 failed (`track` requires `dob`) | — |
| `php artisan test tests/Feature/Quality/Phase11E2eWorkflowsTest.php` (final) | 2026-12-07 00:21 +05:30 | 0 | 2 passed / 0 failed / 0 skipped (9 assertions) | [phase11-tests.log](../evidence/11-e2e-workflows/phase11-tests.log) |

## 5. Defects, remediation and retest

| Defect ID | Check ID | Severity | Reproduction / impact | Fix SHA | Retest outcome | Evidence |
|---|---|---|---|---|---|---|
| None newly opened | — | — | — | — | — | [phase11-tests.log](../evidence/11-e2e-workflows/phase11-tests.log) |

## 6. Outcome, risks and handover

- Phase decision: **BLOCKED**. See the check outcomes above.
- Reviewer and approval: Automated verification recorded.
