<?php

use App\Http\Controllers\LearnerController;
use App\Models\Branch;
use App\Models\Floor;
use App\Models\Hour;
use App\Models\Learner;
use App\Models\LearnerDetail;
use App\Models\LearnerTransaction;
use App\Models\LearnerTransactionActivity;
use Illuminate\Support\Facades\Log;
use App\Models\Library;
use App\Models\Subscription;
use App\Models\LibraryTransaction;
use App\Models\LibraryUser;
use App\Models\NotificationChannelSetting;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use App\Models\PlanPrice;
use App\Models\Plan;
use App\Models\PlanType;
use App\Services\SeatSlotQuery;
use App\Models\Setting;
use Carbon\Carbon;

if (!function_exists('alreadyRenewed')) {

    function alreadyRenewed($learnerId, $precomputedResult = null)
    {
        if ($precomputedResult !== null) {
            return $precomputedResult;
        }

        // Same rule as LearnerLifecycleService::shouldShowRenewOption() (inverted) -
        // a queued future plan (status 0, plan_start_date in the future) means the
        // learner has already been renewed, regardless of how many detail rows exist.
        return LearnerDetail::where('learner_id', $learnerId)
            ->where('status', 0)
            ->whereDate('plan_start_date', '>', now())
            ->exists();
    }
}


if (!function_exists('generateLibraryCode')) {
    function generateLibraryCode() {
        $prefix = "LB";
        $lastLibrary = Library::orderBy('id', 'DESC')
                              ->whereNotNull('library_no')
                              ->lockForUpdate()
                              ->first();
                              
        if ($lastLibrary) {
            
            $lastNumber = intval(substr($lastLibrary->library_no, 2)); 
            $newNumber = $lastNumber + 1;
            $randomNumber = str_pad($newNumber, 6, '0', STR_PAD_LEFT); 
        } else {
            $randomNumber = '000001';
        }
    
        return $prefix . $randomNumber;
    }
}
if (!function_exists('logoutOtherGuards')) {
    /**
     * Logs out the other guards of the same portal only (library owner vs staff).
     * Admin, library and learner portals have separate sessions
     * (App\Http\Middleware\UsePortalSession) and never log each other out.
     */
    function logoutOtherGuards(string $currentGuard): void
    {
        $portal = \App\Http\Middleware\UsePortalSession::portalOfGuard($currentGuard);
        $siblings = $portal ? \App\Http\Middleware\UsePortalSession::guards($portal) : [];

        foreach ($siblings as $guard) {
            if ($guard !== $currentGuard && Auth::guard($guard)->check()) {
                $guardInstance = Auth::guard($guard);
                if (method_exists($guardInstance, 'logout')) {
                    $guardInstance->logout();
                }
            }
        }
    }
}

if (!function_exists('currentPortal')) {
    /** Web portal of this request: "admin", "library" or "learner" (see UsePortalSession). */
    function currentPortal(): string
    {
        $portal = request()->attributes->get(\App\Http\Middleware\UsePortalSession::ATTRIBUTE);

        return is_string($portal) ? $portal : \App\Http\Middleware\UsePortalSession::defaultPortal();
    }
}

if (!function_exists('getIdProofName')) {
    function getIdProofName($idProofName)
    {
        return match ((int) $idProofName) {
            1 => 'Aadhar Card',
            2 => 'Driving License',
            3 => 'Other',
            4 => 'Pan Card',
            5 => 'Voter Id',
            default => '',
        };
    }
}

if (!function_exists('getAuthenticatedUser')) {
    function getAuthenticatedUser()
    {
        foreach (['library', 'library_user', 'web', 'learner'] as $guard) {
            if (Auth::guard($guard)->check()) {
                return Auth::guard($guard)->user();
            }
        }

        return null;
    }
}
if (!function_exists('encryptData')) {
    function encryptData($data)
    {
        $key = "gingerth1nksaasT";
        $cipher = "AES-128-CBC";
        $iv_size = openssl_cipher_iv_length($cipher);
        $IV = substr(md5($key), 0, $iv_size);
        $encrypted = openssl_encrypt($data, $cipher, $key, 0, $IV);
        return str_replace(["+", "/"], [" ", "*"], $encrypted);
    }
}

if (!function_exists('decryptData')) {
    function decryptData($data)
    {
        $key = "gingerth1nksaasT";
        $cipher = "AES-128-CBC";
        $iv_size = openssl_cipher_iv_length($cipher);
        $IV = substr(md5($key), 0, $iv_size);
        $data = str_replace([" ", "*"], ["+", "/"], $data);
        $decrypted = openssl_decrypt($data, $cipher, $key, 0, $IV);
        // \Log::info("Decryption Successful: " . $data . " → " . $decrypted);
        return $decrypted;
    }
}

if (!function_exists('generateLearnerProfileQrKey')) {
    /**
     * Requirement 1: Learner App profile API qr_key
     * Encrypted string format: LIBRARO-LibraryName=-
     */
    function generateLearnerProfileQrKey($libraryName)
    {
        $cleanLibraryName = trim((string)$libraryName);
        $rawKey = "LIBRARO-{$cleanLibraryName}=-";
        return encryptData($rawKey);
    }
}

if (!function_exists('generateLibraryAppQrKey')) {
    /**
     * Requirement 2: Library App profile API qr_key
     * Encrypted string format: LIBRARO-LibraryName-LEARNER-LibraryNumber=Attendance=*-
     */
    function generateLibraryAppQrKey($libraryName, $libraryNo)
    {
        $cleanLibraryName = trim((string)$libraryName);
        $cleanLibraryNo   = trim((string)$libraryNo);
        $rawKey = "LIBRARO-{$cleanLibraryName}-LEARNER-{$cleanLibraryNo}=Attendance=*-";
        return encryptData($rawKey);
    }
}

if (!function_exists('generateLearnerQrPayload')) {
    function generateLearnerQrPayload($libraryId, $learnerNo, $mobile = null, $learnerName = null, $libraryNo = null)
    {
        $legacyJson = json_encode([
            'lib_id' => (string)$libraryId,
            'l_no'   => (string)$learnerNo,
            'time'   => time()
        ]);
        $legacyPayload = encryptData($legacyJson);

        $branch = Branch::with('library')->find($libraryId);
        if (!$branch && !empty($learnerNo)) {
            $learner = Learner::where('learner_no', $learnerNo)->first();
            if ($learner && $learner->branch_id) {
                $branch = Branch::with('library')->find($learner->branch_id);
            }
        }

        $libName = $branch?->library?->library_name ?? ($branch?->display_name ?? ($branch?->name ?? ''));
        $libNo   = $libraryNo ?: ($branch?->library?->library_no ?? ($branch?->library_no ?? ''));

        // Requirement 3: Concatenate Library App's qr_key with legacy payload
        $libraryAppQrKey = generateLibraryAppQrKey($libName, $libNo);

        return $libraryAppQrKey . $legacyPayload;
    }
}

if (!function_exists('decryptLearnerQrPayload')) {
    function decryptLearnerQrPayload($encryptedPayload)
    {
        try {
            $payload = trim((string)$encryptedPayload);
            if (empty($payload)) {
                return null;
            }

            // Case A0: Concatenated Payload ($qrKey . $legacyPayload) from generateLearnerQrPayload().
            // The key's base64 padding depends on the library name ("==", "=" or none), so the
            // first "=" is not a reliable split. The legacy part is a whole base64 block at the end:
            // try each 4-char tail (counted from the end, as trim() may have dropped a leading
            // space of the key) until it decrypts to the legacy JSON.
            for ($n = 4, $len = strlen($payload); $n < $len; $n += 4) {
                $tail = decryptData(substr($payload, -$n));
                if (!$tail || $tail[0] !== '{') {
                    continue;
                }
                $decodedTail = json_decode($tail, true);
                if (is_array($decodedTail) && isset($decodedTail['l_no'])) {
                    $head = substr($payload, 0, $len - $n);
                    $decodedTail['qr_key'] = $head;
                    $decodedTail['raw_key'] = decryptData($head);
                    return $decodedTail;
                }
            }

            // Case A: Concatenated Payload ($qrKey . $legacyPayload)
            // e.g. "EpEmUutVpWs8rxenSXKy5vZYvD21PbaHJDmoozB3tCE=..."
            if (preg_match('/^([^=]+=)(.+)$/', $payload, $matches)) {
                $firstPart  = $matches[1];
                $secondPart = $matches[2];

                // Check if second part is valid legacy JSON payload
                $decryptedSecond = decryptData($secondPart);
                if ($decryptedSecond) {
                    $decodedSecond = json_decode($decryptedSecond, true);
                    if (is_array($decodedSecond) && isset($decodedSecond['l_no'])) {
                        $decodedSecond['qr_key'] = $firstPart;
                        $decodedSecond['raw_key'] = decryptData($firstPart);
                        return $decodedSecond;
                    }
                }

                // Or check first part as LIBRARO key
                $decryptedFirst = decryptData($firstPart);
                if ($decryptedFirst && str_starts_with($decryptedFirst, 'LIBRARO')) {
                    $result = decryptLearnerQrPayload($firstPart);
                    if ($result) {
                        return $result;
                    }
                }
            }

            $decryptedRaw = decryptData($payload);
            if (!$decryptedRaw) {
                $decryptedRaw = $payload;
            }

            // 1. JSON payload
            $decoded = json_decode($decryptedRaw, true);
            if (is_array($decoded) && isset($decoded['l_no'])) {
                return $decoded;
            }

            // 2. Structured LIBRARO key (e.g., LIBRARO059001Rahul)
            if (str_starts_with($decryptedRaw, 'LIBRARO') && strlen($decryptedRaw) >= 13) {
                $libPart      = substr($decryptedRaw, 7, 2);
                $mobilePart   = substr($decryptedRaw, 9, 2);
                $learnerNoEnd = substr($decryptedRaw, 11, 2);
                $namePart     = substr($decryptedRaw, 13);

                $learners = Learner::where('learner_no', 'LIKE', '%' . $learnerNoEnd)
                    ->where(function($q) use ($namePart) {
                        if (!empty($namePart)) {
                            $q->where('name', 'LIKE', $namePart . '%');
                        }
                    })
                    ->get();

                $matchedLearner = $learners->first(function($l) use ($mobilePart) {
                    $cleanMobile = preg_replace('/\D/', '', (string)$l->mobile);
                    if (strlen($cleanMobile) > 10) {
                        $cleanMobile = substr($cleanMobile, -10);
                    }
                    $mPart = (strlen($cleanMobile) >= 2)
                        ? $cleanMobile[0] . substr($cleanMobile, -1)
                        : str_pad($cleanMobile, 2, '0', STR_PAD_LEFT);
                    return $mPart === $mobilePart;
                });

                if (!$matchedLearner && $learners->isNotEmpty()) {
                    $matchedLearner = $learners->first();
                }

                if ($matchedLearner) {
                    return [
                        'lib_id'     => (string)$matchedLearner->branch_id,
                        'l_no'       => (string)$matchedLearner->learner_no,
                        'learner_id' => (string)$matchedLearner->id,
                        'raw_key'    => $decryptedRaw,
                    ];
                }

                return [
                    'lib_id'     => '',
                    'l_no'       => $learnerNoEnd,
                    'learner_id' => '',
                    'name'       => $namePart,
                    'raw_key'    => $decryptedRaw,
                ];
            }

            // 3. Fallback direct match with learner_no
            $directLearner = Learner::where('learner_no', $decryptedRaw)->first();
            if ($directLearner) {
                return [
                    'lib_id'     => (string)$directLearner->branch_id,
                    'l_no'       => (string)$directLearner->learner_no,
                    'learner_id' => (string)$directLearner->id,
                    'raw_key'    => $decryptedRaw,
                ];
            }

            return null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('generateLearnerQrKey')) {
    /**
     * Generate encrypted QR key for learner:
     * - Prefix: LIBRARO
     * - Library No: last 2 digits/characters (e.g. LIB05 -> 05)
     * - Learner Mobile: first & last digit (e.g. 9876543210 -> 90)
     * - Learner No: last 2 digits/characters (e.g. LBR-2026-001 -> 01)
     * - Learner Name: first word (e.g. Rahul Sharma -> Rahul)
     * - Encrypted with encryptData()
     *
     * @param string|null $libraryNo
     * @param string|null $mobile
     * @param string|null $learnerNo
     * @param string|null $learnerName
     * @return string
     */
    function generateLearnerQrKey($libraryNo, $mobile, $learnerNo, $learnerName)
    {
        $prefix = 'LIBRARO';

        // 1. Library No (last 2 digits)
        $cleanLibNo = trim((string)$libraryNo);
        $libPart = substr($cleanLibNo, -2);
        if (strlen($libPart) < 2) {
            $libPart = str_pad($libPart, 2, '0', STR_PAD_LEFT);
        }

        // 2. Learner Mobile (first & last digit)
        $cleanMobile = preg_replace('/\D/', '', (string)$mobile);
        if (strlen($cleanMobile) > 10) {
            $cleanMobile = substr($cleanMobile, -10);
        }
        $mobilePart = (strlen($cleanMobile) >= 2)
            ? $cleanMobile[0] . substr($cleanMobile, -1)
            : str_pad($cleanMobile, 2, '0', STR_PAD_LEFT);

        // 3. Learner No (last 2 digits)
        $cleanLearnerNo = trim((string)$learnerNo);
        $learnerNoPart = substr($cleanLearnerNo, -2);
        if (strlen($learnerNoPart) < 2) {
            $learnerNoPart = str_pad($learnerNoPart, 2, '0', STR_PAD_LEFT);
        }

        // 4. Learner Name (first word)
        $nameParts = preg_split('/\s+/', trim((string)$learnerName));
        $namePart = $nameParts[0] ?? '';

        $rawKey = "{$prefix}{$libPart}{$mobilePart}{$learnerNoPart}{$namePart}";

        return encryptData($rawKey);
    }
}

if (!function_exists('decryptLearnerQrKey')) {
    /**
     * Decrypt learner QR key back to raw string.
     *
     * @param string $encryptedKey
     * @return string|null
     */
    function decryptLearnerQrKey($encryptedKey)
    {
        try {
            return decryptData(trim((string)$encryptedKey));
        } catch (\Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('getBranch')) {
    function getBranch()
    {
        static $cache = [];

        $id = getCurrentBranch();
        if ($id === null) {
            return null;
        }

        if (!array_key_exists($id, $cache)) {
            $cache[$id] = Branch::where('id', $id)->first();
        }

        return $cache[$id];
    }
}
if (!function_exists('getLibrary')) {
    function getLibrary()
    {
        static $cache = [];

        $id = getLibraryId();
        if ($id === null) {
            return null;
        }

        if (!array_key_exists($id, $cache)) {
            $cache[$id] = Library::where('id', $id)->first();
        }

        return $cache[$id];
    }
}

if (!function_exists('getLibraryData')) {
    function getLibraryData()
    {
        $id = Session::get('selected_library_id');
        // \Log::info("selected_library_id " . $id);
        if (!$id) {
            return null; // No library selected
        }

        $library = Library::find($id);
        if (!$library) {
            return null; // Invalid library ID
        }

        $plan = Subscription::where('id', $library->library_type)->with('permissions')->first();
        $library_transaction = LibraryTransaction::withoutGlobalScopes()->where('library_id', $library->id)
            ->where('is_paid', 1)
            ->orderBy('created_at', 'DESC')
            ->with('subscriptionPlan')
            ->first();
        $library_all_transaction = LibraryTransaction::withoutGlobalScopes()->where('library_id', $library->id)->with('subscriptionPlan')->get();

        return (object) [
            'library' => $library,
            'plan' => $plan,
            'latest_transaction' => $library_transaction,
            'all_transactions' => $library_all_transaction,
        ];
    }
}

if (!function_exists('getLibraryDataFromId')) {
    function getLibraryDataFromId($id)
    {


        $library = Library::find($id);
        if (!$library) {
            return null; // Invalid library ID
        }

        $plan = Subscription::where('id', $library->library_type)->with('permissions')->first();
        $library_transaction = LibraryTransaction::withoutGlobalScopes()->where('library_id', $library->id)
            ->where('is_paid', 1)
            ->orderBy('created_at', 'DESC')
            ->with('subscriptionPlan')
            ->first();
        $library_all_transaction = LibraryTransaction::withoutGlobalScopes()->where('library_id', $library->id)->with('subscriptionPlan')->get();

        return (object) [
            'library' => $library,
            'plan' => $plan,
            'latest_transaction' => $library_transaction,
            'all_transactions' => $library_all_transaction,
        ];
    }
}

if (!function_exists('operatingHour')) {

    function operatingHour($branchId)
    {
        $hour =Hour::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->value('hour');

        if (!$hour) {
            throw new \Exception('Library hours not configured.');
        }

        return $hour;
    }
}

if (!function_exists('learnerTransaction')) {
    function learnerTransaction($id, $detail_id)
    {
        $transaction = LearnerTransaction::withTrashed()->where('learner_id', $id)->where('learner_detail_id', $detail_id)->first();
        return  $transaction;
    }
}
if (!function_exists('totalPending')) {
    function totalPending($id)
    {
        $transaction = LearnerTransaction::withTrashed()->where('learner_id', $id)->sum('pending_amount');
        return  $transaction;
    }
}
if (!function_exists('totalExtra')) {
    function totalExtra($id)
    {
        $transaction = LearnerTransaction::withTrashed()->where('learner_id', $id)->sum('refund');
        return  $transaction;
    }
}

if (!function_exists('learnerTransactionStatus')) {

    function learnerTransactionStatus($learnerId, $precomputedTransactions = null)
    {
        $today = now()->toDateString();

        $transactions = $precomputedTransactions ?? LearnerTransaction::withTrashed()
            ->leftJoin('learner_detail as ld', 'ld.id', '=', 'learner_transactions.learner_detail_id')
            ->where('learner_transactions.learner_id', $learnerId)
            ->whereNull('learner_transactions.deleted_at')
            // ->where('learner_transactions.pending_amount', '>', 0)
            ->select(
                'learner_transactions.pending_amount',
                'learner_transactions.refund',
                'learner_transactions.due_date',
                'ld.payment_mode'
            )
            ->get();

        // Totals
        $totalPending = $transactions->sum('pending_amount');
        $totalRefund  = $transactions->sum('refund');

        $status = 'paid';
        $dueDate = null;

        if ($transactions->isNotEmpty() && (float)$totalPending > 0) {

            // 🔴 1. Overdue
            $overdueTxn = $transactions->first(function ($txn) use ($today) {
                return !empty($txn->due_date) && (float)($txn->pending_amount ?? 0) > 0 && $txn->due_date < $today;
            });

            if ($overdueTxn) {
                $status = 'overdue';
                $dueDate = $overdueTxn->due_date;
            }

            // 🟡 2. Paylater (ANY learner_detail has payment_mode = 3)
            elseif ($transactions->contains('payment_mode', 3)) {
                $status = 'paylater';
                $dueDate = optional($transactions->sortBy('due_date')->first())->due_date;
            }

            // 🟠 3. Pending
            else {
                $status = 'pending';
                $dueDate = optional($transactions->sortBy('due_date')->first())->due_date;
            }
        }

        return [
            'status' => $status, // overdue | paylater | pending | paid
            'pending_amount' =>(string)$totalPending,
            'due_date' => $dueDate ?? '',
            'pending_refund' =>(string)$totalRefund
        ];
    }
}



if (!function_exists('getLibraryId')) {
    function getLibraryId()
    {
        $library_id = null;

        if (Auth::guard('library')->check()) {
            $library_id = Auth::guard('library')->user()->id;

        } elseif (Auth::guard('library_user')->check()) {
            $library_id = Auth::guard('library_user')->user()->library_id;

        } elseif (Auth::guard('learner')->check()) {
            $library_id = Auth::guard('learner')->user()->library_id;

        } elseif (Auth::guard('library_api')->check()) {

            $user = Auth::guard('library_api')->user();

            if ($user instanceof \App\Models\Library) {
                $library_id = $user->id;
            }

            if ($user instanceof \App\Models\LibraryUser) {
                $library_id = $user->library_id;
            }
        } elseif (Auth::guard('library_user_api')->check()) {
            $library_id = Auth::guard('library_user_api')->user()->library_id;
        } elseif (Auth::guard('learner_api')->check()) {
            $library_id = Auth::guard('learner_api')->user()->library_id;
        }

        return $library_id;
    }
}

if (!function_exists('getCurrentBranch')) {
    function getCurrentBranch()
    {
        $currentBranch = null;

        if (Auth::guard('library')->check()) {
            $currentBranch = Auth::guard('library')->user()->current_branch;

        } elseif (Auth::guard('library_user')->check()) {
            $currentBranch = Auth::guard('library_user')->user()->current_branch;

        } elseif (Auth::guard('learner')->check()) {
            $currentBranch = Auth::guard('learner')->user()->branch_id;

        } elseif (Auth::guard('library_api')->check()) {

            $user = Auth::guard('library_api')->user();

            if ($user instanceof \App\Models\Library) {
                $currentBranch = $user->current_branch;
            }

            if ($user instanceof \App\Models\LibraryUser) {
                $currentBranch = $user->current_branch;
            }
        } elseif (Auth::guard('library_user_api')->check()) {
            $currentBranch = Auth::guard('library_user_api')->user()->current_branch;
        } elseif (Auth::guard('learner_api')->check()) {
            $currentBranch = Auth::guard('learner_api')->user()->branch_id;
        }

        return $currentBranch;
    }
}

if (!function_exists('resolveBranchId')) {
    /**
     * Resolve a branch's numeric id from its public uuid (preferred for
     * public/multi-branch app endpoints, since numeric ids shouldn't be
     * guessable/enumerable) or a raw branch_id (kept for existing callers
     * that already pass it). Returns null if neither resolves to a branch.
     */
    function resolveBranchId(?string $uuid = null, $branchId = null): ?int
    {
        if ($uuid) {
            $id = \App\Models\Branch::where('uuid', $uuid)->value('id');

            return $id ? (int) $id : null;
        }

        return $branchId ? (int) $branchId : null;
    }
}
if (!function_exists('generateLearnerCode')) {
 function generateLearnerCode()
    {
        $prefix = "LN";
        // Highest numeric code across all libraries. Taking the "last row by id"
        // broke when a non-numeric code (e.g. LNDEMO020) was the last row: intval()
        // gave 0, numbering restarted at LN000001 and learner_no stopped being
        // unique, so learners could no longer log in with it.
        $max = (int) Learner::withoutGlobalScopes()
            ->whereRaw("learner_no REGEXP '^LN[0-9]+$'")
            ->max(\Illuminate\Support\Facades\DB::raw('CAST(SUBSTRING(learner_no, 3) AS UNSIGNED)'));

        do {
            $max++;
            $code = $prefix . str_pad($max, 6, '0', STR_PAD_LEFT);
        } while (Learner::withoutGlobalScopes()->where('learner_no', $code)->exists());

        return $code;
    }
}
if (!function_exists('getPlanPrice')) {
    function getPlanPrice($plan_id, $plan_type_id, $branch_id = null)
    {


        if ($branch_id) {
          
            $branchId  = $branch_id;
            $libraryId = Branch::where('id', $branchId)->value('library_id');
        } else {
              
            $branchId  = getCurrentBranch();
            $libraryId = getLibraryId();
        }

        $alreadyPrice = PlanPrice::withoutGlobalScopes()
            ->where('plan_id', $plan_id)
            ->where('plan_type_id', $plan_type_id)
            ->where('library_id', $libraryId)
            ->where('branch_id', $branchId)
            ->select('price')->first();

        if ($alreadyPrice) {
           
            return round($alreadyPrice->price);
        } else {
          

            $plan_price_all = PlanPrice::withoutGlobalScopes()
                ->leftJoin('plans', function ($join) use ($libraryId) {
                    $join->on('plan_prices.plan_id', '=', 'plans.id')
                        ->where('plans.library_id', $libraryId);
                })

                ->where('plans.plan_id', 1)
                ->where('plans.type', 'MONTH')
                ->where('plan_prices.plan_type_id', $plan_type_id)
                ->where('plan_prices.library_id', $libraryId)
                ->where('plan_prices.branch_id', $branchId)
                ->select('plan_prices.price')
                ->first();

   
            $plan = Plan::where('id', $plan_id)->first();


            if ($plan_price_all && $plan) {

                if ($plan->type == 'MONTH') {
                    $PlanpPrice = $plan_price_all->price * $plan->plan_id;
                } elseif ($plan->type == 'YEAR') {
                    $PlanpPrice = $plan_price_all->price * $plan->plan_id * 12;
                } elseif ($plan->type == 'WEEK') {
                    $PlanpPrice = ($plan_price_all->price / 4) * $plan->plan_id;
                } else {
                    if ($plan->monthdays) {
                        $PlanpPrice = ($plan_price_all->price / $plan->monthdays) * $plan->plan_id;
                    } else {
                        $PlanpPrice = ($plan_price_all->price / 30) * $plan->plan_id;
                    }
                }

                return round($PlanpPrice);
            }

            return 0; // or null or handle if price or plan not found
        }
    }
}



if (!function_exists('planMonthTotalDays')) {
    /**
     * Days a MONTH plan with fixed billing days lasts in total, or null for a calendar-wise plan.
     * `plans.monthdays` is stored two ways: the Plan master saves the whole plan (2 months = 56 / 60),
     * branch setup saves one month (28 / 30) on every MONTH plan. 28 / 30 on a plan of more than one
     * month is therefore days per month; anything else is the plan total.
     */
    function planMonthTotalDays($monthdays, $months): ?int
    {
        $days = (int) $monthdays;
        $months = max((int) $months, 1);
        if ($days <= 0) {
            return null;
        }

        return ($months > 1 && in_array($days, [28, 30], true)) ? $days * $months : $days;
    }
}

if (!function_exists('getEndDate')) {

    function getEndDate($plan_id, $planStartDate,$branch_id = null, $planData = null, $branch = null)
    {
        $planStartDate = \Carbon\Carbon::parse($planStartDate);

        $planData = $planData ?? Plan::where('id', $plan_id)
            ->select('plan_id', 'type', 'monthdays')
            ->first();

        if (!$planData) {
            return $planStartDate;
        }

        $type      = strtoupper($planData->type);
        $duration  = (int) ($planData->plan_id ?? 1);
        $monthdays = $planData->monthdays;

        // Custom plan: the owner picked the dates, plan_id holds the days (inclusive) and
        // a fixed billing date does not move them (docs/CUSTOM_PLAN.md)
        if ($type === Plan::TYPE_CUSTOM) {
            return $planStartDate->copy()->addDays(max($duration, 1) - 1);
        }

        $branchId  = $branch_id ?? getCurrentBranch();

        $branch = $branch ?? Branch::find($branchId);


        /*
        |--------------------------------------------------------------------------
        | 🔹 CASE 1: FIXED BILLING DATE ENABLED (FINAL FIX)
        |--------------------------------------------------------------------------
        */
        if ($branch && !empty($branch->fixed_billing_date)) {

            $fixedDay = (int) $branch->fixed_billing_date;

            switch ($type) {

                case 'DAY':
                    return $planStartDate->copy()->addDays($duration);

                case 'WEEK':
                    return $planStartDate->copy()->addWeeks($duration);

                case 'MONTH':
                case 'YEAR':

                    $cycles = ($type === 'YEAR') ? $duration * 12 : $duration;

                    $billingMonth = $planStartDate->copy()->startOfMonth()->addMonth();

                    if ($cycles > 1) {
                        $billingMonth->addMonths($cycles - 1);
                    }

                    if ($fixedDay === 1) {
                        return $billingMonth->copy()->subMonth()->endOfMonth();
                    }

                    return $billingMonth->day(
                        min($fixedDay - 1, $billingMonth->daysInMonth)
                    );

                default:
                    return $planStartDate;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | 🔹 CASE 2: NORMAL PLAN LOGIC (UNCHANGED)
        |--------------------------------------------------------------------------
        */
        switch ($type) {

            case 'DAY':
                return $planStartDate->copy()
                    ->addDays($duration);
                    
            case 'WEEK':
                return $planStartDate->copy()
                    ->addWeeks($duration);
                    

            case 'MONTH':
                // fixed days (56, 60 …): start + days − 1, the start day counts
                $totalDays = planMonthTotalDays($monthdays, $duration);
                if ($totalDays) {
                    return $planStartDate->copy()->addDays($totalDays - 1);
                }
                // calendar wise: same date n months later, minus a day; 31 Jan + 1 month stops at
                // the end of February instead of running into March
                return $planStartDate->copy()
                    ->addMonthsNoOverflow($duration)
                    ->subDay();

            case 'YEAR':
                return $planStartDate->copy()
                    ->addYearsNoOverflow($duration)
                    ->subDay();

            default:
                return $planStartDate;
        }

    }
}


if (!function_exists('getBillingCyclePrice')) {
    function getBillingCyclePrice($plan_id, $plan_type_id,$planStartDate,$branch_id = null)
    {
       
        $branchId = $branch_id ?? getCurrentBranch();
        $startDate = Carbon::parse($planStartDate);
              
        /* -------------------------------
         | 1. Get base plan price
         --------------------------------*/
        $planPrice = getPlanPrice($plan_id, $plan_type_id ,$branchId);
    
        if ($planPrice <= 0) {
           
            return 0;
        }
       

        /* -------------------------------
         | 2. Get plan details
         --------------------------------*/
        $plan = Plan::select('plan_id', 'type', 'monthdays')
            ->where('id', $plan_id)
            ->first();

        if (!$plan) {
            return 0;
        }

        $planType = strtoupper($plan->type);
        $duration = (int) $plan->plan_id;
        $monthdays = $plan->monthdays;

        /* -------------------------------
         | 3. Calculate END DATE
         --------------------------------*/
        $endDate = getEndDate($plan_id, $startDate,$branchId);
        

        /* -------------------------------
         | 4. Calculate USED DAYS (inclusive)
         --------------------------------*/
        $usedDays = $startDate->diffInDays($endDate) + 1;

        /* -------------------------------
         | 5. Decide TOTAL DAYS (price base)
         --------------------------------*/
        switch ($planType) {

            case 'DAY':
                $totalDays = $duration;
                break;

            case 'WEEK':
                $totalDays = 7 * $duration;
                break;

            case 'MONTH':
                if (planMonthTotalDays($monthdays, $duration)) {
                    $totalDays = planMonthTotalDays($monthdays, $duration);
                } else {
                     
                    // Days in joining month
                    $totalDays = 30 * $duration;
                }
                break;

            case 'YEAR':
                $totalDays = 365 * $duration;
                break;

            default:
                return round($planPrice, 0);
        }

        /* -------------------------------
         | 6. Safety checks
         --------------------------------*/
        if ($usedDays <= 0 || $totalDays <= 0) {
           
            return round($planPrice, 0);
        }
       

        /* -------------------------------
         | 7. Calculate FINAL PRICE
         --------------------------------*/
       
        $perDayPrice = $planPrice / $totalDays;
        
       
        $finalPrice = $perDayPrice * $usedDays;
            
        return round($finalPrice, 0);
    }
}
if (!function_exists('getChargeableDays')) {
    function getChargeableDays($plan_id, $planStartDate, $branch_id = null, $planData = null, $branch = null)
    {
        if (!$planStartDate) {
            return null;
        }

        $branchId  = $branch_id ?? getCurrentBranch();
        $startDate = Carbon::parse($planStartDate);

        // Calculate end date (handles fixed billing internally)
        $endDate = getEndDate($plan_id, $startDate ,$branchId, $planData, $branch);

        if (!$endDate) {
            return null;
        }

        // Chargeable days (inclusive)
        $chargeableDays = $startDate->diffInDays($endDate) + 1;

        $branch = $branch ?? Branch::select('fixed_billing_date')
        ->where('id', $branchId)
        ->first();

        $fixedBillingDate = $branch?->fixed_billing_date;

        return [
            'chargeable_days' => $chargeableDays,
            'start_date'      => $startDate->toDateString(),
            'end_date'        => $endDate->toDateString(),
            'fixedBillingDate' => $fixedBillingDate ? 'true' : 'false',
        ];
    }
}
if (!function_exists('getLockerPrice')) {
    function getLockerPrice(?int $planId = null,?int $planTypeId = null)
    {
        
        $branchId = getCurrentBranch();
        if ($branchId && $planId) {
            $plan = Plan::find($planId);

            $branch = Branch::where('id', $branchId)->select('locker_amount')->first();
            if ($plan->type == 'YEAR') {
                $locker_amount = $branch->locker_amount * 12 * $plan->plan_id;
            } elseif ($plan->type == 'WEEK') {
                $locker_amount = ($branch->locker_amount / 30 * 7) * $plan->plan_id;
            } elseif ($plan->type == 'DAY' || $plan->type == Plan::TYPE_CUSTOM) {
                $locker_amount = ($branch->locker_amount / 30) * $plan->plan_id;
            } elseif ($plan->type == 'MONTH') {

                $locker_amount = ($branch->locker_amount) * $plan->plan_id;
            } else {
                $locker_amount = 0;
            }
        } else if ($branchId && !$planId) {
            $branch = Branch::where('id', $branchId)->select('locker_amount')->first();
            $locker_amount = $branch->locker_amount;
        } else {
            $locker_amount = 0;
        }
        if( PlanType::where('id',$planTypeId)->where('day_type_id',11)->exists()){
            $locker_amount = 0;
        }
       



        return $locker_amount;
    }
}
if (!function_exists('librarySetup')) {
    /**
     * First-time setup of a library owner: Choose plan → Branch → Shift.
     * plan = paid once, branch = a branch exists, shift = a shift was ever made (deleted ones count,
     * so a set-up library never falls back into setup). Staff and other guards are never in setup.
     * Returns ['in_setup' => bool, 'done' => ['plan' => bool, 'branch' => bool, 'shift' => bool], 'current' => key|null]
     */
    function librarySetup(bool $fresh = false): array
    {
        static $memo = null;
        if ($memo !== null && !$fresh) {
            return $memo;
        }

        $none = ['in_setup' => false, 'done' => ['plan' => true, 'branch' => true, 'shift' => true], 'current' => null];
        $library = Auth::guard('library')->user();
        if (!$library) {
            return $memo = $none;
        }

        // a library that ever had a shift is set up, whatever its payment state (demo / admin-made
        // libraries can have shifts without is_paid), so it is never sent back into setup
        if (PlanType::withoutGlobalScopes()->withTrashed()->where('library_id', $library->id)->whereNull('parent_id')->exists()) {
            return $memo = $none;
        }
        $done = [
            'plan' => (int) Library::where('id', $library->id)->value('is_paid') === 1,
            'branch' => Branch::withoutGlobalScopes()->where('library_id', $library->id)->whereNull('deleted_at')->exists(),
            'shift' => false,
        ];
        $current = collect($done)->search(false);

        return $memo = ['in_setup' => $current !== false, 'done' => $done, 'current' => $current === false ? null : $current];
    }
}
if (!function_exists('getExtendDays')) {
    function getExtendDays($branch_id = null)
    {
        $branchId = $branch_id ?? getCurrentBranch();
        $extend_days = 0;

        if ($branchId) {
            $branch = Branch::where('id', $branchId)->select('extend_days')->first();

            if ($branch) {
                $extend_days = $branch->extend_days;
            }
        }

        return $extend_days;
    }
}

if (!function_exists('branchDays')) {
    /**
     * A learner day window of a branch (Branch::DAY_WINDOWS, set on the Branches page tiles):
     * renew_window_days, change_plan_days, edit_plan_days or restore_days. All four are read in one
     * query and kept for the request. Public pages pass the branch id; the global scopes are skipped
     * so it works without a login. Falls back to the default (the old fixed rule) when the branch or
     * the column is missing.
     */
    function branchDays(string $column, $branch_id = null): int
    {
        static $cache = [];
        [$default, $max] = Branch::DAY_WINDOWS[$column];
        $branchId = (int) ($branch_id ?: getCurrentBranch());
        if ($branchId <= 0) {
            return $default;
        }
        if (!array_key_exists($branchId, $cache)) {
            try {
                $cache[$branchId] = (array) (DB::table('branches')->where('id', $branchId)
                    ->first(array_keys(Branch::DAY_WINDOWS)) ?? []);
            } catch (\Illuminate\Database\QueryException $e) {
                $cache[$branchId] = []; // columns not added yet (live SQL not run): old fixed rules
            }
        }
        $days = $cache[$branchId][$column] ?? null;

        return $days === null ? $default : max(0, min($max, (int) $days));
    }
}

if (!function_exists('renewWindowDays')) {
    /**
     * Renewal window of a branch: from how many days before the plan ends a learner can be renewed
     * or upgraded (Branches → "Renew opens", default 5). The one source for the panel Renew / Upgrade
     * buttons, the QR renew form, the reminder pay link, the learner app and the checks when a QR /
     * app renewal is saved or approved.
     */
    function renewWindowDays($branch_id = null): int
    {
        return branchDays('renew_window_days', $branch_id);
    }
}

if (!function_exists('changePlanDays')) {
    /** Change Plan stays open for this many days from the plan start (Branches → "Change Plan", default 7; 0 = off). */
    function changePlanDays($branch_id = null): int
    {
        return branchDays('change_plan_days', $branch_id);
    }
}

if (!function_exists('editPlanDays')) {
    /** Edit Plan stays open for this many days from the plan start (Branches → "Edit Plan", default 3; 0 = off). */
    function editPlanDays($branch_id = null): int
    {
        return branchDays('edit_plan_days', $branch_id);
    }
}

if (!function_exists('restoreDays')) {
    /** A deleted learner can be restored within this many days of the delete (Branches → "Restore", 0 = no limit). */
    function restoreDays($branch_id = null): int
    {
        return branchDays('restore_days', $branch_id);
    }
}

if (!function_exists('lockerLabel')) {
    /** Shown label of a locker number with the branch's series ("A-07", "007"); plain number without one. */
    function lockerLabel($lockerNo, $branch_id = null): string
    {
        return \App\Services\LockerService::label($lockerNo, $branch_id);
    }
}

if (!function_exists('lockerEnabled')) {
    /**
     * Lockers switched on for the branch (Branches → "Lockers" on/off, same as Show / Hide option '3').
     * Off = no locker anywhere: forms, locker map, seat map icon, lists, profile; new bills carry no locker fee.
     */
    function lockerEnabled($branch_id = null): bool
    {
        return \App\Services\LockerService::enabled($branch_id);
    }
}

if (!function_exists('planStartWindowOpen')) {
    /**
     * Change Plan / Edit Plan window: open while today is before plan start + $days (days 0 .. $days-1
     * of the plan, and always for a plan that has not started yet). 0 days = never open.
     */
    function planStartWindowOpen($planStartDate, int $days): bool
    {
        if ($days <= 0) {
            return false;
        }
        if (empty($planStartDate)) {
            return true;
        }

        return Carbon::today()->lt(Carbon::parse($planStartDate)->startOfDay()->addDays($days));
    }
}

if (!function_exists('planStartWindowLastDay')) {
    /** Last day a Change Plan / Edit Plan window is open (plan start + $days - 1), or null without a start. */
    function planStartWindowLastDay($planStartDate, int $days): ?Carbon
    {
        return empty($planStartDate) || $days <= 0 ? null : Carbon::parse($planStartDate)->startOfDay()->addDays($days - 1);
    }
}

if (!function_exists('restoreWindowOpen')) {
    /**
     * Restore window: true when the branch has no limit (restore_days 0), when the delete date is
     * unknown, or while today is within restore_days of the delete date.
     */
    function restoreWindowOpen($deletedAt, $branch_id = null): bool
    {
        $days = restoreDays($branch_id);
        if ($days <= 0 || empty($deletedAt)) {
            return true;
        }

        return Carbon::today()->lte(Carbon::parse($deletedAt)->startOfDay()->addDays($days));
    }
}

if (!function_exists('getSeatType')) {
    function getSeatType()
    {
        $branchId = getCurrentBranch();
        if ($branchId) {
            $branch = Branch::where('id', $branchId)->select('seat_type')->first();
            $seat_type = $branch->seat_type;
        } else {
            $seat_type = null;
        }

        return $seat_type;
    }
}
if (!function_exists('countWithoutSeatNo')) {
    function countWithoutSeatNo()
    {
        $branchId = getCurrentBranch();
        if ($branchId) {
            $count = Learner::where('branch_id', $branchId)
                ->where('status', 1)
                ->where(function ($q) {
                    $q->whereNull('seat_no')
                      ->orWhere('seat_no', '')
                      ->orWhere('seat_no', '0')
                      ->orWhere('seat_no', 0)
                      ->orWhere('seat_no', 'GEN');
                })
                ->count();
        }

        return $count ?? 0;
    }
}
//in top
if (!function_exists('getUserStatusWithSpan')) {
    function getUserStatusWithSpan($plan_end_date, $learner_id, $precomputed = null, $isShort = false)
    {
        if (is_bool($precomputed)) {
            $isShort = $precomputed;
            $precomputed = null;
        }

        $extendDay = $precomputed['extend_day'] ?? getExtendDays();
        $today = Carbon::today();
        $endDate = Carbon::parse($plan_end_date);

        $diffInDays = $today->diffInDays($endDate, false);
        $inextendDate = $endDate->copy()->addDays($extendDay);
        $diffExtendDay = $today->diffInDays($inextendDate, false);

        if ($precomputed !== null) {
            $hasFuturePlan = $precomputed['has_future_plan'];
            $hasPastPlan = $precomputed['has_past_plan'];
            $is_renew_update = $precomputed['is_renew_update'];
            $isfuture_booking = $precomputed['has_future_start'] && !$hasPastPlan;
            $startfrom = $precomputed['start_from'] ?? null;
            $startDate = $precomputed['start_date'] ?? null;
            $isFrozen = $precomputed['frozen_status'] ?? false;
            $isNonExpiryActive = $precomputed['no_expiry_active'] ?? null;
            if ($isNonExpiryActive === null) {
                $isNonExpiryActive = Learner::where('id', $learner_id)->where('no_expiry', 1)->where('status', 1)->exists();
            }
            $isVip = $precomputed['has_vip'] ?? false;
        } else {
            $hasFuturePlan = LearnerDetail::where('learner_id', $learner_id)
                ->where('plan_end_date', '>', $today->copy()->addDays(5))->where('status', 0)
                ->exists();
            $hasPastPlan = LearnerDetail::where('learner_id', $learner_id)
                ->where('plan_end_date', '<=', $today->copy()->addDays(5))
                ->exists();

            $is_renew_update = alreadyRenewed($learner_id);
            $startDetail = LearnerDetail::where('learner_id', $learner_id)
                ->where('plan_start_date', '>=', $today->toDateString())->where('status', 0)->select('plan_start_date')->orderBy('plan_start_date')->first();
            if ($startDetail) {
                $start_date = Carbon::parse($startDetail->plan_start_date);
                $startfrom = $today->diffInDays($start_date, false);
                $startDate = $startDetail->plan_start_date;
                $isfuture_booking = !$hasPastPlan;
            } else {
                $startfrom = null;
                $startDate = null;
                $isfuture_booking = false;
            }

            $isFrozen = Learner::where('id', $learner_id)->where('frozen_status', 1)->exists();
            $isNonExpiryActive = Learner::where('id', $learner_id)->where('no_expiry', 1)->where('status',1)->exists();
            $isVip = has_vip($learner_id);
        }

        if ($isFrozen) {
            return '<span class="text-success" style="font-weight: 500;">Frozen</span>';
        } elseif ($isNonExpiryActive) {
            return '<span class="non_expired_class" style="color: #c8009d !important; font-weight: 500;">Non-Expired</span>';
        } elseif ($isVip) {
            return '<span class="text-success" style="font-weight: 500;">VIP</span>';
        } elseif ($isfuture_booking) {
            $formattedStartDate = !empty($startDate) ? date('j M Y', strtotime($startDate)) : '';
            return '<span style="color: #C09600; font-weight: 500;">Plan start on ' . $formattedStartDate . '</span>';
        } elseif ($is_renew_update && $diffInDays == 0) {
            return '<span class="text-success" style="font-weight: 500;">Expires today (1 plan queued,active tomorrow)</span>';
        } elseif ($is_renew_update && $diffInDays != 0 && $diffInDays > 0) {
            return '<span class="text-success" style="font-weight: 500;"> Expires in '.($diffInDays).' days. (1 plan queued) </span>';
        } elseif ($diffInDays <= 5 && $diffInDays >= 0) {
            if ($isShort) {
                if ($diffInDays == 0) {
                    return '<span style="color: #d97706 !important; font-weight: 500;" title="About to expire today">Today</span>';
                } elseif ($diffInDays == 1) {
                    return '<span style="color: #d97706 !important; font-weight: 500;" title="About to expire 1 day left">1d Left</span>';
                } else {
                    return '<span style="color: #d97706 !important; font-weight: 500;" title="About to expire ' . $diffInDays . ' days left">' . $diffInDays . 'd Left</span>';
                }
            } else {
                if ($diffInDays == 0) {
                    return '<span style="color: #d97706 !important; font-weight: 500;">About to expire today</span>';
                } elseif ($diffInDays == 1) {
                    return '<span style="color: #d97706 !important; font-weight: 500;">About to expire 1 day left</span>';
                } else {
                    return '<span style="color: #d97706 !important; font-weight: 500;">About to expire ' . $diffInDays . ' days left</span>';
                }
            }
        } elseif ($diffInDays > 0) {
            if ($isShort) {
                return '<span class="text-success" style="font-weight: 500;" title="Plan Expires in ' . $diffInDays . ' days">' . $diffInDays . 'd Left</span>';
            } else {
                return '<span class="text-success" style="font-weight: 500;">Plan Expires in ' . $diffInDays . ' days</span>';
            }
        } elseif ($diffInDays < 0 && $diffExtendDay > 0) {
            if ($isShort) {
                return '<span class="text-danger" style="font-weight: 500;" title="Extension: ' . abs($diffExtendDay) . ' days left">' . abs($diffExtendDay) . 'd Left</span>';
            } else {
                return '<span class="text-danger" style="font-weight: 500;">Extension: ' . abs($diffExtendDay) . ' days left.</span>';
            }
        } elseif (($diffInDays < 0 && $diffExtendDay == 0)) {
            if ($isShort) {
                return '<span class="text-warning" style="font-weight: 500;" title="Extension ends today">Ext: Today</span>';
            } else {
                return '<span class="text-warning" style="font-weight: 500;">Plan Expires today</span>';
            }
        } else {
            if ($isShort) {
                return '<span class="text-danger" style="font-weight: 500;" title="Plan Expired ' . abs($diffInDays) . ' days ago">Expired ' . abs($diffInDays) . 'd ago</span>';
            } else {
                return '<span class="text-danger" style="font-weight: 500;">Plan Expired ' . abs($diffInDays) . ' days ago</span>';
            }
        }
    }
}

if (!function_exists('getShortUserStatusWithSpan')) {
    function getShortUserStatusWithSpan($plan_end_date, $learner_id, $precomputed = null)
    {
        return getUserStatusWithSpan($plan_end_date, $learner_id, $precomputed, true);
    }
}
//with name
if (!function_exists('getPlanStatusDetails')) {

    function getPlanStatusDetails($plan_end_date, $extendDaysOverride = null, $isFrozen = false, $freezeStartDate = null)
    {
        $extendDay = $extendDaysOverride ?? getExtendDays(); // assume integer
        $today = Carbon::today();
        $endDate = Carbon::parse($plan_end_date)->startOfDay();

        // Frozen logic: if frozen and freeze_start_date is available, count from freeze date to plan_end_date
        $frozen = false;
        $freezeDate = null;

        if (is_bool($isFrozen)) {
            $frozen = $isFrozen;
            $freezeDate = $freezeStartDate;
        } elseif (is_numeric($isFrozen)) {
            $frozen = ((int) $isFrozen === 1);
            $freezeDate = $freezeStartDate;
        } elseif (is_string($isFrozen) && !empty($isFrozen)) {
            if ($isFrozen === '1' || strtolower($isFrozen) === 'true') {
                $frozen = true;
                $freezeDate = $freezeStartDate;
            } else {
                // If 3rd parameter was passed as a date string (e.g. '2026-09-15')
                $frozen = true;
                $freezeDate = $isFrozen;
            }
        }

        // Determine base date (if frozen, count from frozen date to plan_end_date)
        $fromDate = $today;
        if ($frozen && !empty($freezeDate)) {
            try {
                $fromDate = Carbon::parse($freezeDate)->startOfDay();
            } catch (\Throwable $e) {
                $fromDate = $today;
            }
        }

        $diffInDays = $fromDate->diffInDays($endDate, false);
        if ($extendDay > 0) {
            $inextendDate = $endDate->copy()->addDays($extendDay);
        } else {
            $inextendDate = $endDate; // fallback to original end date
        }
        $diffExtendDay = $fromDate->diffInDays($inextendDate, false);

        // Default status & class
        $status = 'Active';
        $class = 'actives';

        if ($frozen) {
            $status = 'Frozen';
            $class = 'frozen';
        } elseif ($diffInDays < 0 && $diffExtendDay > 0) {
            $status = 'In Extension';
            $class = 'extedned';
        } elseif ($diffInDays < 0 && $diffExtendDay == 0) {
            $status = 'Extension ends today';
            $class = 'extedned';
        } elseif ($diffInDays <= 5 && $diffInDays >= 0) {
            $status = 'About to Expire';
            $class = 'aboutToExpire';
        } elseif ($diffExtendDay < 0) {
            $status = 'Expired';
            $class = 'expired';
        }

        return [
            'status' => $status,
            'class' => $class,
            'diff_in_days' => $diffInDays,
            'diff_extend_day' => $diffExtendDay,
            'extend_days' => $extendDay
        ];
    }
}
if (!function_exists('getUserStatusDetails')) {
    function getUserStatusDetails($plan_end_date)
    {
        $extendDay = getExtendDays(); // assume this returns an integer like 3 or 7
        $today = Carbon::today();
        $endDate = Carbon::parse($plan_end_date);

        $diffInDays = $today->diffInDays($endDate, false); // negative if expired
        $inextendDate = $endDate->copy()->addDays($extendDay);
        $diffExtendDay = $today->diffInDays($inextendDate, false); // negative if beyond extension

        if ($diffInDays > 0) {
            return '<span class="actives">Plan is Active (' . $diffInDays . ' Days Left)</span>';
        } elseif ($diffInDays < 0 && $diffExtendDay > 0) {
            return '<span class="extended">Extension active! (' . abs($diffExtendDay) . ' Days Left)</span>';
        } elseif (($diffInDays < 0 && $diffExtendDay == 0)) {
            return '<span class="extended">Extension ends today</span>';
        } elseif ($diffInDays == 0) {
            return '<span class="extended">Expired today</span>';
        } else {
            return '<span class="extended">Expired ' . abs($diffInDays) . ' days ago</span>';
        }
    }
}
if (!function_exists('has_vip')) {
    function has_vip($learner_id, $precomputedResult = null)
    {
        if ($precomputedResult !== null) {
            return $precomputedResult;
        }

        return LearnerDetail::leftJoin('plan_types', 'plan_types.id', '=', 'learner_detail.plan_type_id')
            ->where('plan_types.day_type_id', 11)
            ->where('learner_detail.status', 1)
            ->where('learner_detail.learner_id', $learner_id)
            ->exists();
    }
}

if (!function_exists('has_reserved')) {
    function has_reserved($learner_id)
    {
        return LearnerDetail::leftJoin('plan_types', 'plan_types.id', '=', 'learner_detail.plan_type_id')
            ->where('plan_types.day_type_id', 10)   
            ->where('learner_detail.status', 1)
            ->where('learner_detail.learner_id', $learner_id)
            ->exists();
    }
}
if (!function_exists('has_non_expired')) {
    function has_non_expired($learner_id)
    {
               return Learner::where('id',$learner_id)->where('no_expiry',1)->where('status',1)->exists();
    }
}

if (!function_exists('myLearner')) {
    function myLearner($learner_id)
    {
        $learner = Learner::withTrashed()->where('id', $learner_id)->first();
        return $learner ? $learner : null;
    }
}

if (!function_exists('myPlan')) {
    function myPlan($plan_id)
    {
        $plan = Plan::where('id', $plan_id)->first();
        return $plan ? $plan : null;
    }
}

if (!function_exists('myPlanType')) {
    function myPlanType($plan_id)
    {
        $plan = PlanType::where('id', $plan_id)->first();
        return $plan ? $plan : null;
    }
}
if (!function_exists('myPlanPrice')) {
    function myPlanPrice($learnerDeatilId)
    {
        $price = LearnerDetail::where('id', $learnerDeatilId)->value('plan_price_id') ?? 0;
        return $price ? $price : 0;
    }
}

if (!function_exists('countBranch')) {
    function countBranch()
    {
        $count = Branch::where('library_id', getLibraryId())->count();
        return $count;
    }
}


if (!function_exists('getUnavailableSeatCount')) {
    function getUnavailableSeatCount()
    {
        $totalHour = Hour::where('branch_id', getCurrentBranch())->value('hour');

        return LearnerDetail::select('seat_no', DB::raw('SUM(hour) as used_hours'))
            ->whereNotNull('seat_no')
            ->where('is_paid', 1)
            ->distinct('seat_no')
            // ->havingRaw('SUM(hour) >= ?', [$totalHour])
            ->count('seat_no');
    }
}


if (!function_exists('getAvailableSeatCount')) {
    function getAvailableSeatCount()
    {
        $totalHour =  Hour::where('branch_id', getCurrentBranch())->value('hour');
        $totalSeats =  Hour::where('branch_id', getCurrentBranch())->value('seats') ?? 0;

        $unavailable = getUnavailableSeatCount();

        return $totalSeats - $unavailable;
    }
}

if (!function_exists('getAvailableHoursSum')) {

    function getAvailableHoursSum()
    {
        $totalHour = Hour::where('branch_id', getCurrentBranch())->value('hour');
        $totalSeats = Hour::where('branch_id', getCurrentBranch())->value('seats') ?? 0;

        return Learner::select('seat_no', DB::raw('SUM(hours) as used_hours'))
            ->whereNotNull('seat_no')
            ->where('status', 1)
            ->where('branch_id', getCurrentBranch())
            ->groupBy('seat_no')
            ->get()
            ->sum(function ($row) use ($totalHour) {
                return max(0, $totalHour - $row->used_hours);
            });
    }
}


if (!function_exists('seatRemainingHour')) {
    function seatRemainingHour($seat)
    {
        $totalHour =  Hour::where('branch_id', getCurrentBranch())->value('hour');

        // If total hour is not set, return 0
        if (!$totalHour) {
            return 0;
        }

        $usedHours = LearnerDetail::where('seat_no', $seat)
            ->sum('hour');

        return max(0, $totalHour - $usedHours); // Ensure no negative value
    }
}

if (!function_exists('currentTransaction')) {
    function currentTransaction($learner_detail)
    {
        $data = LearnerTransaction::withTrashed()->where('learner_detail_id', $learner_detail)->first();
        return $data ?? null;
    }
}

if (!function_exists('totalSeat')) {
    function totalSeat()
    {
        if (getCurrentBranch() != 0 || getCurrentBranch() != null) {
            $totalSeats =  Hour::where('branch_id', getCurrentBranch())->value('seats');
        } else {
            $totalSeats =  Hour::where('library_id', getLibraryId())->SUM('seats');
        }



        return $totalSeats;
    }
}

if (!function_exists('getLearnerMonthsAndYears')) {
    function getLearnerMonthsAndYears()
    {
        $bindings = [getLibraryId()];
        $branchFilter = '';

        if (getCurrentBranch() != 0 && getCurrentBranch() !== null) {
            $branchFilter = ' AND branch_id = ?';
            $bindings[] = getCurrentBranch();
        }

        $data = DB::select("
            SELECT DISTINCT
                YEAR(plan_start_date) as year,
                MONTH(plan_start_date) as month
            FROM learner_detail
            WHERE plan_start_date IS NOT NULL
            AND library_id = ?
            $branchFilter
            ORDER BY year DESC, month ASC
        ", $bindings);

        $collection = collect($data);

        $years = $collection->pluck('year')->unique()->values();
        $months = $collection->pluck('month')->unique()->values();

        return [
            'years' => $years,
            'months' => $months,
        ];
    }
}

if (!function_exists('overdue')) {
    function overdue($learner_id, $pending_amt)
    {
        if ((float)$pending_amt <= 0) {
            return false;
        }
        $exists = DB::table('learner_transactions')->where('learner_id', $learner_id)->where('pending_amount', $pending_amt)->first();
        if ($exists && !empty($exists->due_date) && \Carbon\Carbon::now()->gt(\Carbon\Carbon::parse($exists->due_date))) {
            return true;
        } else {
            return false;
        }
    }
}

if (!function_exists('paylater')) {
    function paylater($learner_detail_id)
    {
        return LearnerTransaction::where('learner_detail_id', $learner_detail_id)->where('is_paid', 0)->exists();
    }
}

if (!function_exists('pending_amt')) {
    function pending_amt($learner_detail_id)
    {
        return LearnerTransaction::where('learner_detail_id', $learner_detail_id)->where('pending_amount', '>', 0)->exists();
    }
}

if (!function_exists('is_locker')) {
    function is_locker()
    {
        $data = Branch::where('id', getCurrentBranch())->select('locker_amount')->first();

        if (!$data || $data->locker_amount == 0 || $data->locker_amount === null) {
            return false;
        }

        return true;
    }
}


if (!function_exists('branchCountValidation')) {
    function branchCountValidation()
    {
        $library = Library::findOrFail(getLibraryId());
        $branch_count = Branch::where('library_id', getLibraryId())->count();

        // NULL = unlimited branches for this plan
        $maxAllowed = Subscription::where('id', $library->library_type)->value('max_branches');

        $blocked = $branch_count > 0 && !is_null($maxAllowed) && $branch_count >= $maxAllowed;

        $message = $blocked
            ? "Your current plan allows a maximum of {$maxAllowed} branch(es). Please upgrade your plan to add more branches."
            : "You cannot add more branches. You already have $branch_count branches.";

        return [
            'success' => $blocked,
            'branch_count' => $branch_count,
            'max_allowed' => $maxAllowed,
            'message' => $message
        ];
    }
}

if (!function_exists('seatCountValidation')) {
    function seatCountValidation($newSeats, $excludeBranchId = null)
    {
        $library = Library::findOrFail(getLibraryId());

        // NULL = unlimited seats for this plan
        $maxAllowed = Subscription::where('id', $library->library_type)->value('max_seats');

        $existingSeats = (int) Hour::withoutGlobalScopes()
            ->where('library_id', getLibraryId())
            ->when($excludeBranchId, function ($query) use ($excludeBranchId) {
                $query->where('branch_id', '!=', $excludeBranchId);
            })
            ->sum('seats');

        $projectedSeats = $existingSeats + (int) $newSeats;

        $blocked = !is_null($maxAllowed) && $projectedSeats > $maxAllowed;

        $message = "Your plan allows maximum {$maxAllowed} seats in this branch "
            . "Please upgrade your plan to add more seats.";

        return [
            'success' => $blocked,
            'existing_seats' => $existingSeats,
            'projected_seats' => $projectedSeats,
            'max_allowed' => $maxAllowed,
            'message' => $message
        ];
    }
}

if (!function_exists('getProfileCompletionPercentage')) {
    function getProfileCompletionPercentage()
    {
        $branch = Branch::find(getCurrentBranch());
        $fields = [
            'name',
            'display_name',
            'email',
            'mobile',
            'library_address',
            'state_id',
            'city_id',
            'library_zip',
            'google_map',
            'extend_days',
            'locker_amount',
            'library_category',
            'working_days',
            'longitude',
            'latitude',
            'description',
            'library_logo',
            'library_images'

        ];

        $filled = 0;
        foreach ($fields as $field) {
            if (!empty($branch->$field)) {
                $filled++;
            }
        }

        $percentage = ($filled / count($fields)) * 100;
        return round($percentage, 2);
    }
}

if (!function_exists('isLibraryProfileComplete')) {
    function isLibraryProfileComplete()
    {
        return getProfileCompletionPercentage() >= 85;
    }
}

if (!function_exists('cleanNull')) {

    function cleanNull($array)
    {
        return array_map(function ($value) {
            return $value === null ? (is_numeric($value) ? 0 : '') : $value;
        }, $array);
    }
}

if (!function_exists('videoGet')) {

    function videoGet()
    {
        $video = Setting::first();
        return $video;
    }
}

if (!function_exists('toggleHideField')) {
    function toggleHideField()
    {
        static $cache = [];
        $branchId = getCurrentBranch();

        if (array_key_exists($branchId, $cache)) {
            return $cache[$branchId];
        }

        $branch = Branch::where('id', $branchId)->select('hide_field')->first();
        $hiddenFields = [];

        if ($branch && $branch->hide_field) {
            $hiddenFields = json_decode($branch->hide_field, true);
        }

        return $cache[$branchId] = $hiddenFields;
    }
}

if (!function_exists('token_money')) {
    function token_money()
    {
        $token_money = 0;

        $branch = Branch::where('id', getCurrentBranch())->select('token_money')->first();

        if ($branch) {
            $token_money = $branch->token_money;
        }
        return $token_money;
    }
}

if (!function_exists('paybleRefund')) {
    function paybleRefund($learner_detail_id)
    {
        $query = LearnerTransaction::where('learner_detail_id', $learner_detail_id);

        return $query->sum('paid_amount')
            + $query->sum('token_money')
            + $query->sum('miscellaneous');
    }
}
if (!function_exists('getLearnerOperation')) {
    function getLearnerOperation($learnerDetailId)
    {
        $operation = DB::table('learner_operations_log')
            ->where('learner_detail_id', $learnerDetailId)
            ->orderByDesc('id') // latest operation
            ->select('operation', 'created_at')
            ->first();

        return $operation ?? null;
    }
}
if (!function_exists('getCurrentBranchName')) {
    function getCurrentBranchName(): ?string
    {
        $user = Auth::guard('library')->user() ?? Auth::guard('library_user')->user();

        if (!$user || !$user->current_branch) {
            return null; // safer fallback if user or branch is not set
        }

        return Branch::find($user->current_branch)?->display_name ?? null;
    }
}

if (!function_exists('refund')) {
    function refund($learner_id)
    {
        $data = LearnerTransactionActivity::where('learner_id', $learner_id)
            ->where('payment_type', 'REFUND')
            ->sum('amount');
        return $data ?? null;
    }
}




if (!function_exists('generateSeatNumbers')) {

    function generateSeatNumbers()
    {
        $result = [];
        $mainSeatNo = 1;

        // Get total seats dynamically
        $first_record = Hour::where('branch_id', getCurrentBranch())->first();
        $totalSeats = $first_record ? $first_record->seats : 0;

        if ($totalSeats <= 0) {
            return $result;
        }

        // Get floors ordered by floor number
        $floors = Floor::where('branch_id', getCurrentBranch())
            ->whereNull('deleted_at')
            ->orderBy('floor_no')
            ->get();

        // Loop through all floors
        if (!empty($floors)) {
            foreach ($floors as $floor) {
                $startSeat = $floor->from_seat ?? 1;
                $endSeat   = $floor->to_seat ?? 0;



                for ($seatNo = $startSeat; $seatNo <= $endSeat && $mainSeatNo <= $totalSeats; $seatNo++) {
                    $result[] = [
                        'main'       => $mainSeatNo,
                        'floor'      => $seatNo,                  // FIXED: seatNo instead of floorSeatNo
                        'floor_name' => $floor->name,
                        'floor_no'   => $floor->floor_no,
                        'display'    => 'Seat No - ' . $seatNo . ' (' . $floor->name . ')'
                    ];

                    $mainSeatNo++;
                }
            }
        }

        // Add remaining seats (unassigned to any floor)
        while ($mainSeatNo <= $totalSeats) {
            $result[] = [
                'main' => $mainSeatNo,
                'floor' => null,
                'floor_name' => null,
                'display' => 'Seat No - ' . $mainSeatNo
            ];
            $mainSeatNo++;
        }

        return $result;
    }
}

if (!function_exists('getSeatDisplayByMainNo')) {
    function getSeatDisplayByMainNo($mainSeatNo)
    {
        if (empty($mainSeatNo)) {
            return null;
        }

        $seatMap = collect(generateSeatNumbers());
        $seat = $seatMap->firstWhere('main', $mainSeatNo);

        if (!$seat) {
            return null;
        }

        // If floor name and floor seat number exist
        if (!empty($seat['floor_name']) && !empty($seat['floor'])) {
           

            return  $seat['floor']   . ' (' . $seat['floor_name'] . ')'; // e.g. F1-3
        }

        // Fallback if no floor info exists
        return  $seat['main'];
    }
}

if (!function_exists('getSeatDisplayShortFloor')) {
    function getSeatDisplayShortFloor($mainSeatNo)
    {
        if (empty($mainSeatNo)) {
            return null;
        }

        $seatMap = collect(generateSeatNumbers());
        $seat = $seatMap->firstWhere('main', $mainSeatNo);

        if (!$seat) {
            return null;
        }

        // If floor name and floor seat number exist
        if (!empty($seat['floor_name']) && !empty($seat['floor'])) {


            return  $seat['floor']   . ' Floor (' . $seat['floor_no'] . ')'; // e.g. F1-3
        }

        // Fallback if no floor info exists
        return  $seat['main'];
    }
}

if (!function_exists('shortFloorName')) {
    function shortFloorName($floorName)
    {
        $floorName = trim((string) $floorName);

        if ($floorName === '') {
            return '';
        }

        // If already short (e.g. GF, FF, SF, B1, 1F, F1)
        if (mb_strlen($floorName) <= 3 && !preg_match('/\s/', $floorName)) {
            return strtoupper($floorName);
        }

        $words = preg_split('/[\s\-_]+/', $floorName);
        $words = array_values(array_filter($words, fn($w) => $w !== ''));

        if (count($words) === 1) {
            $word = $words[0];
            if (mb_strlen($word) <= 3) {
                return strtoupper($word);
            }
            return strtoupper(substr($word, 0, 1));
        }

        $shortName = '';
        foreach ($words as $word) {
            $shortName .= strtoupper(substr($word, 0, 1));
        }

        return $shortName;
    }
}

if (!function_exists('getSeatDisplayShortFloorName')) {
    function getSeatDisplayShortFloorName($mainSeatNo, $seatMap = null)
    {
        if (empty($mainSeatNo)) {
            return null;
        }

        $seatMap = $seatMap !== null ? collect($seatMap) : collect(generateSeatNumbers());
        $seat = $seatMap->firstWhere('main', $mainSeatNo);

        if (!$seat) {
            return null;
        }

        if (!empty($seat['floor_name']) && !empty($seat['floor'])) {
            return $seat['floor'] . ' (' . shortFloorName($seat['floor_name']) . ')';
        }

        return $seat['main'];
    }
}

if (!function_exists('getSeatDisplayByMainNo2')) {

    function getSeatDisplayByMainNo2($mainSeatNo, $branchId)
    {
        if (empty($mainSeatNo)) {
            return null;
        }

        $seatMap = collect(generateSeatNumbers2($branchId));
        $seat = $seatMap->firstWhere('main', $mainSeatNo);

        if (!$seat) {
            return null;
        }

        // If floor name and floor seat number exist
        if (!empty($seat['floor_name']) && !empty($seat['floor'])) {
           

            return  $seat['floor']   . ' (' . $seat['floor_name'] . ')'; // e.g. F1-3
        }

        // Fallback if no floor info exists
        return  $seat['main'];
    }
}
if (!function_exists('generateSeatNumbers2')) {

    function generateSeatNumbers2($branchId)
    {
            $result = [];
        $mainSeatNo = 1;

        // Get total seats dynamically
        $first_record = Hour::withoutGlobalScopes()->where('branch_id',$branchId)->first();
        $totalSeats = $first_record ? $first_record->seats : 0;

        if ($totalSeats <= 0) {
            return $result;
        }

        // Get floors ordered by floor number
        $floors = Floor::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->whereNull('deleted_at')
            ->orderBy('floor_no')
            ->get();

        // Loop through all floors
        if (!empty($floors)) {
            foreach ($floors as $floor) {
                $startSeat = $floor->from_seat ?? 1;
                $endSeat   = $floor->to_seat ?? 0;



                for ($seatNo = $startSeat; $seatNo <= $endSeat && $mainSeatNo <= $totalSeats; $seatNo++) {
                    $result[] = [
                        'main'       => $mainSeatNo,
                        'floor'      => $seatNo,                  // FIXED: seatNo instead of floorSeatNo
                        'floor_name' => $floor->name,
                        'floor_no'   => $floor->floor_no,
                        'display'    => 'Seat No - ' . $seatNo . ' (' . $floor->name . ')'
                    ];

                    $mainSeatNo++;
                }
            }
        }

        // Add remaining seats (unassigned to any floor)
        while ($mainSeatNo <= $totalSeats) {
            $result[] = [
                'main' => $mainSeatNo,
                'floor' => null,
                'floor_name' => null,
                'floor_no' => null,
                'display' => 'Seat No - ' . $mainSeatNo,
            ];
            $mainSeatNo++;
        }

        return $result;
    }
}

if (!function_exists('mapSeatNumbersToSwapDisplayList')) {
    /**
     * Build API payload items for main seat numbers (uses generateSeatNumbers2 display rules).
     *
     * @param  int[]  $mainSeatNos
     * @return list<array{original_seat: int, display: string}>
     */
    function mapSeatNumbersToSwapDisplayList(array $mainSeatNos, int $branchId): array
    {
        if ($mainSeatNos === []) {
            return [];
        }

        $byMain = collect(generateSeatNumbers2($branchId))->keyBy('main');
        $out = [];

        foreach ($mainSeatNos as $n) {
            $n = (int) $n;
            $info = $byMain->get($n);
            $out[] = [
                'original_seat' => $n,
                'display' => $info['display'] ?? 'Seat No - ' . $n,
            ];
        }

        return $out;
    }
}

if (!function_exists('getFloor')) {
    function getFloor()
    {
        $floors = Floor::where('branch_id', getCurrentBranch())->orderBy('floor_no')->get();
        return $floors ?? null;
    }
}

if (!function_exists('transaction_id')) {
    function transaction_id()
    {

        $year = date('Y');

        $lastActivityId = LearnerTransactionActivity::withoutGlobalScopes()
            ->where('transaction_id', 'like', $year . '000%')
            ->max('transaction_id');

        $lastTransactionId = LearnerTransaction::withoutGlobalScopes()
            ->where('transaction_id', 'like', $year . '000%')
            ->max('transaction_id');

        $lastIds = array_filter([$lastActivityId, $lastTransactionId]);
        $lastId = empty($lastIds) ? null : max($lastIds);

        if (!empty($lastId)) {
            // extract last sequence (last 4 digits)
            $lastSeq = (int)substr($lastId, -4);
            $newSeq = str_pad($lastSeq + 1, 4, '0', STR_PAD_LEFT);
        } else {
            // first transaction
            $newSeq = "0001";
        }

        // Build transaction ID
        return  $year . "0000" . $newSeq;
    }
}
//for menual messages
if (!function_exists('notificationActive')) {

    function notificationActive()
    {
        // Step 1: Check if library has ANY remaining credits
        return $hasCredits = DB::table('notification_credits_usage')
            ->where('library_id', getLibraryId())
            ->where('remaining', '>', 0)
            ->exists();
    }
}
if (!function_exists('wabaNotificationActive')) {

    function wabaNotificationActive()
    {
        // Step 1: Check if library has ANY remaining credits
        return $hasCredits = DB::table('notification_credits_usage')
            ->where('library_id', getLibraryId())
            ->where('channel', 'waba')
            ->where('remaining', '>', 0)
            ->exists();
    }
}
if (!function_exists('textNotificationActive')) {

    function textNotificationActive()
    {
        // Step 1: Check if library has ANY remaining credits
        return $hasCredits = DB::table('notification_credits_usage')
            ->where('library_id', getLibraryId())
            ->where('channel', 'text')
            ->where('remaining', '>', 0)
            ->exists();
    }
}
if (!function_exists('autowabaNotificationActive')) {

    function autowabaNotificationActive()
    {
        // Step 1: Check if library has ANY remaining credits
        $hasCredits = DB::table('notification_credits_usage')
            ->where('library_id', getLibraryId())
            ->where('channel', 'waba')
            ->where('remaining', '>', 0)
            ->exists();

        if (!$hasCredits) {
            return false;
        }

        // Step 2: Check template settings for the current branch
        return NotificationChannelSetting::where('branch_id', getCurrentBranch())->whereNotNull('waba_template_id')->exists();
    }
}
if (!function_exists('autotextNotificationActive')) {

    function autotextNotificationActive()
    {
        // Step 1: Check if library has ANY remaining credits
        $hasCredits = DB::table('notification_credits_usage')
            ->where('library_id', getLibraryId())
            ->where('channel', 'text')
            ->where('remaining', '>', 0)
            ->exists();

        if (!$hasCredits) {
            return false;
        }

        // Step 2: Check template settings for the current branch
        return NotificationChannelSetting::where('branch_id', getCurrentBranch())->whereNotNull('text_template_id')->exists();
    }
}


// if (!function_exists('filterPlantypeFromseat')) {
//     function filterPlantypeFromseat($seat_no, $customerId = null)
//     {

//         $bookings = Learner::leftJoin('learner_detail', 'learner_detail.learner_id', '=', 'learners.id')
//             ->join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
//             ->where('learner_detail.seat_no', $seat_no)
//             ->when($customerId, function ($q) use ($customerId) {
//                 $q->where('learner_detail.learner_id', '!=', $customerId);
//             })
//             ->where('learners.status', 1)
//             ->where('learner_detail.status', 1)
//             ->where('learners.branch_id', getCurrentBranch())
//             ->where('learner_detail.branch_id', getCurrentBranch())
//             ->get([
//                 'learner_detail.plan_type_id',
//                 'plan_types.start_time',
//                 'plan_types.end_time',
//                 'plan_types.slot_hours',
                
//             ]);

//         // Step 2: Retrieve all plan types
//         $planTypes = PlanType::get();

//         // Step 3: Initialize removal array
//         $planTypesRemovals = [];

//         // Step 4: Calculate total booked hours
//         $totalBookedHours = $bookings->sum('slot_hours');

//         $nightseatBooked = LearnerDetail::join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
//             ->where('learner_detail.seat_no', $seat_no)
//             ->when($customerId, function ($q) use ($customerId) {
//                 $q->where('learner_detail.learner_id', '!=', $customerId);
//             })
//             ->where('learner_detail.status', 1)
//             ->where('plan_types.day_type_id', 9)
//             ->exists();

//           $planTypeId = null;
//         if ($totalBookedHours <= 24) {

//             foreach ($bookings as $booking) {
//                 foreach ($planTypes as $planType) {
//                     if ($booking->start_time < $planType->end_time && $booking->end_time > $planType->start_time) {
//                         $planTypesRemovals[] = $planType->id;
//                     }
//                 }
//             }
//         }
//         if ($totalBookedHours > 1) {
//             $planTypeId = PlanType::where('day_type_id', 8)->value('id') ?? 0;
//         }

//         if (!is_null($planTypeId)) {
//             $planTypesRemovals[] = $planTypeId;
//         }

//         if ($nightseatBooked) {
//             $planTypeid = LearnerDetail::join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')->where('learner_detail.seat_no', $seat_no)->where('learner_detail.status', 1)->where('plan_types.day_type_id', 9)->value('plan_types.id') ?? 0;
//             $planTypesRemovals[] = $planTypeid;
//         }
//         // Remove duplicate entries in planTypesRemovals
//         $planTypesRemovals = array_unique($planTypesRemovals);

//         // If total booked hours >= 16, all plan types should be removed
//         $first_record = Hour::where('branch_id', getCurrentBranch())->select('hour')->first();
//         $total_hour = $first_record ? $first_record->hour : null;

//         if ($totalBookedHours >= $total_hour) {
//             $planTypesRemovals = $planTypes->pluck('id')->toArray();
//         }

//         // Step 6: Filter out the plan_types that match the retrieved plan_type_ids
//         return  $filteredPlanTypes = $planTypes->filter(function ($planType) use ($planTypesRemovals) {
//             return !in_array($planType->id, $planTypesRemovals);
//         })->map(function ($planType) {
//             return [
//                 'id' => $planType->id, 
//                 'name' => $planType->name,
//                 'start_time' => $planType->start_time,
//                 'end_time'   => $planType->end_time,
//                 ];
//         })->values();
//     }
// }
if (!function_exists('planTypeTimeToMinutes')) {
    function planTypeTimeToMinutes($time): ?int
    {
        if ($time === null || $time === '') {
            return null;
        }

        $parts = explode(':', (string) $time);
        if (count($parts) < 2) {
            return null;
        }

        return ((int) $parts[0] * 60) + (int) $parts[1];
    }
}

if (!function_exists('planTypeTimeRanges')) {
    function planTypeTimeRanges($startTime, $endTime): array
    {
        $start = planTypeTimeToMinutes($startTime);
        $end = planTypeTimeToMinutes($endTime);

        if ($start === null || $end === null) {
            return [];
        }

        if ($start === $end) {
            return [[0, 1440]];
        }

        if ($end > $start) {
            return [[$start, $end]];
        }

        return [[$start, 1440], [0, $end]];
    }
}

if (!function_exists('planTypeTimesOverlap')) {
    function planTypeTimesOverlap($firstStart, $firstEnd, $secondStart, $secondEnd): bool
    {
        foreach (planTypeTimeRanges($firstStart, $firstEnd) as $first) {
            foreach (planTypeTimeRanges($secondStart, $secondEnd) as $second) {
                if ($first[0] < $second[1] && $second[0] < $first[1]) {
                    return true;
                }
            }
        }

        return false;
    }
}

if (!function_exists('filterPlantypeFromseat')) {
    function filterPlantypeFromseat($seat_no, $customerId = null)
    {
        $branchId = getCurrentBranch();

        $bookings = SeatSlotQuery::get(Learner::leftJoin('learner_detail', 'learner_detail.learner_id', '=', 'learners.id')
            ->join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
            ->where('learner_detail.seat_no', $seat_no)
            ->when($customerId, function ($q) use ($customerId) {
                $q->where('learner_detail.learner_id', '!=', $customerId);
            })
            ->where('learners.status', 1)
            ->where('learner_detail.status', 1)
            ->where('learners.branch_id', $branchId)
            ->where('learner_detail.branch_id', $branchId), [
                'learner_detail.plan_type_id',
                'plan_types.start_time',
                'plan_types.end_time',
                'plan_types.slot_hours',
            ]);

        // Fixed shifts only, plus the learner's own current shift (it may be a hidden timing row)
        $ownPlanTypeIds = $customerId
            ? LearnerDetail::where('learner_id', $customerId)->pluck('plan_type_id')
            : collect();
        $planTypes = PlanType::where('branch_id', $branchId)
            ->where(function ($q) use ($ownPlanTypeIds) {
                $q->where(fn ($fixed) => $fixed->fixedMode())->orWhereIn('id', $ownPlanTypeIds);
            })
            ->get();
        $totalBookedHours = (float) $bookings->sum('slot_hours');
        $libraryHours = (float) (Hour::where('branch_id', $branchId)->value('hour') ?? 0);

        return $planTypes->filter(function ($planType) use ($bookings, $totalBookedHours, $libraryHours) {
            if ($libraryHours > 0 && ($totalBookedHours + (float) $planType->slot_hours) > $libraryHours) {
                return false;
            }

            foreach ($bookings as $booking) {
                if (planTypeTimesOverlap(
                    $planType->start_time,
                    $planType->end_time,
                    $booking->start_time,
                    $booking->end_time
                )) {
                    return false;
                }
            }

            return true;
        })->map(function ($planType) {
            return [
                'id' => $planType->id,
                'name' => $planType->name,
                'start_time' => $planType->start_time,
                'end_time' => $planType->end_time,
            ];
        })->values();
    }
}

//check seat availability without learner id

if (!function_exists('checkPlanTypeSeatWise')) {

    function checkPlanTypeSeatWise(
        $seatNo,
        $requestPlanTypeId,
        $startDate,
        $endDate,
        $learnerId = null,
        $excludeDetailId = null
    ) {
        $planType = PlanType::find($requestPlanTypeId);
        if (!$planType) {
            return false;
        }

        $startTime = $planType->start_time;
        $endTime   = $planType->end_time;

        // Fetch TODAY + FUTURE bookings (status ignored intentionally)
        $futureBookings = SeatSlotQuery::get(LearnerDetail::join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
            ->where('learner_detail.branch_id', getCurrentBranch())
            ->where('learner_detail.seat_no', $seatNo)
            ->whereDate('learner_detail.plan_start_date', '>=', Carbon::today())
            ->where(function ($q) use ($startDate, $endDate) {
                $q->where('learner_detail.plan_start_date', '<=', $endDate)
                    ->where('learner_detail.plan_end_date', '>=', $startDate);
            })
            ->when($learnerId, function ($q) use ($learnerId) {
                // Ignore current learner when editing
                $q->where('learner_detail.learner_id', '!=', $learnerId);
            })
            ->when($excludeDetailId, function ($q) use ($excludeDetailId) {
                $q->where('learner_detail.id', '!=', $excludeDetailId);
            }), [
                'plan_types.start_time',
                'plan_types.end_time',
                'plan_types.day_type_id'
            ]);

        // Time overlap check
        foreach ($futureBookings as $booking) {
            if (planTypeTimesOverlap($startTime, $endTime, $booking->start_time, $booking->end_time)) {
                return false;
            }
        }

        return true; // ✅ Safe
    }
}


//check seat availability with learner id and without learner id

if (!function_exists('checkSeatAvailability')) {

    function checkSeatAvailability($seat_no, $learnerId, $planTypeId, $startDate, $endDate, $excludeDetailId = null)
    {

        $planType = PlanType::find($planTypeId);
        if (!$planType) {
            return ['error' => true, 'message' => 'Invalid plan type'];
        }

        $startTime = $planType->start_time;
        $endTime   = $planType->end_time;
        $hours     = $planType->slot_hours;

        // Total allowed hours (16 / 24)
        $totalAllowedHours = Hour::where('branch_id', getCurrentBranch())->value('hour') ?? 0;
        if ($totalAllowedHours <= 0) {
            return ['error' => true, 'message' => 'Library hours not configured'];
        }
       

        // ACTIVE + FUTURE bookings (status ignored)
        $bookings = SeatSlotQuery::get(LearnerDetail::join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
            ->where('learner_detail.branch_id', getCurrentBranch())
            ->where('learner_detail.seat_no', $seat_no)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->where('learner_detail.plan_start_date', '<=', $endDate)
                    ->where('learner_detail.plan_end_date', '>=', $startDate);
            })
            ->whereNull('learner_detail.deleted_at')
            ->when($excludeDetailId, function ($q) use ($excludeDetailId) {
                // Shift update: ignore only the booking row being edited.
                $q->where('learner_detail.id', '!=', $excludeDetailId);
            })
            ->when(!$excludeDetailId && $learnerId, function ($q) use ($learnerId) {
                // Backward-compatible edit mode for older callers.
                $q->where('learner_detail.learner_id', '!=', $learnerId);
            })
            ->lockForUpdate(), [
                'learner_detail.id',
                'learner_detail.learner_id',
                'learner_detail.plan_start_date',
                'learner_detail.plan_end_date',
                'plan_types.start_time',
                'plan_types.end_time',
                'plan_types.slot_hours',
                'plan_types.day_type_id'
            ]);
          

        $startDateStr = Carbon::parse($startDate)->format('Y-m-d');
        $endDateStr = Carbon::parse($endDate)->format('Y-m-d');

        // Check concurrent seat hours on any active day in the requested date range
        $checkPoints = collect([$startDateStr]);
        foreach ($bookings as $b) {
            $bStart = Carbon::parse($b->plan_start_date)->format('Y-m-d');
            if ($bStart >= $startDateStr && $bStart <= $endDateStr) {
                $checkPoints->push($bStart);
            }
        }

        foreach ($checkPoints->unique() as $point) {
            $dailyBookedHours = (float) $bookings
                ->filter(function ($b) use ($point) {
                    $bStart = Carbon::parse($b->plan_start_date)->format('Y-m-d');
                    $bEnd = Carbon::parse($b->plan_end_date)->format('Y-m-d');
                    return $bStart <= $point && $bEnd >= $point;
                })
                ->sum('slot_hours');

            if (($dailyBookedHours + (float) $hours) > $totalAllowedHours) {
                return [
                    'error' => true,
                    'message' => 'Seat hours limit exceeded'
                ];
            }
        }

        foreach ($bookings as $booking) {
            if (planTypeTimesOverlap($startTime, $endTime, $booking->start_time, $booking->end_time)) {
                return [
                    'error' => true,
                    'message' => 'Time slot overlaps with existing booking'
                ];
            }
        }

        // 4️⃣ FINAL future check (mandatory as per your requirement)
        if (
            !checkPlanTypeSeatWise(
                $seat_no,
                $planTypeId,
                $startDate,
                $endDate,
                $excludeDetailId ? null : $learnerId,
                $excludeDetailId
            )
        ) {
            return [
                'error' => true,
                'message' => 'This plan conflicts with a future booking'
            ];
        }

        return ['error' => false];
    }
}

if (!function_exists('normalizeTimeRange')) {
    function normalizeTimeRange($startTime, $endTime)
    {
        if ($startTime < $endTime) {
            // Normal same-day range
            return [[
                'start' => $startTime,
                'end'   => $endTime
            ]];
        }

        // Cross-midnight (Night / Custom)
        return [
            ['start' => $startTime, 'end' => '23:59:59'],
            ['start' => '00:00:00', 'end' => $endTime]
        ];
    }
}

// Checks whether $seatNo already has a booking that hasn't started yet ("future" booking)
// which collides with the one about to be booked.
// - Normal plans: only a genuine collision blocks — same date range AND same time-of-day
//   slot as the existing future booking. A future booking in a different slot/date range
//   is left alone and the new booking is allowed.
// - Non-expiring ($noExpiry) plans never vacate the seat once started, so any future
//   booking that starts after the new plan's start date is a guaranteed future collision
//   regardless of time-of-day slot, and must be blocked outright.
if (!function_exists('seatHeldByFuture')) {
    function seatHeldByFuture(int $branchId, int $seatNo, int $planTypeId, $startDate, $endDate, ?int $excludeLearnerId = null, bool $noExpiry = false): bool
    {
        $query = LearnerDetail::join('plan_types as existing_pt', 'learner_detail.plan_type_id', '=', 'existing_pt.id')
            ->where('learner_detail.branch_id', $branchId)
            ->where('learner_detail.seat_no', $seatNo)
            ->whereDate('learner_detail.plan_start_date', '>', Carbon::today())
            ->when($excludeLearnerId, fn ($q) => $q->where('learner_detail.learner_id', '!=', $excludeLearnerId));

        if ($noExpiry) {
            return SeatSlotQuery::exists((clone $query)
                ->where('learner_detail.plan_start_date', '>', $startDate->format('Y-m-d')));
        }

        return SeatSlotQuery::exists($query
            ->where('learner_detail.plan_start_date', '<=', $endDate->format('Y-m-d'))
            ->where('learner_detail.plan_end_date', '>=', $startDate->format('Y-m-d'))
            ->where(function ($query) use ($planTypeId) {
                $query->whereExists(function ($sub) use ($planTypeId) {
                    $sub->select(\DB::raw(1))
                        ->from('plan_types as new_pt')
                        ->where('new_pt.id', $planTypeId)
                        ->whereRaw('existing_pt.start_time < new_pt.end_time')
                        ->whereRaw('existing_pt.end_time > new_pt.start_time');
                });
            }));
    }
}

//for all operation book,edit,renew,upgrade,changeplan/platype,reactive

if (!function_exists('checkAvailability')) {
    function checkAvailability(int $branchId,?int $seatNo,?int $learnerId,int $planTypeId,string $planId,string $startDate): array {


        // ✅ Seat not selected → always allowed
        if (empty($seatNo)) {
            return ['error' => false];
        }

        $planType = PlanType::find($planTypeId);
        if (!$planType) {
            return ['error' => true, 'message' => 'Invalid plan type'];
        }
        $startDate = Carbon::parse($startDate);

        $endDate = getEndDate($planId, $startDate,$branchId);

        $requestedRanges = normalizeTimeRange(
            $planType->start_time,
            $planType->end_time
        );
       
        

        // A running booking keeps its seat through the branch's grace (extension) days, like the
        // seat map and Swap show it, unless that learner already renewed (the renewal holds the seat
        // from then on). A closed booking (status 0) gets no grace.
        $graceDays = (int) getExtendDays($branchId);
        $effectiveEnd = $graceDays > 0
            ? "DATE_ADD(learner_detail.plan_end_date, INTERVAL (CASE WHEN learner_detail.status = 1 AND NOT EXISTS (SELECT 1 FROM learner_detail ld_next WHERE ld_next.learner_id = learner_detail.learner_id AND ld_next.id > learner_detail.id AND ld_next.deleted_at IS NULL) THEN {$graceDays} ELSE 0 END) DAY)"
            : 'learner_detail.plan_end_date';

        $bookings = SeatSlotQuery::get(LearnerDetail::join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
            ->where('learner_detail.branch_id', $branchId)
            ->where('learner_detail.seat_no', $seatNo)
            ->whereRaw("{$effectiveEnd} >= ?", [now()->toDateString()])
            ->whereNull('learner_detail.deleted_at')
            ->where(function ($q) use ($startDate, $endDate, $effectiveEnd) {
                $q->where('plan_start_date', '<=', $endDate)
                  ->whereRaw("{$effectiveEnd} >= ?", [$startDate->toDateString()]);
            })
            ->when($learnerId, fn ($q) =>
                $q->where('learner_detail.learner_id', '!=', $learnerId)
            )
            ->lockForUpdate(), [
                'learner_detail.id',
                'learner_detail.learner_id',
                'learner_detail.plan_start_date',
                'learner_detail.plan_end_date',
                DB::raw("{$effectiveEnd} as held_until"),
                'plan_types.start_time',
                'plan_types.end_time',
                'plan_types.slot_hours',
                'plan_types.day_type_id'
            ]);

        $totalAllowedHours = (float) (Hour::where('branch_id', $branchId)->value('hour') ?? 0);
        if ($totalAllowedHours <= 0) {
            return ['error' => true, 'message' => 'Library hours not configured'];
        }

        $startDateStr = $startDate->format('Y-m-d');
        $endDateStr = $endDate instanceof Carbon ? $endDate->format('Y-m-d') : Carbon::parse($endDate)->format('Y-m-d');

        // Check concurrent seat hours on any active day in the requested date range
        $checkPoints = collect([$startDateStr]);
        foreach ($bookings as $b) {
            $bStart = Carbon::parse($b->plan_start_date)->format('Y-m-d');
            if ($bStart >= $startDateStr && $bStart <= $endDateStr) {
                $checkPoints->push($bStart);
            }
        }

        foreach ($checkPoints->unique() as $point) {
            $dailyBookedHours = (float) $bookings
                ->filter(function ($b) use ($point) {
                    $bStart = Carbon::parse($b->plan_start_date)->format('Y-m-d');
                    $bEnd = Carbon::parse($b->held_until ?? $b->plan_end_date)->format('Y-m-d');
                    return $bStart <= $point && $bEnd >= $point;
                })
                ->sum('slot_hours');

            if (($dailyBookedHours + (float) $planType->slot_hours) > $totalAllowedHours) {
                $freeHours = max(0, $totalAllowedHours - $dailyBookedHours);
                $heldUntil = $bookings->filter(fn ($b) => Carbon::parse($b->plan_start_date)->format('Y-m-d') <= $point)
                    ->max(fn ($b) => Carbon::parse($b->held_until ?? $b->plan_end_date)->format('Y-m-d'));
                $fmtH = fn ($h) => rtrim(rtrim(number_format((float) $h, 1, '.', ''), '0'), '.');
                return [
                    'error' => true,
                    'message' => $freeHours <= 0
                        ? "Seat {$seatNo} is already booked" . ($heldUntil ? ' till ' . Carbon::parse($heldUntil)->format('d M Y') : '') . '. Choose another seat or start date.'
                        : "Seat {$seatNo} has only {$fmtH($freeHours)} hrs free on " . Carbon::parse($point)->format('d M Y') . " and this shift needs {$fmtH($planType->slot_hours)} hrs. Choose another seat or shift."
                ];
            }
        }
        
        foreach ($bookings as $booking) {

            $existingRanges = normalizeTimeRange(
                $booking->start_time,
                $booking->end_time
            );

            foreach ($requestedRanges as $req) {
                foreach ($existingRanges as $exist) {
                    if (
                        $req['start'] < $exist['end'] &&
                        $req['end'] > $exist['start']
                    ) {
                        // if(LearnerDetail::join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
                        // ->where('learner_detail.branch_id', $branchId)
                        // ->where('learner_detail.seat_no', $seatNo)->where('learner_detail.plan_start_date', '>', date('Y-m-d'))->exists()){
                        //     return [
                        //     'error' => true,
                        //     'message' => 'This seat already have a future booking'
                        //     ];
                        // }else{
                        //     return [
                        //     'error' => true,
                        //     'message' => 'Time slot overlaps with existing booking'
                        //     ];
                        // }

                         return [
                            'error' => true,
                            'message' => 'Time slot overlaps with existing booking'
                            ];
                      
                        
                    }
                }
            }
        }

        $futureBookings = SeatSlotQuery::get(LearnerDetail::join('plan_types', 'learner_detail.plan_type_id', '=', 'plan_types.id')
            ->where('learner_detail.branch_id', $branchId)
            ->where('learner_detail.seat_no', $seatNo)
            ->whereDate('learner_detail.plan_start_date', '>', today())
            ->where('learner_detail.plan_start_date', '<=', $endDate->format('Y-m-d'))
            ->where('learner_detail.plan_end_date', '>=', $startDate->format('Y-m-d'))
            ->when($learnerId, fn ($q) =>
                $q->where('learner_detail.learner_id', '!=', $learnerId)
            ), [
                'plan_types.start_time',
                'plan_types.end_time',
            ]);

        foreach ($futureBookings as $futureBooking) {
            if (planTypeTimesOverlap(
                $planType->start_time,
                $planType->end_time,
                $futureBooking->start_time,
                $futureBooking->end_time
            )) {
                return [
                    'error' => true,
                    'message' => 'Seat already has a future booking'
                ];
            }
        }


        return ['error' => false];
    }
}

//for all operation book,edit,renew,upgrade,changeplan/platype,reactive
if (!function_exists('assertNonExpirySeatEndDateValid')) {
    /**
     * A "No Expiry" (non-expiring) seat must never lean on the branch's extension/grace
     * period — its plan end date has to land on today or later, not a past date. Call this
     * right after the operation's final $endDate is known, for any flow that can set
     * no_expiry = 1 (new booking, renew, upgrade, reactive, change plan, edit).
     */
    function assertNonExpirySeatEndDateValid(bool $noExpiry, $endDate): void
    {
        if (! $noExpiry) {
            return;
        }

        $endDate = $endDate instanceof Carbon ? $endDate : Carbon::parse($endDate);

        if ($endDate->lt(Carbon::today())) {
            throw new \Exception('non-expiring seat plan end date must be today or a future date, not a past.');
        }
    }
}

if (!function_exists('getStatusFromBranch')) {
    function getStatusFromBranch($plan_end_date, $learner_id, $branchId)
    {

        $extendDay = 0;

        if ($branchId) {
            $branch = Branch::where('id', $branchId)->select('extend_days')->first();

            if ($branch) {
                $extendDay = $branch->extend_days;
            }
        }


        $today = Carbon::today();
        $endDate = Carbon::parse($plan_end_date);

        $diffInDays = $today->diffInDays($endDate, false);
        $inextendDate = $endDate->copy()->addDays($extendDay);
        $diffExtendDay = $today->diffInDays($inextendDate, false);

        $hasFuturePlan = LearnerDetail::where('learner_id', $learner_id)
            ->where('plan_end_date', '>', $today->copy()->addDays(5))->where('status', 0)
            ->exists();
        $hasPastPlan = LearnerDetail::where('learner_id', $learner_id)
            ->where('plan_end_date', '<=', $today->copy()->addDays(5))
            ->exists();

        $is_renew_update = alreadyRenewed($learner_id);
        $start_date = LearnerDetail::where('learner_id', $learner_id)
            ->where('plan_start_date',  '>', now())->where('status', 0)
            ->exists();
        $isfuture_booking = $start_date && !$hasPastPlan;
        $startDetail = LearnerDetail::where('learner_id', $learner_id)
            ->where('plan_start_date', '>=', $today->toDateString())->where('status', 0)->select('plan_start_date')->orderBy('plan_start_date')->first();
        if ($startDetail) {
            $start_date = Carbon::parse($startDetail->plan_start_date);

            $startfrom = $today->diffInDays($start_date, false);
            $startDate = $startDetail->plan_start_date;
        } else {
            $startfrom = null;
            $startDate = null;
        }

        if (Learner::where('id', $learner_id)->where('frozen_status', 1)->exists()) {
            return '<span class="text-success">Frozen</span>';
        } elseif ($isfuture_booking) {
            $formattedStartDate = !empty($startDate) ? date('j M Y', strtotime($startDate)) : '';
            return '<span style="color: #C09600;">Plan start on ' . $formattedStartDate . '</span>';
        } elseif ($is_renew_update) {
            return '<span class="text-success"> 1 Plan in Queue</span>';
        } elseif ($diffInDays > 0) {
            return '<span class="text-success">Plan Expires in ' . $diffInDays . ' days</span>';
        } elseif ($diffInDays < 0 && $diffExtendDay > 0) {
            return '<span class="text-danger fs-10 d-block">Extension active! ' . abs($diffExtendDay) . ' days left.</span>';
        } elseif ($diffInDays < 0 && $diffExtendDay == 0) {
            return '<span class="text-danger fs-10 d-block">Extension ends today</span>';
        } elseif ($diffInDays == 0) {
            return '<span class="text-warning fs-10 d-block">Plan Expires today</span>';
        } else {
            return '<span class="text-danger fs-10 d-block">Plan Expired ' . abs($diffInDays) . ' days ago</span>';
        }
    }
}
if (!function_exists('whatsappReceiptMessage')) {
    function whatsappReceiptMessage($learner, $transaction = null, $branchName = null)
    {
        // Accepts precomputed $transaction/$branchName so list views can batch
        // these instead of hitting the DB per row. Also skips makeTinyUrl()'s
        // blocking external HTTP call — the signed receipt route is already short,
        // and shortening it per-row was adding a synchronous network round trip
        // (up to 5s each) to every row of the learner list.
        $transaction = $transaction ?? learnerTransaction($learner->id, $learner->learner_detail_id);
        $branchName = $branchName ?? getCurrentBranchName();

        $receiptUrl = null;
        if ($transaction) {
            $receiptUrl = \Illuminate\Support\Facades\URL::signedRoute('receipt.signed', ['transactionId' => $transaction->id]);
        }

        return rawurlencode(
            "Dear {$learner->name},\n\n"
                . "Welcome to " . $branchName . ". We are pleased to have you with us.\n\n"

                . "*Learner Information*\n"
                . "Name: {$learner->name}\n"
                . "Member ID: {$learner->learner_no}\n"
                . "Seat No: " . ($learner->seat_no ? getSeatDisplayByMainNo($learner->seat_no) : 'GEN') . "\n\n"

                . "*Plan Details*\n"
                . "Plan Name: {$learner->plan_name}\n"
                . "Plan Type: {$learner->plan_type_name}\n"
                . "Start Date: " . Carbon::parse($learner->plan_start_date)->format('d M Y') . "\n"
                . "End Date: " . Carbon::parse($learner->plan_end_date)->format('d M Y') . "\n\n"

                . "*Payment Summary*\n"
                . "Amount Paid: ₹{$transaction->paid_amount}/-\n"
                . "Pending Amount: ₹{$transaction->pending_amount}/-\n\n"

                . "*Download Payment Receipt*\n"
                . "{$receiptUrl}\n\n"

                . "For any assistance, please feel free to contact us.\n\n"
                . "Regards,\n"
                . $branchName
        );
    }
}
if (!function_exists('makeTinyUrl')) {
    function makeTinyUrl($longUrl)
    {
        try {
            if (!$longUrl) {
                return null;
            }

            $apiUrl = 'https://tinyurl.com/api-create.php?url=' . urlencode($longUrl);

            $context = stream_context_create([
                'http' => [
                    'timeout' => 5 // ⏱ avoid hanging request
                ]
            ]);

            $shortUrl = @file_get_contents($apiUrl, false, $context);

            return $shortUrl ?: $longUrl; // fallback to original URL
        } catch (\Exception $e) {
            \Log::error('TinyURL Error', [
                'url' => $longUrl,
                'error' => $e->getMessage()
            ]);

            return $longUrl; // fallback
        }
    }
}

if (!function_exists('calculatePlanDays')) {

    function calculatePlanDays(
        int $number,
        string $type,
        ?int $baseMonthDays = null
    ): ?int {

        $type = strtoupper($type);

        if ($type === 'MONTH') {
            return $baseMonthDays
                ? $baseMonthDays * $number
                : null; // safety fallback
        }

        if ($type === 'WEEK') {
            return $number * 7;
        }

        if ($type === 'DAY') {
            return $number;
        }

        return null;
    }
}

if (!function_exists('authLibraryId')) {

    /**
     * Historically library_api-only; now just delegates to getLibraryId()
     * so it resolves for every guard (library, library_user, learner,
     * library_api, learner_api). Safe for existing callers — they all live
     * inside library_api-only routes, where the other guards are never
     * simultaneously active.
     */
    function authLibraryId()
    {
        return getLibraryId();
    }
}

if (!function_exists('changeFormate')) {
    function changeFormate($date){
            return \Carbon\Carbon::parse($date)->format('d-m-Y');
    }
}

if (!function_exists('learnerReceiptPayloadByTransactionId')) {
    function receiptLocalAssetPath(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }

        $path = str_replace('\\', '/', $path);
        if (preg_match('/^https?:\/\//i', $path)) {
            $parsedPath = parse_url($path, PHP_URL_PATH) ?: '';
            $path = ltrim($parsedPath, '/');
        }

        foreach (['/storage/', 'storage/'] as $needle) {
            if (str_contains($path, $needle)) {
                $path = substr($path, strpos($path, $needle) + strlen($needle));
                $storagePath = storage_path('app/public/' . ltrim($path, '/'));
                if (file_exists($storagePath)) {
                    return $storagePath;
                }
            }
        }

        $relativePath = ltrim($path, '/');
        $candidates = [
            public_path($relativePath),
            public_path('public/' . $relativePath),
            storage_path('app/public/' . $relativePath),
        ];

        foreach ($candidates as $candidate) {
            if (file_exists($candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    function receiptSeatDisplay($seatNo): string
    {
        if (empty($seatNo)) {
            return 'GEN';
        }

        return (string) (getSeatDisplayShortFloorName($seatNo) ?: $seatNo);
    }

    function receiptTemplateLogoPath(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }

        $path = str_replace('\\', '/', $path);
        if (preg_match('/^https?:\/\//i', $path)) {
            $path = ltrim(parse_url($path, PHP_URL_PATH) ?: '', '/');
        }

        if (str_contains($path, '/storage/')) {
            $path = substr($path, strpos($path, '/storage/') + 9);
        } elseif (str_starts_with($path, 'storage/')) {
            $path = substr($path, 8);
        }

        $relativePath = ltrim($path, '/');
        $candidates = [
            $relativePath,
            'public/' . $relativePath,
            'storage/' . $relativePath,
        ];

        foreach ($candidates as $candidate) {
            if (file_exists(public_path($candidate))) {
                return $candidate;
            }
        }

        return $relativePath;
    }

    function learnerReceiptPayloadByTransactionId(int $transactionId): array
    {
        $transaction = LearnerTransaction::withoutGlobalScopes()
            ->where('id', $transactionId)
            ->first();

        if (!$transaction) {
            throw new \RuntimeException('Transaction not found');
        }

        $learner = Learner::withoutGlobalScopes()->find($transaction->learner_id);
        $detail = LearnerDetail::withoutGlobalScopes()
            ->with(['plan', 'planType'])
            ->find($transaction->learner_detail_id);

        if (!$learner || !$detail) {
            throw new \RuntimeException('Learner detail not found');
        }

        $library = Library::leftJoin('branches', 'libraries.id', '=', 'branches.library_id')
            ->where('libraries.id', $detail->library_id)
            ->select(
                'libraries.library_name',
                'libraries.email',
                'libraries.library_no',
                'libraries.library_mobile',
                'branches.library_address'
            )
            ->first();

        $branchLogo = Branch::where('id', $transaction->branch_id)->value('library_logo');
        $branchSlug = Branch::where('id', $transaction->branch_id)->value('slug');
        $library_address=Branch::where('id', $transaction->branch_id)->value('library_address');

         $previousTransactions = LearnerTransaction::withoutGlobalScopes()
            ->where('learner_id', $transaction->learner_id)
            ->where('id', '<', $transaction->id)
            ->get(['pending_amount', 'refund']);

        $carryForward = (float) $previousTransactions->sum('pending_amount')
            - (float) $previousTransactions->sum('refund');

        $thatLastActivity = LearnerTransactionActivity::withoutGlobalScopes()
            ->where('learner_transaction_id', $transaction->id)
            ->orderByDesc('id')
            ->first();
        $thatPrevActivity = null;
        if ($thatLastActivity) {
            $thatPrevActivity = LearnerTransactionActivity::withoutGlobalScopes()
                ->where('id', ($thatLastActivity->id - 1))
                ->where('learner_id', $transaction->learner_id)
                ->first();
        }

        $currentAmount = (float) ($thatLastActivity->amount ?? $transaction->paid_amount ?? 0);
        // Carry forward base: previous pending as +ve, extra/refund as -ve
        if($thatLastActivity && $thatPrevActivity && $thatLastActivity->date == $thatPrevActivity->date){
                $carryForward = (float) $thatPrevActivity->amount;
                $currentAmount = (float) $thatLastActivity->amount + (float) $thatPrevActivity->amount;
        }
       
        
        $invoiceDate = \Carbon\Carbon::parse($thatLastActivity->date ?? $transaction->paid_date ?? now())->toDateString();

        $activitySelect = [
            'learner_transaction_id',
            'payment_type',
            'particular',
            'amount',
            'dr_cr',
            'payment_mode',
            'transaction_id',
            'date',
            'created_at'
        ];

        // Detect carry-forward payment on invoice date from previous transaction ids.
        $previousTxnIds = LearnerTransaction::withoutGlobalScopes()
            ->where('learner_id', $transaction->learner_id)
            ->where('id', '<', $transaction->id)
            ->pluck('id')
            ->toArray();

        $hasCarryForwardPaidOnInvoiceDate = LearnerTransactionActivity::withoutGlobalScopes()
            ->where('learner_id', $transaction->learner_id)
            ->whereIn('learner_transaction_id', $previousTxnIds)
            ->where('date', $invoiceDate)
            ->whereIn('payment_type', ['PENDING', 'pending'])
            ->where('amount', '>', 0)
            ->exists();

        if ($hasCarryForwardPaidOnInvoiceDate) {
            // Same-date mixed mode: current txn + previous pending payments done on invoice date.
            $activitiesCollection = LearnerTransactionActivity::withoutGlobalScopes()
                ->where('learner_id', $transaction->learner_id)
                ->where('date', $invoiceDate)
                ->where(function ($q) use ($transaction, $previousTxnIds) {
                    $q->where('learner_transaction_id', $transaction->id)
                      ->orWhere(function ($sq) use ($previousTxnIds) {
                          $sq->whereIn('learner_transaction_id', $previousTxnIds)
                             ->whereIn('payment_type', ['PENDING', 'pending']);
                      });
                })
                ->where(function ($q) {
                    $q->whereNull('dr_cr')
                      ->orWhereIn('dr_cr', ['Cr', 'Settle']);
                })
                ->orderBy('id')
                ->get($activitySelect);
        } else {
            // Normal mode: only current transaction history.
            $activitiesCollection = LearnerTransactionActivity::withoutGlobalScopes()
                ->where('learner_id', $transaction->learner_id)
                ->where('learner_transaction_id', $transaction->id)
                ->where(function ($q) {
                    $q->whereNull('dr_cr')
                      ->orWhereIn('dr_cr', ['Cr', 'Settle']);
                })
                ->orderBy('id')
                ->get($activitySelect);
        }

        // If fully paid and only one row, hide history (optional behavior requested).
        if ((float) ($transaction->pending_amount ?? 0) <= 0 && $activitiesCollection->count() <= 1) {
            $activitiesCollection = collect();
        }

        $activities = $activitiesCollection
            ->map(function ($row) {
                return [
                    'learner_transaction_id' => (int) ($row->learner_transaction_id ?? 0),
                    'payment_type' => $row->payment_type ?? '',
                    'particular' => $row->particular ?? '',
                    'amount' => (float) ($row->amount ?? 0),
                    'dr_cr' => $row->dr_cr ?? '',
                    'payment_mode' => $row->payment_mode ?? '',
                    'transaction_id' => $row->transaction_id ?? '',
                    'date' => !empty($row->date)
                        ? \Carbon\Carbon::parse($row->date)->format('d-m-Y')
                        : ($row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('d-m-Y') : ''),
                ];
            })->values()->toArray();

        // Paid amount = sum of all shown payment-history rows
        $paidAmountOnDate = (float) $activitiesCollection->sum(function ($row) {
            return (float) ($row->amount ?? 0);
        });

        $carryForward = max(0, $carryForward);

        // Paid earlier: transaction-id based previous paid totals (no carry-forward addition).
        $paidEarlierQuery = LearnerTransactionActivity::withoutGlobalScopes()
            ->where('learner_transaction_id', $transaction->id);

        if ($thatLastActivity) {
            $paidEarlierQuery->where('id', '<', $thatLastActivity->id);
        } else {
            // No activity row yet for this transaction, so no "paid earlier" inside this transaction.
            $paidEarlierQuery->whereRaw('1 = 0');
        }

        $paidEarlier = (float) $paidEarlierQuery->sum('amount');

        $invoiceRef = LearnerTransactionActivity::withoutGlobalScopes()
            ->where('learner_id', $transaction->learner_id)
            ->where('learner_transaction_id', $transaction->id)
            ->value('transaction_id') ?? ('TXN_' . $transaction->id);

        // A multi-shift booking lists every seat and shift on the one receipt
        $multiShift = app(\App\Services\MultiShiftService::class)->describe(
            $detail,
            (string) receiptSeatDisplay($detail->seat_no),
            (string) (optional($detail->planType)->name ?? '')
        );

        return [
            'branch_logo' => receiptTemplateLogoPath($branchLogo ?? ''),
            'branch_slug' => $branchSlug ?? '',
            'library_name' => $library->library_name ?? '',
            'library_email' => $library->email ?? '',
            'library_mobile' => $library->library_mobile ?? '',
            'library_address' => $library_address ?? '',
            'library_no' => $library->library_no ?? '',
            'invoice_ref_no' => $invoiceRef,
            'invoice_date' => $transaction->paid_date ?? now()->format('Y-m-d'),
            'learner_no' => $learner->learner_no ?? '',
            'learner_name' => $learner->name ?? '',
            'locker_no' => $learner->locker_no ?? '',
            'seat_no' => $multiShift['seats'],
            'plan_name' => optional($detail->plan)->name ?? '',
            'plan_type' => $multiShift['shifts'],
            'plan_start_date' => $detail->plan_start_date ?? '',
            'plan_end_date' => $detail->plan_end_date ?? '',
            'plan_price' => (float) ($detail->plan_price_id ?? 0),
            'locker_charge' => (float) ($transaction->locker_amount ?? 0),
            'discount_amount' => (float) ($transaction->discount_amount ?? 0),
            'carry_forward' => $carryForward,
            'final_amount' => (float) ($transaction->total_amount ?? 0),
            'paid_amount' => $paidAmountOnDate > 0 ? $paidAmountOnDate : (float) ($transaction->paid_amount ?? 0),
            'pending_amount' => (float) ($transaction->pending_amount ?? 0),
            'activities' => $activities,
            'current_paid' => $currentAmount,
            'paid_earlier' => $paidEarlier,
            'current_transaction_id' => (int) $transaction->id,
        ];
    }
}

if (!function_exists('isCloseSeat')) {
    function isCloseSeat($learnerId)
    {
        return DB::table('learner_operations_log')
            ->where('learner_id', $learnerId)
            ->where('operation', 'closeSeat')
            ->exists();
    }
}

if (!function_exists('getBranchShiftTiming')) {
function getBranchShiftTiming($branchId = false)
{
    if ($branchId === false) {
        $branchId = getCurrentBranch();
    }

    if (!$branchId) {
        return 0;
    }

    // the asked branch, not the one open in the header (PlanType's branch scope)
    $planTypes = PlanType::withoutGlobalScope('branch')->where('branch_id', $branchId)
        ->whereNotNull('start_time')
        ->whereNotNull('end_time')
        ->withTimeWindow()
        ->get();

    if ($planTypes->isEmpty()) {
        return 0;
    }

    $minStart = null;
    $maxEnd   = null;

    foreach ($planTypes as $planType) {
        $start = Carbon::parse($planType->start_time);
        $end   = Carbon::parse($planType->end_time);

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        $minStart = $minStart ? min($minStart, $start) : $start;
        $maxEnd   = $maxEnd ? max($maxEnd, $end) : $end;
    }

    // an overnight shift next to a morning one can make the span pass 24 h; a day is at most 24
    return min(24, round($minStart->diffInMinutes($maxEnd) / 60, 2));
    }
}

if (!function_exists('get_profile_picture_url')) {
    function get_profile_picture_url($path) {
        if (empty($path)) {
            return asset('public/img/student_profile.jpeg');
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        $normalized = ltrim($path, '/');
        if (!str_starts_with($normalized, 'public/')) {
            $normalized = 'public/' . $normalized;
        }
        return asset($normalized);
    }
}

require_once __DIR__ . '/privacy_helper.php';
require_once __DIR__ . '/report_helper.php';
require_once __DIR__ . '/expiry_helper.php';
require_once __DIR__ . '/message_helper.php';

if (!function_exists('portalViewer')) {
    /**
     * The signed-in account viewing a portal page, as [guard, id], or null.
     * Order matches getAuthenticatedUser(): library, library_user, web (admin), learner.
     */
    function portalViewer(): ?array
    {
        foreach (['library', 'library_user', 'web', 'learner'] as $guard) {
            try {
                if (auth()->guard($guard)->check()) {
                    return [$guard, (int) auth()->guard($guard)->id()];
                }
            } catch (\Throwable $e) {
            }
        }

        return null;
    }
}

if (!function_exists('portalWatermark')) {
    /**
     * A short code put (invisibly) on every portal page: it names the account that opened the page
     * without showing who it is. A copied page can be traced with `php artisan portal:watermark {code}`.
     */
    function portalWatermark(?array $viewer = null): string
    {
        $viewer = $viewer ?? portalViewer();
        if (!$viewer) {
            return '';
        }

        return substr(hash_hmac('sha256', $viewer[0] . ':' . $viewer[1], (string) config('app.key')), 0, 12);
    }
}

if (!function_exists('otherPaymentTitle')) {
    /**
     * What an "other payment" was for: token money, or the name typed for an other fee (stored in
     * learner_transaction_activity.particular, e.g. "Exam form fee"). Old rows without a name read "Other fee".
     */
    function otherPaymentTitle($paymentType, $particular = null): string
    {
        $type = strtoupper(trim((string) $paymentType));
        $name = trim((string) $particular);
        if ($type === 'TOKEN MONEY') {
            return 'Token money';
        }
        if ($type === 'MISCELLANEOUS') {
            return ($name !== '' && !in_array(strtolower($name), ['paid by trans', 'system', 'settlement', 'miscellaneous'], true)) ? $name : 'Other fee';
        }

        return ucwords(strtolower($type ?: 'Payment'));
    }
}

if (!function_exists('extraAsPriceAllowed')) {
    /**
     * Extra payment (docs/LEARNER_ADVANCE.md): may the person booking take money above the bill as a
     * higher price (instead of an advance)? Needs the branch switch (branches.allow_higher_price) and the
     * "Charge Above Plan Price" permission (plan for owners, own grant for staff). Web and API.
     */
    function extraAsPriceAllowed($branchId = null): bool
    {
        $branchId = (int) ($branchId ?: getCurrentBranch());
        if (!$branchId || (int) DB::table('branches')->where('id', $branchId)->value('allow_higher_price') !== 1) {
            return false;
        }

        return extraAsPricePermitted();
    }
}

if (!function_exists('extraAsPricePermitted')) {
    /** The "Charge Above Plan Price" permission alone (shows the branch switch). */
    function extraAsPricePermitted(): bool
    {
        $user = getAuthenticatedUser();
        if (!($user instanceof \App\Models\Library || $user instanceof \App\Models\LibraryUser)) {
            foreach (['library_api', 'library_user_api'] as $guard) {
                try {
                    if (auth()->guard($guard)->check()) { $user = auth()->guard($guard)->user(); break; }
                } catch (\Throwable $e) {
                }
            }
        }
        if (!($user instanceof \App\Models\Library || $user instanceof \App\Models\LibraryUser)) {
            return false;
        }

        // read the plan / staff grants directly: the has-permission gate only answers for the web session
        // guards, so through the API (library_api / library_user_api) it always said no
        return in_array('Charge Above Plan Price', \App\Providers\AuthServiceProvider::libraryPermissionNames($user), true);
    }
}

if (!function_exists('libraryPlanAllows')) {
    /**
     * Whether the signed-in library owner / staff may use a plan feature (web or mobile API).
     * Same rule as the has-permission gate: owner = the library's plan, staff = their own permissions
     * inside that plan. No library user (admin, console, a public page) = allowed.
     */
    function libraryPlanAllows(string $permission): bool
    {
        $user = getAuthenticatedUser();
        if (!$user || !($user instanceof \App\Models\Library || $user instanceof \App\Models\LibraryUser)) {
            foreach (['library_api', 'library_user_api'] as $guard) {
                try {
                    if (auth()->guard($guard)->check()) { $user = auth()->guard($guard)->user(); break; }
                } catch (\Throwable $e) {
                }
            }
        }
        if (!($user instanceof \App\Models\Library || $user instanceof \App\Models\LibraryUser)) {
            return true;
        }

        return app(\App\Services\SubscriptionPermissionService::class)->has($user, $permission);
    }
}

if (!function_exists('planLocked')) {
    /**
     * A feature the library's plan does not include but Pro does — shown with a "Pro" badge that opens
     * the upgrade modal (partials/pro-plan-modal), instead of being hidden. False on Pro, for a
     * permission no plan has, and for what only a staff member lacks (that stays hidden).
     */
    function planLocked(?string $permission): bool
    {
        $permission = trim((string) $permission);
        if ($permission === '') {
            return false;
        }
        $request = request();
        $key = 'plan_locked_sets';
        $sets = $request ? $request->attributes->get($key) : null;
        if ($sets === null) {
            $lib = function_exists('getLibrary') ? rescue(fn () => getLibrary(), null, false) : null;
            $planId = (int) ($lib->library_type ?? 0);
            $names = fn ($id) => DB::table('subscription_permission')->join('permissions', 'permissions.id', '=', 'subscription_permission.permission_id')
                ->where('subscription_permission.subscription_id', $id)->whereNull('permissions.deleted_at')
                ->pluck('permissions.name')->map(fn ($n) => trim($n))->flip()->all();
            $sets = ($planId && $planId !== 3) ? ['plan' => $names($planId), 'pro' => $names(3)] : ['plan' => [], 'pro' => []];
            $request?->attributes->set($key, $sets);
        }

        return isset($sets['pro'][$permission]) && !isset($sets['plan'][$permission]);
    }
}
