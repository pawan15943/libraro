<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * staff.can:Edit Seat,Learners Edit — a library staff user needs any one of the
 * permissions. The library owner is not limited here.
 */
class StaffPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (! Auth::guard('library_user')->check()) {
            return $next($request);
        }

        foreach ($permissions as $permission) {
            if (Gate::allows('has-permission', $permission)) {
                return $next($request);
            }
        }

        $message = 'You do not have permission to perform this action.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => false, 'success' => false, 'error' => $message, 'message' => $message], 403);
        }

        return redirect()->back()->with('error', $message);
    }
}
