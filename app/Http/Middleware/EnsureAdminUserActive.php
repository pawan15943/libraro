<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin panel (web guard) only: an admin user marked inactive is logged out on
 * the next request, even if they were already signed in when it happened.
 */
class EnsureAdminUserActive
{
    public const INACTIVE_MESSAGE = 'Your account is inactive. Please contact the super admin.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user && isset($user->status) && (int) $user->status === 0) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => self::INACTIVE_MESSAGE], 403);
            }

            return redirect()->route('login.administrator')->withErrors(['error' => self::INACTIVE_MESSAGE]);
        }

        return $next($request);
    }
}
