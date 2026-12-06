<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Learner;
use App\Models\LearnerDetail;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonPeriod;


class AttendanceService
{
    private const QR_SLOT_SECONDS = 30;
    private const QR_STATIC_SLOT = 'download';

    public static function attendanceQrTokens(int $branchId): array
    {
        $branch = Branch::with('library')->find($branchId);
        $libName = $branch?->library?->library_name ?? ($branch?->display_name ?? ($branch?->name ?? ''));
        $learnerAppQrKey = function_exists('generateLearnerProfileQrKey')
            ? generateLearnerProfileQrKey($libName)
            : '';

        $slot = self::currentQrSlot();

        return [
            'primary'      => $learnerAppQrKey . self::makeQrToken($branchId, (string) $slot),
            'fallback'     => $learnerAppQrKey . self::makeQrToken($branchId, (string) ($slot + 1)),
            'for_download' => $learnerAppQrKey . self::makeQrToken($branchId, self::QR_STATIC_SLOT),
            'expires_in'   => self::QR_SLOT_SECONDS,
        ];
    }

    /**
     * Fixed attendance QR for printing and affixing in the library. Same token as
     * attendanceQrTokens()['for_download']: it never expires, while the 30-second
     * rolling QR on the kiosk keeps working alongside it.
     */
    public static function staticAttendanceQrToken(int $branchId): string
    {
        return self::attendanceQrTokens($branchId)['for_download'];
    }

    /** Sharp PNG (base64) of a QR code via BaconQrCode + GD, safe for dompdf. */
    public static function qrPngBase64(string $text, int $scale = 10): string
    {
        $matrix = \BaconQrCode\Encoder\Encoder::encode($text, \BaconQrCode\Common\ErrorCorrectionLevel::M())->getMatrix();
        $w = $matrix->getWidth();
        $h = $matrix->getHeight();
        $quietZone = 2;

        $img = imagecreatetruecolor(($w + $quietZone * 2) * $scale, ($h + $quietZone * 2) * $scale);
        $white = imagecolorallocate($img, 255, 255, 255);
        $ink = imagecolorallocate($img, 22, 23, 27);
        imagefilledrectangle($img, 0, 0, imagesx($img), imagesy($img), $white);

        for ($y = 0; $y < $h; ++$y) {
            for ($x = 0; $x < $w; ++$x) {
                if ($matrix->get($x, $y) === 1) {
                    $sx = ($x + $quietZone) * $scale;
                    $sy = ($y + $quietZone) * $scale;
                    imagefilledrectangle($img, $sx, $sy, $sx + $scale - 1, $sy + $scale - 1, $ink);
                }
            }
        }

        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        return base64_encode($png);
    }

    /** Branch logo as base64 PNG for PDFs, or null when missing/unreadable. */
    public static function branchLogoBase64(?Branch $branch): ?string
    {
        $path = $branch && $branch->library_logo ? public_path(ltrim($branch->library_logo, '/')) : null;
        if (!$path || !is_file($path) || !($im = @imagecreatefromstring(file_get_contents($path)))) {
            return null;
        }

        ob_start();
        imagepng($im);
        $png = ob_get_clean();
        imagedestroy($im);

        return base64_encode($png);
    }

    public static function validateQrToken(string $qrToken): int|false
    {
        $token = trim($qrToken);
        if (empty($token)) {
            return false;
        }

        // The QR is "<encrypted learner-app key><base64 token>". The key's base64 padding depends on
        // the library name ("==", "=" or none), so splitting at the first "=" broke many libraries.
        // The token is a whole base64 block at the end: try each 4-char tail (counted from the end, as
        // the key may start with a space that trim() dropped); the signature picks the right one.
        $parts = null;
        for ($n = 4, $len = strlen($token); $n <= $len; $n += 4) {
            $decoded = base64_decode(substr($token, -$n), true);
            if ($decoded === false || substr_count($decoded, '|') !== 2) {
                continue;
            }
            $try = explode('|', $decoded);
            if (hash_equals(self::signQrPayload($try[0] . '|' . $try[1]), $try[2])) {
                $parts = $try;
                break;
            }
        }
        if (!$parts) {
            return false;
        }

        [$branchId, $slot] = $parts;

        if ($slot !== self::QR_STATIC_SLOT) {
            $currentSlot = self::currentQrSlot();
            if (abs($currentSlot - (int) $slot) > 1) {
                return false;
            }
        }

        if (!Branch::where('id', $branchId)->exists()) {
            return false;
        }

        return (int) $branchId;
    }

    private static function currentQrSlot(): int
    {
        return (int) floor(now()->timestamp / self::QR_SLOT_SECONDS);
    }

    private static function makeQrToken(int $branchId, string $slot): string
    {
        $payload = $branchId . '|' . $slot;

        return base64_encode($payload . '|' . self::signQrPayload($payload));
    }

    private static function signQrPayload(string $payload): string
    {
        return hash_hmac('sha256', $payload, config('app.key'));
    }

    
public function summary($request)
{
    /*
    |--------------------------------------------------------------------------
    | Default Date Filter
    |--------------------------------------------------------------------------
    */

    if ($request->filled('from_date') && $request->filled('to_date')) {

        $fromDate = $this->parseAttendanceDate($request->from_date);
        $toDate   = $this->parseAttendanceDate($request->to_date);

    } elseif ($request->filled('date')) {

        $fromDate = $this->parseAttendanceDate($request->date);
        $toDate   = $this->parseAttendanceDate($request->date);

    } else {

        $fromDate = Carbon::today()->toDateString();
        $toDate   = Carbon::today()->toDateString();
    }

    /*
    |--------------------------------------------------------------------------
    | Future Date Validation
    |--------------------------------------------------------------------------
    */

    if (
        Carbon::parse($fromDate)->isFuture() ||
        Carbon::parse($toDate)->isFuture()
    ) {
        return response()->json([
            'status' => false,
            'message' => __('Future dates are not allowed')
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Date Range Validation
    |--------------------------------------------------------------------------
    */

    if ($fromDate > $toDate) {

        return response()->json([
            'status' => false,
            'message' => __('From date cannot be greater than To date')
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Branch Filter
    |--------------------------------------------------------------------------
    */

    $branchId = $request->filled('branch_id')
        ? $request->branch_id
        : getCurrentBranch();

    /*
    |--------------------------------------------------------------------------
    | Main Learner Query
    |--------------------------------------------------------------------------
    */

    $query = DB::table('learners')

        ->leftJoin('learner_detail', function ($join) {

            $join->on('learners.id', '=', 'learner_detail.learner_id')
                ->where('learner_detail.id', function ($query) {

                    $query->select('id')
                        ->from('learner_detail as ld')
                        ->whereColumn('ld.learner_id', 'learner_detail.learner_id')
                        ->where('ld.status', 1)
                        ->latest()
                        ->limit(1);
                });
        })

        ->leftJoin(
            'plan_types',
            'learner_detail.plan_type_id',
            '=',
            'plan_types.id'
        )

        ->where('learners.status', 1)

        ->where('learners.library_id', authLibraryId());

    /*
    |--------------------------------------------------------------------------
    | Learner Self-Scope (learner_api)
    |--------------------------------------------------------------------------
    |
    | When a learner is calling (not staff), hard-lock the query to their own
    | row regardless of any learner_id/search/learner_name they send — this
    | runs before the filters below, which can only narrow further, never
    | broaden past this.
    */

    if ($callerLearnerId = auth('learner_api')->id()) {
        $query->where('learners.id', $callerLearnerId);
    }

    /*
    |--------------------------------------------------------------------------
    | Learner Filters
    |--------------------------------------------------------------------------
    */

    if ($request->filled('learner_id')) {

        $query->where('learners.id', $request->learner_id);
    }

    if ($request->filled('learner_name')) {

        $query->where(
            'learners.name',
            'like',
            '%' . $request->learner_name . '%'
        );
    }

    if ($request->filled('search')) {

        $query->where(
            'learners.name',
            'like',
            '%' . $request->search . '%'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Branch Filter
    |--------------------------------------------------------------------------
    */

    if ($branchId) {

        $query->where('learners.branch_id', $branchId);
    }

    /*
    |--------------------------------------------------------------------------
    | Limit
    |--------------------------------------------------------------------------
    */

    $limit = (int) $request->input('limit', 100);

    $limit = $limit > 0 && $limit <= 200
        ? $limit
        : 100;

    /*
    |--------------------------------------------------------------------------
    | Fetch Learners
    |--------------------------------------------------------------------------
    */

    $learners = $query->select(

            'learners.id as learner_id',
            'learners.name',
            'learners.profile_picture',
            'learners.mobile',
            'learners.seat_no',
            'learners.created_at as learner_created_at',

            'plan_types.name as plan_type_name',
            'plan_types.start_time',
            'plan_types.end_time',

            'learner_detail.plan_end_date'
        )

        // Earliest plan_start_date or join_date across ALL of this learner's learner_detail
        // rows (their original join date), not just the current active plan.
        ->addSelect(['first_plan_start_date' => DB::table('learner_detail as ld_first')
            ->selectRaw('MIN(COALESCE(join_date, plan_start_date))')
            ->whereColumn('ld_first.learner_id', 'learners.id')
        ])

        ->latest('learners.id')

        ->limit($limit)

        ->get();

    /*
    |--------------------------------------------------------------------------
    | Create Date Range
    |--------------------------------------------------------------------------
    */

    $dateRange = CarbonPeriod::create($fromDate, $toDate);

    /*
    |--------------------------------------------------------------------------
    | Final Attendance Data
    |--------------------------------------------------------------------------
    */

    $data = collect();

    foreach ($learners as $learner) {

        $rawJoinDate = $learner->first_plan_start_date ?? ($learner->learner_created_at ?? null);
        $learnerJoiningDate = !empty($rawJoinDate)
            ? Carbon::parse($rawJoinDate)->format('Y-m-d')
            : null;

        /*
        |--------------------------------------------------------------------------
        | Clone Date Range
        |--------------------------------------------------------------------------
        |
        | Important because CarbonPeriod gets exhausted in loops
        |
        */

        foreach (CarbonPeriod::create($fromDate, $toDate) as $date) {

            $formattedDate = $date->format('Y-m-d');

            /*
            |--------------------------------------------------------------------------
            | Joining Date Check: Do not show attendance for dates prior to joining_date
            |--------------------------------------------------------------------------
            */
            if ($learnerJoiningDate && $formattedDate < $learnerJoiningDate) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Attendance Query
            |--------------------------------------------------------------------------
            */

            $attendance = DB::table('attendances')

                ->where('learner_id', $learner->learner_id)

                ->whereDate('date', $formattedDate)

                ->first();

            /*
            |--------------------------------------------------------------------------
            | Response Row
            |--------------------------------------------------------------------------
            */

            $data->push([

                'learner_id' => $learner->learner_id,

                'name' => $learner->name,

                'seat_no' => $learner->seat_no,
                'profile_picture' => $learner->profile_picture 
                ? asset($learner->profile_picture) 
                : '',
                'plan_type' => $learner->plan_type_name,

                'plan_end_date' => $learner->plan_end_date
                    ? Carbon::parse($learner->plan_end_date)
                        ->format('Y-m-d')
                    : null,

                'learner_plan_status' => $this->safeLearnerPlanStatus(
                    $learner->plan_end_date,
                    $learner->learner_id
                ),

                'shift_timing' => $this->formatShiftTiming(
                    $learner->start_time,
                    $learner->end_time
                ),

                /*
                |--------------------------------------------------------------------------
                | Always Show Date
                |--------------------------------------------------------------------------
                */

                'attendance_date' => $formattedDate,

                /*
                |--------------------------------------------------------------------------
                | Punch In
                |--------------------------------------------------------------------------
                */

                'punch_in' => (
                    $attendance &&
                    $attendance->in_time
                )
                    ? Carbon::parse($attendance->in_time)
                        ->format('h:i A')
                    : null,

                /*
                |--------------------------------------------------------------------------
                | Punch Out
                |--------------------------------------------------------------------------
                */

                'punch_out' => (
                    $attendance &&
                    $attendance->out_time
                )
                    ? Carbon::parse($attendance->out_time)
                        ->format('h:i A')
                    : null,

                /*
                |--------------------------------------------------------------------------
                | Duration
                |--------------------------------------------------------------------------
                */

                'duration_in_library' => $attendance
                    ? $this->formatAttendanceDuration(
                        $attendance->in_time,
                        $attendance->out_time
                    )
                    : null,

                /*
                |--------------------------------------------------------------------------
                | Attendance Status
                |--------------------------------------------------------------------------
                */

                'attendance_status' => (
                    $attendance &&
                    $attendance->attendance == 1
                )
                    ? 'Present'
                    : 'Absent',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Summary Counts
    |--------------------------------------------------------------------------
    */

    $totalStudents = $data->count();

    $presentStudents = $data
        ->where('attendance_status', 'Present')
        ->count();

    $absentStudents = $data
        ->where('attendance_status', 'Absent')
        ->count();

    /*
    |--------------------------------------------------------------------------
    | Joining Date
    |--------------------------------------------------------------------------
    |
    | Earliest plan_start_date across every learner_detail row for the
    | learner(s) in this result set (their original join date) — not the
    | current active plan's start date. With multiple learners in the
    | result (e.g. a staff bulk view with no learner_id filter), this is
    | the earliest join date among them.
    */

    $joiningDate = $learners->pluck('first_plan_start_date')->filter()->min();

    /*
    |--------------------------------------------------------------------------
    | Final Response
    |--------------------------------------------------------------------------
    */

    return response()->json([

        'status' => true,

        'message' => __('Attendance fetched successfully'),

        'data' => [

            'summary' => [

                'total_members' => $totalStudents,

                'present_members' => $presentStudents,

                'absent_members' => $absentStudents,
            ],

            'joining_date' => $joiningDate
                ? Carbon::parse($joiningDate)->format('Y-m-d')
                : null,

            'filters' => [

                'from_date' => Carbon::parse($fromDate)
                    ->format('d/m/Y'),

                'to_date' => Carbon::parse($toDate)
                    ->format('d/m/Y'),
            ],

            'attendance' => $data
        ]
    ]);
}

public function attendanceLogs($request)
{
    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    $validator = Validator::make($request->all(), [

        'learner_id' => 'required|integer|exists:learners,id',

        'date' => 'required|date_format:Y-m-d',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Validation Error Response
    |--------------------------------------------------------------------------
    */

    if ($validator->fails()) {

        return response()->json([

            'status' => false,

            'message' => __('Validation failed'),

            'errors' => $validator->errors(),

        ], 422);
    }

    try {

        /*
        |--------------------------------------------------------------------------
        | Format Date
        |--------------------------------------------------------------------------
        */

      $date = $request->date;

        /*
        |--------------------------------------------------------------------------
        | Joining Date Check: Do not show logs for dates prior to joining_date
        |--------------------------------------------------------------------------
        */
        $learnerObj = DB::table('learners')
            ->where('id', $request->learner_id)
            ->select('id', 'created_at')
            ->first();

        $firstJoinDate = DB::table('learner_detail')
            ->where('learner_id', $request->learner_id)
            ->selectRaw('MIN(COALESCE(join_date, plan_start_date)) as first_date')
            ->value('first_date');

        $learnerJoinDate = !empty($firstJoinDate)
            ? Carbon::parse($firstJoinDate)->format('Y-m-d')
            : (!empty($learnerObj?->created_at) ? Carbon::parse($learnerObj->created_at)->format('Y-m-d') : null);

        if ($learnerJoinDate && $date < $learnerJoinDate) {
            return response()->json([
                'status'  => true,
                'message' => __('No attendance logs found for dates prior to joining date'),
                'data'    => [
                    'learner_id'   => (int) $request->learner_id,
                    'date'         => $date,
                    'joining_date' => $learnerJoinDate,
                    'logs'         => []
                ]
            ]);
        }

        $logs = DB::table('learner_attendance_logs')

            ->where('learner_id', $request->learner_id)

            ->whereDate('punch_datetime', $date)

            ->orderBy('punch_datetime')

            ->get();

        /*
        |--------------------------------------------------------------------------
        | Empty Logs
        |--------------------------------------------------------------------------
        */

        if ($logs->isEmpty()) {

            return response()->json([

                'status' => true,

                'message' => __('No attendance logs found'),

                'data' => [

                    'learner_id' => $request->learner_id,

                    'date' => $request->date,

                    'logs' => []
                ]
            ]);
        }


        $totalLogs = $logs->count();


        /*
        |--------------------------------------------------------------------------
        | Format Response
        |--------------------------------------------------------------------------
        |
        | Logic:
        |
        | 1st Punch  => IN
        | 2nd Punch  => OUT
        | 3rd Punch  => IN
        | 4th Punch  => OUT
        |
        | Last Punch Always OUT
        |--------------------------------------------------------------------------
        */

        /*
        |--------------------------------------------------------------------------
        | Format Logs
        |--------------------------------------------------------------------------
        */
        $response = $logs

            ->values()

            ->map(function ($row, $index) use ($totalLogs) {

                /*
                |--------------------------------------------------------------------------
                | Punch Type
                |--------------------------------------------------------------------------
                */

                if ($index == ($totalLogs - 1)) {

                    /*
                    |--------------------------------------------------------------------------
                    | Last Punch Always OUT
                    |--------------------------------------------------------------------------
                    */

                    $punchType = 'OUT';

                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | Alternate IN / OUT
                    |--------------------------------------------------------------------------
                    */

                    $punchType = $index % 2 == 0
                        ? 'IN'
                        : 'OUT';
                }

                return [

                    'punch' => $punchType,

                    'punch_time' => Carbon::parse(
                        $row->punch_datetime
                    )->format('h:i A'),

                    'source' => $row->source,

                    'datetime' => Carbon::parse(
                        $row->punch_datetime
                    )->format('Y-m-d h:i A'),
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | First Punch Time
        |--------------------------------------------------------------------------
        */

        $firstPunch = Carbon::parse(
            $logs->first()->punch_datetime
        )->format('h:i A');

        /*
        |--------------------------------------------------------------------------
        | Last Punch Time
        |--------------------------------------------------------------------------
        */

        $lastPunch = Carbon::parse(
            $logs->last()->punch_datetime
        )->format('h:i A');

        /*
        |--------------------------------------------------------------------------
        | Final Response
        |--------------------------------------------------------------------------
        */

        return response()->json([

            'status' => true,

            'message' => __('Attendance logs fetched successfully'),

            'data' => [

                'learner_id' => $request->learner_id,

                'date' => Carbon::parse($date)
                    ->format('Y-m-d'),

                'logs' => $response
            ]
        ]);

    } catch (\Throwable $e) {

        /*
        |--------------------------------------------------------------------------
        | Error Log
        |--------------------------------------------------------------------------
        */

        Log::error('Attendance log error', [

            'message' => $e->getMessage(),

            'line' => $e->getLine(),

            'file' => $e->getFile(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | Error Response
        |--------------------------------------------------------------------------
        */

        return response()->json([

            'status' => false,

            'message' => $e->getMessage(),

            'data' => []

        ], 500);
    }
}

private function parseAttendanceDate($date)
{
    return Carbon::parse($date)->format('Y-m-d');
}

private function formatShiftTiming($startTime, $endTime)
{
    if (!$startTime || !$endTime) {
        return null;
    }

    return $this->formatTime($startTime) . ' to ' . $this->formatTime($endTime);
}

private function formatTime($time)
{
    return Carbon::parse($time)->format('h:i A');
}

private function formatAttendanceDuration($inTime, $outTime)
{
    if (!$inTime || !$outTime) {
        return null;
    }

    $in = Carbon::parse($inTime);
    $out = Carbon::parse($outTime);

    if ($out->lessThan($in)) {
        return null;
    }

    $totalMinutes = $in->diffInMinutes($out);
    $hours = intdiv((int) $totalMinutes, 60);
    $minutes = (int) $totalMinutes % 60;

    return sprintf('%02d:%02d', $hours, $minutes);
}

private function safeLearnerPlanStatus($planEndDate, $learnerId)
{
    if (!$planEndDate) {
        return null;
    }

    try {
        return strip_tags(getUserStatusWithSpan($planEndDate, $learnerId));
    } catch (\Throwable $e) {
        Log::error('Attendance summary plan status error', [
            'learner_id' => $learnerId,
            'message' => $e->getMessage(),
        ]);

        return null;
    }
}

public function processAttendance($learnerId, $branchId, $source)
{
    if (!$branchId) {
        return [
            'status'  => false,
            'type'    => 'error',
            'message' => __('QR expired or invalid'),
            'code'    => 403
        ];
    }

    $learnerDetail = LearnerDetail::where('learner_id', $learnerId)
        ->orderBy('plan_end_date', 'DESC')
        ->first();
    $learner = Learner::where('id', $learnerId)->withTrashed()->select('status', 'frozen_status')->first();

    if ($learner && (int) $learner->frozen_status === 1) {
        return [
            'status'  => false,
            'type'    => 'error',
            'message' => __('Your plan is currently frozen'),
            'code'    => 403
        ];
    }

    if (!$learnerDetail || $learner->status != 1) {
         
        $detail = LearnerDetail::withTrashed()
            ->where('learner_id', $learnerId)
            ->orderBy('plan_end_date', 'DESC')
            ->first();
         \Log::info('processAttendance', [
                'detail' => $detail->id,
                'branchdetail'=>$learnerDetail->branch_id,
                'branch'=> $branchId
               
            ]);
        if ($detail) {
            $operation = DB::table('learner_operations_log')
                ->where('learner_detail_id', $detail->id)
                ->value('operation');

            if ($operation === 'deleteSeat') {
                return [
                    'status'  => false,
                    'type'    => 'error',
                    'message' => __('Your plan has been deleted'),
                    'code'    => 403
                ];
            }

            if ($operation === 'closeSeat') {
                return [
                    'status'  => false,
                    'type'    => 'error',
                    'message' => __('Your plan has been closed'),
                    'code'    => 403
                ];
            }
        }

        return [
            'status'  => false,
            'type'    => 'expired',
            'message' => __('Plan expired'),
            'code'    => 403
        ];
    }

    if ($learnerDetail->branch_id != $branchId) {
        return [
            'status'  => false,
            'type'    => 'error',
            'message' => __('Ohh, it seems like you scanned the wrong library QR code.'),
            'code'    => 403
        ];
    }

    $branch = Branch::where('id', $branchId)
        ->select('extend_days', 'library_id')
        ->first();

    $extendDay = $branch->extend_days;
    $today = Carbon::today();

    $endDate = Carbon::parse($learnerDetail->plan_end_date);

    $diffInDays = $today->diffInDays($endDate, false);

    $inextendDate = $extendDay > 0
        ? $endDate->copy()->addDays($extendDay)
        : $endDate;

    $diffExtendDay = $today->diffInDays($inextendDate, false);

      \Log::info('Process', [
                
                'diffExtendDay' => $diffExtendDay,
                'diffInDays'=>$diffInDays ,
                'request-diffExtendDay'=>$diffExtendDay < 0
            ]);

    if ($diffExtendDay < 0) {
        return [
            'status'  => false,
            'type'    => 'expired',
            'message' => __('Plan expired'),
            'code'    => 403
        ];
    }

    $extension = ($diffInDays < 0 && $diffExtendDay >= 0);

    $date = today();
    $currentTime = now();

    $existingAttendance = Attendance::where('learner_id', $learnerId)
        ->where('date', $date)
        ->first();

    try {
        DB::beginTransaction();

        $data = [
            'learner_id'     => $learnerId,
            'branch_id'      => $branchId,
            'punch_datetime' => $currentTime,
            'source'         => $source
        ];

        $this->logInsert($data);

        if ($existingAttendance) {
            $existingAttendance->out_time = $currentTime;

            if (!$existingAttendance->in_time) {
                $existingAttendance->in_time = $currentTime;
            }

            $existingAttendance->save();
        } else {
            Attendance::create([
                'learner_id' => $learnerId,
                'attendance' => 1,
                'date'       => $date,
                'in_time'    => $currentTime,
                'out_time'   => $currentTime,
                'library_id' => $branch->library_id,
                'branch_id'  => $branchId,
            ]);
        }

        DB::commit();

        return [
            'status'  => true,
            'type'    => $extension ? 'extension' : 'success',
            'message' => __('Thank You! Attendance marked'),
            'code'    => 200
        ];

    } catch (\Throwable $e) {
        DB::rollBack();

        \Log::error('Attendance or log failed', [
            'learner_id' => $learnerId,
            'error'      => $e->getMessage(),
        ]);

        return [
            'status'  => false,
            'type'    => 'error',
            'message' => __('Attendance not marked. Please try again.'),
            'code'    => 500
        ];
    }
}

public function logInsert(array $data): void
{
   $inserted= DB::table('learner_attendance_logs')->insert([
        'learner_id'     => $data['learner_id'],
        'branch_id'      => $data['branch_id'],
        'punch_datetime' => $data['punch_datetime'],
        'source'         => $data['source'],
        'created_at'     => now(),
        
    ]);

     if (!$inserted) {
        throw new \Exception('Attendance log insert failed');
    }
}

/**
 * Where the In / Out punch of each attendance row came from (QR, SCAN or MANUAL), read from
 * learner_attendance_logs at the exact punch time. Rows need learner_id, date, in_time, out_time.
 * Returns [learner_id => ['in' => 'QR'|'SCAN'|'MANUAL'|null, 'out' => ...]].
 */
public function punchSources(iterable $rows, $date): array
{
    $rows = collect($rows)->filter(fn ($r) => !empty($r->in_time) || !empty($r->out_time));
    if ($rows->isEmpty()) {
        return [];
    }

    $logs = DB::table('learner_attendance_logs')
        ->whereIn('learner_id', $rows->pluck('learner_id')->unique()->values())
        ->whereDate('punch_datetime', Carbon::parse($date)->toDateString())
        ->get(['learner_id', 'punch_datetime', 'source'])
        ->groupBy('learner_id');

    $pick = function ($learnerLogs, $time) {
        if (empty($time) || !$learnerLogs) {
            return null;
        }
        $at = Carbon::parse($time)->format('Y-m-d H:i');
        $hits = $learnerLogs->filter(fn ($l) => Carbon::parse($l->punch_datetime)->format('Y-m-d H:i') === $at)->pluck('source')->map(fn ($s) => strtoupper((string) $s));
        if ($hits->isEmpty()) {
            return null;
        }
        // a QR / scanner punch at the same minute wins over a manual one
        return $hits->first(fn ($s) => $s !== 'MANUAL') ?? 'MANUAL';
    };

    $out = [];
    foreach ($rows as $r) {
        $l = $logs->get($r->learner_id);
        $out[$r->learner_id] = ['in' => $pick($l, $r->in_time), 'out' => $pick($l, $r->out_time)];
    }
    return $out;
}

/** QR and scanner punches are the learner's own record: nobody changes them by hand. */
public static function isLockedSource(?string $source): bool
{
    return in_array(strtoupper((string) $source), ['QR', 'SCAN'], true);
}

public function manualAttendance(
    $learnerId,
    $attendance,
    $date,
    $time,
    $timeType,
    $libraryId,
    $branchId
) {

    $learner = Learner::where('id', $learnerId)->withTrashed()->select('frozen_status')->first();
    if ($learner && (int) $learner->frozen_status === 1) {
        throw ValidationException::withMessages([
            'learner_id' => 'Learner plan is currently frozen.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Current Datetime
    |--------------------------------------------------------------------------
    */

    $currentTime = $this->manualPunchDateTime($date, $time);
   

    /*
    |--------------------------------------------------------------------------
    | Find Existing Attendance
    |--------------------------------------------------------------------------
    */

    $attendanceRecord = Attendance::where('learner_id', $learnerId)
        ->whereDate('date', $date)
        ->first();

    // A punch made by QR / scanner is never changed or removed by hand (web panel or app).
    if ($attendanceRecord) {
        $src = $this->punchSources([$attendanceRecord], $date)[$attendanceRecord->learner_id] ?? ['in' => null, 'out' => null];
        $touchesIn = $timeType == 'in' && !empty($attendanceRecord->in_time);
        $touchesOut = ($timeType == 'out' && !empty($attendanceRecord->out_time)) || ($timeType == 'in' && $attendance == 0 && !empty($attendanceRecord->out_time));
        if (($touchesIn && self::isLockedSource($src['in'])) || ($touchesOut && self::isLockedSource($src['out']))) {
            throw ValidationException::withMessages([
                'time_type' => __('This punch was made by QR / scanner and cannot be changed.'),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | IN Time
    |--------------------------------------------------------------------------
    */

    if ($timeType == 'in') {

        if ($attendance == 0) {
            if ($attendanceRecord) {
                $attendanceRecord->update([
                    'in_time' => null,
                    'out_time' => null,
                    'attendance' => 0,
                ]);
            }
            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | Create Attendance
        |--------------------------------------------------------------------------
        */

        if (!$attendanceRecord) {

            Attendance::create([

                'learner_id' => $learnerId,

                'attendance' => 1,

                'date' => $date,

                'in_time' => $currentTime,

                'library_id' => $libraryId,

                'branch_id' => $branchId,
            ]);

        } else {

            /*
            |--------------------------------------------------------------------------
            | Update Existing IN Time
            |--------------------------------------------------------------------------
            */

            $attendanceRecord->update([

                'in_time' => $currentTime,

                'attendance' => 1,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Attendance Log
        |--------------------------------------------------------------------------
        */

        $this->logInsert([

            'learner_id' => $learnerId,

            'branch_id' => $branchId,

            'punch_datetime' => $currentTime,

            'source' => 'MANUAL'
        ]);

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | OUT Time
    |--------------------------------------------------------------------------
    */

    if ($timeType == 'out') {

        if ($attendance == 0) {
            if ($attendanceRecord) {
                $attendanceRecord->update([
                    'out_time' => null,
                ]);
            }
            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | Attendance Must Exist
        |--------------------------------------------------------------------------
        */

        if (!$attendanceRecord) {

            throw ValidationException::withMessages([
                'time_type' => 'Cannot mark OUT before IN attendance',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Update OUT Time
        |--------------------------------------------------------------------------
        */
        

        $attendanceRecord->update([

            'out_time' => $currentTime,

            'attendance' => 1,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Attendance Log
        |--------------------------------------------------------------------------
        */

        $this->logInsert([

            'learner_id' => $learnerId,

            'branch_id' => $branchId,

            'punch_datetime' => $currentTime,

            'source' => 'MANUAL'
        ]);

        return true;
    }

    return false;
}

private function manualPunchDateTime($date, $time)
{
    if (in_array($time, ['in', 'out'])) {
        return now();
    }

    return Carbon::parse($date . ' ' . $time);
}


}
