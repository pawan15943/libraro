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

class Learner extends Authenticatable
{
    use HasApiTokens;
    use Notifiable;
    use HasRoles;
    use HasFactory,SoftDeletes;
    use HasBranch;
    use HasSeatType;

    
    protected $guarded = [];
    
     protected static function booted()
    {
        static::addGlobalScope('withTrashed', function ($builder) {
            $builder->withTrashed();
        });

        // learner_no is the login id: always set, unique across libraries (unique index).
        static::creating(function (Learner $learner) {
            if (blank($learner->learner_no)) {
                $learner->learner_no = generateLearnerCode();
            }
        });
    }

    /**
     * Two learners created at the same moment can be handed the same next code;
     * the unique index rejects the second one, which then takes a fresh code.
     */
    public function save(array $options = [])
    {
        if ($this->exists) {
            return parent::save($options);
        }

        for ($attempt = 1; ; $attempt++) {
            try {
                return parent::save($options);
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                if ($attempt >= 5 || ! str_contains($e->getMessage(), 'learner_no')) {
                    throw $e;
                }
                $this->learner_no = generateLearnerCode();
            }
        }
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
