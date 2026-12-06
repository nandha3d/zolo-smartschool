# Phase 06 — Flutter student/parent, staff and driver verification: execution results

**Status: BLOCKED (1 PASS / 7 BLOCKED)**

**Specification:** [checks/06_mobile_checks.md](../checks/06_mobile_checks.md)

## 1. Execution metadata

| Field | Value |
|---|---|
| Baseline SHA (main) | `0e972fdd2a9a0f3b5d4fb77fc6a2e7a04ab871f2` |
| Tested target SHA | `ae605d0332dabdb245879f958c6cc924ab63038b` (CI Flutter results updated in Phase 12) |
| Remediation SHA, if different | — |
| Environment / runtime / tool versions | Local Windows 11: Flutter/Dart SDK not installed locally (static review performed; GitHub Actions `subosito/flutter-action@v2` added in Phase 12) |
| Fixture and database identifiers (non-sensitive) | `App code/e-school-saas-student-parent/e-school-saas` (v2.0.4+17), `App code/eschool-saas-staff/eschool-saas-staff` (v2.0.4+18) |
| Executor / reviewer | Quality verification agent |
| Start and end time (with timezone) | 2026-12-07 00:08 +05:30 to 2026-12-07 00:25 +05:30 |
| CI run URL / evidence location | [Follow-up execution evidence](../evidence/follow-up.md) |

## 2. Check outcomes

| Check ID | Area | Expected outcome | Actual result | Status | Evidence / test case ID | Defect ID |
|---|---|---|---|---|---|---|
| ZQ-06-01 | Project and version inventory | Both projects build reproducibly; target backend and environment configuration documented. | Inspected both `pubspec.yaml` files: `zolo_smart_school` (`2.0.4+17`, SDK `>=3.0.2 <4.0.0`, `test/widget_test.dart` present) and `zolo_smart_school_staff` (`2.0.4+18`, SDK `>=3.0.2 <4.0.0`, no `test/` files). Local Flutter SDK unavailable; CI analyze/test added in Phase 12. **Follow-up:** Flutter 3.38.10 / Dart 3.10.9 was installed and pinned in CI. Both app projects now have executable tests. | PASS | `App code/*/pubspec.yaml` | — |
| ZQ-06-02 | Authentication and API compatibility | No unapproved contract break or cross-user data retention. | Backend login/profile/timetable/geofence APIs verified (`Phase03ApiContractTest`); however 7 legacy Flutter `api.dart` constants (`get-image`, `parent/store-fees`, `parent/add-fees-transaction`, `parent/fail-payment-transaction`, `parent/fees-paid-list`, `parent/fees-paid-receipt-pdf`, `parent/fees-transactions-list`) lack backend routes (`DEF-API-01`). **Follow-up:** The missing route defect is fixed. Runtime paths and representative backend authentication pass. Signed app login, session switching, and role flows still require devices. | BLOCKED | [phase03-tests.log](../evidence/03-api-contracts/phase03-tests.log) | DEF-API-01 |
| ZQ-06-03 | Student and parent flows | All intended features work with correct child/school data. | Flutter SDK / Android / iOS emulators and real devices unavailable locally. **Follow-up:** The password visibility widget test passes. Complete student and parent journeys still require app builds and devices. | BLOCKED | — | — |
| ZQ-06-04 | Staff and teacher flows | Expected actions persist and synchronize correctly. | Flutter SDK / Android / iOS emulators and real devices unavailable locally. **Follow-up:** Staff attendance and driver API path assertions pass. Real staff and teacher workflows remain unverified. | BLOCKED | — | — |
| ZQ-06-05 | Driver mode | No duplicate trip effects or continued unauthorized location collection. | Backend driver/GPS API routes registered; device GPS & background location lifecycle testing unavailable. | BLOCKED | — | — |
| ZQ-06-06 | FCM and lifecycle | Correct recipients and navigation; no leaked or lost tokens. | Real FCM device push & tap-navigation testing unavailable locally. | BLOCKED | — | — |
| ZQ-06-07 | Offline and upgrades | No duplicate submission, stale private data or corrupted local state. | Real-device offline queue, process-death, and app upgrade testing unavailable. | BLOCKED | — | — |
| ZQ-06-08 | Mobile release and accessibility | All supported builds and critical flows pass; unavailable device/signing evidence remains BLOCKED. | Local Android APK/AAB, macOS iOS `--no-codesign`, and real device accessibility checks unavailable locally (CI analyze jobs configured in Phase 12). **Follow-up:** Both projects were analyzed and smoke-tested locally. Signed Android/iOS builds and accessibility on devices remain unverified. | BLOCKED | — | — |

## 3. Execution summary

| Metric | Count |
|---|---:|
| Planned parent checks | 8 |
| PASS | 1 |
| FAIL | 0 |
| BLOCKED | 7 |
| N/A (approved) | 0 |
| NOT RUN | 0 |

## 4. Command execution and evidence

| Command / suite | Run ID / timestamp | Exit code | Tests passed / failed / skipped | Evidence path |
|---|---|---:|---|---|
| Static `pubspec.yaml` & `lib/utils/api.dart` inventory | 2026-12-07 00:22 +05:30 | 0 | 208 matched / 7 unmatched constants | [phase03-tests.log](../evidence/03-api-contracts/phase03-tests.log) |

## 5. Defects, remediation and retest

| Defect ID | Check ID | Severity | Reproduction / impact | Fix SHA | Retest outcome | Evidence |
|---|---|---|---|---|---|---|
| DEF-API-01 | ZQ-06-02 | P2 | 7 legacy constants in Flutter `lib/utils/api.dart` lack matching `routes/api.php` endpoints (pre-existing on `main`). | `8c58d16` | PASS on retest | Phase 03 consumer mapping |

## 6. Outcome, risks and handover

- Phase decision: **BLOCKED**. See the check outcomes above.
- Reviewer and approval: Automated static verification recorded.
