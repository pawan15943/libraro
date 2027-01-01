@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
@php
    $axUser = auth()->user();
    $isSuper = $axUser && ($axUser->hasRole('superadmin') || $axUser->hasRole('Super Admin'));
    $seesMobile = \App\Support\LibraryContact::seesMobile(); // others see 9xxx5xxx10
    $seesEmail = \App\Support\LibraryContact::seesEmail();
    // the ⋮ menu is shown when at least one of its items may be used
    $hasMenu = $isSuper || collect(['edit-libraries', 'change-library-status', 'manage-branch-plans', 'manage-library-payments', 'delete-libraries'])
        ->contains(fn ($p) => Gate::allows('has-permission', [$p]));
    $mayRemind = Gate::allows('has-permission', ['send-library-reminders']);
    $mayRestore = Gate::allows('has-permission', ['delete-libraries']);
    $plansById = $planslibrary->keyBy('id');
    $today = \Carbon\Carbon::today();

    // one pass: everything the row + strip needs
    $rowsData = $libraries->map(function ($lib) use ($latestTx, $plansById, $today, $branchCounts) {
        $tx = $latestTx[$lib->latest_transaction_id] ?? null;
        $end = ($tx && $tx->end_date) ? \Carbon\Carbon::parse($tx->end_date) : null;
        return (object) [
            'lib' => $lib,
            'tx' => $tx,
            'plan' => $plansById[$lib->library_type]->name ?? null,
            'end' => $end,
            'days' => $end ? $today->diffInDays($end, false) : null,
            'paid' => $tx && (int) $tx->is_paid === 1,
            'deleted' => ! is_null($lib->deleted_at),
            'branches' => (int) ($branchCounts[$lib->id] ?? 0),
        ];
    });
    $live = $rowsData->where('deleted', false);
    $activeN = $live->filter(fn ($r) => (int) $r->lib->status === 1)->count();
    $pendingN = $live->filter(fn ($r) => ! $r->lib->email_verified_at)->count();
    $expiringN = $live->filter(fn ($r) => $r->days !== null && $r->days >= 0 && $r->days <= 7)->count();
    $canRemind = fn ($r) => $mayRemind && ! $r->deleted && $r->paid && \App\Services\Admin\RenewalReminderService::isDue($r->days);
    $reminded = app(\App\Services\Admin\RenewalReminderService::class)->lastSent($live->filter($canRemind)->map(fn ($r) => $r->lib->id));
    $deletedN = $rowsData->count() - $live->count();
@endphp

<x-admin.page-head title="Libraries" subtitle="Every library on Libraro — plan, validity, verification and quick actions."
    :crumbs="['Dashboard' => route('home'), 'Libraries' => route('library')]">
    <x-slot:actions>
        @can('has-permission', 'add-libraries')<x-admin.button icon="plus" :href="route('library.create')">Add library</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip">
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="library" /></span><div><p class="ax-caption">Libraries</p><p class="ax-strip__val" data-ax-count="{{ $live->count() }}">{{ $live->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-green"><x-admin.icon name="circle-check" /></span><div><p class="ax-caption">Active</p><p class="ax-strip__val" data-ax-count="{{ $activeN }}">{{ $activeN }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="mail" /></span><div><p class="ax-caption">E-mail pending</p><p class="ax-strip__val" data-ax-count="{{ $pendingN }}">{{ $pendingN }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-red"><x-admin.icon name="hourglass" /></span><div><p class="ax-caption">Expiring in 7 days</p><p class="ax-strip__val" data-ax-count="{{ $expiringN }}">{{ $expiringN }}</p></div></div>
    </div>

    <x-admin.table-card class="ax-card--filters" id="tblLibraries" :search="'Search name, owner' . ($seesMobile ? ', mobile' : '') . ($seesEmail ? ', e-mail' : '') . ' or code…'" :total="$live->count()">
        <x-slot:filters>
            <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#tblLibraries" data-col="plan" aria-label="Plan">
                <option value="">All plans</option>
                @foreach($planslibrary as $p)<option value="{{ $p->id }}" @selected((string) request('plan_id') === (string) $p->id)>{{ $p->name }}</option>@endforeach
            </select>
            <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#tblLibraries" data-col="paid" aria-label="Payment">
                <option value="">Paid &amp; unpaid</option>
                <option value="1" @selected(request('is_paid') === '1')>Paid</option>
                <option value="0" @selected(request('is_paid') === '0')>Unpaid</option>
            </select>
            <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#tblLibraries" data-col="status" aria-label="Status">
                <option value="">Any status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'expired')>Inactive</option>
            </select>
            <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#tblLibraries" data-col="due" aria-label="Validity">
                <option value="">Any validity</option>
                <option value="soon" @selected(request('due') === 'soon')>Ending in {{ \App\Services\Admin\RenewalReminderService::WINDOW_DAYS }} days</option>
                <option value="ended" @selected(request('due') === 'ended')>Plan ended</option>
            </select>
            <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#tblLibraries" data-col="email" aria-label="E-mail verification">
                <option value="">Any e-mail</option>
                <option value="verified">E-mail verified</option>
                <option value="pending">E-mail pending</option>
            </select>
            <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#tblLibraries" data-col="scope" aria-label="Show">
                <option value="live">Current libraries</option>
                <option value="deleted">Deleted ({{ $deletedN }})</option>
            </select>
        </x-slot:filters>

        <table class="ax-table ax-table--dense" data-stack-sm id="tblLibraries" data-ax-table data-per-page="20" data-hide-sm="2 5">
            <thead>
                <tr>
                    <th data-sort="text">Library</th>
                    <th>Contact</th>
                    <th data-sort="text">Plan</th>
                    <th data-sort="date">Valid till</th>
                    <th>Verification</th>
                    <th class="is-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rowsData as $r)
                    @php $lib = $r->lib; $hub = route('library.show', $lib->id); @endphp
                    <tr class="{{ $r->deleted ? 'ax-row-muted' : '' }}"
                        data-plan="{{ $lib->library_type }}" data-paid="{{ $r->paid ? '1' : '0' }}"
                        data-status="{{ (int) $lib->status === 1 ? 'active' : 'inactive' }}"
                        data-due="{{ $r->days === null ? '' : ($r->days < 0 ? 'ended' : ($r->days <= \App\Services\Admin\RenewalReminderService::WINDOW_DAYS ? 'soon' : 'later')) }}"
                        data-email="{{ $lib->email_verified_at ? 'verified' : 'pending' }}"
                        data-scope="{{ $r->deleted ? 'deleted' : 'live' }}">
                        <td class="ax-col-lib">
                            <div class="ax-cell">
                                <x-admin.avatar :name="$lib->library_name" :tone="$r->deleted ? null : ((int) $lib->status === 1 ? 'teal' : null)" />
                                <div class="ax-min0">
                                    <a class="ax-name ax-name--link" href="{{ $hub }}">{{ $lib->library_name }}</a>
                                    <p class="ax-sub">
                                        <span class="ax-mono">#{{ $lib->id }}</span>@if($lib->referral_code) · <span class="ax-mono">{{ $lib->referral_code }}</span>@endif
                                    </p>
                                    <p class="ax-sub">@if($r->deleted)<span>{{ $r->branches }} {{ $r->branches === 1 ? 'branch' : 'branches' }}</span>@else<a class="ax-link" style="white-space:nowrap" href="{{ route('library.branches', $lib->id) }}">{{ $r->branches }} {{ $r->branches === 1 ? 'branch' : 'branches' }}</a>@endif</p>
                                </div>
                            </div>
                        </td>
                        <td class="ax-col-contact">
                            @if($lib->library_owner)<p class="ax-line"><b>{{ $lib->library_owner }}</b></p>@endif
                            <p class="ax-line ax-small">
                                @if($lib->email_verified_at)
                                    <span class="ax-ok" title="E-mail verified"><x-admin.icon name="circle-check" size="sm" /></span>
                                @else
                                    <span class="ax-warn" title="E-mail not verified"><x-admin.icon name="circle-x" size="sm" /></span>
                                @endif
                                <span class="ax-ellipsis" style="max-width:200px" title="{{ \App\Support\LibraryContact::email($lib->email) }}">{{ \App\Support\LibraryContact::email($lib->email) }}</span>
                            </p>
                            <p class="ax-sub">@if($seesMobile)<a class="ax-link" href="tel:{{ $lib->library_mobile }}">+91 {{ $lib->library_mobile }}</a>@else<span>+91 {{ \App\Support\LibraryContact::mobile($lib->library_mobile) }}</span>@endif</p>
                        </td>
                        <td data-v="{{ $r->plan ?? 'zzz' }}">
                            <p class="ax-line" style="white-space:nowrap"><b>{{ $r->plan ?? 'No plan' }}</b></p>
                            <p class="ax-sub" style="white-space:nowrap">
                                <span class="ax-paydot {{ $r->paid ? 'is-paid' : '' }}">{{ $r->paid ? 'Paid' : 'Unpaid' }}</span>@if($r->tx && (int) $r->tx->month > 0) · {{ (int) $r->tx->month === 12 ? 'Yearly' : ((int) $r->tx->month === 1 ? 'Monthly' : $r->tx->month . ' months') }}@endif
                            </p>
                        </td>
                        <td data-v="{{ $r->end ? $r->end->toDateString() : '' }}">
                            @if($r->end)
                                <p class="ax-line">{{ $r->end->format('d M Y') }}</p>
                                @if($r->days > 7)
                                    <x-admin.badge tone="green">{{ $r->days }} days left</x-admin.badge>
                                @elseif($r->days > 0)
                                    <x-admin.badge tone="amber">{{ $r->days }} {{ $r->days == 1 ? 'day' : 'days' }} left</x-admin.badge>
                                @elseif($r->days == 0)
                                    <x-admin.badge tone="amber">Expires today</x-admin.badge>
                                @else
                                    <x-admin.badge tone="red">Expired {{ abs($r->days) }}d ago</x-admin.badge>
                                @endif
                                @if($canRemind($r))
                                    <p class="ax-sub ax-remind" data-nosearch><button type="button" class="ax-remind__btn" data-ax-remind="{{ $lib->id }}" aria-label="Send renewal reminder to {{ $lib->library_name }}"><x-admin.icon name="bell-ring" size="sm" />Remind</button><span data-ax-reminded="{{ $lib->id }}" @if(! isset($reminded[$lib->id])) hidden @endif>{{ isset($reminded[$lib->id]) ? 'Reminded ' . $reminded[$lib->id] : '' }}</span></p>
                                @endif
                            @else
                                <span class="ax-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="ax-chips">
                                @if($lib->email_verified_at)
                                    <x-admin.badge tone="green" icon="mail-check">E-mail</x-admin.badge>
                                @else
                                    <x-admin.badge tone="amber" icon="mail" title="OTP {{ $lib->email_otp }}">OTP {{ $lib->email_otp ?: '—' }}</x-admin.badge>
                                @endif
                                @if($lib->is_app_verified)
                                    <x-admin.badge tone="green" icon="smartphone">App</x-admin.badge>
                                @elseif($lib->app_verification_code)
                                    <x-admin.badge tone="blue" icon="smartphone">Code {{ $lib->app_verification_code }}</x-admin.badge>
                                @else
                                    <x-admin.badge tone="neutral" icon="smartphone">App pending</x-admin.badge>
                                @endif
                            </div>
                        </td>
                        <td class="is-right" data-nosearch>
                            <div class="ax-actions">
                                <x-admin.button variant="ghost" size="sm" icon="eye" :href="$hub" title="Open library" aria-label="Open {{ $lib->library_name }}" />
                                @if($r->deleted)
                                    @if($mayRestore)
                                        <form method="POST" action="{{ route('library.manage.restore', $lib->id) }}"
                                              data-ax-confirm-title="Restore {{ mb_strtoupper($lib->library_name) }}?" data-ax-confirm="The owner will be able to log in again." data-ax-confirm-text="Restore">
                                            @csrf @method('PATCH')
                                            <x-admin.button type="submit" variant="ghost" size="sm" icon="archive-restore" title="Restore" aria-label="Restore {{ $lib->library_name }}" />
                                        </form>
                                    @endif
                                @else
                                    <x-admin.button variant="ghost" size="sm" icon="building-2" :href="route('library.branches', $lib->id)" title="Branches" aria-label="Branches of {{ $lib->library_name }}" />
                                    @php
                                        // the ⋮ menu is the same for many libraries, so it is printed once per kind (below) and filled on click
                                        $menuKey = ($lib->email_verified_at ? 1 : 0) . '-' . ($lib->is_app_verified ? 1 : 0) . '-' . $r->branches;
                                        $menuKinds[$menuKey] = $r;
                                    @endphp
                                    @if($hasMenu)<div class="dropdown" data-lib-menu="{{ $menuKey }}" data-id="{{ $lib->id }}" data-name="{{ mb_strtoupper($lib->library_name) }}" data-mail="{{ \App\Support\LibraryContact::email($lib->email) }}" data-branch="{{ $firstBranchIds[$lib->id] ?? '' }}">
                                        <button type="button" class="ax-btn ax-btn--ghost ax-btn--sm ax-btn--icon" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false"
                                                title="More actions" aria-label="More actions for {{ $lib->library_name }}"><x-admin.icon name="ellipsis-vertical" /></button>
                                    </div>@endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="ax-empty-row"><td colspan="6">
                        <x-admin.empty icon="library" title="No libraries yet" text="Libraries that sign up, or that you add, show up here.">
                            @can('has-permission', 'add-libraries')<x-admin.button size="sm" icon="plus" :href="route('library.create')">Add library</x-admin.button>@endcan
                        </x-admin.empty>
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.table-card>
</div>

{{-- one ⋮ menu per kind (e-mail verified, app verified, number of branches); LIBID / LIBNAME / LIBMAIL / LIBBRANCH are filled on click --}}
@foreach($hasMenu ? ($menuKinds ?? []) : [] as $menuKey => $r)
    @php
        $menuLib = (new \App\Models\Library)->forceFill([
            'id' => 'LIBID', 'library_name' => 'LIBNAME', 'email' => 'LIBMAIL', 'deleted_at' => null,
            'email_verified_at' => $r->lib->email_verified_at, 'is_app_verified' => $r->lib->is_app_verified,
        ]);
        $menuLib->setKeyType('string');
    @endphp
    <template data-lib-menu-tpl="{{ $menuKey }}">@include('administrator.libraries.partials.actions-menu', ['lib' => $menuLib, 'isSuper' => $isSuper, 'context' => 'list', 'branchCount' => $r->branches, 'firstBranchId' => $r->branches ? 'LIBBRANCH' : null])</template>
@endforeach
<script>
(function () {
    // Put the menu into its row just before Bootstrap opens it (window capture runs first).
    function fill(e) {
        var btn = e.target.closest && e.target.closest('[data-lib-menu] > [data-bs-toggle="dropdown"]');
        if (!btn || btn.parentNode.querySelector('.dropdown-menu')) return;
        var box = btn.parentNode, d = box.dataset, tpl = document.querySelector('[data-lib-menu-tpl="' + d.libMenu + '"]');
        if (!tpl) return;
        var menu = tpl.content.querySelector('.dropdown-menu').cloneNode(true);
        var put = function (s) { return s.replace(/LIB(ID|NAME|MAIL|BRANCH)/g, function (m, k) { return { ID: d.id, NAME: d.name, MAIL: d.mail, BRANCH: d.branch }[k]; }); };
        [menu].concat([].slice.call(menu.querySelectorAll('*'))).forEach(function (el) {
            [].forEach.call(el.attributes, function (a) { if (a.value.indexOf('LIB') > -1) a.value = put(a.value); });
        });
        box.appendChild(menu);
    }
    window.addEventListener('click', fill, true);
    window.addEventListener('keydown', fill, true);
})();
</script>
@includeWhen($mayRemind, 'administrator.libraries.partials.remind-drawer')
@include('administrator.libraries.partials.actions-script')
@endsection
