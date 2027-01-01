<?php

namespace App\Http\Middleware;

use App\Services\Admin\AdminLoginService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin panel (web guard) only. Signs an admin out on the next request when the account was made
 * inactive, its password or 2-step login was changed elsewhere, or nothing was done for 1 hour
 * (unless "Keep me signed in" was ticked). Also adds the browser security headers.
 */
class EnsureAdminUserActive
{
    public const INACTIVE_MESSAGE = 'Your account is inactive. Please contact the super admin.';
    /** A login holds for 1 hour after the last thing the admin did. */
    public const IDLE_SECONDS = 3600;
    /** Asked by the page itself, not by the person: these never make the session longer. */
    private const BACKGROUND = ['crm.reminders.due', 'admin.session'];

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        if ($user) {
            if (isset($user->status) && (int) $user->status === 0) {
                return $this->signOut($request, self::INACTIVE_MESSAGE, 403);
            }

            $session = $request->session();
            if ($guard->viaRemember()) {
                $session->put('admin_remember', true);
                AdminLoginService::stampSession($request, $user);
            }
            if (($stamp = $session->get('admin_stamp')) && ! hash_equals($stamp, $user->loginStamp())) {
                return $this->signOut($request, 'Your login details were changed. Please log in again.', 401);
            }
            if (! $session->get('admin_remember') && ($seen = $session->get('admin_seen')) && time() - $seen > self::IDLE_SECONDS) {
                // background calls are only refused; the page itself is opened next (admin-session.js) and brings the message and the way back
                if ($request->expectsJson() || $request->hasHeader('X-CRM-Partial')) {
                    return response()->json(['status' => false, 'message' => 'Your session has ended. Please log in again.'], 401);
                }

                return $this->signOut($request, 'You were logged out because nothing was done for 1 hour. Please log in again.', 401);
            }
            if (! $stamp) { // signed in before this check existed
                AdminLoginService::stampSession($request, $user);
            } elseif (! $request->routeIs(...self::BACKGROUND)) {
                $session->put('admin_seen', time());
            }
        }

        $response = $next($request);
        self::headers($response);

        return $response;
    }

    /** Seconds until this login ends, or null when "Keep me signed in" was ticked. */
    public static function secondsLeft(Request $request): ?int
    {
        $session = $request->session();

        return $session->get('admin_remember') ? null : max(0, self::IDLE_SECONDS - (time() - (int) $session->get('admin_seen', time())));
    }

    /** No framing by other sites (clickjacking), no guessing of file types, no full admin URLs sent to other sites. */
    public static function headers(Response $response): void
    {
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; object-src 'none'");
    }

    private function signOut(Request $request, string $message, int $status): Response
    {
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['status' => false, 'message' => $message], $status);
        }
        if ($request->isMethod('GET')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('login.administrator')->withErrors(['error' => $message]);
    }
}
