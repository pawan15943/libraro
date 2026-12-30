<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Scopes\LibraryScope;
use App\Traits\HasBranch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class LearnerTransaction extends Model
{
    use HasFactory,SoftDeletes;
    use HasBranch;
    protected $table = 'learner_transactions';
    protected $guarded = [];
     protected static function booted()
    {
        static::addGlobalScope('withTrashed', function ($builder) {
            $builder->withTrashed();
        });
        static::addGlobalScope(new LibraryScope());

        static::updating(function ($model) {
            if (! Schema::hasColumn($model->getTable(), 'updated_by')) {
                return;
            }

            if (Auth::guard('library_user')->check()) {
                $model->updated_by = Auth::guard('library_user')->id();
            } elseif (Auth::guard('library')->check()) {
                $model->updated_by = Auth::guard('library')->id();
            }
        });
    }

    /** Refund still owed to the learner over all (not deleted) transactions. */
    public static function refundDue(int $learnerId): float
    {
        return max(0, (float) static::where('learner_id', $learnerId)->whereNull('deleted_at')->sum('refund'));
    }

    /**
     * Takes a paid-out refund off this transaction and returns the amount taken.
     * paid_amount is lowered too when it still contains that extra money; otherwise
     * the next plan change would find paid > total and offer the same refund again.
     */
    public function payOutRefund(float $amount): float
    {
        $amount = min($amount, max(0, (float) $this->refund));
        $excess = max(0, (float) $this->paid_amount + (float) $this->sattle_amount - (float) $this->total_amount);

        $this->refund = (float) $this->refund - $amount;
        $this->paid_amount = (float) $this->paid_amount - min($amount, $excess);
        $this->save();

        return $amount;
    }

    public function learner()
    {
        return $this->belongsTo(Learner::class, 'learner_id')->withTrashed();
    }
    public function learnerDetail()
    {
        return $this->belongsTo(LearnerDetail::class, 'learner_detail_id')->withTrashed();
    }

}
