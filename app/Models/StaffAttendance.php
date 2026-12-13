<?php

namespace App\Models;

use App\Traits\HasBranch;
use Illuminate\Database\Eloquent\Model;

/** One staff member's attendance for one branch and day (docs/STAFF_ATTENDANCE.md). */
class StaffAttendance extends Model
{
    use HasBranch;

    protected $guarded = [];

    protected $casts = [
        'date' => 'date',
        'in_time' => 'datetime',
        'out_time' => 'datetime',
        'punches' => 'integer',
    ];

    public function staff()
    {
        return $this->belongsTo(LibraryUser::class, 'library_user_id')->withTrashed();
    }

    public function logs()
    {
        return $this->hasMany(StaffAttendanceLog::class, 'staff_attendance_id')->orderBy('punch_at');
    }

    /** Minutes between the first and the last scan, null while only the in-scan exists. */
    public function workedMinutes(): ?int
    {
        return $this->out_time ? (int) $this->in_time->diffInMinutes($this->out_time) : null;
    }
}
