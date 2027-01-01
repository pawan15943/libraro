<?php

namespace App\Services\Admin;

use App\Http\Middleware\EnsureAdminUserActive;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Sign-in to the platform admin panel (web guard) only. Library owners, staff and learners keep
 * their own flow in LoginController.
 *
 * Wrong passwords are counted three ways:
 *   - account + place (this IP, or this browser once it has signed in): 5, then 15 minutes' wait
 *   - one IP over all accounts:   20 an hour (one password tried on many accounts)
 *   - one account over all IPs:   30 an hour (a botnet on one account)
 * A browser that has signed in before skips the last two, so an attacker cannot lock the real admin out.
 */
class AdminLoginService
{
    public const WRONG = 'Invalid email or password.';
    private const PENDING = 'admin_2fa';
    private const PENDING_SECONDS = 300;
    private const DEVICE_COOKIE = 'ax_device';

    public function attempt(Request $request): RedirectResponse
    {
        foreach (['email', 'password', 'company_url', 'remember'] as $name) { // name[]=… would reach the page again as an array
            if (is_array($request->input($name))) {
                $request->merge([$name => '']);
            }
        }
        $request->validate([
            'email' => 'required|string|email|max:191',
            'password' => 'required|string|max:200',
        ], ['email.required' => 'Enter your email.', 'email.email' => 'Enter a valid email.', 'password.required' => 'Enter your password.']);

        $email = Str::lower(trim($request->input('email')));
        $user = User::where('email', $email)->first();
        $device = $this->device($request);
        $known = $user && in_array($user->id, $device['users'], true);

        $place = 'adm-login:p:' . sha1($email . '|' . ($known ? 'd' . $device['id'] : 'i' . $request->ip()));
        $limits = [[$place, 5, 900]];
        if (! $known) {
            $limits[] = ['adm-login:ip:' . $request->ip(), 20, 3600];
            $limits[] = ['adm-login:all:' . sha1($email), 30, 3600];
        }

        // one attempt at a time, so a burst of parallel requests cannot slip past the counters
        $lock = Cache::getStore() instanceof LockProvider ? Cache::lock($place . ':lock', 10) : null;
        try {
            $lock?->block(5);
        } catch (LockTimeoutException $e) {
            return $this->fail($request, 'Too many login attempts at once. Please wait a few seconds and try again.');
        }

        try {
            foreach ($limits as [$key, $max]) {
                if (RateLimiter::tooManyAttempts($key, $max)) {
                    $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

                    return $this->fail($request, "Too many failed login attempts. Please try again after {$minutes} minute(s).");
                }
            }

            // an unknown email costs the same time as a wrong password, so timing does not reveal who has an account
            $right = Hash::check($request->input('password'), $user->password ?? $this->dummyHash());

            // "company_url" is invisible on the page: only bots fill it
            if (! $user || ! $right || $request->filled('company_url')) {
                foreach ($limits as [$key, $max, $seconds]) {
                    RateLimiter::hit($key, $seconds);
                }
                $blocked = RateLimiter::tooManyAttempts($place, 5);
                $this->log($request, $blocked ? 'blocked' : 'failed', $user, $email);

                return $this->fail($request, self::WRONG . ($blocked ? ' Login is now paused for 15 minutes.' : ''));
            }
            RateLimiter::clear($place);
        } finally {
            $lock?->release();
        }

        if (isset($user->status) && (int) $user->status === 0) {
            $this->log($request, 'inactive', $user, $email);

            return $this->fail($request, EnsureAdminUserActive::INACTIVE_MESSAGE);
        }

        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put(self::PENDING, [
                'id' => $user->id, 'stamp' => $user->loginStamp(), 'remember' => $request->boolean('remember'), 'until' => time() + self::PENDING_SECONDS,
            ]);

            return redirect()->route('login.administrator.code');
        }

        return $this->finish($request, $user, $request->boolean('remember'), $known);
    }

    /** The user whose password was right and who still has to give the code, or null. */
    public function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::PENDING);
        if (! is_array($pending) || $pending['until'] < time()) {
            $request->session()->forget(self::PENDING);

            return null;
        }
        $user = User::find($pending['id']);

        return $user && $user->hasTwoFactor() && hash_equals($pending['stamp'], $user->loginStamp())
            && (! isset($user->status) || (int) $user->status === 1) ? $user : null;
    }

    public function attemptCode(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login.administrator')->withErrors(['error' => 'The login took too long. Please enter your password again.']);
        }
        if (is_array($request->input('code'))) {
            $request->merge(['code' => '']);
        }
        $request->validate(['code' => 'required|string|max:20'], ['code.required' => 'Enter the code.']);

        if (! $this->codeIsRight($user, $request->input('code'), $error)) {
            $this->log($request, 'wrong_code', $user, $user->email);

            return back()->withErrors(['code' => $error]);
        }

        $remember = (bool) $request->session()->pull(self::PENDING)['remember'];

        return $this->finish($request, $user, $remember, in_array($user->id, $this->device($request)['users'], true));
    }

    /** Checks an app code or a one-time recovery code: 5 tries per 15 minutes, and no code works twice. */
    public function codeIsRight(User $user, string $input, ?string &$error = null): bool
    {
        $key = 'adm-2fa:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $error = 'Too many wrong codes. Please try again after ' . max(1, (int) ceil(RateLimiter::availableIn($key) / 60)) . ' minute(s).';

            return false;
        }
        RateLimiter::hit($key, 900); // counted before checking, cleared when right

        $code = Str::lower(preg_replace('/[\s-]+/', '', $input));
        $right = false;
        if (preg_match('/^\d{6}$/', $code)) {
            $step = Totp::match($user->two_factor_secret, $code);
            $right = $step !== null && Cache::add("adm-2fa-used:{$user->id}:{$step}", 1, 120);
        } elseif (strlen($code) === 10) {
            $right = DB::transaction(function () use ($user, $code) {
                $fresh = User::whereKey($user->id)->lockForUpdate()->first();
                $left = array_values(array_diff($fresh->two_factor_recovery_codes ?? [], [hash('sha256', $code)]));
                if (count($left) === count($fresh->two_factor_recovery_codes ?? [])) {
                    return false;
                }
                $fresh->forceFill(['two_factor_recovery_codes' => $left])->save();

                return true;
            });
        }

        if ($right) {
            RateLimiter::clear($key);
        } else {
            $error = 'That code is not right, or was already used.';
        }

        return $right;
    }

    /** New recovery codes: the plain codes are returned once, only their hashes are stored. */
    public function newRecoveryCodes(User $user): array
    {
        $plain = [];
        for ($i = 0; $i < 8; $i++) {
            $plain[] = bin2hex(random_bytes(5));
        }
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $plain)])->save();

        return array_map(fn ($c) => substr($c, 0, 5) . '-' . substr($c, 5), $plain);
    }

    /** Marks this session as signed in with the user's current password and 2-step setting. */
    public static function stampSession(Request $request, User $user): void
    {
        $request->session()->put('admin_stamp', $user->loginStamp());
        $request->session()->put('admin_seen', time());
    }

    public static function passwordRule(): array
    {
        return ['string', 'max:200', Password::min(10)->letters()->numbers(), function ($attribute, $value, $fail) {
            $plain = preg_replace('/[^a-z]/', '', Str::lower((string) $value));
            if (in_array($plain, ['password', 'admin', 'superadmin', 'libraro', 'libraroadmin', 'welcome', 'qwerty', 'qwertyuiop', 'abc', 'test', 'india'], true)) {
                $fail('This password is too easy to guess. Please choose another one.');
            }
        }];
    }

    private function finish(Request $request, User $user, bool $remember, bool $known): RedirectResponse
    {
        Auth::guard('web')->login($user, $remember);
        logoutOtherGuards('web');
        $request->session()->regenerate();
        self::stampSession($request, $user);
        $request->session()->put('admin_remember', $remember);

        $device = $this->device($request);
        $device['users'] = array_slice(array_values(array_unique([...$device['users'], $user->id])), -20);
        Cookie::queue(self::DEVICE_COOKIE, json_encode($device), 60 * 24 * 180, null, null, null, true, false, 'lax');

        $this->log($request, $known ? 'ok' : 'ok_new', $user, $user->email);

        return redirect()->intended(route('home'));
    }

    /** Browsers that signed in before carry an encrypted cookie with the admin ids they belong to. */
    private function device(Request $request): array
    {
        $data = json_decode((string) $request->cookie(self::DEVICE_COOKIE), true);

        return is_array($data) && isset($data['id'], $data['users']) && is_array($data['users']) ? $data : ['id' => Str::random(20), 'users' => []];
    }

    private function dummyHash(): string
    {
        return Cache::rememberForever('adm-login:dummy', fn () => Hash::make(Str::random(40)));
    }

    private function fail(Request $request, string $message): RedirectResponse
    {
        return redirect()->route('login.administrator')->withInput($request->only('email', 'remember'))->withErrors(['error' => $message]);
    }

    private function log(Request $request, string $result, ?User $user, string $email): void
    {
        try {
            DB::table('admin_login_logs')->insert([
                'user_id' => $user?->id, 'email' => $email, 'result' => $result, 'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''), 'created_at' => now(),
            ]);
            if (random_int(1, 50) === 1) {
                DB::table('admin_login_logs')->where('created_at', '<', now()->subDays(180))->delete();
            }
        } catch (\Throwable $e) {
            Log::warning('Admin login log not written: ' . $e->getMessage()); // the table may not exist yet; never stop a login for it
        }
    }

    public static function ready(): bool
    {
        return Schema::hasColumn('users', 'two_factor_confirmed_at') && Schema::hasTable('admin_login_logs');
    }
}
