@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $libName = $library->library_name ?? ('Library #' . $branch->library_id);
    $branchName = $branch->display_name ?: $branch->name;
    $saveUrl = route('library.branch.prices.save', $branch->id);
    $failed = $errors->any();
    $live = $prices->whereNull('deleted_at');
    $deletedPrices = $prices->whereNotNull('deleted_at');
    $planOrder = $branchPlansForSelect->pluck('id')->flip();
    $byShift = $live->groupBy('plan_type_id');
    $axTime = function ($t) {
        if (! $t) return null;
        try { return \Carbon\Carbon::createFromFormat(strlen($t) > 5 ? 'H:i:s' : 'H:i', $t)->format('g:i A'); } catch (\Throwable $e) { return $t; }
    };
    // prices whose shift is gone (deleted shift) are listed in their own group at the end
    $orphans = $live->filter(fn ($p) => ! $branchShifts->contains('id', $p->plan_type_id));
    $money = fn ($v) => '₹' . number_format((float) $v, fmod((float) $v, 1) ? 2 : 0);
@endphp

<x-admin.page-head :lib="$libName" title="Prices" :subtitle="$branchName . ' · ' . $libName . ' — what each plan costs on each shift.'"
    :crumbs="['Dashboard' => route('home'), 'Libraries' => route('library'), $libName => route('library.show', $branch->library_id), 'Prices' => route('library.branch.prices', $branch->id)]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('library.show', $branch->library_id) . '#shifts'">Back to library</x-admin.button>
        <x-admin.button icon="plus" data-ax-drawer="#drwPrice">Add price</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="indian-rupee" /></span><div><p class="ax-caption">Prices set</p><p class="ax-strip__val">{{ $live->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="clock" /></span><div><p class="ax-caption">Shifts</p><p class="ax-strip__val">{{ $branchShifts->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="layers" /></span><div><p class="ax-caption">Plans</p><p class="ax-strip__val">{{ $branchPlansForSelect->count() }}</p></div></div>
    </div>

    @if($branchShifts->isEmpty() || $branchPlansForSelect->isEmpty())
        <x-admin.alert tone="warning" title="Set up plans and shifts first">
            A price joins one plan with one shift.
            @if($branchPlansForSelect->isEmpty())<a class="ax-link" href="{{ route('library.branch.plans', $branch->id) }}">Add plans</a>@endif
            @if($branchShifts->isEmpty())<a class="ax-link" href="{{ route('library.branch.plantypes', $branch->id) }}">Add shifts</a>@endif
        </x-admin.alert>
    @endif

    <x-admin.card title="Prices by shift" subtitle="Each shift lists the plans it is sold with. Learners pay the price of their plan on their shift." icon="indian-rupee" icon-tone="teal" :flush="true">
        <x-slot:actions>
            <x-admin.button variant="secondary" size="sm" icon="clock" :href="route('library.branch.plantypes', $branch->id)">Shifts</x-admin.button>
            <x-admin.button variant="secondary" size="sm" icon="layers" :href="route('library.branch.plans', $branch->id)">Plans</x-admin.button>
        </x-slot:actions>

        @if($branchShifts->isEmpty() && $orphans->isEmpty())
            <x-admin.empty icon="indian-rupee" title="No shifts yet" text="Prices are set per shift. Add the branch's shifts first." />
        @endif

        @foreach($branchShifts as $s)
            @php
                $adv = in_array((int) $s->id, $advancedShifts, true);
                $rowsFor = ($byShift->get($s->id) ?? collect())->sortBy(fn ($p) => $planOrder[$p->plan_id] ?? 9999);
            @endphp
            <div class="ax-shifts__branch">
                <div class="ax-shifts__head">
                    <div class="ax-min0">
                        <p class="ax-line"><b>{{ $s->name }}</b>
                            @if($adv)<x-admin.badge tone="blue" icon="lock">Advanced · read-only</x-admin.badge>@endif</p>
                        <p class="ax-sub">@if($s->start_time){{ $axTime($s->start_time) }} – {{ $axTime($s->end_time) }} · @endif{{ $rowsFor->count() }} {{ $rowsFor->count() === 1 ? 'price' : 'prices' }}</p>
                    </div>
                    @unless($adv)
                        <x-admin.button variant="ghost" size="sm" icon="plus" data-ax-drawer="#drwPrice" data-ax-title="Add price · {{ $s->name }}"
                            data-ax-action="{{ $saveUrl }}" data-ax-method="POST"
                            :data-ax-fill="json_encode(['id' => '', 'plan_id' => '', 'plan_type_id' => $s->id, 'price' => ''])">Add</x-admin.button>
                    @endunless
                </div>
                @if($rowsFor->isEmpty())
                    <p class="ax-small ax-shifts__none">No prices for this shift yet.</p>
                @else
                    <div class="ax-pricelist">
                        @foreach($rowsFor as $p)
                            <div class="ax-pricerow">
                                <span class="ax-pricerow__plan">{{ optional($p->plan)->name ?? 'Plan #' . $p->plan_id }}
                                    @if(optional($p->plan)->deleted_at)<x-admin.badge tone="neutral">Plan deleted</x-admin.badge>@endif</span>
                                <span class="ax-pricerow__amt">{{ $money($p->price) }}</span>
                                <span class="ax-actions">
                                    @unless($adv)
                                        <x-admin.button variant="ghost" size="sm" icon="pencil" title="Edit" aria-label="Edit price"
                                            data-ax-drawer="#drwPrice" data-ax-title="Edit price" data-ax-action="{{ $saveUrl }}" data-ax-method="POST"
                                            :data-ax-fill="json_encode(['id' => $p->id, 'plan_id' => $p->plan_id, 'plan_type_id' => $p->plan_type_id, 'price' => (float) $p->price])" />
                                        <x-admin.button variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost price-delete" title="Delete" aria-label="Delete price"
                                            data-url="{{ route('library.branch.prices.delete', $p->id) }}" data-name="{{ (optional($p->plan)->name ?? 'Plan') . ' · ' . $s->name }}" />
                                    @endunless
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach

        @if($orphans->isNotEmpty())
            <div class="ax-shifts__branch">
                <div class="ax-shifts__head"><div class="ax-min0"><p class="ax-line"><b>Shift removed</b></p><p class="ax-sub">These prices point to a shift that was deleted.</p></div></div>
                <div class="ax-pricelist">
                    @foreach($orphans as $p)
                        <div class="ax-pricerow">
                            <span class="ax-pricerow__plan">{{ optional($p->plan)->name ?? 'Plan #' . $p->plan_id }} · <span class="ax-muted">{{ optional($p->planType)->name ?? 'Shift #' . $p->plan_type_id }}</span></span>
                            <span class="ax-pricerow__amt">{{ $money($p->price) }}</span>
                            <span class="ax-actions">
                                <x-admin.button variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost price-delete" title="Delete" aria-label="Delete price"
                                    data-url="{{ route('library.branch.prices.delete', $p->id) }}" data-name="{{ optional($p->plan)->name ?? 'this price' }}" />
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </x-admin.card>

    @if($deletedPrices->isNotEmpty())
        <details class="ax-card ax-disclosure">
            <summary><x-admin.icon name="trash-2" /> Deleted prices ({{ $deletedPrices->count() }})</summary>
            <div class="ax-pricelist">
                @foreach($deletedPrices as $p)
                    <div class="ax-pricerow ax-row-muted">
                        <span class="ax-pricerow__plan">{{ optional($p->plan)->name ?? 'Plan #' . $p->plan_id }} · {{ optional($p->planType)->name ?? 'Shift #' . $p->plan_type_id }}</span>
                        <span class="ax-pricerow__amt">{{ $money($p->price) }}</span>
                        <span class="ax-small">{{ \Carbon\Carbon::parse($p->deleted_at)->format('d M Y') }}</span>
                    </div>
                @endforeach
            </div>
        </details>
    @endif
</div>

<aside class="ax-drawer" id="drwPrice" role="dialog" aria-labelledby="drwPriceT" @if($failed) data-ax-reopen @endif>
    <form method="POST" action="{{ $saveUrl }}" data-ax-create="{{ $saveUrl }}" class="ax-stack" style="height:100%;gap:0" @if($failed) data-ax-keep @endif>
        @csrf
        <input type="hidden" name="id" value="{{ old('id') }}" data-ax-clear="">
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="indian-rupee" /></span>
            <h2 id="drwPriceT" data-ax-drawer-title data-create="Add price">{{ old('id') ? 'Edit price' : 'Add price' }}</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.field label="Shift" name="plan_type_id" required>
                <select id="plan_type_id" name="plan_type_id" class="ax-select @error('plan_type_id') is-invalid @enderror" data-ax-clear="">
                    <option value="">Choose a shift</option>
                    @foreach($branchPlanTypesForSelect as $s)
                        <option value="{{ $s->id }}" @selected((string) old('plan_type_id') === (string) $s->id)>{{ $s->name }}@if($s->start_time) ({{ $axTime($s->start_time) }} – {{ $axTime($s->end_time) }})@endif</option>
                    @endforeach
                </select>
            </x-admin.field>
            <x-admin.field label="Plan" name="plan_id" required>
                <select id="plan_id" name="plan_id" class="ax-select @error('plan_id') is-invalid @enderror" data-ax-clear="">
                    <option value="">Choose a plan</option>
                    @foreach($branchPlansForSelect as $pl)
                        <option value="{{ $pl->id }}" @selected((string) old('plan_id') === (string) $pl->id)>{{ $pl->name }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <p class="ax-small ax-alert-inline" id="priceDupNote" hidden>This plan already has a price on this shift. Saving will be refused; edit the existing price instead.</p>
            <x-admin.field label="Price" name="price" required>
                <div class="ax-suffix">
                    <input type="number" id="price" name="price" min="0" step="0.01" class="ax-input @error('price') is-invalid @enderror" value="{{ old('price') }}" data-ax-clear="" placeholder="0">
                    <span class="ax-suffix__u">₹</span>
                </div>
            </x-admin.field>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check"><span data-ax-submit-label data-create="Add price">{{ old('id') ? 'Save changes' : 'Add price' }}</span></x-admin.button>
        </div>
    </form>
</aside>

<script>
(function () {
    // warn early about a plan + shift pair that already has a price (the server refuses it too)
    var taken = @json($live->map(fn ($p) => ['id' => (int) $p->id, 'k' => $p->plan_id . ':' . $p->plan_type_id])->values());
    var form = document.querySelector('#drwPrice form'), note = document.getElementById('priceDupNote');
    function check() {
        var k = form.elements.plan_id.value + ':' + form.elements.plan_type_id.value, id = +form.elements.id.value || 0;
        note.hidden = !taken.some(function (t) { return t.k === k && t.id !== id; });
    }
    form.addEventListener('change', check);
    document.addEventListener('click', function (e) {
        if (!e.target.closest('[data-ax-drawer="#drwPrice"]')) return;
        setTimeout(function () {
            check();
            if (!form.elements.id.value) form.querySelector('[data-ax-submit-label]').textContent = 'Add price'; // per-shift "Add" uses fill mode
        }, 0);
    });
    check();

    document.addEventListener('click', function (e) {
        var b = e.target.closest('.price-delete'); if (!b) return;
        var go = function () {
            fetch(b.getAttribute('data-url'), { method: 'DELETE', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (j) { axToast(j.status ? 'success' : 'error', j.message || 'Done'); if (j.status) setTimeout(function () { location.reload(); }, 600); })
                .catch(function () { axToast('error', 'Failed to delete the price.'); });
        };
        if (window.Swal) Swal.fire({ title: 'Delete this price?', text: b.getAttribute('data-name') + ' will no longer be offered.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#c62828' }).then(function (r) { if (r.isConfirmed) go(); });
        else if (confirm('Delete this price?')) go();
    });
})();
</script>
@endsection
