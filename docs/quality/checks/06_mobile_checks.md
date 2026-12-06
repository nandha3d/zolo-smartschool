# Phase 06 — Flutter student/parent, staff and driver verification

**Priority:** P0  
**Prerequisites:** 01, 03; coordinate 05 and 09  
**Results file:** [results/06_mobile_results.md](../results/06_mobile_results.md)

## Objective

Verify flutter student/parent, staff and driver verification with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

Prior observed versions: student/parent 2.0.4+17 and staff 2.0.4+18. Paths: App code/e-school-saas-student-parent/e-school-saas and App code/eschool-saas-staff/eschool-saas-staff.

These are historical review observations, not fresh test results. Recheck the current branch before execution.

## Execution rules (apply to every phase)

- Work on `upgrade/laravel13-php85` or an approved remediation branch; record baseline `main` SHA and target SHA. Do not merge or deploy to production without approval.
- Use disposable databases, synthetic student/staff data, test credentials and authorized staging services. Never run destructive commands against customer databases. Redact evidence and never store secrets or personal data in reports.
- Read existing specs, implementation, tests and configuration first. Commands are examples to run from the stated directory; install/configure missing tools deliberately. Do not claim an example command already exists as a repo script.
- Establish baseline behavior, execute positive/negative and relevant permission/tenant/failure cases, record actual outcome, fix defects, retest and rerun affected regression suites.
- Preserve approved API contracts, feature parity and global UI. Do not remove features, weaken assertions, bypass checks or fabricate results to obtain a green pipeline.
- Status values: `NOT RUN`, `PASS`, `FAIL`, `BLOCKED`, `N/A`. `N/A` requires evidence and approval; `BLOCKED` remains unresolved. A phase passes only when all mandatory applicable checks pass and any exclusions are approved.
- Attach reproducible evidence to the exact tested commit; report the first failed run and post-fix run separately. Do not overwrite failures with a success narrative.

## Check matrix

| Check ID | Area | Execution instructions | Expected outcome / acceptance |
|---|---|---|---|
| ZQ-06-01 | Project and version inventory | Inspect both pubspec files, lockfiles, Android/iOS build configuration, flavors, SDK constraints and supported device versions. | Both projects build reproducibly; target backend and environment configuration documented. |
| ZQ-06-02 | Authentication and API compatibility | Test login, logout, token expiry/revocation, role/tenant switching and existing released app versions against upgraded API. | No unapproved contract break or cross-user data retention. |
| ZQ-06-03 | Student and parent flows | Test dashboard, child switching, timetable, attendance, assignments, exams, fee payments, notices, documents and add-ons where entitled. | All intended features work with correct child/school data. |
| ZQ-06-04 | Staff and teacher flows | Test attendance, timetable, proxy, assignments, marks, leave and role-specific navigation. | Expected actions persist and synchronize correctly. |
| ZQ-06-05 | Driver mode | Test driver role restrictions, trip start/stop, GPS permission and background behavior, offline queue, reconnect, location stop after logout. | No duplicate trip effects or continued unauthorized location collection. |
| ZQ-06-06 | FCM and lifecycle | Verify token registration, foreground/background/terminated notifications, tap navigation, permissions and logout token cleanup using sandbox devices. | Correct recipients and navigation; no leaked or lost tokens. |
| ZQ-06-07 | Offline and upgrades | Simulate slow/disconnected network, retries, process death, app upgrade and local cache migration; test Android and iOS real devices. | No duplicate submission, stale private data or corrupted local state. |
| ZQ-06-08 | Mobile release and accessibility | Run widget and integration suites, Android builds, macOS iOS build and signed release rehearsal where possible; test screen reader, text scale and orientation. | All supported builds and critical flows pass; unavailable device/signing evidence remains BLOCKED. |

## Execution commands

```bash
# Run separately inside each Flutter project directory.
flutter doctor -v
flutter pub get
flutter analyze
flutter test
flutter build apk --release
flutter build appbundle --release
# On macOS with appropriate toolchain:
flutter build ios --release --no-codesign
# With configured emulator/device and integration suite:
flutter test integration_test
```

## Mandatory evidence

Per-app Flutter logs; APK/AAB hashes; iOS build logs; emulator/device matrix; integration results; API contract evidence.

Store sanitized evidence under `docs/quality/evidence/06-mobile/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
