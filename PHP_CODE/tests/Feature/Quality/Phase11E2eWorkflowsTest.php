<?php

namespace Tests\Feature\Quality;

use App\Models\Admission\AdmissionApplication;
use App\Models\Admission\AdmissionCycle;
use App\Models\Admission\AdmissionGuardian;
use App\Models\Admission\AdmissionSeatQuota;
use App\Models\ClassSection;
use App\Models\School;
use App\Models\SessionYear;
use App\Models\StaffAttendance\StaffAttendanceZone;
use App\Models\Students;
use App\Services\Admission\AdmissionEnrollmentService;
use App\Services\StaffAttendance\GeofenceEvaluationService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase11E2eWorkflowsTest extends TestCase
{
    protected function tearDown(): void
    {
        DB::setDefaultConnection('mysql');
        parent::tearDown();
    }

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

    public function test_zq_11_02_public_admission_submission_and_enrollment_workflow(): void
    {
        $school = $this->connectSchoolA();
        $sessionYear = SessionYear::firstOrFail();
        $classSection = ClassSection::firstOrFail();

        $cycle = AdmissionCycle::create([
            'school_id' => $school->id,
            'session_year_id' => $sessionYear->id,
            'name' => 'E2E Cycle ' . uniqid(),
            'code' => 'E2E-' . uniqid(),
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addMonth(),
            'age_reference_date' => now()->toDateString(),
            'document_checklist_json' => ['birth_certificate'],
            'status' => 'open',
        ]);

        $quota = AdmissionSeatQuota::create([
            'school_id' => $school->id,
            'admission_cycle_id' => $cycle->id,
            'class_id' => $classSection->class_id,
            'total_seats' => 10,
            'general_seats' => 8,
            'rte_seats' => 2,
        ]);

        // Public API returns the open cycle
        $cyclesResp = $this->getJson('/api/v1/public/admissions/cycles', ['school-code' => $school->code]);
        $cyclesResp->assertStatus(200);
        $this->assertStringContainsString($cycle->name, $cyclesResp->getContent());

        $student = null;
        $app = null;
        try {
            $app = AdmissionApplication::create([
                'school_id' => $school->id,
                'admission_cycle_id' => $cycle->id,
                'quota_id' => $quota->id,
                'application_no' => 'E2E-ADM-' . uniqid(),
                'class_id' => $classSection->class_id,
                'status' => 'seat_accepted',
                'first_name' => 'Meera',
                'last_name' => 'E2EStudent',
                'gender' => 'female',
                'dob' => '2017-03-15',
                'current_address' => '99 Test Street',
                'city' => 'Chennai',
                'state' => 'Tamil Nadu',
                'pincode' => '600001',
            ]);

            AdmissionGuardian::create([
                'application_id' => $app->id,
                'relation' => 'mother',
                'full_name' => 'Lakshmi E2EGuardian',
                'mobile' => '9876500001',
                'email' => 'e2e_parent_' . uniqid() . '@example.test',
                'is_primary_portal_guardian' => true,
            ]);

            $student = app(AdmissionEnrollmentService::class)->convert($app, $classSection->id);
            $this->assertInstanceOf(Students::class, $student);
            $this->assertSame('enrolled', $app->fresh()->status);

            // Public tracking reflects enrolled status when matching dob is provided
            $trackResp = $this->getJson(
                '/api/v1/public/admissions/track?application_no=' . urlencode($app->application_no) . '&dob=2017-03-15',
                ['school-code' => $school->code]
            );
            $trackResp->assertStatus(200)->assertJson(['error' => false]);
        } finally {
            $this->connectSchoolA();
            if ($student) {
                DB::connection('school')->table('student_guardians')->where('student_id', $student->id)->delete();
                $gId = $student->guardian_id;
                $sId = $student->user_id;
                $student->forceDelete();
                DB::connection('school')->table('users')->whereIn('id', array_filter([$sId, $gId]))->delete();
            }
            if ($app) {
                $app->forceDelete();
            }
            $quota->delete();
            $cycle->forceDelete();
        }
    }

    public function test_zq_11_06_staff_geofence_qr_and_boundary_workflow(): void
    {
        $service = app(GeofenceEvaluationService::class);
        $zone = new StaffAttendanceZone([
            'shape' => 'circle',
            'latitude' => 13.0827,
            'longitude' => 80.2707,
            'radius_meters' => 100,
            'max_accuracy_meters' => 65,
            'soft_buffer_meters' => 50,
            'qr_secret_encrypted' => Crypt::encryptString('e2e-qr-secret'),
            'qr_rotation_seconds' => 30,
        ]);
        $zone->id = 77;

        $ts = 1765000000;
        $qr = $service->generateQrToken($zone, $ts);
        $this->assertTrue($service->verifyQrToken($zone, $qr, $ts + 10));
        $this->assertFalse($service->verifyQrToken($zone, $qr, $ts + 180));

        $inside = $service->evaluateZone($zone, 13.08275, 80.27075, 10);
        $this->assertTrue($inside['inside']);
    }
}
