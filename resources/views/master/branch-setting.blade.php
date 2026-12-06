@extends('layouts.library')

@section('title', __($setting['title']))

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-opform.css') }}?v={{ @filemtime(public_path('css/lb-opform.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-pages.css') }}?v={{ @filemtime(public_path('css/lb-pages.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-branch.css') }}?v={{ @filemtime(public_path('css/lb-branch.css')) }}">
@endpush

@section('content')
{{--
    One branch setting (seats, operating hours, grace days, locker fee, token money), from
    MasterController::branchSettingPage(). Saves through route('master.store') like before:
    databasemodel Hour (seats, by branch_id) or Branch (by id). Operating hours (open / close
    time) save through route('branch.hours.update').
--}}
@php
    $field = $key;
    $branchName = $branch->display_name ?: $branch->name;
    $value = old($field, $setting['value']);
    // a value as people read it: "5 days", "₹200", "Day 10", "Off", "No limit", "24 hrs"
    $lbsFmt = function ($v) use ($setting) {
        if ($v === '' || $v === null) {
            return !empty($setting['optional']) ? __('Off') : '—';
        }
        $n = (int) $v;
        if ($n === 0 && !empty($setting['zero'])) {
            return __($setting['zero']);
        }
        return match ($setting['fmt'] ?? '') {
            'money' => '₹' . number_format($n),
            'day' => __('Day :n', ['n' => $n]),
            'days' => trans_choice(':count day|:count days', $n, ['count' => $n]),
            'seats' => __(':n seats', ['n' => number_format($n)]),
            'hrs' => $n >= 24 ? __('Open 24 hours') : __(':n hrs', ['n' => $n]),
            default => (string) $n,
        };
    };
@endphp

<div class="lpg lbr lbs">
    <header class="lpg-head lbs-head">
        <div class="lpg-head-t">
            <div class="lpg-crumb">
                <a href="{{ route('library.home') }}">{{ __('Dashboard') }}</a><x-lb-icon name="chevron-right" />
                <a href="{{ route('branch.list') }}">{{ __('Branches') }}</a><x-lb-icon name="chevron-right" />
                <span>{{ __($setting['title']) }}</span>
            </div>
            <h1>{{ __($setting['title']) }}</h1>
            {{-- id keeps it visible (lb-clean.css hides plain page subtitles) --}}
            <p id="lbsBranch"><x-lb-icon name="building" />{{ $branchName }}</p>
        </div>
    </header>

    <form class="lef-sec lbs-card" id="branchSettingForm" novalidate>
        @csrf
        <input type="hidden" name="databasemodel" value="{{ $setting['form'] }}">
        <input type="hidden" name="library_id" value="{{ getLibraryId() }}">
        <input type="hidden" name="redirect" value="{{ route('branch.list') }}">
        @if($setting['form'] === 'Hour')
            <input type="hidden" name="branch_id" value="{{ $branch->id }}">
        @else
            <input type="hidden" name="id" value="{{ $branch->id }}">
        @endif

        @if($setting['type'] !== 'locker_series')
        {{-- hero: what the setting does and its value now (same look as the Lockers page) --}}
        <div class="lbs-hero">
            <span class="lbs-hero-ic"><x-lb-icon :name="$setting['icon']" /></span>
            <span class="lbs-hero-t"><b>{{ __($setting['title']) }}</b><small id="lbsInfo">{{ __($setting['info']) }}</small></span>
            <span class="lbs-hero-now"><small>{{ __('Now') }}</small><b>{{ $lbsFmt($setting['value']) }}</b></span>
        </div>
        @endif

        @if($setting['type'] === 'locker_series')
            {{-- locker series (LockerService::seriesFromInput), saved through route('lockerSeries.update') --}}
            <div class="lbs-lk {{ $setting['enabled'] ? 'is-on' : '' }}" data-field="{{ $field }}" data-lk>
                {{-- on / off: Off removes lockers everywhere (LockerService::enabled, Show / Hide option '3') --}}
                <label class="lbs-lk-on" for="lkOn">
                    <span class="lbs-lk-on-ic"><x-lb-icon name="lock" /></span>
                    <span class="lbs-lk-on-t">
                        <b>{{ __('Lockers') }} <em data-lk-pill>{{ $setting['enabled'] ? __('On') : __('Off') }}</em></b>
                        <small data-lk-state>{{ $setting['enabled'] ? __('On: lockers show in bookings, the locker map and learner details.') : __('Off: no locker anywhere. New bills carry no locker fee.') }}</small>
                    </span>
                    <input type="hidden" name="locker_enabled" value="0">
                    <input type="checkbox" class="lbs-sw" role="switch" id="lkOn" name="locker_enabled" value="1" @checked($setting['enabled'])>
                </label>

                <div class="lbs-lk-body" data-lk-body @if(!$setting['enabled']) hidden @endif>
                    <section class="lbs-lk-sec">
                        <header class="lbs-lk-sec-h">
                            <span class="lbs-lk-sec-ic"><x-lb-icon name="indian-rupee" /></span>
                            <span><b>{{ __('Monthly fee') }}</b><small>{{ __('Added to the fee when a learner takes a locker. Longer plans charge it for every month.') }}</small></span>
                        </header>
                        <div class="lef-in lbs-lk-fee">
                            <span class="lef-pre">₹</span>
                            <input type="text" id="lkAmount" name="locker_amount" class="digit-only" inputmode="numeric" maxlength="5" value="{{ old('locker_amount', $setting['amount']) }}" placeholder="0" autocomplete="off" aria-label="{{ __('Locker fee') }}">
                            <span class="lbs-suf">{{ __('a month') }}</span>
                        </div>
                    </section>

                    <section class="lbs-lk-sec">
                        <header class="lbs-lk-sec-h">
                            <span class="lbs-lk-sec-ic"><x-lb-icon name="hash" /></span>
                            <span><b>{{ __('Locker numbers') }}</b><small>{{ __($setting['hint']) }}</small></span>
                        </header>
                        <div class="lbs-lk-row">
                            <div class="lbs-lk-f">
                                <label for="lkPrefix">{{ __('Prefix') }} <span>{{ __('optional') }}</span></label>
                                <div class="lef-in"><input type="text" id="lkPrefix" name="locker_prefix" maxlength="20" value="{{ old('locker_prefix', $setting['prefix']) }}" placeholder="{{ __('e.g. A-') }}" autocomplete="off"></div>
                            </div>
                            <div class="lbs-lk-f">
                                <label for="lkFrom">{{ __('First locker') }}</label>
                                <div class="lef-in"><input type="text" id="lkFrom" name="locker_from" class="digit-only" inputmode="numeric" maxlength="6" value="{{ old('locker_from', $setting['from']) }}" placeholder="001" autocomplete="off"></div>
                            </div>
                            <div class="lbs-lk-f">
                                <label for="lkTo">{{ __('Last locker') }}</label>
                                <div class="lef-in"><input type="text" id="lkTo" name="locker_to" class="digit-only" inputmode="numeric" maxlength="6" value="{{ old('locker_to', $setting['to']) }}" placeholder="050" autocomplete="off"></div>
                            </div>
                        </div>
                        {{-- live preview: a few locker doors and the count --}}
                        <div class="lbs-lk-prev" data-lk-prev aria-live="polite"></div>
                    </section>
                </div>
                <p class="lef-err" data-err="{{ $field }}" hidden></p>
            </div>
        @elseif($setting['type'] === 'timing')
            {{-- open / close time, saved through route('branch.hours.update') --}}
            <section class="lbs-sec">
                <header class="lbs-sec-h">
                    <span class="lbs-sec-ic"><x-lb-icon name="clock-3" /></span>
                    <span><b>{{ __('Opening time') }}</b>@if($setting['hint'])<small id="lbsHint">{{ __($setting['hint']) }}</small>@endif</span>
                </header>
                <div data-field="{{ $field }}">
                    @include('lb.partials.open-hours', ['skin' => 'lef', 'open' => $setting['times'][0] ?? '', 'close' => $setting['times'][1] ?? '', 'allDay' => $setting['all_day'], 'canAllDay' => \Illuminate\Support\Facades\Gate::allows('has-permission', 'All Day'), 'note' => false])
                    <p class="lef-err" data-err="{{ $field }}" hidden></p>
                </div>
            </section>
        @else
        <section class="lbs-sec">
            <header class="lbs-sec-h">
                <span class="lbs-sec-ic"><x-lb-icon name="sliders-horizontal" /></span>
                <span>
                    <b><label for="lbsValue">{{ __($setting['label'] ?? $setting['title']) }}</label>@if(!empty($setting['optional']))<em>{{ __('optional') }}</em>@endif</b>
                    @if($setting['hint'])<small id="lbsHint">{{ __($setting['hint']) }}</small>@endif
                </span>
            </header>
            <div class="lef-f" data-field="{{ $field }}">
                @if($setting['type'] === 'hours')
                    <div class="lbs-hours" role="radiogroup" aria-label="{{ __($setting['title']) }}">
                        @for($h = 10; $h <= $setting['max']; $h++)
                            <label class="lbs-hour {{ $h < $setting['min'] ? 'is-off' : '' }}">
                                <input type="radio" name="{{ $field }}" value="{{ $h }}" @checked((string) $value === (string) $h) @disabled($h < $setting['min'])>
                                <span>{{ __(':n hrs', ['n' => $h]) }}</span>
                            </label>
                        @endfor
                    </div>
                @else
                    <div class="lef-in lbs-val">
                        @isset($setting['prefix'])<span class="lef-pre">{{ $setting['prefix'] }}</span>@endisset
                        <input type="text" id="lbsValue" name="{{ $field }}" class="digit-only" inputmode="numeric" maxlength="{{ strlen((string) $setting['max']) }}"
                               value="{{ $value }}" data-min="{{ $setting['min'] }}" data-max="{{ $setting['max'] }}" placeholder="{{ !empty($setting['optional']) ? __('Off') : '' }}" autocomplete="off">
                        @isset($setting['suffix'])<span class="lbs-suf">{{ __($setting['suffix']) }}</span>@endisset
                    </div>
                    {{-- quick picks: fill the box with a common value --}}
                    @if(!empty($setting['presets']))
                        <div class="lbs-chips" role="group" aria-label="{{ __('Quick pick') }}">
                            @foreach($setting['presets'] as $pv)
                                @if($pv === '' || ((int) $pv >= $setting['min'] && (int) $pv <= $setting['max']))
                                    <button type="button" class="lbs-chip {{ (string) $value === (string) $pv ? 'is-on' : '' }}" data-v="{{ $pv }}">{{ $lbsFmt($pv) }}</button>
                                @endif
                            @endforeach
                        </div>
                    @endif
                @endif
                <p class="lef-err" data-err="{{ $field }}" hidden></p>
            </div>
        </section>
        @endif

        <div class="lbs-acts">
            <a href="{{ route('branch.list') }}" class="lp-btn lp-btn--ghost">{{ __('Cancel') }}</a>
            <button type="submit" class="lp-btn" id="lbsSave"><x-lb-icon name="circle-check" />{{ __('Save') }}</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('branchSettingForm');
    var field = @json($field), title = @json(__($setting['title']));
    var min = {{ (int) $setting['min'] }}, max = {{ (int) $setting['max'] }}, isHours = @json($setting['type'] === 'hours');
    var optional = @json(!empty($setting['optional'])); // empty is allowed (e.g. fixed billing date off)
    var timing = @json($setting['type'] === 'timing') ? form.querySelector('[data-lboh]') : null;
    var lockers = @json($setting['type'] === 'locker_series') ? form.querySelector('[data-lk]') : null;
    if (lockers) {
        // live preview: "A-001, A-002 … A-050 · 50 lockers" (same padding rule as LockerService::seriesFromInput)
        var lkP = form.querySelector('#lkPrefix'), lkF = form.querySelector('#lkFrom'), lkT = form.querySelector('#lkTo'), lkOut = form.querySelector('[data-lk-prev]');
        var lkEsc = function (t) { return String(t).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
        var lkPreview = function () {
            var a = lkF.value.trim(), b = lkT.value.trim(), p = lkP.value.trim();
            if (a === '' && b === '') { lkOut.innerHTML = '<span class="lbs-lk-free">' + lkEsc(lpT('No series: locker numbers are typed freely.')) + '</span>'; return; }
            if (!/^\d+$/.test(a) || !/^\d+$/.test(b) || +b < +a || +a < 1) { lkOut.innerHTML = ''; return; }
            var pad = Math.max(a.charAt(0) === '0' ? a.length : 0, b.charAt(0) === '0' ? b.length : 0);
            if (pad) pad = Math.max(pad, String(+b).length);
            var lab = function (n) { n = String(n); while (n.length < pad) n = '0' + n; return p + n; };
            var n = +b - +a + 1, nums = n <= 4 ? Array.from({length: n}, function (_, i) { return +a + i; }) : [+a, +a + 1, +a + 2, null, +b];
            var door = function (x) { return x === null ? '<i class="lbs-lk-gap">…</i>' : '<span class="lbs-lk-door"><em></em>' + lkEsc(lab(x)) + '</span>'; };
            lkOut.innerHTML = '<span class="lbs-lk-doors">' + nums.map(door).join('') + '</span>' +
                '<b class="lbs-lk-count">' + lkEsc(lpT(n === 1 ? ':n locker' : ':n lockers', {n: n.toLocaleString('en-IN')})) + '</b>';
        };
        [lkP, lkF, lkT].forEach(function (el) { el.addEventListener('input', lkPreview); });
        lkPreview();
        var lkOn = form.querySelector('#lkOn'), lkBody = form.querySelector('[data-lk-body]'), lkState = form.querySelector('[data-lk-state]');
        var lkPill = form.querySelector('[data-lk-pill]');
        lkOn.addEventListener('change', function () {
            lkBody.hidden = !lkOn.checked;
            lockers.classList.toggle('is-on', lkOn.checked);
            lkPill.textContent = lkOn.checked ? lpT('On') : lpT('Off');
            lkState.textContent = lkOn.checked ? lpT('On: lockers show in bookings, the locker map and learner details.') : lpT('Off: no locker anywhere. New bills carry no locker fee.');
        });
    }
    // quick-pick chips fill the box; the chip of the typed value lights up
    var lbsInput = form.querySelector('#lbsValue'), chips = form.querySelectorAll('.lbs-chip');
    if (lbsInput && chips.length) {
        var markChip = function () { chips.forEach(function (c) { c.classList.toggle('is-on', c.dataset.v === lbsInput.value.trim()); }); };
        chips.forEach(function (c) {
            c.addEventListener('click', function () { lbsInput.value = c.dataset.v; lbsInput.dispatchEvent(new Event('input', {bubbles: true})); lbsInput.focus(); });
        });
        lbsInput.addEventListener('input', markChip);
    }
    var errBox = form.querySelector('[data-err="' + field + '"]'), wrap = form.querySelector('[data-field="' + field + '"]');
    var btn = document.getElementById('lbsSave');

    function showErr(msg) {
        if (timing) { lbOpenHours(timing).showErr(msg); return; }
        errBox.textContent = msg; errBox.hidden = !msg; wrap.classList.toggle('is-bad', !!msg);
    }
    function value() {
        if (isHours) { var c = form.querySelector('input[name="' + field + '"]:checked'); return c ? c.value : ''; }
        return form.querySelector('#lbsValue').value.trim();
    }
    function check() {
        if (timing) return window.lbOpenHours ? lbOpenHours(timing).check() : '';
        if (lockers) {
            if (!form.querySelector('#lkOn').checked) return '';
            var amt = form.querySelector('#lkAmount').value.trim();
            if (amt !== '' && !/^\d+$/.test(amt)) return lpT('Use numbers only.');
            if (+amt > 99999) return lpT(':field can\'t be more than :max.', {field: lpT('Locker fee'), max: '99,999'});
            var a = form.querySelector('#lkFrom').value.trim(), b = form.querySelector('#lkTo').value.trim();
            if (a === '' && b === '') return '';
            if (a === '' || b === '') return lpT('Enter the first and the last locker number, numbers only.');
            if (+a < 1) return lpT('Locker numbers start from 1.');
            if (+b < +a) return lpT('The last locker number must be the same as or after the first.');
            return '';
        }
        var v = value();
        if (v === '' && optional) return '';
        if (v === '') return isHours ? lpT('Choose how many hours the library is open.') : lpT('Enter the :field.', {field: title.toLowerCase()});
        if (!/^\d+$/.test(v)) return lpT('Use numbers only.');
        var n = +v;
        if (field === 'seats' && n < min) return lpT('You can only add seats. It can\'t go below :min.', {min: min});
        if (n < min) return lpT(':field can\'t be less than :min.', {field: title, min: min});
        if (n > max) return lpT(':field can\'t be more than :max.', {field: title, max: max.toLocaleString('en-IN')});
        return '';
    }
    form.addEventListener('input', function () { showErr(''); });
    form.addEventListener('change', function () { showErr(''); });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (btn.disabled) return;
        var msg = check();
        if (msg) { showErr(msg); return; }
        btn.disabled = true; btn.classList.add('is-busy');
        fetch(timing ? @json(route('branch.hours.update', $branch->id)) : (lockers ? @json(route('lockerSeries.update', $branch->id)) : @json(route('master.store'))), {
            method: 'POST', body: new FormData(form), credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); })
            .then(function (res) {
                if (res.j.success) {
                    try { sessionStorage.setItem('lbs_saved', lpT(':field saved.', {field: title})); } catch (x) {}
                    window.location.href = res.j.redirect || @json(route('branch.list'));
                    return;
                }
                btn.disabled = false; btn.classList.remove('is-busy');
                var errs = res.j.errors || {};
                if (timing) {
                    var k = Object.keys(errs)[0];
                    lbOpenHours(timing).showErr((k && errs[k][0]) || res.j.message || lpT('Couldn\'t save. Please try again.'));
                    return;
                }
                showErr((errs[field] && errs[field][0]) || res.j.message || lpT('Couldn\'t save. Please try again.'));
            })
            .catch(function () { btn.disabled = false; btn.classList.remove('is-busy'); showErr(lpT('No internet connection. Please try again.')); });
    });
});
</script>
@endsection
