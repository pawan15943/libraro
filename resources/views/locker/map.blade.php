@extends('layouts.library')

@section('title', __('Locker map'))

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-pages.css') }}?v={{ @filemtime(public_path('css/lb-pages.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-lockers.css') }}?v={{ @filemtime(public_path('css/lb-lockers.css')) }}">
@endpush

@section('content')
{{--
    Locker map of the current branch (LockerController@index, LockerService::map, docs/LOCKERS.md).
    Every locker of the branch's series with its state; a click opens the booking and the full bill.
--}}
@php
    $series = $map['series'];
    $counts = $map['counts'];
    $all = $map['lockers'] + [];
    $inr = fn ($n) => '₹' . number_format((float) $n, (float) $n == floor((float) $n) ? 0 : 2);
    $states = [
        'free' => [__('Free'), 'is-free'],
        'booked' => [__('Booked'), 'is-booked'],
        'due' => [__('Fee due'), 'is-due'],
        'expiring' => [__('About to expire'), 'is-expiring'],
        'extension' => [__('In extension'), 'is-ext'],
        'frozen' => [__('Frozen'), 'is-frozen'],
    ];
    $canEdit = \Illuminate\Support\Facades\Gate::allows('has-permission', 'Add Locker Amount');
    $short = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name));
        return count($parts) > 1 ? $parts[0] . ' ' . mb_substr($parts[1], 0, 1) . '.' : ($parts[0] ?? '');
    };
    $cellJson = function ($c) use ($states) {
        return json_encode([
            'no' => $c['no'], 'label' => $c['label'], 'state' => $c['state'], 'stateText' => $states[$c['state']][0] ?? '',
            'learner' => $c['learner'],
            'url' => $c['learner'] ? route('learners.show', $c['learner']['id']) : null,
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    };
@endphp

<div class="lpg lkm">
    {{-- the locker door every cell draws (locker/partials/cell): body, three vents, handle, keyhole --}}
    <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
        <symbol id="lkm-door" viewBox="0 0 40 52">
            <rect x="1.5" y="1.5" width="37" height="49" rx="6" fill="currentColor" fill-opacity=".12" stroke="currentColor" stroke-width="2" />
            <path d="M9 9.5h22M9 14h22M9 18.5h22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity=".55" />
            <rect x="29" y="26" width="4" height="12" rx="2" fill="currentColor" />
            <circle cx="31" cy="43.5" r="1.7" fill="currentColor" opacity=".75" />
        </symbol>
    </svg>
    <header class="lpg-head">
        <div class="lpg-head-t">
            <div class="lpg-crumb"><a href="{{ route('library.home') }}">{{ __('Dashboard') }}</a><x-lb-icon name="chevron-right" /><span>{{ __('Locker map') }}</span></div>
            <h1>{{ __('Locker map') }}</h1>
            <p>
                {{ $branch->display_name ?? $branch->name ?? '' }}
                @if($range) · {{ __('Lockers :range', ['range' => $range]) }} @endif
                @if($lockerFee > 0) · {{ __(':amount a month', ['amount' => $inr($lockerFee)]) }} @endif
            </p>
        </div>
        <div class="lpg-head-r">
            <a href="{{ route('seats') }}" class="lp-btn lp-btn--ghost"><x-lb-icon name="layout-grid" />{{ __('Seat map') }}</a>
            @if($canEdit)
                <a href="{{ route('lockerSeries.create', $branch->id ?? null) }}" class="lp-btn"><x-lb-icon name="pencil" />{{ $series ? __('Edit lockers') : __('Set up lockers') }}</a>
            @endif
        </div>
    </header>

    @if(!$series && empty($map['extra']))
        <section class="lpg-empty">
            <span><x-lb-icon name="key-round" /></span>
            <b>{{ __('Number your lockers') }}</b>
            <p>{{ __('Enter your locker numbers once, e.g. 001 to 050. The booking form then lists only the free lockers and this map shows who has which locker.') }}</p>
            @if($canEdit)
                <a href="{{ route('lockerSeries.create', $branch->id ?? null) }}" class="lp-btn"><x-lb-icon name="plus" />{{ __('Set up lockers') }}</a>
            @endif
        </section>
    @else
        <div class="lkm-stats" role="tablist" aria-label="{{ __('Filter lockers') }}">
            <button type="button" class="lkm-stat is-on" data-lkm-filter="all" role="tab" aria-selected="true">
                <span class="lkm-stat-ic"><x-lb-icon name="key-round" /></span>
                <span><b>{{ $series ? $counts['total'] : count($map['extra']) }}</b><small>{{ __('All lockers') }}</small></span>
            </button>
            <button type="button" class="lkm-stat is-booked" data-lkm-filter="booked" role="tab" aria-selected="false">
                <span class="lkm-stat-ic"><x-lb-icon name="lock" /></span>
                <span><b>{{ $counts['booked'] }}</b><small>{{ __('Booked') }}</small></span>
            </button>
            <button type="button" class="lkm-stat is-free" data-lkm-filter="free" role="tab" aria-selected="false">
                <span class="lkm-stat-ic"><x-lb-icon name="lock-keyhole" /></span>
                <span><b>{{ $counts['free'] }}</b><small>{{ __('Free') }}</small></span>
            </button>
            <button type="button" class="lkm-stat is-due" data-lkm-filter="due" role="tab" aria-selected="false">
                <span class="lkm-stat-ic"><x-lb-icon name="indian-rupee" /></span>
                <span><b>{{ $counts['due'] }}</b><small>{{ __('Fee due') }}</small></span>
            </button>
            <button type="button" class="lkm-stat is-expiring" data-lkm-filter="expiring" role="tab" aria-selected="false">
                <span class="lkm-stat-ic"><x-lb-icon name="hourglass" /></span>
                <span><b>{{ $counts['expiring'] }}</b><small>{{ __('Ending soon') }}</small></span>
            </button>
        </div>

        <div class="lkm-bar">
            <label class="lkm-search">
                <x-lb-icon name="search" />
                <input type="search" data-lkm-search placeholder="{{ __('Search locker or learner') }}" aria-label="{{ __('Search locker or learner') }}" autocomplete="off">
            </label>
            <div class="lkm-legend" aria-hidden="true">
                @foreach($states as $k => [$t, $cls])
                    <span class="{{ $cls }}"><i></i>{{ $t }}</span>
                @endforeach
            </div>
        </div>

        @if($series)
            <div class="lkm-grid" data-lkm-grid>
                @foreach($map['lockers'] as $c)
                    @include('locker.partials.cell', ['c' => $c])
                @endforeach
            </div>
        @endif

        @if(!empty($map['extra']))
            <div class="lpg-sec">{{ $series ? __('Given outside the series') : __('Lockers given') }} <span class="lpg-n">{{ count($map['extra']) }}</span>
                <em>{{ $series ? __('Old numbers that are not in :range. They stay with the learner until the plan ends.', ['range' => $range]) : __('Set up your locker numbers to see free lockers too.') }}</em></div>
            <div class="lkm-grid" data-lkm-grid>
                @foreach($map['extra'] as $c)
                    @include('locker.partials.cell', ['c' => $c])
                @endforeach
            </div>
        @endif
        <p class="lkm-none" data-lkm-none hidden>{{ __('No locker matches.') }}</p>
    @endif
</div>

{{-- Locker booking: the learner, the plan and the full bill (one bill: plan + locker) --}}
<div class="modal fade lpg-modal lkm-modal" id="lkmModal" tabindex="-1" aria-labelledby="lkmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <span class="lkm-badge" data-lkm="badge"><x-lb-icon name="lock" /><b data-lkm="label"></b></span>
                <div>
                    <h2 id="lkmTitle" data-lkm="title"></h2>
                    <small data-lkm="sub"></small>
                </div>
                <button type="button" class="lpg-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"><x-lb-icon name="x" /></button>
            </div>
            <div class="modal-body" data-lkm="body"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var T = window.lpT || function (s, r) { s = String(s); if (r) Object.keys(r).forEach(function (k) { s = s.split(':' + k).join(r[k]); }); return s; };
    var root = document.querySelector('.lkm');
    if (!root) return;
    var cells = Array.prototype.slice.call(root.querySelectorAll('[data-lkm-cell]'));
    var filter = 'all', query = '';

    function apply() {
        var shown = 0;
        cells.forEach(function (el) {
            var st = el.getAttribute('data-state');
            var okF = filter === 'all' || (filter === 'booked' ? st !== 'free' : (filter === 'expiring' ? (st === 'expiring' || st === 'extension') : st === filter));
            var okQ = !query || (el.getAttribute('data-search') || '').indexOf(query) > -1;
            el.hidden = !(okF && okQ);
            if (!el.hidden) shown++;
        });
        var none = root.querySelector('[data-lkm-none]');
        if (none) none.hidden = shown > 0;
    }
    root.querySelectorAll('[data-lkm-filter]').forEach(function (b) {
        b.addEventListener('click', function () {
            filter = b.getAttribute('data-lkm-filter');
            root.querySelectorAll('[data-lkm-filter]').forEach(function (x) { x.classList.toggle('is-on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
            apply();
        });
    });
    var search = root.querySelector('[data-lkm-search]');
    if (search) search.addEventListener('input', function () { query = search.value.trim().toLowerCase(); apply(); });

    // booking + full bill
    var modalEl = document.getElementById('lkmModal');
    var modal = modalEl && window.bootstrap ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
    function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function money(n) { n = parseFloat(n); if (isNaN(n)) return '—'; return '₹' + n.toLocaleString('en-IN', { maximumFractionDigits: 2 }); }
    function row(k, v, cls) { return '<div class="lkm-row"><span>' + esc(k) + '</span><b' + (cls ? ' class="' + cls + '"' : '') + '>' + esc(v == null || v === '' ? '—' : v) + '</b></div>'; }
    function q(sel) { return modalEl.querySelector('[data-lkm="' + sel + '"]'); }

    root.addEventListener('click', function (e) {
        var el = e.target.closest('[data-lkm-cell]');
        if (!el || !modal) return;
        var d = JSON.parse(el.getAttribute('data-locker'));
        var L = d.learner;
        q('badge').className = 'lkm-badge is-' + d.state;
        q('label').textContent = d.label;
        var body = '';
        if (!L) {
            q('title').textContent = T('Locker :locker is free', { locker: d.label });
            q('sub').textContent = T('Give it while booking or renewing a seat');
            body = '<p class="lkm-free-note">' + esc(T('This locker is not given to anyone. Pick it in the Locker no. list of the booking form.')) + '</p>';
        } else {
            var pending = parseFloat(L.pending) || 0;
            q('title').textContent = L.name;
            q('sub').textContent = [d.stateText, L.seat && L.seat !== '0' ? T('Seat :no', { no: L.seat }) : T('General seat')].filter(Boolean).join(' · ');
            body += '<div class="lkm-pay ' + (pending > 0 ? 'is-due' : 'is-paid') + '">' +
                '<span>' + esc(pending > 0 ? T('Fee due') : T('Fully paid')) + '</span>' +
                '<b>' + esc(pending > 0 ? money(pending) : money(L.paid)) + '</b>' +
                '<small>' + esc(pending > 0 ? (L.due_date ? T('Due on :date', { date: L.due_date }) : T('Collect it from the learner')) : (L.paid_date ? T('Paid on :date', { date: L.paid_date }) : '')) + '</small></div>';
            body += '<div class="lkm-grp"><h3>' + esc(T('Locker')) + '</h3>' +
                row(T('Locker no.'), d.label) +
                row(T('Locker'), T('Yes')) +
                row(T('Locker amount'), L.locker_amount > 0 ? money(L.locker_amount) : T('Included / free')) + '</div>';
            body += '<div class="lkm-grp"><h3>' + esc(T('Booking')) + '</h3>' +
                row(T('Seat'), L.seat && L.seat !== '0' ? L.seat : T('General seat')) +
                row(T('Shift'), L.shift) + row(T('Plan'), L.plan) +
                row(T('Start date'), L.start) + row(T('Valid till'), L.end) + row(T('Status'), L.status) + '</div>';
            body += '<div class="lkm-grp"><h3>' + esc(T('Payment (one bill: plan + locker)')) + '</h3>' +
                row(T('Plan fee'), money(L.plan_fee)) +
                row(T('Locker amount'), money(L.locker_amount)) +
                (L.discount > 0 ? row(T('Discount'), '− ' + money(L.discount)) : '') +
                row(T('Total bill'), money(L.total)) +
                row(T('Paid'), money(L.paid), 'is-ok') +
                row(T('Pending'), money(pending), pending > 0 ? 'is-bad' : '') +
                row(T('Payment mode'), L.mode) +
                (L.paid_date ? row(T('Paid on'), L.paid_date) : '') +
                (pending > 0 && L.due_date ? row(T('Due date'), L.due_date, 'is-bad') : '') +
                (L.txn ? row(T('Transaction ID'), L.txn) : '') + '</div>';
            body += '<div class="lkm-acts"><a class="lp-btn" href="' + esc(d.url) + '">' + esc(T('View learner')) + '</a></div>';
        }
        q('body').innerHTML = body;
        modal.show();
    });
});
</script>
@endsection
