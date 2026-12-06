<?php

namespace Tests\Feature\Quality;

use App\Models\ClassSection;
use App\Models\Mediums;
use App\Models\Package;
use App\Models\School;
use App\Models\SessionYear;
use App\Models\Staff;
use App\Models\Students;
use App\Models\Subject;
use App\Models\User;
use App\Services\ControlPlane\LicenseManagerService;
use App\Services\FeaturesService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase05FunctionalModulesTest extends TestCase
{
    private function connectSchoolA(): School
    {
        $dbA = (string) env('TEST_TENANT_DATABASE', 'zolo_test_school_a');
        $school = School::on('mysql')->where('database_name', $dbA)->firstOrFail();
        Config::set('database.connections.school.database', $school->database_name);
        DB::purge('school');
        DB::connection('school')->reconnect();
        DB::setDefaultConnection('school');
        return $school;
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection('mysql');
        parent::tearDown();
    }

    public function test_zq_05_01_saas_admin_packages_and_license_features_active(): void
    {
        $this->assertGreaterThan(0, School::on('mysql')->where('installed', 1)->count());
        $this->assertGreaterThan(0, Package::on('mysql')->where('status', 1)->count());

        $service = app(LicenseManagerService::class);
        $service->seedDefaultsIfEmpty();
        $this->assertTrue(FeaturesService::hasFeature('Student Management'));
    }

    public function test_zq_05_03_academics_rbac_roles_and_staff_management(): void
    {
        $school = $this->connectSchoolA();

        $this->assertGreaterThan(0, Mediums::where('school_id', $school->id)->count());
        $this->assertGreaterThan(0, SessionYear::where('school_id', $school->id)->count());
        $this->assertGreaterThan(0, ClassSection::where('school_id', $school->id)->count());
        $this->assertGreaterThanOrEqual(3, Subject::where('school_id', $school->id)->count());
        $this->assertGreaterThanOrEqual(3, Staff::count());
        $this->assertGreaterThanOrEqual(1, Students::where('school_id', $school->id)->count());

        foreach (['School Admin', 'Teacher', 'Student', 'Guardian', 'Driver', 'Helper'] as $roleName) {
            $this->assertTrue(
                Role::on('school')->where('name', $roleName)->where('school_id', $school->id)->exists(),
                "Missing tenant role {$roleName}"
            );
        }
    }

    public function test_zq_05_04_05_06_core_module_web_routes_registered(): void
    {
        $namedRoutes = [
            'dashboard',
            'mediums.index',
            'section.index',
            'subjects.index',
            'class.index',
            'class-section.index',
            'timetable.index',
            'timetable.teacher-matrix',
            'attendance.index',
            'staff-attendance.index',
            'exams.index',
            'exams.timetable',
            'online-exam.index',
            'assignment.index',
            'diary.index',
            'fees.index',
            'fees.paid.index',
            'expense.index',
            'payroll.index',
            'leave.index',
            'announcement.index',
            'notifications.index',
            'vehicles.index',
            'routes.index',
            'gallery.index',
            'sliders.index',
            'holiday.index',
            'developer.index',
            'license-portal.index',
        ];

        foreach ($namedRoutes as $routeName) {
            $this->assertTrue(Route::has($routeName), "Missing named route: {$routeName}");
        }
    }

    public function test_zq_05_07_addons_library_refresh_executes_cleanly(): void
    {
        $exit = Artisan::call('library:refresh');
        $this->assertSame(0, $exit);
    }

    public function test_zq_05_08_cms_and_public_pages_render_without_500(): void
    {
        foreach (['/login', '/school/about-us', '/school/privacy-policy', '/school/terms-conditions'] as $uri) {
            $resp = $this->get($uri);
            $this->assertLessThan(500, $resp->getStatusCode(), "Unexpected 5xx on {$uri}");
        }
    }
}
