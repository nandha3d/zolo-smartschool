# Zolo SmartSchool — Software Quality Verification Pack

Repository: https://github.com/nandha3d/zolo-smartschool
Target: `upgrade/laravel13-php85`; baseline: `main`

## How to use

Copy this package into `docs/quality/` in your working branch. Start with `AGENT_EXECUTION_PROMPT.md`. Every phase has a checks specification and a matching Markdown results template. The development agent must execute the checks, fix defects, and fill in the results with real evidence. Templates are deliberately NOT RUN. The prior read-only inspection is not a fresh audit of the branch.

Execute phase 01 first, then coordinate phases with their prerequisites. Phase 12 can be developed in parallel to automate earlier checks; phase 13 is the final release gate. All applicable phases must be complete before production approval.

## Phase index

| Phase | Priority | Check specification | Result report |
|---|---|---|---|
| 01 — Framework, runtime and dependency verification | P0 | [Checks](checks/01_framework-runtime_checks.md) | [Results](results/01_framework-runtime_results.md) |
| 02 — Web frontend, UI and route parity | P0 | [Checks](checks/02_frontend_checks.md) | [Results](results/02_frontend_results.md) |
| 03 — API and backward compatibility | P0 | [Checks](checks/03_api-contracts_checks.md) | [Results](results/03_api-contracts_results.md) |
| 04 — Laravel backend, business logic and code quality | P0 | [Checks](checks/04_backend_checks.md) | [Results](results/04_backend_results.md) |
| 05 — Module-by-module functional regression | P0 | [Checks](checks/05_functional-modules_checks.md) | [Results](results/05_functional-modules_results.md) |
| 06 — Flutter student/parent, staff and driver verification | P0 | [Checks](checks/06_mobile_checks.md) | [Results](results/06_mobile_results.md) |
| 07 — Database migration, tenancy and reconciliation | P0 | [Checks](checks/07_database-tenancy_checks.md) | [Results](results/07_database-tenancy_results.md) |
| 08 — Security, authorization and student privacy | P0 | [Checks](checks/08_security-privacy_checks.md) | [Results](results/08_security-privacy_results.md) |
| 09 — External services, notifications and payment integrations | P0 | [Checks](checks/09_integrations_checks.md) | [Results](results/09_integrations_results.md) |
| 10 — Performance, scalability and accessibility budgets | P1 | [Checks](checks/10_performance_checks.md) | [Results](results/10_performance_results.md) |
| 11 — End-to-end business workflows and UAT | P0 | [Checks](checks/11_e2e-workflows_checks.md) | [Results](results/11_e2e-workflows_results.md) |
| 12 — Permanent CI/CD quality gates | P0 | [Checks](checks/12_ci-cd_checks.md) | [Results](results/12_ci-cd_results.md) |
| 13 — Staging, deployment, rollback and final release decision | P0 | [Checks](checks/13_release-readiness_checks.md) | [Results](results/13_release-readiness_results.md) |

## Shared reporting

- [Master results and Go/No-Go](MASTER_RESULTS.md)
- [Development agent execution instructions](AGENT_EXECUTION_PROMPT.md)
- [Initial GitHub findings](INITIAL_REVIEW.md)

Use the shared check IDs throughout test names, defects and evidence. Create `evidence/` for sanitized per-phase artifacts; store large files as linked CI artifacts. Keep `NOT RUN` distinct from `FAIL` and `BLOCKED`.
