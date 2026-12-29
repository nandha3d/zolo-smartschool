<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Providers\RouteServiceProvider;
use App\Services\CachingService;
use App\Services\ResponseService;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use App\Models\Role;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;
    private CachingService $cache;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(CachingService $cachingService)
    {
        $this->cache = $cachingService;
        $this->middleware('guest')->except('logout');
        // $this->middleware('2fa')->except('logout');
    }

    public function username()
    {
        $loginValue = request('email');
        $this->username = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile';
        request()->merge([$this->username => $loginValue]);
        return $this->username == 'mobile' ? 'mobile' : 'email';
    }

    /**
     * Lockout thresholds for ThrottlesLogins, which AuthenticatesUsers pulls in.
     * This login() overrides the trait's own method, so the throttle has to be
     * driven explicitly below - without it password guessing was unlimited.
     */
    protected $maxAttempts = 5;
    protected $decayMinutes = 15;

    public function login(Request $request)
    {
        // Validate the login request
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
            'code' => 'nullable|string',
        ]);

        if ($this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);
            return $this->sendLockoutResponse($request);
        }

        $loginField = $this->username();

        // maintainence mode is roles not allowes to access the site [ school admin, teacher ] only super admin allowed
        $data = DB::connection('mysql')->table('system_settings')->get();
        foreach ($data as $row) {
            if ($row->name == 'web_maintenance') {
                if ($row->data == "1") {
                    if ($request->code != null) {
                        return \Response::view('errors.503', [], 503);
                    }
                }
            }
        }

        if ($request->code) {
            // Retrieve the school's database connection info
            $school = School::on('mysql')->where('code', $request->code)->where('installed', 1)->first();
          
            if (!$school) {
                return back()->withErrors(['code' => 'Invalid school identifier.'])
                    ->withInput($request->only('email', 'code'));
            }

            // Set the dynamic database connection
            Config::set('database.connections.school.database', $school->database_name);
            DB::purge('school');
            DB::connection('school')->reconnect();
            DB::setDefaultConnection('school');

            \Log::info('Switched to database: ' . DB::connection('school')->getDatabaseName());
            // Attempt login using the user's credentials within the school's database
            if (
                Auth::guard('web')->attempt([
                    $loginField => $request->email,
                    'password' => $request->password,
                ], $request->boolean('remember'))
            ) {
                $this->clearLoginAttempts($request);
                \Log::info('User authenticated successfully.', [
                    'user_id' => Auth::guard('web')->id(),
                ]);

                // Optionally, log in the user explicitly
                Auth::loginUsingId(Auth::guard('web')->id());
                $user = Auth::guard('web')->user();

                // Web Login in Student/Guardian Not Allowed (only App Login)
                if ($user->hasRole('Student') || $user->hasRole('Guardian')) {
                    Auth::logout();
                    return redirect()->route('login')->with('error', 'You are not authorized to access Web Login (Student/Guardian)');
                }

                $data = DB::table('users')
                    ->where(function ($query) use ($request) {
                        $query->where('email', $request->email)
                            ->orWhere('mobile', $request->email); // assuming input field is "email" (can be mobile too)
                    })
                    ->first();

                if ($data && $school->status == 1) {
                    $twoFactorExpired = empty($data->two_factor_expires_at) || Carbon::parse($data->two_factor_expires_at)->isPast();
                    if ($twoFactorExpired && $data->two_factor_enabled == 1 && $request->email != 'demo@school.com' && !config('app.demo_mode')) {
                        $twoFACode = $this->generate2FACode();
                        $settings = $this->cache->getSystemSettings();

                        DB::table('users')->where('id', $user->id)->update([
                            'two_factor_secret' => \Illuminate\Support\Facades\Hash::make($twoFACode),
                            'two_factor_expires_at' => null,
                            'updated_at' => Carbon::now(),
                        ]);

                        $schools = DB::table('users')->where('id', $user->id)->first();
                        // Log out before 2FA challenge so an unverified session can never access /dashboard
                        $pendingUserId = $user->id;
                        Auth::guard('web')->logout();
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();
                        Session::put('2fa_user_id', $pendingUserId);
                        Session::put('2fa_school_database_name', $school->database_name);
                        Session::put('2fa_started_at', Carbon::now()->timestamp);

                        $status = $this->send2FAEmail($schools, $user, $settings, $twoFACode);
                        if ($status == 0) {
                            $request->session()->flush();
                            return back()->withErrors(['error' => 'Failed to send 2FA code email.']);
                        }

                        return redirect()->route('auth.2fa');
                    }

                    $request->session()->regenerate();
                    session(['user_id' => $user->id, 'user_email' => $user->email]);
                    Session::put('school_database_name', $school->database_name);
                    return redirect()->intended('/dashboard');
                }


                // return redirect()->intended('/dashboard');
            } else {
                \Log::error('Login attempt failed in school database. Email: ' . $request->email);
            }
        } else {
            // Attempt login on the main connection
            DB::setDefaultConnection('mysql');
            Session::forget('school_database_name');
            Session::flush();
            Session::put('school_database_name', null);
            if (
                Auth::guard('web')->attempt([
                    $loginField => $request->email,
                    'password' => $request->password,
                ], $request->boolean('remember'))
            ) {
                $this->clearLoginAttempts($request);

                if (Auth::user()->school) {
                    Auth::logout();
                    $request->session()->flush();
                    $request->session()->regenerate();
                    session()->forget('school_database_name');
                    Session::forget('school_database_name');
                    return back()->withErrors(['email' => 'The provided credentials do not match our records.']);
                }

                $data = DB::table('users')
                    ->where(function ($query) use ($request) {
                        $query->where('email', $request->email)
                            ->orWhere('mobile', $request->email); // assuming input field is "email" (can be mobile too)
                    })
                    ->first();

                if ($data) {
                    $twoFactorExpired = empty($data->two_factor_expires_at) || Carbon::parse($data->two_factor_expires_at)->isPast();
                    if ($twoFactorExpired && $data->two_factor_enabled == 1 && $request->email != 'demo@school.com' && !config('app.demo_mode')) {
                        $twoFACode = $this->generate2FACode();
                        $settings = $this->cache->getSystemSettings();
                        $user = Auth::user();
                        $pendingUserId = $user->id;

                        DB::table('users')->where('id', $pendingUserId)->update([
                            'two_factor_secret' => \Illuminate\Support\Facades\Hash::make($twoFACode),
                            'two_factor_expires_at' => null,
                            'updated_at' => Carbon::now(),
                        ]);

                        $adminData = DB::table('users')->where('id', $pendingUserId)->first();
                        // Log out before 2FA challenge so an unverified session can never access /dashboard
                        Auth::guard('web')->logout();
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();
                        Session::put('2fa_user_id', $pendingUserId);
                        Session::put('2fa_started_at', Carbon::now()->timestamp);
                        $status = $this->send2FAEmail($adminData, $user, $settings, $twoFACode);
                        if ($status == 0) {
                            $request->session()->flush();
                            return back()->withErrors(['error' => 'Failed to send 2FA code email.']);
                        }

                        return redirect()->route('auth.2fa');
                    } else {
                        $request->session()->regenerate();
                        return redirect()->intended('/dashboard');
                    }
                }

                session(['db_connection_name' => 'mysql']);
                return redirect()->intended('/home');
            } else {
                \Log::error('Login attempt failed in main database. Email: ' . $request->email);
            }
        }

        // Every failing path falls through to here, so this is where the attempt is
        // counted against the throttle key (login field + IP).
        $this->incrementLoginAttempts($request);

        // Login failed, redirect back with an error message
        return back()->withErrors(['email' => 'The provided credentials do not match our records.']);
    }

    private function generate2FACode($length = 6)
    {
        // Define the characters to be used in the code
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $code = '';

        // random_int(), not rand(): this is an authentication code, and rand() is a
        // predictable PRNG that an attacker who sees a few codes can extrapolate from.
        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }

        return $code;
    }


    public function send2FAEmail($schools, $user, $settings, $twoFACode)
    {

        try {
            $schools_name = $schools->first_name . " " . $schools->last_name;
            $emailBody = $this->replacePlaceholders($schools_name, $user, $settings, $twoFACode, $twoFACode);

            // Prepare the email data
            $data = [
                'subject' => '2FA Code for ' . $schools_name,
                'email' => $user['email'],
                'email_body' => $emailBody,
                'verification_code' => $twoFACode,
            ];

            // Send the email with the 2FA code
            Mail::send('schools.email', $data, static function ($message) use ($data) {
                $message->to($data['email'])->subject($data['subject']);
            });

            // Log the email sent for debugging purposes
            \Log::info('2FA code sent to: ' . $data['email']);
            $status = 1;
            return $status;
        } catch (\Throwable $th) {
            $status = 0;
            return $status;
            if (Str::contains($th->getMessage(), ['Failed', 'Mail', 'Mailer', 'MailManager'])) {
                return redirect()->route('login')->withErrors(['email' => 'Failed to send 2FA code email.']);
            } else {
                return redirect()->route('login')->withErrors(['email' => 'Failed to send 2FA code email.']);
            }
        }
    }

    private function replacePlaceholders($school_name, $user, $settings, $school_code, $twoFACode)
    {
        $templateContent = $settings['email_template_two_factor_authentication_code'] ?? '';

        $systemSettings = $this->cache->getSystemSettings();

        $placeholders = [
            '{school_admin_name}' => $user->full_name,
            '{school_name}' => $school_name,

            '{super_admin_name}' => $settings['super_admin_name'] ?? 'Super Admin',
            '{support_email}' => $settings['mail_send_from'] ?? 'example@gmail.com',
            '{support_contact}' => $systemSettings['mobile'] ?? '9876543210',
            '{system_name}' => $settings['system_name'] ?? 'Zolo Schools',
            '{expiration_time}' => '5',
            '{url}' => url('/'),

            '{verification_code}' => $twoFACode,
        ];

        // Replace the placeholders in the template content
        foreach ($placeholders as $placeholder => $replacement) {
            $templateContent = str_replace($placeholder, $replacement, $templateContent);
        }

        return $templateContent;
    }

}
