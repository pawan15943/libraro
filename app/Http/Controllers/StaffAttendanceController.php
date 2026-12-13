<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\LibraryUser;
use App\Models\StaffAttendance;
use App\Services\StaffAttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Staff attendance (docs/STAFF_ATTENDANCE.md).
 *  - Owner: shows the rolling QR (qr, qrToken) and reads the records of every staff member (records).
 *  - Staff: scans that QR from their own login (my, scan) and reads their own log (my).
 */
class StaffAttendanceController extends Controller
{
    public function __construct(private StaffAttendanceService $service)
    {
    }

    /* ---------------------------------------------------------------- owner */

    public function qr()
    {
        if ($redirect = $this->ownerOnly()) {
            return $redirect;
        }
        $branchId = (int) getCurrentBranch();
        $branch = Branch::withoutGlobalScopes()->find($branchId);
        $token = $branchId ? StaffAttendanceService::qrToken($branchId) : null;
        $board = $this->todayBoard($branchId);

        return view('staff-attendance.qr', [
            'branch' => $branch,
            'today' => $board,
            'stats' => $this->boardStats($board, $branchId),
            'svg' => $token ? $this->qrSvg($token['token']) : null,
            'expiresIn' => $token['expires_in'] ?? StaffAttendanceService::SLOT_SECONDS,
        ]);
    }

    /** New QR every 30 s, plus who has scanned today so the owner's screen updates by itself. */
    public function qrToken()
    {
        if (!Auth::guard('library')->check()) {
            return response()->json(['status' => false, 'message' => __('Only the library owner can show this QR.')], 403);
        }
        $branchId = (int) getCurrentBranch();
        if (!$branchId) {
            return response()->json(['status' => false, 'message' => __('Select a branch first.')], 422);
        }
        $token = StaffAttendanceService::qrToken($branchId);
        $board = $this->todayBoard($branchId);

        return response()->json([
            'status' => true,
            'svg' => $this->qrSvg($token['token']),
            'expires_in' => $token['expires_in'],
            'today' => $board,
            'stats' => $this->boardStats($board, $branchId),
        ]);
    }

    public function records(Request $request)
    {
        if ($redirect = $this->ownerOnly()) {
            return $redirect;
        }
        $libraryId = (int) getLibraryId();
        $branchId = (int) getCurrentBranch();
        [$from, $to] = $this->range($request);

        $staffList = LibraryUser::where('library_id', $libraryId)->orderBy('name')->get(['id', 'name', 'status', 'branch_id']);
        $staffId = (int) $request->input('staff');

        $base = StaffAttendance::withoutGlobalScopes()
            ->where('library_id', $libraryId)
            ->where('branch_id', $branchId)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($staffId, fn ($q) => $q->where('library_user_id', $staffId));

        $rows = (clone $base)
            ->with(['staff:id,name,mobile,status,deleted_at', 'logs'])
            ->orderByDesc('date')->orderBy('in_time')
            ->paginate(40)->withQueryString();

        $branchStaff = $staffList->filter(fn ($s) => (int) $s->status === 1 && StaffAttendanceService::worksInBranch($s, $branchId));
        $presentToday = StaffAttendance::withoutGlobalScopes()->where('library_id', $libraryId)->where('branch_id', $branchId)
            ->whereDate('date', today())->distinct()->count('library_user_id');

        return view('staff-attendance.records', [
            'rows' => $rows,
            'staffList' => $staffList,
            'staffId' => $staffId,
            'from' => $from,
            'to' => $to,
            'stats' => [
                'staff' => $branchStaff->count(),
                'present' => $presentToday,
                'absent' => max(0, $branchStaff->count() - $presentToday),
                'minutes' => $this->totalMinutes(clone $base),
            ],
        ]);
    }

    /* ---------------------------------------------------------------- staff */

    public function my(Request $request)
    {
        $staff = Auth::guard('library_user')->user();
        if (!$staff) {
            return redirect()->route('staff.attendance.qr');
        }
        [$from, $to] = $this->range($request, 30);

        $base = StaffAttendance::withoutGlobalScopes()
            ->where('library_user_id', $staff->id)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()]);

        $days = (clone $base)
            ->with(['logs' => fn ($q) => $q->withoutGlobalScopes()])
            ->orderByDesc('date')->orderByDesc('in_time')
            ->paginate(31)->withQueryString();

        $branchNames = Branch::withoutGlobalScopes()->where('library_id', $staff->library_id)
            ->get(['id', 'name', 'display_name'])->mapWithKeys(fn ($b) => [$b->id => $b->display_name ?: $b->name]);

        $today = StaffAttendance::withoutGlobalScopes()->where('library_user_id', $staff->id)
            ->whereDate('date', today())->orderBy('in_time')->get();

        // average check-in time (first scan of each day) over the range
        $ins = (clone $base)->get(['date', 'in_time'])->groupBy(fn ($r) => $r->date->toDateString())
            ->map(fn ($g) => $g->min('in_time'))->map(fn ($t) => $t->hour * 60 + $t->minute);

        return view('staff-attendance.my', [
            'staff' => $staff,
            'active' => StaffAttendanceService::isActive($staff),
            'days' => $days,
            'today' => $today,
            'branchNames' => $branchNames,
            'from' => $from,
            'to' => $to,
            'stats' => [
                'days' => (clone $base)->distinct()->count('date'),
                'minutes' => $this->totalMinutes(clone $base),
                'avg_in' => $ins->isEmpty() ? null : today()->addMinutes((int) round($ins->avg()))->format('h:i A'),
            ],
        ]);
    }

    public function scan(Request $request)
    {
        $request->validate(['qr' => 'required|string|max:500']);

        $staff = Auth::guard('library_user')->user();
        if (!$staff) {
            return response()->json([
                'status' => false, 'type' => 'error',
                'message' => __('Log in with your staff account to mark attendance.'),
            ], 403);
        }

        $result = $this->service->mark(
            LibraryUser::withTrashed()->find($staff->id) ?? $staff,
            (string) $request->input('qr'),
            $request->ip(),
            (string) $request->userAgent()
        );

        return response()->json($result, $result['code']);
    }

    /* ---------------------------------------------------------------- helpers */

    /** Staff reaching an owner page land on their own attendance page instead. */
    private function ownerOnly()
    {
        if (Auth::guard('library')->check()) {
            return null;
        }

        return redirect()->route('staff.attendance.my');
    }

    private function qrSvg(string $token): string
    {
        $svg = (string) QrCode::format('svg')->size(260)->margin(1)->errorCorrection('M')->generate($token);

        return trim(preg_replace('/^<\?xml[^>]*>/', '', $svg));
    }

    /** Who scanned today in this branch (owner's QR screen), latest scan first. */
    private function todayBoard(int $branchId): array
    {
        return StaffAttendance::withoutGlobalScopes()
            ->with('staff:id,name')
            ->where('library_id', (int) getLibraryId())
            ->where('branch_id', $branchId)
            ->whereDate('date', today())
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn ($r) => [
                'name' => $r->staff->name ?? __('Staff'),
                'in' => $r->in_time->format('h:i A'),
                'out' => $r->out_time?->format('h:i A'),
                'hours' => self::hours($r->workedMinutes()),
            ])->all();
    }

    /** Active staff of the branch, inside now (no out scan yet), checked out, not in yet. */
    private function boardStats(array $board, int $branchId): array
    {
        $active = LibraryUser::where('library_id', (int) getLibraryId())->where('status', 1)->get(['id', 'branch_id'])
            ->filter(fn ($s) => StaffAttendanceService::worksInBranch($s, $branchId))->count();
        $inside = count(array_filter($board, fn ($r) => !$r['out']));
        $out = count($board) - $inside;

        return ['active' => $active, 'inside' => $inside, 'out' => $out, 'waiting' => max(0, $active - count($board))];
    }

    private function totalMinutes($query): int
    {
        return (int) $query->whereNotNull('out_time')->get(['in_time', 'out_time'])
            ->sum(fn ($r) => $r->in_time->diffInMinutes($r->out_time));
    }

    /** 545 → "9:05" (hours:minutes), null stays null. */
    public static function hours(?int $minutes): ?string
    {
        return $minutes === null ? null : sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /** "Ravi Kumar" → "RK" for the avatar. */
    public static function initials(?string $name): string
    {
        return collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
    }

    /** Avatar colour (hue 0–359) from the name; the QR screen's script uses the same formula. */
    public static function hue(?string $name): int
    {
        $h = 0;
        foreach (mb_str_split((string) $name) as $ch) {
            $h = ($h * 31 + mb_ord($ch)) % 360;
        }

        return $h;
    }

    /** @return array{0:Carbon,1:Carbon} from/to dates of the filter, at most a year apart. */
    private function range(Request $request, int $defaultDays = 7): array
    {
        $parse = function ($v) {
            try {
                return $v ? Carbon::createFromFormat('Y-m-d', (string) $v)->startOfDay() : null;
            } catch (\Throwable $e) {
                return null;
            }
        };
        $to = $parse($request->input('to')) ?? today();
        $from = $parse($request->input('from')) ?? $to->copy()->subDays($defaultDays - 1);
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366);
        }

        return [$from, $to];
    }
}
