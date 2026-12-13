@extends('layouts.library')

@section('title', __('Staff Attendance QR'))

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-pages.css') }}?v={{ @filemtime(public_path('css/lb-pages.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-staff-attendance.css') }}?v={{ @filemtime(public_path('css/lb-staff-attendance.css')) }}">
@endpush

@section('content')
{{--
    Staff attendance, owner side (StaffAttendanceController@qr, docs/STAFF_ATTENDANCE.md). The QR changes every
    30 seconds (qr.token); staff scan it from Staff → Mark my attendance in their own login. On purpose there is
    no countdown on screen and the new QR replaces the old one without a flicker: nobody should notice it changes.
    The KPI tiles and the "Today" list refresh with every new QR.
--}}
@php
    use App\Http\Controllers\StaffAttendanceController as SA;
@endphp

<div class="lpg sat">
    <section class="sat-hero" id="satQrCard">
        <div class="sat-hero-t">
            <span class="sat-tag"><i></i><span>{{ $branch?->display_name ?: ($branch?->name ?? __('Branch')) }}</span></span>
            <h2>{{ __('Scan to mark attendance') }}</h2>
            <div class="sat-clock"><b id="satClock">{{ now()->format('h:i A') }}</b><small>{{ now()->translatedFormat('l, j F') }}</small></div>
            <ol class="sat-steps">
                <li><b>1</b><span>{{ __('Staff logs in to Libraro on their phone') }}</span></li>
                <li><b>2</b><span>{{ __('Opens Staff → Mark my attendance') }}</span></li>
                <li><b>3</b><span>{{ __('Scans this QR — first scan is in, the next is out') }}</span></li>
            </ol>
            <div class="sat-hero-btns">
                <button type="button" class="sat-cta" id="satFull"><x-lb-icon name="monitor-smartphone" />{{ __('Full screen') }}</button>
                <a href="{{ route('staff.attendance.records') }}" class="sat-cta sat-cta--glass"><x-lb-icon name="calendar-days" />{{ __('Staff records') }}</a>
            </div>
        </div>

        <div class="sat-qr-side">
            <div class="sat-qr-box {{ $svg ? '' : 'is-loading' }}" id="satQrBox" aria-live="polite">
                <span class="sat-qr-ph"><x-lb-icon name="qr-code" /></span>
                <div id="satQrSvg" role="img" aria-label="{{ __('Staff attendance QR') }}">{!! $svg !!}</div>
            </div>
        </div>
    </section>

    <div class="sat-kpis">
        <div class="sat-kpi"><span class="sat-kpi-ic"><x-lb-icon name="users-round" /></span><small>{{ __('Active staff') }}</small><b id="satKActive">{{ $stats['active'] }}</b></div>
        <div class="sat-kpi is-ok"><span class="sat-kpi-ic"><x-lb-icon name="log-in" /></span><small>{{ __('Inside now') }}</small><b id="satKInside">{{ $stats['inside'] }}</b></div>
        <div class="sat-kpi is-violet"><span class="sat-kpi-ic"><x-lb-icon name="log-out" /></span><small>{{ __('Checked out') }}</small><b id="satKOut">{{ $stats['out'] }}</b></div>
        <div class="sat-kpi is-warn"><span class="sat-kpi-ic"><x-lb-icon name="hourglass" /></span><small>{{ __('Not in yet') }}</small><b id="satKWait">{{ $stats['waiting'] }}</b></div>
    </div>

    <section class="sat-card">
        <div class="sat-card-h">
            <span class="sat-ic"><x-lb-icon name="user-check" /></span>
            <div><b>{{ __('Today') }}</b><small>{{ __('Staff who scanned in this branch today') }}</small></div>
        </div>
        <ul class="sat-rows" id="satToday" @if(empty($today)) hidden @endif>
            @foreach($today as $t)
                <li class="sat-r">
                    <span class="sat-ava" style="--h: {{ SA::hue($t['name']) }}">{{ SA::initials($t['name']) }}</span>
                    <div class="sat-r-t"><b>{{ $t['name'] }}</b></div>
                    <div class="sat-r-end">
                        @if($t['out'])
                            <span class="sat-badge">{{ __('Left') }}</span>
                        @else
                            <span class="sat-badge is-in">{{ __('Inside') }}</span>
                        @endif
                    </div>
                    <div class="sat-chips">
                        <span class="sat-t is-in"><x-lb-icon name="log-in" />{{ $t['in'] }}</span>
                        @if($t['out'])<span class="sat-t is-out"><x-lb-icon name="log-out" />{{ $t['out'] }}</span>@endif
                        @if($t['hours'])<span class="sat-hrs">{{ $t['hours'] }}<span>{{ __('hrs') }}</span></span>@endif
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="sat-empty" id="satTodayEmpty" @unless(empty($today)) hidden @endunless>
            <span><x-lb-icon name="users-round" /></span>
            <b>{{ __('No one has scanned yet') }}</b>
            <p>{{ __('Names show here as soon as staff scan the QR.') }}</p>
        </div>
    </section>
</div>

<template id="satRowTpl">
    <li class="sat-r">
        <span class="sat-ava"></span>
        <div class="sat-r-t"><b data-name></b></div>
        <div class="sat-r-end">
            <span class="sat-badge" data-left>{{ __('Left') }}</span>
            <span class="sat-badge is-in" data-inside>{{ __('Inside') }}</span>
        </div>
        <div class="sat-chips">
            <span class="sat-t is-in"><x-lb-icon name="log-in" /><span data-in></span></span>
            <span class="sat-t is-out" data-outwrap><x-lb-icon name="log-out" /><span data-out></span></span>
            <span class="sat-hrs" data-hrswrap><span data-hrs></span><span>{{ __('hrs') }}</span></span>
        </div>
    </li>
</template>

<script>
(function () {
    const T = window.lpT || ((s) => s);
    const box = document.getElementById('satQrBox');
    const svgEl = document.getElementById('satQrSvg');
    const clock = document.getElementById('satClock');
    const list = document.getElementById('satToday');
    const empty = document.getElementById('satTodayEmpty');
    const tpl = document.getElementById('satRowTpl');
    const SLOT = {{ \App\Services\StaffAttendanceService::SLOT_SECONDS }};
    let left = {{ (int) $expiresIn }}, failed = 0, busy = false;

    const initials = (n) => String(n || '').trim().split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w.charAt(0).toUpperCase()).join('') || '?';
    // same formula as StaffAttendanceController::hue()
    const hue = (n) => { let h = 0; for (const ch of String(n || '')) h = (h * 31 + ch.codePointAt(0)) % 360; return h; };

    function renderToday(rows) {
        list.innerHTML = '';
        (rows || []).forEach((r) => {
            const li = tpl.content.firstElementChild.cloneNode(true);
            const ava = li.querySelector('.sat-ava');
            ava.textContent = initials(r.name);
            ava.style.setProperty('--h', hue(r.name));
            li.querySelector('[data-name]').textContent = r.name;
            li.querySelector('[data-in]').textContent = r.in;
            if (r.out) { li.querySelector('[data-out]').textContent = r.out; li.querySelector('[data-inside]').remove(); }
            else { li.querySelector('[data-outwrap]').remove(); li.querySelector('[data-left]').remove(); }
            if (r.hours) li.querySelector('[data-hrs]').textContent = r.hours; else li.querySelector('[data-hrswrap]').remove();
            list.appendChild(li);
        });
        list.hidden = !rows || !rows.length;
        empty.hidden = !list.hidden;
    }

    function renderStats(s) {
        if (!s) return;
        [['satKActive', 'active'], ['satKInside', 'inside'], ['satKOut', 'out'], ['satKWait', 'waiting']]
            .forEach(([id, k]) => { document.getElementById(id).textContent = s[k]; });
    }

    function load() {
        if (busy) return;
        busy = true;
        // only the very first QR shows the loading state; later ones swap in place, without a flicker
        if (!svgEl.firstElementChild) box.classList.add('is-loading');
        fetch(@json(route('staff.attendance.qr.token')), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then((r) => r.ok ? r.json() : Promise.reject(r))
            .then((d) => {
                if (!d.status) throw d;
                svgEl.innerHTML = d.svg;
                left = Math.max(5, parseInt(d.expires_in, 10) || SLOT);
                failed = 0;
                box.classList.remove('is-loading');
                renderToday(d.today);
                renderStats(d.stats);
            })
            .catch(() => {
                failed++;
                left = 5;
                if (window.lpToast && failed === 2) window.lpToast(T('Could not refresh the QR. Check the internet connection.'), 'error');
            })
            .finally(() => { busy = false; });
    }

    setInterval(() => {
        left = Math.max(0, left - 1);
        clock.textContent = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        if (left === 0) load();
    }, 1000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) load(); });
    if (!svgEl.firstElementChild) load();

    const card = document.getElementById('satQrCard');
    document.getElementById('satFull').addEventListener('click', () => {
        if (document.fullscreenElement) document.exitFullscreen();
        else if (card.requestFullscreen) card.requestFullscreen().catch(() => {});
    });
})();
</script>
@endsection
