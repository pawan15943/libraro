@extends('layouts.library')

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-attn.css') }}?v={{ @filemtime(public_path('css/lb-attn.css')) }}" />
<link rel="stylesheet" href="{{ asset('public/css/lb-attsum.css') }}?v={{ @filemtime(public_path('css/lb-attsum.css')) }}" />
@endpush

@section('content')

{{--
    One learner's attendance (route('attendance.summary')), in the 780px column of the
    Attendance Summary / operation pages. One card: month picker · Today / Week / Month switch
    · attendance rate, study time and overtime for that range · present / half day / absent
    · seven days with arrows (one week a step) · a "Download" of the month as CSV.
    Below: every day, each with a "Punches" button to that day's punch log (route('attendance.logs.page')).
--}}

@php
    $atView = in_array(request('view'), ['day', 'week', 'month'], true) ? request('view') : 'month';
    $atMonthUrl = fn ($m) => route('attendance.summary', $learnerId) . '?year=' . $m->year . '&month=' . $m->month;
    $atStatus = [
        'full' => __('Present'),
        'half' => __('Half day'),
        'absent' => __('Absent'),
        'none' => __('No record'),
    ];
    $atDayName = fn ($d) => \Carbon\Carbon::parse($d)->translatedFormat('D');
    $atMarked = $presentCount + $halfCount + $absentCount;
    $atRate = $atMarked > 0 ? (int) round(($presentCount + $halfCount * 0.5) / $atMarked * 100) : 0;
    $atPct = fn ($n) => $atMarked > 0 ? round($n / $atMarked * 100, 2) : 0;
@endphp

<div class="lat lsm" id="latRoot">

    {{-- Member --}}
    <header class="lat-head">
        @include('learner.partials.member-card', ['mcLearner' => $learnerModel, 'mcDetail' => $activeDetail ?? $learnerModel])
    </header>

    {{-- One card: month · attendance rate · study time and overtime boxes · bar · counts · seven days around today --}}
    <section class="lat-card lsm-sum" id="lsmSum" data-view="{{ $atView }}" data-today="{{ $today }}" data-month-label="{{ $displayMonth->translatedFormat('F Y') }}">
        {{-- month: arrows round a month picker · download --}}
        <div class="lsm-bar">
            <div class="lsm-month">
                @if($canGoPrev)
                    <a class="lsm-mnav" href="{{ $atMonthUrl($prevMonth) }}" data-keep-view title="{{ __('Previous month') }}" aria-label="{{ __('Previous month') }}"><x-lb-icon name="chevron-left" /></a>
                @else
                    <span class="lsm-mnav is-off" aria-hidden="true"><x-lb-icon name="chevron-left" /></span>
                @endif
                <label class="lsm-mpick" title="{{ __('Pick a month') }}">
                    <x-lb-icon name="calendar-days" />
                    <select id="lsmMonth" aria-label="{{ __('Pick a month') }}">
                        @foreach($monthOptions as $mo)
                            <option value="{{ $atMonthUrl($mo) }}" @selected($mo->isSameMonth($displayMonth))>{{ $mo->translatedFormat('F Y') }}</option>
                        @endforeach
                    </select>
                    <x-lb-icon name="chevron-down" class="lsm-mpick-dd" />
                </label>
                @if($canGoNext)
                    <a class="lsm-mnav" href="{{ $atMonthUrl($nextMonth) }}" data-keep-view title="{{ __('Next month') }}" aria-label="{{ __('Next month') }}"><x-lb-icon name="chevron-right" /></a>
                @else
                    <span class="lsm-mnav is-off" aria-hidden="true"><x-lb-icon name="chevron-right" /></span>
                @endif
            </div>
            <a class="lsm-dl" href="{{ $atMonthUrl($displayMonth) }}&download=pdf" title="{{ __('Download this month as PDF') }}"><x-lb-icon name="download" /><span>{{ __('Download') }}</span></a>
        </div>

        {{-- range: today (or a picked day) · the week shown · the whole month --}}
        <div class="lsm-seg-row">
            <div class="lsm-seg" role="group" aria-label="{{ __('Show') }}">
                <button type="button" data-view="day" data-today-label="{{ __('Today') }}" data-day-label="{{ __('Day') }}">{{ $displayMonth->isSameMonth(\Carbon\Carbon::parse($today)) ? __('Today') : __('Day') }}</button>
                <button type="button" data-view="week">{{ __('Week') }}</button>
                <button type="button" data-view="month">{{ __('Month') }}</button>
            </div>
            <span class="lsm-range" id="lsmRange">{{ $displayMonth->translatedFormat('F Y') }}</span>
        </div>

        <div class="lsm-top">
            <div class="lsm-rate">
                <span>{{ __('Attendance rate') }}</span>
                <b><span id="lsmRate">{{ $atRate }}</span><small>%</small></b>
            </div>
            <div class="lsm-stat is-study">
                <i class="lsm-stat-ic"><x-lb-icon name="clock-3" /></i>
                <span>{{ __('Study time') }}</span>
                <b><span id="lsmStudy">{{ $totalHoursLabel }}</span><small>{{ __('hrs') }}</small></b>
            </div>
            <div class="lsm-stat is-ot">
                <i class="lsm-stat-ic"><x-lb-icon name="timer" /></i>
                <span>{{ __('Overtime') }}</span>
                <b><span id="lsmOt">{{ $overtimeLabel }}</span><small>{{ __('hrs') }}</small></b>
            </div>
        </div>

        <div class="lat-bar" id="lsmBar" role="img" aria-label="{{ __(':p present, :h half days, :a absent', ['p' => $presentCount, 'h' => $halfCount, 'a' => $absentCount]) }}">
            <i class="is-full" style="width: {{ $atPct($presentCount) }}%"></i>
            <i class="is-half" style="width: {{ $atPct($halfCount) }}%"></i>
            <i class="is-absent" style="width: {{ $atPct($absentCount) }}%"></i>
        </div>
        <div class="lat-counts">
            <span><i class="lat-dot is-full"></i>{{ __('Present') }}<b id="lsmNFull">{{ $presentCount }}</b></span>
            <span><i class="lat-dot is-half"></i>{{ __('Half day') }}<b id="lsmNHalf">{{ $halfCount }}</b></span>
            <span><i class="lat-dot is-absent"></i>{{ __('Absent') }}<b id="lsmNAbsent">{{ $absentCount }}</b></span>
        </div>

        {{-- seven days at a time, today in the middle; the arrows move a week. Tap a day to see only that day. --}}
        <div class="lsm-week">
            <button type="button" class="lsm-wnav" id="lsmPrev" title="{{ __('Previous week') }}" aria-label="{{ __('Previous week') }}"><x-lb-icon name="chevron-left" /></button>
            <div class="lsm-days" id="lsmDays">
                @foreach($weekDays as $wd)
                    @php
                        $wdOn = $wd['in_range'];
                        $wdShort = \Carbon\Carbon::parse($wd['date'])->translatedFormat('j M');
                        $wdLabel = $wdShort . ', ' . ($wdOn ? ($atStatus[$wd['status']] ?? '') : __('No record'));
                        $wdSub = !$wdOn ? '' : ($wd['stay_text'] ?: ($atStatus[$wd['status']] ?? ''));
                        $wdCls = 'lsm-day is-' . ($wdOn ? $wd['status'] : 'none') . ($wd['is_today'] ? ' is-today' : '') . ($wd['is_mid'] ? ' is-mid' : '');
                        $wdData = 'data-date="' . $wd['date'] . '" data-short="' . e($wdShort) . '" data-full="' . e(\Carbon\Carbon::parse($wd['date'])->translatedFormat('D, j M')) . '" data-status="' . ($wdOn ? $wd['status'] : 'none') . '" data-min="' . (int) $wd['minutes'] . '" data-ot="' . (int) $wd['overtime_minutes'] . '" data-in-month="' . ($wd['in_month'] ? 1 : 0) . '"'
                            . ($wd['live_since'] ? ' data-live="' . $wd['live_since'] . '" data-allowed="' . (int) $wd['shift_allowed_minutes'] . '"' : '');
                    @endphp
                    @if($wdOn && $wd['in_month'])
                        <button type="button" class="{{ $wdCls }}" {!! $wdData !!} aria-pressed="false" aria-label="{{ $wdLabel }}">
                    @elseif($wdOn)
                        <a class="{{ $wdCls }}" href="{{ $atMonthUrl(\Carbon\Carbon::parse($wd['date'])) }}" {!! $wdData !!} aria-label="{{ $wdLabel }}">
                    @else
                        <span class="{{ $wdCls }}" {!! $wdData !!} aria-label="{{ $wdLabel }}">
                    @endif
                            <small>{{ $wd['is_today'] ? __('Today') : $atDayName($wd['date']) }}</small>
                            <b>{{ (int) $wd['day_num'] }}</b>
                            <em class="{{ $wdOn && !$wd['stay_text'] ? 'is-st' : '' }}">@if($wdOn)<i class="lsm-day-dot"></i>@endif<span @if($wd['live_since']) data-live-since="{{ $wd['live_since'] }}" data-live-fmt="clock" @endif>{{ $wdSub ?: '—' }}</span></em>
                    @if($wdOn && $wd['in_month'])
                        </button>
                    @elseif($wdOn)
                        </a>
                    @else
                        </span>
                    @endif
                @endforeach
            </div>
            <button type="button" class="lsm-wnav" id="lsmNext" title="{{ __('Next week') }}" aria-label="{{ __('Next week') }}"><x-lb-icon name="chevron-right" /></button>
        </div>
    </section>

    {{-- Every day of the month --}}
    <section class="lsm-list-wrap">
        <div class="lsm-h lsm-list-h">
            <h3>{{ __('Day by day') }}<span id="latCount">{{ count($logs) }}</span></h3>
        </div>

        @if(count($logs))
            <div class="lsm-list" id="latList">
                @foreach($logs as $log)
                    @php
                        $lgDate = \Carbon\Carbon::parse($log['date']);
                        $lgOut = $log['check_out'] ?? ($log['is_inside'] ? __('Inside now') : null);
                        $lgHasPunch = !empty($log['check_in']);
                    @endphp
                    <article class="lsm-row is-{{ $log['status'] }}" data-date="{{ $log['date'] }}">
                        <span class="lsm-badge">
                            <small>{{ $lgDate->isToday() ? __('Today') : $lgDate->translatedFormat('D') }}</small>
                            <b>{{ $lgDate->format('d') }}</b>
                        </span>
                        <div class="lsm-row-t">
                            <div class="lsm-row-top">
                                <span class="lsm-st">{{ $atStatus[$log['status']] ?? '' }}</span>
                                @if($log['stay_text'])<span class="lsm-stay {{ $log['live_since'] ? 'is-live' : '' }}"><x-lb-icon name="clock-3" /><span @if($log['live_since']) data-live-since="{{ $log['live_since'] }}" @endif>{{ $log['stay_text'] }}</span></span>@endif
                                @if(!empty($log['has_overtime']))<span class="lsm-ot"><x-lb-icon name="timer" />+{{ $log['overtime_text'] }} {{ __('OT') }}</span>@endif
                            </div>
                            @if($lgHasPunch)
                                <div class="lsm-times">
                                    <span><small>{{ __('In') }}</small>{{ $log['check_in'] }}</span>
                                    <i aria-hidden="true"></i>
                                    <span class="{{ $log['is_inside'] && !$log['check_out'] ? 'is-live' : '' }}"><small>{{ __('Out') }}</small>{{ $lgOut ?? '—' }}@if($log['implied_out'])<em>{{ __('shift end') }}</em>@endif</span>
                                </div>
                            @else
                                <div class="lsm-times is-none">{{ __('No punch recorded') }}</div>
                            @endif
                        </div>
                        @if($lgHasPunch)
                            <a href="{{ route('attendance.logs.page', [$learnerId, $log['date']]) }}" class="lsm-punch" aria-label="{{ __('Punches') }} ({{ $log['punches'] }})"><x-lb-icon name="fingerprint-pattern" class="lsm-punch-ic" /><span>{{ __('Punches') }}</span><i>{{ $log['punches'] }}</i><x-lb-icon name="chevron-right" class="lsm-punch-go" /></a>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="lsm-empty" id="latNone" hidden><x-lb-icon name="calendar-x" />{{ __('No log for this day.') }}</div>
        @else
            <div class="lsm-empty"><x-lb-icon name="calendar-x" />{{ __('No attendance records for :month.', ['month' => $displayMonth->translatedFormat('F Y')]) }}</div>
        @endif
    </section>
</div>

<script src="{{ asset('public/js/lb-live-time.js') }}?v={{ @filemtime(public_path('js/lb-live-time.js')) }}" data-server-now="{{ now()->toIso8601String() }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var card = document.getElementById('lsmSum');
        var strip = document.getElementById('lsmDays');
        if (!card || !strip) return;
        var days = Array.prototype.slice.call(strip.querySelectorAll('.lsm-day'));
        var rows = document.querySelectorAll('#latList .lsm-row');
        var prev = document.getElementById('lsmPrev'), next = document.getElementById('lsmNext');
        var seg = card.querySelectorAll('.lsm-seg button');
        var today = card.dataset.today;
        var $ = function (id) { return document.getElementById(id); };

        var midIdx = Math.max(0, days.findIndex(function (d) { return d.classList.contains('is-mid'); }));
        var maxStart = Math.max(0, days.length - 7);
        var start = Math.min(maxStart, Math.max(0, midIdx - 3));
        var view = card.dataset.view || 'month';
        var picked = days[midIdx] && days[midIdx].dataset.status !== 'none' ? days[midIdx].dataset.date : null;

        // h:mm, or h:mm:ss while the learner is still inside
        var hm = function (sec, withSec) {
            var two = function (n) { return ('0' + n).slice(-2); };
            return Math.floor(sec / 3600) + ':' + two(Math.floor(sec % 3600 / 60)) + (withSec ? ':' + two(sec % 60) : '');
        };
        var visible = function () { return days.slice(start, start + 7); };

        function paint() {
            days.forEach(function (d, i) { d.hidden = i < start || i >= start + 7; });
            prev.disabled = start <= 0;
            next.disabled = start >= maxStart;

            // the days counted: one day · the seven shown · the month
            var set = view === 'day' ? days.filter(function (d) { return d.dataset.date === picked; })
                : view === 'week' ? visible()
                : days.filter(function (d) { return d.dataset.inMonth === '1'; });
            var n = { full: 0, half: 0, absent: 0 }, sec = 0, ot = 0, live = false;
            set.forEach(function (d) {
                if (!(d.dataset.status in n)) return;
                n[d.dataset.status]++;
                if (d.dataset.live && window.lbLive) {
                    // still inside: the stay so far, to the second, and anything past the shift
                    var s = lbLive.seconds(d.dataset.live), allowed = +d.dataset.allowed * 60;
                    sec += s; live = true;
                    if (allowed > 0 && allowed < 86400 && s > allowed) ot += s - allowed;
                } else {
                    sec += +d.dataset.min * 60; ot += +d.dataset.ot * 60;
                }
            });
            var marked = n.full + n.half + n.absent;
            $('lsmRate').textContent = marked ? Math.round((n.full + n.half * 0.5) / marked * 100) : 0;
            $('lsmStudy').textContent = hm(sec, live);
            $('lsmOt').textContent = hm(ot, live && ot > 0);
            $('lsmNFull').textContent = n.full; $('lsmNHalf').textContent = n.half; $('lsmNAbsent').textContent = n.absent;
            var bars = $('lsmBar').children;
            ['full', 'half', 'absent'].forEach(function (k, i) { bars[i].style.width = (marked ? n[k] / marked * 100 : 0) + '%'; });

            var v = visible();
            $('lsmRange').textContent = view === 'day' ? (set[0] ? set[0].dataset.full : '')
                : view === 'week' ? v[0].dataset.short + ' – ' + v[v.length - 1].dataset.short
                : card.dataset.monthLabel;

            days.forEach(function (d) { if (d.tagName === 'BUTTON') d.setAttribute('aria-pressed', view === 'day' && d.dataset.date === picked ? 'true' : 'false'); });
            seg.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.view === view ? 'true' : 'false'); });
            seg[0].textContent = picked === today || (!picked && view !== 'day') ? seg[0].dataset.todayLabel : seg[0].dataset.dayLabel;
            card.dataset.view = view;

            // the list below follows the same range
            var dates = set.map(function (d) { return d.dataset.date; }), shown = 0;
            rows.forEach(function (r) { var on = view === 'month' || dates.indexOf(r.dataset.date) > -1; r.hidden = !on; if (on) shown++; });
            if ($('latCount')) $('latCount').textContent = shown;
            if ($('latNone')) $('latNone').hidden = shown > 0;

        }
        function saveView() {
            var url = new URL(window.location.href);
            url.searchParams.set('view', view);
            history.replaceState(null, '', url);
        }

        prev.addEventListener('click', function () { start = Math.max(0, start - 7); paintAndSave(); });
        next.addEventListener('click', function () { start = Math.min(maxStart, start + 7); paintAndSave(); });
        seg.forEach(function (b) {
            b.addEventListener('click', function () {
                view = b.dataset.view;
                if (view === 'day') {
                    var inView = visible().filter(function (d) { return d.tagName === 'BUTTON'; });
                    if (!picked || !inView.some(function (d) { return d.dataset.date === picked; })) {
                        var t = inView.find(function (d) { return d.dataset.date === today; }) || inView[inView.length - 1];
                        picked = t ? t.dataset.date : picked;
                    }
                }
                paintAndSave();
            });
        });
        strip.addEventListener('click', function (e) {
            var d = e.target.closest('button.lsm-day');
            if (!d) return;
            picked = d.dataset.date; view = 'day'; paintAndSave();
        });

        // month picker and month arrows keep the chosen view
        var withView = function (href) { return href + (href.indexOf('?') > -1 ? '&' : '?') + 'view=' + view; };
        $('lsmMonth').addEventListener('change', function () { window.location.href = withView(this.value); });
        card.querySelectorAll('a[data-keep-view]').forEach(function (a) {
            a.addEventListener('click', function (e) { e.preventDefault(); window.location.href = withView(a.getAttribute('href')); });
        });

        // the counts follow the view; the live stay ticks the totals every second
        var paintAndSave = function () { paint(); saveView(); };
        document.addEventListener('lb:live-tick', paint);
        paintAndSave();
    });
</script>

@endsection
