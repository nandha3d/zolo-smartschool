<?php

namespace Tests\Feature;

use App\Models\Admission\AdmissionApplication;
use App\Models\Admission\AdmissionCycle;
use App\Models\Admission\AdmissionGuardian;
use App\Models\Admission\AdmissionSeatQuota;
use App\Models\ClassSection;
use App\Models\School;
use App\Models\SessionYear;
use App\Models\Students;
use App\Services\Admission\AdmissionEnrollmentService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase3BAdmissionTest extends TestCase
{
    private function connectDemoSchool(): School
    {
        $tenantDb = env('TEST_TENANT_DATABASE', 'zolo_test_school_a');
        $school = School::on('mysql')
            ->where('database_name', $tenantDb)
            ->where('installed', 1)
            ->first()
            ?? School::on('mysql')->where('installed', 1)->firstOrFail();
        Config::set('database.connections.school.database', $school->database_name);
        DB::purge('school');
        DB::connection('school')->reconnect();
        DB::setDefaultConnection('school');
        return $school;
    }

    public function test_atomic_admission_enrollment_creates_active_student_and_updates_quota(): void
    {
        $school = $this->connectDemoSchool();
        $sessionYear = SessionYear::firstOrFail();
        $classSection = ClassSection::firstOrFail();

        $cycle = AdmissionCycle::create([
            'school_id' => $school->id,
            'session_year_id' => $sessionYear->id,
            'name' => 'Test Cycle ' . uniqid(),
            'code' => 'CYC-' . uniqid(),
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
            'total_seats' => 40,
            'general_seats' => 30,
            'rte_seats' => 10,
        ]);

        $app = AdmissionApplication::create([
            'school_id' => $school->id,
            'admission_cycle_id' => $cycle->id,
            'quota_id' => $quota->id,
            'application_no' => 'ADM-TEST-' . uniqid(),
            'class_id' => $classSection->class_id,
            'status' => 'seat_accepted',
            'first_name' => 'Aarav',
            'last_name' => 'TestChild',
            'gender' => 'male',
            'dob' => '2016-05-10',
            'current_address' => '12 Anna Salai',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'pincode' => '600002',
        ]);

        AdmissionGuardian::create([
            'application_id' => $app->id,
            'relation' => 'father',
            'full_name' => 'Rajesh TestParent',
            'mobile' => '9876543210',
            'email' => 'parent_' . uniqid() . '@example.test',
            'is_primary_portal_guardian' => true,
        ]);

        $service = app(AdmissionEnrollmentService::class);
        $student = $service->convert($app, $classSection->id);

        $this->assertInstanceOf(Students::class, $student);
        $this->assertSame(1, (int) $student->user->status);
        $this->assertNull($student->user->deleted_at);
        $this->assertGreaterThan(0, (int) $student->roll_number);
        $this->assertSame('enrolled', $app->fresh()->status);
        $this->assertSame(1, (int) $quota->fresh()->enrolled_count);

        // Idempotent second call returns same student without double-counting
        $secondCall = $service->convert($app->fresh(), $classSection->id);
        $this->assertSame($student->id, $secondCall->id);
        $this->assertSame(1, (int) $quota->fresh()->enrolled_count);

        // Cleanup test records
        DB::connection('school')->table('student_guardians')->where('student_id', $student->id)->delete();
        $guardianUserId = $student->guardian_id;
        $studentUserId = $student->user_id;
        $student->forceDelete();
        DB::connection('school')->table('users')->whereIn('id', array_filter([$studentUserId, $guardianUserId]))->delete();
        $app->forceDelete();
        $quota->delete();
        $cycle->forceDelete();
        DB::setDefaultConnection('mysql');
    }
}
