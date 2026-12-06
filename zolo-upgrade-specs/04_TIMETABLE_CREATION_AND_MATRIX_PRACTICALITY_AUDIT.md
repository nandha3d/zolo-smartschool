# 04 — Timetable Creation & Matrix Practicality Audit and Engineering Blueprint

> **Status:** Specification Only — **Pending Approval (No Code Changed Yet)**
> **Verdict:** **~50–55% Production-Ready** — Strong relational V2 foundation, **NOT practically usable today** for real Indian K-12 schools (12–40 sections) until P0 crashes, double-booking flaws, solver scaling limits, and Indian scheduling semantics are resolved.

---

## 1. Executive Verdict & Audited Baseline

### Audited Implementation Inventory
- **Controller:** `PHP_CODE/app/Http/Controllers/TimetableController.php` (`2,500` lines, `33` endpoints) + downstream `TeacherAttendanceController` (`proxyPlan:175`, `assignProxy:194`), `PeriodAttendanceController` (`slot:101`, `mark:143`), and 5 mobile endpoints (`StudentApiController:317`, `ParentApiController:222`, `TeacherApiController:2126`, `StaffApiController:404, 1191`).
- **Services (`app/Services/Timetable/`):** `TimetableGenerationService` (1,040L), `TimetablePlanningService` (592L), `TimetableValidationService` (530L), `TimetableFeasibilityService` (214L), `TimetableApplyService` (200L), `TimetableRepairService` (262L), `TimetableScoringService` (178L), `TeacherScheduleService` (213L), plus dead legacy `app/Services/TimetableGeneratorService.php` (453L imported at `TimetableController.php:18` and never invoked).
- **Views & Client JS:** `resources/views/timetable/index.blade.php` (2,341L), `edit.blade.php` (2,216L), `teacher_matrix.blade.php` (132L) + `public/assets/js/custom/timetable-matrix.js` (265L), `teacher/index.blade.php`, `teacher/view.blade.php`, `custom.js:2102-2416`, `validate.js:548-569`.
- **Database Schema:** Core `timetables`, `elective_subject_groups`, `subject_teachers`; V2 (`2026_09_29_110000_create_timetable_v2_tables.php`, `2026_09_29_110001_add_timetable_v2_fields_to_timetables.php`, `2026_10_22_180000_add_block_to_timetable_resources.php`); unlinked `LabBatch`/`LabSession` (`2026_10_25_000002`); `proxy_teacher_assignments` (`2026_10_30_000005`).

### Why It Fails Real Schools Today (Summary)
1. Auto-bootstrapped default `'Lunch'` period crashes under MySQL strict `ENUM('Lecture','Break')`.
2. Single-class `autoGenerate()` resets all weekly periods to `5`, wipes lab/consecutive rules, and sets `preserve_existing => false` so generating Class 10B ignores 10A/9A and **writes school-wide double bookings** live.
3. Creating a custom Bell Schedule creates a `0`-period Mon–Fri shell with no UI period editor and no Saturday support.
4. Lab double periods can split directly across Recess or 40-minute Lunch; `allow_consecutive` turns all 6 weekly periods into `2+2+2` instead of `1×2 + 4×1`.
5. Parallel Electives (Class 11–12 streams / 2nd languages) and Lab Batch Splits (`Batch A` Physics + `Batch B` Chemistry) are **hard-blocked** by V2 solver/validator/matrix.
6. Synchronous DFS solver (`5s` / `20,000` node budget) scans `$placements` in `O(N)` per candidate (~34.5M loop iterations at 30 classes), timing out regularly.

---

## 2. Complete 16-Item Forensic Bug Catalog

### Critical (P0 — Data Loss, Crashes & Double Bookings)

| ID | Defect | Exact File & Line Citations | Technical Cause & Fix |
|---|---|---|---|
| **TT-01** | **MySQL `ENUM('Lecture','Break')` Crash on `'Lunch'`** | `all_tables.php:364`; `create_timetable_v2_tables.php:204`; `TimetablePlanningService.php:275`; `TimetableGenerationService.php:340,681`; `TimetableApplyService.php:144` | `TimetablePlanningService` inserts `'type' => 'Lunch'` into `timetable_periods` (`VARCHAR(32)`), solver passes `'Lunch'` into `ENUM('Lecture','Break')` -> `SQLSTATE[01000]: 1265 Data truncated`. **Fix:** Alter both `type` columns to `VARCHAR(32)` (supporting `'Lecture','Break','Lunch','Assembly','Activity','Free'`) AND keep exact `period_id` link. |
| **TT-02** | **Single-Class `autoGenerate()` Payload Mismatch + Wipes Rules + School-Wide Double Booking** | `TimetableController.php:753-873`; `edit.blade.php:1811,1828-1830,1998-2020`; `TimetableGenerationService.php:202`; `TimetableApplyService.php:65` | (a) Controller reads `$sub['periods'] ?? 5` while `edit.blade.php:1811` sends `weekly_periods` -> resets every subject to `5`. (b) Ignores Wizard Step 1 `start_time`/`duration`/`breaks`. (c) Overwrites `allow_consecutive=false, max_periods_per_day=1, required_consecutive_periods=null`. (d) Passes `preserve_existing => false` for `[$classSectionId]`, causing `$existingOthers` to skip loading all other classes' unlocked schedules; `TimetableApplyService::apply()` only validates within `$entries`. **Fix:** Accept `weekly_periods`, preserve subject rules, **always load unselected classes' live timetables as immutable hard occupancy**, separate `"replace selected class unlocked slots"` from `"ignore school"`. |
| **TT-03** | **Bell Schedule Modal Creates Unusable 0-Period Mon–Fri Templates** | `index.blade.php:1016-1099, 2157-2177`; `routes/web.php:546` (`templates.update` unused); `TimetableFeasibilityService.php:44-50` | `templatesModal` hardcodes `['Monday'..'Friday']`, has no period CRUD UI, and has no Edit action. Setting new template default yields `INVALID_PERIOD_TEMPLATE`. **Fix:** Build full Bell Schedule drawer/modal with Mon–Sun day toggles (incl. Saturday half-day overrides) and add/edit/reorder/delete Period rows (`Lecture/Break/Lunch/Assembly`). |
| **TT-04** | **Consecutive / Lab Blocks Split Across Breaks & Lunch** | `TimetableGenerationService.php:785-818, 985-1015` | Iterates `$instPeriodsArr` (breaks filtered out) and checks `$pIdx` & `$pIdx + 1` blindly, placing 2-period Labs across Recess/Lunch. `teacherLoadScore()` also counts periods separated by Lunch as consecutive. **Fix:** Precompute boolean `isContiguousWithNextPeriod` verifying `$p1->end_time === $p2->start_time` and zero intervening Break/Lunch period. |
| **TT-05** | **Hours Settings Form Dumps Raw JSON** | `index.blade.php:536`; `validate.js:548-569` (`:553` `#starting_time` missing); `TimetableController.php:689-736` | `#compactSettingsForm` lacks AJAX `submitHandler`, submits synchronously to JSON `ResponseService::successResponse()`. **Fix:** Bind AJAX handler via canonical HTTP client (`http.ts`/Blade wrapper) showing toast + refreshing grid cleanly. |

### High & Medium Severity (P1–P2)

| ID | Defect | Exact File & Line Citations | Fix Required |
|---|---|---|---|
| **TT-06** | **Repair Toast Prints `undefined` + Semester/Overlap Blindness** | `edit.blade.php:1938-1944`; `TimetableRepairService.php:54,128-252` | JS reads `res.resolved_count` instead of `res.moved.length` / `res.conflicts_remaining`. Also load `CurrentSemesterData()`, check interval overlaps (not just `start_time`), enforce class/room availability, and keep double blocks atomic. |
| **TT-07** | **School-Wide Batch Preview Renders Blank** | `index.blade.php:1224, 2249-2255` | Render returned `res.classes` + tabbed class matrix + KPI summary into `#batch-preview-timetable-container` before admin clicks Apply. |
| **TT-08** | **FullCalendar Timeline View Clobbered on Load** | `custom.js:2162, 2373-2405` | Remove duplicate read-only `teacherTimetable` init targeting the same `#calendar` DOM element. |
| **TT-09** | **Dead Routes: Availability & `LabBatch` Zero UI** | `routes/web.php:552,555-560`; `LabBatch.php`; `LabSession.php` | Build Teacher/Class/Room Availability tabs, Edit Resource modal (`resources.update`), and Lab Batch split management UI. |
| **TT-10** | **`allow_consecutive` Chunks ALL Periods Into Doubles** | `TimetableGenerationService.php:498-523` | Add `double_blocks_per_week` (e.g., `1`) so 6-period Science with 1 lab schedules **`1×2 + 4×1`** instead of `3×2`. |
| **TT-11** | **`max_periods_per_day` Off-By-One & Feasibility Gaps** | `TimetableGenerationService.php:828-840`; `TimetableFeasibilityService.php:125` | Check `$countOnDay + $blockSize > $maxPerDay` (including locked slots); check `weekly_periods <= workingDays * max_periods_per_day`; fail/warn on `$unassignedSubjects` (stop teacherless slots); support `$externalOccupancies` by `[day, start_time, end_time]` when `period_id = null`; use `SubjectTeacherAlternate` fallback; pass `'availabilities'` to `validateCompleteTimetable()`; fix dead `TimetableScoringService` branches. |
| **TT-12** | **AND vs OR Permission Bug** | `TimetableController.php:756,878,922,940,958` | Calls `noPermissionThenSendJson(['timetable-create','timetable-edit'])` (`Gate::check` uses `every()` = AND!). Replace with `noAnyPermissionThenSendJson(...)` & `noFeatureThenSendJson(...)`. |
| **TT-13** | **Quick Edit Drops `alt_teacher_id` & Preserved Count Shows `0`** | `TimetableController.php:1512`; `edit.blade.php:2030` | Expose `alt_teacher_id` accessor reading `$this->meta['alt_teacher_id']`; emit `preserved_locked` metric in scoring output. |
| **TT-14** | **Internal JSON `note` Leaked to Mobile + Missing Semester Scope** | `TimetableApplyService.php:146`; `TimetableCollection.php:36`; `StudentApiController.php:333`; `ParentApiController.php:252`; `TeacherApiController.php:2130`; `StaffApiController.php:415,1203` | Move solver metadata (`explanation`, `primary_teacher_name`) exclusively into `meta` JSON column (not user-facing `note`); add `->CurrentSemesterData()` on all 5 mobile API queries. |
| **TT-15** | **`Timetable::scopeOwner()` Query Reset & Legacy Mutators** | `Timetable.php:78,89`; `TimetableController.php:143-202,312-347,429,743-745`; `edit.blade.php:452` | Return `$query->where(...)` in `scopeOwner()`; apply semester/lock/overlap checks cleanly in legacy `store()`/`update()`/`deleteClassTimetable()`; fix `$showDeleted` & null `$currentSemester`. |
| **TT-16** | **Teacher Matrix UX Limits & N+1 Queries** | `timetable-matrix.js:117,189,222,229,233-262`; `TimetableController.php:1411-1549,2446` | Allow cross-teacher drag/reassignment; wire "Assign Proxy" directly inside Substitute Finder modal; remove N+1 `ClassSection::find()` / `SubjectTeacher::where()` / `ClassSubject::count()` inside loops; debounce search; match slots by overlap range instead of exact string. |

---

## 3. Indian K-12 Operational Gap Matrix & Schema Extensions

### Missing Domain Rules Required by Real Indian Schools
1. **Saturday Half-Day / Variable Day Bell Schedules:** Classes often run 8 periods Mon–Fri and 4–5 periods Saturday (or Club/Activity on Saturday).
   - *Schema:* `timetable_template_day_overrides (id, template_id, day_name, active_period_ids_json, custom_end_time, is_working_day)`.
2. **Parallel Elective Groups (Class 9–12 Streams):** `ElectiveSubjectGroup` students split across Hindi / Sanskrit / French or Physics+CS / Bio / Commerce **at the exact same `(class_section_id, day, period)`** with different teachers and rooms!
   - *Fix:* Change matrix slot model from 1 record per cell (`$matrix[$day][$time]`) to **array of simultaneous sub-slots**; exempt same `elective_subject_group_id` items from `CLASS_CONFLICT` in `TimetableValidationService` and model as synchronized multi-teacher blocks in `TimetableGenerationService`.
3. **Lab Batch Splits (`Batch 1` / `Batch 2` Alternation):** Wire existing `lab_batches` / `lab_batch_students` / `lab_sessions` so Section 10A splits into `Batch 1 (Physics Lab, Teacher X)` + `Batch 2 (Chemistry Lab, Teacher Y)` in the same double period (and optional Week-A/Week-B rotation).
4. **Multi-Shift / Multi-Wing Bell Schedules:** Link `classes.shift_id` or `class_sections.timetable_template_id` explicitly; perform ALL teacher & room clash detection by **wall-clock interval overlap** `(A.start < B.end AND A.end > B.start)` across templates so a teacher teaching Primary (08:00–08:40) and Senior (08:30–09:15) is flagged accurately.
5. **Co-Teaching & Combined Sections:** Support `co_teacher_ids_json` (2 teachers in 1 robotics/science lab) and `merged_group_key` (1 PT teacher / Auditorium shared simultaneously by 8A + 8B intentionally).
6. **Configurable Per-Teacher Load Caps:** Replace hardcoded constants (`5/day`, `3 consecutive`) with `staffs` / `timetable_teacher_rules`: `max_periods_per_day`, `max_periods_per_week`, `max_consecutive_periods`, `min_free_periods_per_day`, `preferred_free_period_indexes`.
7. **Room Capacity Guard & Bulk Copy Tools:** Enforce `timetable_resources.capacity >= class_section_enrolled_count` (`HARD` or `WARN`); add **"Copy Subject Rules to Sibling Sections (10A -> 10B, 10C, 10D)"** and **"Clone Previous Session Timetable"**; export server-rendered PDF Booklets (All Classes / All Teachers / Master Room Grid) + Excel `.xlsx`.

---

## 4. Solver Performance Scaling Architecture (12–40+ Sections)

### Bottleneck Diagnosed
`TimetableGenerationService::searchBacktrack():828` scans `$placements` linearly inside every `(day, period)` candidate evaluation (`~34.5M` iterations for 30 classes × 48 slots), overflowing the 5s sync request limit.

### Target Solver Upgrade
```mermaid
flowchart TD
    UI["Timetable Studio (Wizard / Batch Config)"] -->|"POST /timetable/v2/generate-async"| FEAS["Preflight Feasibility & Capacity Check"]
    FEAS -->|"Infeasible (Exact Teacher/Room Bottleneck)"| ERR["Structured Conflict Report (Actionable Remediation)"]
    FEAS -->|"Feasible"| JOB["Queued Solver Job (GenerateTimetableJob)"]
    JOB --> INIT["Load Bitmask / Hash Occupancy Indexes O(1)"]
    INIT --> MRV["Dynamic MRV + Domain Propagation (Forward Checking)"]
    MRV -->|"Solution + Quality Score"| STAGE["Save Run (status=preview) + Push WS/Poll Progress"]
    STAGE --> REVIEW["Interactive Preview + Diff vs Current"]
    REVIEW -->|"Transactional Lock Check"| PUB["Publish Live (Versioned Snapshot + Rollback Point)"]
```

1. **O(1) Bitmask / Hash Occupancy Tables:** Replace `$placements` inner scans with constant-time arrays:
   - `$teacherBusy[$tId][$day][$slotMask]` (time-interval aware across templates!)
   - `$roomBusy[$rId][$day][$slotMask]`
   - `$classBusy[$cId][$day][$slotMask]` (keyed with optional `elective_group_id` / `lab_batch_id`)
   - `$classSubjectDayCount[$cId][$subId][$day]`
   - `$classSubjectPeriodFreq[$cId][$subId][$periodId]`
2. **Forward Checking + Conflict Attribution:** Detect domain wipeout on remaining blocks for the touched teacher/class early and track failure counters (`teacher_overloaded`, `room_contention`, `contiguous_pair_missing`) so errors report *"Class 10A Physics Lab failed: Physics Lab Room saturated Tue/Thu P5–P6"* instead of `NO_VALID_SLOT`.
3. **Async Queue Execution (>8 Sections) + Draft/Publish Versioning:** Dispatch `GenerateTimetableJob` onto `timetable` queue, expose `GET /timetable/v2/runs/{run}/status`, maintain `timetable_versions` (`draft` vs `published`) so admins edit safely without breaking live mobile timetables until clicking **Publish**, with 1-click **Rollback to Previous Published Version**.

---

## 5. Unified Timetable Studio UX Blueprint

Merge fragmented `index.blade.php` + `edit.blade.php` into one cohesive **Timetable Studio** (recommended Inertia/React component per Doc 08, or unified tabbed workspace):
1. **Tab 1 — Bell Schedules & Shifts:** Full day-by-day (Mon–Sat) period designer, Break/Lunch/Assembly blocks, shift assignment.
2. **Tab 2 — Constraints & Bulk Setup:** Class Subject Rules (periods/wk, double-blocks, room type, elective/lab batch splits), Grade-level Copy-to-Sibling-Sections, Teacher/Class/Room Availability grid, Per-teacher load caps.
3. **Tab 3 — Interactive Class Matrix:** Drag-drop from Subject Palette, inline Quick Edit (Teacher / Alt Teacher / Room / Co-teacher / Lock), Parallel Elective & Lab Batch sub-cells, Conflict Resolution modal, Undo/Redo stack (`Ctrl+Z`/`Ctrl+Y`), Publish/Rollback bar.
4. **Tab 4 — School-Wide Teacher & Room Matrix:** Sticky-axis full-school grid, **cross-teacher** drag-and-drop reassignment, live clash filter, and **One-Click Assign Proxy** inside Substitute Finder (`teacher-attendance.proxy.assign`).
5. **Tab 5 — Batch Generator & Diagnostics:** Preflight readiness scorecard ("Ready / Missing Teacher / Missing Room / Infeasible"), async generator progress, side-by-side preview diff, Master PDF Booklet & Excel exports.
