<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasSeatType;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Branch extends Model
{
    use HasFactory;
    use HasSeatType;
    protected $guarded = [];
    use SoftDeletes;

    /** Renewal window (renewWindowDays()): days before a plan ends when it can be renewed / upgraded. */
    public const RENEW_WINDOW_DEFAULT = 5;

    public const RENEW_WINDOW_MAX = 30;

    /**
     * Learner day windows a branch can change (branchDays()): column => [default, max].
     * Defaults are the old fixed rules. change_plan_days / edit_plan_days count from the plan start
     * (open while today < start + days; 0 turns the option off); restore_days counts from the delete
     * (0 = no limit, only "plan not ended" is checked).
     */
    public const DAY_WINDOWS = [
        'renew_window_days' => [self::RENEW_WINDOW_DEFAULT, self::RENEW_WINDOW_MAX],
        'change_plan_days' => [7, 30],
        'edit_plan_days' => [3, 30],
        'restore_days' => [0, 365],
    ];

    protected $casts = [
        'features' => 'array',
        'library_images' => 'array',
    ];
    public function learners()
    {
        return $this->hasMany(Learner::class, 'branch_id');
    }

    public function hour()
    {
        // this branch's own row, not the current branch's (Hour's HasBranch scope would hide other branches)
        return $this->hasOne(Hour::class, 'branch_id')->withoutGlobalScope('branch');
    }

    public function planTypes()
    {
        return $this->hasMany(PlanType::class, 'branch_id')->withoutGlobalScope('branch');
    }

     public function library()
    {
        return $this->belongsTo(Library::class, 'library_id');
    }

     public function state()
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    // Library belongs to a City
    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }
 
    protected static function boot()
    {
        parent::boot();

        // Fires only on creation
        static::creating(function ($branch) {
            if (empty($branch->uuid)) {
                $branch->uuid = (string) Str::uuid();
            }
        });
    }

   

}
