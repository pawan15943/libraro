@extends('layouts.library')

@section('title', __('Branches'))

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-pages.css') }}?v={{ @filemtime(public_path('css/lb-pages.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-branchlist.css') }}?v={{ @filemtime(public_path('css/lb-branchlist.css')) }}">
@endpush

@section('content')
@php
    $canAdd = Gate::allows('has-permission', 'Add Branch Master');
    // the plan's branch limit (Basic: 1 branch): no Add button once it is reached
    $branchLimit = branchCountValidation();
    $atBranchLimit = (bool) ($branchLimit['success'] ?? false);
    $currentBranch = (int) getCurrentBranch();
    $initials = fn ($n) => collect(explode(' ', trim((string) $n)))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('') ?: 'B';
    $time = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('g:i A') : '—';
@endphp

<div class="lpg lbl">
    <header class="lpg-head">
        <div class="lpg-head-t">
            <div class="lpg-crumb"><a href="{{ route('library.home') }}">{{ __('Dashboard') }}</a><x-lb-icon name="chevron-right" /><span>{{ __('Branches') }}</span></div>
            <h1>{{ __('Branches') }}</h1>
        </div>
        @if($canAdd && !$branches->isEmpty())
            <div class="lpg-head-r">
                @if($atBranchLimit)
                    @if((int) (optional(getLibrary())->library_type ?? 0) !== 3)
                        {{-- Basic: more branches is a Pro feature (upgrade modal) --}}
                        <a href="javascript:;" class="lp-btn lp-btn--ghost is-pro-locked" data-pro-lock="More than one branch"><x-lb-icon name="plus" />{{ __('Add branch') }}<span class="lp-pro-badge">Pro</span></a>
                    @else
                        <a href="{{ route('subscriptions.choosePlan') }}" class="lp-btn lp-btn--ghost" title="{{ $branchLimit['message'] }}"><x-lb-icon name="gem" />{{ __('Upgrade for more branches') }}</a>
                    @endif
                @else
                    <a href="{{ route('branch.configure.create') }}" class="lp-btn"><x-lb-icon name="plus" />{{ __('Add branch') }}</a>
                @endif
            </div>
        @endif
    </header>

    @if($branches->isEmpty())
        <section class="lpg-card lbl-empty">
            <span class="lbl-empty-ic"><x-lb-icon name="building" /></span>
            <h2>{{ __('Add your first branch') }}</h2>
            <p>{{ __('Seats, shifts, fees and the booking QR are set up per branch.') }}</p>
            @if($canAdd)
                <a href="{{ route('branch.configure.create') }}" class="lp-btn"><x-lb-icon name="plus" />{{ __('Add branch') }}</a>
            @else
                <p class="lbl-note">{{ __('You don\'t have permission to add branches.') }}</p>
            @endif
        </section>
    @else
        <div class="lbl-grid">
            @foreach($branches as $key => $value)
                @php
                    $displayName = $value->display_name ?: $value->name;
                    $seats = $value->hour->seats ?? $value->seats ?? 0;
                    $hours = $value->hour->hour ?? null;
                    $isCurrent = $currentBranch === (int) $value->id;
                    $logo = $value->library_logo ? asset('public/' . $value->library_logo) : null;
                    $branchOn = (int) $value->status === 1 && !$value->deleted_at;
                    $shifts = $value->planTypes;
                    $activeShifts = $shifts->whereNull('deleted_at')->count();
                    $branchLearners = (int) (($learnerCounts ?? collect())[$value->id] ?? 0);
                @endphp
                <article class="lbl-card {{ $isCurrent ? 'is-current' : '' }}">
                    <div class="lbl-head">
                        <span class="lbl-ava" data-initials="{{ $initials($displayName) }}">@if($logo)<img src="{{ $logo }}" alt="" loading="lazy" onerror="this.parentNode.textContent = this.parentNode.dataset.initials">@else{{ $initials($displayName) }}@endif</span>
                        <div class="lbl-title">
                            <h3 data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $displayName }}">{{ $displayName }}</h3>
                            <div class="lbl-tags">
                                <span>{{ __('Branch :no', ['no' => $key + 1]) }}</span>
                                @if($isCurrent)<span class="lbl-tag is-acc">{{ __('Current') }}</span>@endif
                                <span class="lbl-status {{ $branchOn ? 'is-on' : 'is-off' }}">{{ $branchOn ? __('Active') : __('Inactive') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="lbl-body">
                        <ul class="lbl-contact">
                            <li><x-lb-icon name="map-pin" /><span>{{ $value->library_address ?: __('Address not added yet') }}</span></li>
                            <li><x-lb-icon name="phone" /><span>{{ $value->mobile ? '+91 ' . $value->mobile : '—' }}</span></li>
                            <li><x-lb-icon name="mail" /><span>{{ $value->email ?: '—' }}</span></li>
                        </ul>
                        @if($value->uuid)
                            <a href="{{ route('branch.qr.pdf', $value->uuid) }}" target="_blank" class="lbl-qr noLoader" title="{{ __('Download booking QR') }}">
                                {!! QrCode::size(64)->margin(0)->generate(route('qr.branch', $value->uuid)) !!}
                                <span>{{ __('Booking QR') }}</span>
                            </a>
                        @endif
                    </div>

                    {{-- public page of the branch (/{slug}): students see seats, fees and book online there --}}
                    @if($value->slug)
                        @php
                            $webUrl = route('libraryDetail', $value->slug);
                        @endphp
                        <div class="lbl-web">
                            <span class="lbl-web-ic"><x-lb-icon name="link" /></span>
                            <span class="lbl-web-t">
                                <b>{{ __('Website page') }}</b>
                                <small title="{{ $webUrl }}">{{ preg_replace('#^https?://(www\.)?#', '', $webUrl) }}</small>
                            </span>
                            <button type="button" class="lpg-round lbl-web-copy" data-copy="{{ $webUrl }}" title="{{ __('Copy link') }}" aria-label="{{ __('Copy link') }}"><x-lb-icon name="copy" /></button>
                            <a href="{{ $webUrl }}" target="_blank" rel="noopener" class="lp-btn lp-btn--sm lbl-web-open noLoader"><x-lb-icon name="external-link" />{{ __('Open') }}</a>
                        </div>
                    @endif

                    {{-- each number with its own edit link (permission-gated), two rows of three --}}
                    @php
                        $tiles = [
                            ['armchair', $seats, __('Seats'), 'Add Library Seats', route('seat.create', $value->id)],
                            ['clock-3', $hours ? __(':n hrs', ['n' => $hours]) : '—', __('Open daily'), 'Add Operating Hours', route('hour.create', $value->id)],
                            ['hourglass', __(':n days', ['n' => (int) ($value->extend_days ?? 0)]), __('Grace (Extend)'), 'Add Extend Days', route('extendDay.create', $value->id)],
                            // renewal window (renewWindowDays()), same permission as the grace days
                            ['calendar-clock', __(':n days', ['n' => (int) ($value->renew_window_days ?? \App\Models\Branch::RENEW_WINDOW_DEFAULT)]), __('Renew opens'), 'Add Extend Days', route('renewWindow.create', $value->id)],
                            // Change Plan / Edit Plan windows (days from the plan start) and Restore (days after the delete, 0 = no limit)
                            ['arrow-left-right', changePlanDays($value->id) ? __(':n days', ['n' => changePlanDays($value->id)]) : __('Off'), __('Change Plan'), 'Add Extend Days', route('changePlanDays.create', $value->id)],
                            ['square-pen', editPlanDays($value->id) ? __(':n days', ['n' => editPlanDays($value->id)]) : __('Off'), __('Edit Plan'), 'Add Extend Days', route('editPlanDays.create', $value->id)],
                            ['rotate-ccw', restoreDays($value->id) ? __(':n days', ['n' => restoreDays($value->id)]) : __('No limit'), __('Restore'), 'Add Extend Days', route('restoreDays.create', $value->id)],
                            // fixed billing date (also on Edit branch): plans start on this day of the month; empty = off
                            ['calendar-check', !empty($value->fixed_billing_date) ? __('Day :n', ['n' => (int) $value->fixed_billing_date]) : __('Off'), __('Fixed billing'), 'Edit Branch', route('fixedBilling.create', $value->id)],
                            // lockers in one tile (docs/LOCKERS.md): on / off, fee a month, count and range; edits on the Lockers page
                            ['lock', !lockerEnabled($value->id) ? __('Off') : '₹' . number_format($value->locker_amount ?? 0) . __('/mo'),
                                !lockerEnabled($value->id) ? __('Lockers') : (($lkSeries = \App\Services\LockerService::series($value->id)) ? __(':n lockers', ['n' => $lkSeries['count']]) . ' · ' . \App\Services\LockerService::rangeLabel($value->id) : __('Locker / month')),
                                'Add Locker Amount', route('lockerSeries.create', $value->id)],
                            ['hand-coins', '₹' . number_format($value->token_money ?? 0), __('Token money'), 'Add Token Money', route('tokenAmount.create', $value->id)],
                            // the shifts page edits the current branch only
                            ['layers', $activeShifts, __('Shifts'), null, $isCurrent ? route('library.configration') : null],
                        ];
                    @endphp
                    {{-- folded by default so the card stays short: seats, hours, windows, lockers, token money, shifts --}}
                    <details class="lbl-shifts lbl-setfold">
                        <summary><x-lb-icon name="settings" />{{ __('Branch settings') }}<em>{{ count($tiles) }}</em><x-lb-icon name="chevron-down" /></summary>
                    <div class="lbl-stats">
                        @foreach($tiles as [$ic, $val, $label, $perm, $url])
                            <div>
                                <span class="lbl-stat-top">
                                    <x-lb-icon :name="$ic" />
                                    @if($url && (!$perm || Gate::allows('has-permission', $perm)))
                                        <a href="{{ $url }}" class="lbl-edit" title="{{ __('Edit :item', ['item' => $ic === 'lock' ? __('lockers') : mb_strtolower($label)]) }}" aria-label="{{ __('Edit :item of :branch', ['item' => $ic === 'lock' ? __('lockers') : mb_strtolower($label), 'branch' => $displayName]) }}"><x-lb-icon name="pencil" /></a>
                                    @endif
                                </span>
                                <b>{{ $val }}</b><span>{{ $label }}</span>
                            </div>
                        @endforeach
                    </div>
                    </details>

                    @if(isset($plans) && $plans->isNotEmpty())
                        <div class="lbl-plans">
                            <span class="lbl-plans-l"><x-lb-icon name="calendar-days" />{{ __('Plans') }}</span>
                            @foreach($plans as $plan)
                                <span class="lbl-chip">{{ $plan->name }}</span>
                            @endforeach
                            @can('has-permission', 'Add Plan Master')
                                @if(!\App\Support\FeatureToggles::hidden('m_plans'))
                                <a href="{{ route('plan.index') }}" class="lbl-edit lbl-plans-edit" title="{{ __('Edit plans') }}" aria-label="{{ __('Edit plans') }}"><x-lb-icon name="pencil" /></a>
                                @endif
                            @endcan
                        </div>
                    @endif

                    {{-- money above the bill: advance only, or advance / higher price (docs/LEARNER_ADVANCE.md) --}}
                    @if(extraAsPricePermitted())
                    <label class="lbl-switch" title="{{ __('When a learner pays more than the bill') }}">
                        <span class="lbl-switch-ic"><x-lb-icon name="indian-rupee" /></span>
                        <span class="lbl-switch-t"><b>{{ __('Higher price on extra payment') }}</b><small data-hp-note>{{ $value->allow_higher_price ? __('Extra paid: choose advance or a higher price') : __('Extra paid is always kept as advance') }}</small></span>
                        <input type="checkbox" role="switch" class="js-higher-price" data-url="{{ route('branch.higherPrice', $value->id) }}" @checked($value->allow_higher_price) aria-label="{{ __('Higher price on extra payment for :branch', ['branch' => $displayName]) }}">
                        <i class="lbl-switch-ui" aria-hidden="true"></i>
                    </label>
                    @endif

                    <details class="lbl-shifts">
                        <summary><x-lb-icon name="clock" />{{ __('Shifts & fees') }}<em>{{ $activeShifts }}</em><x-lb-icon name="chevron-down" /></summary>
                        <ul>
                            @forelse($shifts as $shift)
                                @php $shiftOn = !$shift->deleted_at; @endphp
                                <li class="{{ $shiftOn ? '' : 'is-off' }}">
                                    <div><b>{{ $shift->name }}</b><small>{{ $shift->isAnyTime() ? __('Library hours') : $time($shift->start_time) . ' – ' . $time($shift->end_time) }}</small></div>
                                    <span class="lbl-shift-r"><span class="lbl-status {{ $shiftOn ? 'is-on' : 'is-off' }}">{{ $shiftOn ? __('Active') : __('Inactive') }}</span><b>₹{{ number_format($shift->price->price ?? 0) }}</b></span>
                                </li>
                            @empty
                                <li class="is-empty">{{ __('No shifts yet.') }}</li>
                            @endforelse
                        </ul>
                    </details>

                    <div class="lbl-actions">
                        @can('has-permission','Edit Branch')
                            <a href="{{ route('branch.edit', $value->id) }}" class="lp-btn lbl-act-main"><x-lb-icon name="pencil" />{{ __('Edit branch') }}</a>
                        @endcan
                        @if($value->uuid)
                            <a href="{{ route('branch.qr.pdf', ['uuid' => $value->uuid, 'download' => 1]) }}" class="lp-btn lp-btn--ghost noLoader" title="{{ __('Download booking QR') }}"><x-lb-icon name="download" /><span>{{ __('Download QR') }}</span></a>
                            <a href="{{ route('branch.qr.pdf', $value->uuid) }}" target="_blank" class="lp-btn lp-btn--ghost noLoader" title="{{ __('Print booking QR') }}"><x-lb-icon name="printer" /><span>{{ __('Print QR') }}</span></a>
                        @endif
                        {{-- delete only an empty branch that isn't the open one or the only one (the delete checks the same) --}}
                        @if($branchLearners > 0)
                            <span class="lbl-inuse" data-bs-toggle="tooltip" title="{{ trans_choice(':count learner in this branch, so it can\'t be deleted|:count learners in this branch, so it can\'t be deleted', $branchLearners, ['count' => $branchLearners]) }}">{{ __('In use') }}</span>
                        @elseif(!$isCurrent && $branches->count() > 1)
                            <button type="button" class="lbl-del js-branch-del" data-id="{{ $value->id }}" data-name="{{ $displayName }}" data-bs-toggle="tooltip" title="{{ __('Delete branch') }}" aria-label="{{ __('Delete :branch', ['branch' => $displayName]) }}"><x-lb-icon name="trash" /></button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // copy a branch's website page link
        document.querySelectorAll('.lbl-web-copy').forEach(function (b) {
            b.addEventListener('click', function () {
                var url = b.dataset.copy, done = function () { window.lpToast(lpT('Link copied. Share it so students can book a seat.'), 'success'); };
                if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(url).then(done, function () { window.prompt(lpT('Copy link'), url); }); }
                else { window.prompt(lpT('Copy link'), url); }
            });
        });
        // "Seats saved." etc. from a branch setting page
        try {
            var saved = sessionStorage.getItem('lbs_saved');
            if (saved) { sessionStorage.removeItem('lbs_saved'); if (window.lpToast) lpToast(saved, 'success'); else if (window.toastr) toastr.success(saved); }
        } catch (x) {}
        if (!window.bootstrap || !bootstrap.Tooltip) return;
        document.querySelectorAll('.lbl [data-bs-toggle="tooltip"]').forEach(function (el) {
            // the name only needs its tooltip when it is cut off
            if (el.tagName === 'H3' && el.scrollWidth <= el.clientWidth) { el.removeAttribute('title'); return; }
            bootstrap.Tooltip.getOrCreateInstance(el);
        });
    });
</script>

<script>
    // branch card switch "Higher price on extra payment" (docs/LEARNER_ADVANCE.md)
    document.addEventListener('change', function (e) {
        var cb = e.target.closest('.js-higher-price');
        if (!cb) return;
        var on = cb.checked, note = cb.closest('.lbl-switch').querySelector('[data-hp-note]');
        cb.disabled = true;
        $.post(cb.getAttribute('data-url'), { _token: '{{ csrf_token() }}', on: on ? 1 : 0 }).done(function (r) {
            note.textContent = on ? lpT('Extra paid: choose advance or a higher price') : lpT('Extra paid is always kept as advance');
            if (window.lpToast) lpToast(r.message, 'success'); else if (window.toastr) toastr.success(r.message);
        }).fail(function (xhr) {
            cb.checked = !on;
            var msg = (xhr.responseJSON && xhr.responseJSON.message) || lpT('Couldn\'t save. Please try again.');
            if (window.lpToast) lpToast(msg, 'error'); else if (window.toastr) toastr.error(msg); else alert(msg);
        }).always(function () { cb.disabled = false; });
    });
</script>

@include('lb.partials.confirm-modal')
<script>
    // Delete a branch: confirm first, then the same delete as before (master.delete, permanent)
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-branch-del');
        if (!btn) return;
        var name = btn.getAttribute('data-name');
        lbConfirm({
            title: lpT('Delete :branch?', {branch: name}),
            html: lpT(':branch will be deleted for good and won\'t show anywhere in your panel. This can\'t be undone.', {branch: '<b>' + $('<i>').text(name).html() + '</b>'}),
            confirm: lpT('Delete branch')
        }).then(function (ok) {
            if (!ok) return;
            btn.disabled = true;
            $.ajax({
                url: '{{ route("master.delete", ":id") }}'.replace(':id', btn.getAttribute('data-id')),
                type: 'DELETE',
                data: { _token: '{{ csrf_token() }}', table: 'Branch', deleteType: 'permanent' }
            }).done(function () {
                try { sessionStorage.setItem('lbs_saved', lpT(':branch is deleted.', {branch: name})); } catch (x) {}
                location.reload();
            }).fail(function (xhr) {
                btn.disabled = false;
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || lpT('Couldn\'t delete this branch. Please try again.');
                if (window.lpToast) lpToast(msg, 'error'); else if (window.toastr) toastr.error(msg); else alert(msg);
            });
        });
    });
</script>

@include('master.script')
@include('library.script')
@endsection
