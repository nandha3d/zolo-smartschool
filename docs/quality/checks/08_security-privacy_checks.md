# Phase 08 — Security, authorization and student privacy

**Priority:** P0  
**Prerequisites:** 01; run alongside 02–07  
**Results file:** [results/08_security-privacy_results.md](../results/08_security-privacy_results.md)

## Objective

Verify security, authorization and student privacy with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

A test referenced a live Razorpay key identifier and expected nonempty secrets; actual secret exposure has not been established. Do not print or commit secrets or personal data.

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
| ZQ-08-01 | Credentials and repository history | Scan full reachable Git history, config, tests, dumps and assets for secrets and personal data. Investigate live Razorpay key identifier referenced by tests; verify actual exposure separately. | No real credentials used in tests; exposed credentials revoked/rotated by authorized owner; report redacted. |
| ZQ-08-02 | Authentication and MFA | Test login/OTP/2FA transitions, throttling, password resets, session fixation and invalidation, token revocation. | No authentication or MFA bypass. |
| ZQ-08-03 | Authorization and tenancy | Test every sensitive role, permission, entitlement, record ownership, parent-child and school boundary; direct API calls as unauthorized users. | Zero unauthorized reads/writes or privilege escalation. |
| ZQ-08-04 | Injection and web security | Verify bound SQL, output escaping, CSRF, CORS, security headers, safe redirects, mass assignment and input validation. | No exploitable injection or request-forgery paths. |
| ZQ-08-05 | File and privacy security | Verify private documents, signed access, MIME validation, storage isolation, GPS collection/retention controls, logging and data minimization. | Sensitive records accessible only to permitted users; retention policy enforced. |
| ZQ-08-06 | Payment and webhook security | Test server-calculated amounts, signatures, replay protection, tenant binding, idempotency, invalid and duplicate events using sandbox credentials. | No unauthorized financial state changes or double processing. |
| ZQ-08-07 | Dependencies and scanning | Run SAST, dependency, secret and authorized DAST scans; triage findings with evidence, fix and retest. | No unresolved critical/high risk; accepted lower risks documented with owner and approval. |
| ZQ-08-08 | Audit and abuse controls | Verify sensitive action audit trails, tamper resistance, admin impersonation logging, rate limits and error messages. | Actions traceable; no sensitive values in logs or error responses. |

## Execution commands

```bash
cd PHP_CODE
composer audit
npm audit
# In authorized repository/test environment after configuring tools:
# gitleaks git --redact
# semgrep scan --config <approved-rules>
# trivy fs --scanners vuln,secret .
# Run OWASP ZAP against disposable/staging environment only.
```

## Mandatory evidence

Redacted scan summaries; severity register; test logs; credential rotation confirmation (not values); authorization matrix and remediation evidence.

Store sanitized evidence under `docs/quality/evidence/08-security-privacy/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
