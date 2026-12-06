# 00 — Zolo SmartSchool Master Architecture & Specification Index

> **Status:** Complete Specification Suite — **NO APPLICATION CODE MODIFIED YET (Awaiting Founder Approval)**
> **Workspace:** `F:\PROJECTS\WEBSITES\zolo-smartschool`
> **Generated Date:** December 2026

---

## 1. Complete Specification Suite Map

| Doc | Specification Title | Core Scope & Executive Verdict |
|---|---|---|
| **01** | [01_UI_POLICY_AND_DESIGN_RULES.md](file:///F:/PROJECTS/WEBSITES/zolo-smartschool/zolo-upgrade-specs/01_UI_POLICY_AND_DESIGN_RULES.md) | Ports the 8 Global UI Rules, Linear/Vercel/Stripe aesthetic, thick-left-border ban (`UI009`), No-AI-UI (`UI006`), `UI001`–`UI010` CI lints, Playwright 9-viewport + WCAG 2.2 AA matrix, and HTTP client rules from `zolo-pos-pro`, **while 100% preserving Zolo SmartSchool's `--theme-color: #22577A`, `--zolo-*` palette, 20 swatches, public/school palettes, and `Inter`/`Lato`/`Ubuntu` fonts**. |
| **02** | [02_COMPETITOR_GAP_AUDIT_AND_REMEDIATION_PLAN.md](file:///F:/PROJECTS/WEBSITES/zolo-smartschool/zolo-upgrade-specs/02_COMPETITOR_GAP_AUDIT_AND_REMEDIATION_PLAN.md) | Benchmarks against `workdo-dash-saas-7.7` (`saas_architecture_comparison.md`) + Indian K-12 ERPs. Defines **Wave 0 P0 fixes** (2FA bypass, SQLi, Razorpay ₹1 tamper & secret log, `ANIMAZON_LICENSE` bypass, `SubscriptionBillCron`, Middleware/Cache, `Session::flush`, Staff attendance privacy leak), **P1** God-controller & `ResponseService` refactors, and **P2** competitor parity — **explicitly excluding Coupons, Retail POS, and PayPal**. |
| **03** | [03_DEVELOPER_AND_SUPERADMIN_PORTAL_SPEC.md](file:///F:/PROJECTS/WEBSITES/zolo-smartschool/zolo-upgrade-specs/03_DEVELOPER_AND_SUPERADMIN_PORTAL_SPEC.md) | Industry-standard `/developer` SaaS Control Plane (separate guard + TOTP MFA + React/Inertia shell): **Razorpay Plan Builder + Subscriptions API + UPI Autopay + Payment Links + Bank Transfer UTR**, **18% GST Invoices (SAC 998314) + GSTR-1 export**, idempotent webhooks + Replay Inspector, Layered Entitlement Resolver, Tenant Provisioning & Bulk Migration Orchestrator, Audited Impersonation, `saas_audit_logs`, Geo-IP Login History, Offsite S3/R2 Tenant Backups, Queue/Cron/WS Health, Scoped API Keys, B2B Helpdesk, and MRR/Churn Analytics. |
| **04** | [04_TIMETABLE_CREATION_AND_MATRIX_PRACTICALITY_AUDIT.md](file:///F:/PROJECTS/WEBSITES/zolo-smartschool/zolo-upgrade-specs/04_TIMETABLE_CREATION_AND_MATRIX_PRACTICALITY_AUDIT.md) | **Verdict: ~50–55% Ready — NOT practically usable today.** Documents all **16 verified bugs** (`ENUM('Lecture','Break')` `'Lunch'` crash, `autoGenerate()` wiping rules & causing school-wide double bookings, broken Bell Schedule modal, break-splitting labs, raw JSON Hours save, `undefined` repair toast, blank batch preview, FullCalendar clobber, missing Availability/LabBatch UIs, `scopeOwner` reset, mobile JSON leak) + **Indian K-12 essentials** (Saturday half-day, parallel electives, lab batch splits, multi-shift, co-teaching) + `O(1)` async solver for 12–40 sections. |
| **05** | [05_ADMISSION_PORTAL_BACKEND_SPEC.md](file:///F:/PROJECTS/WEBSITES/zolo-smartschool/zolo-upgrade-specs/05_ADMISSION_PORTAL_BACKEND_SPEC.md) | Audits broken/decommissioned current admission code (`registerStudent` unrouted, broken binary `0/1` status, dead-user approvals emailing DOB/mobile instead of real password) and specifies a complete **15-state Indian K-12 Admission Portal** (`admission_cycles`, CRM leads, NEP age cutoffs, RTE 25% seat quotas, encrypted Aadhaar/APAAR/PEN, multi-guardian, private-disk documents, Razorpay application/seat fees, entrance assessments, merit/waitlist engine, atomic `AdmissionEnrollmentService::convert()`). |
| **06** | [06_MOBILE_APPS_TEACHER_PARENT_DRIVER_SPEC.md](file:///F:/PROJECTS/WEBSITES/zolo-smartschool/zolo-upgrade-specs/06_MOBILE_APPS_TEACHER_PARENT_DRIVER_SPEC.md) | Cross-app mobile blueprint: **P0 restore FCM push** (`pushMessaging.dart` stubs in both apps), Teacher App (Period Attendance, Proxy Cover Inbox, Timetable V2 rooms, Gate Pass, Geo-Fence/QR Check-In), Parent/Student App (wire existing `Canteen`/`Library`/`Hostel`/`parent/gps/history`, Student bus map, Period Attendance, Movement Alerts), and **Driver Decision: Keep & harden Role-Locked Driver Mode inside `eschool-saas-staff`** (~70% built; fix legacy/GPS attendance desync, SOS/Breakdown, `flutter_map` route HUD, logout GPS stop — single-repo Flutter flavor contingency if Store flags background location). |
| **07** | [07_STAFF_ATTENDANCE_AND_GEOFENCE_SPEC.md](file:///F:/PROJECTS/WEBSITES/zolo-smartschool/zolo-upgrade-specs/07_STAFF_ATTENDANCE_AND_GEOFENCE_SPEC.md) | Confirms **admin-managed staff attendance ALREADY EXISTS** (`StaffAttendanceController` + `TeacherAttendanceController` + Proxy Cover) and details 6 critical fixes (`monthWiseShow` privacy leak, `UNIQUE(staff_id, date)`, session-year fix, opt-in Payroll linkage). Specifies **Geo-Fence Staff Attendance** inside Feature 22: **foreground-only `WhenInUse` Precise GPS** + 6-layer anti-spoofing + **30s Rotating Signed Campus QR** + Wi-Fi BSSID + Hive offline sync + Exception Review Queue + Driver exemptions + 90-day coordinate purge. |
| **08** | [08_FRONTEND_REACT_VS_BLADE_DECISION.md](file:///F:/PROJECTS/WEBSITES/zolo-smartschool/zolo-upgrade-specs/08_FRONTEND_REACT_VS_BLADE_DECISION.md) | **Verdict: Option C — Pragmatic Strangler-Fig Hybrid** (matches `zolo-pos-pro`). Keep & modernize all 286 Blade views on unified Bootstrap 5.3 + `zolo-theme.css` + `x-ui.*` (`app.css`, zero Tailwind preflight); build net-new stateful surfaces (`/developer` Control Plane, Timetable V2 Studio) in **Inertia v2 + React 18 + TS + Tailwind v4 + `shadcn/ui`** (`react.css` bridged to `--zolo-*` tokens). |

---

## 2. Non-Negotiable Scope & Design Guardrails

1. **Zero Premature Edits:** No PHP, Blade, JS, CSS, SQL migration, or Dart code is modified until the founder explicitly approves the specs below.
2. **Theme Preservation:** `zolo-pos-pro` contributes **only engineering policies, component governance, accessibility rules, and CI gates** — zero POS colors (`stitch-ember`) and zero POS fonts (`Sora`/`Spline Sans`). Zolo SmartSchool's `#22577A` Deep Teal, `--zolo-*` palette, 20 theme presets, and `Inter`/`Lato`/`Ubuntu` fonts stay 100% intact.
3. **Billing Exclusions:** **NO Coupons**, **NO Retail/SaaS POS** (existing `Canteen` addon kept), **NO PayPal**. Indian SaaS billing runs cleanly on **Razorpay Plan Builder + Subscriptions + UPI Autopay + Payment Links + Bank Transfer UTR + 18% GST**.

---

## 3. System Dependency & Execution Flow

```mermaid
flowchart TD
    P0["Phase 0 (2 wks): P0 Security, Razorpay Fixes, 2FA, SQLi, Cron, Privacy Fixes"] --> P1["Phase 1 (2-3 wks): Doc 01 UI Policy, UI001-UI010 CI, Remove UI009 Left Borders, BS 5.3"]
    P1 --> P2["Phase 2 (4-5 wks): Doc 03 Developer Control Plane + Razorpay Plan Builder + GST + Entitlements"]
    P0 --> P3A["Phase 3A (3 wks): Doc 04 Timetable V2 Fixes, Lab/Electives, O(1) Solver, Matrix Studio"]
    P2 --> P3B["Phase 3B (2-3 wks): Doc 05 Admission Portal Backend + Razorpay Fees + Atomic Enroll"]
    P0 --> P4A["Phase 4A (2 wks): Doc 07 Staff Attendance Unification + Geo-Fence / Rotating QR"]
    P4A --> P4B["Phase 4B (2-3 wks): Doc 06 Restore FCM + Teacher/Parent/Driver Mobile Parity"]
    P2 --> P5["Phase 5 (3-4 wks): P2 Parity - S3/R2 Quotas, WhatsApp/DLT SMS, Web Chat, UDISE+/APAAR, God Controller Split"]
```

---

## 4. Recommended Delivery Roadmap Summary

| Phase | Target Docs | Summary Deliverables | Est. Effort (1–2 Sr Devs) |
|---|---|---|---|
| **Phase 0 — Security & Runtime Stabilization** | Doc 02 | 2FA session fix, SQLi bindings, Razorpay secret/price/signature fix, `SubscriptionBillCron`, Middleware/Cache fix, `ResponseService`, Staff `monthWiseShow` privacy fix | **2 weeks** |
| **Phase 1 — UI Governance & CSS Cleanup** | Docs 01, 08 | `tokens.json` generator, `UI001`–`UI010` lint scripts, fix `zolo-theme.css:468` `UI009`, unify Bootstrap 5.3, drop Mix/Vue 2, Playwright 9-viewport AA gate | **2–3 weeks** |
| **Phase 2 — Developer Portal & Razorpay Plan Builder** | Doc 03 | `/developer` Inertia/React portal, Razorpay Plan/Sub/PaymentLink/GST/UTR, Entitlements (removing `ANIMAZON_LICENSE` bypass), Webhooks Replay, Impersonation, Audit Logs, Backups, Helpdesk | **4–5 weeks** |
| **Phase 3 — Timetable V2 & Admission Portal** | Docs 04, 05 | All 16 Timetable bugs fixed + Saturday/Electives/Labs/O(1) solver + Unified Matrix Studio; complete 15-state Admission CRM, public OTP portal, merit/waitlist, atomic enrollment | **5–6 weeks** |
| **Phase 4 — Staff Geo-Fence & Mobile App Parity** | Docs 06, 07 | Staff attendance unification + Geo-Fence + 30s Rotating QR + opt-in Payroll LOP; Restore FCM in both Flutter apps, Teacher Period/Proxy/GatePass, Parent Canteen/Library/Hostel/History, hardened Driver Mode | **4–5 weeks** |
| **Phase 5 — Competitive P2 & Tech Debt** | Doc 02 | S3/R2 storage + tenant quotas, WhatsApp/DLT SMS, Web Chat UI, UDISE+/APAAR/TC, DPDP consent, God Controller splits + Larastan Level 5 | **3–4 weeks** |

---

## 5. Founder Approval Checklist (Review & Sign-Off Before Implementation)

Please confirm or adjust each item below before implementation begins:

- [ ] **Approval 1 — Phase 0 Authorization:** Approve immediate execution of **Phase 0 (Critical P0 Security, 2FA, SQLi, Razorpay & Staff Privacy fixes)** first?
- [ ] **Approval 2 — UI Policy Adoption (Doc 01):** Approve porting `zolo-pos-pro`'s 8 UI rules & `UI001`–`UI010` gates (including removing the `border-left: 4px` accent stripe on `.card-header` at `zolo-theme.css:468`) while preserving Zolo SmartSchool colors/fonts?
- [ ] **Approval 3 — Frontend Architecture (Doc 08):** Confirm **Option C (Hybrid: Keep existing 286 Blade views + build `/developer` Control Plane & Timetable V2 Studio in Inertia/React)** vs **Option A (100% Blade + Alpine.js)**?
- [ ] **Approval 4 — Driver Mobile Strategy (Doc 06):** Confirm **Hardening Role-Locked Driver Mode inside `eschool-saas-staff`** (keeping single-repo Flutter flavor split as Store contingency)?
- [ ] **Approval 5 — Staff Geo-Fence Policy & Payroll Default (Doc 07):** Confirm keeping `payroll_attendance_source = 'leaves_only'` as **default** (opt-in school toggle to deduct LOP from `staff_attendances`), `exempt`/`trip_start` geofence default for Drivers, and **90-day** raw coordinate purge retention?
- [ ] **Approval 6 — Admission Portal Stack & Scope (Doc 05):** Confirm separate `admission_*` pre-enrollment tables with public OTP portal, 25% RTE quota bucket, and Razorpay seat-token fee adjustment into Term-1 tuition?
- [ ] **Approval 7 — Execution Priority Order:** Approve **Phase 0 -> Phase 1 -> Phase 2 -> Phase 3 -> Phase 4 -> Phase 5**, or specify preferred re-ordering?
