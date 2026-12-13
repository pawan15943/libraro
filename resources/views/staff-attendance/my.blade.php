@extends('layouts.library')

@section('title', __('My attendance'))

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-pages.css') }}?v={{ @filemtime(public_path('css/lb-pages.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-staff-attendance.css') }}?v={{ @filemtime(public_path('css/lb-staff-attendance.css')) }}">
@endpush

@section('content')
{{--
    Staff attendance, staff side (StaffAttendanceController@my, docs/STAFF_ATTENDANCE.md): camera scanner for the
    owner's rolling QR (posts to staff.attendance.scan) and the staff member's own log.
--}}
@php
    use App\Http\Controllers\StaffAttendanceController as SA;
    $first = $today->first();
    $lastOut = $today->pluck('out_time')->filter()->max();
    $todayMins = $today->sum(fn ($r) => $r->workedMinutes() ?? 0);
    $groups = $days->getCollection()->groupBy(fn ($r) => $r->date->toDateString());
    $firstName = \Illuminate\Support\Str::of((string) $staff->name)->trim()->before(' ') ?: $staff->name;
@endphp

<div class="lpg sat">
    @unless($active)
        <div class="sat-warn" role="alert"><x-lb-icon name="circle-alert" /><span>{{ __('Your staff account is not active. Please contact the library owner.') }}</span></div>
    @endunless

    <section class="sat-hero">
        <div class="sat-hero-t">
            <span class="sat-tag"><x-lb-icon name="calendar-days" /><span>{{ now()->translatedFormat('l, j F') }}</span></span>
            <h2>{{ __('Hi, :name', ['name' => $firstName]) }}</h2>
            <p class="sat-hero-p">{{ __('Scan the QR on the owner’s Staff Attendance screen. Your first scan of the day is in, the next scan is out.') }}</p>
            <div class="sat-now">
                <div><small><x-lb-icon name="log-in" />{{ __('Check-in') }}</small><b id="satIn">{{ $first ? $first->in_time->format('h:i A') : '—' }}</b></div>
                <div><small><x-lb-icon name="log-out" />{{ __('Check-out') }}</small><b id="satOut">{{ $lastOut ? $lastOut->format('h:i A') : '—' }}</b></div>
                <div><small><x-lb-icon name="timer" />{{ __('Hours') }}</small><b>{{ $todayMins ? SA::hours($todayMins) : '—' }}</b></div>
            </div>
        </div>

        <div class="sat-scan">
            <div class="sat-cam" id="satCam">
                <div id="satReader"></div>
                <span class="sat-cam-frame"></span>
                <div class="sat-cam-idle">
                    <span><x-lb-icon name="qr-code" /></span>
                    <p>{{ __('The camera opens here when you tap Start scanning.') }}</p>
                </div>
                <button type="button" class="sat-cta sat-cam-stop" id="satStop"><x-lb-icon name="x" />{{ __('Stop') }}</button>
            </div>
            <div class="sat-msg is-wait" id="satMsg" aria-live="polite">
                <span data-ic="wait"><x-lb-icon name="camera" /></span>
                <span data-ic="ok"><x-lb-icon name="circle-check" /></span>
                <span data-ic="bad"><x-lb-icon name="circle-alert" /></span>
                <span id="satMsgT">{{ $active ? __('Ready to scan') : __('Scanning is off for inactive accounts') }}</span>
            </div>
            <button type="button" class="sat-cta" id="satStart" @disabled(!$active)><x-lb-icon name="camera" />{{ __('Start scanning') }}</button>
        </div>
    </section>

    <div class="sat-kpis is-3">
        <div class="sat-kpi is-ok"><span class="sat-kpi-ic"><x-lb-icon name="calendar-days" /></span><small>{{ __('Days present') }}</small><b>{{ $stats['days'] }}</b></div>
        <div class="sat-kpi is-violet"><span class="sat-kpi-ic"><x-lb-icon name="timer" /></span><small>{{ __('Hours worked') }}</small><b>{{ SA::hours($stats['minutes']) }}<span>{{ __('hrs') }}</span></b></div>
        <div class="sat-kpi"><span class="sat-kpi-ic"><x-lb-icon name="clock" /></span><small>{{ __('Average check-in') }}</small><b>{{ $stats['avg_in'] ?? '—' }}</b></div>
    </div>

    @include('staff-attendance._filter', ['route' => 'staff.attendance.my'])

    @if($days->isEmpty())
        <div class="sat-empty is-box">
            <span><x-lb-icon name="calendar-x" /></span>
            <b>{{ __('No attendance in these dates') }}</b>
            <p>{{ __('Your scans show here with in and out times.') }}</p>
        </div>
    @else
        <div class="sat-days">
            @foreach($groups as $day => $list)
                @php
                    $date = $list->first()->date;
                    $dayMins = $list->sum(fn ($r) => $r->workedMinutes() ?? 0);
                @endphp
                <section class="sat-card">
                    <div class="sat-card-h">
                        <span class="sat-ic {{ $date->isToday() ? '' : 'is-muted' }}"><x-lb-icon name="calendar-days" /></span>
                        <div>
                            <b>{{ $date->isToday() ? __('Today') : ($date->isYesterday() ? __('Yesterday') : $date->translatedFormat('l, j M Y')) }}</b>
                            <small>{{ trans_choice(':count scan|:count scans', $list->sum('punches')) }}</small>
                        </div>
                        @if($dayMins)<em>{{ SA::hours($dayMins) }}<span>{{ __('hrs') }}</span></em>@endif
                    </div>
                    <ul class="sat-rows">
                        @foreach($list as $r)
                            @include('staff-attendance._row', [
                                'rowTitle' => $branchNames[$r->branch_id] ?? __('Branch'),
                                'rowSub' => null,
                                'ava' => null,
                                'hue' => 255,
                            ])
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
        <div class="sat-pager">{{ $days->links() }}</div>
    @endif
</div>

@if($active)
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
    const T = window.lpT || ((s) => s);
    const cam = document.getElementById('satCam');
    const msg = document.getElementById('satMsg');
    const msgT = document.getElementById('satMsgT');
    const startBtn = document.getElementById('satStart');
    let scanner = null, busy = false;

    function say(text, tone) {
        msg.className = 'sat-msg ' + (tone === 'ok' ? 'is-ok' : tone === 'bad' ? 'is-bad' : 'is-wait');
        msgT.textContent = text;
    }

    function stop() {
        cam.classList.remove('is-live');
        startBtn.hidden = false;
        if (!scanner) return Promise.resolve();
        const s = scanner; scanner = null;
        return s.stop().then(() => s.clear()).catch(() => {});
    }

    function start() {
        if (typeof Html5Qrcode === 'undefined') { say(T('Scanner could not load. Check the internet connection.'), 'bad'); return; }
        busy = false;
        startBtn.hidden = true;
        cam.classList.add('is-live');
        say(T('Point the camera at the QR'), 'wait');
        scanner = new Html5Qrcode('satReader');
        scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: (w, h) => { const s = Math.floor(Math.min(w, h) * 0.66); return { width: s, height: s }; } }, onScan)
            .catch(() => { scanner = null; stop(); say(T('Camera access failed. Please enable camera permissions.'), 'bad'); });
    }

    function onScan(text) {
        if (busy) return;
        busy = true;
        say(T('Checking…'), 'wait');
        stop().then(() => fetch(@json(route('staff.attendance.scan')), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': @json(csrf_token()) },
            body: JSON.stringify({ qr: text })
        }))
        .then((r) => r.json().catch(() => ({ status: false, message: T('Something went wrong. Please try again.') })))
        .then((d) => {
            say(d.message || (d.status ? T('Attendance marked') : T('Something went wrong. Please try again.')), d.status ? 'ok' : 'bad');
            if (d.status && d.time) {
                if (d.type === 'in') document.getElementById('satIn').textContent = d.time;
                if (d.type === 'out') document.getElementById('satOut').textContent = d.time;
                if (d.type === 'in' || d.type === 'out') setTimeout(() => location.reload(), 2500);
            }
        })
        .catch(() => say(T('Network error. Please try again.'), 'bad'))
        .finally(() => { busy = false; });
    }

    startBtn.addEventListener('click', () => stop().then(start));
    document.getElementById('satStop').addEventListener('click', () => { stop(); say(T('Ready to scan'), 'wait'); });
    document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); });
})();
</script>
@endif
@endsection
