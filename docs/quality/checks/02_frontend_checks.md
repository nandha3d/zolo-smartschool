# Phase 02 — Web frontend, UI and route parity

**Priority:** P0  
**Prerequisites:** 01; coordinate 03 and 05  
**Results file:** [results/02_frontend_results.md](../results/02_frontend_results.md)

## Objective

Verify web frontend, ui and route parity with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

Current package.json provides build and ui:verify. Existing platform-parity.csv had one design-system row and checker validated headers only. Previous UAT cited Mix rather than current Vite.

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
| ZQ-02-01 | Frontend inventory and parity | Inventory all menus, submenus, Blade views, React components, routes, forms, action buttons, entitlement flags and roles in baseline and target. | Every baseline feature maps to target behavior or an explicitly approved change; no orphan action. |
| ZQ-02-02 | Build and assets | Build Vite production assets from clean lock; verify manifest, CSS, JavaScript, fonts, icons, images and browser requests; audit retained Mix/Vue dependencies. | Build succeeds, no missing assets or unexplained legacy dependency usage. |
| ZQ-02-03 | Real UI functionality | Use seeded role sessions; execute create/read/update/delete, search/sort/filter, pagination, modals, upload/download, errors, loading, retry and duplicate submission for applicable screens. | Every action produces expected UI, server and persistent state; no silent failure. |
| ZQ-02-04 | Design system | Enforce existing Zolo theme (#22577A, --zolo-* tokens, approved fonts and presets), common components, UI001–UI010 policies; no hardcoded UI or arbitrary new visual patterns. | Existing brand preserved; approved components/tokens used; policy checks pass. |
| ZQ-02-05 | Responsive and cross-browser | Test 360x800, 390x844, 430x932, 768x1024, 1024x768, 1280x720, 1366x768, 1440x900, 1920x1080; Chromium, Firefox, WebKit and real Safari/mobile spot checks. | No clipped actions, broken menus, inaccessible dialogs or unintended horizontal overflow. |
| ZQ-02-06 | Accessibility | Run axe on representative pages and manually test keyboard, focus order, contrast, labels, screen-reader semantics and error announcements. | No critical/serious accessibility defects; WCAG 2.2 AA issues tracked and resolved or approved. |
| ZQ-02-07 | Component and visual regression | Test Blade/React interactions and compare stable screenshots with approved baseline; verify both old and new features and all theme presets. | No unexplained visual differences or component regression. |
| ZQ-02-08 | Parity checker | Replace one-row parity inventory with full feature mapping; make checker validate unique IDs, platform applicability, test IDs and actual test outcomes rather than just headers. | Parity gate rejects missing rows/tests and incomplete unapproved items. |

## Execution commands

```bash
cd PHP_CODE
npm ci
npm run build
npm run ui:verify
npm audit
# After adding/configuring missing tools and scripts:
npx tsc --noEmit
npx vitest run
npx playwright test
```

## Mandatory evidence

Build log; browser console/network errors; screenshots and visual diffs; Playwright traces; axe report; feature/action parity matrix.

Store sanitized evidence under `docs/quality/evidence/02-frontend/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
