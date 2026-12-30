<?php

namespace App\Models\Crm;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** District → agent: unassigned leads from this district are given to the agent automatically. */
class CrmDistrictRule extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    /** District names are compared trimmed and case-insensitive. */
    public static function key(?string $district): string
    {
        return mb_strtolower(trim((string) $district));
    }
}
