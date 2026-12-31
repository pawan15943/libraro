<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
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
    /**
     * Security wrapper: blocks password brute force by counting only FAILED
     * attempts per account (email / learner no.), not per IP, so users behind
     * a shared IP/CDN are never blocked. Successful logins are unchanged.
     */
    public function login(Request $request)
    {
        $identity = $request->input('user_type') === 'learner'
            ? (string) $request->input('learner_no')
            : (string) $request->input('email');
        $throttleKey = 'web-login:' . $request->input('user_type') . ':' . strtolower(trim($identity));

        if ($identity !== '' && \Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $minutes = (int) ceil(\Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey) / 60);
            return redirect()->back()->withInput($request->except('password'))
                ->withErrors(['error' => 'Too many failed login attempts. Please try again after ' . max(1, $minutes) . ' minute(s).']);
        }

        $response = $this->performLogin($request);

        $loggedIn = Auth::guard('web')->check() || Auth::guard('library')->check()
            || Auth::guard('library_user')->check() || Auth::guard('learner')->check();

        // Correct password but email not yet verified -> sent to OTP page; not a failure.
        if (! $loggedIn && $response instanceof \Illuminate\Http\RedirectResponse
            && $response->getTargetUrl() === route('verification.notice')) {
            $loggedIn = true;
        }

        if ($identity !== '') {
            if ($loggedIn) {
                \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);
            } else {
                \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 15 * 60);
            }
        }

        return $response;
    }

    protected function performLogin(Request $request)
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
                    $adminUser = Auth::guard('web')->user();
                    if (isset($adminUser->status) && (int) $adminUser->status === 0) {
                        Auth::guard('web')->logout();
                        return redirect()->back()->withInput($request->except('password'))
                            ->withErrors(['error' => \App\Http\Middleware\EnsureAdminUserActive::INACTIVE_MESSAGE]);
                    }
                    logoutOtherGuards('web');
                    $request->session()->regenerate();
                    return redirect()->intended(route('home'));
                } else {
                    return redirect()->back()->withInput($request->except('password'))
                        ->withErrors(['error' => 'Invalid username or password. Please try again.']);
                }
                break;

            case 'admin':
                if (Auth::guard('library')->attempt($credentials, $remember)) {
                    logoutOtherGuards('library'); // 🔥 CORE FIX
                    $user = Auth::guard('library')->user();

                    if ($blockedMessage = $user->accountBlockedMessage()) {
                        Auth::guard('library')->logout();
                        return redirect()->back()->withErrors(['error' => $blockedMessage]);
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

                    $parentLib = \App\Models\Library::withTrashed()->find($user->library_id);
                    $blockedMessage = !$parentLib
                        ? \App\Models\Library::MSG_DELETED
                        : $parentLib->staffBlockedMessage();
                    if (!$blockedMessage && $user->deleted_at !== null) {
                        $blockedMessage = \App\Models\Library::MSG_DELETED;
                    } elseif (!$blockedMessage && (int)$user->status === 0) {
                        $blockedMessage = \App\Models\Library::MSG_DEACTIVATED;
                    }
                    if ($blockedMessage) {
                        Auth::guard('library_user')->logout();
                        return redirect()->back()->withErrors(['error' => $blockedMessage]);
                    }

                    if (!$user->roles()->exists()) {
                        $user->assignRole('admin_user');
                    }
                      
                    $request->session()->regenerate();
                    $request->session()->flash('show_brand_welcome_splash', true);
                    return redirect()->intended(route('library.home'));
                } else {
                    // attempt() never finds soft-deleted rows, so a deleted
                    // library/staff account would otherwise get "Invalid email
                    // or password". Show the deleted message only when the
                    // password actually matches.
                    $deletedAccount = \App\Models\Library::onlyTrashed()->where('email', $request->email)->first()
                        ?? \App\Models\LibraryUser::onlyTrashed()->where('email', $request->email)->first();
                    if ($deletedAccount && Hash::check($request->password, $deletedAccount->password)) {
                        return redirect()->back()->withErrors(['error' => \App\Models\Library::MSG_DELETED]);
                    }

                    Log::warning('Library user login failed.', ['email' => $request->email, 'ip' => $request->ip()]);
                    return redirect()->back()->withErrors(['error' => 'Invalid username or password. Please try again.']);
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

                // ✅ Attempt login using learner guard
                if (Auth::guard('learner')->attempt($credentials, $remember)) {
                    logoutOtherGuards('learner'); // 🔥 CORE FIX
                    $user = Auth::guard('learner')->user();

                    $blockedMessage = $user->loginBlockedMessage();
                    if (!$blockedMessage) {
                        $parentLib = \App\Models\Library::find($user->library_id);
                        if (!$parentLib || $parentLib->deleted_at !== null || (int)$parentLib->status === 0) {
                            $blockedMessage = 'Library account is no longer active. Please contact support.';
                        }
                    }
                    if ($blockedMessage) {
                        Auth::guard('learner')->logout();
                        return redirect()->back()->withErrors(['error' => $blockedMessage]);
                    }

                    // 🔐 Assign learner role if not already assigned
                    if (!$user->hasRole('learner')) {
                        $user->assignRole('learner');
                    }

                    $request->session()->regenerate();
                    return redirect()->intended(route('learner.home'));
                }

                // attempt() never finds soft-deleted rows. Show the deleted message
                // only when the password actually matches.
                $deletedLearners = \App\Models\Learner::withoutGlobalScopes()
                    ->whereNotNull('deleted_at')
                    ->where('learner_no', $request->learner_no)
                    ->get();
                foreach ($deletedLearners as $deletedLearner) {
                    if ($deletedLearner->password && Hash::check($request->password, $deletedLearner->password)) {
                        return redirect()->back()->withErrors(['error' => \App\Models\Learner::MSG_DELETED]);
                    }
                }

                return redirect()->back()->withErrors(['error' => 'Invalid username or password. Please try again.']);
                break;

            default:
                return back()->withErrors(['error' => 'Invalid user type selected.']);
        }
    }

    /**
     * Log the user out of the application across all web guards.
     */
    public function logout(Request $request)
    {
        $wasLearner = Auth::guard('learner')->check();
        $wasLibrary = Auth::guard('library')->check() || Auth::guard('library_user')->check();
        $wasAdmin = Auth::guard('web')->check();

        foreach (['library', 'library_user', 'learner', 'web'] as $guard) {
            if (Auth::guard($guard)->check()) {
                Auth::guard($guard)->logout();
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($wasLearner) {
            return redirect()->route('login.learner')->with('info', 'You have been logged out successfully.');
        }

        if ($wasLibrary) {
            return redirect()->route('login.library')->with('info', 'You have been logged out successfully.');
        }

        if ($wasAdmin) {
            return redirect()->route('login.administrator')->with('success', 'You have been logged out successfully.');
        }

        return redirect()->route('login.library')->with('info', 'You have been logged out successfully.');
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
