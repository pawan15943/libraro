<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureAdminUserActive;
use App\Models\User;
use App\Services\Admin\AdminLoginService;
use App\Services\AdminAccessService;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/** "Login security" page: every admin manages their own password and 2-step login, and sees recent logins. */
class LoginSecurityController extends Controller
{
    private const SETUP = 'admin_2fa_setup';

    public function __construct(private AdminLoginService $login)
    {
    }

    /** For admin-session.js: time left and a fresh form token (the old one dies when the admin logs in again in another tab). */
    public function session(Request $request)
    {
        return response()->json(['left' => EnsureAdminUserActive::secondsLeft($request), 'token' => csrf_token()])->header('Cache-Control', 'no-store');
    }

    public function index(Request $request)
    {
        $user = $this->me();
        $super = $user->hasRole(AdminAccessService::SUPERADMIN_ROLE);
        $ready = AdminLoginService::ready();
        $secret = $ready && ! $user->hasTwoFactor() ? $request->session()->get(self::SETUP) : null;

        return view('administrator.security.index', [
            'user' => $user,
            'super' => $super,
            'ready' => $ready,
            'secret' => $secret,
            'qr' => $secret ? QrCode::format('svg')->size(176)->margin(1)->generate(Totp::uri($secret, $user->email)) : null,
            'codes' => $request->session()->get('recovery_codes'),
            'logs' => $ready ? DB::table('admin_login_logs')->when(! $super, fn ($q) => $q->where('user_id', $user->id))->orderByDesc('id')->limit(50)->get() : collect(),
            'others' => $ready && $super ? User::whereNotNull('two_factor_confirmed_at')->where('id', '!=', $user->id)->orderBy('name')->get() : collect(),
        ]);
    }

    public function start(Request $request)
    {
        abort_unless(AdminLoginService::ready(), 404);
        if (! $this->me()->hasTwoFactor()) {
            $request->session()->put(self::SETUP, Totp::secret());
        }

        return redirect()->route('admin.security');
    }

    public function cancel(Request $request)
    {
        $request->session()->forget(self::SETUP);

        return redirect()->route('admin.security');
    }

    public function enable(Request $request)
    {
        $user = $this->me();
        $secret = $request->session()->get(self::SETUP);
        if (! $secret || $user->hasTwoFactor()) {
            return redirect()->route('admin.security');
        }
        $this->checkPassword($request, $user, 'enable_password');
        $request->validate(['code' => 'required|string|max:10'], ['code.required' => 'Enter the 6-digit code from the app.']);
        if (Totp::match($secret, preg_replace('/\s+/', '', $request->input('code'))) === null) {
            throw ValidationException::withMessages(['code' => 'That code is not right. Check that the phone\'s time is set automatically.']);
        }

        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()]);
        $user->setRememberToken(\Illuminate\Support\Str::random(60));
        $codes = $this->login->newRecoveryCodes($user);
        $request->session()->forget(self::SETUP);
        $this->keepThisSession($request, $user);

        return redirect()->route('admin.security')->with('success', '2-step login is on.')->with('recovery_codes', $codes);
    }

    public function recovery(Request $request)
    {
        $user = $this->me();
        abort_unless($user->hasTwoFactor(), 404);
        $this->checkPassword($request, $user, 'twofa_password');

        return redirect()->route('admin.security')->with('success', 'New recovery codes are ready. The old ones no longer work.')
            ->with('recovery_codes', $this->login->newRecoveryCodes($user));
    }

    public function disable(Request $request)
    {
        $user = $this->me();
        abort_unless($user->hasTwoFactor(), 404);
        $this->checkPassword($request, $user, 'twofa_password');
        $user->clearTwoFactor();
        $this->keepThisSession($request, $user);

        return redirect()->route('admin.security')->with('success', '2-step login is off.');
    }

    /** Super admin: a colleague lost the phone and the recovery codes. */
    public function disableFor(Request $request, $id)
    {
        $this->checkPassword($request, $this->me(), 'others_password');
        $other = User::findOrFail($id);
        $other->clearTwoFactor();

        return redirect()->route('admin.security')->with('success', "2-step login is off for {$other->name}.");
    }

    public function password(Request $request)
    {
        $user = $this->me();
        $this->checkPassword($request, $user, 'current_password');
        $request->validate(
            ['new_password' => ['required', 'confirmed', 'different:current_password', ...AdminLoginService::passwordRule()]],
            ['new_password.required' => 'Enter the new password.', 'new_password.confirmed' => 'The two new passwords do not match.', 'new_password.different' => 'The new password must be different from the current one.']
        );
        $user->password = Hash::make($request->input('new_password'));
        $user->save();
        $this->keepThisSession($request, $user);

        return redirect()->route('admin.security')->with('success', 'Password changed. All your other devices were logged out.');
    }

    private function me(): User
    {
        return Auth::guard('web')->user();
    }

    private function keepThisSession(Request $request, User $user): void
    {
        $request->session()->regenerate();
        $request->session()->put('admin_remember', false);
        AdminLoginService::stampSession($request, $user);
    }

    /** A borrowed or stolen session must not be enough to change the login; 5 wrong tries per 15 minutes. */
    private function checkPassword(Request $request, User $user, string $field): void
    {
        $key = 'adm-confirm:' . $user->id;
        $value = $request->input($field);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([$field => 'Too many wrong passwords. Please try again after ' . max(1, (int) ceil(RateLimiter::availableIn($key) / 60)) . ' minute(s).']);
        }
        if (! is_string($value) || $value === '' || strlen($value) > 200 || ! Hash::check($value, $user->password)) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages([$field => 'The current password is not right.']);
        }
        RateLimiter::clear($key);
    }
}
