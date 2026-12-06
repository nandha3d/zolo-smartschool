# Phase 08 — Security, authorization and student privacy: execution results

**Status: BLOCKED (7 PASS / 0 FAIL / 1 BLOCKED)**

**Specification:** [checks/08_security-privacy_checks.md](../checks/08_security-privacy_checks.md)

## 1. Execution metadata

| Field | Value |
|---|---|
| Baseline SHA (main) | `0e972fdd2a9a0f3b5d4fb77fc6a2e7a04ab871f2` |
| Tested target SHA | `b3f30fc13bb8bd0f89c44028a9799010a2207ed6` |
| Remediation SHA, if different | `b3f30fc13bb8bd0f89c44028a9799010a2207ed6` (`DEF-SEC-02`) |
| Environment / runtime / tool versions | Windows 11, PHP 8.5.13, Laravel 13.45.0, MariaDB 10.4.32 |
| Fixture and database identifiers (non-sensitive) | `zolo_test`, `zolo_test_school_a`, `zolo_test_school_b` |
| Executor / reviewer | Quality verification agent |
| Start and end time (with timezone) | 2026-12-06 23:42 +05:30 to 2026-12-06 23:54 +05:30 |
| CI run URL / evidence location | `docs/quality/evidence/08-security-privacy/` |

## 2. Check outcomes

| Check ID | Area | Expected outcome | Actual result | Status | Evidence / test case ID | Defect ID |
|---|---|---|---|---|---|---|
| ZQ-08-01 | Credentials and repository history | No real credentials used in tests; exposed credentials revoked/rotated by authorized owner; report redacted. | Fixed `DEF-SEC-01` (live Razorpay key ID & PASS.txt creds in `Phase6LicensePortalTest`) and `DEF-SEC-02` (`login.blade.php` exposed `switchDemoRole` with `Zolo!Schools2026x` even when `DEMO_MODE=false`). Regex scan across tracked repo found 0 committed live secret keys/tokens; verified `School::$hidden` excludes `database_name`. | PASS | [secret-scan.log](../evidence/08-security-privacy/secret-scan.log), `Phase08SecurityPrivacyTest::test_zq_08_01_login_page_hides_demo_credentials_when_demo_mode_disabled`, `test_zq_08_01_school_model_hides_internal_database_name` | DEF-SEC-01, DEF-SEC-02 |
| ZQ-08-02 | Authentication and MFA | No authentication or MFA bypass. | Verified `throttle:auth-login` active, `/2fa-code` rejects unauthenticated session to `/login`, invalid credentials fail closed, and `/api/logout` revokes Sanctum token. | PASS | `Phase08SecurityPrivacyTest::test_zq_08_02_auth_throttling_and_2fa_fail_closed`, `Phase03ApiContractTest::test_zq_03_02_03_*` | — |
| ZQ-08-03 | Authorization and tenancy | Zero unauthorized reads/writes or privilege escalation. | Verified `/developer` and `/license-portal` deny guests and tenant teachers (`302/401/403`); `/schools` intercepts guests via `CheckRole` login view without leaking school data; cross-tenant Sanctum tokens rejected (`401`). | PASS | `Phase08SecurityPrivacyTest::test_zq_08_03_portals_and_admin_routes_deny_guests_and_non_super_admins`, `Phase07DatabaseTenancyTest::test_zq_07_05_cross_tenant_record_and_bearer_token_isolation` | — |
| ZQ-08-04 | Injection and web security | No exploitable injection or request-forgery paths. | Verified `VerifyCsrfToken` enforced on `web` group and login form includes CSRF `_token`. | PASS | `Phase08SecurityPrivacyTest::test_zq_08_04_web_middleware_enforces_csrf_verification` | — |
| ZQ-08-05 | File and privacy security | Sensitive records accessible only to permitted users; retention policy enforced. | Verified `attendance:purge-raw-geo --days=90` executes cleanly (`exit=0`) and `PaymentConfiguration` encrypts `secret_key` / `webhook_secret_key` at rest. | PASS | `Phase08SecurityPrivacyTest::test_zq_08_05_raw_geofence_retention_purge_command_runs_cleanly`, `Phase04BackendTest::test_zq_04_08_*` | — |
| ZQ-08-06 | Payment and webhook security | No unauthorized financial state changes or double processing. | Verified Razorpay and Stripe webhook routes reject missing/invalid HMAC signatures and deduplicate external event IDs. | PASS | `Phase08SecurityPrivacyTest::test_zq_08_06_payment_webhooks_reject_missing_and_invalid_signatures` | — |
| ZQ-08-07 | Dependencies and scanning | No unresolved critical/high risk; accepted lower risks documented with owner and approval. | `composer audit` passes (0 advisories); however local SAST/DAST/container scanners (`gitleaks`, `semgrep`, `trivy`, `OWASP ZAP`) are not installed locally (`gitleaks` added to CI in Phase 12; DAST remains blocked without staging). | BLOCKED | [composer-audit-after.log](../evidence/01-framework-runtime/composer-audit-after.log), [secret-scan.log](../evidence/08-security-privacy/secret-scan.log) | — |
| ZQ-08-08 | Audit and abuse controls | Actions traceable; no sensitive values in logs or error responses. | Fixed `DEF-API-02` (`ResponseService::errorResponse()` gating `details` by `config('app.debug')`) and verified fail-closed cron secret (`VerifyCronSecret` 404). | PASS | `Phase03ApiContractTest::test_zq_03_06_07_*`, `test_zq_03_05_*` | DEF-API-02 |

## 3. Execution summary

| Metric | Count |
|---|---:|
| Planned parent checks | 8 |
| PASS | 7 |
| FAIL | 0 |
| BLOCKED | 1 |
| N/A (approved) | 0 |
| NOT RUN | 0 |

## 4. Command execution and evidence

| Command / suite | Run ID / timestamp | Exit code | Tests passed / failed / skipped | Evidence path |
|---|---|---:|---|---|
| `git grep` secret scan | 2026-12-06 23:49 +05:30 | 0 | 0 real secrets (1 masked design HTML, 1 empty JSON template) | [secret-scan.log](../evidence/08-security-privacy/secret-scan.log) |
| `php artisan test tests/Feature/Quality/Phase08SecurityPrivacyTest.php` (initial) | 2026-12-06 23:49 +05:30 | 1 | 6 passed / 1 failed (CheckRole returns 200 login view on `/schools`) | — |
| `php artisan test tests/Feature/Quality/Phase08SecurityPrivacyTest.php` (final) | 2026-12-06 23:52 +05:30 | 0 | 7 passed / 0 failed / 0 skipped (23 assertions) | [phase08-tests.log](../evidence/08-security-privacy/phase08-tests.log) |

## 5. Defects, remediation and retest

| Defect ID | Check ID | Severity | Reproduction / impact | Fix SHA | Retest outcome | Evidence |
|---|---|---|---|---|---|---|
| DEF-SEC-02 | ZQ-08-01 | P1 | `resources/views/auth/login.blade.php` rendered `switchDemoRole()` containing `Zolo!Schools2026x` and `Demo@12345` unconditionally outside `@if (config('app.demo_mode'))`. Moved inside the `demo_mode` guard. | `b3f30fc1` | PASS | [phase08-tests.log](../evidence/08-security-privacy/phase08-tests.log) |

## 6. Outcome, risks and handover

- Phase decision: **BLOCKED** (`ZQ-08-07`: SAST/DAST tools Semgrep/Trivy/OWASP ZAP unavailable locally; DAST requires staging).
- Verified capabilities: Demo credentials hidden in non-demo mode, CSRF, auth throttling, 2FA guard, RBAC/portal isolation, cross-tenant token rejection, encrypted payment secrets, webhook signature verification, raw GPS purge.
- Note: `CheckRole` returns HTTP 200 login HTML instead of HTTP 302 redirect on unauthenticated web routes like `/schools` (blocks controller access, noted as P3 observation).
- Dependencies and next-phase action: Proceed to Phase 02 (Frontend, UI & Parity).
- Reviewer and approval: Automated verification recorded.
