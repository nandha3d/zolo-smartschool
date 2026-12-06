<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('staff_attendance_zones')) {
            Schema::create('staff_attendance_zones', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->string('name', 120);
                $table->enum('shape', ['circle', 'polygon'])->default('circle');
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->unsignedInteger('radius_meters')->default(120);
                $table->json('polygon_geojson')->nullable();
                $table->unsignedInteger('max_accuracy_meters')->default(65);
                $table->unsignedInteger('soft_buffer_meters')->default(50);
                $table->json('allowed_wifi_bssids_json')->nullable();
                $table->text('qr_secret_encrypted')->nullable();
                $table->unsignedSmallInteger('qr_rotation_seconds')->default(30);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
                $table->index(['school_id', 'is_active'], 'idx_saz_school_active');
            });
        }

        if (!Schema::hasTable('staff_attendance_shifts')) {
            Schema::create('staff_attendance_shifts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->string('name', 100);
                $table->time('start_time');
                $table->time('end_time');
                $table->unsignedSmallInteger('grace_minutes')->default(15);
                $table->unsignedSmallInteger('half_day_threshold_minutes')->default(240);
                $table->unsignedSmallInteger('min_work_minutes')->default(420);
                $table->unsignedSmallInteger('punch_window_before_min')->default(90);
                $table->boolean('require_checkout')->default(true);
                $table->enum('geofence_policy', ['required', 'geofence_or_qr', 'exempt'])->default('geofence_or_qr');
                $table->enum('require_selfie_mode', ['never', 'flagged_only', 'always'])->default('flagged_only');
                $table->boolean('allow_offline_punch')->default(true);
                $table->json('applicable_roles_json')->nullable();
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('staff_registered_devices')) {
            Schema::create('staff_registered_devices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('staff_id');
                $table->char('device_id_hash', 64);
                $table->string('device_model', 120)->nullable();
                $table->string('os_name', 32);
                $table->enum('status', ['active', 'pending_approval', 'revoked'])->default('active');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();
                $table->unique(['staff_id', 'device_id_hash'], 'uq_srd_staff_device');
            });
        }

        if (!Schema::hasTable('staff_attendance_punches')) {
            Schema::create('staff_attendance_punches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('staff_id');
                $table->date('attendance_date');
                $table->enum('punch_type', ['check_in', 'check_out']);
                $table->timestamp('punched_at_server');
                $table->timestamp('punched_at_client');
                $table->unsignedBigInteger('zone_id')->nullable();
                $table->enum('verification_method', ['geofence', 'campus_qr', 'wifi_bssid', 'trip_start', 'admin_manual']);
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->decimal('accuracy_meters', 8, 2)->nullable();
                $table->decimal('distance_meters', 9, 2)->nullable();
                $table->boolean('is_inside_zone')->default(false);
                $table->boolean('is_mock_location')->default(false);
                $table->string('wifi_bssid', 32)->nullable();
                $table->char('device_id_hash', 64)->nullable();
                $table->unsignedTinyInteger('trust_score')->default(100);
                $table->json('trust_flags_json')->nullable();
                $table->string('selfie_path', 255)->nullable();
                $table->boolean('offline_queued')->default(false);
                $table->enum('status', ['approved', 'flagged', 'pending', 'rejected']);
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_note', 255)->nullable();
                $table->char('idempotency_key', 36)->unique();
                $table->timestamps();
                $table->index(['school_id', 'attendance_date', 'status'], 'idx_sap_school_date_status');
                $table->index(['staff_id', 'attendance_date'], 'idx_sap_staff_date');
            });
        }

        if (!Schema::hasTable('staff_attendance_regularizations')) {
            Schema::create('staff_attendance_regularizations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('staff_id');
                $table->date('attendance_date');
                $table->string('requested_code', 4);
                $table->time('requested_check_in')->nullable();
                $table->time('requested_check_out')->nullable();
                $table->enum('reason_category', ['gps_drift', 'field_duty_od', 'forgot_punch', 'device_changed', 'network_outage']);
                $table->string('reason_text', 500);
                $table->string('proof_path', 255)->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_note', 255)->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('staff_attendances')) {
            // Deduplicate any pre-existing duplicate (staff_id, date) rows before adding unique index
            DB::statement('DELETE s1 FROM staff_attendances s1 INNER JOIN staff_attendances s2 ON s1.staff_id = s2.staff_id AND s1.date = s2.date AND s1.id < s2.id');

            Schema::table('staff_attendances', function (Blueprint $table) {
                if (!Schema::hasColumn('staff_attendances', 'shift_id')) {
                    $table->unsignedBigInteger('shift_id')->nullable()->after('staff_id');
                    $table->timestamp('check_in_at')->nullable()->after('date');
                    $table->timestamp('check_out_at')->nullable()->after('check_in_at');
                    $table->unsignedSmallInteger('work_minutes')->nullable()->after('check_out_at');
                    $table->unsignedSmallInteger('late_minutes')->default(0)->after('work_minutes');
                    $table->unsignedSmallInteger('early_leave_minutes')->default(0)->after('late_minutes');
                    $table->enum('source', ['admin', 'geofence', 'campus_qr', 'wifi_bssid', 'trip_auto'])->default('admin')->after('remark');
                    $table->enum('verification_status', ['verified', 'flagged', 'pending', 'overridden'])->default('verified')->after('source');
                    $table->unsignedBigInteger('overridden_by')->nullable()->after('verification_status');
                    $table->timestamp('overridden_at')->nullable()->after('overridden_by');
                    $table->boolean('is_payroll_locked')->default(false)->after('overridden_at');
                }
            });

            $indexes = collect(DB::select("SHOW INDEX FROM staff_attendances WHERE Key_name = 'uq_staff_att_staff_date'"));
            if ($indexes->isEmpty()) {
                Schema::table('staff_attendances', function (Blueprint $table) {
                    $table->unique(['staff_id', 'date'], 'uq_staff_att_staff_date');
                });
            }
        }
    }

    public function down(): void
    {
        foreach ([
            'staff_attendance_regularizations',
            'staff_attendance_punches',
            'staff_registered_devices',
            'staff_attendance_shifts',
            'staff_attendance_zones',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
