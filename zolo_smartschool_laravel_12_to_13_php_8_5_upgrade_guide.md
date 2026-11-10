# Zolo Smart School — Laravel 12 to Laravel 13 and PHP 8.5 Security Upgrade Runbook

**Prepared:** 9 November 2026  
**Repository:** https://github.com/nandha3d/zolo-smartschool  
**Inspected branch:** `main`  
**Inspected commit:** `0e972fdd2a9a0f3b5d4fb77fc6a2e7a04ab871f2`  
**Scope:** `PHP_CODE/`, local installer package, central and tenant databases, web/API routes, add-ons, asset build, and both Flutter clients.  
**Status:** Repository-based implementation plan; **no repository files changed, no Composer resolution or application/runtime tests executed, and no production environment inspected**.

> **Decision:** Upgrade the existing Laravel 12 codebase directly to a currently patched Laravel 13 release and deploy under **PHP 8.5.12 or a newer security-patched PHP 8.5 release**. Keep its tenant-per-database architecture, existing web user experience, current Flutter API contracts, business behavior, and payment integrations intact. Do not combine this effort with a frontend rewrite, an AI feature launch, or a database redesign.
>
>
> **Why the precise PHP patch matters:** PHP security releases on 21 October 2026 fixed critical remote-code-execution issues **CVE-2026-109618** and **CVE-2026-109619**. PHP 8.5.0–8.5.11 are not acceptable deployment targets for this upgrade. Check https://www.php.net/ for any newer patched 8.5 build on the day of rollout.

---

## 1. Objectives and non-negotiable rules

1. Move from **Laravel 12 directly to Laravel 13**; do not repeat the Laravel 10 → 11 → 12 transition needed in ZoloERP.
2. Deploy a **patched, supported PHP 8.5 runtime** for web requests, CLI, Composer, scheduler, and queue workers. Verify the actual loaded runtime, not only the `composer.json` constraint.
3. Resolve Composer incompatibilities correctly; never use `--ignore-platform-reqs`, patch dependency metadata merely to silence the solver, or ship with an unresolved critical/high vulnerability.
4. Preserve central database (`mysql`) and per-school (`school`) separation, tenant selection order, sessions, Sanctum tokens, roles, authorization, and school provisioning.
5. Preserve subscriptions, packages, student and staff data, attendance, timetable, examinations, fees, payment settlement, refunds, and receipts.
6. Maintain compatibility with both released Flutter clients (student/parent and staff); **no mandatory mobile app upgrade to continue using the backend**.
7. Make the smallest safe changes on an isolated upgrade branch. Do **not** regenerate a Laravel 13 starter skeleton or indiscriminately replace legacy `Kernel.php`, console kernel, providers, or route files.
8. Use sanitized, disposable MySQL databases for tests. **Never run `migrate:fresh`, `db:wipe`, tenant provisioning, seeders, or test suites against production databases.**
9. Require evidence of dependency health, migration parity, domain UAT, tenant isolation, secure operations, and a restored backup before production approval.
10. Separate optional Laravel AI SDK/agents, frontend modernization, and non-urgent architecture changes into later PRs.

## 2. Verified project inventory

### 2.1 Current platform and architecture

| Area | Verified repository evidence | Consequence |
|---|---|---|
| Backend | `PHP_CODE/composer.json`: Laravel `^12.0`; lock file has **`laravel/framework v12.69.1`** | Upgrade one Laravel major version, but audit package compatibility. |
| PHP | `composer.json`: `^8.2`; `PHP_CODE/README.md` reports PHP 8.4.20 on one local system | This does **not** confirm any currently deployed CLI/FPM version. Target patched 8.5. |
| Central/tenant DB | `PHP_CODE/config/database.php`, `app/Http/Middleware/APISwitchDatabase.php`, `SwitchDatabase.php` | MySQL 8; dynamically select school database and preserve ordering before authentication. |
| Tenant provisioning | `app/Jobs/SetupSchoolDatabase.php`, `app/Services/SchoolQueueService.php` | New school creates its own database and runs full tenant migrations. Potentially long jobs. |
| Web | `routes/web.php`, `app/Http/Kernel.php`, Blade views, Bootstrap, jQuery | Legacy application structure works today; preserve it. |
| Mobile API | `routes/api.php`, `app/Http/Controllers/Api/` | `school-code` header and Sanctum bearer auth are part of the client contract. |
| Add-ons | `app/Addons/{Canteen,GpsTransport,Hostel,Library,PhotoBooth}` | Add-on providers, routes, DB migrations, features and permissions need separate UAT. |
| Mobile apps | `App code/e-school-saas-student-parent/e-school-saas/`; `App code/eschool-saas-staff/eschool-saas-staff/` | Flutter clients must still authenticate, parse responses and receive the same data. |
| Asset build | `PHP_CODE/package.json` uses **Laravel Mix 6**, Vue 2, Axios 0.25; a `vite.config.js` also exists | Do not assume Vite is active. Audit/build Mix now; modernize in a separate controlled phase. |
| Central migrations | `PHP_CODE/database/migrations/` | Central schema migrations are distinct from school migrations. |
| Tenant migrations | `PHP_CODE/database/migrations/schools/` | Must validate fresh school provisioning and upgrade of **existing** tenant schemas. |
| Automated tests | Example tests plus timetable-focused unit and feature tests | Some coverage exists, but not enough for payment, tenant and operational acceptance. |
| CI | No `.github/workflows/` files found in the inspected tree | Add security, compatibility and regression gates. |
| Deployment | README documents Laravel Herd/local PHP and MySQL; no production deployment manifest inspected | Establish exact VPS/server setup before cutover. |

**Specific test warning:** `tests/Feature/TimetableV2GenerationTest.php` switches to a named demo school database (`zolo_schools_3_demo`) and changes data. Do not run it against a shared or production-like database. Replace the hard-coded dependency with a dedicated isolated test tenant and deterministic fixtures.

### 2.2 Business areas that must not regress

- **Central administration:** schools, tenant lifecycle, onboarding, packages, add-on entitlements, subscriptions, billing and super-admin operations.
- **School operations:** students, guardians, staff, teachers, classes, divisions, subjects, admission, attendance, leave, timetable, exams, grading, announcements and reporting.
- **Financial operations:** fee plans, instalments, outstanding balances, collection, receipts, transportation fees, payment gateways and subscription webhooks.
- **Add-ons:** Library (catalogue and circulation), Hostel (allocation/attendance/gate passes/fees), Canteen (POS/wallet), GPS/transport (routes, vehicle/driver assignments and attendance), and Photo Booth.
- **Mobile workflows:** student, guardian and staff logins; `school-code` propagation; child selection; assignments, notifications, exam results, downloads, timetable, and staff actions.

### 2.3 Files likely to require edits

| File or area | Expected work |
|---|---|
| `PHP_CODE/composer.json`, `composer.lock` | PHP/Laravel constraints, Tinker, PHPUnit and package resolutions. |
| `PHP_CODE/packages/laravel-wizard-installer/composer.json` | **Explicit Laravel 13 blocker**: local package allows only `^10|^11|^12`. |
| `PHP_CODE/config/installer.php` | Server preflight still says PHP >=8.2; align with desired patched PHP 8.5 policy. |
| `PHP_CODE/app/Http/Middleware/VerifyCsrfToken.php` | Review new Laravel 13 request-forgery middleware, exclusions and signed webhooks. |
| `PHP_CODE/app/Http/Kernel.php`, `app/Providers/RouteServiceProvider.php` | Keep existing bootstrap while checking priority ordering, route registration and new behavior. |
| `PHP_CODE/config/cache.php`, `config/session.php`, `config/sanctum.php` | Cache deserialization, session continuity and token behavior. |
| `PHP_CODE/config/queue.php`, `app/Jobs/SetupSchoolDatabase.php` | Reconcile long provisioning-job timeout and `retry_after`. |
| `PHP_CODE/phpunit.xml`, `PHP_CODE/tests/` | PHPUnit 12 XML migration and isolated tenant fixtures. |
| `PHP_CODE/package.json`, `package-lock.json` | Vulnerability audit, build reproducibility, frontend compatibility. |
| `PHP_CODE/app/Http/Controllers/SystemUpdateController.php` | High-risk ZIP updater; production lockdown/retirement. |
| `PHP_CODE/app/Http/Controllers/DatabaseBackupController.php` | Signed archive validation and SQL restore security regression. |
| `.github/workflows/` (new) | CI, security and PHP 8.5 compatibility gates. |

## 3. Target release and support policy

| Component | Required target | Notes |
|---|---|---|
| Laravel | Latest tested patched **13.x** | Laravel 13 released 17 March 2026; security support to 17 March 2028. |
| PHP production | Latest stable **8.5.x, at least 8.5.12** | PHP 8.5 active support to 31 Dec 2027; critical security support to 31 Dec 2029. |
| PHP contingency | Patched **8.4.27+** only if 8.5 has an evidenced blocker | Laravel 13 supports PHP 8.4, but fallback needs a separate approved compatibility decision and its own runtime gate. |
| MySQL | Existing MySQL 8 family | Do not upgrade the DB server as part of this framework change unless a separately verified requirement demands it. |
| PHPUnit | 12.x supported release | Laravel 13 upgrade guide specifically recommends `^12.0`. |
| Laravel Tinker | 3.x supported release | Laravel 13 upgrade guide specifically recommends `^3.0`. |
| Composer | Current supported Composer 2.x | Verify `composer validate`, platform requirements, solver, installed extensions and audit. |
| Node/Flutter | Versions validated by their toolchains | No arbitrary version jump during the PHP/Laravel migration. |

**PHP 8.5 compatibility checks:** inspect its official migration guide for changed warnings/exceptions, `finfo`/file handling, PDO fetch behavior, float→int casts, and the fact that OPcache is built into PHP 8.5 (remove obsolete explicit `zend_extension=opcache.so` loading where applicable). See https://www.php.net/manual/en/migration85.incompatible.php.

**Required PHP extensions:** `curl`, `pdo`, `pdo_mysql`, `zip`, `mbstring`, `fileinfo`, `openssl`, `gd`, `exif`, `bcmath`, `ctype`, `dom`, `filter`, `hash`, `session`, `tokenizer`, `xml`, `intl` if the app or libraries need it; verify extension modules with the exact selected PHP executable. Add others only after real package/runtime checks.

## 4. Exact dependency blocker matrix

The version values below come from the inspected **`composer.lock`**, not an assumption based on declared constraints.

| Package | Locked version | Laravel 13 / PHP 8.5 treatment | Gate |
|---|---|---|---|
| `laravel/framework` | `v12.69.1` | Resolve supported, patched `^13.0`. | Required |
| `laravel/tinker` | `v2.11.1` | **Blocker**: locked version declares Illuminate only through 12. Move to `^3.0`. | Required |
| `sagar/laravel-wizard-installer` (local path package) | `dev-master` | **Blocker**: `packages/laravel-wizard-installer/composer.json` permits framework only through `^12`. Audit source, update package constraint to include `^13` only after functional compatibility testing. | Required |
| `barryvdh/laravel-debugbar` | `v3.16.5` | **Dev blocker**: locked version limits Illuminate to `^10|^11|^12`. Upgrade to a genuinely supported fork/version or remove from dev environment; do not bypass solver. | Required if keeping dev package |
| `phpunit/phpunit` | `11.5.56` | Move to `^12.0` and update `phpunit.xml` where needed. | Required |
| `laravel/sanctum` | `v4.3.3` | Lock declares Illuminate `^11|^12|^13`. Keep compatible supported 4.x; validate tenant token storage and abilities. | Test |
| `laravel/ui` | `v4.6.3` | Lock declares Illuminate `^9|^10|^11|^12|^13`. Verify current auth scaffolding behavior. | Test |
| `spatie/laravel-permission` | `6.25.0` | Lock declares Illuminate through 13. Do **not** force a major version jump merely for Laravel 13. Test cache and tenant roles. | Test |
| `barryvdh/laravel-dompdf` | `v3.1.2` | Lock declares Illuminate through 13. Test fee receipts, student exports and other PDFs. | Test |
| `maatwebsite/excel` | `3.1.70` | Lock declares Illuminate through 13. Test import/export templates, formulas and large datasets. | Test |
| `dacoto/laravel-env-set` | `2.2.0` | Lock declares Illuminate through 13. Test installer/environment flow, not just package resolution. | Test |
| `barryvdh/laravel-ide-helper` | `v3.7.0` | Lock declares Illuminate through 13. Dev-only. | Test |
| `nunomaduro/collision` | `v8.9.5` | Verify current release supports framework/PHP/PHPUnit combination. | Composer solver |
| `laravel/sail` | `v1.67.0` | Declares Illuminate through 13; review if used. | Composer solver |
| `awobaz/compoships` | `3.1.0` | Test composite-key Eloquent relationships on Laravel 13. | Regression |
| `cboden/ratchet` | `0.4.x-dev` | Old WebSocket stack on a development branch; check maintenance, security and PHP 8.5 behavior. | Review |
| `mahesh-kerai/update-generator` | Declared `^3.1` | Review update delivery, code loading, signatures and compatibility; prefer controlled CI/CD. | Security review |
| `razorpay/razorpay` | `2.9.3` | Test callback signing, amount/currency and duplicate delivery. | Payment UAT |
| `stripe/stripe-php` | `v17.6.0` | Test webhook authentication, subscriptions, refunds and idempotency. | Payment UAT |
| `google/apiclient` | `v2.19.4` | Test configured Google/FCM services; current Flutter push is described as disabled in README. | Integration UAT |
| `intervention/image` | `3.11.8` | Test image resizing, uploads and PHP GD/Imagick availability. | Regression |
| `roave/security-advisories` | `dev-latest` | Keep advisory conflict protection, but also run `composer audit`; do not treat it as proof of zero vulnerabilities. | Required |

**NPM finding:** `package.json` uses Vue **2.6**, Axios **0.25**, Laravel Mix 6, older webpack-era dependencies and no Vite package dependencies. `vite.config.js` exists but the active scripts are Mix. Run `npm ci` and `npm audit` on the actual lockfile. Address critical/high exploitable frontend vulnerabilities before production; plan Vue 3/Vite separately unless they are unavoidable for a safe patch.

**Constraint discipline:** do not upgrade every package to its newest major without need. Do not set a fake `config.platform.php` and call it validation. The solver and tests must run with **real patched PHP 8.5**.

## 5. Security status — current code versus older reports

The repository's `SECURITY_AUDIT_2026-09.md` was written before later changes. Its open-finding list **must not be repeated as current status without rechecking**.

| Control | Current code evidence | Required disposition |
|---|---|---|
| Sanctum expiry | `config/sanctum.php` defaults to 30 days; `app/Console/Kernel.php` schedules token pruning | **Implemented in code**; test actual expiry, token revocation and scheduler. |
| Login throttling | `Auth/LoginController.php` explicitly limits attempts and tracks failures | **Implemented in code**; test both central and tenant paths, lockout/unlock and user enumeration. |
| Session encryption | `config/session.php` uses `SESSION_ENCRYPT`, default `true` | **Implemented in code**; verify staging session compatibility and secure cookies. |
| Payment secret encryption | `PaymentConfiguration` encrypts `secret_key`/`webhook_secret_key`; 16 Oct 2026 migrations included centrally and for schools | **Implemented in code**; confirm all tenants were migrated; preserve `APP_KEY` for decryption. |
| CORS | `config/cors.php` defaults to application origin, supports explicit allowlist | **Improved in code**; verify deployed environment has real origins and no inappropriate wildcard. |
| Backup archive validation | `DatabaseBackupController` uses an HMAC manifest and restricted SQL statement handling, despite still using `DB::unprepared` | **Improved in code**; adversarial test scope, SQL parser, table allowlist, size, decompression and path traversal. |
| Dangerous HTTP maintenance routes | September audit says exposed routes removed; web routes also document removed public scheduler route | Recheck `route:list`, authorization and guest 404/403 behavior on the final build. |
| Installed demo credentials | `PHP_CODE/README.md` contains example accounts **and passwords** in a public repo | **Immediate security action:** verify no demo credentials are active on any real environment; rotate/revoke as needed, remove secrets from public documentation and review history. Never copy credentials into the upgrade kit. |
| ZIP-based system updater | `SystemUpdateController` accepts uploaded ZIPs, extracts code and `require`s archive-provided PHP; guarded by Super Admin check | **High-risk administrative code execution surface.** Disable in production or replace with signed, reviewed deployment. Test upload/payload boundaries. |
| DB isolation privileges | README requires DB create/drop privileges; same credentials used for tenants | Restrict DB/user privileges and naming to reviewed tenant prefix; ensure no cross-tenant access. |
| Queue retry timing | `config/queue.php` has `retry_after=90`; provisioning worker described with `--timeout=3600` | **Operational blocker:** long job can be retried by a second worker before completion. Make `retry_after` safely greater than effective job/worker timeout, review per-job `$timeout` and Supervisor `stopwaitsecs`. |
| Dependency health | No current `composer audit`/`npm audit` execution evidence | Collect audited evidence on the upgrade branch before signoff. |

**Threat model to include:** tenant enumeration through school codes, school-to-school IDOR, Sanctum auth before DB switch, privilege escalation, login brute force, unsafe uploaded media, payment webhook replay, backup restore abuse, super-admin code updater, long-running tenant setup jobs, websocket authentication and PII exposure in logs/backups.

**Do not claim "all vulnerabilities patched" solely from the version numbers.** Gate the release on scans, functional security tests and a runtime configuration review.

## 6. Phase 0 — baseline and recovery preparations

### 6.1 Create a dedicated upgrade branch

In a local **authorized** checkout:

```bash
git checkout main
git pull --ff-only origin main
git status --short
git switch -c upgrade/laravel13-php85
cd PHP_CODE
```

Save the precise source SHA, `composer.json` and lock hash, `package-lock.json`, runtime versions and dependency list in a private upgrade evidence folder. Do not overwrite a branch with unreviewed existing changes.

### 6.2 Capture baseline (read-only)

```bash
php -v
php --ini
php -m
composer --version
composer validate --strict
composer check-platform-reqs
composer show --locked --direct
composer outdated --direct
composer audit
composer why-not laravel/framework 13.0.0
composer why-not php 8.5.12
node --version
npm --version
npm ci
npm audit
php artisan about
php artisan route:list --json > ../baseline-routes.json
php artisan migrate:status
php artisan schedule:list
php artisan test  # ONLY after ensuring the tests use disposable databases
```

If commands fail on baseline, record the failure honestly and classify it as pre-existing versus upgrade-induced. `composer why-not` output is advisory while declared constraints still target Laravel 12; re-run after updating manifests.

**Never run the timetable tests unchanged on a live or shared demo database.** Create separate test schema(s) and fixtures first. When the web is served by Herd/ServBay, verify which PHP binary `php` actually invokes. On a VPS, separately inspect PHP-FPM and worker/scheduler binaries.

### 6.3 Obtain verified recovery points

- Export the central database, enumerate every school database and take transaction-consistent backups of **all** tenants; verify at least one complete restore on a separate server/instance.
- Back up private file storage, school uploads, receipts, documents, generated PDFs and any related external object storage consistently with the DB snapshot.
- Record baseline counts and checksums per tenant: schools, users, roles, students, guardians, teachers, fee transactions, subscription state, pending fees, attendance and timetable records.
- Retain old code artifact, old Composer lock, deployed runtime, server config, scheduler/worker definitions and `APP_KEY` in secured recovery storage. Do not put secrets or raw customer database dumps in Git.
- Document maintenance window, old PHP runtime availability, schema changes, data-loss implications and owner-approved rollback process.

## 7. Phase 1 — install and verify patched PHP 8.5

**Preferred:** side-by-side patched PHP 8.5 with dedicated FPM pool/vhost and the application-specific CLI path. Do not replace other applications' machine-wide runtime.

1. Install **8.5.12 or later patched 8.5** via a trusted maintained distribution/OS repository, including required extensions.
2. Confirm exact CLI PHP binary used by Composer, Artisan, cron and Supervisor. Check FPM separately via service configuration and controlled local diagnostics; do not expose `phpinfo()` publicly.
3. Review `php.ini`: `display_errors=Off` for production, `log_errors=On`, `expose_php=Off`, appropriate `memory_limit`, upload/request limits, `date.timezone`, secure session settings and OPcache policy. PHP 8.5 has OPcache built-in; remove stale explicit module loading if present.
4. Ensure FPM and CLI agree on timezone and modules: PDO MySQL, ZIP, GD, fileinfo, curl, bcmath, mbstring, XML, OpenSSL and any app-specific extensions.
5. Run `composer check-platform-reqs` against the **real** target binary, check TLS/OpenSSL and CA bundle, and run representative image, Excel and PDF tasks.
6. Run PHP 8.5 deprecation/error logging in staging, then fix real incompatibilities without hiding errors.

**Example preflight** (replace `php8.5` with the actual verified binary name/path):

```bash
php8.5 -v
php8.5 -m
php8.5 --ini
php8.5 -r 'printf("PHP=%s; SAPI=%s\n", PHP_VERSION, PHP_SAPI);'
php8.5 -r 'foreach (["pdo_mysql","zip","gd","curl","mbstring","fileinfo","openssl","bcmath"] as $x) { echo $x, ": ", extension_loaded($x) ? "OK" : "MISSING", PHP_EOL; }'
php8.5 /path/to/composer.phar check-platform-reqs
```

On Windows/Herd, explicitly select Herd's patched 8.5 binary, relink/restart the site, and recheck the actual version. Do not assume the binary named `php` is the same as the web runtime.

## 8. Phase 2 — resolve Composer and the local installer

### 8.1 Apply reviewed manifest changes

Edit `PHP_CODE/composer.json` with these **target constraints**, keeping other packages until dependency testing establishes a necessary change:

```json
{
  "require": {
    "php": ">=8.5.12 <8.6",
    "laravel/framework": "^13.0",
    "laravel/tinker": "^3.0"
  },
  "require-dev": {
    "phpunit/phpunit": "^12.0"
  }
}
```

**This is a partial manifest example, not a replacement `composer.json`.** The strict PHP version is an intentional deployment policy for this upgrade; Symfony/Laravel themselves permit broader supported versions. If an approved 8.4 fallback is needed, document and apply a separate compatible policy. Always enforce the actual patch version at deployment.

In `PHP_CODE/packages/laravel-wizard-installer/composer.json`, audit source compatibility and then adjust the package requirements to support Laravel 13, for example `"laravel/framework": "^12.0|^13.0"` and a PHP constraint aligned with the final supported runtime. Do not blindly update this path package; test installer preflight, providers, DB writes, environment setup, `config:cache` and failure paths.

In `PHP_CODE/config/installer.php`, update the displayed PHP version and the actual `php` requirement check to your validated PHP 8.5 policy. Verify the custom requirement checker parses the new version correctly.

**Debugbar:** pinned `^3.15` is a known incompatible dev dependency. Check for a supported current release or remove it from the development requirements while retaining its config only if harmless. Do not permit a dev-only package to block the production framework or disable security checks.

### 8.2 Resolve with PHP 8.5, not PHP 8.4

```bash
# Review edited composer.json and custom package metadata first.
composer validate --strict
composer update --with-all-dependencies --no-scripts
composer check-platform-reqs
composer audit
composer show --locked --direct
composer why-not laravel/framework 13.0.0
```

If the dependency solver fails, use its actual conflict chain. Fix/package-replace the precise blockers; avoid broad arbitrary updates, temporary `--ignore-platform-reqs` and fake `composer.lock` edits. Review the full lock diff for unexpected upgrades/downgrades. Once packages and application bootstrap are compatible, run trusted Composer scripts/package discovery in staging and `php artisan about`.

**Suggested checkpoint:** commit only the reviewed package constraints, local installer changes and new `composer.lock` after tests; record dependency resolution and audit evidence in `docs/upgrade/dependency-matrix.md`.

## 9. Phase 3 — Laravel 13 framework and PHP compatibility fixes

Review the **official 12.x → 13.x upgrade guide**: https://laravel.com/docs/13.x/upgrade. Items especially relevant to this codebase:

| Laravel 13 change | Zolo Smart School check |
|---|---|
| `VerifyCsrfToken` renamed to `PreventRequestForgery` with request-origin (`Sec-Fetch-Site`) checks | Review `app/Http/Middleware/VerifyCsrfToken.php`, `Http/Kernel.php`, login, AJAX forms and payment webhook exclusions. Keep correct CSRF protection; do not make broad wildcard exclusions. |
| Cache `serializable_classes` defaults toward safe class allowlisting | Review `config/cache.php`, model/object caching and installer. Add explicit allowlist or convert cached objects to arrays, never disable protection globally without review. |
| MySQL/MariaDB `upsert` requires nonempty `uniqueBy` | Search all `upsert()` calls; validate tenant synchronization, timetable, imported student/fee data and migrations. |
| Joined `DELETE` with `ORDER BY`/`LIMIT` now compiles those clauses | Identify affected Eloquent/DB queries; on MySQL 8 such syntax may error rather than silently ignore limits. Rewrite with subquery/ID selection when needed. |
| Session serialization security default can change to JSON | Keep existing session behavior for the framework upgrade or consciously invalidate sessions after testing; verify existing encrypted sessions and tenant context. |
| Default cache/session prefixes can change | Existing `config/cache.php` and `config/session.php` define names; ensure existing sessions/caches are not accidentally orphaned or shared across deployments. |
| Domain route precedence changed | Verify `routes/web.php`, add-on routes, public school-site and any subdomain patterns. |
| Model booting, collection serialization and polymorphic pivot behaviors | Check `app/Models/`, `awobaz/compoships`, role models and cached Eloquent objects. |
| Bootstrap pagination view aliases | Test Bootstrap-based tables, listings and navigation. |
| Queue event payload/contracts changed | Audit custom queue listeners, job hooks and wrappers if implemented. |
| PHP 8.5 exceptions/warnings | Run tests with `error_reporting(E_ALL)`, particularly date, upload, ZIP, PDO, string/number conversions. |

**Do not migrate to Laravel 13's minimal bootstrap format as a prerequisite.** This project has working `app/Http/Kernel.php`, `app/Console/Kernel.php`, `app/Providers/RouteServiceProvider.php` and a legacy `bootstrap/app.php`. The old application structure can remain while upgrading; validate relevant behaviors rather than swapping the skeleton.

### 9.1 CSRF and webhook safeguards

- Confirm existing exception patterns are no broader than necessary; verify payment endpoints validate vendor signatures independently.
- Test same-origin web POSTs and AJAX requests (login, form submissions, attendance, fees, add-on settings) with and without expected CSRF token/origin headers.
- Test external Stripe/Razorpay callbacks under the new middleware, ensuring **verified callbacks succeed and forged callbacks fail**.
- Do not disable `PreventRequestForgery` across the entire web group to make tests green.

### 9.2 Check PHP 8.5-sensitive code paths

- ZIP extraction and SQL import/restore, CSV/Excel import, PDF generation, image transforms and uploads.
- Type juggling in amounts, roll numbers and school IDs; fileinfo invalid filenames; PDO fetch modes and scalar casts.
- Model serialization and cache usage, dependency closures, custom provider `boot()` methods and migration column assumptions.
- Tests capturing deprecations/fatal warnings; do not suppress regressions with blanket `error_reporting(0)`.

## 10. Phase 4 — tenant and database safety (release-critical)

### 10.1 Preserve request context order

1. Central requests authenticate against the correct central database.
2. Tenant web requests restore the authorized tenant from session and set the `school` connection before using tenant models.
3. Mobile requests use the `school-code` header to resolve a valid tenant, then authenticate the bearer token **against that tenant's database**.
4. Existing middleware ordering in `app/Http/Kernel.php` intentionally positions `DemoMiddleware`, `APISwitchDatabase`, `SwitchDatabase` before authentication; Laravel 13 must not reorder these in a way that loads Sanctum tokens from the central DB.
5. An arbitrary caller-controlled `school-code` must never by itself authorize access; validate active school, user, token, policy and relevant school membership.
6. Reset/purge DB connection, authentication and permission cache between tenant contexts in tests, jobs and long-lived workers.

**Mandatory cross-tenant test:** create two disposable schools A/B with distinct records; attempt A-token + B-header, B resource IDs under A, guardian child swaps, mismatched school web session, revoked token, and super-admin access. Every unauthorized cross-tenant attempt must fail without exposing data or mutating B.

### 10.2 Central and school migrations

- Baseline central `database/migrations/` and tenant `database/migrations/schools/` separately. The tree includes October 2026 schema changes for payment secret encryption, timetable, GPS, library, hostel, canteen, period attendance and vehicle management.
- Run `migrate:status` **for the central DB and for representative existing tenants**. For school connection, supply **an explicit disposable DB** in test config; never assume the default DB points at the intended tenant.
- Compare clean fresh-schema creation with upgrading a copied old tenant DB. Check `migrations` table, index/foreign-key state, types, charset, table counts and sample data.
- Avoid rewriting already-applied historical migrations. Add an idempotent repair migration only where necessary and review data-backfill side effects.
- Verify sensitive 16 Oct payment-secret encryption migrations ran in all relevant databases before relying on encrypted casts; backup/restore must preserve the original `APP_KEY`.
- Test `DB_STRICT=true` on a separate workstream; do **not** silently enable stricter SQL modes in the same cutover without regression evidence.

### 10.3 Provisioning and the long-job retry issue

`app/Jobs/SetupSchoolDatabase.php` may run tenant migrations for around 28 minutes according to the README, and workers are documented using `--timeout=3600`. **`config/queue.php` still has `retry_after=90`.** This mismatch may allow an in-progress provision job to be delivered to another worker, causing duplicate provisioning.

- Set database queue `retry_after` **greater than** the longest effective worker/job timeout, with headroom. Select values from real benchmarking (e.g., if 3600s worker timeout is genuinely needed, use a tested retry interval above 3600s), not an arbitrary blanket setting.
- Set `$timeout` and retry/backoff/failure strategy in provisioning job as appropriate; align queue worker `--timeout` and Supervisor `stopwaitsecs`.
- Make provisioning idempotent; protect against two workers creating or migrating the same school concurrently, including DB prefix/naming validation.
- Test success, timeout, SIGTERM, retry, interrupted DB creation, partial tenant migrations, and recovery without corrupting the central school record.
- Validate scheduling of `subscriptionBill:cron` and `tokens:prune-expired` on the selected PHP 8.5 binary.

## 11. Phase 5 — finance, authentication, integrations and add-ons

### 11.1 Finance and payment invariants

- Generate a before/after ledger of **total received fees, outstanding fees, refunds, subscriptions, payments, receipts, instalments and duplicates** per isolated test tenant.
- Reconcile persisted payment state with the gateway; verify money units and decimal precision are unchanged.
- Test Razorpay, Stripe and other **configured** gateways with test keys and signed webhooks; reject invalid signatures, enforce idempotency, avoid duplicate fee/subscription credits on repeated callbacks, and preserve receipt links.
- Check the new encrypted `PaymentConfiguration` casts, old encrypted data, `APP_KEY` stability and tenant connection selection.
- Verify public webhook routes are intentionally unauthenticated **only at HTTP auth layer** and are signed/verified before business effects.

### 11.2 Auth and student data

- Central super-admin and tenant school-admin login, forced password change, 2FA, invalid attempts, account lockout, logout, reset, and session renewal.
- Mobile student/guardian/staff authentication, token abilities, 30-day expiry default, rotation/revocation and 401 handling.
- School/guardian/child authorization, staff-only endpoints and permission cache isolation.
- Verify student/guardian personal data and private documents are never available across tenants or via predictable public URLs.

### 11.3 Add-ons and APIs

- Library: catalogue, issue/return, overdue and circulation permissions.
- Hostel: room/beds, check-in/out, gate pass, attendance and fees.
- Canteen: item pricing, POS, wallet balance/payment and reversal.
- GPS: pickup/drop stops, route editing, vehicle/driver assignments, trip events and location authorization.
- Timetable V2: teacher conflicts, subject load, room/resource locking, generation determinism, preview/apply/undo and period attendance.
- Photo Booth: image upload limits, authorization and secure output files.
- Ensure add-on route groups keep auth, tenant middleware, permissions and rate limits after framework upgrade.

## 12. Phase 6 — automated tests and CI

### 12.1 Fix test infrastructure before running it

1. Migrate `PHP_CODE/phpunit.xml` to the supported PHPUnit 12 configuration and validate it with `vendor/bin/phpunit --version` and `--list-tests`.
2. Create a **separate central test database and at least two isolated tenant databases**. Use unique CI identifiers and never point at an existing local demo/production DB.
3. Refactor `TimetableV2GenerationTest.php` to use seeded disposable test tenants, cleanup/transactions where safe, and no hard-coded shared `zolo_schools_3_demo` dependency.
4. Ensure tests can create needed schemas without broad wildcard `DROP DATABASE` grants beyond CI-managed DBs.
5. Cover old tests, then add feature/integration tests for tenant isolation, API authentication, 2FA, fee settlement, webhook signatures, subscription billing, archived school access, installer and add-ons.
6. Add smoke tests for long queue jobs and scheduled commands; use an isolated queue so tests cannot consume production jobs.

### 12.2 Minimum CI gate (design, not a claimed passing workflow)

- GitHub Actions on PR and protected main: pinned and reviewed actions, least-privilege read permissions, no production secrets on untrusted PRs.
- Matrix: patched **PHP 8.5** and MySQL 8.x (production-compatible). Optional PHP 8.4 compatibility on a separate fallback branch, not required when Composer targets 8.5 only.
- Steps: `composer validate --strict`; `composer install --no-interaction --prefer-dist`; `composer check-platform-reqs`; `composer audit`; PHP lint/static analysis where configured; PHPUnit 12; fresh central and school migrations; API/tenant security suites; `npm ci`; `npm audit` policy; `npm run production`; Flutter `flutter pub get` and `flutter analyze` for both apps where mobile code changes.
- Save failure logs and evidence without credentials, user PII, payment secrets or production DB exports. No green CI label until **actual checks execute**.

### 12.3 Acceptance matrix — all required

| ID | Test | Minimum acceptance |
|---|---|---|
| C01 | PHP/Composer | CLI and FPM patched 8.5; all platform requirements met; no critical/high unresolved dependency advisory. |
| C02 | Laravel boot/cache | `artisan about`, provider discovery, `config:cache`, `route:cache`, `view:cache` and actual page rendering succeed. |
| C03 | Fresh database | Central + brand-new tenant migrations finish and reference records exist. |
| C04 | Existing database | Upgrade a restored old tenant without table loss or data corruption; migration statuses match. |
| C05 | Tenancy | A/B cross-tenant negative tests all deny access. |
| C06 | Admin/auth | Login, lockout, 2FA, password change, roles, permissions, logout succeed. |
| C07 | Mobile auth/API | Student/parent/staff clients work without contract-breaking changes. |
| C08 | Fees/subscriptions | Before/after totals and receipts reconcile; no unexpected duplicates. |
| C09 | Payment webhooks | Valid signed callback works once; forgery and replay do not duplicate effects. |
| C10 | Academic workflows | Student, staff, attendance, timetable, exams, reporting and exports pass. |
| C11 | Add-ons | Library, hostel, canteen, GPS transport and Photo Booth permission/workflow tests pass. |
| C12 | Provisioning | School creation runs once, recovers safely from a fault and does not double-run on another worker. |
| C13 | Security | CSRF, upload, backup restore, updater restrictions, PII exposure and tenant IDOR checks pass. |
| C14 | Operations | Scheduler, workers, logs, HTTPS cookies, FPM restarts, monitoring and backup restore pass. |
| C15 | Rollback | Reverting code/runtime and restoring the tested data snapshot is rehearsed. |

Record results in `docs/upgrade/uat-signoff.md` with environment, SHA, tester, time, PASS/FAIL, evidence, defects, waiver approver and final release owner.

## 13. Phase 7 — deployment and operations

### 13.1 Staging

1. Deploy a reviewed build from the upgrade branch using the committed `composer.lock`, **not** an on-server dependency solve.
2. Use exactly the target PHP 8.5 CLI/FPM and extensions; build assets from `package-lock.json`.
3. Restore a sanitized but representative central + multi-school snapshot with storage, tenant schemas and secret references.
4. Test running migrations under manual approval; inspect `migrate:status` before and after and perform schema diff.
5. Run the entire matrix in §12 and review security scan and log evidence.
6. Dry-run switching the app-specific FPM pool/vhost, restarting queue workers and scheduler safely, then rollback.

### 13.2 Production cutover

**No automatic destructive operations. Every step below needs release approval.**

1. Announce maintenance and change freeze; pause tenant creation, fee writes, webhook processing where safely supported, and scheduler actions. Account for in-flight external gateway callbacks rather than losing them.
2. Complete verified central + **every-tenant** backups and relevant storage snapshot. Validate restore credentials and preserve `APP_KEY` securely.
3. Capture pre-cutover business counts, outstanding fees, subscriptions, transaction IDs, queues, pending jobs, logs, and old release SHA/lock.
4. Deploy tested code and assets to a separate release location. Install `composer.lock` under patched PHP 8.5 using `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` with platform checks. Do not run `composer update` in production.
5. Place Laravel in maintenance mode; stop/drain **long-running** queue workers and cron safely. Ensure webhook handling has a controlled retry/replay plan.
6. Run only **approved**, verified central and tenant migration commands (tenant migrations are separate) with explicit DB selection. Do not indiscriminately call `php artisan migrate --force` on the wrong default DB and assume it covers all tenants.
7. Point only the Smart School site to the dedicated PHP 8.5 FPM pool. Verify FPM version, TLS, Nginx/Apache config and route behavior; do not change unrelated hosted apps.
8. Clear/build application caches after verifying all runtime settings; verify `php artisan optimize:clear`, `config:cache`, `route:cache`, `view:cache` succeed. Avoid caching config until direct `env()` uses are checked.
9. Restart queue workers on the new binary with corrected `retry_after`, timeout and stop-wait policies. Restart scheduler/cron with the same PHP binary; check `schedule:list`.
10. Restore traffic and verify non-destructive smoke tests: login, public school pages, tenant API read, student/guardian auth, sample reports, system health, add-on access and one controlled sandbox payment.
11. Monitor 5xx/errors, slow requests, FPM memory, failed jobs, duplicate provisions, payment mismatches, tenant DB connections, emails, notifications and webhook retries.

**Herd/local note:** this repo is a nested app at `PHP_CODE/public`. The README says Herd must link from `PHP_CODE`, not the repository parent. Preserve that layout and confirm the selected PHP binary after linking.

### 13.3 Deployment security configuration

- Set `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, secure/HTTP-only cookies, correct `APP_URL` and strict CORS allowlist. Keep `APP_KEY` stable and secret.
- Set and protect `CRON_SECRET` if using signed scheduler-driven endpoints; prefer server-side scheduler commands over unauthenticated HTTP triggers.
- Restrict admin control panels, installer and ZIP-based system updater. **Prefer disabling uploaded code updates** in production; release code only from reviewed CI/CD artifacts.
- Restrict writable permissions to `storage/`, `bootstrap/cache` and required upload storage, not the source tree; enforce public web root `PHP_CODE/public`.
- Limit tenant DB `CREATE/DROP` permissions and validate generated names before interpolating identifier SQL.
- Rotate any demo or exposed credentials and enforce no default mobile credentials in release Flutter configuration (`showDefaultCredentials=false`).
- Define separate, secured backup encryption, retention and restoration rules for sensitive student/staff/guardian records.

## 14. Rollback and data recovery

**A code-only Git reset is not a full rollback when PHP runtime, database or encrypted content may change.**

- **Code/runtime regression, no incompatible schema change:** stop new writes, restore previous code and `composer.lock`, switch the app-specific FPM pool/CLI workers/scheduler back to the preserved old supported runtime, clear caches and run read-only checks.
- **Migration or data corruption:** stop writes immediately, preserve error logs and DB snapshots, decide with release owner whether a safe forward fix exists. If not, restore **central and all impacted tenant databases plus matching storage** to one consistent point. Reconcile gateway callbacks that arrived after the snapshot before reopening fees/subscriptions.
- **Payment mismatch:** suspend money-mutating endpoints, compare gateway transaction IDs to local records, restore/reconcile idempotently; never blindly replay a webhook.
- **Security incident:** isolate exposure, preserve audit evidence, rotate compromised secrets/sessions/tokens, investigate and redeploy a patched release; rolling back alone may restore a vulnerable runtime.
- **Encryption:** payment secrets and sessions use `APP_KEY`; never regenerate the key as an upgrade step. Preserve it securely for recovery.

Perform a complete staging rollback rehearsal and record achievable restoration time, data-loss window, responsible owner and test evidence.

## 15. Evidence files and proposed commit checkpoints

Use a private or non-sensitive `docs/upgrade/` folder in the **upgrade branch** if you later implement the guide:

| Evidence | Contents |
|---|---|
| `baseline.md` | Original SHA, environment, PHP/FPM versions, MySQL family, ext list, routes, database counts, known failing tests. |
| `dependency-matrix.md` | Package-by-package old/new constraints, solver blocker, justification, audit result and lock diff. |
| `security-findings.md` | Vulnerability IDs, severity, exploitability, actual fix, ownership, verification. No secrets or PII. |
| `migration-matrix.md` | Central and representative tenant migration statuses, schema compare, backfill and rollback classification. |
| `uat-signoff.md` | C01–C15 check results, defects, test evidence, approvers, go/no-go. |
| `deployment.md` | Server commands/paths, release SHA, approvals, maintenance, worker/FPM specifics, monitoring and rollback steps. |

Suggested commits:

1. `chore(upgrade): capture Laravel 12/PHP baseline and isolation tests`
2. `build(upgrade): resolve PHP 8.5 and Laravel 13 dependency blockers`
3. `fix(upgrade): adapt request forgery, cache and framework compatibility`
4. `fix(queue): make school provisioning timeout and retries safe`
5. `test(upgrade): expand tenant, payment, add-on and API coverage`
6. `ci(upgrade): add PHP 8.5 security and regression gates`
7. `docs(upgrade): attach staging acceptance and rollback evidence`

## 16. Final production go/no-go checklist

- [ ] Confirm checked-out commit exactly matches the approved upgrade branch and review.
- [ ] `laravel/framework` is patched Laravel 13 and live FPM/CLI is **patched PHP 8.5.12 or later**.
- [ ] Local installer is Laravel 13 compatible and its PHP preflight is updated/tested.
- [ ] No unresolved Composer dependencies; committed lockfile reproducibly installs and `composer audit` passes policy.
- [ ] No unresolved critical/high exploitable NPM issue; compiled frontend matches tested build.
- [ ] Old Laravel Kernel/route-provider design still works; route, config and view caching pass.
- [ ] Central and existing/fresh tenant schemas are verified and reversible/recoverable.
- [ ] A/B school tenant isolation, Sanctum, mobile API, authorization and 2FA pass.
- [ ] School setup job timeout/retry/concurrency is safe and tested.
- [ ] Payment webhooks and fee/subscription balances reconcile with no duplicates.
- [ ] All five add-ons and timetable/attendance workflows pass UAT.
- [ ] Backup restore controls, ZIP updater restriction, CSRF/origin checks and uploads pass security tests.
- [ ] `APP_KEY` preserved; demo credentials rotated/removed from public docs if active.
- [ ] Scheduler and workers run on selected PHP 8.5; HTTPS, cookies, CORS and logging validated.
- [ ] Central + tenant + storage backups restore correctly and rollback is rehearsed.
- [ ] CI/staging UAT evidence, security approver, QA approver, owner and cutover decision are recorded.

**No-go:** Any tenant data leak, unsigned/bypassed payment webhook, inconsistent balances, unintended migration/data loss, critical unpatched vulnerability, unsafe provisioning retry behavior, broken released Flutter client, missing tested backup, or invalid runtime is sufficient to block release.

## 17. Implementation brief for Codex or a coding agent

> Inspect `nandha3d/zolo-smartschool` from the approved `main` SHA; create/use `upgrade/laravel13-php85`. Apply this runbook in small reviewed commits. Preserve all existing modules and Flutter API contracts. First produce `baseline.md`/`dependency-matrix.md`, then solve PHP 8.5 + Laravel 13 packages, update the local installer, verify framework compatibility and fix test isolation. Run all required checks on disposable central + two tenant MySQL databases. Build a reproducible CI workflow and full UAT evidence. Never alter production or update its databases, credentials, DNS, FPM or payment keys. Stop and report if a blocker cannot be safely resolved. Only claim success when the exact checks, migrations, security audit and acceptance tests have passed; provide PR/commit SHAs, failures and rollback proof.

## 18. Official references and inspected repo paths

- Laravel 13 release support: https://laravel.com/docs/13.x/releases
- Laravel 13 upgrade guide: https://laravel.com/docs/13.x/upgrade
- Laravel 13 deployment requirements: https://laravel.com/docs/13.x/deployment
- PHP supported versions: https://www.php.net/supported-versions.php
- PHP security releases: https://www.php.net/
- PHP 8.5.12 security release: https://www.php.net/releases/8_5_12.php
- PHP 8.5 incompatibilities: https://www.php.net/manual/en/migration85.incompatible.php
- Source `composer.json`: https://github.com/nandha3d/zolo-smartschool/blob/main/PHP_CODE/composer.json
- Source `composer.lock`: https://github.com/nandha3d/zolo-smartschool/blob/main/PHP_CODE/composer.lock
- Local wizard installer: https://github.com/nandha3d/zolo-smartschool/blob/main/PHP_CODE/packages/laravel-wizard-installer/composer.json
- Tenant middleware: https://github.com/nandha3d/zolo-smartschool/blob/main/PHP_CODE/app/Http/Middleware/APISwitchDatabase.php
- Queue configuration: https://github.com/nandha3d/zolo-smartschool/blob/main/PHP_CODE/config/queue.php
- Security audit (historical): https://github.com/nandha3d/zolo-smartschool/blob/main/SECURITY_AUDIT_2026-09.md

---

**Evidence limitations:** GitHub source/tree and lockfile inspection establish **declared and locked dependencies**, code structure and identifiable risks; they do **not** establish that the app runs on Laravel 13/PHP 8.5, that a vulnerability is exploitable in production, that a migration works on live schemas, or that an existing production system is safe. Those claims require executable test and deployment evidence.
