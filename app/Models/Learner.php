<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Scopes\LibraryScope;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasBranch;
use App\Traits\HasSeatType;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class Learner extends Authenticatable
{
    use HasApiTokens;
    use Notifiable;
    use HasRoles;
    use HasFactory,SoftDeletes;
    use HasBranch;
    use HasSeatType;

    
    protected $guarded = [];

    public const MSG_DELETED = 'Your account has been deleted. Please contact the library owner.';
    public const MSG_PLAN_CLOSED = 'Your subscription plan is closed. Please contact the library owner.';
    public const MSG_PLAN_EXPIRED = 'Your plan has expired. Please contact your library owner.';
    public const MSG_NOT_ACTIVE = 'Your seat is not active. Please contact your library.';

    /**
     * Why this learner cannot log in (app and web), or null when allowed.
     * learners.status decides access; the latest plan only decides the message.
     */
    public function loginBlockedMessage(): ?string
    {
        if ($this->deleted_at !== null) {
            return self::MSG_DELETED;
        }

        if ((int) $this->status === 1) {
            return null;
        }

        $detail = LearnerDetail::withoutGlobalScopes()
            ->where('learner_id', $this->id)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->first();

        if (!$detail) {
            return self::MSG_NOT_ACTIVE;
        }

        // Checked before expiry: closing a seat also sets plan_end_date to today.
        $isClosed = DB::table('learner_operations_log')
            ->where('learner_detail_id', $detail->id)
            ->where('operation', 'closeSeat')
            ->exists();

        if ($isClosed) {
            return self::MSG_PLAN_CLOSED;
        }

        $extendDays = (int) Branch::withoutGlobalScopes()->where('id', $detail->branch_id)->value('extend_days');

        if ($detail->plan_end_date
            && Carbon::parse($detail->plan_end_date)->startOfDay()->addDays($extendDays)->lt(Carbon::today())) {
            return self::MSG_PLAN_EXPIRED;
        }

        return self::MSG_NOT_ACTIVE; // e.g. upcoming plan
    }
    
     protected static function booted()
    {
        static::addGlobalScope('withTrashed', function ($builder) {
            $builder->withTrashed();
        });
    }
    
    public function planType()
    {
        return $this->belongsTo(PlanType::class, 'plan_type_id', 'id')
                    ->where('library_id', getLibraryId())->where('branch_id', getCurrentBranch());  // PlanType specific to library
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id', 'id')
                    ->where('library_id', getLibraryId()); 
    }

    public function learnerDetails()
    {
        return $this->hasMany(LearnerDetail::class);
    }
     public function learnerDetail()
    {
        return $this->belongsTo(LearnerDetail::class, 'learner_detail_id');
    }

    public function learnerTransactions()
    {
        return $this->hasMany(LearnerTransaction::class);
    }
     // 🔥 IMPORTANT (use this in UI)
    public function latestTransaction()
    {
        return $this->hasOne(LearnerTransaction::class)->latestOfMany();
    }

    public function getEmailAttribute($value)
    {
        return decryptData($value);
    }

    public function getMobileAttribute($value)
    {
        return decryptData($value);
    }

  
}
