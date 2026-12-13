<?php

namespace App\Models;

use App\Traits\HasBranch;
use Illuminate\Database\Eloquent\Model;

/** A single staff QR scan (docs/STAFF_ATTENDANCE.md). */
class StaffAttendanceLog extends Model
{
    use HasBranch;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = [
        'punch_at' => 'datetime',
    ];

    public function staff()
    {
        return $this->belongsTo(LibraryUser::class, 'library_user_id')->withTrashed();
    }
}
