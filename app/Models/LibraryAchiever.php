<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A selected student / topper of a library (Settings → Student selections). Library-wide: entered once, shown
 * on the public page of every branch. No branch scope on purpose; always query with library_id.
 */
class LibraryAchiever extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = ['status' => 'boolean', 'year' => 'integer', 'sort_order' => 'integer'];

    /** Live, newest year first, then the owner's order. */
    public function scopeShown($query, int $libraryId)
    {
        return $query->where('library_id', $libraryId)->where('status', true)
            ->orderByDesc('year')->orderBy('sort_order')->orderByDesc('id');
    }

    /** Public URL of the photo, or null. Photos live in public/upload/achievers. */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? asset('public/' . ltrim($this->photo, '/')) : null;
    }
}
