<?php

namespace App\Console\Commands;

use App\Jobs\SetupSchoolDatabase;
use App\Models\Feature;
use App\Models\Package;
use App\Models\PackageFeature;
use App\Models\PaymentConfiguration;
use App\Models\School;
use App\Models\SystemSetting;
use App\Models\User;
use App\Repositories\SystemSetting\SystemSettingInterface;
use App\Services\CachingService;
use App\Services\ControlPlane\LicenseManagerService;
use App\Services\SchoolDataService;
use App\Services\SubscriptionService;
use App\Services\Timetable\TimetablePlanningService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class ProvisionTestFixtures extends Command
{
    protected $signature = 'quality:provision-test-fixtures';

    protected $description = 'Provision isolated central and tenant test databases with deterministic synthetic fixtures';

    public function handle(): int
    {
        if (!app()->environment('testing')) {
            $this->error('Refusing to run outside testing environment.');
            return self::FAILURE;
        }

        DB::setDefaultConnection('mysql');
        $centralDb = (string) DB::connection('mysql')->getDatabaseName();
        $tenantDbA = (string) config('quality.tenant_a');
        $tenantDbB = (string) config('quality.tenant_b');

        foreach ([$centralDb, $tenantDbA, $tenantDbB] as $dbName) {
            if (!str_starts_with($dbName, 'zolo_test') || !preg_match('/^zolo_test[a-zA-Z0-9_]*$/', $dbName)) {
                $this->error("Refusing unsafe database name: {$dbName}");
                return self::FAILURE;
            }
        }

        if (!str_starts_with($tenantDbA, 'zolo_test_') || !str_starts_with($tenantDbB, 'zolo_test_')) {
            $this->error('Tenant test database names must start with zolo_test_.');
            return self::FAILURE;
        }

        if (count(array_unique(array_map('strtolower', [$centralDb, $tenantDbA, $tenantDbB]))) !== 3) {
            $this->error('Central and tenant test database names must be distinct.');
            return self::FAILURE;
        }

        $this->info("Provisioning central DB [{$centralDb}] and tenant DBs [{$tenantDbA}, {$tenantDbB}]...");

        DB::statement("DROP DATABASE IF EXISTS `{$tenantDbA}`");
        DB::statement("DROP DATABASE IF EXISTS `{$tenantDbB}`");

        Artisan::call('migrate:fresh', ['--database' => 'mysql', '--force' => true], $this->output);
        Artisan::call('db:seed', ['--class' => 'InstallationSeeder', '--force' => true], $this->output);
        Artisan::call('db:seed', ['--class' => 'AddSuperAdminSeeder', '--force' => true], $this->output);

        $superEmail = (string) config('quality.super_admin_email');
        $superPassword = (string) config('quality.super_admin_password');
        $superAdmin = User::on('mysql')->find(1);
        if ($superAdmin) {
            $superAdmin->update([
                'email' => $superEmail,
                'password' => Hash::make($superPassword),
                'must_change_password' => 0,
                'email_verified_at' => now(),
                'status' => 1,
                'two_factor_enabled' => 0,
            ]);
        }

        SystemSetting::where('name', 'like', '%wizard_checkMark')->update(['data' => 1]);
        SystemSetting::updateOrCreate(['name' => 'email_verified'], ['data' => 1, 'type' => 'boolean']);
        app(CachingService::class)->removeSystemCache(config('constants.CACHE.SYSTEM.SETTINGS'));

        app(LicenseManagerService::class)->seedDefaultsIfEmpty();

        PaymentConfiguration::on('mysql')->updateOrCreate(
            ['school_id' => null, 'payment_method' => 'Razorpay'],
            [
                'api_key' => config('quality.razorpay_api_key'),
                'secret_key' => config('quality.razorpay_secret'),
                'webhook_secret_key' => config('quality.razorpay_webhook_secret'),
                'status' => 1,
                'currency_code' => 'INR',
            ]
        );

        $package = $this->ensureTestPackage();

        $this->provisionTenantSchool('Zolo Test School A', 'TESTA001', 'testa', $tenantDbA, 'admin@testa.local', '9000010001', $package);
        $this->provisionTenantSchool('Zolo Test School B', 'TESTB001', 'testb', $tenantDbB, 'admin@testb.local', '9000020001', $package);

        DB::setDefaultConnection('mysql');
        $this->info('Test fixtures provisioned successfully.');

        return self::SUCCESS;
    }

    private function ensureTestPackage(): Package
    {
        $package = Package::firstOrCreate(
            ['name' => 'Test All-Features Plan'],
            [
                'description' => 'Synthetic all-features package for automated testing.',
                'tagline' => 'All features',
                'student_charge' => 0,
                'staff_charge' => 0,
                'charges' => 0,
                'no_of_students' => 5000,
                'no_of_staffs' => 500,
                'days' => 3650,
                'type' => 1,
                'is_trial' => 0,
                'highlight' => 1,
                'rank' => 1,
                'status' => 1,
            ]
        );

        foreach (Feature::pluck('id') as $featureId) {
            PackageFeature::firstOrCreate([
                'package_id' => $package->id,
                'feature_id' => $featureId,
            ]);
        }

        return $package;
    }

    private function provisionTenantSchool(
        string $name,
        string $code,
        string $domain,
        string $dbName,
        string $adminEmail,
        string $adminMobile,
        Package $package
    ): School {
        DB::setDefaultConnection('mysql');

        $admin = User::create([
            'first_name' => 'Admin',
            'last_name' => $code,
            'email' => $adminEmail,
            'mobile' => $adminMobile,
            'gender' => 'male',
            'password' => Hash::make('TestPass!2026'),
            'must_change_password' => 0,
            'status' => 1,
            'email_verified_at' => now(),
            'two_factor_enabled' => 0,
            'image' => 'logo.svg',
        ]);

        $school = School::create([
            'name' => $name,
            'address' => '1 Test Campus Road',
            'support_phone' => $adminMobile,
            'support_email' => 'support@' . $domain . '.local',
            'tagline' => 'Synthetic test tenant',
            'logo' => 'logo.svg',
            'domain' => $domain,
            'code' => $code,
            'type' => 'custom',
            'domain_type' => 'default',
            'installed' => 0,
            'status' => 1,
            'admin_id' => $admin->id,
            'database_name' => $dbName,
        ]);

        $admin->school_id = $school->id;
        $admin->save();

        (new SetupSchoolDatabase($school->id, $package->id, 'TEST'))->handle(
            app(SchoolDataService::class),
            app(SubscriptionService::class),
            app(CachingService::class),
            app(SystemSettingInterface::class)
        );

        $this->seedTenantAcademicData($school, strtolower($code));
        DB::setDefaultConnection('mysql');

        return $school->fresh();
    }

    private function seedTenantAcademicData(School $school, string $slug): void
    {
        Config::set('database.connections.school.database', $school->database_name);
        DB::purge('school');
        DB::connection('school')->reconnect();
        DB::setDefaultConnection('school');

        DB::table('users')
            ->where('id', $school->admin_id)
            ->update(['email_verified_at' => now(), 'must_change_password' => 0]);

        $sessionYearId = DB::table('session_years')->where('school_id', $school->id)->value('id')
            ?? DB::table('session_years')->insertGetId([
                'name' => Carbon::now()->format('Y'),
                'default' => 1,
                'start_date' => Carbon::now()->startOfYear(),
                'end_date' => Carbon::now()->endOfYear(),
                'school_id' => $school->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $mediumId = $this->upsert('mediums', ['name' => 'English', 'school_id' => $school->id]);
        $sectionA = $this->upsert('sections', ['name' => 'A', 'school_id' => $school->id]);
        $sectionB = $this->upsert('sections', ['name' => 'B', 'school_id' => $school->id]);

        $class1 = $this->upsert('classes', ['name' => 'Grade 1', 'medium_id' => $mediumId, 'school_id' => $school->id]);
        $class2 = $this->upsert('classes', ['name' => 'Grade 2', 'medium_id' => $mediumId, 'school_id' => $school->id]);

        $cs1A = $this->upsert('class_sections', ['class_id' => $class1, 'section_id' => $sectionA, 'medium_id' => $mediumId, 'school_id' => $school->id]);
        $cs1B = $this->upsert('class_sections', ['class_id' => $class1, 'section_id' => $sectionB, 'medium_id' => $mediumId, 'school_id' => $school->id]);
        $cs2A = $this->upsert('class_sections', ['class_id' => $class2, 'section_id' => $sectionA, 'medium_id' => $mediumId, 'school_id' => $school->id]);

        $subjectIds = [];
        $classSubjectIds = [];
        foreach ([['Mathematics', 'MATH01', '#22577A'], ['English', 'ENG01', '#59a14f'], ['Science', 'SCI01', '#e15759']] as [$name, $code, $colour]) {
            $subId = $this->upsert('subjects', [
                'name' => $name,
                'code' => $code,
                'bg_color' => $colour,
                'medium_id' => $mediumId,
                'type' => 'Compulsory',
                'school_id' => $school->id,
            ]);
            $subjectIds[] = $subId;
            $classSubjectIds[$subId] = $this->upsert('class_subjects', [
                'class_id' => $class1,
                'subject_id' => $subId,
                'type' => 'Compulsory',
                'school_id' => $school->id,
            ]);
            $this->upsert('class_subjects', [
                'class_id' => $class2,
                'subject_id' => $subId,
                'type' => 'Compulsory',
                'school_id' => $school->id,
            ]);
        }

        $teachers = [];
        for ($i = 1; $i <= 3; $i++) {
            $tId = $this->makeTenantUser($school, 'Teacher', (string) $i, "teacher{$i}@{$slug}.local", "91000{$school->id}000{$i}", 'Teacher');
            if (!DB::table('staffs')->where('user_id', $tId)->exists()) {
                DB::table('staffs')->insert([
                    'user_id' => $tId,
                    'qualification' => 'B.Ed',
                    'salary' => 30000,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $teachers[] = $tId;
        }

        $guardianId = $this->makeTenantUser($school, 'Test', 'Guardian', "guardian@{$slug}.local", "92000{$school->id}0001", 'Guardian');
        $studentUserId = $this->makeTenantUser($school, 'Test', 'Student', strtoupper($slug) . '001', "93000{$school->id}0001", 'Student');

        if (!DB::table('students')->where('user_id', $studentUserId)->exists()) {
            $studentId = DB::table('students')->insertGetId([
                'user_id' => $studentUserId,
                'class_section_id' => $cs1A,
                'admission_no' => strtoupper($slug) . '001',
                'roll_number' => 1,
                'admission_date' => Carbon::now()->toDateString(),
                'school_id' => $school->id,
                'guardian_id' => $guardianId,
                'session_year_id' => $sessionYearId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (DB::getSchemaBuilder()->hasTable('student_guardians')) {
                DB::table('student_guardians')->insert([
                    'student_id' => $studentId,
                    'guardian_user_id' => $guardianId,
                    'relation' => 'father',
                    'is_primary' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $subjectTeacherIds = [];
        foreach ($subjectIds as $idx => $subId) {
            $teacherId = $teachers[$idx % count($teachers)];
            $subjectTeacherIds[] = $this->upsert('subject_teachers', [
                'class_section_id' => $cs1A,
                'subject_id' => $subId,
                'class_subject_id' => $classSubjectIds[$subId],
                'teacher_id' => $teacherId,
                'school_id' => $school->id,
            ]);
        }

        $template = app(TimetablePlanningService::class)->getDefaultTemplate($school->id);
        $periods = $template->instructional_periods()->take(2)->get();
        if ($periods->count() >= 1 && !empty($subjectTeacherIds)) {
            $p1 = $periods[0];
            $this->upsert('timetables', [
                'class_section_id' => $cs1A,
                'subject_teacher_id' => $subjectTeacherIds[0],
                'subject_id' => $subjectIds[0],
                'period_id' => $p1->id,
                'start_time' => $p1->start_time,
                'end_time' => $p1->end_time,
                'day' => 'Tuesday',
                'type' => 'Lecture',
                'school_id' => $school->id,
            ]);
        }
    }

    private function upsert(string $table, array $attributes): int
    {
        $existing = DB::table($table)->where($attributes)->value('id');
        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::table($table)->insertGetId(
            $attributes + ['created_at' => now(), 'updated_at' => now()]
        );
    }

    private function makeTenantUser(School $school, string $first, string $last, string $email, string $mobile, string $roleName): int
    {
        $id = DB::table('users')->where('email', $email)->value('id');
        if (!$id) {
            $id = DB::table('users')->insertGetId([
                'first_name' => $first,
                'last_name' => $last,
                'email' => $email,
                'mobile' => $mobile,
                'gender' => 'male',
                'dob' => '2015-01-01',
                'password' => Hash::make('TestPass!2026'),
                'must_change_password' => 0,
                'school_id' => $school->id,
                'status' => 1,
                'image' => 'logo.svg',
                'email_verified_at' => now(),
                'two_factor_enabled' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $role = Role::on('school')->where('name', $roleName)->where('school_id', $school->id)->first()
            ?? Role::on('school')->where('name', $roleName)->first();

        if ($role && !DB::table('model_has_roles')->where(['role_id' => $role->id, 'model_id' => $id])->exists()) {
            DB::table('model_has_roles')->insert([
                'role_id' => $role->id,
                'model_type' => User::class,
                'model_id' => $id,
            ]);
        }

        return (int) $id;
    }
}
