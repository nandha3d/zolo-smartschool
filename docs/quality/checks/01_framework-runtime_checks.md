# Phase 01 — Framework, runtime and dependency verification

**Priority:** P0  
**Prerequisites:** None; start here  
**Results file:** [results/01_framework-runtime_results.md](../results/01_framework-runtime_results.md)

## Objective

Verify framework, runtime and dependency verification with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

Latest observed CI failed at composer validate --strict because of unrestricted installer dependency; later jobs skipped. Previous sign-off used PHP 8.4.20 locally. Reconfirm current SHA before remediation.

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
| ZQ-01-01 | Composer strict validation | Reproduce CI warning for sagar/laravel-wizard-installer: *; inspect locked local package version; establish compatible bounded version and update only necessary dependencies/lock metadata. | Strict validation exits 0; no suppressed warning; lock diff reviewed. |
| ZQ-01-02 | Clean dependency install | Install from committed lock on fresh PHP 8.5 environment; verify required extensions and platform requirements; record actual PHP version, not just config.platform.php. | Reproducible install and platform check pass. |
| ZQ-01-03 | Application boot and caching | Boot web and CLI; verify service providers, config/route/view caches and cache clearing; inspect startup warnings and logs. | No fatal errors or unapproved deprecations; cached and uncached behavior equivalent. |
| ZQ-01-04 | Framework compatibility | Review Laravel 13 upgrade changes, PHP 8.5 changes, custom middleware, exception handling, packages and helpers against used code; execute targeted regression tests. | All applicable incompatibilities remediated and evidenced. |
| ZQ-01-05 | Installer and updater | Fresh install and existing install upgrade using disposable central and tenant databases; verify local wizard, preflight and recovery. | Install/upgrade succeeds without losing configuration or data. |
| ZQ-01-06 | Commands and jobs | Inventory Artisan commands, scheduler and queue jobs; smoke-test registration and boot with isolated services. | All expected commands register; no duplicate or missing jobs. |
| ZQ-01-07 | Dependency security | Run Composer audit; review minimum-stability, wildcard constraints, abandoned packages and advisories; verify no forced platform bypass. | No unresolved high/critical vulnerability; dependency decisions documented. |

## Execution commands

```bash
cd PHP_CODE
php -v
composer --version
composer validate --strict
composer install --prefer-dist --no-interaction --no-progress
composer check-platform-reqs
composer audit
php artisan about
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan schedule:list
php artisan route:list --json
```

## Mandatory evidence

PHP version and extensions; composer validation/install/audit logs; lock diff; artisan command output; installer test evidence.

Store sanitized evidence under `docs/quality/evidence/01-framework-runtime/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
