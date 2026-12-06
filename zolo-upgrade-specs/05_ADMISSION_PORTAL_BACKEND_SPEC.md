# 05 — Online Admission Portal Backend Architecture Specification

> **Status:** Specification Only — **Pending Approval (No Code Changed Yet)**
> **Verdict:** **Rebuild as a dedicated Admission Domain (`admission_*`)**, replacing the decommissioned public routes and severely broken `StudentController::onlineRegistration*` binary workflow. **Zero** impact on offline bulk CSV/manual enrollment until atomic final conversion (`AdmissionEnrollmentService::convert()`).

---

## 1. Forensic Audit of Current Admission Code (Verified Defects)

| Component | Current State | Verified Critical Defects |
|---|---|---|
| **Public Online Admission** | **Decommissioned / Dead Code** (`Controller.php:583-805`; `routes/web.php:131,134-145`; `school-website/index.blade.php:123`) | Public routes removed; `admission.blade.php` deleted; `GET students/admission-form` outputs a static blank PDF (`admission_form.blade.php:114` uses wrong `$settings['horizontal_logo']` variable); `WebSettingsController.php:515` typo `aonline_registration_status`; `registerStudent()` fails to upload `file`-type custom fields. |
| **Admin Queue (`online_registration.blade.php`)** | **Severely Broken** (`routes/web.php:514-518`; `StudentController.php:1051-1287`) | 1. **Binary status (`0/1`):** Pending & Rejected BOTH share `application_status = 0` (`version1_4_0.php:491`), so rejected students stay in pending queue forever.<br>2. **Dead user on approval:** `updateApplicationStatus()` (`:1255-1259`) & bulk (`:1204-1208`) leave `users.status = 0` & `deleted_at = '1970-01-01 01:00:00'`, skip `roll_number` / `join_session_year_id` / `session_years_trackings`, and discard edited modal fields.<br>3. **Wrong password emailed:** Approval hashes random password on signup (`Controller.php:749`) yet emails DOB (`:1206, 1257`)! Offline `UserService::sendRegistrationEmail:327` emails `$guardian->mobile` as `{password}`.<br>4. **Type mismatch crash:** Single-reject `:1263` passes `$student` model instead of string `$class->full_name`.<br>5. **Broken `show()` filter:** `:241-244` writes impossible `where('application_type','offline')->where('application_type','online')->orWhere(...)`. |
| **Schema & API Gaps** | Pollutes live tables prematurely | Public submit created unverified `users` + `students` immediately; `ExtraStudentData::$fillable` lists `'student_id'` instead of `'user_id'`; single `guardian_id` limit (cannot capture Father + Mother + Legal Guardian); `classes`/`class_sections` have no `seat_capacity`; `school_inquiries` is B2B SaaS only; `contact_inquiry` is generic; **ZERO** admission routes exist in `routes/api.php`. |

---

## 2. Target Domain Architecture & 15-State Lifecycle

Separating pre-enrollment candidates (`admission_*`) from active enrolled records (`users` + `students`) prevents polluting rosters, `admission_no` sequences, billing headcounts, and mobile logins until a student actually enrolls.

```mermaid
stateDiagram-v2
    [*] --> inquiry: "Lead / Walk-in / Web Inquiry"
    inquiry --> draft: "Applicant Starts Form (OTP Verified)"
    [*] --> draft: "Direct Portal Signup"
    draft --> submitted: "Applicant Submits Form"
    submitted --> fee_paid: "Application Fee Paid (Razorpay / Desk)"
    submitted --> docs_pending: "Fee Exempt / Zero-Fee Cycle"
    fee_paid --> docs_pending: "Auto Transition"
    docs_pending --> docs_verified: "Verifier Approves All Mandatory Docs"
    docs_pending --> docs_pending: "Re-upload Requested"
    docs_verified --> test_scheduled: "Entrance / Interaction Slot Assigned"
    docs_verified --> shortlisted: "No-Exam Grade (Nursery-KG Lottery/Direct)"
    test_scheduled --> interviewed: "Assessment Recorded"
    interviewed --> shortlisted: "Passes Merit Cutoff"
    interviewed --> waitlisted: "Meets Criteria / Seats Full"
    shortlisted --> offered: "Seat Offer Issued (Expires in N Days)"
    waitlisted --> offered: "Auto/Manual Promotion on Vacancy"
    offered --> seat_accepted: "Seat Token Fee Paid + Accepted"
    seat_accepted --> enrolled: "Atomic Convert -> Active Student + Guardian"
    offered --> withdrawn: "Offer Expired or Declined"
    submitted --> rejected: "Ineligible / Disqualified"
    docs_verified --> rejected: "Failed Criteria"
    interviewed --> rejected: "Below Cutoff"
    draft --> withdrawn: "Applicant Cancelled"
```

---

## 3. Complete Tenant Database Schema (Placed in `database/migrations/schools/`)

```sql
-- 1. Admission Cycles (Per Academic Session)
CREATE TABLE admission_cycles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    session_year_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,               -- e.g., "AY 2026-27 Main Admissions"
    code VARCHAR(40) NOT NULL,
    opens_at TIMESTAMP NOT NULL,
    closes_at TIMESTAMP NOT NULL,
    age_reference_date DATE NOT NULL,         -- e.g., 2026-03-31 (NEP 2020 compliance)
    application_fee_paise BIGINT UNSIGNED NOT NULL DEFAULT 0,
    seat_token_fee_paise BIGINT UNSIGNED NOT NULL DEFAULT 0,
    seat_token_adjustable_in_fees TINYINT(1) NOT NULL DEFAULT 1,
    offer_validity_hours SMALLINT UNSIGNED NOT NULL DEFAULT 120, -- 5 days
    requires_entrance_test TINYINT(1) NOT NULL DEFAULT 0,
    age_rules_json JSON NULL,                 -- {"Nursery":{"min_months":36,"max_months":48}, "Class 1":{"min_months":72}}
    document_checklist_json JSON NOT NULL,    -- mandatory/optional docs per class/category
    status ENUM('draft','open','paused','closed','archived') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
    UNIQUE KEY uq_ac_school_code (school_id, code)
);

-- 2. Class & Category Seat Quotas (NEP / RTE 25% Compliant)
CREATE TABLE admission_seat_quotas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    admission_cycle_id BIGINT UNSIGNED NOT NULL,
    class_id BIGINT UNSIGNED NOT NULL,
    stream_id BIGINT UNSIGNED NULL,
    total_seats INT UNSIGNED NOT NULL,
    general_seats INT UNSIGNED NOT NULL,
    rte_seats INT UNSIGNED NOT NULL DEFAULT 0,       -- RTE 25% statutory bucket
    sibling_seats INT UNSIGNED NOT NULL DEFAULT 0,
    staff_ward_seats INT UNSIGNED NOT NULL DEFAULT 0,
    management_seats INT UNSIGNED NOT NULL DEFAULT 0,
    offered_count INT UNSIGNED NOT NULL DEFAULT 0,
    enrolled_count INT UNSIGNED NOT NULL DEFAULT 0,
    min_age_months SMALLINT UNSIGNED NULL,
    max_age_months SMALLINT UNSIGNED NULL,
    application_fee_override_paise BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_asq_cycle_class_stream (admission_cycle_id, class_id, stream_id)
);

-- 3. Pre-Application Inquiries / CRM Leads
CREATE TABLE admission_leads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    admission_cycle_id BIGINT UNSIGNED NULL,
    lead_no VARCHAR(32) NOT NULL UNIQUE,
    child_name VARCHAR(150) NOT NULL,
    child_dob DATE NULL,
    target_class_id BIGINT UNSIGNED NULL,
    parent_name VARCHAR(150) NOT NULL,
    parent_mobile VARCHAR(20) NOT NULL,
    parent_email VARCHAR(191) NULL,
    source ENUM('website','walk_in','phone','referral','camp','ad_campaign') NOT NULL DEFAULT 'website',
    assigned_staff_id BIGINT UNSIGNED NULL,
    stage ENUM('new','contacted','campus_visit_scheduled','visited','applied','lost') NOT NULL DEFAULT 'new',
    next_followup_at TIMESTAMP NULL,
    campus_visit_at TIMESTAMP NULL,
    notes TEXT NULL,
    converted_application_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    INDEX idx_al_school_stage (school_id, stage, next_followup_at)
);

-- 4. Master Admission Applications
CREATE TABLE admission_applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    admission_cycle_id BIGINT UNSIGNED NOT NULL,
    quota_id BIGINT UNSIGNED NULL,
    application_no VARCHAR(40) NOT NULL UNIQUE, -- e.g., ADM-2026-00042
    class_id BIGINT UNSIGNED NOT NULL,
    stream_id BIGINT UNSIGNED NULL,
    preferred_medium_id BIGINT UNSIGNED NULL,
    quota_category ENUM('general','rte_25','sibling','staff_ward','alumni','management','ews') NOT NULL DEFAULT 'general',
    status ENUM('draft','submitted','fee_paid','docs_pending','docs_verified','test_scheduled','interviewed','shortlisted','waitlisted','offered','seat_accepted','enrolled','rejected','withdrawn') NOT NULL DEFAULT 'draft',
    -- Student Demographics & Indian Statutory Fields
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NOT NULL,
    gender ENUM('male','female','other') NOT NULL,
    dob DATE NOT NULL,
    blood_group VARCHAR(10) NULL,
    nationality VARCHAR(60) NOT NULL DEFAULT 'Indian',
    religion VARCHAR(60) NULL,
    caste_category ENUM('General','OBC','SC','ST','EWS','Other') NULL,
    mother_tongue VARCHAR(60) NULL,
    aadhaar_encrypted TEXT NULL,              -- AES-256 encrypted, never logged/returned raw
    aadhaar_last4 CHAR(4) NULL,
    apaar_id_encrypted TEXT NULL,             -- NEP APAAR / ABC ID
    pen_number VARCHAR(32) NULL,              -- UDISE+ Permanent Education Number
    is_cwsn TINYINT(1) NOT NULL DEFAULT 0,    -- Children With Special Needs
    medical_notes TEXT NULL,
    -- Previous Academic History
    previous_school_name VARCHAR(200) NULL,
    previous_school_udise VARCHAR(32) NULL,
    previous_board ENUM('CBSE','ICSE','State','IB','IGCSE','PrePrimary','None') NULL,
    last_class_passed VARCHAR(60) NULL,
    previous_percentage DECIMAL(5,2) NULL,
    tc_number VARCHAR(64) NULL,
    tc_date DATE NULL,
    -- Address & Logistics
    current_address TEXT NOT NULL,
    permanent_address TEXT NULL,
    city VARCHAR(80) NOT NULL,
    state VARCHAR(80) NOT NULL,
    pincode VARCHAR(10) NOT NULL,
    transport_opted TINYINT(1) NOT NULL DEFAULT 0,
    hostel_opted TINYINT(1) NOT NULL DEFAULT 0,
    sibling_student_id BIGINT UNSIGNED NULL,
    extra_fields_json JSON NULL,
    -- Decision & Scoring
    merit_score DECIMAL(8,2) NULL,
    waitlist_rank INT UNSIGNED NULL,
    offered_at TIMESTAMP NULL,
    offer_expires_at TIMESTAMP NULL,
    rejection_reason VARCHAR(500) NULL,
    enrolled_student_id BIGINT UNSIGNED NULL,
    submitted_at TIMESTAMP NULL,
    dpdp_consent_at TIMESTAMP NULL,
    dpdp_consent_ip VARCHAR(45) NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
    INDEX idx_aa_cycle_status (admission_cycle_id, class_id, status),
    INDEX idx_aa_mobile_search (school_id, application_no)
);

-- 5. Multi-Guardian Support (Father, Mother, Legal Guardian, Emergency Contact)
CREATE TABLE admission_guardians (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    relation ENUM('father','mother','legal_guardian','emergency_contact') NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    mobile VARCHAR(20) NOT NULL,
    email VARCHAR(191) NULL,
    qualification VARCHAR(100) NULL,
    occupation VARCHAR(100) NULL,
    organization VARCHAR(150) NULL,
    annual_income_inr BIGINT UNSIGNED NULL,
    is_primary_portal_guardian TINYINT(1) NOT NULL DEFAULT 0,
    existing_guardian_user_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    FOREIGN KEY (application_id) REFERENCES admission_applications(id) ON DELETE CASCADE
);

-- 6. Private-Disk Document Checklist & Verification
CREATE TABLE admission_documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    doc_type ENUM('birth_certificate','transfer_certificate','previous_marksheet','student_photo','parent_photo','aadhaar_card','apaar_card','address_proof','caste_certificate','ews_rte_certificate','medical_fitness','other') NOT NULL,
    file_path VARCHAR(255) NOT NULL,          -- stored on 'private' / 's3_private' disk ONLY
    original_filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(80) NOT NULL,
    file_size_bytes BIGINT UNSIGNED NOT NULL,
    status ENUM('uploaded','verified','reupload_requested','rejected') NOT NULL DEFAULT 'uploaded',
    verifier_user_id BIGINT UNSIGNED NULL,
    verifier_note VARCHAR(500) NULL,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    FOREIGN KEY (application_id) REFERENCES admission_applications(id) ON DELETE CASCADE
);

-- 7. Entrance Tests & Parent-Child Interaction Assessments
CREATE TABLE admission_assessments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    assessment_type ENUM('written_test','interaction','document_interview') NOT NULL,
    scheduled_at TIMESTAMP NOT NULL,
    venue_room VARCHAR(120) NULL,
    panel_staff_ids_json JSON NULL,
    attendance ENUM('scheduled','present','absent','rescheduled') NOT NULL DEFAULT 'scheduled',
    max_marks DECIMAL(6,2) NULL,
    obtained_marks DECIMAL(6,2) NULL,
    rubric_scores_json JSON NULL,
    recommendation ENUM('pending','strongly_recommend','recommend','hold','not_recommend') NOT NULL DEFAULT 'pending',
    remarks TEXT NULL,
    evaluated_by BIGINT UNSIGNED NULL,
    evaluated_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    FOREIGN KEY (application_id) REFERENCES admission_applications(id) ON DELETE CASCADE
);

-- 8. Admission Application & Seat Token Payments
CREATE TABLE admission_payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    application_id BIGINT UNSIGNED NOT NULL,
    fee_kind ENUM('application_fee','seat_token_fee') NOT NULL,
    amount_paise BIGINT UNSIGNED NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'INR',
    payment_mode ENUM('razorpay','cash','upi_desk','cheque_dd') NOT NULL,
    razorpay_order_id VARCHAR(64) NULL,
    razorpay_payment_id VARCHAR(64) NULL UNIQUE,
    status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    receipt_no VARCHAR(40) NULL UNIQUE,
    adjusted_to_fee_paid_id BIGINT UNSIGNED NULL,
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    FOREIGN KEY (application_id) REFERENCES admission_applications(id) ON DELETE CASCADE
);

-- 9. Immutable Application Status Audit Trail
CREATE TABLE admission_status_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    from_status VARCHAR(32) NULL,
    to_status VARCHAR(32) NOT NULL,
    actor_type ENUM('applicant','staff','system_cron','webhook') NOT NULL,
    actor_id BIGINT UNSIGNED NULL,
    note VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES admission_applications(id) ON DELETE CASCADE
);

-- 10. Core Tenant Augmentations
ALTER TABLE class_sections ADD COLUMN seat_capacity INT UNSIGNED NULL AFTER section_id;
-- Optional student_guardians pivot preserves Father + Mother + Legal Guardian after conversion
CREATE TABLE student_guardians (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT UNSIGNED NOT NULL,
    guardian_user_id BIGINT UNSIGNED NOT NULL,
    relation ENUM('father','mother','legal_guardian','emergency_contact') NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_sg_student_user (student_id, guardian_user_id)
);
```

---

## 4. Public Portal & Admin API Surface

### 4.1 Public / Applicant Endpoints (Tenant-Resolved, OTP-Session Protected, Rate-Limited)
- `GET /api/v1/public/admissions/cycles` (also web `/school/admissions`): Open classes, remaining seat availability summary, NEP age cutoff validator, fee schedule, required document checklist.
- `POST /api/v1/public/admissions/inquiries`: Capture lead with duplicate-mobile check (`throttle:10,1`).
- `POST /api/v1/public/admissions/otp/request` & `POST .../otp/verify`: Mobile OTP / magic-link sign-in (`throttle:5,1`) returning scoped temporary applicant JWT/session token.
- `POST /api/v1/public/admissions/applications` & `PATCH .../applications/{id}`: Multi-step save-and-resume draft validation (`Step 1 Student & NEP Fields`, `Step 2 Guardians`, `Step 3 Previous School`, `Step 4 Logistics & DPDP Consent`, `Step 5 Submit`).
- `POST /api/v1/public/admissions/applications/{id}/documents`: Magic-byte + MIME + 5MB scan stored on private disk (`admission_documents`).
- `POST /api/v1/public/admissions/applications/{id}/payment/order` & `.../verify`: Server-computed Razorpay order (`application_fee` or `seat_token_fee`) + webhook backup.
- `GET /api/v1/public/admissions/track?application_no=...&dob=...` (authenticated by OTP): Status timeline, missing-doc alerts, Admit Card PDF, Offer Letter PDF, Accept Seat button.

### 4.2 School Admin & Counsellor Endpoints (`/admissions/...` + `/api/v1/admin/admissions/...`)
- **Cycles & Quotas:** Manage open windows, RTE 25% / sibling / general seat buckets, age rules, document checklists.
- **CRM Leads Board:** Stage pipeline, counsellor assignment, follow-up due today queue, 1-click convert lead -> draft application.
- **Document Review Queue:** Side-by-side signed private URL viewer (expires in 5 min, zero public `/storage` symlink exposure!), Approve / Request Re-upload (with exact reason SMS/WhatsApp) / Reject.
- **Assessment & Merit Engine:** Bulk schedule written tests/interactions -> generate Admit Cards -> record scores -> compute weighted merit score (`entrance + marks + sibling/distance points + RTE draw`) -> publish Merit & Waitlist -> Bulk issue timed Offers (`offer_expires_at`).
- **Auto-Expiry & Waitlist Cron (`admission:process-offers`):** Releases expired offers back to `waitlisted` next-in-rank and alerts Admission Admin.

---

## 5. Atomic Conversion Flow (`AdmissionEnrollmentService::convert()`)

Executed strictly inside `DB::connection('school')->transaction(...)` upon admin finalizing a `seat_accepted` (or `offered`/`shortlisted` walk-in) application into a target `class_section_id`:

1. **Idempotency & Concurrency Lock:** `SELECT * FROM admission_applications WHERE id = ? FOR UPDATE`. Abort cleanly if `$app->enrolled_student_id !== null` (return existing `Students` record) or status ineligible.
2. **Seat & SaaS Quota Check:** Lock `admission_seat_quotas` row and `class_sections` row (`FOR UPDATE`). Verify `enrolled_count < total_seats`, section count `< seat_capacity`, AND `SubscriptionService::check_user_limit()` (`EntitlementService`) allows `+1` student!
3. **Guardian User Resolution:** For the `is_primary_portal_guardian` in `admission_guardians`: match existing `Guardian` user by email/mobile (linking siblings cleanly) or create a new active `Guardian` `User` (`status = 1`, `deleted_at = null`, random `PasswordService::generate()` hashed, `must_change_password = 1`, storing a time-limited signed password-setup link — **never emailing plaintext DOB or mobile**).
4. **Sequential `admission_no` & `roll_number` Assignment:** Lock tenant counter row (`SELECT ... FOR UPDATE`) to generate race-free `admission_no` and `max(roll_number) + 1` in `class_section_id`.
5. **Active Student Creation:** Create `users` (`status = 1`, `deleted_at = null`, `Student` role, `must_change_password = 1`) + `students` (`admission_date = today`, `application_type = 'online'`, `application_status = 1`, `join_session_year_id`, `session_years_trackings` entry) + `student_guardians` rows for ALL guardians (Father + Mother + Legal).
6. **Document, Custom Field & Fee Continuity:** Fix `ExtraStudentData::$fillable` (`user_id`), copy verified `extra_fields_json` into `extra_user_datas`, link `admission_documents` into student dossier, and if `seat_token_adjustable_in_fees == 1` & paid `seat_token_fee` exists, record an advance/fee adjustment credit on Term-1 compulsory fees. Trigger Transport/Hostel request if opted in.
7. **Finalize & Notify:** Set `status = 'enrolled'`, `enrolled_student_id = $student->id`, increment `admission_seat_quotas.enrolled_count`, write `admission_status_logs`, and dispatch Welcome Email / WhatsApp / FCM notification **after** transaction commit (`DB::afterCommit`).

---

## 6. DPDP Act 2023 Compliance & Edge-Case Protections

- **Minor Data Consent:** Mandatory explicit guardian consent checkbox recorded with IP + UTC timestamp (`dpdp_consent_at`) before saving child Aadhaar/APAAR/medical records.
- **PII Masking & Encryption:** `aadhaar_encrypted` & `apaar_id_encrypted` encrypted via Laravel `Crypt` (AES-256-GCM); UI displays only `XXXX-XXXX-1234` (`aadhaar_last4`); full view logged in audit trail.
- **Private Storage Only:** Admission documents never live under `public/storage`. Streamed via authorized controller route verifying role or signed short-lived applicant token.
- **Zero-Seat Last-Spot Race:** Concurrent payment or conversion on the last remaining seat is serialized via `SELECT ... FOR UPDATE`; if a paid applicant loses the last seat before payment finishes, auto-place into `waitlisted` rank #1 and queue full refund or offer transfer.
