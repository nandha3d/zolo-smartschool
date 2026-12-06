<?php

namespace App\Services\ControlPlane;

use App\Models\ControlPlane\PlatformLicense;
use App\Models\ControlPlane\PlatformModule;
use App\Models\ControlPlane\TenantFeatureOverride;
use App\Models\Feature;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LicenseManagerService
{
    public const DEFAULT_MODULES = [
        ['student_management', 'Student Management', 'Core Academic', 'Student profiles, admissions, promotions & roll numbers', false, 1],
        ['academics_management', 'Academics Management', 'Core Academic', 'Mediums, classes, sections, subjects, semesters & streams', false, 2],
        ['teacher_management', 'Teacher Management', 'Core Academic', 'Teacher directory, subject allocation & bulk upload', false, 3],
        ['timetable_management', 'Timetable Management', 'Core Academic', 'Timetable V2 bell schedules, solver & teacher matrix', false, 4],
        ['attendance_management', 'Attendance Management', 'Core Academic', 'Daily & period-wise student attendance tracking', false, 5],
        ['exam_management', 'Exam Management', 'Core Academic', 'Offline exams, online exams, grading & report cards', false, 6],
        ['lesson_management', 'Lesson Management', 'Core Academic', 'Lesson plans & topic progress tracking', false, 7],
        ['assignment_management', 'Assignment Management', 'Core Academic', 'Homework assignments & submissions', false, 8],
        ['session_year_management', 'Session Year Management', 'Operations & HR', 'Academic session years & tracking', false, 9],
        ['holiday_management', 'Holiday Management', 'Operations & HR', 'School holiday calendar', false, 10],
        ['announcement_management', 'Announcement Management', 'Operations & HR', 'Circulars, noticeboard & push announcements', false, 11],
        ['staff_management', 'Staff Management', 'Operations & HR', 'Staff directory, RBAC roles & payroll', false, 12],
        ['staff_attendance_management', 'Staff Attendance Management', 'Operations & HR', 'Admin/teacher attendance, proxy cover & Geo-Fence check-in', false, 13],
        ['staff_leave_management', 'Staff Leave Management', 'Operations & HR', 'Leave policies, requests & approvals', false, 14],
        ['expense_management', 'Expense Management', 'Finance & Transport', 'School expenses & category ledger', false, 15],
        ['fees_management', 'Fees Management', 'Finance & Transport', 'Fee types, installments, receipts & Razorpay collection', false, 16],
        ['transportation_module', 'Transportation Module', 'Finance & Transport', 'Routes, vehicles, stops, pickup/drop attendance', false, 17],
        ['gps_transport_tracking', 'GPS Transport Tracking', 'Premium Addons', 'Live bus GPS map, boarding events, SOS & fleet telemetry', true, 18],
        ['library_management', 'Library Management', 'Premium Addons', 'OPAC catalog, book circulation, fines & e-books', true, 19],
        ['hostel_management', 'Hostel Management', 'Premium Addons', 'Hostels, rooms, roll call, mess & gate pass approvals', true, 20],
        ['canteen_management', 'Canteen Management', 'Premium Addons', 'Canteen menu, pre-orders, student wallet & spend controls', true, 21],
        ['id_card_photo_booth', 'ID Card Photo Booth', 'Premium Addons', 'Instant roster photo capture for student/staff IDs', true, 22],
        ['id_card_certificate', 'ID Card - Certificate Generation', 'Portals & Mobile', 'ID cards, certificates & custom templates', false, 23],
        ['website_management', 'Website Management', 'Portals & Mobile', 'Public school microsite & online admission inquiries', false, 24],
        ['slider_management', 'Slider Management', 'Portals & Mobile', 'App & web banner sliders', false, 25],
        ['school_gallery_management', 'School Gallery Management', 'Portals & Mobile', 'Photo & video event galleries', false, 26],
        ['chat_module', 'Chat Module', 'Portals & Mobile', 'Parent-teacher-staff messaging', false, 27],
        ['admission_portal', 'Admission Portal', 'Portals & Mobile', 'Online admission cycles, quotas, OTP portal & atomic enroll', true, 28],
    ];

    public function seedDefaultsIfEmpty(): void
    {
        if (!Schema::connection('mysql')->hasTable('platform_modules')) {
            return;
        }

        foreach (self::DEFAULT_MODULES as [$key, $name, $category, $desc, $isAddon, $order]) {
            PlatformModule::updateOrCreate(
                ['module_key' => $key],
                [
                    'feature_name' => $name,
                    'category' => $category,
                    'description' => $desc,
                    'is_addon' => $isAddon,
                    'sort_order' => $order,
                ]
            );

            if (Schema::connection('mysql')->hasTable('features')) {
                DB::connection('mysql')->table('features')->updateOrInsert(
                    ['name' => $name],
                    ['is_default' => $isAddon ? 0 : 1, 'status' => 1, 'updated_at' => now(), 'created_at' => now()]
                );
            }
        }

        if (Schema::connection('mysql')->hasTable('platform_licenses') && PlatformLicense::count() === 0) {
            PlatformLicense::create([
                'license_key' => 'ZOLO-MASTER-2026-ENT',
                'holder_name' => 'Zolo SmartSchool Master Platform',
                'school_id' => null,
                'tier' => 'enterprise',
                'status' => 'active',
                'max_schools' => 999,
                'max_students' => 100000,
                'max_staff' => 10000,
                'enabled_modules_json' => array_column(self::DEFAULT_MODULES, 1),
                'issued_at' => now(),
                'expires_at' => now()->addYears(5),
                'notes' => 'Auto-provisioned Master Enterprise License',
            ]);
        }
    }

    public function resolveFeatureNames(?int $schoolId = null): ?array
    {
        if (!Schema::connection('mysql')->hasTable('platform_modules') || !Schema::connection('mysql')->hasTable('platform_licenses')) {
            return null;
        }

        $cacheKey = 'license_manager:features:' . ($schoolId ?? 'global');
        return Cache::remember($cacheKey, 120, function () use ($schoolId) {
            $globallyEnabled = PlatformModule::where('is_globally_enabled', true)
                ->pluck('feature_name')
                ->all();

            if (empty($globallyEnabled)) {
                return [];
            }

            // Look for school-specific license first, then global master license
            $license = null;
            if ($schoolId !== null) {
                $license = PlatformLicense::where('school_id', $schoolId)->latest('id')->first();
            }
            if (!$license) {
                $license = PlatformLicense::whereNull('school_id')->latest('id')->first();
            }

            if (!$license) {
                return null; // Fall back to legacy FeaturesService
            }

            if (!$license->isCurrentlyValid()) {
                return [];
            }

            $allowedByLicense = array_intersect($globallyEnabled, (array) ($license->enabled_modules_json ?? []));

            // Apply per-tenant feature overrides if any
            if ($schoolId !== null && Schema::connection('mysql')->hasTable('tenant_feature_overrides')) {
                $overrides = TenantFeatureOverride::where('school_id', $schoolId)
                    ->where(function ($q) {
                        $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    })
                    ->get();

                $map = array_fill_keys($allowedByLicense, true);
                foreach ($overrides as $ov) {
                    if ($ov->effect === 'grant' && in_array($ov->feature_name ?? $ov->feature_key, $globallyEnabled, true)) {
                        $map[$ov->feature_key] = true;
                    } elseif ($ov->effect === 'revoke') {
                        unset($map[$ov->feature_key]);
                    }
                }
                $allowedByLicense = array_keys($map);
            }

            return array_values(array_unique($allowedByLicense));
        });
    }

    public function generateLicenseKey(): string
    {
        return 'ZOLO-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));
    }

    public function bustCache(?int $schoolId = null): void
    {
        Cache::forget('license_manager:features:global');
        if ($schoolId !== null) {
            Cache::forget("license_manager:features:{$schoolId}");
            Cache::forget("entitlements:school:{$schoolId}");
        }
        // Also clear all school keys if global changed
        if ($schoolId === null && Schema::connection('mysql')->hasTable('schools')) {
            foreach (DB::connection('mysql')->table('schools')->pluck('id') as $id) {
                Cache::forget("license_manager:features:{$id}");
                Cache::forget("entitlements:school:{$id}");
            }
        }
    }
}
