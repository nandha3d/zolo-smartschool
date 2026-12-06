<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Repositories\FormField\FormFieldsInterface;
use App\Repositories\SystemSetting\SystemSettingInterface;
use App\Repositories\User\UserInterface;
use App\Services\CachingService;
use App\Services\ResponseService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Throwable;

class AuthController extends Controller
{
    private UserInterface $user;
    private CachingService $cache;
    private SystemSettingInterface $systemSettings;
    private FormFieldsInterface $formFields;

    public function __construct(UserInterface $user, CachingService $cachingService, SystemSettingInterface $systemSettings, FormFieldsInterface $formFields)
    {
        // $this->middleware('auth');
        $this->user = $user;
        $this->cache = $cachingService;
        $this->systemSettings = $systemSettings;
        $this->formFields = $formFields;
    }

    public function login()
    {
        if (Auth::user()) {
            return redirect('/dashboard');
        }
        $systemSettings = $this->cache->getSystemSettings();
        $extraFields = $this->formFields->defaultModel()->orderBy('rank')->get();
        // $schoolSettings = $this->cache->getSchoolSettings();
        return view('auth.login', compact('systemSettings', 'extraFields'));
    }


    public function changePasswordIndex()
    {
        return view('auth.change-password');
    }

    public function changePasswordStore(request $request)
    {
        if (config('app.demo_mode')) {
            return response()->json(array(
                'error' => true,
                'message' => "This is not allowed in the Demo Version.",
                'code' => 112
            ));
        }
        $id = Auth::id();
        $request->validate([
            'old_password' => 'required',
            'new_password' => \App\Services\PasswordService::rules(),
            'confirm_password' => 'required|same:new_password',
        ]);
        try {
            if (Hash::check($request->old_password, Auth::user()->password)) {
                $data['password'] = Hash::make($request->new_password);
                // The account has now chosen its own password, so release the hold
                // ForcePasswordChange puts on every other route.
                $data['must_change_password'] = 0;
                $this->user->builder()->where('id', $id)->update($data);
                $response = array(
                    'error' => false,
                    'message' => trans('Data Updated Successfully')
                );
            } else {
                ResponseService::errorResponse('In valid old password');
            }


        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "HomeController --> Change Password Method");
            ResponseService::errorResponse();
        }
        return response()->json($response);
    }

    public function checkPassword(Request $request)
    {
        $old_password = $request->old_password;
        $password = $this->user->findById(Auth::id());
        if (Hash::check($old_password, $password->password)) {
            return response()->json(1);
        }

        return response()->json(0);
    }


    public function logout(Request $request)
    {
        session(['logout_time' => now()]);
        $user = Auth::user();
        DB::table('users')->where('email', $user->email)->update(['two_factor_secret' => null, 'two_factor_expires_at' => null]);
        Auth::logout();
        $request->session()->flush();
        $request->session()->regenerate();
        session()->forget('school_database_name');
        Session::forget('school_database_name');
        return redirect('/');
    }

    public function profileEdit()
    {
        $userData = Auth::user();
        return view('auth.profile', compact('userData'));
    }

    public function profileUpdate(ProfileUpdateRequest $request)
    {
        if (config('app.demo_mode')) {
            return response()->json(array(
                'error' => true,
                'message' => "This is not allowed in the Demo Version.",
                'code' => 112
            ));
        }
        try {
            $userData = $request->userData();
            if (!empty($request->image)) {
                $userData['image'] = $request->image;
            }

            // two factor verification
            if ($request->two_factor_verification == 1) {
                $userData['two_factor_secret'] = null;
                $userData['two_factor_expires_at'] = null;
                $userData['two_factor_enabled'] = 1;
            } else {
                $userData['two_factor_secret'] = null;
                $userData['two_factor_expires_at'] = null;
                $userData['two_factor_enabled'] = 0;
            }

            $this->user->update(Auth::user()->id, $userData);

            if (Auth::user()->hasRole('Super Admin')) {
                $data[] = [
                    'name' => 'super_admin_name',
                    'data' => $request->first_name . ' ' . $request->last_name,
                    'type' => 'string'
                ];
                $this->systemSettings->upsert($data, ['name'], ['data', 'type']);
                $this->cache->removeSystemCache(config('constants.CACHE.SYSTEM.SETTINGS'));
            }

            if (Auth::user()->hasRole('School Admin')) {
                $id = Auth::user()->id;
                DB::setDefaultConnection('mysql');
                $this->user->update($id, $userData);
            }


            ResponseService::successResponse('Data Stored Successfully');
        } catch (Throwable $e) {
            ResponseService::logErrorResponse($e, "Home Controller -> updateProfile Method");
            ResponseService::errorResponse();
        }
    }

    public function twoFactorAuthentication()
    {
        if (Auth::user()) {
            if (Auth::user()->two_factor_enabled == 1 && Auth::user()->two_factor_expires_at) {
                return redirect()->route('dashboard');
            } else {
                $systemSettings = $this->cache->getSystemSettings();
                Auth::logout();
                return view('auth.2fa', compact('systemSettings'));
            }
        } else {
            $systemSettings = $this->cache->getSystemSettings();
            return view('auth.2fa', compact('systemSettings'));
        }
    }

    public function twoFactorAuthenticationCode(Request $request)
    {
        $request->validate([
            'two_factor_secret' => ['required', 'string'],
        ]);

        $maxFailedAttempts = 5;
        $failedAttempts = (int) session('failed_attempts', 0);
        $userId = Session::get('2fa_user_id');
        $schoolDb = Session::get('2fa_school_database_name');

        if (!$userId) {
            return redirect('/login')->withErrors(['code' => '2FA session expired. Please login again.']);
        }

        if ($schoolDb) {
            \Illuminate\Support\Facades\Config::set('database.connections.school.database', $schoolDb);
            DB::purge('school');
            DB::connection('school')->reconnect();
            DB::setDefaultConnection('school');
        } else {
            DB::setDefaultConnection('mysql');
        }

        $user = \App\Models\User::find($userId);
        if (!$user || empty($user->two_factor_secret)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/login')->withErrors(['code' => 'Invalid 2FA session. Please login again.']);
        }

        $startedAtTs = Session::get('2fa_started_at');
        $actualStartAt = $startedAtTs ? Carbon::createFromTimestamp($startedAtTs) : Carbon::parse($user->getRawOriginal('updated_at'));
        if ($actualStartAt->diffInMinutes(Carbon::now()) >= 5) {
            $this->clearTwoFactorData($user);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/login')->withErrors(['code' => '2FA Expired. Please Login Again.']);
        }

        $submittedCode = (string) $request->two_factor_secret;
        $storedSecret = (string) $user->two_factor_secret;
        $isValid = \Illuminate\Support\Facades\Hash::info($storedSecret)['algo'] !== null
            ? \Illuminate\Support\Facades\Hash::check($submittedCode, $storedSecret)
            : hash_equals($storedSecret, $submittedCode);

        if ($isValid) {
            session()->forget(['failed_attempts', '2fa_user_id', '2fa_school_database_name', '2fa_started_at']);
            DB::table('users')->where('id', $user->id)->update([
                'two_factor_secret' => null,
                'two_factor_expires_at' => Carbon::now()->addDay(),
            ]);
            Auth::loginUsingId($userId);
            $request->session()->regenerate();
            session(['user_id' => $user->id, 'user_email' => $user->email]);
            if ($schoolDb) {
                Session::put('school_database_name', $schoolDb);
            } else {
                session(['db_connection_name' => 'mysql']);
            }
            return redirect()->intended('/dashboard');
        }

        if ($failedAttempts + 1 >= $maxFailedAttempts) {
            $this->clearTwoFactorData($user);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/login')->withErrors(['code' => 'Too many failed attempts. Please try again.']);
        }

        session(['failed_attempts' => $failedAttempts + 1]);
        return back()->withErrors(['code' => 'Invalid code. Please try again.']);
    }

    private function clearTwoFactorData($user)
    {
        $user->update([
            'two_factor_secret' => null,
            'two_factor_expires_at' => null
        ]);
    }
}
