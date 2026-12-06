# Phase 03 — API and backward compatibility: execution results

**Status: NOT RUN (2 PASS / 5 NOT RUN)**

**Specification:** [checks/03_api-contracts_checks.md](../checks/03_api-contracts_checks.md)

## 1. Execution metadata

| Field | Value |
|---|---|
| Baseline SHA (main) | `0e972fdd2a9a0f3b5d4fb77fc6a2e7a04ab871f2` |
| Tested target SHA | `3be7729ae0e29b85f52b2dbc760eba2a6204bd20` |
| Remediation SHA, if different | `3be7729ae0e29b85f52b2dbc760eba2a6204bd20` |
| Environment / runtime / tool versions | Windows 11, PHP 8.5.13, Laravel 13.45.0, MariaDB 10.4.32 |
| Fixture and database identifiers (non-sensitive) | `zolo_test`, `zolo_test_school_a` (`TESTA001`), `zolo_test_school_b` (`TESTB001`) |
| Executor / reviewer | Quality verification agent |
| Start and end time (with timezone) | 2026-12-06 23:12 +05:30 to 2026-12-06 23:25 +05:30 |
| CI run URL / evidence location | [Follow-up execution evidence](../evidence/follow-up.md) |

## 2. Check outcomes

| Check ID | Area | Expected outcome | Actual result | Status | Evidence / test case ID | Defect ID |
|---|---|---|---|---|---|---|
| ZQ-03-01 | Runtime endpoint inventory | Every removed/changed endpoint has approved migration or backward-compatible handling. | Exported 229 registered API routes (`api-routes-target.json`); diffed `routes/api.php` vs `main` (`0e972fdd`): 0 routes removed, security middleware (`throttle:auth-login`, `cron`) and new module routes added. | PASS | [api-routes-target.json](../evidence/03-api-contracts/api-routes-target.json), `Phase03ApiContractTest::test_zq_03_01_critical_api_routes_registered` | — |
| ZQ-03-02 | Consumer mapping | No orphan client calls; existing supported app contracts pass. | Core login/profile/timetable/subjects/geofence contracts pass; however cross-checking both Flutter `lib/utils/api.dart` files against 229 runtime routes matched 208 endpoints and found 7 unmatched legacy client calls (`get-image`, `parent/store-fees`, `parent/add-fees-transaction`, `parent/fail-payment-transaction`, `parent/fees-paid-list`, `parent/fees-paid-receipt-pdf`, `parent/fees-transactions-list`) still referenced in `studentRepository.dart` / `transportationPaymentRepository.dart`. **Follow-up:** Removed seven unused legacy declarations and their unreachable callers. A PHPUnit gate checks 92 student/parent and 112 staff path constants against runtime routes. Core HTTP contract assertions also pass. | PASS | [phase03-tests.log](../evidence/03-api-contracts/phase03-tests.log), `Phase03ApiContractTest::test_zq_03_02_03_student_teacher_parent_login_and_authenticated_contracts` | DEF-API-01 |
| ZQ-03-03 | Contract and schema | No unapproved breaking changes; contract checks are executable. | Response envelope shapes (`error`, `message`, `data`, `code`, `token`) verified in PHPUnit; formal OpenAPI specification/validator is not configured in the repository. **Follow-up:** Executable PHPUnit checks cover representative envelopes. A complete OpenAPI contract with schema validation is outstanding. | NOT RUN | `Phase03ApiContractTest::test_zq_03_02_public_settings_and_school_details_contracts` | — |
| ZQ-03-04 | Positive and negative tests | Correct status, schema and side effects; no unexpected 5xx. | Verified missing/invalid `school-code` returns HTTP 400 JSON envelope, missing `type` on `/api/settings` returns validation error, and `/api/v1/public/admissions/cycles` returns 200. **Follow-up:** Representative positive and validation cases pass. A route-by-route method, role, and malformed input matrix is outstanding. | NOT RUN | `Phase03ApiContractTest::test_zq_03_04_missing_and_invalid_school_code_rejected_cleanly` | — |
| ZQ-03-05 | Authentication and authorization | No unauthorized read/write or data leakage. | Verified 401 on protected student/parent/staff/geofence routes, 404 fail-closed on `/api/fees-due-notification` without cron secret, and token revocation on `/api/logout`. **Follow-up:** Selected authorization checks pass. Full role-by-resource coverage is outstanding. | NOT RUN | `Phase03ApiContractTest::test_zq_03_05_unauthenticated_protected_endpoints_return_401` | — |
| ZQ-03-06 | Concurrency and retry | No duplicate business effects or lost updates; expected limits enforced. | Verified `throttle:auth-login` applied to login/forgot-password routes and unknown endpoints return safe 404 JSON; webhook idempotency verified in Phase 09 / `Phase2ControlPlaneTest`. **Follow-up:** Throttle registration and webhook deduplication pass. Concurrent writes, retries, and throttling behavior across endpoint families are outstanding. | NOT RUN | `Phase03ApiContractTest::test_zq_03_06_07_unknown_api_endpoint_returns_safe_404_and_details_hidden_when_debug_off` | — |
| ZQ-03-07 | Files and errors | No unauthorized file access, raw stack traces or sensitive data in responses. | Fixed `ResponseService::errorResponse()` leaking exception messages/file paths in `details` when `APP_DEBUG=false`; verified `database_name` hidden from `school-details` and no stack trace on 404 JSON. **Follow-up:** Error redaction passes. File response, access, and caching contracts remain outstanding. | NOT RUN | [phase03-tests.log](../evidence/03-api-contracts/phase03-tests.log), `Phase03ApiContractTest::test_zq_03_06_07_unknown_api_endpoint_returns_safe_404_and_details_hidden_when_debug_off` | DEF-API-02 |

## 3. Execution summary

| Metric | Count |
|---|---:|
| Planned parent checks | 7 |
| PASS | 2 |
| FAIL | 0 |
| BLOCKED | 0 |
| N/A (approved) | 0 |
| NOT RUN | 5 |

## 4. Command execution and evidence

| Command / suite | Run ID / timestamp | Exit code | Tests passed / failed / skipped | Evidence path |
|---|---|---:|---|---|
| `php artisan --env=testing route:list --path=api --json` | 2026-12-06 23:14 +05:30 | 0 | 229 API routes | [api-routes-target.json](../evidence/03-api-contracts/api-routes-target.json) |
| `php artisan test tests/Feature/Quality/Phase03ApiContractTest.php` (initial) | 2026-12-06 23:18 +05:30 | 1 | 4 passed / 2 failed / 0 skipped | Initial test assumption alignment (`type=app_settings`, `cron` 404) |
| `php artisan test tests/Feature/Quality/Phase03ApiContractTest.php` (final) | 2026-12-06 23:20 +05:30 | 0 | 6 passed / 0 failed / 0 skipped (61 assertions) | [phase03-tests.log](../evidence/03-api-contracts/phase03-tests.log) |

## 5. Defects, remediation and retest

| Defect ID | Check ID | Severity | Reproduction / impact | Fix SHA | Retest outcome | Evidence |
|---|---|---|---|---|---|---|
| DEF-API-01 | ZQ-03-02 | P2 | Seven legacy Flutter `api.dart` constants (`get-image`, `parent/store-fees`, `parent/add-fees-transaction`, `parent/fail-payment-transaction`, `parent/fees-paid-list`, `parent/fees-paid-receipt-pdf`, `parent/fees-transactions-list`) have no matching backend route in `routes/api.php` (pre-existing on `main`; active `parent/fees/*` routes exist under `/api/parent/fees`). Removed the unused declarations and unreachable methods after tracing consumers. | `8c58d16` | PASS on retest | Flutter `lib/utils/api.dart` cross-check |
| DEF-API-02 | ZQ-03-07 | P1 | `ResponseService::errorResponse()` returned `$e->getMessage() . ' --> ' . $e->getFile() . ' At Line : ' . $e->getLine()` in `details` even when `APP_DEBUG=false`. Gated `details` by `config('app.debug')`. | `3be7729a` | PASS | [phase03-tests.log](../evidence/03-api-contracts/phase03-tests.log) |

## 6. Outcome, risks and handover

- Phase decision: **NOT RUN**. See the check outcomes above.
- Reviewer and approval: Automated verification recorded.
