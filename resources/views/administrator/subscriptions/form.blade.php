@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $sub = $subscription ?? null;
    $editing = (bool) $sub;
    $assigned = array_map('intval', (array) old('permissions', $assignedPermissions ?? []));
    $groups = $categories->filter(fn ($c) => $c->permissions->count())->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'perms' => $c->permissions])->values();
    if (isset($uncategorized) && $uncategorized->count()) {
        $groups->push(['id' => 0, 'name' => 'General', 'perms' => $uncategorized]);
    }
    $totalPerms = $groups->sum(fn ($g) => $g['perms']->count());
    $fees = [
        'monthly_fees' => ['1 month', 1, true],
        'three_monthly_fees' => ['3 months', 3, false],
        'six_monthly_fees' => ['6 months', 6, false],
        'yearly_fees' => ['1 year', 12, false],
        'two_yearly_fees' => ['2 years', 24, false],
    ];
    // optional higher price shown struck through next to the real one
    $slash = ['monthly_fees' => 'slash_price', 'three_monthly_fees' => 'three_monthly_slash_price', 'six_monthly_fees' => 'six_monthly_slash_price', 'yearly_fees' => 'yearly_slash_price', 'two_yearly_fees' => 'two_yearly_slash_price'];
    $title = $editing ? 'Edit ' . $sub->name : 'Add plan';
@endphp

<x-admin.page-head :title="$title" :subtitle="$editing ? 'Changes apply to new purchases and renewals. Libraries already on the plan keep what they paid.' : 'A new plan libraries can buy.'"
    :crumbs="['Dashboard' => route('home'), 'Subscription plans' => route('admin.subscriptions'), ($editing ? $sub->name : 'Add plan') => url()->current()]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('admin.subscriptions')">All plans</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

@if($errors->any())
    <x-admin.alert tone="danger" title="Please fix the highlighted fields">{{ $errors->count() }} {{ $errors->count() === 1 ? 'field needs' : 'fields need' }} attention.</x-admin.alert>
@endif
@if($editing && $sub->deleted_at)
    <x-admin.alert tone="warning" title="This plan is inactive">Libraries cannot buy it until you activate it from the plans list.</x-admin.alert>
@endif

<form method="POST" action="{{ route('subscriptions.store', $sub->id ?? null) }}" class="ax-form" id="subForm" novalidate>
    @csrf
    <div class="ax-card">
        <x-admin.form-section title="Basics" description="Name and the one-line pitch shown with the plan.">
            <div class="ax-fgrid">
                <x-admin.field label="Plan name" name="name" required>
                    <input type="text" id="name" name="name" maxlength="191" class="ax-input @error('name') is-invalid @enderror" value="{{ old('name', $sub->name ?? '') }}" placeholder="e.g. Pro Plan">
                </x-admin.field>
                <div></div>
                <x-admin.field label="Description" name="plan_description" class="is-full" help="Up to 255 characters.">
                    <textarea id="plan_description" name="plan_description" rows="2" maxlength="255" class="ax-textarea @error('plan_description') is-invalid @enderror">{{ old('plan_description', $sub->plan_description ?? '') }}</textarea>
                </x-admin.field>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Prices" description="What the library pays for each duration. An empty box keeps the current price; a duration with 0 is not offered.">
            <div class="ax-feegrid">
                @foreach($fees as $col => [$label, $months, $req])
                    <x-admin.field :label="$label" :name="$col" :required="$req">
                        <div class="ax-suffix">
                            <input type="number" id="{{ $col }}" name="{{ $col }}" min="0" step="0.01" class="ax-input @error($col) is-invalid @enderror" value="{{ old($col, $sub->{$col} ?? '') }}" data-months="{{ $months }}" placeholder="0">
                            <span class="ax-suffix__u">₹</span>
                        </div>
                        <span class="ax-help" data-per-month="{{ $col }}"></span>
                    </x-admin.field>
                @endforeach
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Old prices" description="Optional. Shown struck through next to the price, to show the saving. Leave empty to show none.">
            <div class="ax-feegrid">
                @foreach($fees as $col => [$label, $months, $req])
                    @php $sc = $slash[$col]; @endphp
                    <x-admin.field :label="$label" :name="$sc">
                        <div class="ax-suffix">
                            <input type="number" id="{{ $sc }}" name="{{ $sc }}" min="0" step="1" class="ax-input @error($sc) is-invalid @enderror" value="{{ old($sc, $sub->{$sc} ?? '') }}" placeholder="None">
                            <span class="ax-suffix__u">₹</span>
                        </div>
                    </x-admin.field>
                @endforeach
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Limits" description="Leave empty for unlimited.">
            <div class="ax-fgrid">
                <x-admin.field label="Max seats" name="max_seats">
                    <div class="ax-suffix"><input type="number" id="max_seats" name="max_seats" min="0" class="ax-input @error('max_seats') is-invalid @enderror" value="{{ old('max_seats', $sub->max_seats ?? '') }}" placeholder="Unlimited"><span class="ax-suffix__u">seats</span></div>
                </x-admin.field>
                <x-admin.field label="Max branches" name="max_branches">
                    <div class="ax-suffix"><input type="number" id="max_branches" name="max_branches" min="0" class="ax-input @error('max_branches') is-invalid @enderror" value="{{ old('max_branches', $sub->max_branches ?? '') }}" placeholder="Unlimited"><span class="ax-suffix__u">branches</span></div>
                </x-admin.field>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Features" description="Library-panel features this plan unlocks, grouped by module.">
            <div class="ax-permbar">
                <div class="ax-input-wrap" style="flex:1;min-width:200px">
                    <x-admin.icon name="search" />
                    <input type="search" id="permSearch" class="ax-input" placeholder="Search features">
                </div>
                <span class="ax-small"><b id="permCount">{{ count($assigned) }}</b> of {{ $totalPerms }} selected</span>
                <x-admin.button variant="ghost" size="sm" data-perm-all="1">Select all</x-admin.button>
                <x-admin.button variant="ghost" size="sm" data-perm-all="0">Clear</x-admin.button>
            </div>
            @error('permissions')<span class="ax-help ax-help--error">{{ $message }}</span>@enderror
            <div class="ax-permgrid">
                @foreach($groups as $g)
                    <section class="ax-permgroup" data-group>
                        <header class="ax-permgroup__head">
                            <label class="ax-check"><input type="checkbox" data-group-all><span>{{ $g['name'] }}</span></label>
                            <span class="ax-small" data-group-count></span>
                        </header>
                        <div class="ax-permgroup__list">
                            @foreach($g['perms'] as $perm)
                                <label class="ax-check ax-permitem" data-name="{{ strtolower($perm->name . ' ' . $perm->description) }}" title="{{ $perm->description }}">
                                    <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" @checked(in_array((int) $perm->id, $assigned, true))>
                                    <span>{{ $perm->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </x-admin.form-section>
    </div>

    <div class="ax-actionbar">
        <span class="ax-actionbar__note">{{ $editing ? 'Saving updates the plan for everyone who buys it next.' : 'The plan is active as soon as it is saved.' }}</span>
        <x-admin.button variant="secondary" :href="route('admin.subscriptions')">Cancel</x-admin.button>
        <x-admin.button type="submit" icon="check" id="subSave">{{ $editing ? 'Save changes' : 'Add plan' }}</x-admin.button>
    </div>
</form>

<script>
(function () {
    var form = document.getElementById('subForm');
    var money = function (n) { return '₹' + Number(n).toLocaleString('en-IN', { maximumFractionDigits: 0 }); };

    // price hints: per-month cost and saving against the 1-month price
    function fees() {
        var base = parseFloat(form.elements.monthly_fees.value) || 0;
        [].forEach.call(form.querySelectorAll('[data-months]'), function (inp) {
            var m = +inp.getAttribute('data-months'), v = parseFloat(inp.value), out = form.querySelector('[data-per-month="' + inp.name + '"]');
            if (m === 1) { out.textContent = v > 0 ? 'Base price' : ''; return; }
            if (!(v > 0)) { out.textContent = inp.value === '' ? '' : 'Not offered'; return; }
            var save = base > 0 ? Math.round(100 - v / (base * m) * 100) : 0;
            out.textContent = money(v / m) + ' / month' + (save > 0 ? ' · saves ' + save + '%' : '');
        });
    }
    form.addEventListener('input', function (e) { if (e.target.hasAttribute('data-months')) fees(); });
    fees();

    // features: group select-all, counts and search
    var boxes = function (root) { return [].slice.call((root || form).querySelectorAll('input[name="permissions[]"]')); };
    function counts() {
        document.getElementById('permCount').textContent = boxes().filter(function (b) { return b.checked; }).length;
        [].forEach.call(form.querySelectorAll('[data-group]'), function (g) {
            var all = boxes(g), on = all.filter(function (b) { return b.checked; }).length, head = g.querySelector('[data-group-all]');
            g.querySelector('[data-group-count]').textContent = on + ' / ' + all.length;
            head.checked = on === all.length && all.length > 0; head.indeterminate = on > 0 && on < all.length;
        });
    }
    form.addEventListener('change', function (e) {
        if (e.target.hasAttribute('data-group-all')) {
            boxes(e.target.closest('[data-group]')).forEach(function (b) { if (!b.closest('.ax-permitem').hidden) b.checked = e.target.checked; });
        }
        counts();
    });
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-perm-all]'); if (!b) return;
        boxes().forEach(function (x) { if (!x.closest('.ax-permitem').hidden) x.checked = b.getAttribute('data-perm-all') === '1'; });
        counts();
    });
    document.getElementById('permSearch').addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        [].forEach.call(form.querySelectorAll('[data-group]'), function (g) {
            var shown = 0;
            [].forEach.call(g.querySelectorAll('.ax-permitem'), function (it) { it.hidden = q && it.getAttribute('data-name').indexOf(q) < 0; if (!it.hidden) shown++; });
            g.hidden = shown === 0;
        });
    });
    counts();

    form.addEventListener('submit', function () { var s = document.getElementById('subSave'); s.disabled = true; s.classList.add('is-loading'); });
})();
</script>
@endsection
