<?php

namespace App\Services\Crm;

use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmCall;
use App\Models\Crm\CrmDisposition;
use App\Models\Crm\CrmDistrictRule;
use App\Models\Crm\CrmImport;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmReminder;
use App\Models\Crm\CrmStage;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Everything that changes a lead: create, edit, stage / status, calls with
 * their disposition, follow-up reminders, messages, assignment and imports.
 * Every change writes a timeline entry (crm_activities).
 */
class CrmLeadService
{
    public static function can(?User $user, string $permission): bool
    {
        return $user && Gate::forUser($user)->allows('has-permission', [$permission]);
    }

    public static function seesAll(?User $user): bool
    {
        return self::can($user, 'crm-view-all-leads');
    }

    /** Leads the user may see: all for managers, own + unassigned for agents. */
    public function visibleTo(User $user): Builder
    {
        $q = CrmLead::query();
        if (! self::seesAll($user)) {
            $q->where(fn ($w) => $w->where('assigned_to', $user->id)->orWhereNull('assigned_to'));
        }

        return $q;
    }

    public function findVisible(User $user, int $id): CrmLead
    {
        return $this->visibleTo($user)->findOrFail($id);
    }

    /** People who can be given leads (have crm-view-leads), for assign pickers. */
    public function agents(): \Illuminate\Support\Collection
    {
        return User::orderBy('name')->get()->filter(fn ($u) => self::can($u, 'crm-view-leads'))->values();
    }

    public function create(array $data, ?User $by, string $source = 'manual', ?int $importId = null): CrmLead
    {
        $mobile = CrmLead::normaliseMobile($data['mobile'] ?? null);
        if (! $mobile) {
            throw ValidationException::withMessages(['mobile' => 'Enter a valid 10 digit Indian mobile number.']);
        }
        if (CrmLead::withTrashed()->where('mobile', $mobile)->exists()) {
            throw ValidationException::withMessages(['mobile' => 'A lead with this mobile number already exists.']);
        }

        [$stageId, $subId] = $this->defaultStage($source, $data['stage_id'] ?? null, $data['sub_stage_id'] ?? null);

        // nobody picked an agent: the district rule (if any) decides
        $autoRule = empty($data['assigned_to']) ? $this->districtRuleFor($data['district'] ?? null) : null;
        if ($autoRule) {
            $data['assigned_to'] = $autoRule->user_id;
        }

        return DB::transaction(function () use ($data, $by, $source, $importId, $mobile, $stageId, $subId, $autoRule) {
            $lead = CrmLead::create([
                'contact_name' => $data['contact_name'] ?? null,
                'library_name' => $data['library_name'] ?? null,
                'mobile' => $mobile,
                'alt_mobile' => CrmLead::normaliseMobile($data['alt_mobile'] ?? null),
                'email' => $data['email'] ?? null,
                'city' => $data['city'] ?? null,
                'district' => $data['district'] ?? null,
                'state' => $data['state'] ?? null,
                'address' => $data['address'] ?? null,
                'source' => $source,
                'library_id' => $data['library_id'] ?? null,
                'stage_id' => $stageId,
                'sub_stage_id' => $subId,
                'priority' => $data['priority'] ?? 'warm',
                'assigned_to' => $data['assigned_to'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $by?->id,
                'import_id' => $importId,
            ]);

            $this->log($lead, $by, $source === 'signup' ? 'sync' : ($importId ? 'import' : 'created'),
                $source === 'signup' ? 'Library registered, payment pending' : ($importId ? 'Uploaded' : 'Lead added'),
                $data['notes'] ?? null, ['source' => $source]);

            if ($autoRule) {
                $this->logAutoAssigned($lead, $by, $autoRule);
            }

            if (! empty($data['follow_up_at']) && $by) {
                $this->addReminder($lead, $by, Carbon::parse($data['follow_up_at']), 'First call');
            }

            return $lead;
        });
    }

    /**
     * Adding by hand a number whose lead was deleted: that lead comes back (calls and history kept) with the
     * new details, as a fresh open lead. Null when no deleted lead has this number. Uploads and the sign-up
     * sync do not use this, so they never bring a deleted lead back.
     */
    public function bringBackDeleted(array $data, User $by, string $source = 'manual'): ?CrmLead
    {
        $mobile = CrmLead::normaliseMobile($data['mobile'] ?? null);
        $lead = $mobile ? CrmLead::onlyTrashed()->where('mobile', $mobile)->first() : null;
        if (! $lead) {
            return null;
        }

        return DB::transaction(function () use ($lead, $data, $by, $source) {
            [$stageId, $subId] = $this->defaultStage($source, $data['stage_id'] ?? null, $data['sub_stage_id'] ?? null);
            $lead->restore();
            $lead->update([
                'stage_id' => $stageId,
                'sub_stage_id' => $subId,
                'source' => $source,
                'assigned_to' => $data['assigned_to'] ?? null,
                'next_follow_up_at' => null,
            ]);
            $this->log($lead, $by, 'created', 'Deleted lead added again', $data['notes'] ?? null, ['source' => $source]);

            // empty boxes keep what the old lead had
            $this->update($lead, array_filter($data, fn ($v) => $v !== null && $v !== ''), $by);
            if (! $lead->assigned_to) {
                $this->autoAssignByDistrict($lead, $by);
            }
            if (! empty($data['follow_up_at'])) {
                $this->addReminder($lead, $by, Carbon::parse($data['follow_up_at']), 'First call');
            }

            return $lead;
        });
    }

    public function update(CrmLead $lead, array $data, User $by): CrmLead
    {
        if (array_key_exists('mobile', $data)) {
            $mobile = CrmLead::normaliseMobile($data['mobile']);
            if (! $mobile) {
                throw ValidationException::withMessages(['mobile' => 'Enter a valid 10 digit Indian mobile number.']);
            }
            $other = CrmLead::withTrashed()->where('mobile', $mobile)->where('id', '!=', $lead->id)->first();
            if ($other) {
                throw ValidationException::withMessages(['mobile' => $other->trashed()
                    ? 'A deleted lead has this mobile number. Use "Add lead" with this number to bring it back.'
                    : 'Another lead has this mobile number.']);
            }
            $data['mobile'] = $mobile;
        }
        if (array_key_exists('alt_mobile', $data)) {
            $data['alt_mobile'] = CrmLead::normaliseMobile($data['alt_mobile']);
        }

        $fields = ['contact_name', 'library_name', 'mobile', 'alt_mobile', 'email', 'city', 'district', 'state', 'address', 'priority', 'notes', 'source'];
        $lead->fill(array_intersect_key($data, array_flip($fields)));
        $changed = array_keys($lead->getDirty());
        $lead->save();

        if ($changed) {
            $this->log($lead, $by, 'edit', 'Details updated', implode(', ', array_map(fn ($f) => str_replace('_', ' ', $f), $changed)));
        }

        // district filled in / changed on a lead nobody owns yet → district rule
        if (in_array('district', $changed, true) && ! $lead->assigned_to) {
            $this->autoAssignByDistrict($lead, $by);
        }

        return $lead;
    }

    /* ---------------- District-wise auto assignment ---------------- */

    /** @var array<string, CrmDistrictRule|null> rules looked up in this request (imports call this per row) */
    private array $districtRuleCache = [];

    /**
     * The active rule for a district, if its agent can still work leads.
     * Matching is trimmed and case-insensitive ("kota " = "Kota").
     */
    public function districtRuleFor(?string $district): ?CrmDistrictRule
    {
        $key = CrmDistrictRule::key($district);
        if ($key === '') {
            return null;
        }
        if (! array_key_exists($key, $this->districtRuleCache)) {
            $rule = CrmDistrictRule::active()->with('agent')
                ->whereRaw('LOWER(TRIM(district)) = ?', [$key])
                ->first();
            $this->districtRuleCache[$key] = $rule && self::can($rule->agent, 'crm-view-leads') ? $rule : null;
        }

        return $this->districtRuleCache[$key];
    }

    /** Give an unassigned lead to its district's agent. Returns true when assigned. */
    public function autoAssignByDistrict(CrmLead $lead, ?User $by): bool
    {
        if ($lead->assigned_to || in_array($lead->stage_id, CrmStage::closedIds(), false)) {
            return false;
        }
        $rule = $this->districtRuleFor($lead->district);
        if (! $rule) {
            return false;
        }

        $lead->update(['assigned_to' => $rule->user_id]);
        $lead->reminders()->pending()->update(['user_id' => $rule->user_id]);
        $this->logAutoAssigned($lead, $by, $rule);

        return true;
    }

    /**
     * Run the district rules over open leads nobody owns yet (Settings →
     * District assignment → Apply now). Assigned leads are never moved.
     */
    public function applyDistrictRules(?User $by): int
    {
        $this->districtRuleCache = [];
        $n = 0;
        CrmLead::open()->whereNull('assigned_to')->whereNotNull('district')->where('district', '!=', '')
            ->chunkById(500, function ($leads) use ($by, &$n) {
                foreach ($leads as $lead) {
                    $n += $this->autoAssignByDistrict($lead, $by) ? 1 : 0;
                }
            });

        return $n;
    }

    /** How many open, unassigned leads each rule would pick up now (for the settings page). */
    public function districtRulePending(): array
    {
        return CrmLead::open()->whereNull('assigned_to')->whereNotNull('district')
            ->selectRaw('LOWER(TRIM(district)) k, COUNT(*) n')->groupBy('k')->pluck('n', 'k')->all();
    }

    private function logAutoAssigned(CrmLead $lead, ?User $by, CrmDistrictRule $rule): void
    {
        $this->log($lead, $by, 'assigned', 'Auto-assigned to '.($rule->agent->name ?? 'agent'),
            'District rule: '.$rule->district, ['rule_id' => $rule->id, 'auto' => true]);
    }

    /** Stage / status update (with an optional note). Closed stages end the follow-ups. */
    public function changeStage(CrmLead $lead, int $stageId, ?int $subId, ?User $by, ?string $note = null, bool $logIt = true): CrmLead
    {
        $stage = CrmStage::whereNull('parent_id')->findOrFail($stageId);
        if ($subId && ! CrmStage::where('id', $subId)->where('parent_id', $stage->id)->exists()) {
            $subId = null;
        }

        $from = $lead->stage;
        $fromSub = $lead->subStage;
        if ($lead->stage_id === $stage->id && (int) $lead->sub_stage_id === (int) $subId) {
            if ($note && $logIt) {
                $this->log($lead, $by, 'note', 'Note', $note);
            }

            return $lead;
        }

        $lead->stage_id = $stage->id;
        $lead->sub_stage_id = $subId;
        $lead->closed_at = $stage->is_closed ? now() : null;
        if ($stage->is_closed) {
            $lead->next_follow_up_at = null;
            $lead->reminders()->pending()->update(['status' => 'cancelled', 'updated_at' => now()]);
        }
        $lead->save();

        if ($logIt) {
            $sub = $subId ? CrmStage::find($subId)?->name : null;
            $this->log($lead, $by, 'stage', 'Stage: '.$stage->name.($sub ? ' › '.$sub : ''), $note, [
                'from' => trim(($from->name ?? '').($fromSub ? ' › '.$fromSub->name : '')),
                'to_stage_id' => $stage->id,
            ]);
        }

        // conversions are counted from these entries, credited to whoever closed it or the lead's agent;
        // a lead closed by the sync that nobody ever worked (owner had already paid) is not a conversion
        if ($stage->is_won && ! ($from->is_won ?? false) && ($by || $lead->calls_count > 0)) {
            $this->log($lead, $by ?? $lead->agent, 'enrolled', 'Enrolled', null);
        }

        return $lead;
    }

    /**
     * Log a call. The disposition moves the lead to its stage unless the agent picked one,
     * and a follow-up time creates a reminder.
     */
    public function logCall(CrmLead $lead, User $by, array $data): CrmCall
    {
        $disposition = CrmDisposition::findOrFail($data['disposition_id']);

        return DB::transaction(function () use ($lead, $by, $data, $disposition) {
            $stageId = (int) ($data['stage_id'] ?? 0) ?: $disposition->stage_id;
            $subId = (int) ($data['sub_stage_id'] ?? 0) ?: (empty($data['stage_id']) ? $disposition->sub_stage_id : null);
            $followUp = ! empty($data['follow_up_at']) ? Carbon::parse($data['follow_up_at']) : null;
            $stageFrom = $lead->stage_id;

            $call = CrmCall::create([
                'lead_id' => $lead->id,
                'user_id' => $by->id,
                'disposition_id' => $disposition->id,
                'is_connected' => $disposition->is_connected,
                'duration_seconds' => isset($data['duration_seconds']) && $data['duration_seconds'] !== '' ? max(0, (int) $data['duration_seconds']) : null,
                'notes' => $data['notes'] ?? null,
                'stage_from_id' => $stageFrom,
                'stage_to_id' => $stageId ?: $stageFrom,
                'sub_stage_to_id' => $subId ?: null,
                'follow_up_at' => $followUp,
                'called_at' => now(),
            ]);

            $lead->calls_count++;
            if ($disposition->is_connected) {
                $lead->connected_count++;
            }
            $lead->last_called_at = $call->called_at;
            $lead->last_disposition_id = $disposition->id;
            if (! $lead->assigned_to) {
                $lead->assigned_to = $by->id; // the first caller owns an unassigned lead
            }
            if (! empty($data['priority']) && isset(CrmLead::PRIORITIES[$data['priority']])) {
                $lead->priority = $data['priority'];
            }
            $lead->save();

            $this->log($lead, $by, 'call', 'Call · '.$disposition->name, $data['notes'] ?? null, [
                'call_id' => $call->id, 'connected' => $disposition->is_connected, 'duration' => $call->duration_seconds,
            ]);

            if ($stageId) {
                $this->changeStage($lead, $stageId, $subId ?: null, $by, null);
            }

            // the old follow-up is answered by this call
            $lead->reminders()->pending()->where('remind_at', '<=', now()->addMinutes(30))
                ->update(['status' => 'done', 'done_at' => now(), 'updated_at' => now()]);

            if ($followUp && ! $lead->refresh()->is_closed) {
                $this->addReminder($lead, $by, $followUp, $data['follow_up_note'] ?? ('After call: '.$disposition->name), $call->id);
            } elseif (! $lead->reminders()->pending()->exists()) {
                $lead->update(['next_follow_up_at' => null]);
            }

            return $call;
        });
    }

    /** One open follow-up per lead: a new one replaces the pending one. */
    public function addReminder(CrmLead $lead, User $by, Carbon $at, ?string $note = null, ?int $callId = null): CrmReminder
    {
        $lead->reminders()->pending()->update(['status' => 'cancelled', 'updated_at' => now()]);

        $reminder = CrmReminder::create([
            'lead_id' => $lead->id,
            'user_id' => $lead->assigned_to ?: $by->id,
            'call_id' => $callId,
            'remind_at' => $at,
            'note' => $note,
        ]);

        $lead->update(['next_follow_up_at' => $at]);
        $this->log($lead, $by, 'reminder', 'Follow-up set for '.$at->format('j M, g:i A'), $note);

        return $reminder;
    }

    public function completeReminder(CrmReminder $reminder, User $by, string $status = 'done'): void
    {
        $reminder->update(['status' => $status, 'done_at' => now()]);
        $lead = $reminder->lead;
        if ($lead && ! $lead->reminders()->pending()->exists()) {
            $lead->update(['next_follow_up_at' => null]);
        }
        if ($lead) {
            $this->log($lead, $by, 'reminder', $status === 'done' ? 'Follow-up done' : 'Follow-up cancelled', $reminder->note);
        }
    }

    public function logMessage(CrmLead $lead, User $by, string $channel, string $text, ?string $template = null): CrmActivity
    {
        return $this->log($lead, $by, $channel === 'sms' ? 'sms' : 'whatsapp',
            ($channel === 'sms' ? 'Text message' : 'WhatsApp').($template ? ' · '.$template : ''), $text);
    }

    public function addNote(CrmLead $lead, User $by, string $note): CrmActivity
    {
        return $this->log($lead, $by, 'note', 'Note', $note);
    }

    /** @param int[] $ids */
    public function assign(array $ids, ?int $agentId, User $by): int
    {
        $agent = $agentId ? User::findOrFail($agentId) : null;
        $n = 0;
        foreach (CrmLead::whereIn('id', $ids)->get() as $lead) {
            if ((int) $lead->assigned_to === (int) $agentId) {
                continue;
            }
            $lead->update(['assigned_to' => $agentId]);
            $lead->reminders()->pending()->update(['user_id' => $agentId ?: $by->id]);
            $this->log($lead, $by, 'assigned', $agent ? 'Assigned to '.$agent->name : 'Moved to the open pool');
            $n++;
        }

        return $n;
    }

    /**
     * @param  array<int, array<string, string|null>>  $rows  contact_name, library_name, mobile, email, city, district, state, notes, priority
     * @return array{import: CrmImport, created: int, duplicates: int, invalid: int, total: int}
     */
    public function import(array $rows, User $by, ?int $assignTo, string $method, ?string $fileName = null): array
    {
        $import = CrmImport::create(['user_id' => $by->id, 'file_name' => $fileName, 'method' => $method, 'assigned_to' => $assignTo]);
        $created = $duplicates = $invalid = 0;
        $seen = [];

        foreach ($rows as $row) {
            $mobile = CrmLead::normaliseMobile($row['mobile'] ?? null);
            if (! $mobile) {
                $invalid++;

                continue;
            }
            if (isset($seen[$mobile]) || CrmLead::withTrashed()->where('mobile', $mobile)->exists()) {
                $duplicates++;

                continue;
            }
            $seen[$mobile] = true;
            $row['mobile'] = $mobile;
            $row['assigned_to'] = $assignTo;
            $row['priority'] = isset(CrmLead::PRIORITIES[strtolower((string) ($row['priority'] ?? ''))]) ? strtolower($row['priority']) : 'warm';
            $this->create($row, $by, 'import', $import->id);
            $created++;
        }

        $import->update(['total' => count($rows), 'created' => $created, 'duplicates' => $duplicates, 'invalid' => $invalid]);

        return ['import' => $import, 'created' => $created, 'duplicates' => $duplicates, 'invalid' => $invalid, 'total' => count($rows)];
    }

    public function log(CrmLead $lead, ?User $by, string $type, string $title, ?string $body = null, array $meta = []): CrmActivity
    {
        return CrmActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $by?->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'meta' => $meta ?: null,
        ]);
    }

    private function defaultStage(string $source, $stageId, $subId): array
    {
        if ($stageId) {
            return [(int) $stageId, $subId ? (int) $subId : null];
        }
        $slug = ['signup' => 'new-registered-not-paid', 'import' => 'new-uploaded', 'website' => 'new-website-demo-request', 'demo' => 'new-website-demo-request', 'inquiry' => 'new-website-demo-request'][$source] ?? 'new-fresh-lead';
        $sub = CrmStage::where('slug', $slug)->first();
        $new = CrmStage::where('slug', 'new')->whereNull('parent_id')->first() ?? CrmStage::main()->firstOrFail();

        return [$sub->parent_id ?? $new->id, $sub->id ?? null];
    }

    /**
     * For lead lists: owner name, city / state and total seats of each lead's library,
     * read in three queries for the whole page. Set as the "libraryInfo" relation
     * (owner, place, seats; null when the lead has no library). Read only.
     *
     * @param  iterable<CrmLead>  $leads
     */
    public function attachLibraryInfo(iterable $leads): void
    {
        $leads = collect($leads);
        $ids = $leads->pluck('library_id')->filter()->unique()->values();

        $owners = $ids->isEmpty() ? collect() : DB::table('libraries')->whereIn('id', $ids)->pluck('library_owner', 'id');

        // City / state of each library's first active branch
        $places = $ids->isEmpty() ? collect() : DB::table('branches as b')
            ->leftJoin('cities as c', 'c.id', '=', 'b.city_id')
            ->leftJoin('states as s', 's.id', '=', 'b.state_id')
            ->whereIn('b.library_id', $ids)
            ->whereNull('b.deleted_at')
            ->orderBy('b.id')
            ->get(['b.library_id', 'c.city_name', 's.state_name'])
            ->unique('library_id')
            ->keyBy('library_id');

        // Total seats over all branches
        $seats = $ids->isEmpty() ? collect() : DB::table('hour')
            ->whereIn('library_id', $ids)
            ->whereNull('deleted_at')
            ->groupBy('library_id')
            ->selectRaw('library_id, SUM(seats) AS seats')
            ->pluck('seats', 'library_id');

        foreach ($leads as $lead) {
            $libId = $lead->library_id;
            $branch = $libId ? $places->get($libId) : null;
            $city = trim((string) ($lead->city ?: ($branch->city_name ?? '')));
            $state = trim((string) ($lead->state ?: ($branch->state_name ?? '')));

            $lead->setRelation('libraryInfo', (object) [
                'owner' => $libId ? (trim((string) $owners->get($libId)) ?: null) : null,
                'place' => collect([$city, $state])->filter()->unique(fn ($v) => mb_strtolower($v))->implode(', ') ?: null,
                'seats' => $libId && (int) $seats->get($libId) > 0 ? (int) $seats->get($libId) : null,
            ]);
        }
    }
}
