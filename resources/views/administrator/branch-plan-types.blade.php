@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
@php
    $libName = $library->library_name ?? ('Library #' . $branch->library_id);
    $branchName = $branch->display_name ?: $branch->name;
    $advanced = $branchPlanTypes->filter(fn ($s) => in_array((int) $s->id, $advancedShifts, true))->values();
    $editable = $branchPlanTypes->reject(fn ($s) => in_array((int) $s->id, $advancedShifts, true))->values();
    $axTime = function ($t) {
        if (! $t) return '—';
        try { return \Carbon\Carbon::createFromFormat(strlen($t) > 5 ? 'H:i:s' : 'H:i', $t)->format('g:i A'); } catch (\Throwable $e) { return $t; }
    };
    $modeLabel = ['duration' => 'Duration', 'free' => 'Free time', 'flexible' => 'Flexible'];
@endphp

<x-admin.page-head :lib="$libName" title="Shifts" :subtitle="$branchName . ' · ' . $libName . ' — shift timings and the 1-month price of each.'"
    :crumbs="['Dashboard' => route('home'), 'Libraries' => route('library'), $libName => route('library.show', $branch->library_id), 'Shifts' => route('library.branch.plantypes', $branch->id)]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('library.show', $branch->library_id) . '#shifts'">Back to library</x-admin.button>
        <x-admin.button variant="secondary" icon="layers" :href="route('library.branch.plans', $branch->id)">Plans</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="clock" /></span><div><p class="ax-caption">Operating hours</p><p class="ax-strip__val ax-strip__val--sm">{{ $operatingHour->hour ?? 'Not set' }}{{ isset($operatingHour->hour) ? ' h / day' : '' }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="layers" /></span><div><p class="ax-caption">Shifts</p><p class="ax-strip__val">{{ $branchPlanTypes->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="users" /></span><div><p class="ax-caption">Learners on shifts</p><p class="ax-strip__val">{{ (int) $branchPlanTypes->sum('active_learners_count') }}</p></div></div>
    </div>

    @if(! $monthlyPlan)
        <x-admin.alert tone="warning" title="No 1-month plan yet">
            Shift prices are set on the library's <b>1 Month</b> plan. <a class="ax-link" href="{{ route('library.branch.plans', $branch->id) }}">Add it on the Plans page</a> first.
        </x-admin.alert>
    @else
        <form method="POST" action="{{ route('library.branch.plantypes.save', $branch->id) }}" id="configure" autocomplete="off" novalidate>
            @csrf
            <x-admin.card title="Shifts" subtitle="Same rules as the owner's panel: times fit inside the opening hours, one shift per type, Reserved and VIP span the full hours." icon="clock" icon-tone="teal">
                <x-slot:actions><x-admin.button variant="secondary" size="sm" icon="plus" data-shift-add>Add shift</x-admin.button></x-slot:actions>
                <div class="ax-shiftgrid" id="shiftList">
                    @forelse($editable as $i => $row)
                        @include('administrator.libraries.partials.shift-row', ['i' => $i, 'row' => $row])
                    @empty
                        @include('administrator.libraries.partials.shift-row', ['i' => 0, 'row' => null])
                    @endforelse
                </div>
                <x-slot:footer>
                    <span class="ax-small">Shifts removed here are deleted when you save.</span>
                    <x-admin.button type="submit" icon="check" id="shiftSave">Save shifts</x-admin.button>
                </x-slot:footer>
            </x-admin.card>
        </form>

        <template id="shiftTpl">@include('administrator.libraries.partials.shift-row', ['i' => '__I__', 'row' => null])</template>
    @endif

    @if($advanced->isNotEmpty())
        <x-admin.card title="Advanced shifts" subtitle="Made by the advanced-shift setup. Shown read-only — saving this page never changes or deletes them." icon="lock" icon-tone="navy" :flush="true">
            <div class="ax-table-wrap">
                <table class="ax-table ax-table--dense" data-stack-sm>
                    <thead><tr><th>Shift</th><th>Mode</th><th>Time</th><th>Hours</th><th class="is-right">1-month price</th><th>Learners</th></tr></thead>
                    <tbody>
                        @foreach($advanced as $s)
                            <tr>
                                <td data-label="Shift"><p class="ax-line"><b>{{ $s->name }}</b></p>@if(! empty($s->parent_id))<p class="ax-sub">Part of shift #{{ $s->parent_id }}</p>@endif</td>
                                <td data-label="Mode"><x-admin.badge tone="blue">{{ $modeLabel[$s->booking_mode ?? ''] ?? 'Fixed' }}</x-admin.badge></td>
                                <td data-label="Time" style="white-space:nowrap">{{ $axTime($s->start_time) }} – {{ $axTime($s->end_time) }}
                                    @if(! empty($s->start_time_2))<br>{{ $axTime($s->start_time_2) }} – {{ $axTime($s->end_time_2) }}@endif</td>
                                <td data-label="Hours">{{ $s->slot_hours !== null && $s->slot_hours !== '' ? rtrim(rtrim(number_format((float) $s->slot_hours, 2, '.', ''), '0'), '.') . ' h' : '—' }}</td>
                                <td data-label="1-month price" class="is-right">{{ optional($s->price)->price !== null ? '₹' . number_format((float) $s->price->price) : '—' }}</td>
                                <td data-label="Learners">{{ (int) $s->active_learners_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.card>
    @endif
</div>

@if($monthlyPlan)
<script>
(function () {
    var list = document.getElementById('shiftList'), form = document.getElementById('configure'), tpl = document.getElementById('shiftTpl').innerHTML;
    var opHours = {{ isset($operatingHour->hour) ? (float) $operatingHour->hour : 'null' }};

    function rows() { return [].slice.call(list.querySelectorAll('[data-shift]')); }
    function f(row, k) { return row.querySelector('[data-f="' + k + '"]'); }

    // keep plan_types[i] indexes continuous and the "Shift N" titles in order
    function reindex() {
        rows().forEach(function (row, i) {
            row.querySelector('[data-shift-no]').textContent = 'Shift ' + (i + 1);
            [].forEach.call(row.querySelectorAll('[name^="plan_types["]'), function (el) { el.name = el.name.replace(/^plan_types\[[^\]]+\]/, 'plan_types[' + i + ']'); });
        });
        var only = rows().length === 1;
        rows().forEach(function (row) { var b = row.querySelector('[data-shift-remove]'); if (!row.classList.contains('is-locked')) b.disabled = only; });
    }
    // hours = end - start (overnight wraps); the server works them out again; only recalculated when a time changes
    function hours(row) {
        var s = f(row, 'start').value, e = f(row, 'end').value; if (!s || !e) return;
        var a = s.split(':'), b = e.split(':'), d = (b[0] * 60 + +b[1]) - (a[0] * 60 + +a[1]);
        if (d <= 0) d += 1440;
        f(row, 'hours').value = Math.round(d / 60 * 100) / 100;
    }
    function typeRules(row) {
        var t = f(row, 'type').value, c = f(row, 'custom'), p = f(row, 'price');
        row.querySelector('[data-custom-wrap]').hidden = t !== '0';
        c.disabled = t !== '0';
        if (t === '11') { p.value = 0; p.readOnly = true; } else { p.readOnly = false; }
    }

    list.addEventListener('change', function (e) {
        var row = e.target.closest('[data-shift]'); if (!row) return;
        if (e.target.matches('[data-f="start"],[data-f="end"]')) hours(row);
        if (e.target.matches('[data-f="type"]')) typeRules(row);
    });
    list.addEventListener('click', function (e) {
        var b = e.target.closest('[data-shift-remove]'); if (!b || b.disabled) return;
        b.closest('[data-shift]').remove(); reindex();
    });
    document.querySelector('[data-shift-add]').addEventListener('click', function () {
        list.insertAdjacentHTML('beforeend', tpl.replace(/__I__/g, rows().length));
        var row = rows()[rows().length - 1]; typeRules(row); reindex();
        row.scrollIntoView({ behavior: 'smooth', block: 'center' }); f(row, 'type').focus();
    });
    rows().forEach(typeRules); reindex();

    // save: same JSON endpoint as before
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = document.getElementById('shiftSave'); if (btn.disabled) return;
        [].forEach.call(form.querySelectorAll('.is-invalid'), function (x) { x.classList.remove('is-invalid'); });
        [].forEach.call(form.querySelectorAll('.ax-help--error'), function (x) { x.remove(); });
        var bad = false;
        rows().forEach(function (row) {
            ['type', 'start', 'end', 'price'].forEach(function (k) { var el = f(row, k); if (!el.disabled && el.value === '') { el.classList.add('is-invalid'); bad = true; } });
            if (f(row, 'type').value === '0' && !f(row, 'custom').value.trim()) { f(row, 'custom').classList.add('is-invalid'); bad = true; }
        });
        if (bad) { axToast('error', 'Fill the highlighted fields.'); return; }
        btn.disabled = true; btn.classList.add('is-loading');
        fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                if (res.ok && res.j.status) { axToast('success', res.j.message); setTimeout(function () { location.href = res.j.redirect || location.href; }, 700); return; }
                Object.keys(res.j.errors || {}).forEach(function (key) {
                    var m = key.match(/^plan_types\.(\d+)\.(.+)$/); if (!m) return;
                    var el = form.querySelector('[name="plan_types[' + m[1] + '][' + m[2] + ']"]:not([type=hidden])'); if (!el) return;
                    el.classList.add('is-invalid');
                    var p = document.createElement('p'); p.className = 'ax-help ax-help--error'; p.textContent = res.j.errors[key][0];
                    (el.closest('.ax-suffix') || el).insertAdjacentElement('afterend', p);
                });
                axToast('error', res.j.message || 'Could not save the shifts.');
                btn.disabled = false; btn.classList.remove('is-loading');
            })
            .catch(function () { axToast('error', 'Could not save the shifts. Please try again.'); btn.disabled = false; btn.classList.remove('is-loading'); });
    });
})();
</script>
@endif
@endsection
