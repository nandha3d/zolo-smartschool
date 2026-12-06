# 07 — Admin-Managed Staff Attendance & Geo-Fence Attendance Specification

> **Status:** Specification Only — **Pending Approval (No Code Changed Yet)**
> **Direct Answers:**
> 1. **Do we already have admin-managed staff attendance?** **YES** — Zolo already has **two parallel web workflows** (`StaffAttendanceController` for all staff + `TeacherAttendanceController` with 6 codes & Proxy Cover Cockpit) writing to `staff_attendances`, **with several verified bugs and zero payroll linkage**.
> 2. **Is Geo-Fence Staff Attendance feasible?** **YES — High feasibility & production-viable** inside core `Staff Attendance Management` (Feature 22, decoupled from paid `GpsTransport`) using **foreground-only `WhenInUse` Precise GPS** + layered anti-spoofing + **Rotating Signed Campus QR fallback** + offline Hive queue + Admin exception review.

---

## 1. Part A — Forensic Audit of Existing Staff Attendance System

### 1.1 Verified Existing Capabilities (`routes/web.php:606-626`)
- **Single Shared Tenant Table (`staff_attendances`):** Created in `2025_10_30_113227_version1_8_1.php:60-70` (`staff_id -> users.id`, `session_year_id`, `type`: `0=Absent, 1=Present, 3=Holiday`, `date`, `remark`, `school_id`), extended by `2026_10_30_000005_add_teacher_attendance_codes_and_proxy_assignments.php:15-41` (`leave_code`: `P|A|HD|OD|CL|ML`, plus `proxy_teacher_assignments`).
- **Workflow 1 — General Staff (`StaffAttendanceController.php`):** Admin marks all `staffs` (Teachers, Non-Teaching Staff, Drivers, Helpers) per date (`1/0/3`) with optional absent push alert (`:59-104`), daily filter view (`view.blade.php`), monthly grid (`month-wise.blade.php`), and staff self-view (`your-index.blade.php`).
- **Workflow 2 — Teacher Attendance & Proxy Cover Cockpit (`TeacherAttendanceController.php` + `TeacherScheduleService.php`):** Admin marks Teachers using 6 codes (`P=>1, HD=>1, OD=>1, A=>0, CL=>0, ML=>0`), surfaces uncovered periods for `AWAY_CODES` (`A, OD, CL, ML`), ranks up to 5 free substitute teachers, creates `proxy_teacher_assignments`, sends push notification, and grants proxy period-attendance & gate-pass rights automatically (`canHandleSlot()`).
- **Mobile Status (`StaffApiController::getAttendance:1272-1309`):** Read-only GET endpoint for logged-in staff; Flutter `TeacherMyAttendanceScreen` exists but parses only `type` (ignoring `leave_code`) and is unreachable because all 3 `My Attendance` menu tiles are commented out (`staffAcademicsContainer.dart:127-133`, `teacherAcademicsContainer.dart:81-87`, `profileContainer.dart:77-84`).

### 1.2 Verified Critical Bugs & Architectural Gaps (Must Fix Before Geo-Fence)

| ID | Defect & Verified Location | Impact & Mandatory Fix |
|---|---|---|
| **SA-01** | **Cross-Staff Monthly Privacy Leak** (`StaffAttendanceController.php:267`, `your-index.blade.php:104`) | `monthWiseShow` permission check is commented out (`:267`) AND self-view JS omits `user_id` (`:104`), allowing **any staff user to read every colleague's monthly attendance**. **Fix:** Enforce permission check; if user lacks `staff-attendance-list`, lock query strictly to `staff_id = Auth::user()->staff->user_id`. |
| **SA-02** | **No `UNIQUE(staff_id, date)` & Unsafe Upsert** (`StaffAttendanceController.php:90`, `version1_8_1.php`) | `upsert` matches on `['id']`, allowing duplicate rows for the same staff & date. **Fix:** Migration deduplicates existing rows and adds `UNIQUE KEY uq_staff_att_staff_date (staff_id, date)`; upsert strictly on `['staff_id', 'date']`. |
| **SA-03** | **Monthly Report Ignores Session Year** (`StaffAttendanceController.php:303`) | Uses `Carbon::create(null, $month, 1)` (always current calendar year). **Fix:** Resolve year dynamically from selected `session_year_id` (`start_date`/`end_date`). |
| **SA-04** | **Model Mass-Assignment Gap** (`app/Models/StaffAttendance.php:15-23`) | `leave_code` is missing from `$fillable`; `remark` is hidden in `$hidden`. **Fix:** Add `leave_code` + new check-in/out audit columns to `$fillable` and return `remark` safely to authorized admins & self. |
| **SA-05** | **Two Disconnected Admin UIs + Feature Flag Commented Out** | Unify General Staff + Teacher attendance into one coherent Admin ledger (keeping 6 codes `P/HD/OD/A/CL/ML` + optional Holiday for all staff and triggering Proxy Cover automatically whenever a Teacher is absent/away). Uncomment/sync Feature 22 (`Staff Attendance Management`) cleanly in `PackageController` & `EntitlementService`. |
| **SA-06** | **Zero Payroll Integration (`PayrollController.php:190-363`, `StaffApiController.php:295-307`)** | Payroll calculates LOP deductions **exclusively** from approved `leaves` / `leave_details`, ignoring `A` / `HD` marks in `staff_attendances`. **Fix:** Add opt-in school policy `payroll_attendance_source` (`leaves_only` default backward-compatible vs `staff_attendance_and_leaves`) described in §2.6. |

---

## 2. Part B — Geo-Fence Staff Attendance Technical Architecture

> **Core Principle:** Build inside core `Staff Attendance Management` (Feature 22), NOT coupled to the paid `GpsTransport` addon (though if `gps_geofences` has a `SCHOOL` perimeter, admins can import it with 1 click). Uses **foreground-only `WhenInUse` + Precise GPS** at punch instant — **never** background tracking.

### 2.1 Tenant Database Schema Additions (`database/migrations/schools/`)

```sql
-- 1. Campus Geofence Zones (Supports Multi-Campus / Multiple Gates + QR + Wi-Fi)
CREATE TABLE staff_attendance_zones (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,                 -- e.g., "Main Campus", "Junior Wing Gate"
    shape ENUM('circle','polygon') NOT NULL DEFAULT 'circle',
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    radius_meters INT UNSIGNED NOT NULL DEFAULT 120,
    polygon_geojson JSON NULL,                  -- Ordered [[lat,lng], ...] vertices
    max_accuracy_meters INT UNSIGNED NOT NULL DEFAULT 65,
    soft_buffer_meters INT UNSIGNED NOT NULL DEFAULT 50,  -- Outside circle but <= soft buffer -> Flagged Review
    allowed_wifi_bssids_json JSON NULL,         -- Array of lowercase MAC BSSIDs
    qr_secret_encrypted TEXT NULL,              -- Encrypted 32-byte HMAC secret for kiosk rotating QR
    qr_rotation_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
    INDEX idx_saz_school_active (school_id, is_active)
);

-- 2. Shift & Role Attendance Policies
CREATE TABLE staff_attendance_shifts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,                 -- e.g., "Teaching Shift", "Transport Drivers", "Admin"
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    grace_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    half_day_threshold_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 240,
    min_work_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 420,
    punch_window_before_min SMALLINT UNSIGNED NOT NULL DEFAULT 90,
    require_checkout TINYINT(1) NOT NULL DEFAULT 1,
    geofence_policy ENUM('required','geofence_or_qr','exempt') NOT NULL DEFAULT 'geofence_or_qr',
    require_selfie_mode ENUM('never','flagged_only','always') NOT NULL DEFAULT 'flagged_only',
    allow_offline_punch TINYINT(1) NOT NULL DEFAULT 1,
    applicable_roles_json JSON NULL,            -- e.g., ["Driver","Helper"] -> exempt or auto-trip
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
);

-- 3. Registered Staff Devices (Anti-Buddy-Punching Binding)
CREATE TABLE staff_registered_devices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    staff_id BIGINT UNSIGNED NOT NULL,          -- FK users.id
    device_id_hash CHAR(64) NOT NULL,           -- SHA-256 of platform vendor/installation ID
    device_model VARCHAR(120) NULL,
    os_name VARCHAR(32) NOT NULL,
    status ENUM('active','pending_approval','revoked') NOT NULL DEFAULT 'active',
    approved_by BIGINT UNSIGNED NULL,
    last_seen_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_srd_staff_device (staff_id, device_id_hash)
);

-- 4. Immutable Raw Punch Audit Log
CREATE TABLE staff_attendance_punches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    staff_id BIGINT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    punch_type ENUM('check_in','check_out') NOT NULL,
    punched_at_server TIMESTAMP NOT NULL,
    punched_at_client TIMESTAMP NOT NULL,
    zone_id BIGINT UNSIGNED NULL,
    verification_method ENUM('geofence','campus_qr','wifi_bssid','trip_start','admin_manual') NOT NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    accuracy_meters DECIMAL(8,2) NULL,
    distance_meters DECIMAL(9,2) NULL,
    is_inside_zone TINYINT(1) NOT NULL DEFAULT 0,
    is_mock_location TINYINT(1) NOT NULL DEFAULT 0,
    wifi_bssid VARCHAR(32) NULL,
    device_id_hash CHAR(64) NULL,
    trust_score TINYINT UNSIGNED NOT NULL DEFAULT 100,
    trust_flags_json JSON NULL,                 -- ["LOW_ACCURACY","OUTSIDE_ZONE","DEVICE_MISMATCH",...]
    selfie_path VARCHAR(255) NULL,              -- private disk ONLY
    offline_queued TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('approved','flagged','pending','rejected') NOT NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at TIMESTAMP NULL,
    review_note VARCHAR(255) NULL,
    idempotency_key CHAR(36) NOT NULL UNIQUE,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    INDEX idx_sap_school_date_status (school_id, attendance_date, status),
    INDEX idx_sap_staff_date (staff_id, attendance_date)
);

-- 5. Staff Attendance Regularization / Exception Requests
CREATE TABLE staff_attendance_regularizations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    staff_id BIGINT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    requested_code VARCHAR(4) NOT NULL,         -- P, HD, OD
    requested_check_in TIME NULL,
    requested_check_out TIME NULL,
    reason_category ENUM('gps_drift','field_duty_od','forgot_punch','device_changed','network_outage') NOT NULL,
    reason_text VARCHAR(500) NOT NULL,
    proof_path VARCHAR(255) NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at TIMESTAMP NULL,
    review_note VARCHAR(255) NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
);

-- 6. Augment Canonical staff_attendances Table
ALTER TABLE staff_attendances
    ADD COLUMN shift_id BIGINT UNSIGNED NULL AFTER staff_id,
    ADD COLUMN check_in_at TIMESTAMP NULL AFTER date,
    ADD COLUMN check_out_at TIMESTAMP NULL AFTER check_in_at,
    ADD COLUMN work_minutes SMALLINT UNSIGNED NULL AFTER check_out_at,
    ADD COLUMN late_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER work_minutes,
    ADD COLUMN early_leave_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER late_minutes,
    ADD COLUMN source ENUM('admin','geofence','campus_qr','wifi_bssid','trip_auto') NOT NULL DEFAULT 'admin' AFTER remark,
    ADD COLUMN verification_status ENUM('verified','flagged','pending','overridden') NOT NULL DEFAULT 'verified' AFTER source,
    ADD COLUMN overridden_by BIGINT UNSIGNED NULL AFTER verification_status,
    ADD COLUMN overridden_at TIMESTAMP NULL AFTER overridden_by,
    ADD COLUMN is_payroll_locked TINYINT(1) NOT NULL DEFAULT 0 AFTER overridden_at,
    ADD UNIQUE KEY uq_staff_att_staff_date (staff_id, date);
```

### 2.2 Server-Side Verification & Decision Engine

The backend **NEVER** trusts client-computed distance or `isInside` flags:

1. **Spatial Boundary Check (`GeofenceEvaluationService`):**
   - **Circle zone:** Haversine distance (`LocationValidator::calculateDistanceMeters`) from `(lat, lng)` to `(zone.latitude, zone.longitude)`.
   - **Polygon zone:** Ray-Casting point-in-polygon over `polygon_geojson` vertices, plus perpendicular segment distance if outside.
   - **Bounded Accuracy Tolerance:**
     - If `accuracy_meters > zone.max_accuracy_meters` (`65m` default): fail auto-approval, tag `LOW_ACCURACY`, prompt user in-app to step outside or scan **Campus QR**.
     - Compute `effective_distance = max(0, raw_distance - min(accuracy_meters, 25))` — prevents unfair rejections right at the school gate without allowing 500m cell-tower fixes inside.
     - Decision:
       - `effective_distance <= radius` & zero high-risk flags -> **`approved`**.
       - `radius < effective_distance <= radius + soft_buffer_meters` -> **`flagged`** (`OUTSIDE_SOFT_BUFFER`), routed to Admin Exception Queue.
       - Beyond soft buffer -> reject auto check-in unless submitted intentionally as **Field Duty (`OD`) / Exception Request** with note/selfie.
2. **6-Layer Anti-Spoofing Defense:**
   - **L1 OS Mock Provider Check:** Reject or hard-flag (`MOCK_LOCATION`) when Android `Position.isMocked` or iOS `isSimulatedBySoftware` is true.
   - **L2 Device Integrity & Root/Jailbreak Check:** Integrate Flutter device integrity check (`safe_device` / `freerasp` + optional Google Play Integrity / Apple App Attest) -> flag `ROOT_DETECTED` / `EMULATOR_DETECTED` (stops rooted GPS-hook apps that bypass `isMocked`).
   - **L3 Device Binding (`staff_registered_devices`):** Auto-bind first verified phone; subsequent punches from an unrecognized `device_id_hash` get `DEVICE_MISMATCH` and queue for Admin approval (prevents staff sharing credentials/phones).
   - **L4 Server Velocity & Clock Sanity:** Compare consecutive timestamps/coords (`implied_speed > 120 km/h` -> `IMPOSSIBLE_VELOCITY`; `abs(server_now - punched_at_client) > 180s` without `offline_queued` -> `CLOCK_SKEW`).
   - **L5 Live Camera-Only Selfie (Policy/Flagged):** Using `image_picker` with `ImageSource.camera` only (no gallery) stored on private disk when flagged or configured `always`.
   - **L6 Rotating Signed Campus QR & Optional Wi-Fi BSSID (Indoor GPS Solver):**
     - Reception / Staffroom kiosk displays a dynamic QR every 30s containing `base64({z: zone_id, t: floor(unix/30), sig: HMAC_SHA256(z|t, qr_secret)})`. Server validates `t` within `[-1, +1]` window (`<= 60s` total tolerance) — **cannot be cheated via WhatsApp photo forwarding**.
     - Optional Wi-Fi BSSID check via `network_info_plus` matching `allowed_wifi_bssids_json` (note Android requires Location ON + Fine Location permission; iOS requires Apple Wi-Fi entitlement, making Rotating QR the universal zero-friction fallback).

### 2.3 Canonical Ledger Rules & Teacher Proxy Synergy
- Verified `check_in` writes/updates `staff_attendances` **only if** not already locked (`is_payroll_locked = 0`) and not already admin-marked with `OD / CL / ML / Holiday` (never silently overwrites approved leave).
- Computes `late_minutes = max(0, check_in - (shift.start_time + grace_minutes))`.
- Verified `check_out` updates `work_minutes` and if `work_minutes < half_day_threshold_minutes` downgrades `leave_code` from `'P'` to `'HD'` (`half_day`).
- **Missing Check-In Alert -> Proxy Synergy:** Scheduled command checks 20 minutes after `shift.start_time` for Teachers with scheduled Period 1–2 classes who have neither checked in nor an approved Leave -> pushes alert to Admin opening `TeacherAttendanceController` Proxy Cover Cockpit immediately.
- **Drivers / Relief Drivers:** Role policy (`exempt` or `trip_auto`) exempts on-route drivers starting at external depots from campus geofence, optionally recording check-in automatically on verified `POST api/driver/gps/start-trip`.

### 2.4 Flutter Client Flow (`eschool-saas-staff`)
1. Staff opens Dashboard -> taps **Check In / Check Out**.
2. First use displays explicit DPDP consent sheet explaining location is captured **only at button tap**.
3. Checks `LocationPermission.whileInUse` (NEVER `always` / background) AND `Geolocator.getLocationAccuracy() == LocationAccuracyStatus.precise` (prompts Android 12+ / iOS 14+ users stuck on Approximate location).
4. Runs 2–3 fix burst (`LocationAccuracy.best`, 6s max), rejects stale fixes (`> 30s`), renders live zone indicator ("Inside Main Campus — 18m accuracy").
5. If GPS accuracy degrades indoors -> 1-tap **"Scan Campus QR Kiosk"** (`mobile_scanner`) or **"Submit Offline/Exception"**.
6. If offline -> queues punch into Hive (`staffAttendanceQueue`) with `idempotency_key` + monotonic uptime delta; auto-syncs via `POST api/staff/attendance/sync` on reconnect (`OFFLINE_SYNC` badge).

### 2.5 Admin Console & Optional Payroll Integration (`PayrollController`)
- **Web Admin Tabs (`resources/views/staff-attendance/` or Inertia studio):**
  1. **Campus Zones & Shifts:** Interactive `Leaflet`/OSM map drawing Circle radius or Campus Polygon + QR Kiosk full-screen launcher (`/staff-attendance/kiosk/{zone}`).
  2. **Daily Attendance & Proxy Cockpit:** Unified roster (Teachers + Staff + Drivers) showing Punch In/Out times, source badge (`Geofence`, `Campus QR`, `Trip Auto`, `Admin`), late indicator, and Teacher Proxy triggers.
  3. **Flagged Exception & Regularization Queue:** Side-by-side map pin vs geofence boundary, distance in meters, trust flags (`LOW_ACCURACY`, `DEVICE_MISMATCH`, `OFFLINE_SYNC`), selfie preview, 1-click **Approve as `P`/`HD`/`OD`** or **Reject** with mandatory `review_note`. Never deletes raw `staff_attendance_punches`.
  4. **Device Bindings Console:** Reset registered phone when staff upgrades handset.
- **Opt-In Payroll Linkage (`PayrollController`):**
  - Default `payroll_attendance_source = 'leaves_only'` (preserves 100% existing school behavior).
  - Optional toggle `staff_attendance_and_leaves`: when enabled and month is finalized (`is_payroll_locked = 1`), unexcused `A` (`1.0` day) and `HD` (`0.5` day) marks not already covered by paid `leaves` feed directly into excess LOP deduction lines in `PayrollController`, plus optional configurable late-count rule (e.g., `3 lates = 0.5 day LOP`).

### 2.6 Privacy, Store Compliance & Data Retention
- **Play Store & App Store Safe:** Requires ONLY `ACCESS_FINE_LOCATION` (Android) and `NSLocationWhenInUseUsageDescription` (iOS) — **zero** background location requested for Teachers/General Staff. Update `eschool-saas-staff/ios/Runner/Info.plist:75-76` `NSLocationWhenInUseUsageDescription` to state both campus staff check-in and driver trip tracking, plus add `NSLocationTemporaryUsageDescriptionDictionary`.
- **90-Day Raw Coordinate Purge Cron (`attendance:purge-raw-geo`):** Nullifies raw `latitude`, `longitude`, `wifi_bssid`, and deletes `selfie_path` files from `staff_attendance_punches` older than configurable N days (default `90`), while permanently preserving `zone_id`, `is_inside_zone`, `distance_meters`, `verification_method`, and `staff_attendances` timestamps for payroll audits.

---

## 3. REST API Contract Summary

- `GET api/staff/attendance/config` -> active zones, shift times, today punch state, device registration state, `server_utc_now`.
- `POST api/staff/attendance/punch` -> `{ idempotency_key, punch_type, method, latitude?, longitude?, accuracy?, is_mock?, qr_token?, wifi_bssid?, device_id_hash, punched_at_client, offline_queued, selfie? }` -> returns `{ status, trust_flags, check_in_at, check_out_at, message }`.
- `POST api/staff/attendance/sync` -> batch array of offline Hive punches.
- `POST api/staff/attendance/regularizations` -> submit regularization/OD request with reason & optional attachment.
- `GET api/staff/attendance` -> extended with `leave_code`, `check_in_at`, `check_out_at`, `work_minutes`, `source`, `verification_status`.
- Admin Web/API: `POST /staff-attendance/punches/{punch}/review`, `POST /staff-attendance/regularizations/{id}/review`, `POST /staff-attendance/devices/{id}/revoke`, `GET /staff-attendance/kiosk/{zone}`.
