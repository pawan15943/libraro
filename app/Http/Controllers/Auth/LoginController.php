<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use App\Http\Middleware\UsePortalSession;
use App\Models\Learner;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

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

    public function showLoginForm()
    {
        return response()->view('auth.login');
    }

    // Show Admin (Library Owner) Login Form
    public function showAdminLoginForm()
    {
        return response()->view('auth.login_admin');
    }

    // Show Learner Login Form
    public function showLearnerLoginForm()
    {
        return response()->view('auth.login_learner');
    }

    // Handle Login
    public function login(Request $request)
    {
       $request->validate([
            'user_type' => 'required',
            'email' => 'required_unless:user_type,learner|email',
            'password' => 'required',
            'learner_no' => 'required_if:user_type,learner',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->has('remember');

        switch ($request->input('user_type')) {
            case 'superadmin':
                if (Auth::guard('web')->attempt($credentials, $remember)) {
                    logoutOtherGuards('web');
                    $request->session()->regenerate();
                    return redirect()->intended(route('home'));
                } else {
                    return redirect()->back()->withErrors(['error' => 'Invalid email or password for Superadmin.']);
                }
                break;

            case 'admin':
                if (Auth::guard('library')->attempt($credentials, $remember)) {
                    logoutOtherGuards('library'); // 🔥 CORE FIX
                    $user = Auth::guard('library')->user();

                    if ($user->deleted_at !== null || (int)$user->status === 0) {
                        Auth::guard('library')->logout();
                        return redirect()->back()->withErrors(['error' => 'This library account has been deleted or deactivated.']);
                    }
                   
                    if (is_null($user->email_verified_at)) {
                        Auth::guard('library')->logout();
                        if ($user) {
                            $otp = rand(100000, 999999); // Generates a 6-digit numeric OTP 2
                            $user->email_otp = $otp;
                            $user->save();
                            \Log::info('sendVerificationEmail LoginController');
                            $this->sendVerificationEmail($user);
                            session()->flash('library_email', $user->email);
                        }
                        return redirect()->route('verification.notice')->with('email', $user->email);
                    }
                    
                    if (!$user->hasRole('admin', 'library')) {
                        $user->assignRole('admin');
                    }
                
                    $request->session()->regenerate();
                    $request->session()->flash('show_brand_welcome_splash', true);
                    return redirect()->intended(route('library.home'));
                } elseif (Auth::guard('library_user')->attempt($credentials, $remember)) {
                    logoutOtherGuards('library_user'); // 🔥 CORE FIX
                    $user = Auth::guard('library_user')->user();

                    $parentLib = \App\Models\Library::find($user->library_id);
                    if (!$parentLib || $parentLib->deleted_at !== null || (int)$parentLib->status === 0 || $user->deleted_at !== null || (int)$user->status === 0) {
                        Auth::guard('library_user')->logout();
                        return redirect()->back()->withErrors(['error' => 'This library account has been deleted or deactivated.']);
                    }

                    if (!$user->roles()->exists()) {
                        $user->assignRole('admin_user');
                    }
                      
                    $request->session()->regenerate();
                    $request->session()->flash('show_brand_welcome_splash', true);
                    return redirect()->intended(route('library.home'));
                } else {
                    Log::error('Library user login failed.', ['credentials' => $credentials]);
                    return redirect()->back()->withErrors(['error' => 'Invalid email or password for Admin.']);
                }
                break;

           case 'learner':
                $request->validate([
                    'user_type'   => 'required',
                    'learner_no'  => 'required',
                    'password'    => 'required',
                ]);

                $credentials = [
                    'learner_no' => $request->learner_no,
                    'password'   => $request->password,
                ];

                $remember = $request->has('remember');

                // learner_no is not unique across libraries for older data (see
                // generateLearnerCode), so guard()->attempt() would only check the
                // first row. Check every learner with this number, active ones first.
                $matched = Learner::withoutGlobalScopes()
                    ->where('learner_no', $credentials['learner_no'])
                    ->whereNull('deleted_at')
                    ->orderByDesc('status')
                    ->orderByDesc('id')
                    ->get()
                    ->first(fn ($l) => $l->password && Hash::check($credentials['password'], $l->password));

                if ($matched) {
                    Auth::guard('learner')->login($matched, $remember);
                    logoutOtherGuards('learner'); // 🔥 CORE FIX
                    $user = Auth::guard('learner')->user();

                    $parentLib = \App\Models\Library::find($user->library_id);
                    if (!$parentLib || $parentLib->deleted_at !== null || (int)$parentLib->status === 0 || $user->deleted_at !== null || (int)$user->status === 0) {
                        Auth::guard('learner')->logout();
                        return redirect()->back()->withErrors(['error' => 'This account has been deleted or deactivated.']);
                    }

                    // 🔐 Assign learner role if not already assigned
                    if (!$user->hasRole('learner')) {
                        $user->assignRole('learner');
                    }

                    $request->session()->regenerate();
                    // one-time flag: the dashboard plays its welcome loader + shimmer after this login
                    return redirect()->intended(route('learner.home'))->with('lr_welcome', true);
                }

                return redirect()->back()->withErrors(['error' => 'Invalid learner number or password']);
                break;

            default:
                return back()->withErrors(['error' => 'Invalid user type selected.']);
        }
    }

    /**
     * Log out of the current portal only (admin, library or learner).
     * Each portal has its own session cookie (UsePortalSession), so ending this
     * session leaves the other portals signed in.
     */
    public function logout(Request $request)
    {
        $portal = currentPortal();

        foreach (UsePortalSession::guards($portal) as $guard) {
            if (Auth::guard($guard)->check()) {
                Auth::guard($guard)->logout();
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $loginRoute = config("session.portals.$portal.login_route", 'login.library');

        return redirect()->route($loginRoute)->with('info', 'You have been logged out.');
    }

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    protected function authenticated(Request $request, $user)
    {
        $user->touch();
    }

    public function sendVerificationEmail($library)
    {
        $data = [
            'name' => $library->library_name,
            'email' => $library->email,
            'otp' => $library->email_otp,
        ];
        if (app()->environment('local')) {
            
        } else {
            \Log::info('sendVerificationEmailLoginController');
            Mail::send('email.verify-email', $data, function ($message) use ($data) {
                $message->to($data['email'], $data['name'])->subject('Verify Your Email Address');
            });
        }
        
    }
}
