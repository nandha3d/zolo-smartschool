<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Models\Admission\AdmissionApplication;
use App\Models\Admission\AdmissionCycle;
use App\Models\Admission\AdmissionDocument;
use App\Models\Admission\AdmissionGuardian;
use App\Models\Admission\AdmissionLead;
use App\Models\Admission\AdmissionStatusLog;
use App\Models\School;
use App\Services\Admission\AdmissionEnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdmissionPortalController extends Controller
{
    public function __construct(private readonly AdmissionEnrollmentService $enrollment) {}

    public function publicCycles(Request $request)
    {
        $cycles = AdmissionCycle::with('quotas')
            ->where('status', 'open')
            ->where('opens_at', '<=', now())
            ->where('closes_at', '>=', now())
            ->get();

        return response()->json(['error' => false, 'data' => $cycles]);
    }

    public function submitInquiry(Request $request)
    {
        $data = $request->validate([
            'admission_cycle_id' => ['nullable', 'integer'],
            'child_name' => ['required', 'string', 'max:150'],
            'child_dob' => ['nullable', 'date'],
            'target_class_id' => ['nullable', 'integer'],
            'parent_name' => ['required', 'string', 'max:150'],
            'parent_mobile' => ['required', 'string', 'max:20'],
            'parent_email' => ['nullable', 'email', 'max:191'],
            'source' => ['nullable', 'in:website,walk_in,phone,referral,camp,ad_campaign'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $schoolId = $this->resolveCurrentSchoolId();
        $lead = AdmissionLead::create([
            'school_id' => $schoolId,
            'admission_cycle_id' => $data['admission_cycle_id'] ?? null,
            'lead_no' => 'LEAD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
            'child_name' => $data['child_name'],
            'child_dob' => $data['child_dob'] ?? null,
            'target_class_id' => $data['target_class_id'] ?? null,
            'parent_name' => $data['parent_name'],
            'parent_mobile' => $data['parent_mobile'],
            'parent_email' => $data['parent_email'] ?? null,
            'source' => $data['source'] ?? 'website',
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json(['error' => false, 'message' => 'Inquiry submitted', 'data' => $lead], 201);
    }

    public function submitApplication(Request $request)
    {
        $data = $request->validate([
            'admission_cycle_id' => ['required', 'integer'],
            'class_id' => ['required', 'integer'],
            'quota_category' => ['nullable', 'in:general,rte_25,sibling,staff_ward,alumni,management,ews'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:male,female,other'],
            'dob' => ['required', 'date'],
            'aadhaar_number' => ['nullable', 'string', 'max:20'],
            'apaar_id' => ['nullable', 'string', 'max:32'],
            'current_address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', 'max:80'],
            'pincode' => ['required', 'string', 'max:10'],
            'dpdp_consent' => ['required', 'accepted'],
            'guardians' => ['required', 'array', 'min:1'],
            'guardians.*.relation' => ['required', 'in:father,mother,legal_guardian,emergency_contact'],
            'guardians.*.full_name' => ['required', 'string', 'max:150'],
            'guardians.*.mobile' => ['required', 'string', 'max:20'],
            'guardians.*.email' => ['nullable', 'email', 'max:191'],
            'guardians.*.is_primary_portal_guardian' => ['nullable', 'boolean'],
        ]);

        $schoolId = $this->resolveCurrentSchoolId();
        $cycle = AdmissionCycle::where('id', $data['admission_cycle_id'])->where('status', 'open')->firstOrFail();

        return DB::connection('school')->transaction(function () use ($data, $schoolId, $cycle, $request) {
            $aadhaarPlain = isset($data['aadhaar_number']) ? preg_replace('/\D/', '', $data['aadhaar_number']) : null;

            $app = AdmissionApplication::create([
                'school_id' => $schoolId,
                'admission_cycle_id' => $cycle->id,
                'application_no' => 'ADM-' . now()->format('Y') . '-' . strtoupper(Str::random(6)),
                'class_id' => $data['class_id'],
                'quota_category' => $data['quota_category'] ?? 'general',
                'status' => $cycle->application_fee_paise > 0 ? 'submitted' : 'docs_pending',
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'gender' => $data['gender'],
                'dob' => $data['dob'],
                'aadhaar_encrypted' => $aadhaarPlain ? Crypt::encryptString($aadhaarPlain) : null,
                'aadhaar_last4' => $aadhaarPlain && strlen($aadhaarPlain) >= 4 ? substr($aadhaarPlain, -4) : null,
                'apaar_id_encrypted' => !empty($data['apaar_id']) ? Crypt::encryptString($data['apaar_id']) : null,
                'current_address' => $data['current_address'],
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'submitted_at' => now(),
                'dpdp_consent_at' => now(),
                'dpdp_consent_ip' => $request->ip(),
            ]);

            foreach ($data['guardians'] as $idx => $g) {
                AdmissionGuardian::create([
                    'application_id' => $app->id,
                    'relation' => $g['relation'],
                    'full_name' => $g['full_name'],
                    'mobile' => $g['mobile'],
                    'email' => $g['email'] ?? null,
                    'is_primary_portal_guardian' => (bool) ($g['is_primary_portal_guardian'] ?? ($idx === 0)),
                ]);
            }

            AdmissionStatusLog::create([
                'application_id' => $app->id,
                'from_status' => 'draft',
                'to_status' => $app->status,
                'actor_type' => 'applicant',
                'note' => 'Application submitted online',
                'created_at' => now(),
            ]);

            return response()->json([
                'error' => false,
                'message' => 'Application submitted',
                'data' => $app->load('guardians', 'statusLogs'),
            ], 201);
        });
    }

    public function trackApplication(Request $request)
    {
        $request->validate([
            'application_no' => ['required', 'string'],
            'dob' => ['required', 'date'],
        ]);

        $app = AdmissionApplication::with('statusLogs', 'documents')
            ->where('application_no', $request->application_no)
            ->whereDate('dob', $request->dob)
            ->firstOrFail();

        return response()->json(['error' => false, 'data' => $app]);
    }

    public function uploadDocument(Request $request, AdmissionApplication $application)
    {
        $data = $request->validate([
            'doc_type' => ['required', 'in:birth_certificate,transfer_certificate,previous_marksheet,student_photo,parent_photo,aadhaar_card,apaar_card,address_proof,caste_certificate,ews_rte_certificate,medical_fitness,other'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $request->file('file');
        // Always store sensitive admission documents on private disk (never public)
        $path = $file->store("admissions/{$application->school_id}/{$application->id}", 'local');

        $doc = AdmissionDocument::create([
            'application_id' => $application->id,
            'doc_type' => $data['doc_type'],
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size_bytes' => $file->getSize() ?? 0,
            'status' => 'uploaded',
        ]);

        return response()->json(['error' => false, 'message' => 'Document uploaded', 'data' => $doc], 201);
    }

    public function adminEnrollApplication(Request $request, AdmissionApplication $application)
    {
        $data = $request->validate([
            'class_section_id' => ['required', 'integer'],
        ]);

        $student = $this->enrollment->convert($application, (int) $data['class_section_id'], Auth::id());

        return response()->json([
            'error' => false,
            'message' => 'Application atomically enrolled',
            'data' => $student,
        ]);
    }

    private function resolveCurrentSchoolId(): int
    {
        $dbName = Config::get('database.connections.school.database');
        if ($dbName) {
            $school = School::on('mysql')->where('database_name', $dbName)->first();
            if ($school) {
                return (int) $school->id;
            }
        }
        return (int) (Auth::user()?->school_id ?? 1);
    }
}
