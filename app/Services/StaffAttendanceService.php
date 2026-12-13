<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Library;
use App\Models\LibraryUser;
use App\Models\StaffAttendance;
use App\Models\StaffAttendanceLog;
use Illuminate\Support\Facades\DB;

/**
 * Staff attendance by QR (docs/STAFF_ATTENDANCE.md).
 *
 * The owner's screen shows a QR that changes every 30 seconds; a staff member scans it from their own
 * panel login. The QR only proves "I am standing in front of this branch right now" — who is scanning
 * comes from the staff session, so a photo of the QR is useless after a minute and nobody can mark
 * attendance for someone else.
 *
 * Tokens look like "LBSTAFF.<base64 of S|branchId|slot|hmac>". They are signed with their own context
 * ("staff|…"), so a staff QR never passes the learner attendance check and a learner QR never passes this one.
 */
class StaffAttendanceService
{
    public const PREFIX = 'LBSTAFF.';

    public const SLOT_SECONDS = 30;

    /** A second scan within this many seconds is treated as the same scan (double tap, shaky camera). */
    public const REPEAT_SECONDS = 60;

    /** @return array{token:string,expires_in:int} */
    public static function qrToken(int $branchId): array
    {
        $slot = self::currentSlot();

        return [
            'token' => self::makeToken($branchId, $slot),
            'expires_in' => self::SLOT_SECONDS - (now()->timestamp % self::SLOT_SECONDS),
        ];
    }

    /** Branch id the QR was made for, or null when it is not a live staff QR. */
    public static function validateToken(string $qr): ?int
    {
        $qr = trim($qr);
        if (!str_starts_with($qr, self::PREFIX)) {
            return null;
        }

        $decoded = base64_decode(substr($qr, strlen(self::PREFIX)), true);
        if ($decoded === false || !preg_match('/^S\|(\d+)\|(\d+)\|([0-9a-f]{64})$/', $decoded, $m)) {
            return null;
        }

        [, $branchId, $slot, $sig] = $m;
        if (!hash_equals(self::sign((int) $branchId, (int) $slot), $sig)) {
            return null;
        }

        // the QR on screen and the one before it are both fine (the phone may read it just as it changes)
        if (abs(self::currentSlot() - (int) $slot) > 1) {
            return null;
        }

        return (int) $branchId;
    }

    /**
     * Marks the scan of $staff. First scan of the day = in, every later scan moves the out time.
     *
     * @return array{status:bool,type:string,message:string,code:int,time?:string}
     */
    public function mark(LibraryUser $staff, string $qr, ?string $ip = null, ?string $userAgent = null): array
    {
        if (!self::isActive($staff)) {
            return self::fail('inactive', __('Your staff account is not active. Please contact the library owner.'), 403);
        }

        if (str_starts_with(trim($qr), self::PREFIX) === false) {
            return self::fail('error', __('This is not the staff attendance QR. Scan the QR on the owner’s Staff Attendance screen.'), 422);
        }

        $branchId = self::validateToken($qr);
        if (!$branchId) {
            return self::fail('expired', __('QR expired. Scan the latest QR on the owner’s screen.'), 422);
        }

        $branch = Branch::withoutGlobalScopes()->whereNull('deleted_at')->find($branchId);
        if (!$branch || (int) $branch->library_id !== (int) $staff->library_id) {
            return self::fail('error', __('This QR belongs to another library.'), 403);
        }

        if (!self::worksInBranch($staff, $branchId)) {
            return self::fail('error', __('You are not assigned to this branch.'), 403);
        }

        return DB::transaction(function () use ($staff, $branchId, $ip, $userAgent) {
            $now = now();

            // one row per staff, branch and day; the lock keeps two quick scans from both becoming "in"
            $row = StaffAttendance::withoutGlobalScopes()
                ->where('library_user_id', $staff->id)
                ->where('branch_id', $branchId)
                ->whereDate('date', $now->toDateString())
                ->lockForUpdate()
                ->first();

            $last = StaffAttendanceLog::withoutGlobalScopes()
                ->where('library_user_id', $staff->id)
                ->orderByDesc('punch_at')
                ->first();
            if ($last && $last->punch_at->diffInSeconds($now) < self::REPEAT_SECONDS) {
                return [
                    'status' => true,
                    'type' => 'repeat',
                    'message' => __('Already marked at :time.', ['time' => $last->punch_at->format('h:i A')]),
                    'code' => 200,
                    'time' => $last->punch_at->format('h:i A'),
                ];
            }

            if (!$row) {
                $row = StaffAttendance::withoutGlobalScopes()->create([
                    'library_id' => $staff->library_id,
                    'branch_id' => $branchId,
                    'library_user_id' => $staff->id,
                    'date' => $now->toDateString(),
                    'in_time' => $now,
                    'punches' => 1,
                ]);
                $type = 'in';
            } else {
                $row->forceFill(['out_time' => $now, 'punches' => $row->punches + 1])->save();
                $type = 'out';
            }

            StaffAttendanceLog::withoutGlobalScopes()->create([
                'library_id' => $staff->library_id,
                'branch_id' => $branchId,
                'library_user_id' => $staff->id,
                'staff_attendance_id' => $row->id,
                'punch_at' => $now,
                'type' => $type,
                'source' => 'QR',
                'ip' => $ip ? substr($ip, 0, 45) : null,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            return [
                'status' => true,
                'type' => $type,
                'message' => $type === 'in'
                    ? __('Check-in marked at :time.', ['time' => $now->format('h:i A')])
                    : __('Check-out marked at :time.', ['time' => $now->format('h:i A')]),
                'code' => 200,
                'time' => $now->format('h:i A'),
            ];
        });
    }

    /** Active = the staff account and its library are both switched on and not deleted. */
    public static function isActive(LibraryUser $staff): bool
    {
        if ((int) $staff->status !== 1 || $staff->deleted_at !== null) {
            return false;
        }
        $library = Library::find($staff->library_id);

        return $library && $library->deleted_at === null && (int) $library->status === 1;
    }

    /** Staff with no branch list work in every branch of their library (same rule as the panel). */
    public static function worksInBranch(LibraryUser $staff, int $branchId): bool
    {
        $branches = array_filter(array_map('intval', (array) ($staff->branch_id ?? [])));

        return $branches === [] || in_array($branchId, $branches, true);
    }

    private static function makeToken(int $branchId, int $slot): string
    {
        return self::PREFIX . base64_encode('S|' . $branchId . '|' . $slot . '|' . self::sign($branchId, $slot));
    }

    private static function sign(int $branchId, int $slot): string
    {
        return hash_hmac('sha256', 'staff|' . $branchId . '|' . $slot, (string) config('app.key'));
    }

    private static function currentSlot(): int
    {
        return intdiv(now()->timestamp, self::SLOT_SECONDS);
    }

    private static function fail(string $type, string $message, int $code): array
    {
        return ['status' => false, 'type' => $type, 'message' => $message, 'code' => $code];
    }
}
