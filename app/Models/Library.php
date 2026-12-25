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

    protected $guard_name = ['library', 'library_api'];
    
    public function library_transactions()
    {
        return $this->hasMany(LibraryTransaction::class, 'library_id', 'id'); 
        // Adjust the foreign key and local key if necessary
    }
    /**
     * Login-blocking message for a deleted/inactive library, or null if the
     * account may log in. Based on the latest library transaction:
     *  - deleted                          → account deleted
     *  - never paid (is_paid = 0)         → allowed (onboarding: plan select / payment)
     *  - inactive, end date passed        → deactivated
     *  - inactive, paid, end date not passed → still not active
     *  - inactive, not paid               → payment not received
     */
    public function accountBlockedMessage(): ?string
    {
        if ($this->deleted_at !== null) {
            return 'Your account deleted. Please contact our support team for help.';
        }

        // New libraries are created with status 0 (DB default) and stay that
        // way until their first payment. They must still be able to log in and
        // reach plan selection / payment, so never block a never-paid library.
        if ((int) $this->status !== 0 || !$this->is_paid) {
            return null;
        }

        $tx = LibraryTransaction::withoutGlobalScopes()
            ->where('library_id', $this->id)
            ->latest('id')
            ->first();

        $isPaid = $tx && (int) $tx->is_paid === 1;
        $isExpired = $tx && $tx->end_date
            && \Carbon\Carbon::parse($tx->end_date)->startOfDay()->lt(\Carbon\Carbon::today());

        if ($isExpired) {
            return 'Your account has been deactivated. Please contact our support team for help.';
        }

        if ($isPaid) {
            return 'Your account is still not active. Please contact our support team for help.';
        }

        return 'Your Payment is not received yet, so your account is not active.';
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'library_type', 'id'); // Assuming 'library_type' in libraries matches 'id' in subscriptions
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
