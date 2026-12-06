<?php

namespace App\Services\Admission;

use App\Models\Admission\AdmissionApplication;
use App\Models\Admission\AdmissionSeatQuota;
use App\Models\Admission\AdmissionStatusLog;
use App\Models\ClassSection;
use App\Models\ExtraStudentData;
use App\Models\SessionYear;
use App\Models\SessionYearsTracking;
use App\Models\Students;
use App\Models\User;
use App\Services\PasswordService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdmissionEnrollmentService
{
    public function convert(AdmissionApplication $application, int $classSectionId, ?int $actorId = null): Students
    {
        return DB::connection('school')->transaction(function () use ($application, $classSectionId, $actorId) {
            $app = AdmissionApplication::with(['cycle', 'guardians'])
                ->where('id', $application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($app->enrolled_student_id) {
                return Students::findOrFail($app->enrolled_student_id);
            }

            if (!in_array($app->status, ['seat_accepted', 'offered', 'shortlisted'], true)) {
                throw new \RuntimeException("Application {$app->application_no} in status '{$app->status}' is not eligible for enrollment.");
            }

            $section = ClassSection::where('id', $classSectionId)->lockForUpdate()->firstOrFail();
            if ($section->seat_capacity !== null) {
                $currentEnrolledInSection = Students::where('class_section_id', $section->id)->count();
                if ($currentEnrolledInSection >= $section->seat_capacity) {
                    throw new \RuntimeException('Selected class section has reached its seat capacity.');
                }
            }

            $quota = null;
            if ($app->quota_id) {
                $quota = AdmissionSeatQuota::where('id', $app->quota_id)->lockForUpdate()->first();
                if ($quota && $quota->enrolled_count >= $quota->total_seats) {
                    throw new \RuntimeException('Admission quota seat limit reached for this class.');
                }
            }

            $sessionYear = SessionYear::findOrFail($app->cycle->session_year_id);

            // Resolve or create primary Guardian user
            $primaryGuardianUserId = null;
            $guardianUsers = [];
            $sortedGuardians = $app->guardians->sortByDesc('is_primary_portal_guardian');

            foreach ($sortedGuardians as $ag) {
                $guardianUser = null;
                if ($ag->existing_guardian_user_id) {
                    $guardianUser = User::find($ag->existing_guardian_user_id);
                } elseif (!empty($ag->email)) {
                    $guardianUser = User::where('email', $ag->email)->first();
                }

                if (!$guardianUser) {
                    $nameParts = preg_split('/\s+/', trim($ag->full_name), 2);
                    $guardianUser = User::create([
                        'first_name' => $nameParts[0] ?: 'Guardian',
                        'last_name' => $nameParts[1] ?? '',
                        'email' => $ag->email ?: ('guardian_' . uniqid() . '@school.local'),
                        'mobile' => $ag->mobile,
                        'password' => Hash::make(PasswordService::generate()),
                        'status' => 1,
                        'school_id' => $app->school_id,
                        'must_change_password' => 1,
                    ]);
                    $guardianUser->assignRole('Guardian');
                }

                if ($primaryGuardianUserId === null) {
                    $primaryGuardianUserId = $guardianUser->id;
                }
                $guardianUsers[] = ['user_id' => $guardianUser->id, 'relation' => $ag->relation, 'is_primary' => $ag->is_primary_portal_guardian];
            }

            // Concurrency-safe admission number & roll number
            $studentSeq = Students::where('school_id', $app->school_id)->lockForUpdate()->count() + 1;
            $admissionNo = $sessionYear->name . '-' . $app->school_id . '-' . str_pad((string) $studentSeq, 5, '0', STR_PAD_LEFT);
            $nextRoll = (int) (Students::where('class_section_id', $section->id)->max('roll_number') ?? 0) + 1;

            // Create active Student User (status = 1, deleted_at = null)
            $studentUser = User::create([
                'first_name' => $app->first_name,
                'last_name' => $app->last_name,
                'email' => $admissionNo,
                'gender' => $app->gender,
                'dob' => $app->dob->format('Y-m-d'),
                'current_address' => $app->current_address,
                'permanent_address' => $app->permanent_address ?? $app->current_address,
                'password' => Hash::make(PasswordService::generate()),
                'status' => 1,
                'school_id' => $app->school_id,
                'must_change_password' => 1,
            ]);
            $studentUser->assignRole('Student');

            $student = Students::create([
                'user_id' => $studentUser->id,
                'class_id' => $app->class_id,
                'class_section_id' => $section->id,
                'admission_no' => $admissionNo,
                'roll_number' => $nextRoll,
                'admission_date' => now()->toDateString(),
                'guardian_id' => $primaryGuardianUserId,
                'school_id' => $app->school_id,
                'session_year_id' => $sessionYear->id,
                'application_type' => 'online',
                'application_status' => 1,
                'join_session_year_id' => $sessionYear->id,
            ]);

            foreach ($guardianUsers as $gLink) {
                DB::connection('school')->table('student_guardians')->updateOrInsert(
                    ['student_id' => $student->id, 'guardian_user_id' => $gLink['user_id']],
                    ['relation' => $gLink['relation'], 'is_primary' => (bool) $gLink['is_primary'], 'updated_at' => now(), 'created_at' => now()]
                );
            }

            if (is_array($app->extra_fields_json)) {
                foreach ($app->extra_fields_json as $fieldId => $value) {
                    ExtraStudentData::create([
                        'user_id' => $studentUser->id,
                        'form_field_id' => (int) $fieldId,
                        'data' => is_scalar($value) ? (string) $value : json_encode($value),
                        'school_id' => $app->school_id,
                    ]);
                }
            }

            SessionYearsTracking::create([
                'session_year_id' => $sessionYear->id,
                'modal_type' => Students::class,
                'modal_id' => $student->id,
                'user_id' => $actorId ?? $studentUser->id,
                'school_id' => $app->school_id,
            ]);

            $prevStatus = $app->status;
            $app->update([
                'status' => 'enrolled',
                'enrolled_student_id' => $student->id,
            ]);

            if ($quota) {
                $quota->increment('enrolled_count');
            }

            AdmissionStatusLog::create([
                'application_id' => $app->id,
                'from_status' => $prevStatus,
                'to_status' => 'enrolled',
                'actor_type' => 'staff',
                'actor_id' => $actorId,
                'note' => "Converted atomically to Student #{$student->id} (Admission {$admissionNo}, Roll {$nextRoll}).",
                'created_at' => now(),
            ]);

            return $student;
        });
    }
}
