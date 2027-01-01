<?php

namespace App\Models\Crm;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One entry of a lead's timeline. */
class CrmActivity extends Model
{
    protected $guarded = [];

    protected $casts = ['meta' => 'array'];

    public const ICONS = [
        'created' => 'ci ci-plus', 'import' => 'ci ci-upload', 'sync' => 'ci ci-refresh-cw',
        'call' => 'ci ci-phone', 'stage' => 'ci ci-flag', 'note' => 'ci ci-file-text',
        'whatsapp' => 'ci ci-whatsapp', 'sms' => 'ci ci-message-square', 'assigned' => 'ci ci-user-check',
        'reminder' => 'ci ci-bell', 'edit' => 'ci ci-pencil', 'enrolled' => 'ci ci-trophy',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getIconAttribute(): string
    {
        return self::ICONS[$this->type] ?? 'ci ci-circle-dot';
    }
}
