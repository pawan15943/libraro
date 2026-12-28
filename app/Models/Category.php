<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    protected $guarded = [];

    /**
     * Name for display on the site: some names were saved as multi-line lists with
     * "👉" markers ("👉 Library Management\n👉 Technology"), so show only the first one.
     */
    public function getDisplayNameAttribute(): string
    {
        foreach (preg_split('/[\r\n,]+/u', (string) $this->name) as $part) {
            $part = trim(str_replace('👉', '', $part));
            if ($part !== '') {
                return $part;
            }
        }

        return '';
    }
}
