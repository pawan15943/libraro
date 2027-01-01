<?php

namespace App\Models\Crm;

use App\Models\Library;
use App\Models\User;
use App\Support\LibraryContact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmLead extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'next_follow_up_at' => 'datetime',
        'last_called_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public const SOURCES = [
        'manual' => 'Added by hand',
        'import' => 'Uploaded',
        'signup' => 'Registered – not paid',
        'website' => 'Website',
        'demo' => 'Demo request',
        'inquiry' => 'Contact inquiry',
        'referral' => 'Referral',
        'old-leads' => 'Old leads page',
    ];

    public const PRIORITIES = ['hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold'];

    public function stage(): BelongsTo
    {
        return $this->belongsTo(CrmStage::class, 'stage_id');
    }

    public function subStage(): BelongsTo
    {
        return $this->belongsTo(CrmStage::class, 'sub_stage_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class, 'library_id');
    }

    public function lastDisposition(): BelongsTo
    {
        return $this->belongsTo(CrmDisposition::class, 'last_disposition_id');
    }

    public function calls(): HasMany
    {
        return $this->hasMany(CrmCall::class, 'lead_id')->latest('called_at');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(CrmReminder::class, 'lead_id')->orderBy('remind_at');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'lead_id')->latest('id');
    }

    /** Leads still being worked: not Enrolled, Not interested or Invalid. */
    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNotIn('stage_id', CrmStage::closedIds() ?: [0]);
    }

    public function scopeClosed(Builder $q): Builder
    {
        return $q->whereIn('stage_id', CrmStage::closedIds() ?: [0]);
    }

    /**
     * Order for calling: due follow-ups (today / overdue) → never called → follow-ups on a later
     * day → already called with nothing planned → closed. Same groups as callGroup().
     */
    public function scopeToCallFirst(Builder $q): Builder
    {
        $due = now()->endOfDay()->toDateTimeString();
        $closed = implode(',', array_map('intval', CrmStage::closedIds())) ?: '0';

        return $q->orderByRaw("CASE WHEN stage_id IN ({$closed}) THEN 4 WHEN next_follow_up_at <= ? THEN 0 WHEN calls_count = 0 THEN 1 WHEN next_follow_up_at IS NOT NULL THEN 2 ELSE 3 END", [$due])
            // follow-ups: the earliest first
            ->orderByRaw('CASE WHEN calls_count = 0 AND next_follow_up_at > ? THEN NULL ELSE next_follow_up_at END', [$due])
            // already called: the longest waiting first
            ->orderBy('last_called_at')
            // never called: hot, warm, cold, then the newest
            ->orderByRaw("FIELD(priority,'hot','warm','cold')")
            ->orderByDesc('id');
    }

    /** Heading of the part of the list this lead is in (see scopeToCallFirst). */
    public function callGroup(): string
    {
        return match (true) {
            $this->is_closed => 'Closed',
            $this->next_follow_up_at && $this->next_follow_up_at->lte(now()->endOfDay()) => 'Follow-up due',
            ! $this->calls_count => 'Not called yet',
            (bool) $this->next_follow_up_at => 'Follow-up on a later day',
            default => 'Already called',
        };
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->library_name ?: ($this->contact_name ?: '+91 '.$this->shown_mobile);
    }

    /** Number for the screen: 9xxx5xxx10 unless the signed-in admin may see it (never write this back). */
    public function getShownMobileAttribute(): string
    {
        return (string) LibraryContact::mobile($this->mobile);
    }

    /** Free text about this lead (notes, sent messages) with its own hidden number / e-mail masked too. */
    public function hideContactIn(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }
        foreach (array_filter([$this->mobile, $this->alt_mobile]) as $number) {
            $text = str_replace($number, LibraryContact::mobile($number), $text);
        }

        return $this->email ? str_ireplace($this->email, LibraryContact::email($this->email), $text) : $text;
    }

    /** Opposite of hideContactIn(), for a text that was shown masked in a form and is saved again. */
    public function restoreContactIn(?string $text): ?string
    {
        foreach (array_filter([$this->mobile, $this->alt_mobile, $this->email]) as $value) {
            $mask = str_contains($value, '@') ? LibraryContact::email($value) : LibraryContact::mobile($value);
            $text = $text === null ? null : str_replace($mask, $value, $text);
        }

        return $text;
    }

    public function getIsClosedAttribute(): bool
    {
        return in_array($this->stage_id, CrmStage::closedIds(), true);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->next_follow_up_at && $this->next_follow_up_at->isPast();
    }

    public function getWhatsappNumberAttribute(): string
    {
        return '91'.$this->mobile;
    }

    /** Data for the call / message / follow-up sheets (read by public/js/admin-crm.js). */
    public function sheetData(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->display_name,
            'contact' => $this->contact_name,
            'library' => $this->library_name,
            'mobile' => $this->shown_mobile,
            'stage' => $this->stage_id,
            'sub' => $this->sub_stage_id,
            'priority' => $this->priority,
            'source' => $this->source,
            'urls' => [
                'call' => route('crm.calls.store', $this->id),
                'history' => route('crm.calls.history', $this->id),
                'message' => route('crm.messages.store', $this->id),
                'reminder' => route('crm.reminders.store', $this->id),
                'stage' => route('crm.leads.stage', $this->id),
                'show' => route('crm.leads.show', $this->id),
            ],
        ];
    }

    public static function normaliseMobile(?string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $raw);
        $digits = strlen($digits) > 10 ? substr($digits, -10) : $digits;

        return preg_match('/^[6-9]\d{9}$/', $digits) ? $digits : null;
    }
}
