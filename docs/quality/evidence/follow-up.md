# Follow-up verification, 7 December 2026

The audit compared all 98 parent checks in the 13 phase specifications with the available evidence. The result reports identify work still required for each parent check. Historical logs remain linked from their original phases.

## Local execution

| Verification | Observed result |
|---|---|
| `php artisan test --fail-on-skipped --no-ansi` | 85 passed, 0 failed, 0 skipped, 740 assertions. A preceding run on reused fixtures skipped the teacher conflict test. The corrected suite creates its lecture and rolls back timetable changes. |
| `composer validate --strict`, `composer check-platform-reqs`, `composer audit --locked` | All exited 0 on PHP 8.5.13. Composer reported zero advisories. |
| `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` | Larastan level 0 passed for the scoped paths in `PHP_CODE/phpstan.neon`. |
| `npm ci`, `npm run build`, `npm run ui:verify`, `npx tsc --noEmit`, `npm audit` | All exited 0. The build wrote a Vite manifest. UI checks validated 20 theme presets, 12 component registrations, and 26 parity rows. npm reported zero advisories. |
| `npx playwright test` | Six browser checks passed across desktop Chromium, desktop Firefox, and mobile-emulated WebKit. They cover keyboard and focused axe checks, sign-in, dashboard data requests, and the Vite password-confirmation layout. The initial runs uncovered invalid autocomplete, dropped login input, missing translations, and a dashboard observer error. |
| `config:cache`, `route:cache`, `view:cache`, `optimize:clear` | Exited 0. Login and JavaScript translations had the same status and expected content before and after. The normalized inventory matched 1,212 web and CLI-visible route registrations. |
| Flutter 3.38.10 with Dart 3.10.9 | Both apps passed local smoke tests and analysis with zero errors or warnings. The student/parent analyzer reported 711 informational diagnostics under `--no-fatal-infos`. Analysis and tests were run with `--no-pub` after resolution because Windows plugin symlinks require Developer Mode. |
| `gitleaks git --redact` against incoming commits | No actionable findings. Five exact historical matches were verified as synthetic payment fixture values and documented by fingerprint in `.gitleaksignore`. |
| `actionlint .github/workflows/ci.yml` | Exited 0. |
| Local logical backup and restore | `mysqldump --single-transaction` and `mysql` restored the isolated central database and two tenant databases to separate local schemas. All 419 table counts matched (51 central and 184 per tenant). Elapsed time was 25.09 seconds. This measures the synthetic dataset only. |

Frontend deployment now requires `npm ci` and `npm run build` from `PHP_CODE`. Include `public/build` and its manifest in the deployed bundle for the shared auth layout.

## GitHub Actions

| Run | Code SHA | Result |
|---|---|---|
| [Initial follow-up](https://github.com/nandha3d/zolo-smartschool/actions/runs/47688542269) | `8c58d16` | Frontend, secret scan and student/parent Flutter passed. PHP jobs failed because the checkout lacked `bootstrap/cache`. The staff job failed on import path case mismatches on Linux. |
| [Clean checkout and staff casing retry](https://github.com/nandha3d/zolo-smartschool/actions/runs/47688888822) | `f89fa03` | Frontend, secret scan and both Flutter jobs passed. PHP package discovery passed. Provisioning failed because a legacy migration tried to modify `.env` during a test run. |
| [Environment-independent provisioning retry](https://github.com/nandha3d/zolo-smartschool/actions/runs/47689316961) | `48e0ba6` | All six jobs passed. MySQL jobs passed 82 backend/API tests and three tenant-mutating tests, with zero skips. Scoped Larastan and six Playwright tests passed. Both Flutter jobs passed. [Backend JUnit](https://github.com/nandha3d/zolo-smartschool/actions/runs/47689316961/artifacts/16004332569), [tenant JUnit](https://github.com/nandha3d/zolo-smartschool/actions/runs/47689316961/artifacts/16004298616), [browser report](https://github.com/nandha3d/zolo-smartschool/actions/runs/47689316961/artifacts/16004049963). |
| [Extended browser regression](https://github.com/nandha3d/zolo-smartschool/actions/runs/47689920686) | `34fac89` | Adds dashboard data and password-confirmation checks to the existing browser suite. Six tests passed locally. |

GitHub reports `main` and `upgrade/laravel13-php85` as unprotected. The account used for this audit has push access and lacks repository admin access. GitHub reported no configured deployment environments.
