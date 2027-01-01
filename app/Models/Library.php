<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Scopes\LibraryScope;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;

class Library extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;
    use HasRoles;
   
    protected $guarded = []; 
   
    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'password' => 'hashed',
        'email_verified_at' => 'datetime',
        'is_app_verified' => 'boolean',
    ];

    public function isYearlyProPlan(): bool
    {
        if (!$this->is_paid) {
            return false;
        }

        // Determine subscription ID directly from library_type (1 = Basic, 2 = Smart, 3 = Pro)
        $subId = (int) ($this->library_type ?? 0);

        // Fetch Subscription details
        $sub = $this->subscription ?? ($subId ? Subscription::find($subId) : null);
        $subName = strtolower($sub->name ?? '');

        // Plan 1 = Basic, Plan 2 = Smart, Plan 3 = Pro Plan
        $isProPlan = ($subId === 3) || (str_contains($subName, 'pro') && !str_contains($subName, 'basic') && !str_contains($subName, 'smart'));

        if (!$isProPlan) {
            return false;
        }

        // Active transaction check for duration
        $activeTx = $this->library_transactions()
            ->where('is_paid', 1)
            ->where('status', 1)
            ->latest('id')
            ->first();

        // Must be Yearly duration (month = 12, 24, 2, or 5)
        if ($activeTx) {
            return in_array((int) $activeTx->month, [12, 24, 2, 5]);
        }

        return true;
    }

    /**
     * Whether the library may use the mobile apps. The yearly-Pro-plan rule is
     * switched by LIBRARY_APP_REQUIRE_YEARLY_PRO (config app.require_yearly_pro_plan);
     * while it is off every library is eligible.
     */
    public function isAppPlanEligible(): bool
    {
        return !config('app.require_yearly_pro_plan') || $this->isYearlyProPlan();
    }

    protected $guard_name = ['library', 'library_api'];
    
    public function library_transactions()
    {
        return $this->hasMany(LibraryTransaction::class, 'library_id', 'id'); 
        // Adjust the foreign key and local key if necessary
    }
    /*
    |--------------------------------------------------------------------------
    | Account state (login / API access)
    |--------------------------------------------------------------------------
    | libraries.status is NOT set to 1 by a first payment. It is 0 (DB default)
    | from registration until branch/floor/plan setup is finished
    | (LibraryConfigurationService / LibraryController), and goes back to 0
    | (with is_paid = 0) when the plan expires (LoadMenus). So status 0 means
    | one of these, told apart by the paid library_transactions rows:
    |
    |  1. no paid transaction ever        → plan select / retry payment  (allowed, is_last_step 0)
    |  2. every paid plan expired         → plan select / renew          (allowed, is_last_step 0)
    |  3. paid plan valid, setup pending  → branch / shift setup         (allowed)
    |  4. paid plan valid, setup complete → should be active but is not  (blocked)
    */

    public const MSG_DELETED = 'Your account deleted. Please contact our support team for help.';
    public const MSG_NOT_ACTIVE = 'Your account is still not active. Please contact our support team for help.';
    public const MSG_DEACTIVATED = 'Your account has been deactivated. Please contact our support team for help.';
    public const MSG_STAFF_NO_PLAN = 'Your library does not have an active plan. Please ask your library owner to buy or renew the plan.';

    /**
     * Same as accountBlockedMessage(), plus: staff cannot buy or renew a plan
     * (create-order is owner-only), so a library that needs plan selection
     * blocks its staff with a message pointing them to the owner instead of
     * sending them to a plan screen they cannot use.
     */
    public function staffBlockedMessage(): ?string
    {
        return $this->accountBlockedMessage()
            ?? ($this->needsPlanSelection() ? self::MSG_STAFF_NO_PLAN : null);
    }

    /**
     * Cases 1 and 2: inactive library with no valid paid plan — never bought
     * one (no row, or only unpaid / abandoned payment rows) or every paid plan
     * has expired. Login sends it to plan selection (is_last_step 0) so it can
     * buy or renew; it is not blocked and skips the Pro-plan gate.
     */
    public function needsPlanSelection(): bool
    {
        if ((int) $this->status !== 0) {
            return false;
        }

        $paid = $this->latestPaidTransaction();

        return !$paid || $this->isPaidPlanExpired($paid);
    }

    /** Latest paid library transaction (by end date), or null. */
    public function latestPaidTransaction(): ?LibraryTransaction
    {
        return LibraryTransaction::withoutGlobalScopes()
            ->where('library_id', $this->id)
            ->where('is_paid', 1)
            ->orderByDesc('end_date')
            ->orderByDesc('id')
            ->first();
    }

    /** Same validity rule as the expiry check in LoadMenus: end date + extend_days. */
    private function isPaidPlanExpired(LibraryTransaction $paid): bool
    {
        return $paid->end_date
            && \Carbon\Carbon::parse($paid->end_date)->startOfDay()
                ->addDays((int) ($this->extend_days ?? 0))
                ->lt(\Carbon\Carbon::today());
    }

    /**
     * Same conditions LibraryConfigurationService uses to set status = 1:
     * an active branch with a floor, plus plan, plan type and plan price.
     */
    public function isSetupComplete(): bool
    {
        $db = \Illuminate\Support\Facades\DB::class;

        return $db::table('branches')->where('library_id', $this->id)->where('status', 1)->whereNull('deleted_at')->exists()
            && $db::table('floors')
                ->join('branches', 'branches.id', '=', 'floors.branch_id')
                ->where('branches.library_id', $this->id)
                ->where('branches.status', 1)
                ->whereNull('branches.deleted_at')
                ->whereNull('floors.deleted_at')
                ->exists()
            && $db::table('plans')->where('library_id', $this->id)->whereNull('deleted_at')->exists()
            && $db::table('plan_types')->where('library_id', $this->id)->whereNull('deleted_at')->exists()
            && $db::table('plan_prices')->where('library_id', $this->id)->whereNull('deleted_at')->exists();
    }

    /**
     * Message that blocks login / API access, or null when the library may
     * continue (active, or one of the allowed status-0 cases above).
     */
    public function accountBlockedMessage(): ?string
    {
        if ($this->deleted_at !== null) {
            return self::MSG_DELETED;
        }

        if ((int) $this->status !== 0 || $this->needsPlanSelection()) {
            return null; // active, or cases 1 / 2
        }

        return $this->isSetupComplete()
            ? self::MSG_NOT_ACTIVE // case 4
            : null;                // case 3
    }

    public function subscription()
    {
        // withTrashed: a plan switched off in the admin panel (soft-deleted) can no longer be bought,
        // but libraries already on it keep its features until their plan ends
        return $this->belongsTo(Subscription::class, 'library_type', 'id')->withTrashed(); // Assuming 'library_type' in libraries matches 'id' in subscriptions
    }
    
    // public function state()
    // {
    //     return $this->belongsTo(State::class, 'state_id');
    // }

    // // Library belongs to a City
    // public function city()
    // {
    //     return $this->belongsTo(City::class, 'city_id');
    // }

    public function branches()
    {
        return $this->hasMany(Branch::class, 'library_id');
    }

    public function isNotGeneralBranch()
    {
        $branchId = session('branch_id', 0); // session branch_id

        // If specific branch is selected
        if ($branchId > 0) {
            $branch = $this->branches->where('id', $branchId)->first();
            return $branch && $branch->seat_type != 'general';
        }

        // If "All Branches" selected (branch_id = 0)
        // Check if ANY branch is not 'general'
        return $this->branches->contains(function($branch) {
            return $branch->seat_type != 'general';
        });
    }

    public function devices()
    {
        return $this->morphMany(\App\Models\DeviceToken::class, 'user');
    }
 
        // public function sendPasswordResetNotification($token)
        // {
        //     $this->notify(new ResetPassword($token));
        // }
    
}
