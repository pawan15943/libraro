@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $libName = $library->library_name ?? ('Library #' . $branch->library_id);
    $branchName = $branch->display_name ?: $branch->name;
    $failed = $errors->any();
    $saveUrl = route('library.branch.plans.save', $branch->id);
    $typeLabel = ['DAY' => 'day', 'WEEK' => 'week', 'MONTH' => 'month', 'YEAR' => 'year', 'CUSTOM' => 'day'];
    $isCustom = fn ($p) => $p->type === 'CUSTOM' || (int) $p->is_custom === 1;
    $duration = function ($p) use ($typeLabel) {
        $n = (int) $p->plan_id; $u = $typeLabel[$p->type] ?? strtolower((string) $p->type);
        return $n . ' ' . $u . ($n === 1 ? '' : 's');
    };
    $live = $branchPlans->whereNull('deleted_at');
@endphp

<x-admin.page-head :lib="$libName" title="Plans" :subtitle="'Durations ' . $libName . ' sells. Plans are shared by all branches of the library.'"
    :crumbs="['Dashboard' => route('home'), 'Libraries' => route('library'), $libName => route('library.show', $branch->library_id), 'Plans' => route('library.branch.plans', $branch->id)]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('library.show', $branch->library_id) . '#shifts'">Back to library</x-admin.button>
        <x-admin.button icon="plus" data-ax-drawer="#drwPlan">Add plan</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="layers" /></span><div><p class="ax-caption">Active plans</p><p class="ax-strip__val">{{ $live->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="calendar-clock" /></span><div><p class="ax-caption">Custom plans</p><p class="ax-strip__val">{{ $live->filter($isCustom)->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="trash-2" /></span><div><p class="ax-caption">Deleted</p><p class="ax-strip__val">{{ $branchPlans->count() - $live->count() }}</p></div></div>
    </div>

    <x-admin.card title="All plans" :subtitle="'Opened from ' . $branchName . '. Changes apply to every branch.'" icon="layers" icon-tone="teal" :flush="true">
        @if($branchPlans->isEmpty())
            <x-admin.empty icon="layers" title="No plans yet" text="Add the first plan, for example 1 Month.">
                <x-admin.button size="sm" icon="plus" data-ax-drawer="#drwPlan">Add plan</x-admin.button>
            </x-admin.empty>
        @else
            <div class="ax-table-wrap">
                <table class="ax-table ax-table--dense" data-stack-sm>
                    <thead><tr><th>Plan</th><th>Duration</th><th>Day count</th><th>Status</th><th class="is-right">Actions</th></tr></thead>
                    <tbody>
                        @foreach($branchPlans as $p)
                            @php $custom = $isCustom($p); $deletedRow = (bool) $p->deleted_at; @endphp
                            <tr class="{{ $deletedRow ? 'ax-row-muted' : '' }}">
                                <td data-label="Plan">
                                    <div class="ax-cell">
                                        <span class="ax-tile ax-tile--sm ax-tone-{{ $custom ? 'navy' : 'teal' }}"><x-admin.icon name="{{ $custom ? 'calendar-clock' : 'layers' }}" /></span>
                                        <div class="ax-min0"><p class="ax-name">{{ $p->name }}</p><p class="ax-sub">#{{ $p->id }}@if($custom) · Custom @endif</p></div>
                                    </div>
                                </td>
                                <td data-label="Duration">{{ $duration($p) }}</td>
                                <td data-label="Day count">
                                    @if($p->type === 'MONTH')
                                        {{ $p->monthdays ? $p->monthdays . ' days' : 'Calendar-wise' }}
                                    @else
                                        <span class="ax-muted">—</span>
                                    @endif
                                </td>
                                <td data-label="Status">@if($deletedRow)<x-admin.badge tone="neutral" dot>Deleted</x-admin.badge>@else<x-admin.badge tone="green" dot>Active</x-admin.badge>@endif</td>
                                <td class="is-right" data-nosearch>
                                    <div class="ax-actions">
                                        <x-admin.button variant="ghost" size="sm" icon="pencil" title="Edit" aria-label="Edit {{ $p->name }}"
                                            data-ax-drawer="#drwPlan" data-ax-title="Edit plan" data-ax-action="{{ $saveUrl }}" data-ax-method="POST"
                                            :data-ax-fill="json_encode(['id' => $p->id, 'type' => $custom ? 'CUSTOM' : $p->type, 'plan_id' => $p->plan_id, 'monthdays' => (string) $p->monthdays])" />
                                        {{-- shift prices are set on 1 MONTH, so it cannot be deleted --}}
                                        @unless($deletedRow || ((int) $p->plan_id === 1 && $p->type === 'MONTH'))
                                            <x-admin.button variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost plan-delete" title="Delete" aria-label="Delete {{ $p->name }}"
                                                data-url="{{ route('library.branch.plans.delete', $p->id) }}" data-name="{{ $p->name }}" />
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>
</div>

{{-- add / edit drawer. Both post to the same save route; the hidden id decides create vs update. --}}
<aside class="ax-drawer" id="drwPlan" role="dialog" aria-labelledby="drwPlanT" @if($failed) data-ax-reopen @endif>
    <form method="POST" action="{{ $saveUrl }}" data-ax-create="{{ $saveUrl }}" class="ax-stack" style="height:100%;gap:0" @if($failed) data-ax-keep @endif>
        @csrf
        <input type="hidden" name="id" value="{{ old('id') }}" data-ax-clear="">
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="layers" /></span>
            <h2 id="drwPlanT" data-ax-drawer-title data-create="Add plan">{{ old('id') ? 'Edit plan' : 'Add plan' }}</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <p class="ax-alert-inline ax-small" id="planCustomNote" hidden>This is a custom plan made by the library. Only its number of days can change.</p>
            <x-admin.field label="Plan type" name="type" required>
                <select id="type" name="type" class="ax-select @error('type') is-invalid @enderror">
                    @foreach(['DAY' => 'Day', 'WEEK' => 'Week', 'MONTH' => 'Month', 'YEAR' => 'Year'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('type', 'MONTH') === $v)>{{ $l }}</option>
                    @endforeach
                    <option value="CUSTOM" @selected(old('type') === 'CUSTOM') data-custom>Custom (days)</option>
                </select>
            </x-admin.field>
            <x-admin.field label="How many?" name="plan_id" required help="e.g. 3 with Month = a 3-month plan.">
                <div class="ax-suffix">
                    <input type="number" id="plan_id" name="plan_id" min="1" max="3650" class="ax-input @error('plan_id') is-invalid @enderror" value="{{ old('plan_id', 1) }}" data-ax-clear="1">
                    <span class="ax-suffix__u" id="planUnit">months</span>
                </div>
            </x-admin.field>
            <div id="planDaysField">
                <x-admin.field label="Day count" name="monthdays" help="How a month is counted when this plan is sold.">
                    <select id="monthdays" name="monthdays" class="ax-select @error('monthdays') is-invalid @enderror" data-ax-clear="">
                        <option value="">Calendar-wise (automatic)</option>
                        <option value="28">28 days</option>
                        <option value="30">30 days</option>
                        @if(old('monthdays') && ! in_array(old('monthdays'), ['28', '30'], true))
                            <option value="{{ old('monthdays') }}" selected data-extra>{{ old('monthdays') }} days (current)</option>
                        @endif
                    </select>
                </x-admin.field>
            </div>
            <div class="ax-preview">
                <p class="ax-caption">Saved as</p>
                <p class="ax-preview__val" id="planPreview">1 MONTH</p>
            </div>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check"><span data-ax-submit-label data-create="Add plan">{{ old('id') ? 'Save changes' : 'Add plan' }}</span></x-admin.button>
        </div>
    </form>
</aside>

<script>
(function () {
    var form = document.querySelector('#drwPlan form'), type = form.elements.type, num = form.elements.plan_id, days = form.elements.monthdays;
    var units = { DAY: 'day', WEEK: 'week', MONTH: 'month', YEAR: 'year', CUSTOM: 'day' };

    // A custom plan keeps its type; a normal plan cannot become custom (same rule as the server).
    function lockType(custom) {
        [].forEach.call(type.options, function (o) { o.disabled = custom ? o.value !== 'CUSTOM' : o.hasAttribute('data-custom'); o.hidden = o.disabled; });
        document.getElementById('planCustomNote').hidden = !custom;
    }
    // Day-count values other than 28 / 30 (e.g. 60 for a 2-month plan) are kept as an extra option.
    function ensureDays(v) {
        [].forEach.call(days.querySelectorAll('[data-extra]'), function (o) { if (o.value !== v) o.remove(); });
        if (v && !days.querySelector('option[value="' + v + '"]')) {
            var o = new Option(v + ' days (current)', v); o.setAttribute('data-extra', ''); days.add(o);
        }
    }
    function render() {
        var n = parseInt(num.value, 10) || 0, t = type.value, u = units[t] || 'month';
        document.getElementById('planUnit').textContent = u + (n === 1 ? '' : 's');
        document.getElementById('planDaysField').hidden = t !== 'MONTH';
        document.getElementById('planPreview').textContent = t === 'CUSTOM' ? 'Custom · ' + n + ' Day' + (n === 1 ? '' : 's') : n + ' ' + t;
    }
    // runs before the drawer fills the form (capture phase)
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-ax-drawer="#drwPlan"]'); if (!b) return;
        var f = b.getAttribute('data-ax-fill'), d = f ? JSON.parse(f) : null;
        lockType(!!d && d.type === 'CUSTOM');
        ensureDays(d ? (d.monthdays || '') : '');
        setTimeout(render, 0);
    }, true);
    form.addEventListener('input', render); form.addEventListener('change', render);
    lockType(type.value === 'CUSTOM'); render();

    // delete (soft) - same endpoint as before
    document.addEventListener('click', function (e) {
        var b = e.target.closest('.plan-delete'); if (!b) return;
        var go = function () {
            fetch(b.getAttribute('data-url'), { method: 'DELETE', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (j) { window.axToast && axToast(j.status ? 'success' : 'error', j.message || 'Done'); setTimeout(function () { location.reload(); }, 600); })
                .catch(function () { window.axToast && axToast('error', 'Failed to delete the plan.'); });
        };
        if (window.Swal) Swal.fire({ title: 'Delete "' + b.getAttribute('data-name') + '"?', text: 'It will no longer be offered to learners.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#c62828' }).then(function (r) { if (r.isConfirmed) go(); });
        else if (confirm('Delete this plan?')) go();
    });
})();
</script>
@endsection
