# 06 — Mobile Apps Specification (Teacher, Parent/Student & Driver Architecture)

> **Status:** Specification Only — **Pending Approval (No Code Changed Yet)**
> **Apps Covered:**
> 1. Student / Parent App: `App code/e-school-saas-student-parent/e-school-saas` (`zolo_smart_school` v2.0.4+17, 391 Dart files)
> 2. Staff / Teacher / Driver App: `App code/eschool-saas-staff/eschool-saas-staff` (`zolo_smart_school_staff` v2.0.4+18, 459 Dart files)

---

## 1. Cross-App Critical Findings & Prerequisites

### 1.1 Compiled-Out Push Notifications (`pushMessaging.dart`) — P0 Blocker
- **Verified Fact:** Both Flutter apps have replaced Firebase Cloud Messaging with identical no-op stubs at `lib/utils/pushMessaging.dart:1-97` (token returns `null`, message streams never emit). Local notifications work (`awesome_notifications` in Student/Parent; `flutter_local_notifications` in Staff), **but remote background/terminated push alerts are dead**.
- **Required Fix (Before Any New Mobile Feature Ships):**
  1. Restore `firebase_core` + `firebase_messaging` in `pushMessaging.dart` alongside existing local notifications for foreground display.
  2. Sync rotated FCM device tokens on login & token refresh to backend Sanctum `fcm_id`.
  3. Implement unified deep-link payload router handling: `period_attendance_alert`, `proxy_assigned`, `proxy_cancelled`, `gate_pass_exit`, `bus_boarding`, `bus_sos`, `canteen_order`, `library_due`, `hostel_gate_pass`, `staff_punch_review`, `admission_status`, `chat_message`.

### 1.2 Shared Backend API & Module Registry Prerequisites
1. **Update System Module IDs:** Both apps only register legacy modules `1..17, 20, 21` (`systemModules.dart:5-26` and `systemModulesAndPermissions.dart:6-67`). Add module constants for `22` (Staff Attendance), `23` (Photo Booth), `24` (GPS Tracking), plus addon keys `library`, `hostel`, `canteen`, `admissions`, reconciled with `EntitlementService` (removing `ANIMAZON_LICENSE` bypass) and `StaffApiController::getFeaturesPermissions` (`:1165-1189`).
2. **Tighten Auth & Tenant Middleware (`routes/api.php`):** Fix `APISwitchDatabase` eternal cache (`installed=1`, `deleted_at IS NULL`), restore `hasRole('Student')` check in `StudentApiController::login:160`, lower login/OTP throttle from `1000/min` to `5/min`.
3. **Clean Timetable API Payloads:** Remove internal solver JSON from `TimetableCollection.php:36` (`note`), eager-load `period` + `resource` (room/block) across all 5 timetable endpoints (`StudentApiController:333`, `ParentApiController:252`, `TeacherApiController:2130`, `StaffApiController:415,1203`), and add `->CurrentSemesterData()`.

---

## 2. End-to-End Backend vs. Mobile Parity Matrix

| Feature | Web Backend | REST API Status | Student / Parent App | Staff / Teacher App | Action Required |
|---|---|---|---|---|---|
| **FCM Remote Push** | Yes (FCM v1) | Yes | **Broken (Stub)** | **Broken (Stub)** | Restore FCM in both apps (`P0`) |
| **Period-Wise Attendance** | Yes (`PeriodAttendanceController`) | **MISSING** | **MISSING** | **MISSING** | Build REST endpoints + Teacher mark UI + Parent subject breakdown (`P1`) |
| **Proxy Teacher Cover** | Yes (`TeacherAttendanceController`) | **MISSING** | **MISSING** | **MISSING** | Build Proxy Inbox + Timetable proxy overlay + push alert (`P1`) |
| **Timetable V2 Rooms/Periods** | Yes (`TimetableController`) | **Legacy Only** | Legacy slots | Legacy slots | Eager-load `period`, `resource`, `type`, `proxy` + update `TimeTableSlot` (`P1`) |
| **Student Gate Pass / Movement** | Yes (`student_movement_logs`) | **MISSING** | **MISSING** | **MISSING** | Issue/close pass in Teacher app + push alert & log in Parent app (`P1`) |
| **Staff Geo-Fence & My Attendance** | Partial (`StaffAttendanceController`) | Read-only GET | N/A | Commented out | Unhide tiles + build foreground Geo-Fence/QR Check-In (`P1`, Doc 07) |
| **Canteen (Wallet/Menu/Pre-order)** | Yes | **READY** (`api/canteen/*`) | **0% Wired** | **0% Wired** | Build Flutter screens over existing REST API (`P1`) |
| **Library (Loans/Catalog/Reserve)** | Yes | **READY** (`api/library/*`) | **0% Wired** | **0% Wired** | Build Flutter screens over existing REST API (`P1`) |
| **Hostel (Overview/Gate Pass)** | Yes | **READY** (`api/hostel/*`) | **0% Wired** | Partial (Web Warden) | Build Student/Parent screens + optional Warden gate pass API (`P1`) |
| **GPS Live Bus + Boarding History** | Yes (`GpsTransport`) | **READY** (`api/parent/gps/*`, `api/driver/gps/*`) | Map Parent-only; no History | Active GPS, **no Map/SOS/Attendance sync** | Enable Student map access, wire `history`, fix Driver critical gaps (`P0/P1`) |
| **PhotoBooth Event Gallery** | Yes | **MISSING** | **MISSING** | **MISSING** | Add Sanctum endpoints for staff capture & parent gallery (`P2`) |
| **Online Admissions Tracker** | Planned (Doc 05) | **MISSING** | **MISSING** | N/A | Add pre-login OTP admission status/offer tracker (`P2`) |

---

## 3. Teacher App Improvements (`eschool-saas-staff`)

### 3.1 Period-Wise Attendance Marking
- **New Backend APIs (`routes/api.php` under `auth:sanctum` Teacher/Proxy scope):**
  - `GET api/teacher/period-attendance/slots?date=YYYY-MM-DD` — Returns today's regular slots **merged with active `proxy_teacher_assignments`** (`is_proxy: true`, `original_teacher_name`), marking status (`marked`/`unmarked`), room/block, period number.
  - `GET api/teacher/period-attendance/students?timetable_id=...&date=...&proxy_assignment_id=...` — Enforces `TeacherScheduleService::canHandleSlot()`; returns section students (filtered for elective sub-groups if applicable), any pre-existing daily attendance default, and existing period statuses.
  - `POST api/teacher/period-attendance/submit` — Accepts 7 statuses matching web `PeriodAttendanceController` (`present`, `absent`, `late`, `left_early`, `excused`, `infirmary`, `school_activity`), `minutes_late`, `remarks`, idempotent upsert, optional instant push alert to Parents when `absent`/`late`/`left_early`.
- **Teacher UX:** Quick-tap slot card on `TeacherHomeContainer` showing "Current / Next Period -> Mark Attendance", one-tap **"Mark All Present"** then toggle exceptions, offline local draft persistence if Wi-Fi drops in classrooms.

### 3.2 Proxy Teacher Cover Workflow
- **New Backend APIs:**
  - `GET api/teacher/proxies?date=...` — Today's & upcoming assigned covers from `proxy_teacher_assignments`.
  - `POST api/teacher/proxies/{id}/acknowledge` — Teacher confirms receipt; notifies Admin if declined/flagged unavailable.
  - `(Optional Admin Tab)` `GET api/staff/proxy-plan?date=...` & `POST api/staff/proxy-assign` wrapping `TeacherScheduleService::proxyPlan()` for School Admins on mobile.
- **UX:** Push notification on assignment -> opens **Proxy Cover Card** on `TeacherHomeContainer` displaying class, period timing, room, absent teacher's topic note, and direct action buttons to **Mark Period Attendance** or **View Lesson Plan**.

### 3.3 Timetable V2 Model & UI Upgrade
- Extend `lib/data/models/timeTableSlot.dart:4-95` with `periodNumber`, `periodLabel`, `slotType` (`Lecture|Break|Lunch|Assembly`), `roomName`, `roomCode`, `blockName`, `isProxy`, `electiveGroupName`.
- Group adjacent double lab blocks visually in daily & weekly timetable views; clearly render Break/Lunch timeline cards.

### 3.4 Student Movement / Gate Pass (`student_movement_logs`)
- **New Backend APIs:**
  - `GET api/teacher/movement-logs?date=...` & `POST api/teacher/movement-logs` (`gate_pass_exit`, `infirmary_visit`, `principal_office`, `library_pass`, `sports_duty`) + `POST .../movement-logs/{id}/return` (`returned_at`).
- Automatically dispatches Parent push alert on exit/infirmary visit and return.

### 3.5 Staff Attendance & Geo-Fence Check-In *(Cross-ref Doc 07)*
- Uncomment all 3 `My Attendance` menu tiles (`staffAcademicsContainer.dart:127-133`, `teacherAcademicsContainer.dart:81-87`, `profileContainer.dart:77-84`).
- Add prominent **Geo-Fence Punch Card** on Teacher/Staff Home: GPS accuracy badge, Check-In / Check-Out button, instant Campus QR fallback button, monthly attendance calendar showing `P / HD / OD / A / CL / ML` + timestamps + regularization request form.

---

## 4. Parent & Student App Improvements (`e-school-saas-student-parent`)

### 4.1 Wire Ready-on-Backend Addons Immediately (Zero Backend Wait)
1. **Canteen (`api/canteen/*`):**
   - `GET api/canteen/wallet`, `POST api/canteen/wallet/controls`, `GET api/canteen/menu`, `POST api/canteen/pre-order`.
   - Parent screens: Wallet balance & Razorpay top-up, daily spend cap & blocked allergens settings, order history, morning meal pre-order for selected child. Student screen: View menu & place pre-order within parental spend limit.
2. **Library (`api/library/*`):**
   - `GET api/library/loans`, `GET api/library/catalog`, `POST api/library/reserve`, `GET api/library/ebook/{id}`.
   - Screens: Searchable OPAC book catalog, active issued books with countdown/overdue fine badge, 1-tap reservation, embedded E-Book PDF/EPUB reader.
3. **Hostel (`api/hostel/*`):**
   - `GET api/hostel/overview`, `POST api/hostel/gate-pass`, `POST api/hostel/gate-pass/{id}/decision`.
   - Screens: Hostel/Room/Bed & Mess details, daily hostel roll-call log, Student Gate Pass request, **Parent Gate Pass Approve/Reject** action + push notification.
4. **GPS Bus History + Student Bus Map Access:**
   - Remove Student block in `liveTrackingCard.dart:31-36` (and authorize Student token cleanly in `ParentGpsApiController` for their own `student_id`).
   - Build `BusBoardingHistoryScreen` wired to existing `GET api/parent/gps/history` showing exact pickup/drop timestamps, stop ETAs, and missed/absent trips.

### 4.2 New Backend-Linked Parent/Student Features
- **Period-Wise Attendance Screen:** Subject-by-subject breakdown, overall %, late minutes, infirmary/excused markers, and period status timeline per day (`GET api/student/period-attendance` / `GET api/parent/child/period-attendance`).
- **Campus Movement / Gate Pass Alerts:** Real-time feed & push alerts when child visits Infirmary, leaves Campus on Gate Pass, or returns to class.
- **Admission Tracker Mode (Guest/Applicant OTP):** Dedicated button on Login screen *"Track Online Admission Application"* backed by Doc 05 public OTP APIs (no enrolled student credential required).

---

## 5. Architectural Decision: Dedicated Driver App vs. Role-Locked Driver Mode in `eschool-saas-staff`

### Side-by-Side Evaluation

| Evaluation Dimension | Option A: Hardened Role-Locked Driver Mode (Inside `eschool-saas-staff`) | Option B: Separate Standalone Driver App (`zolo_driver`) |
|---|---|---|
| **Existing Code Readiness** | **~70% Complete:** `AuthCubit.isDriver()` (`:66-73`) already hides all Academics tabs, enforces `Home`/`My Trip`/`Chat`/`Profile`, and runs foreground-service `GpsTrackingService` (`:1-308`) with Hive offline queue + adaptive sampling. | **0% standalone repo:** Would require extracting auth, multi-tenant `school-code`, chat, leaves, expenses, localization, and duplicating builds. |
| **Maintenance & Release Cost** | **Low (2 apps total):** Single Staff codebase + single white-label pipeline for resellers. | **High (+50% overhead):** 3 Play Store + 3 App Store listings, signing keys, and QA cycles per release. |
| **App Store / Play Store Risk** | **Moderate Watch-out:** `eschool-saas-staff` already ships `FOREGROUND_SERVICE_LOCATION` (Android) and `UIBackgroundModes: location` (iOS). Apple Guideline 2.5.4 reviews why non-drivers download a binary with background location. Requires clear App Review demo credentials + video showing Driver trip mode. | **Lowest Store Friction:** Only drivers install background-location binary; Teacher/Staff updates never wait on Apple Location Review. |
| **Multi-Role Staff Support** | Seamless for relief drivers / transport staff / peons switching roles in 1 login. | Forces 2 apps & 2 logins on multi-duty staff. |

### Verdict & Execution Strategy
1. **Primary Decision — KEEP & HARDEN Role-Locked Driver Mode in `eschool-saas-staff`:**
   Do **NOT** spin up a separate repository. Drivers already see a clean 4-tab role-locked workspace (`Home`, `My Trip`, optional `Chat`, `Profile`) with zero Teacher/Admin clutter.
2. **6 Mandatory Fixes to Make Driver Mode Production-Grade:**
   - **Fix 1 (Critical Attendance Desync):** `TripDetailsScreen._handleMarkAttendance()` (`:399-484`) calls legacy `transport/attendance/create` (`TrasportationApiController.php:1359`), leaving `gps_student_trip_attendances` & `gps_boarding_events` blank (`EXPECTED` forever on Parent map!). Fix by syncing `gps_student_trip_attendances` + `gps_boarding_events` atomically inside backend or migrating Driver stop taps to `POST api/driver/gps/student-attendance`.
   - **Fix 2 (Safety & Emergency Buttons):** Wire `POST api/driver/gps/sos` and `POST api/driver/gps/breakdown` (`DriverGpsApiController.php:351-453`) into `gpsRepository.dart`, uncomment `TripProblemReporting` (`tripDetailsScreen.dart:688-700`), and place a persistent high-contrast **SOS / Breakdown** button on `DriverHomeContainer` & `TripDetailsScreen`.
   - **Fix 3 (Driver Route Map HUD):** Build a clean `flutter_map` (OSM — zero Google Maps API cost, matching Parent `LiveBusMapScreen`) trip map showing current GPS position, ordered stop pins, next stop ETA, and student count per stop; remove unused `google_maps_flutter` + iOS `GMSApiKey` (`pubspec.yaml:48`, `Info.plist:71-72`) to shrink binary size.
   - **Fix 4 (Clean Logout Cleanup):** Call `await GpsTrackingService.instance.stop()` inside `AuthRepository.signOutUser()` (`authRepository.dart:11-17`) so active trips cannot continue uploading after logout.
   - **Fix 5 (Helper vs Driver Capabilities):** Keep `Helper` excluded from GPS telemetry lock (`DriverGpsApiController::denyNonDriver()`), explicitly allow `Helper` to mark student boarding/deboarding and trigger SOS/Breakdown on assigned active trips, and remove dead permission errors in `GpsTrackingCard`.
   - **Fix 6 (Driver My Attendance):** Unhide `My Attendance` tile (`profileContainer.dart:77-84`) and bind Driver shift policy (`depot_only` / `trip_start_exempt` — see Doc 07).
3. **Contingency Plan — Single-Repo Build Flavors (Only If Store Rejects):**
   If Apple App Review or Play Console rejects background location on the unified Staff binary, split **only at build time** using Flutter flavors (`--flavor staff` vs `--flavor driver`) from the **exact same `eschool-saas-staff` repository** (`staff` flavor strips `UIBackgroundModes: location` & `FOREGROUND_SERVICE_LOCATION` while keeping foreground `WhenInUse` for Geo-Fence Check-In; `driver` flavor includes background trip location + Driver icon). **Zero forked Dart code.**

---

## 6. Verification Checklist (Post-Approval Implementation Gate)
1. **FCM End-to-End:** App killed -> receive Proxy Cover / Absent Alert / SOS / Gate Pass push -> tapping notification deep-links directly to target screen on both Android & iOS.
2. **Driver Attendance + Map Sync:** Driver starts trip -> marks 5 students boarded offline -> reconnects -> Parent `LiveBusMapScreen` reflects `BOARDED` & live coordinates, and SOS triggers admin alert.
3. **Teacher Daily Flow:** Teacher opens app -> checks in via Geo-Fence -> views Timetable V2 + Proxy Cover -> marks Period Attendance -> issues Gate Pass -> Parent receives alert.
4. **Parent Addon Flows:** Parent tops up Canteen wallet (Razorpay), pre-orders meal, reserves Library book, approves Hostel Gate Pass, and tracks Bus.
