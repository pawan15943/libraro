<?php

namespace App\Http\Middleware;

use App\Models\Library;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A library without a valid paid plan can only reach the plan, payment and
 * profile pages. Uses Library::needsPlanSelection(), the same rule as login and
 * the app, so active libraries and libraries still in setup are not affected.
 */
class EnsureLibraryPlanActive
{
    private const ALLOWED = [
        'library.home',
        'library.master.account',
        'library.myplan',
        'library.transaction',
        'library.payment.*',
        'library.profile.update',
        'library.settings',
        'library.feedback*',
        'library.video-training',
        'library.how-to-use',
        'library.daily-popup*',
        'library.redeem',
        'referral.dashboard',
        'subscriptions.*',
        'payment.show',
        'payment.store',
        'profile',
        'change-password',
        'change.password',
        'list.notification',
        'notifications.markAsRead',
        'notifications.markAsUnread',
        'notifications.markAllAsRead',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $staff = Auth::guard('library_user')->user();
        $library = Auth::guard('library')->user()
            ?? ($staff ? Library::find($staff->library_id) : null);

        if (! $library || ! $library->needsPlanSelection() || (! $staff && $request->routeIs(...self::ALLOWED))) {
            return $next($request);
        }

        $message = $staff ? Library::MSG_STAFF_NO_PLAN : 'Please buy or renew your plan to continue.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => false, 'success' => false, 'error' => $message, 'message' => $message], 403);
        }

        // Staff cannot buy a plan, so they go back to login, as at a fresh login.
        if ($staff) {
            Auth::guard('library_user')->logout();

            return redirect()->route('login.library')->withErrors(['error' => $message]);
        }

        return redirect()->route('subscriptions.choosePlan')->with('error', $message);
    }
}
