<?php

namespace Tests\Feature;

use App\Models\ClassSection;
use App\Models\ClassSubject;
use App\Models\School;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Models\Timetable;
use App\Models\User;
use App\Services\Timetable\TimetablePlanningService;
use App\Services\Timetable\TimetableRepairService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase7TimetableSmartRepairTest extends TestCase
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

    public function test_suggest_replacement_teachers_prioritizes_free_same_subject_teacher(): void
    {
        $school = $this->connectDemoSchool();
        DB::connection('school')->beginTransaction();

        try {
            $teachers = User::role('Teacher')
                ->where('school_id', $school->id)
                ->where('status', 1)
                ->take(3)
                ->get();

            $this->assertGreaterThanOrEqual(2, $teachers->count(), 'Demo school must have at least 2 active teachers.');

            $busyTeacher = $teachers[0];
            $freeSameSubjectTeacher = $teachers[1];
            $subject = Subject::where('school_id', $school->id)->firstOrFail();
            $classSections = ClassSection::where('school_id', $school->id)->take(2)->get();
            $this->assertGreaterThanOrEqual(2, $classSections->count(), 'Demo school must have at least 2 class sections.');

            // Clear Monday 07:00-07:45 test window to isolate this test from seeded data
            Timetable::where('school_id', $school->id)
                ->where('day', 'Monday')
                ->where('start_time', '07:00:00')
                ->delete();

            $cs0Subject = ClassSubject::firstOrCreate([
                'class_id' => $classSections[0]->class_id,
                'subject_id' => $subject->id,
            ], [
                'type' => 'Compulsory',
                'school_id' => $school->id,
            ]);

            $cs1Subject = ClassSubject::firstOrCreate([
                'class_id' => $classSections[1]->class_id,
                'subject_id' => $subject->id,
            ], [
                'type' => 'Compulsory',
                'school_id' => $school->id,
            ]);

            $stBusy = SubjectTeacher::firstOrCreate([
                'class_section_id' => $classSections[0]->id,
                'subject_id' => $subject->id,
                'teacher_id' => $busyTeacher->id,
            ], [
                'class_subject_id' => $cs0Subject->id,
                'school_id' => $school->id,
            ]);

            SubjectTeacher::firstOrCreate([
                'class_section_id' => $classSections[1]->id,
                'subject_id' => $subject->id,
                'teacher_id' => $freeSameSubjectTeacher->id,
            ], [
                'class_subject_id' => $cs1Subject->id,
                'school_id' => $school->id,
            ]);

            Timetable::create([
                'class_section_id' => $classSections[0]->id,
                'subject_teacher_id' => $stBusy->id,
                'subject_id' => $subject->id,
                'start_time' => '07:00:00',
                'end_time' => '07:45:00',
                'day' => 'Monday',
                'type' => 'Lecture',
                'school_id' => $school->id,
            ]);

            /** @var TimetableRepairService $repairService */
            $repairService = app(TimetableRepairService::class);
            $suggestions = $repairService->suggestReplacementTeachers(
                $school->id,
                'Monday',
                '07:00:00',
                '07:45:00',
                $subject->id,
                $busyTeacher->id
            );

            $this->assertNotEmpty($suggestions);
            $suggestedIds = array_column($suggestions, 'teacher_id');
            $this->assertNotContains($busyTeacher->id, $suggestedIds);
            $this->assertContains($freeSameSubjectTeacher->id, $suggestedIds);
            $this->assertSame($freeSameSubjectTeacher->id, $suggestions[0]['teacher_id']);
            $this->assertTrue($suggestions[0]['teaches_same_subject']);
        } finally {
            DB::connection('school')->rollBack();
        }
    }

    public function test_repair_resolves_full_grid_conflict_via_tier2_pairwise_swap(): void
    {
        $school = $this->connectDemoSchool();
        DB::connection('school')->beginTransaction();

        try {
            $teachers = User::role('Teacher')
                ->where('school_id', $school->id)
                ->where('status', 1)
                ->take(2)
                ->get();

            $this->assertGreaterThanOrEqual(2, $teachers->count());
            $teacherA = $teachers[0];
            $teacherB = $teachers[1];

            $subjects = Subject::where('school_id', $school->id)->take(2)->get();
            $this->assertGreaterThanOrEqual(2, $subjects->count());

            $classSections = ClassSection::where('school_id', $school->id)->take(2)->get();
            $this->assertGreaterThanOrEqual(2, $classSections->count());

            $cs1 = $classSections[0];
            $cs2 = $classSections[1];

            // Wipe timetables in this school inside the rolled-back transaction to build a clean 2-slot full grid for cs1
            Timetable::where('school_id', $school->id)->delete();

            $classSubject1 = ClassSubject::firstOrCreate([
                'class_id' => $cs1->class_id,
                'subject_id' => $subjects[0]->id,
            ], ['type' => 'Compulsory', 'school_id' => $school->id]);

            $classSubject2 = ClassSubject::firstOrCreate([
                'class_id' => $cs1->class_id,
                'subject_id' => $subjects[1]->id,
            ], ['type' => 'Compulsory', 'school_id' => $school->id]);

            $classSubjectCs2 = ClassSubject::firstOrCreate([
                'class_id' => $cs2->class_id,
                'subject_id' => $subjects[0]->id,
            ], ['type' => 'Compulsory', 'school_id' => $school->id]);

            $st1A = SubjectTeacher::firstOrCreate([
                'class_section_id' => $cs1->id,
                'subject_id' => $subjects[0]->id,
                'teacher_id' => $teacherA->id,
            ], ['class_subject_id' => $classSubject1->id, 'school_id' => $school->id]);

            $st1B = SubjectTeacher::firstOrCreate([
                'class_section_id' => $cs1->id,
                'subject_id' => $subjects[1]->id,
                'teacher_id' => $teacherB->id,
            ], ['class_subject_id' => $classSubject2->id, 'school_id' => $school->id]);

            $st2A = SubjectTeacher::firstOrCreate([
                'class_section_id' => $cs2->id,
                'subject_id' => $subjects[0]->id,
                'teacher_id' => $teacherA->id,
            ], ['class_subject_id' => $classSubjectCs2->id, 'school_id' => $school->id]);

            // Fill cs1 100% across all school periods & days so Tier 1 (empty slot) has zero room
            $template = app(TimetablePlanningService::class)->getDefaultTemplate($school->id);
            $periods = $template->instructional_periods;
            $days = $template->working_days ?? ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            $this->assertGreaterThanOrEqual(2, $periods->count(), 'Demo school must have at least 2 teaching periods.');

            $firstPeriod = $periods->first();
            $firstDay = $days[0];

            foreach ($days as $day) {
                foreach ($periods as $period) {
                    $isTargetSlot = ($day === $firstDay && $period->id === $firstPeriod->id);
                    Timetable::create([
                        'class_section_id' => $cs1->id,
                        'subject_teacher_id' => $isTargetSlot ? $st1A->id : $st1B->id,
                        'subject_id' => $isTargetSlot ? $subjects[0]->id : $subjects[1]->id,
                        'period_id' => $period->id,
                        'start_time' => $period->start_time,
                        'end_time' => $period->end_time,
                        'day' => $day,
                        'type' => 'Lecture',
                        'school_id' => $school->id,
                    ]);
                }
            }

            // cs2 also has Teacher A at firstDay firstPeriod -> conflict!
            Timetable::create([
                'class_section_id' => $cs2->id,
                'subject_teacher_id' => $st2A->id,
                'subject_id' => $subjects[0]->id,
                'period_id' => $firstPeriod->id,
                'start_time' => $firstPeriod->start_time,
                'end_time' => $firstPeriod->end_time,
                'day' => $firstDay,
                'type' => 'Lecture',
                'school_id' => $school->id,
            ]);

            /** @var TimetableRepairService $repairService */
            $repairService = app(TimetableRepairService::class);
            $result = $repairService->repair($school->id, [
                'class_section_id' => $cs1->id,
                'dry_run' => false,
            ]);

            $this->assertTrue($result['success'], $result['message'] ?? '');
            $this->assertSame(0, $result['conflicts_remaining']);
            $this->assertNotEmpty($result['moved']);
            $this->assertSame('swap', $result['moved'][0]['type'] ?? null);
        } finally {
            DB::connection('school')->rollBack();
        }
    }
}
