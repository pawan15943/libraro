<?php

namespace App\Http\Controllers\Crm;

use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmStage;
use App\Services\Crm\CrmLeadService;
use App\Support\LibraryContact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrmLeadController extends CrmBaseController
{
    public const QUEUE_TABS = [
        'due' => 'Due now',
        'new' => 'Never called',
        'notpaid' => 'Registered, not paid',
        'hot' => 'Hot',
        'all' => 'All open',
    ];

    /** The call queue: only open leads (never Enrolled / Not interested / Invalid). */
    public function queue(Request $request)
    {
        $tab = array_key_exists($request->get('tab'), self::QUEUE_TABS) ? $request->get('tab') : 'due';
        $base = fn () => $this->leads->visibleTo($this->user())->open();

        $counts = [];
        foreach (array_keys(self::QUEUE_TABS) as $t) {
            $counts[$t] = $this->queueTab($base(), $t)->count();
        }
        // the first visit lands on the first tab that has work in it
        if (! $request->has('tab') && ! $counts['due']) {
            $tab = $counts['new'] ? 'new' : ($counts['notpaid'] ? 'notpaid' : 'all');
        }

        $q = $this->queueTab($base(), $tab)
            ->when($request->filled('q'), fn ($q) => $this->search($q, $request->get('q')))
            ->with(['stage', 'subStage', 'agent', 'lastDisposition']);

        $q = match ($tab) {
            'due' => $q->orderBy('next_follow_up_at'),
            'new' => $q->orderByRaw("FIELD(priority,'hot','warm','cold')")->latest('id'),
            default => $q->toCallFirst(),
        };

        $page = $q->paginate(20)->withQueryString();
        $this->leads->attachLibraryInfo($page->items());

        return view('crm.queue', [
            'leads' => $page,
            'tab' => $tab,
            'counts' => $counts,
            'grouped' => ! in_array($tab, ['due', 'new'], true),
        ]);
    }

    private function queueTab(Builder $q, string $tab): Builder
    {
        return match ($tab) {
            'due' => $q->whereNotNull('next_follow_up_at')->where('next_follow_up_at', '<=', now()->endOfDay()),
            'new' => $q->where('calls_count', 0),
            'notpaid' => $q->where('source', 'signup'),
            'hot' => $q->where('priority', 'hot'),
            default => $q,
        };
    }

    public function index(Request $request)
    {
        $leads = $this->filtered($request)
            ->with(['stage', 'subStage', 'agent', 'lastDisposition'])
            ->paginate(max(10, min(100, $request->integer('per_page', 25))))
            ->withQueryString();
        $this->leads->attachLibraryInfo($leads->items());

        $active = collect($request->only(['stage', 'sub', 'source', 'agent', 'priority', 'follow', 'from', 'to', 'city', 'district']))->filter(fn ($v) => $v !== null && $v !== '')->count()
            + ($request->get('status', 'open') !== 'open' ? 1 : 0);

        return view('crm.leads.index', [
            'leads' => $leads,
            'activeFilters' => $active,
            'sort' => $this->sort($request),
            'cities' => $this->placeOptions('city'),
            'districts' => $this->placeOptions('district'),
        ]);
    }

    /**
     * City / District filter choices: the values present on the leads this
     * user can see (spelling as entered, case-insensitive duplicates merged).
     */
    private function placeOptions(string $column): array
    {
        return $this->leads->visibleTo($this->user())
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->map(fn ($v) => trim($v))
            ->unique(fn ($v) => mb_strtolower($v))
            ->mapWithKeys(fn ($v) => [$v => $v])
            ->all();
    }

    /** List filters, shared with the CSV export. */
    private function filtered(Request $request): Builder
    {
        $user = $this->user();
        $q = $this->leads->visibleTo($user);

        match ($request->get('status', 'open')) {
            'closed' => $q->closed(),
            'all' => null,
            default => $q->open(),
        };

        if ($request->filled('q')) {
            $this->search($q, $request->get('q'));
        }
        $q->when($request->filled('stage'), fn ($q) => $q->where('stage_id', $request->integer('stage')))
            ->when($request->filled('sub'), fn ($q) => $q->where('sub_stage_id', $request->integer('sub')))
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->get('source')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->get('priority')))
            // trimmed match; the column collation already ignores case
            ->when($request->filled('city'), fn ($q) => $q->whereRaw('TRIM(city) = ?', [trim($request->get('city'))]))
            ->when($request->filled('district'), fn ($q) => $q->whereRaw('TRIM(district) = ?', [trim($request->get('district'))]))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->get('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->get('to')));

        if ($request->filled('agent')) {
            $agent = $request->get('agent');
            $agent === 'none' ? $q->whereNull('assigned_to') : $q->where('assigned_to', $agent === 'me' ? $user->id : (int) $agent);
        }

        match ($request->get('follow')) {
            'overdue' => $q->where('next_follow_up_at', '<', now()),
            'today' => $q->whereBetween('next_follow_up_at', [now()->startOfDay(), now()->endOfDay()]),
            'upcoming' => $q->where('next_follow_up_at', '>', now()->endOfDay()),
            'none' => $q->whereNull('next_follow_up_at'),
            'stale' => $q->where('calls_count', '>', 0)->where('last_called_at', '<', now()->subDays(7)),
            'never' => $q->where('calls_count', 0),
            default => null,
        };

        match ($this->sort($request)) {
            'smart' => $q->toCallFirst(),
            'follow' => $q->orderByRaw('next_follow_up_at IS NULL')->orderBy('next_follow_up_at'),
            'called' => $q->orderByRaw('last_called_at IS NULL DESC')->orderBy('last_called_at'),
            'name' => $q->orderBy('library_name'),
            default => $q->latest('id'),
        };

        return $q;
    }

    /** Leads to call come first; the Closed tab has nothing to call, so there the newest come first. */
    private function sort(Request $request): string
    {
        $sort = $request->get('sort');

        return in_array($sort, ['smart', 'latest', 'follow', 'called', 'name'], true)
            ? $sort
            : ($request->get('status', 'open') === 'closed' ? 'latest' : 'smart');
    }

    private function search(Builder $q, string $term): Builder
    {
        $term = trim($term);
        $digits = preg_replace('/\D/', '', $term);

        return $q->where(function ($w) use ($term, $digits) {
            $w->where('library_name', 'like', "%{$term}%")
                ->orWhere('contact_name', 'like', "%{$term}%")
                ->orWhere('city', 'like', "%{$term}%")
                ->orWhere('district', 'like', "%{$term}%");
            // a hidden number or e-mail is found only when typed in full, so it cannot be guessed piece by piece
            LibraryContact::seesEmail() ? $w->orWhere('email', 'like', "%{$term}%") : $w->orWhere('email', $term);
            if (! LibraryContact::seesMobile()) {
                if ($full = CrmLead::normaliseMobile($term)) {
                    $w->orWhere('mobile', $full)->orWhere('alt_mobile', $full);
                }
            } elseif (strlen($digits) >= 4) {
                $w->orWhere('mobile', 'like', "%{$digits}%")->orWhere('alt_mobile', 'like', "%{$digits}%");
            }
        });
    }

    public function show(int $id)
    {
        $lead = $this->leads->findVisible($this->user(), $id)
            ->load(['stage', 'subStage', 'agent', 'library', 'lastDisposition']);

        return view('crm.leads.show', [
            'lead' => $lead,
            'activities' => $lead->activities()->with('user')->limit(200)->get(),
            'calls' => $lead->calls()->with(['agent', 'disposition'])->get(),
            'reminders' => $lead->reminders()->with('agent')->latest('remind_at')->get(),
        ]);
    }

    public function create()
    {
        return view('crm.leads.form', ['lead' => new CrmLead(['priority' => 'warm'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if (! CrmLeadService::can($this->user(), 'crm-assign-leads')) {
            $data['assigned_to'] = $this->user()->id; // agents add leads for themselves
        }
        $source = $data['source'] ?? 'manual';
        if ($lead = $this->leads->bringBackDeleted($data, $this->user(), $source)) {
            return redirect()->route('crm.leads.show', $lead->id)
                ->with('success', 'This number was deleted earlier, so that lead is back with its old history and your new details.');
        }
        $lead = $this->leads->create($data, $this->user(), $source);

        return redirect()->route('crm.leads.show', $lead->id)->with('success', 'Lead added.');
    }

    public function edit(int $id)
    {
        return view('crm.leads.form', ['lead' => $this->leads->findVisible($this->user(), $id)]);
    }

    public function update(Request $request, int $id)
    {
        $lead = $this->leads->findVisible($this->user(), $id);
        $this->leads->update($lead, $this->validated($request, $lead), $this->user());

        return redirect()->route('crm.leads.show', $lead->id)->with('success', 'Lead updated.');
    }

    /** Status update: stage + sub-stage with a note. */
    public function stage(Request $request, int $id)
    {
        $data = $request->validate([
            'stage_id' => ['required', Rule::exists('crm_stages', 'id')->whereNull('parent_id')],
            'sub_stage_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:2000'],
            'priority' => ['nullable', Rule::in(array_keys(CrmLead::PRIORITIES))],
        ], ['stage_id.required' => 'Choose a stage.']);
        $lead = $this->leads->findVisible($this->user(), $id);
        if (! empty($data['priority']) && $data['priority'] !== $lead->priority) {
            $lead->update(['priority' => $data['priority']]);
        }
        $this->leads->changeStage($lead, (int) $data['stage_id'], $data['sub_stage_id'] ?? null, $this->user(), $data['note'] ?? null);

        $msg = 'Status updated: '.CrmStage::find($data['stage_id'])->name.'.';

        return $request->expectsJson() ? response()->json(['ok' => true, 'message' => $msg]) : back()->with('success', $msg);
    }

    public function note(Request $request, int $id)
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        $this->leads->addNote($this->leads->findVisible($this->user(), $id), $this->user(), $data['note']);

        return back()->with('success', 'Note added.');
    }

    public function destroy(int $id)
    {
        $lead = $this->leads->findVisible($this->user(), $id);
        $lead->reminders()->pending()->update(['status' => 'cancelled']);
        $lead->delete();

        return redirect()->route(CrmLeadService::can($this->user(), 'crm-view-lead-list') ? 'crm.leads.index' : 'crm.queue')->with('success', 'Lead deleted.');
    }

    public function assign(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'agent_id' => ['nullable', 'integer', 'exists:users,id'],
        ], ['ids.required' => 'Select at least one lead.'], ['agent_id' => 'agent']);
        $n = $this->leads->assign($data['ids'], $data['agent_id'] ?? null, $this->user());

        return back()->with('success', $n.' '.str('lead')->plural($n).(empty($data['agent_id']) ? ' moved to the open pool.' : ' assigned.'));
    }

    public function sync()
    {
        $r = $this->sync->sync();

        return back()->with('success', "Sync done: {$r['added']} new registered-not-paid leads, {$r['enrolled']} marked Enrolled.");
    }

    public function export(Request $request): StreamedResponse
    {
        $q = $this->filtered($request)->with(['stage', 'subStage', 'agent', 'lastDisposition']);

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Library', 'Contact', 'Mobile', 'Email', 'City', 'District', 'Source', 'Stage', 'Sub-stage', 'Priority', 'Agent', 'Calls', 'Connected', 'Last disposition', 'Last called', 'Next follow-up', 'Created']);
            $q->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $l) {
                    fputcsv($out, [
                        $l->library_name, $l->contact_name, LibraryContact::mobile($l->mobile), LibraryContact::email($l->email), $l->city, $l->district,
                        CrmLead::SOURCES[$l->source] ?? $l->source, $l->stage?->name, $l->subStage?->name, $l->priority,
                        $l->agent?->name, $l->calls_count, $l->connected_count, $l->lastDisposition?->name,
                        $l->last_called_at?->format('Y-m-d H:i'), $l->next_follow_up_at?->format('Y-m-d H:i'), $l->created_at?->format('Y-m-d H:i'),
                    ]);
                }
            });
            fclose($out);
        }, 'leads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function validated(Request $request, ?CrmLead $lead = null): array
    {
        $data = $request->validate([
            'library_name' => ['nullable', 'string', 'max:255', 'required_without:contact_name'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'mobile' => [$lead && ! LibraryContact::seesMobile() ? 'nullable' : 'required', 'string', 'max:20'],
            'alt_mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'source' => ['nullable', Rule::in(array_keys(CrmLead::SOURCES))],
            'priority' => ['required', Rule::in(array_keys(CrmLead::PRIORITIES))],
            'notes' => ['nullable', 'string', 'max:2000'],
            'stage_id' => [$lead ? 'prohibited' : 'nullable', Rule::exists('crm_stages', 'id')->whereNull('parent_id')],
            'sub_stage_id' => [$lead ? 'prohibited' : 'nullable', 'integer'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'follow_up_at' => ['nullable', 'date'],
        ], [], ['library_name' => 'library name', 'contact_name' => 'contact name']);

        if ($lead && isset($data['notes'])) {
            $data['notes'] = $lead->restoreContactIn($data['notes']);
        }
        // someone who sees a masked value leaves the box empty to keep the saved one
        $hidden = ! $lead ? [] : [...(LibraryContact::seesMobile() ? [] : ['mobile', 'alt_mobile']), ...(LibraryContact::seesEmail() ? [] : ['email'])];

        return array_filter($data, fn ($v, $k) => filled($v) || ! in_array($k, $hidden, true), ARRAY_FILTER_USE_BOTH);
    }
}
