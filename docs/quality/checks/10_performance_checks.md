# Phase 10 — Performance, scalability and accessibility budgets

**Priority:** P1  
**Prerequisites:** 01–04, 07; use stable staging build  
**Results file:** [results/10_performance_results.md](../results/10_performance_results.md)

## Objective

Verify performance, scalability and accessibility budgets with executable tests and evidence, remediate defects, then record a truthful phase decision.

## Initial repository observations (6 December 2026)

All thresholds and workload sizes are proposed starting points, not measured production capacity or contractual SLAs.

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
| ZQ-10-01 | Baseline and test conditions | Use same infrastructure, dataset, cache settings, browser/network profile and workloads for main and target; record versions and warm/cold cache. | Comparable results and documented test conditions. |
| ZQ-10-02 | Web performance | Measure dashboard, large lists, admission, fee and timetable pages; collect LCP, INP or lab proxy, CLS, asset sizes and accessibility. | Proposed LCP <=2.5s, INP <=200ms (field/RUM where available), CLS <=0.1; accessibility >=95 lab score plus manual checks. |
| ZQ-10-03 | API performance | Load representative read/write APIs and collect p50/p95/p99, throughput and errors; include realistic authenticated tenant sessions. | Proposed standard read p95 <=500ms, write p95 <=1s; normal-load errors <=0.1%; agreed exceptions recorded. |
| ZQ-10-04 | Scale and concurrency | Use initial scenario 25 schools x 1,000 students and 250 concurrent virtual users; adjust to measured expected traffic; run ramp, spike and soak. | No crashes, lost writes, tenant leakage or unapproved latency regression. |
| ZQ-10-05 | Database and jobs | Profile slow queries, N+1, indexes, connections, lock contention, memory, queue depth and scheduler; test large exports and timetable generation. | No critical bottleneck or unbounded resource growth; background workloads meet approved budgets. |
| ZQ-10-06 | Mobile performance | Measure cold start, screen transitions, network failures, battery/GPS behavior and memory on representative devices. | No unapproved regression or sustained excessive resource consumption. |
| ZQ-10-07 | Regression and evidence | Compare baseline/target raw metrics and repeat tests after fixes; distinguish lab proxy from field data. | Every degradation explained and approved or fixed; no unsupported performance claims. |

## Execution commands

```bash
# Install/configure approved tools and run only against isolated/staging environments.
# Example commands after scripts are added:
npx lhci autorun
k6 run <versioned-load-test-script>
# Collect server, queue, cache, database and browser metrics during tests.
```

## Mandatory evidence

k6 JSON/summary; Lighthouse reports; browser traces; database and server metrics; baseline comparison; workload configuration and budget approvals.

Store sanitized evidence under `docs/quality/evidence/10-performance/` or as linked CI artifacts. Include timestamps, tool versions, fixture IDs, commands, exit codes, actual assertions and commit SHA. Large logs should remain artifacts rather than be copied into Markdown.

## Outcome and handover

1. Complete every check in the paired results file, including actual result, status and evidence link. Expand each check into individual cases as needed; retain check IDs.
2. Report counts by status, defects, fixes, retest results, unresolved risks and dependencies.
3. Set phase decision to PASS, FAIL or BLOCKED using the mandatory rules above. Do not use a passing build alone as proof.
4. Update the master results summary; notify the next phase of any dependency blockers.
