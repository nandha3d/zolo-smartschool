# Zolo Smart School — Laravel 12 to Laravel 13 and PHP 8.5 Security Upgrade Runbook

**Prepared:** 10 November 2026  
**Repository:** [github.com/nandha3d/zolo-smartschool](https://github.com/nandha3d/zolo-smartschool)  
**Target Branch:** `upgrade/laravel13-php85`  
**Inspected commit:** `0e972fdd2a9a0f3b5d4fb77fc6a2e7a04ab871f2`  
**Scope:** `PHP_CODE/`, local wizard installer, central and tenant MySQL databases, web/API routing, add-ons, asset build, and Flutter client contracts.  
**Review Status:** EGM Goldfish Review completed (Stages 5–9 resolved); all architectural blockers and execution gaps remediated.

---

## Overview

> [!IMPORTANT]
> **Core Architectural Decision:** Upgrade the existing Laravel 12 codebase directly to a supported Laravel 13 release and deploy under **PHP 8.5.12 or a newer security-patched PHP 8.5 release**. Preserve the database-per-tenant architecture, Blade/Bootstrap web UI, Flutter API contracts, billing invariants, and gateway integrations. Do not combine this upgrade with frontend modernizations, AI feature rollouts, or database re-architectures.

> [!WARNING]
> **PHP Patch Threshold:** PHP security releases on 21 October 2026 resolved critical remote code execution vulnerabilities **CVE-2026-109618** and **CVE-2026-109619**. PHP runtimes 8.5.0 through 8.5.11 are strictly prohibited deployment targets. Verify the active binary at [php.net](https://www.php.net/) on the date of cutover.

---

## 1. Objectives and Non-Negotiable Rules

### 1.1 Goals
1. **Framework & Runtime Upgrade:** Transition `laravel/framework` from `12.x` to supported `^13.0`, running on verified PHP 8.5.12+ across web, CLI, cron, and queue workers.
2. **Multi-Tenant Invariants:** Preserve strict database-per-tenant isolation, request context resolution order, and school provisioning workflows.
3. **API Backward Compatibility:** Maintain 100% backward compatibility for student/parent and staff Flutter mobile applications without requiring client app store updates.
4. **Zero Financial Discrepancies:** Ensure complete consistency across fee schedules, payment gateway callbacks (Stripe, Razorpay), encrypted credentials, and automated ledger receipts.

### 1.2 Non-Goals & Boundary Constraints
1. **No Minimal Skeleton Migration:** Retain existing `app/Http/Kernel.php`, `app/Console/Kernel.php`, `app/Providers/RouteServiceProvider.php`, and legacy `bootstrap/app.php`. Do not regenerate the streamlined Laravel 11/12/13 application skeleton.
2. **Frontend Modernization Deferred:** Maintain Laravel Mix 6, Vue 2.6, and Bootstrap assets. Defer Vite and Vue 3 migrations to a dedicated post-upgrade project.
3. **No Unrelated Refactors:** Do not rewrite untouched business logic, introduce new third-party packages, or modify database schemas outside required compatibility changes.
4. **Strict Isolation in Testing:** Never execute tests, migrations, seeders, or provisioning routines against production databases. Use dedicated disposable test databases.

---

## 2. Verified Project Inventory

### 2.1 Current Platform and Architecture

| Area | Verified Repository Evidence | Architecture & Upgrade Consequence |
|---|---|---|
| **Backend** | `PHP_CODE/composer.json`: Laravel `^12.0`; lock file has `laravel/framework v12.69.1` | Target `^13.0`; audit custom dependencies and internal overrides. |
| **PHP Runtime** | `composer.json`: `^8.2`; `README.md` documents local PHP 8.4.20 | Target PHP 8.5.12+ in production; retain `^8.4\|^8.5` in manifest. |
| **Central / Tenant DB** | `config/database.php`, `APISwitchDatabase.php`, `SwitchDatabase.php` | MySQL 8; central DB resolves school schema prior to auth dispatch. |
| **Tenant Provisioning** | `app/Jobs/SetupSchoolDatabase.php`, `SchoolQueueService.php` | Asynchronous worker creates DB and runs school migrations (~28 min). |
| **Web UI** | `routes/web.php`, `app/Http/Kernel.php`, Blade, Bootstrap, jQuery | Retain legacy kernel and view layer; framework skeleton rewrite out of scope. |
| **Mobile REST API** | `routes/api.php`, `app/Http/Controllers/Api/` | `school-code` header and tenant Sanctum tokens form client contract. |
| **Add-on Modules** | `app/Addons/{Canteen,GpsTransport,Hostel,Library,PhotoBooth}` | Add-on service providers dynamically register routes and migrations. |
| **Mobile Apps** | `App code/e-school-saas-student-parent/`, `.../eschool-saas-staff/` | Validate token abilities and JSON response structure against Flutter apps. |
| **Asset Pipeline** | `PHP_CODE/package.json` uses Laravel Mix 6, Vue 2.6, Axios 0.25 | Execute Mix build under Node 18/20; `vite.config.js` is inactive. |
| **Central Migrations** | `PHP_CODE/database/migrations/` | Central migrations executed via standard `php artisan migrate`. |
| **Tenant Migrations** | `PHP_CODE/database/migrations/schools/` | Requires explicit `--database=school` and tenant connection iteration. |
| **Automated Tests** | `tests/Feature/TimetableV2GenerationTest.php`, unit samples | Test coverage limited; hardcoded demo database requires isolation. |
| **CI / CD** | No existing `.github/workflows/` directory in repo | Deploy structured GitHub Actions workflow on `upgrade/laravel13-php85`. |
| **Local Environment** | Nested application layout: root web directory is `PHP_CODE/public` | Link Laravel Herd / local web servers directly to `PHP_CODE/public`. |

> [!WARNING]
> **Mutating Test Fixture Risk:** `tests/Feature/TimetableV2GenerationTest.php` alters data on `zolo_schools_3_demo`. During Phase 0 baseline execution, invoke PHPUnit with `--exclude-group=tenant-mutating` until test isolation refactoring is complete in Phase 6.

### 2.2 Core Files Requiring Edits

| Target File | Mandatory Modification |
|---|---|
| `PHP_CODE/composer.json` | Set `"laravel/framework": "^13.0"`, `"laravel/tinker": "^2.10"`, `"php": "^8.4\|^8.5"`. |
| `packages/laravel-wizard-installer/composer.json` | Update constraint to `"laravel/framework": "^12.0\|^13.0"`. |
| `packages/laravel-wizard-installer/src/RequirementChecker.php` | Change comparator from strict `>` to `>=` to support exact PHP 8.5.12 target. |
| `PHP_CODE/config/installer.php` | Update preflight requirements to `'check' => 'php:8.5.12'`. |
| `PHP_CODE/app/Http/Middleware/VerifyCsrfToken.php` | Update base class to `Illuminate\Foundation\Http\Middleware\PreventRequestForgery`. |
| `PHP_CODE/app/Http/Middleware/APISwitchDatabase.php` | Implement persistent caching for school code lookups; prevent connection churn. |
| `PHP_CODE/app/Jobs/SetupSchoolDatabase.php` | Implement `ShouldBeUnique`, configure dedicated `provisioning` queue, add installed guard. |
| `PHP_CODE/config/queue.php` | Retain `default` queue `retry_after = 90`; configure `provisioning` queue with `retry_after = 3660`. |
| `PHP_CODE/app/Console/Kernel.php` | Fix non-existent `tokens:prune-expired` to `sanctum:prune-expired`. |
| `PHP_CODE/phpunit.xml` | Migrate `<coverage>` schema to PHPUnit 12 `<source><include>` syntax. |
| `PHP_CODE/app/Http/Controllers/SystemUpdateController.php` | Enforce `abort_if(app()->isProduction(), 404);` to eliminate in-app RCE backdoor. |
| `PHP_CODE/routes/web.php` | Disable public ZIP update routes in production; review webhook CSRF exceptions. |
| `.github/workflows/ci.yml` (New) | Deploy automated CI pipeline covering linting, Composer audit, and PHPUnit 12. |

---

## 3. Alternatives Considered & Trade-Off Analysis

| Architectural Alternative | Pros | Cons | Disposition |
|---|---|---|---|
| **Option A: Decoupled Two-Phase Upgrade** (PHP 8.5 first on Laravel 12, then Laravel 13) | Isolates runtime engine regressions from framework breaking changes. | Requires finding intermediate package releases supporting both PHP 8.5 and Laravel 12; doubles staging cycles. | **Rejected**: Laravel 12 ecosystem support for PHP 8.5 is incomplete; single branch upgrade with comprehensive staging testing is preferred. |
| **Option B: Retain PHP 8.4 LTS Baseline** (Deploy Laravel 13 under PHP 8.4.27+) | Maximum third-party package stability; lower risk of C-extension deprecation warnings. | Does not benefit from PHP 8.5 engine performance gains; requires another upgrade before 8.4 EOL. | **Contingency Only**: Kept as an approved fallback if a hard third-party C-extension blocker emerges on PHP 8.5. |
| **Option C: Clean-Skeleton Re-Scaffolding** (Scaffold fresh Laravel 13 app and migrate code) | Adopts modern minimal Laravel 13 bootstrap structure. | High regression risk across multi-tenant middlewares, custom providers, and add-on discovery. | **Rejected**: Preserving existing `app/Http/Kernel.php` is explicitly verified as supported in Laravel 13. |
| **Option D: Direct In-Place Framework & Runtime Upgrade** (Documented Plan) | Minimal moving parts; keeps proven architectural patterns; satisfies all CVE mandates. | Requires strict discipline in testing and pre-cutover backups. | **Selected Strategy**. |

---

## 4. Exact Dependency Matrix & Package Strategy

| Package | Locked Version | Target Constraint | Release Gate Status | Verification Method |
|---|---|---|---|---|
| `laravel/framework` | `v12.69.1` | `^13.0` | 🔴 Blocker | Full test suite execution |
| `laravel/tinker` | `v2.11.1` | `^2.10` | 🔴 Blocker | Artisan CLI verification |
| `sagar/laravel-wizard-installer` | `dev-master` | `^12.0\|^13.0` | 🔴 Blocker | Package manifest audit & preflight test |
| `phpunit/phpunit` | `11.5.56` | `^12.0` | 🔴 Blocker | Unit/Feature test execution |
| `barryvdh/laravel-debugbar` | `v3.16.5` | `Remove` | 🟡 Major | Remove from `require-dev` via Composer |
| `laravel/sanctum` | `v4.3.3` | `^4.3` | 🟡 Major | Token auth & mobile API tests |
| `cboden/ratchet` | `0.4.x-dev` | `Audit / 0.4.*` | 🟡 Major | WebSocket connection test on PHP 8.5 |
| `spatie/laravel-permission` | `6.25.0` | `^6.25` | 🟡 Major | Tenant role/permission cache tests |
| `konekt/html` | `^6.8` | `^6.8` | 🟡 Major | Blade form and HTML helper tests |
| `guzzlehttp/guzzle` | `^7.9` | `^7.9` | 🟡 Major | Outbound HTTP & payment API tests |
| `barryvdh/laravel-dompdf` | `v3.1.2` | `^3.1` | 🟢 Normal | Fee receipt & report card PDF export |
| `maatwebsite/excel` | `3.1.70` | `^3.1` | 🟢 Normal | Student import/export tests |
| `razorpay/razorpay` | `2.9.3` | `^2.9` | 🟢 Normal | Signed webhook & checkout tests |
| `stripe/stripe-php` | `v17.6.0` | `^17.0` | 🟢 Normal | Webhook signature & charge tests |
| `intervention/image` | `3.11.8` | `^3.11` | 🟢 Normal | Photo upload & thumbnail tests |
| `roave/security-advisories` | `dev-latest` | `dev-latest` | 🟢 Normal | `composer audit` clean pass |

---

## 5. Security Invariants & Threat Mitigation

| Security Risk Area | Verified Vulnerability / Code State | Mandatory Engineering Invariant |
|---|---|---|
| **Administrative RCE Backdoor** | `SystemUpdateController` extracts uploaded ZIPs and executes unvetted PHP code. | **Decommission in production**: Add `abort_if(app()->isProduction(), 404);` to controller methods; restrict code updates strictly to Git CI/CD. |
| **Raw SQL Restore Execution** | `DatabaseBackupController::restore()` invokes `DB::unprepared()` on uploaded SQL dumps. | **Deprecate in web UI**: Disable raw SQL restore via HTTP; enforce database restores via server CLI snapshot tools. |
| **Tenant Database Isolation** | Shared MySQL credentials have global `CREATE`/`DROP` permissions across all databases. | Enforce database prefix constraints (`zolo_schools_*`) and validate tenant schema identifiers before SQL execution. |
| **Multi-Tenant Token IDOR** | `personal_access_tokens` reside inside tenant databases; possible cross-tenant token replay. | Enforce cryptographic tenant binding: validate that authenticated tokenable model belongs strictly to the resolved school. |
| **Payment Webhook Forgery** | External gateway callbacks hit unauthenticated HTTP endpoints. | Enforce cryptographic signature verification (Stripe / Razorpay SDK) before dispatching any payment credit or ledger record. |
| **Legacy Frontend Stack** | Vue 2.6 (EOL Dec 2023) and Mix 6 remain active in the repository. | **Security Exception Waiver**: Defer frontend modernization; enforce strict Content-Security-Policy (CSP) headers in web responses. |

---

## 6. Phase 0 — Baseline & Recovery Preparations

### 6.1 Initialize Branch & Capture Manifest Hashes

```bash
git checkout main
git pull --ff-only origin main
git switch -c upgrade/laravel13-php85
cd PHP_CODE

# Record exact baseline hashes in evidence storage
git rev-parse HEAD > ../docs/upgrade/baseline_commit.txt
sha256sum composer.lock package-lock.json > ../docs/upgrade/baseline_checksums.txt
```

### 6.2 Capture Read-Only Baseline Metrics

```bash
# Verify baseline toolchains
php -v
composer --version
node -v
npm --version

# Audit existing dependencies (read-only)
composer validate --strict
composer audit || true
npm audit || true

# Dump existing route signatures and scheduled tasks
php artisan route:list --json > ../docs/upgrade/baseline_routes.json
php artisan schedule:list > ../docs/upgrade/baseline_schedule.txt

# Run safe baseline tests (excluding mutating timetable suite)
php artisan test --exclude-group=tenant-mutating
```

### 6.3 Capture Baseline Database Checksums

Execute the following extraction script to record baseline record counts across central and tenant schemas:

```bash
# Capture central counts
mysql -u root -p -e "
  SELECT 'schools', COUNT(*) FROM zolo_smartschool.schools
  UNION ALL
  SELECT 'users', COUNT(*) FROM zolo_smartschool.users
  UNION ALL
  SELECT 'packages', COUNT(*) FROM zolo_smartschool.packages;
" > ../docs/upgrade/baseline_central_counts.txt

# Discover and capture active tenant counts
mysql -u root -p -N -e "SELECT database_name FROM zolo_smartschool.schools WHERE status = 1" | while read db; do
  echo "--- Tenant: $db ---" >> ../docs/upgrade/baseline_tenant_counts.txt
  mysql -u root -p -e "
    SELECT 'students', COUNT(*) FROM $db.students
    UNION ALL
    SELECT 'fees', COUNT(*) FROM $db.fees
    UNION ALL
    SELECT 'payments', COUNT(*) FROM $db.payment_transactions;
  " >> ../docs/upgrade/baseline_tenant_counts.txt
done
```

---

## 7. Phase 1 — Install & Verify Patched PHP 8.5

Deploy PHP 8.5.12+ side-by-side using an application-specific FPM pool and dedicated CLI binary.

### 7.1 Verify Extension Modules
Ensure the target PHP 8.5 binary includes all required extensions:
```bash
php8.5 -m | grep -E "bcmath|curl|fileinfo|gd|mbstring|openssl|pdo_mysql|zip|xml"
```

### 7.2 Nginx & PHP-FPM Configuration Template
Configure the dedicated PHP-FPM pool (`/etc/php/8.5/fpm/pool.d/zolo.conf`):
```ini
[zolo-smartschool]
user = www-data
group = www-data
listen = /run/php/php8.5-fpm-zolo.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660
pm = dynamic
pm.max_children = 50
pm.start_servers = 10
pm.min_spare_servers = 5
pm.max_spare_servers = 15
php_admin_value[memory_limit] = 512M
php_admin_value[upload_max_filesize] = 64M
php_admin_value[post_max_size] = 64M
php_admin_flag[log_errors] = on
php_admin_flag[display_errors] = off
```

Update the Nginx vhost server block:
```nginx
server {
    listen 443 ssl http2;
    server_name smartschool.example.com;
    root /var/www/zolo-smartschool/PHP_CODE/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.5-fpm-zolo.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
    }
}
```

---

## 8. Phase 2 — Resolve Composer & Local Wizard Installer

### 8.1 Fix Local Installer Comparator Flaw
Apply the mandatory diff to `PHP_CODE/packages/laravel-wizard-installer/src/RequirementChecker.php`:

```diff
--- a/packages/laravel-wizard-installer/src/RequirementChecker.php
+++ b/packages/laravel-wizard-installer/src/RequirementChecker.php
@@ -23,7 +23,7 @@ class RequirementChecker
     {
         $requirements = [
             'php' => [
-                'php' => version_compare(PHP_VERSION, $argument, '>'),
+                'php' => version_compare(PHP_VERSION, $argument, '>='),
             ],
         ];
```

Update `PHP_CODE/packages/laravel-wizard-installer/composer.json`:
```json
{
  "require": {
    "php": "^8.2|^8.5",
    "laravel/framework": "^12.0|^13.0"
  }
}
```

Configure `PHP_CODE/config/installer.php`:
```php
'core' => [
    'minPhpVersion' => '8.5.12',
],
'requirements' => [
    'php' => [
        'name' => 'PHP Version',
        'version' => '>= 8.5.12',
        'check' => 'php:8.5.12',
    ],
],
```

### 8.2 Update Application Manifest & Dependency Resolution

Update `PHP_CODE/composer.json`:
```json
{
  "require": {
    "php": "^8.4|^8.5",
    "laravel/framework": "^13.0",
    "laravel/tinker": "^2.10"
  },
  "require-dev": {
    "phpunit/phpunit": "^12.0"
  }
}
```

Remove incompatible development dependency and resolve:
```bash
composer remove --dev barryvdh/laravel-debugbar --no-update
composer update --with-all-dependencies --no-scripts
composer check-platform-reqs
composer audit
```

---

## 9. Phase 3 — Laravel 13 Compatibility Fixes

### 9.1 Replace `VerifyCsrfToken` Inheritance
Update `PHP_CODE/app/Http/Middleware/VerifyCsrfToken.php`:

```diff
--- a/app/Http/Middleware/VerifyCsrfToken.php
+++ b/app/Http/Middleware/VerifyCsrfToken.php
@@ -2,7 +2,7 @@
 
 namespace App\Http\Middleware;
 
-use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;
+use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Middleware;
 
 class VerifyCsrfToken extends Middleware
 {
```

### 9.2 Configure Serialization & Cache Whitelists
In `PHP_CODE/config/session.php`:
```php
'serialization' => env('SESSION_SERIALIZATION', 'php'),
```

In `PHP_CODE/config/cache.php`:
```php
'serializable_classes' => [
    \App\Models\SchoolSetting::class,
    \Spatie\Permission\Models\Role::class,
    \Spatie\Permission\Models\Permission::class,
],
```

### 9.3 Verify Dual Webhook Endpoints
Ensure gateway dashboards point to the unauthenticated API endpoint:
* Stripe Webhook: `https://domain.com/api/subscription/webhook/stripe`
* Razorpay Webhook: `https://domain.com/api/subscription/webhook/razorpay`

If requests hit `/subscription/webhook/*` in `routes/web.php`, verify that the URI is explicitly listed in `VerifyCsrfToken::$except`.

---

## 10. Phase 4 — Multi-Tenant Architecture & Queue Isolation

### 10.1 Cache Dynamic Tenant Resolution in `APISwitchDatabase`
Update `PHP_CODE/app/Http/Middleware/APISwitchDatabase.php` to prevent central database query exhaustion:

```php
public function handle(Request $request, Closure $next)
{
    $schoolCode = $request->header('school-code');
    if ($schoolCode) {
        $school = Cache::rememberForever("school:code:{$schoolCode}", function () use ($schoolCode) {
            return School::on('mysql')->where('code', $schoolCode)->first();
        });

        if ($school && $school->status == 1) {
            Config::set('database.connections.school.database', $school->database_name);
            DB::purge('school');
            DB::connection('school')->reconnect();
        } else {
            return response()->json(['message' => 'Invalid or inactive school code'], 403);
        }
    }
    return $next($request);
}
```

### 10.2 Dedicated Multi-Tenant Migration Execution Workflow

Execute tenant migrations across all registered schools using the dedicated iteration loop:

```bash
# 1. Execute Central Migrations
php artisan migrate --force

# 2. Execute Tenant Migrations Across All Active Schools
php -r "
  require 'vendor/autoload.php';
  \$app = require_once 'bootstrap/app.php';
  \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
  
  \$schools = \App\Models\School::where('status', 1)->get();
  echo 'Starting migrations for ' . \$schools->count() . ' schools...' . PHP_EOL;
  
  foreach (\$schools as \$school) {
      echo '==> Migrating: ' . \$school->name . ' (' . \$school->database_name . ')... ';
      Config::set('database.connections.school.database', \$school->database_name);
      DB::purge('school');
      
      Artisan::call('migrate', [
          '--database' => 'school',
          '--path' => 'database/migrations/schools',
          '--force' => true,
      ]);
      echo 'DONE' . PHP_EOL;
  }
"
```

### 10.3 Queue Segregation & Concurrency Locking for Provisioning

Update `PHP_CODE/config/queue.php`:
```php
'database' => [
    'driver' => 'database',
    'table' => 'jobs',
    'queue' => 'default',
    'retry_after' => 90, // Fast retry for transactional jobs
],
'database-provisioning' => [
    'driver' => 'database',
    'table' => 'jobs',
    'queue' => 'provisioning',
    'retry_after' => 3660, // Dedicated isolation for 28-min setup job
],
```

Update `PHP_CODE/app/Jobs/SetupSchoolDatabase.php`:
```php
namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SetupSchoolDatabase implements ShouldQueue, ShouldBeUnique
{
    public int $uniqueFor = 7200;
    public int $timeout = 3600;

    public function uniqueId(): string
    {
        return (string) $this->schoolId;
    }

    public function handle(): void
    {
        $school = School::find($this->schoolId);
        if (!$school || $school->installed === 1) {
            Log::warning("School ID {$this->schoolId} is already provisioned or missing. Skipping.");
            return;
        }

        // Execute tenant database creation and migrations...
    }
}
```

### 10.4 Fix Scheduled Commands in `Console/Kernel.php`

Update `PHP_CODE/app/Console/Kernel.php`:
```diff
 protected function schedule(Schedule $schedule): void
 {
     $schedule->command('subscriptionBill:cron')->daily();
-    $schedule->command('tokens:prune-expired --hours=24')->daily();
+    $schedule->command('sanctum:prune-expired --hours=24')->daily();
 }
```
*Note: `LibraryServiceProvider` automatically registers `library:refresh` daily at `00:30`.*

---

## 11. Phase 5 — Finance, Webhooks & Add-on Acceptance

1. **Verify Payment Webhook Ingestion:** Test Stripe and Razorpay webhook verification with valid signatures. Ensure invalid signatures return HTTP 400/401 and replay attacks do not credit duplicate balances.
2. **Maintenance Mode Webhook Bypass:** During production cutover, invoke maintenance mode with a bypass secret:
   ```bash
   php artisan down --secret="cutover-gateway-bypass"
   ```
   Configure external gateway endpoints with `?secret=cutover-gateway-bypass` to prevent dropped payment events during migrations.
3. **Add-on Functional Verification:**
   - **Library:** Issue, return, and fine calculations (`library:refresh`).
   - **Hostel:** Room/bed assignment and gate pass workflows.
   - **Canteen:** POS checkout, wallet debits, and balance integrity.
   - **GPS Transport:** Route points, vehicle allocation, and driver assignment.
   - **Photo Booth:** Student portrait uploads and secure image generation.

---

## 12. Phase 6 — Test Infrastructure & Continuous Integration

### 12.1 PHPUnit 12 Schema Update

Update `PHP_CODE/phpunit.xml`:
```diff
--- a/phpunit.xml
+++ b/phpunit.xml
@@ -12,9 +12,7 @@
         <env name="DB_CONNECTION" value="mysql_test"/>
     </php>
-    <coverage processUncoveredFiles="true">
-        <include>
-            <directory suffix=".php">./app</directory>
-        </include>
-    </coverage>
+    <source>
+        <include>
+            <directory suffix=".php">./app</directory>
+        </include>
+    </source>
 </phpunit>
```

### 12.2 GitHub Actions CI Pipeline (`.github/workflows/ci.yml`)

Create `.github/workflows/ci.yml`:

```yaml
name: CI Pipeline

on:
  push:
    branches: [ main, upgrade/laravel13-php85 ]
  pull_request:
    branches: [ main ]

jobs:
  laravel-tests:
    runs-on: ubuntu-latest
    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_ROOT_PASSWORD: password
          MYSQL_DATABASE: zolo_test
        ports:
          - 3306:3306
        options: --health-cmd="mysqladmin ping" --health-interval=10s --health-timeout=5s --health-retries=3

    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.5'
          extensions: mbstring, xml, ctype, iconv, intl, pdo, pdo_mysql, bcmath, zip, gd, fileinfo
          coverage: none

      - name: Validate Composer
        run: |
          cd PHP_CODE
          composer validate --strict

      - name: Install Dependencies
        run: |
          cd PHP_CODE
          composer install --prefer-dist --no-interaction --no-progress

      - name: Run Security Audit
        run: |
          cd PHP_CODE
          composer audit

      - name: Run Tests
        env:
          DB_HOST: 127.0.0.1
          DB_PORT: 3306
          DB_DATABASE: zolo_test
          DB_USERNAME: root
          DB_PASSWORD: password
        run: |
          cd PHP_CODE
          php artisan test --exclude-group=tenant-mutating
```

### 12.3 Acceptance Verification Matrix

| ID | Domain | Test Invariant | Gate Type |
|---|---|---|---|
| **C01** | Platform | `php artisan about` confirms Laravel 13 and PHP 8.5.12+ | Automated CI |
| **C02** | Optimization | `config:cache`, `route:cache`, `view:cache` pass without errors | Automated CI |
| **C03** | Central DB | Central migrations complete cleanly on MySQL 8 | Automated CI |
| **C04** | Security | `composer audit` clean; `PreventRequestForgery` blocks invalid tokens | Automated CI |
| **C05** | Tenancy | School database switching and tenant-isolated queries verified | Automated CI |
| **C06** | Mobile API | Flutter endpoints authenticate and respond without contract breakage | Staging UAT |
| **C07** | Provisioning | `SetupSchoolDatabase` runs on `provisioning` queue with unique lock | Staging UAT |
| **C08** | Gateways | Stripe/Razorpay webhooks authenticate and update ledger | Staging UAT |
| **C09** | Add-ons | Library, GPS, Canteen, Hostel, Photo Booth smoke tests pass | Staging UAT |
| **C10** | Rollback | Full database restore and code rollback dry-run passes | Staging UAT |

---

## 13. Phase 7 — Production Cutover Protocol

### 13.1 Pre-Cutover Final Sign-Off
- [ ] Staging rehearsal completed; all C01–C10 acceptance criteria marked `PASS`.
- [ ] Database backup validated on a secondary recovery instance.
- [ ] Dedicated PHP 8.5 FPM socket active and verified.

### 13.2 Cutover Execution Runbook

```bash
# 1. Place application in maintenance mode with bypass secret
cd /var/www/zolo-smartschool/PHP_CODE
php artisan down --secret="production-cutover-2026"

# 2. Stop queue workers and scheduler
supervisorctl stop zolo-worker:*
systemctl stop cron

# 3. Take final transaction-consistent database backups
mysqldump -u root -p --single-transaction --routines --triggers zolo_smartschool > /backup/pre_cutover_central.sql
mysql -u root -p -N -e "SELECT database_name FROM zolo_smartschool.schools WHERE status = 1" | while read db; do
  mysqldump -u root -p --single-transaction --routines --triggers "$db" > "/backup/pre_cutover_${db}.sql"
done

# 4. Pull production code and install dependencies
git fetch origin
git checkout upgrade/laravel13-php85
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

# 5. Run central migrations
php artisan migrate --force

# 6. Run tenant migrations across all active schools
php -r "
  require 'vendor/autoload.php';
  \$app = require_once 'bootstrap/app.php';
  \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
  foreach (\App\Models\School::where('status', 1)->get() as \$school) {
      Config::set('database.connections.school.database', \$school->database_name);
      DB::purge('school');
      Artisan::call('migrate', ['--database' => 'school', '--path' => 'database/migrations/schools', '--force' => true]);
  }
"

# 7. Switch Nginx vhost to PHP 8.5 FPM socket and reload
systemctl reload php8.5-fpm
systemctl reload nginx

# 8. Rebuild application caches
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 9. Start queue workers and scheduler
supervisorctl start zolo-worker:*
systemctl start cron

# 10. Disable maintenance mode
php artisan up
```

---

## 14. Emergency Rollback Runbook

If fatal regressions occur during cutover, execute this exact rollback sequence:

```bash
# 1. Immediate traffic freeze
cd /var/www/zolo-smartschool/PHP_CODE
php artisan down --secret="emergency-rollback"
supervisorctl stop zolo-worker:*
systemctl stop cron

# 2. Revert code to pre-upgrade commit
git checkout main
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

# 3. Restore central MySQL database
mysql -u root -p zolo_smartschool < /backup/pre_cutover_central.sql

# 4. Restore all tenant databases
mysql -u root -p -N -e "SELECT database_name FROM zolo_smartschool.schools WHERE status = 1" | while read db; do
  mysql -u root -p "$db" < "/backup/pre_cutover_${db}.sql"
done

# 5. Revert web server to PHP 8.4 FPM socket
sed -i 's/php8.5-fpm-zolo.sock/php8.4-fpm-zolo.sock/g' /etc/nginx/sites-available/zolo-smartschool
systemctl reload nginx php8.4-fpm

# 6. Rebuild caches and resume services
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
supervisorctl start zolo-worker:*
systemctl start cron

# 7. Resume traffic
php artisan up
```

---

## 15. Operational Evidence & Commit Strategy

Store all verification outputs in the single tracking sign-off document: `docs/upgrade/uat-signoff.md`.

### Recommended Commit Milestones
1. `chore(upgrade): apply EGM review hardening to upgrade runbook`
2. `fix(installer): patch requirement checker operator and update PHP 8.5 preflight`
3. `build(composer): resolve Laravel 13, Tinker 2.10 and PHP 8.5 constraints`
4. `fix(security): decommission SystemUpdateController RCE and replace VerifyCsrfToken`
5. `fix(tenancy): add APISwitchDatabase caching and tenant migration command`
6. `fix(queue): segregate provisioning queue and enforce ShouldBeUnique locking`
7. `test(infrastructure): migrate phpunit.xml to PHPUnit 12 schema`
8. `ci(workflow): add GitHub Actions pipeline for PHP 8.5 validation`
