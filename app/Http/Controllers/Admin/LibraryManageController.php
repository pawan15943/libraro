<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Library;
use App\Models\LibraryTransaction;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\PlanType;
use App\Models\Subscription;
use App\Support\LibraryContact;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Admin panel: one library's hub page + section-wise edits (admin guard only).
 *
 * Every action changes only the `libraries` row named in its docblock — no API, library-owner
 * or learner code path is touched. Who may do what (decided with the product owner):
 *   own permission  : basic info + verification, status/plan, delete + restore (App\Support\AdminPermissions)
 *   superadmin only : login email, password   (both enforced on the routes)
 */
class LibraryManageController extends Controller
{
    /**
     * Shifts made by the (not yet live) advanced-shift feature: booking_mode other than fixed,
     * a parent shift, or a second time window. Admin pages show them read-only and never save them.
     * Columns may not exist on the live database, so each is checked first.
     */
    public static function advancedShiftIds($shifts): array
    {
        static $cols;
        $cols ??= [
            'booking_mode' => Schema::hasColumn('plan_types', 'booking_mode'),
            'parent_id' => Schema::hasColumn('plan_types', 'parent_id'),
            'start_time_2' => Schema::hasColumn('plan_types', 'start_time_2'),
        ];

        return collect($shifts)->filter(fn ($s) => ($cols['booking_mode'] && ! in_array($s->booking_mode, [null, '', 'fixed'], true))
            || ($cols['parent_id'] && $s->parent_id)
            || ($cols['start_time_2'] && $s->start_time_2))
            ->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /** library/show/{id}: the hub. Soft-deleted libraries open too, so they can be restored. */
    public function show($id = null)
    {
        if ($id === null) {
            return redirect()->route('library');
        }

        $library = Library::withTrashed()->findOrFail($id);
        // withTrashed: old payments may point to a plan that was removed later — still show its name
        $subscriptionPlans = Subscription::withTrashed()->orderBy('id')->get(['id', 'name', 'max_seats', 'max_branches', 'deleted_at']);
        $plan = $subscriptionPlans->firstWhere('id', $library->library_type);

        $transactions = LibraryTransaction::withoutGlobalScopes()
            ->where('library_id', $library->id)
            ->orderByDesc('id')
            ->get();
        // current = the paid plan running today; if none runs, the one that ended last.
        // Renewals paid in advance (start in the future) are listed separately as $queued.
        $today = Carbon::today()->toDateString();
        $paid = $transactions->where('is_paid', 1)->filter(fn ($t) => $t->start_date && $t->end_date);
        $queued = $paid->filter(fn ($t) => $t->start_date > $today)->sortBy('start_date')->values();
        $current = $paid->filter(fn ($t) => $t->start_date <= $today && $t->end_date >= $today)->sortByDesc('end_date')->first()
            ?? $paid->filter(fn ($t) => $t->start_date <= $today)->sortByDesc('end_date')->first();

        $branches = DB::table('branches')
            ->leftJoin('cities', 'cities.id', '=', 'branches.city_id')
            ->leftJoin('states', 'states.id', '=', 'branches.state_id')
            ->where('branches.library_id', $library->id)
            ->whereNull('branches.deleted_at')
            ->orderBy('branches.id')
            ->get(['branches.*', 'cities.city_name', 'states.state_name']);

        $branchIds = $branches->pluck('id');
        $floorsByBranch = DB::table('floors')->whereIn('branch_id', $branchIds)->whereNull('deleted_at')
            ->orderBy('from_seat')->get()->groupBy('branch_id');
        $hoursByBranch = DB::table('hour')->whereIn('branch_id', $branchIds)->whereNull('deleted_at')
            ->orderBy('id')->get()->keyBy('branch_id');

        $learnerCount = DB::table('learners')->where('library_id', $library->id)->whereNull('deleted_at')->count();

        // Shifts & plans (read-only summary; editing happens on the branch pages).
        // Not named $plans / $planTypes: AppServiceProvider's View::composer('*') overwrites those.
        $libraryPlans = Plan::withoutGlobalScopes()->where('library_id', $library->id)->whereNull('deleted_at')
            ->orderByRaw("FIELD(type,'DAY','WEEK','MONTH','YEAR','CUSTOM')")->orderBy('plan_id')->get();
        $monthlyPlan = $libraryPlans->first(fn ($p) => (int) $p->plan_id === 1 && $p->type === 'MONTH');
        $shiftsByBranch = PlanType::withoutGlobalScopes()->where('library_id', $library->id)->whereNull('deleted_at')
            ->orderBy('id')->get()->groupBy('branch_id');
        $monthlyPrices = $monthlyPlan
            ? PlanPrice::withoutGlobalScopes()->where('plan_id', $monthlyPlan->id)->whereNull('deleted_at')->pluck('price', 'plan_type_id')
            : collect();

        return view('administrator.libraries.show', compact(
            'library', 'subscriptionPlans', 'plan', 'transactions', 'current', 'queued', 'branches', 'learnerCount',
            'libraryPlans', 'shiftsByBranch', 'monthlyPrices', 'floorsByBranch', 'hoursByBranch'
        ) + [
            'advancedShifts' => self::advancedShiftIds($shiftsByBranch->flatten()),
            'setupSteps' => app(\App\Services\Admin\LibrarySetupService::class)->steps($library),
        ]);
    }

    /** libraries.library_name, library_mobile, library_owner */
    public function updateBasic(Request $request, $id)
    {
        $library = Library::findOrFail($id);
        LibraryContact::keepSaved($request, ['library_mobile' => $library->library_mobile]);
        $data = $this->validateFor($request, 'basic', [
            'library_name' => 'required|string|max:191',
            'library_mobile' => 'required|digits:10',
            'library_owner' => 'nullable|string|max:50',
        ], [
            'library_mobile.digits' => 'Mobile number must be exactly 10 digits.',
        ]);

        $library->fill($data)->save();

        return $this->back($library, 'Basic info updated.');
    }

    /**
     * libraries.email (+ email_verified_at = null, new email_otp).
     * A changed address must be verified again: the owner gets the usual OTP mail and the
     * existing login → OTP screen takes over on their next login.
     */
    public function updateEmail(Request $request, $id)
    {
        $library = Library::findOrFail($id);
        $data = $this->validateFor($request, 'email', [
            'email' => ['required', 'email', 'max:191', Rule::unique('libraries', 'email')->ignore($library->id)],
        ], [
            'email.unique' => 'Another library already uses this e-mail.',
        ]);

        if (strcasecmp($data['email'], (string) $library->email) === 0) {
            return $this->back($library, 'E-mail is unchanged.', 'info');
        }

        $library->email = $data['email'];
        $library->email_verified_at = null;
        $library->email_otp = (string) random_int(100000, 999999);
        $library->save();

        $sent = $this->mailOtp($library);

        return $sent
            ? $this->back($library, "Login e-mail changed. A verification code was sent to {$library->email}.")
            : $this->back($library, "Login e-mail changed, but the verification mail could not be sent. OTP: {$library->email_otp}", 'warning');
    }

    /** libraries.password (hash only — the plain text is never stored) */
    public function updatePassword(Request $request, $id)
    {
        $library = Library::findOrFail($id);
        $data = $this->validateFor($request, 'password', [
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'password.confirmed' => 'Both passwords must match.',
        ]);

        $library->password = Hash::make($data['password']);
        $library->save();

        return $this->back($library, 'Password updated. Share it with the owner securely.');
    }

    /**
     * libraries.status, library_type.
     * Note: LoadMenus re-activates a library (and resets library_type) when it has a running paid
     * transaction, so this is an override for edge cases, not a replacement for "Make payment".
     */
    public function updateStatus(Request $request, $id)
    {
        $library = Library::findOrFail($id);
        $data = $this->validateFor($request, 'status', [
            'status' => 'required|in:0,1',
            'library_type' => 'nullable|exists:subscriptions,id',
        ]);

        // switching on follows the owner's flow: paid plan + complete set-up (an unpaid one is switched off again at night)
        if ((int) $data['status'] === 1 && (int) $library->status !== 1) {
            $setup = app(\App\Services\Admin\LibrarySetupService::class);
            $reason = $setup->blockedReason($library) ?? ($setup->isReady($library) ? null
                : 'The set-up is not complete: an active branch, a plan, a shift and its price are needed.');
            if ($reason) {
                return $this->back($library, "Not activated. {$reason}", 'error');
            }
        }

        $library->status = (int) $data['status'];
        $library->library_type = $data['library_type'] ?? null;
        $library->save();

        return $this->back($library, 'Status & plan updated.');
    }

    /** New email_otp + the existing "Verify Your Email Address" mail. Unverified libraries only. */
    public function sendVerification($id)
    {
        $library = Library::findOrFail($id);

        if ($library->email_verified_at) {
            return $this->back($library, 'This e-mail is already verified.', 'info');
        }

        $library->email_otp = (string) random_int(100000, 999999);
        $library->save();

        return $this->mailOtp($library)
            ? $this->back($library, 'Verification mail sent to ' . LibraryContact::email($library->email) . '.')
            : $this->back($library, "The mail could not be sent. New OTP: {$library->email_otp}", 'warning');
    }

    /** Soft delete (deleted_at). Branches, learners and payments stay untouched; restore brings it back. */
    public function destroy(Request $request, $id)
    {
        $library = Library::findOrFail($id);
        $request->validate(['confirm_name' => 'required|string']);

        if (mb_strtolower(trim($request->confirm_name)) !== mb_strtolower(trim($library->library_name))) {
            return back()->with('error', 'The library name did not match, so nothing was deleted.');
        }

        $library->delete();

        return redirect()->route('library')->with('success', mb_strtoupper($library->library_name) . " was deleted. You can restore it from the Deleted filter.");
    }

    /** Clears deleted_at. */
    public function restore($id)
    {
        $library = Library::onlyTrashed()->findOrFail($id);
        $library->restore();

        return redirect()->route('library.show', $library->id)->with('success', mb_strtoupper($library->library_name) . " was restored.");
    }

    /* ------------------------------------------------------------------ */

    /** Validate and, on failure, remember which drawer to reopen (`_ax_form`). */
    private function validateFor(Request $request, string $form, array $rules, array $messages = []): array
    {
        $v = validator($request->all(), $rules, $messages);
        if ($v->fails()) {
            throw new \Illuminate\Validation\ValidationException(
                $v,
                back()->withErrors($v)->withInput($request->except('password', 'password_confirmation') + ['_ax_form' => $form])
            );
        }

        return $v->validated();
    }

    private function back(Library $library, string $msg, string $type = 'success')
    {
        $to = url()->previous() ?: route('library.show', $library->id);

        return redirect($to)->with($type, $msg);
    }

    private function mailOtp(Library $library): bool
    {
        $data = ['name' => $library->library_name, 'email' => $library->email, 'otp' => $library->email_otp];

        try {
            Mail::send('email.verify-email', $data, function ($m) use ($data) {
                $m->to($data['email'], $data['name'])->subject('Verify Your Email Address');
            });

            return true;
        } catch (\Throwable $e) {
            Log::error('Admin: library verification mail failed', ['library_id' => $library->id, 'message' => $e->getMessage()]);

            return false;
        }
    }
}
