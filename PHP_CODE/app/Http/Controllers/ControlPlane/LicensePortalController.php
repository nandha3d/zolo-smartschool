<?php

namespace App\Http\Controllers\ControlPlane;

use App\Http\Controllers\Controller;
use App\Models\ControlPlane\LoginHistory;
use App\Models\ControlPlane\PlatformLicense;
use App\Models\ControlPlane\PlatformModule;
use App\Models\PaymentConfiguration;
use App\Models\School;
use App\Models\User;
use App\Services\ControlPlane\AuditLogService;
use App\Services\ControlPlane\LicenseManagerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Razorpay\Api\Api;

class LicensePortalController extends Controller
{
    public function __construct(
        private readonly LicenseManagerService $licenses,
        private readonly AuditLogService $audit
    ) {}

    public function showLogin()
    {
        DB::setDefaultConnection('mysql');
        if (Auth::check() && Auth::user()->hasRole('Super Admin')) {
            return redirect()->route('license-portal.index');
        }
        return view('license-portal.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        DB::setDefaultConnection('mysql');
        Session::forget('school_database_name');

        $user = User::on('mysql')
            ->where('email', trim($credentials['email']))
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->first();

        if (!$user || !Hash::check($credentials['password'], $user->password) || !$user->hasRole('Super Admin')) {
            LoginHistory::create([
                'user_id' => $user?->id,
                'guard_name' => 'license_portal',
                'identifier' => $credentials['email'],
                'ip_address' => $request->ip() ?? '127.0.0.1',
                'user_agent' => substr((string) $request->userAgent(), 0, 512),
                'two_factor_used' => false,
                'outcome' => 'failed_credentials',
                'created_at' => now(),
            ]);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid License Portal administrator credentials.']);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        Session::put('license_portal_authenticated', true);
        Session::put('user_id', $user->id);
        Session::put('user_email', $user->email);
        Session::put('db_connection_name', 'mysql');

        LoginHistory::create([
            'user_id' => $user->id,
            'guard_name' => 'license_portal',
            'identifier' => $user->email,
            'ip_address' => $request->ip() ?? '127.0.0.1',
            'user_agent' => substr((string) $request->userAgent(), 0, 512),
            'two_factor_used' => false,
            'outcome' => 'success',
            'created_at' => now(),
        ]);

        $this->audit->record('license_portal.login', null, User::class, $user->id);

        return redirect()->route('license-portal.index');
    }

    public function logout(Request $request)
    {
        Session::forget('license_portal_authenticated');
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('license-portal.login')->with('success', 'Signed out of License Portal.');
    }

    public function index()
    {
        $redirect = $this->ensureAuthorized();
        if ($redirect) {
            return $redirect;
        }

        $this->licenses->seedDefaultsIfEmpty();

        $modules = PlatformModule::orderBy('sort_order')->get();
        $modulesByCategory = $modules->groupBy('category');
        $licenses = PlatformLicense::with('school')->orderByDesc('id')->get();
        $schools = School::on('mysql')->orderBy('name')->get(['id', 'name', 'code', 'status']);
        $razorpay = PaymentConfiguration::on('mysql')
            ->whereNull('school_id')
            ->where('payment_method', 'Razorpay')
            ->first();

        $stats = [
            'total_modules' => $modules->count(),
            'enabled_modules' => $modules->where('is_globally_enabled', true)->count(),
            'active_licenses' => $licenses->filter(fn ($l) => $l->isCurrentlyValid())->count(),
            'total_schools' => $schools->count(),
            'razorpay_active' => (bool) ($razorpay && $razorpay->status == 1 && !empty($razorpay->api_key)),
        ];

        return view('license-portal.index', compact(
            'modules', 'modulesByCategory', 'licenses', 'schools', 'razorpay', 'stats'
        ));
    }

    public function toggleModule(Request $request, PlatformModule $module)
    {
        $this->ensureAuthorizedJson();

        $before = ['is_globally_enabled' => $module->is_globally_enabled];
        $nextState = $request->has('enabled') ? $request->boolean('enabled') : !$module->is_globally_enabled;
        $module->update(['is_globally_enabled' => $nextState]);

        DB::connection('mysql')->table('features')
            ->where('name', $module->feature_name)
            ->update(['status' => $nextState ? 1 : 0, 'updated_at' => now()]);

        $this->licenses->bustCache(null);
        $this->audit->record(
            'license_portal.module_toggled',
            null,
            PlatformModule::class,
            $module->id,
            $before,
            ['is_globally_enabled' => $nextState, 'feature_name' => $module->feature_name]
        );

        return response()->json([
            'error' => false,
            'message' => "{$module->feature_name} is now " . ($nextState ? 'ENABLED' : 'DISABLED'),
            'data' => $module->fresh(),
        ]);
    }

    public function storeLicense(Request $request)
    {
        $this->ensureAuthorizedJson();

        $data = $request->validate([
            'holder_name' => ['required', 'string', 'max:150'],
            'school_id' => ['nullable', 'integer'],
            'tier' => ['required', 'in:starter,growth,enterprise,custom'],
            'max_schools' => ['nullable', 'integer', 'min:1'],
            'max_students' => ['required', 'integer', 'min:1'],
            'max_staff' => ['required', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'modules' => ['required', 'array', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $license = PlatformLicense::create([
            'license_key' => $this->licenses->generateLicenseKey(),
            'holder_name' => $data['holder_name'],
            'school_id' => $data['school_id'] ?: null,
            'tier' => $data['tier'],
            'status' => 'active',
            'max_schools' => $data['max_schools'] ?? 1,
            'max_students' => $data['max_students'],
            'max_staff' => $data['max_staff'],
            'enabled_modules_json' => array_values($data['modules']),
            'issued_at' => now(),
            'expires_at' => $data['expires_at'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->licenses->bustCache($license->school_id);
        $this->audit->record('license_portal.license_created', $license->school_id, PlatformLicense::class, $license->id, null, [
            'license_key' => $license->license_key,
            'tier' => $license->tier,
            'modules_count' => count($license->enabled_modules_json),
        ]);

        return response()->json(['error' => false, 'message' => 'License issued', 'data' => $license], 201);
    }

    public function updateLicenseStatus(Request $request, PlatformLicense $license)
    {
        $this->ensureAuthorizedJson();

        $data = $request->validate([
            'status' => ['required', 'in:active,suspended,expired,revoked'],
        ]);

        $before = ['status' => $license->status];
        $license->update(['status' => $data['status']]);
        $this->licenses->bustCache($license->school_id);

        $this->audit->record('license_portal.license_status', $license->school_id, PlatformLicense::class, $license->id, $before, $data);

        return response()->json(['error' => false, 'message' => "License status updated to {$data['status']}", 'data' => $license->fresh()]);
    }

    public function updateLicenseModules(Request $request, PlatformLicense $license)
    {
        $this->ensureAuthorizedJson();

        $data = $request->validate([
            'modules' => ['required', 'array'],
        ]);

        $before = ['enabled_modules_json' => $license->enabled_modules_json];
        $license->update(['enabled_modules_json' => array_values($data['modules'])]);
        $this->licenses->bustCache($license->school_id);

        $this->audit->record('license_portal.license_modules_updated', $license->school_id, PlatformLicense::class, $license->id, $before, [
            'modules_count' => count($data['modules']),
        ]);

        return response()->json(['error' => false, 'message' => 'License modules updated', 'data' => $license->fresh()]);
    }

    public function updateRazorpayConfig(Request $request)
    {
        $this->ensureAuthorizedJson();

        $data = $request->validate([
            'api_key' => ['required', 'string', 'max:120'],
            'secret_key' => ['nullable', 'string', 'max:120'],
            'webhook_secret_key' => ['nullable', 'string', 'max:120'],
            'currency_code' => ['required', 'string', 'size:3'],
            'status' => ['required', 'boolean'],
        ]);

        $rzp = PaymentConfiguration::on('mysql')
            ->whereNull('school_id')
            ->where('payment_method', 'Razorpay')
            ->first() ?? new PaymentConfiguration(['payment_method' => 'Razorpay', 'school_id' => null]);

        $rzp->api_key = trim($data['api_key']);
        if (!empty($data['secret_key'])) {
            $rzp->secret_key = trim($data['secret_key']);
        }
        if (!empty($data['webhook_secret_key'])) {
            $rzp->webhook_secret_key = trim($data['webhook_secret_key']);
        }
        $rzp->currency_code = strtoupper($data['currency_code']);
        $rzp->status = $data['status'] ? 1 : 0;
        $rzp->save();

        $this->audit->record('license_portal.razorpay_updated', null, PaymentConfiguration::class, $rzp->id, null, [
            'api_key' => $rzp->api_key,
            'currency_code' => $rzp->currency_code,
            'status' => $rzp->status,
        ]);

        return response()->json(['error' => false, 'message' => 'Razorpay configuration saved']);
    }

    public function testRazorpayConnection()
    {
        $this->ensureAuthorizedJson();

        $rzp = PaymentConfiguration::on('mysql')
            ->whereNull('school_id')
            ->where('payment_method', 'Razorpay')
            ->first();

        if (!$rzp || empty($rzp->api_key) || empty($rzp->secret_key)) {
            return response()->json(['error' => true, 'message' => 'Razorpay API key/secret not configured'], 422);
        }

        try {
            $api = new Api($rzp->api_key, $rzp->secret_key);
            $plans = $api->plan->all(['count' => 1]);
            return response()->json([
                'error' => false,
                'message' => 'Razorpay API connection verified successfully!',
                'plans_count' => $plans->count ?? 0,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => 'Razorpay API test failed: ' . $e->getMessage(),
            ], 422);
        }
    }

    private function ensureAuthorized()
    {
        DB::setDefaultConnection('mysql');
        if (!Auth::check() || !Auth::user()->hasRole('Super Admin')) {
            return redirect()->route('license-portal.login');
        }
        return null;
    }

    private function ensureAuthorizedJson(): void
    {
        DB::setDefaultConnection('mysql');
        if (!Auth::check() || !Auth::user()->hasRole('Super Admin')) {
            abort(403, 'License Portal authorization required.');
        }
    }
}
