<?php

namespace App\Http\Middleware;

use App\Models\LibraryUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLibraryUserActive
{
    /**
     * A library_user deactivated by the library owner mid-session must stop
     * being able to call the API immediately, not just fail at their next login.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $staff = auth('library_user_api')->user();
        if ($staff instanceof LibraryUser) {
            $parentLibrary = \App\Models\Library::withTrashed()->find($staff->library_id);
            $blockedMessage = !$parentLibrary
                ? 'Your account deleted. Please contact our support team for help.'
                : $parentLibrary->accountBlockedMessage();
            if (!$blockedMessage && ($staff->deleted_at !== null || !$staff->status)) {
                $blockedMessage = 'Account deactivated or deleted.';
            }
            if ($blockedMessage) {
                $staff->currentAccessToken()?->delete();

                return response()->json([
                    'status'  => false,
                    'message' => $blockedMessage,
                ], 401);
            }
        }

        $owner = auth('library_api')->user();
        if ($owner instanceof \App\Models\Library) {
            // accountBlockedMessage() lets a never-paid (onboarding) library
            // through, so a freshly registered owner can reach plan selection
            // and payment instead of getting a 401 ("session expired" in the app).
            if ($blockedMessage = $owner->accountBlockedMessage()) {
                $owner->currentAccessToken()?->delete();

                return response()->json([
                    'status'  => false,
                    'message' => $blockedMessage,
                ], 401);
            }
        }

        return $next($request);
    }
}
