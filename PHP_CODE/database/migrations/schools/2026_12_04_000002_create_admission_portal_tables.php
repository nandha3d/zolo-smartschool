<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admission_cycles')) {
            Schema::create('admission_cycles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('session_year_id');
                $table->string('name', 150);
                $table->string('code', 40);
                $table->timestamp('opens_at');
                $table->timestamp('closes_at');
                $table->date('age_reference_date');
                $table->unsignedBigInteger('application_fee_paise')->default(0);
                $table->unsignedBigInteger('seat_token_fee_paise')->default(0);
                $table->boolean('seat_token_adjustable_in_fees')->default(true);
                $table->unsignedSmallInteger('offer_validity_hours')->default(120);
                $table->boolean('requires_entrance_test')->default(false);
                $table->json('age_rules_json')->nullable();
                $table->json('document_checklist_json');
                $table->enum('status', ['draft', 'open', 'paused', 'closed', 'archived'])->default('draft');
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['school_id', 'code'], 'uq_ac_school_code');
            });
        }

        if (!Schema::hasTable('admission_seat_quotas')) {
            Schema::create('admission_seat_quotas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->foreignId('admission_cycle_id')->constrained('admission_cycles')->cascadeOnDelete();
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('stream_id')->nullable();
                $table->unsignedInteger('total_seats');
                $table->unsignedInteger('general_seats');
                $table->unsignedInteger('rte_seats')->default(0);
                $table->unsignedInteger('sibling_seats')->default(0);
                $table->unsignedInteger('staff_ward_seats')->default(0);
                $table->unsignedInteger('management_seats')->default(0);
                $table->unsignedInteger('offered_count')->default(0);
                $table->unsignedInteger('enrolled_count')->default(0);
                $table->unsignedSmallInteger('min_age_months')->nullable();
                $table->unsignedSmallInteger('max_age_months')->nullable();
                $table->unsignedBigInteger('application_fee_override_paise')->nullable();
                $table->timestamps();
                $table->unique(['admission_cycle_id', 'class_id', 'stream_id'], 'uq_asq_cycle_class_stream');
            });
        }

        if (!Schema::hasTable('admission_leads')) {
            Schema::create('admission_leads', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('admission_cycle_id')->nullable();
                $table->string('lead_no', 32)->unique();
                $table->string('child_name', 150);
                $table->date('child_dob')->nullable();
                $table->unsignedBigInteger('target_class_id')->nullable();
                $table->string('parent_name', 150);
                $table->string('parent_mobile', 20);
                $table->string('parent_email', 191)->nullable();
                $table->enum('source', ['website', 'walk_in', 'phone', 'referral', 'camp', 'ad_campaign'])->default('website');
                $table->unsignedBigInteger('assigned_staff_id')->nullable();
                $table->enum('stage', ['new', 'contacted', 'campus_visit_scheduled', 'visited', 'applied', 'lost'])->default('new');
                $table->timestamp('next_followup_at')->nullable();
                $table->timestamp('campus_visit_at')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('converted_application_id')->nullable();
                $table->timestamps();
                $table->index(['school_id', 'stage', 'next_followup_at'], 'idx_al_school_stage');
            });
        }

        if (!Schema::hasTable('admission_applications')) {
            Schema::create('admission_applications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->foreignId('admission_cycle_id')->constrained('admission_cycles');
                $table->unsignedBigInteger('quota_id')->nullable();
                $table->string('application_no', 40)->unique();
                $table->unsignedBigInteger('class_id');
                $table->unsignedBigInteger('stream_id')->nullable();
                $table->unsignedBigInteger('preferred_medium_id')->nullable();
                $table->enum('quota_category', ['general', 'rte_25', 'sibling', 'staff_ward', 'alumni', 'management', 'ews'])->default('general');
                $table->enum('status', [
                    'draft', 'submitted', 'fee_paid', 'docs_pending', 'docs_verified',
                    'test_scheduled', 'interviewed', 'shortlisted', 'waitlisted',
                    'offered', 'seat_accepted', 'enrolled', 'rejected', 'withdrawn',
                ])->default('draft');
                $table->string('first_name', 100);
                $table->string('middle_name', 100)->nullable();
                $table->string('last_name', 100);
                $table->enum('gender', ['male', 'female', 'other']);
                $table->date('dob');
                $table->string('blood_group', 10)->nullable();
                $table->string('nationality', 60)->default('Indian');
                $table->string('religion', 60)->nullable();
                $table->enum('caste_category', ['General', 'OBC', 'SC', 'ST', 'EWS', 'Other'])->nullable();
                $table->string('mother_tongue', 60)->nullable();
                $table->text('aadhaar_encrypted')->nullable();
                $table->char('aadhaar_last4', 4)->nullable();
                $table->text('apaar_id_encrypted')->nullable();
                $table->string('pen_number', 32)->nullable();
                $table->boolean('is_cwsn')->default(false);
                $table->text('medical_notes')->nullable();
                $table->string('previous_school_name', 200)->nullable();
                $table->string('previous_school_udise', 32)->nullable();
                $table->enum('previous_board', ['CBSE', 'ICSE', 'State', 'IB', 'IGCSE', 'PrePrimary', 'None'])->nullable();
                $table->string('last_class_passed', 60)->nullable();
                $table->decimal('previous_percentage', 5, 2)->nullable();
                $table->string('tc_number', 64)->nullable();
                $table->date('tc_date')->nullable();
                $table->text('current_address');
                $table->text('permanent_address')->nullable();
                $table->string('city', 80);
                $table->string('state', 80);
                $table->string('pincode', 10);
                $table->boolean('transport_opted')->default(false);
                $table->boolean('hostel_opted')->default(false);
                $table->unsignedBigInteger('sibling_student_id')->nullable();
                $table->json('extra_fields_json')->nullable();
                $table->decimal('merit_score', 8, 2)->nullable();
                $table->unsignedInteger('waitlist_rank')->nullable();
                $table->timestamp('offered_at')->nullable();
                $table->timestamp('offer_expires_at')->nullable();
                $table->string('rejection_reason', 500)->nullable();
                $table->unsignedBigInteger('enrolled_student_id')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('dpdp_consent_at')->nullable();
                $table->string('dpdp_consent_ip', 45)->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['admission_cycle_id', 'class_id', 'status'], 'idx_aa_cycle_status');
                $table->index(['school_id', 'application_no'], 'idx_aa_app_no');
            });
        }

        if (!Schema::hasTable('admission_guardians')) {
            Schema::create('admission_guardians', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('admission_applications')->cascadeOnDelete();
                $table->enum('relation', ['father', 'mother', 'legal_guardian', 'emergency_contact']);
                $table->string('full_name', 150);
                $table->string('mobile', 20);
                $table->string('email', 191)->nullable();
                $table->string('qualification', 100)->nullable();
                $table->string('occupation', 100)->nullable();
                $table->string('organization', 150)->nullable();
                $table->unsignedBigInteger('annual_income_inr')->nullable();
                $table->boolean('is_primary_portal_guardian')->default(false);
                $table->unsignedBigInteger('existing_guardian_user_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('admission_documents')) {
            Schema::create('admission_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('admission_applications')->cascadeOnDelete();
                $table->enum('doc_type', [
                    'birth_certificate', 'transfer_certificate', 'previous_marksheet',
                    'student_photo', 'parent_photo', 'aadhaar_card', 'apaar_card',
                    'address_proof', 'caste_certificate', 'ews_rte_certificate', 'medical_fitness', 'other',
                ]);
                $table->string('file_path', 255);
                $table->string('original_filename', 255);
                $table->string('mime_type', 80);
                $table->unsignedBigInteger('file_size_bytes');
                $table->enum('status', ['uploaded', 'verified', 'reupload_requested', 'rejected'])->default('uploaded');
                $table->unsignedBigInteger('verifier_user_id')->nullable();
                $table->string('verifier_note', 500)->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('admission_assessments')) {
            Schema::create('admission_assessments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('admission_applications')->cascadeOnDelete();
                $table->enum('assessment_type', ['written_test', 'interaction', 'document_interview']);
                $table->timestamp('scheduled_at');
                $table->string('venue_room', 120)->nullable();
                $table->json('panel_staff_ids_json')->nullable();
                $table->enum('attendance', ['scheduled', 'present', 'absent', 'rescheduled'])->default('scheduled');
                $table->decimal('max_marks', 6, 2)->nullable();
                $table->decimal('obtained_marks', 6, 2)->nullable();
                $table->json('rubric_scores_json')->nullable();
                $table->enum('recommendation', ['pending', 'strongly_recommend', 'recommend', 'hold', 'not_recommend'])->default('pending');
                $table->text('remarks')->nullable();
                $table->unsignedBigInteger('evaluated_by')->nullable();
                $table->timestamp('evaluated_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('admission_payments')) {
            Schema::create('admission_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->foreignId('application_id')->constrained('admission_applications')->cascadeOnDelete();
                $table->enum('fee_kind', ['application_fee', 'seat_token_fee']);
                $table->unsignedBigInteger('amount_paise');
                $table->char('currency', 3)->default('INR');
                $table->enum('payment_mode', ['razorpay', 'cash', 'upi_desk', 'cheque_dd']);
                $table->string('razorpay_order_id', 64)->nullable();
                $table->string('razorpay_payment_id', 64)->nullable()->unique();
                $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
                $table->string('receipt_no', 40)->nullable()->unique();
                $table->unsignedBigInteger('adjusted_to_fee_paid_id')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('admission_status_logs')) {
            Schema::create('admission_status_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('admission_applications')->cascadeOnDelete();
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->enum('actor_type', ['applicant', 'staff', 'system_cron', 'webhook']);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('note', 500)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (Schema::hasTable('class_sections') && !Schema::hasColumn('class_sections', 'seat_capacity')) {
            Schema::table('class_sections', function (Blueprint $table) {
                $table->unsignedInteger('seat_capacity')->nullable()->after('section_id');
            });
        }

        if (!Schema::hasTable('student_guardians')) {
            Schema::create('student_guardians', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('guardian_user_id');
                $table->enum('relation', ['father', 'mother', 'legal_guardian', 'emergency_contact']);
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
                $table->unique(['student_id', 'guardian_user_id'], 'uq_sg_student_user');
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'student_guardians', 'admission_status_logs', 'admission_payments',
            'admission_assessments', 'admission_documents', 'admission_guardians',
            'admission_applications', 'admission_leads', 'admission_seat_quotas', 'admission_cycles',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
