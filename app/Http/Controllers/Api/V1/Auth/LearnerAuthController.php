<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\Learner;
use App\Services\LearnerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

use Illuminate\Support\Facades\Schema;

class LearnerAuthController extends Controller
{
    /**
     * Learner self-service login
     *
     * Identifies learner by UID (Learner No) or Email, authenticated with Mobile number.
     * Enforces single-device login by revoking previous tokens and requires device-type
     * and device-token in request headers.
     */
    public function login(Request $request)
    {
        $identifierInput = trim($request->input('identifier', $request->input('uid', '')));
        $passwordInput   = trim($request->input('password', $request->input('mobile', '')));

        if (empty($identifierInput) || empty($passwordInput)) {
            return response()->json([
                'status'  => false,
                'message' => 'Identifier (UID or Email) and Password (Mobile) are required.',
            ], 422);
        }

        // Support device credentials from headers or request body deviceInfo
        $deviceInfo  = $request->input('deviceInfo', []);
        $deviceType  = $request->header('X-Platform')
            ?? $request->header('Platform')
            ?? $request->header('device-type') 
            ?? $request->header('device_type') 
            ?? $request->header('Device-Type')
            ?? ($deviceInfo['osVersion'] ?? 'android');

        $deviceToken = $request->header('X-Device-Id')
            ?? $request->header('device-token') 
            ?? $request->header('device_token') 
            ?? $request->header('Device-Token')
            ?? ($deviceInfo['deviceId'] ?? ($deviceInfo['fcmToken'] ?? null));

        $encryptedUid    = encryptData($identifierInput);
        $encryptedMobile = encryptData($passwordInput);

        $learner = Learner::withoutGlobalScopes()
            ->where(function ($q) use ($passwordInput, $encryptedMobile) {
                $q->where('mobile', $encryptedMobile)
                  ->orWhere('mobile', $passwordInput);
            })
            ->where(function ($q) use ($identifierInput, $encryptedUid) {
                $q->where('learner_no', $identifierInput)
                  ->orWhere('email', $encryptedUid)
                  ->orWhere('email', $identifierInput);
            })
            // Same learner may have an old deleted/inactive record: prefer the active one.
            ->orderByRaw('deleted_at IS NOT NULL, status = 1 DESC, id')
            ->first();

        // Fallback for bcrypt hashed password
        if (!$learner) {
            $candidate = Learner::withoutGlobalScopes()
                ->where(function ($q) use ($identifierInput, $encryptedUid) {
                    $q->where('learner_no', $identifierInput)
                      ->orWhere('email', $encryptedUid)
                      ->orWhere('email', $identifierInput);
                })
                ->orderByRaw('deleted_at IS NOT NULL, status = 1 DESC, id')
                ->first();

            if ($candidate && $candidate->password && Hash::check($passwordInput, $candidate->password)) {
                $learner = $candidate;
            }
        }

        if (!$learner) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid username or password. Please try again.'
            ], 200);
        }

        if ($blockedMessage = $learner->loginBlockedMessage()) {
            return response()->json([
                'status'  => false,
                'message' => $blockedMessage,
            ], 200);
        }

        // Check if parent library is deleted or inactive
        $parentLibrary = \App\Models\Library::find($learner->library_id);
        if (!$parentLibrary || $parentLibrary->deleted_at !== null || (int)$parentLibrary->status !== 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Library account is no longer active. Please contact support.',
            ], 200);
        }

        // App verification & Pro Plan check for Learner's Library
        $libraryId = $learner->library_id ?? null;
        if (!$libraryId && $learner->branch_id) {
            $libraryId = \App\Models\Branch::where('id', $learner->branch_id)->value('library_id');
        }

        $libraryRecord = $libraryId ? \App\Models\Library::find($libraryId) : null;
        $isAppVerified = $libraryRecord ? (bool) $libraryRecord->is_app_verified : false;
        $isYearlyPro = $libraryRecord ? $libraryRecord->isAppPlanEligible() : false;

        if ($isAppVerified) {
            $appVerificationStatus = 'VERIFIED';
        } elseif (!$isYearlyPro) {
            $appVerificationStatus = 'NOT_ELIGIBLE';
        } else {
            $appVerificationStatus = 'VERIFICATION_REQUIRED';
        }

        if (!$isYearlyPro) {
            return response()->json([
                'status'                  => false,
                'is_yearly_pro'           => false,
                'is_app_verified'         => false,
                'app_verification_status' => 'NOT_ELIGIBLE',
                'message'                 => 'Your library is not eligible to use this App. Please contact your library.',
            ], 200);
        }

        // Single device login enforcement: revoke all previous tokens for this learner.
        // Only after every check has passed, so a refused login keeps the existing session.
        $learner->tokens()->delete();

        // Record or update device token mapping if device token provided
        if ($deviceToken) {
            \DB::table('device_tokens')->updateOrInsert(
                [
                    'user_id'   => $learner->id,
                    'user_type' => get_class($learner),
                    'guard_name'=> 'learner_api',
                ],
                [
                    'device_id'   => $deviceToken,
                    'device_type' => $deviceType,
                    'updated_at'  => now(),
                    'created_at'  => now(),
                ]
            );
        }

        $token = $learner->createToken('learner_token')->plainTextToken;

        $branch = \App\Models\Branch::where('id', $learner->branch_id)->select('id', 'name', 'library_address as address')->first();

        $nameParts = explode(' ', trim($learner->name ?? ''));
        $firstName = $nameParts[0] ?? $learner->name;

        return response()->json([
            'status'                  => true,
            'message'                 => 'Login successful.',
            'token'                   => $token,
            'is_app_verified'         => $isAppVerified,
            'is_yearly_pro'           => true,
            'app_verification_status' => $appVerificationStatus,
            'data'    => [
                'accessToken' => $token,
                'tokenType'   => 'Bearer',
            ],
        ], 200);
    }

    public function logout(Request $request)
    {
        $user = $request->user('learner_api');

        if ($user) {
            // Revoke all tokens across all devices
            $user->tokens()->delete();

            // Clear device token mapping
            \DB::table('device_tokens')
                ->where('user_id', $user->id)
                ->where('guard_name', 'learner_api')
                ->delete();
        }

        return response()->json([
            'status'  => true,
            'message' => 'You have been logged out successfully.',
        ], 200);
    }

    public function setting()
    {
        return response()->json([
            'status'  => true,
            'message' => 'Learner settings fetched successfully.',
            'data'    => [
                'android_version'      => (string) config('app.learner_min_versions.android', '1.0.0'),
                'ios_version'          => (string) config('app.learner_min_versions.ios', '1.0.0'),
                'force_update'         => filter_var(config('app.learner_force_update', false), FILTER_VALIDATE_BOOLEAN),
                'privacy_policy'       => 'https://www.libraro.in/privacy-policy',
                'terms_and_conditions' => 'https://www.libraro.in/terms-and-condition',
                'delete_account_url'   => url('delete-account/learner'),
                'support_email'        => ['support@libraro.in'],
                'support_number'       => ['+91-8114479678'],
                'web_url'              => 'https://www.libraro.in',
                'youtube'              => 'https://www.youtube.com/@Libraroindia',
                'linkedin'             => 'https://www.linkedin.com/in/libraro/',
                'instagram'            => 'https://www.instagram.com/libraro.in/',
                'facebook'             => 'https://www.facebook.com/libraro.in',
                'whatsapp'             => 'https://wa.me/+918114479678',
                'isMaintenance'        => filter_var(env('APP_LEARNER_MAINTENANCE') ?? config('app.is_maintenance', false), FILTER_VALIDATE_BOOLEAN),
                'attendance_sounds' => \App\Services\AttendanceService::soundUrls(),
            ]
        ], 200);
    }

    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'old_password' => 'required',
            'new_password' => 'required|min:6',
        ], [
            'old_password.required' => 'Current password / mobile number is required.',
            'new_password.required' => 'New password / mobile number is required.',
            'new_password.min'      => 'New password must be at least 6 characters.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $learner = auth('learner_api')->user() ?? $request->user('learner_api');

        if (!$learner) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated learner session.',
            ], 401);
        }

        $oldPassword = trim($request->old_password);
        $newPassword = trim($request->new_password);

        $decryptedMobile = decryptData($learner->mobile);
        $matchesCurrent = ($decryptedMobile == $oldPassword) 
            || ($learner->mobile == $oldPassword)
            || ($learner->password && Hash::check($oldPassword, $learner->password))
            || (Schema::hasColumn('learners', 'original_password') && $learner->original_password == $oldPassword);

        if (!$matchesCurrent) {
            return response()->json([
                'status'  => false,
                'message' => 'The old password / mobile number provided is incorrect.',
            ], 422);
        }

        if ((int) $learner->status !== 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Your account is not active. Please contact your library.',
            ], 200);
        }

        // Update learner password & mobile
        $learner->mobile   = encryptData($newPassword);
        $learner->password = Hash::make($newPassword);
        if (Schema::hasColumn('learners', 'original_password')) {
            $learner->original_password = $newPassword;
        }
        $learner->save();

        // Revoke all existing tokens for security
        $learner->tokens()->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Password reset successfully. Please login with your new credentials.',
        ], 200);
    }
}
