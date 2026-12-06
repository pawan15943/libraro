{{--
    One learner's month as a PDF (AttendanceController::summaryPdf, dompdf, A4 portrait).
    Header · learner · totals · status bar · month calendar · a row for every day · legend.
    dompdf reads only tables and simple CSS: no flex or grid. Text stays English, as on receipts.
--}}
@php
    $st = [
        'full' => ['Present', '#1f9d5b', '#e6f5ec', '#17703f'],
        'half' => ['Half day', '#e39b1b', '#fdf2dc', '#8a5a12'],
        'absent' => ['Absent', '#e0483e', '#fde8e6', '#a8332b'],
        'none' => ['—', '#c9ccd3', '#f6f7f9', '#9aa0aa'],
    ];
    $pct = fn ($n) => $totals['marked'] > 0 ? round($n / $totals['marked'] * 100, 2) : 0;
    $seat = $detail->seat_no ?? $learner->seat_no;
    $plan = $detail?->planType?->name;
    $shiftFrom = $detail?->planType?->start_time ? \Carbon\Carbon::parse($detail->planType->start_time)->format('h:i A') : null;
    $shiftTo = $detail?->planType?->end_time ? \Carbon\Carbon::parse($detail->planType->end_time)->format('h:i A') : null;
    $shift = $shiftFrom && $shiftTo ? ($shiftFrom === $shiftTo ? '24 hrs' : $shiftFrom . ' – ' . $shiftTo) : '—';
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Attendance {{ $month->format('F Y') }} · {{ $learner->name }}</title>
<style>
    @page { margin: 26px 28px 40px; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1c2230; }
    table { border-collapse: collapse; width: 100%; }
    .muted { color: #7a8190; }

    .hd { background: #1d3c86; color: #fff; border-radius: 12px; }
    .hd td { padding: 16px 18px; vertical-align: middle; }
    .hd .lib { font-size: 15px; font-weight: bold; }
    .hd .sub { font-size: 9.5px; color: #c9d4f2; margin-top: 3px; }
    .hd .ttl { text-align: right; }
    .hd .ttl b { display: block; font-size: 9px; letter-spacing: 1.5px; color: #c9d4f2; }
    .hd .ttl span { font-size: 17px; font-weight: bold; }

    .who { margin-top: 12px; border: 1px solid #e3e6ec; border-radius: 10px; }
    .who td { padding: 10px 14px; vertical-align: top; }
    .who .nm { font-size: 14px; font-weight: bold; }
    .who .k { font-size: 8px; color: #7a8190; text-transform: uppercase; letter-spacing: .6px; }
    .who .v { font-size: 10.5px; font-weight: bold; margin-top: 2px; }

    .h2 { margin: 18px 0 8px; font-size: 11.5px; font-weight: bold; color: #1d3c86; }
    .h2 span { color: #7a8190; font-weight: normal; font-size: 9.5px; }

    .tiles { table-layout: fixed; }
    .tiles td.gap { width: 1%; padding: 0; }
    .tile { border-radius: 10px; padding: 10px 10px 9px; vertical-align: top; }
    .tile .k { font-size: 8.5px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; }
    .tile .v { font-size: 18px; font-weight: bold; margin-top: 4px; }
    .tile .v small { font-size: 9px; font-weight: normal; }
    .t-rate { background: #1d3c86; color: #fff; }
    .t-rate .k { color: #c9d4f2; }
    .t-rate .v { font-size: 24px; }

    .bar { margin-top: 10px; height: 8px; border-radius: 4px; overflow: hidden; background: #eef0f4; }
    .bar td { height: 8px; padding: 0; }

    .cal { table-layout: fixed; border-collapse: separate; border-spacing: 0 4px; }
    .cal th, .cal td { width: 13.4%; }
    .cal td.gap, .cal th.gap { width: 1%; padding: 0; background: none; border: 0; }
    .cal th { font-size: 8.5px; color: #7a8190; font-weight: bold; padding: 2px 0 3px; text-align: center; }
    .cal td { height: 40px; border-radius: 8px; text-align: center; vertical-align: middle; }
    .cal td b { display: block; font-size: 12px; }
    .cal td span { display: block; font-size: 7.5px; margin-top: 1px; }
    .cal td.blank { background: none; }

    .days th { background: #f2f4f8; color: #5b6272; font-size: 8.5px; text-transform: uppercase; letter-spacing: .5px; text-align: left; padding: 7px 8px; }
    .days th:first-child { border-radius: 8px 0 0 8px; }
    .days th:last-child { border-radius: 0 8px 8px 0; }
    .days td { padding: 6px 8px; border-bottom: 1px solid #eef0f4; font-size: 9.5px; }
    .days tr.alt td { background: #fafbfc; }
    .days .dt b { font-size: 10.5px; }
    .days .num { text-align: right; }
    .pill { display: inline-block; padding: 2px 8px; border-radius: 9px; font-size: 8.5px; font-weight: bold; }
    .ot { color: #8a5a12; font-weight: bold; }
    .note { font-size: 7.5px; color: #9aa0aa; }

    .lg { margin-top: 12px; font-size: 8.5px; color: #5b6272; }
    .lg i { display: inline-block; width: 8px; height: 8px; border-radius: 4px; margin: 0 4px 0 10px; }
    .ft { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 8px; color: #9aa0aa; }
</style>
</head>
<body>

<div class="ft">
    <table><tr>
        <td>{{ $branchName }} · {{ $learner->name }} · {{ $month->format('F Y') }}</td>
        <td style="text-align:right">Generated {{ now()->format('d M Y, h:i A') }} · Libraro</td>
    </tr></table>
</div>

{{-- Header --}}
<table class="hd"><tr>
    <td>
        <div class="lib">{{ $branchName }}</div>
        <div class="sub">Monthly attendance report</div>
    </td>
    <td class="ttl">
        <b>ATTENDANCE</b>
        <span>{{ $month->format('F Y') }}</span>
    </td>
</tr></table>

{{-- Learner --}}
<table class="who"><tr>
    <td style="width:34%">
        <div class="nm">{{ $learner->name }}</div>
        <div class="muted" style="margin-top:2px">{{ $learner->learner_no ?: '#' . $learner->id }}</div>
    </td>
    <td><div class="k">Seat</div><div class="v">{{ $seat ? (getSeatDisplayShortFloorName($seat) ?: $seat) : '—' }}</div></td>
    <td><div class="k">Plan</div><div class="v">{{ $plan ?: '—' }}</div></td>
    <td><div class="k">Shift</div><div class="v">{{ $shift }}</div></td>
    <td><div class="k">Joined</div><div class="v">{{ $joiningDate->format('d M Y') }}</div></td>
</tr></table>

{{-- Totals --}}
<div class="h2">Summary <span>· {{ $totals['marked'] }} {{ $totals['marked'] === 1 ? 'day' : 'days' }} counted</span></div>
<table class="tiles"><tr>
    <td class="tile t-rate" style="width:17%"><div class="k">Attendance rate</div><div class="v">{{ $totals['rate'] }}<small>%</small></div></td><td class="gap"></td>
    <td class="tile" style="width:12%; background:{{ $st['full'][2] }}; color:{{ $st['full'][3] }}"><div class="k">Present</div><div class="v">{{ $totals['present'] }}</div></td><td class="gap"></td>
    <td class="tile" style="width:12%; background:{{ $st['half'][2] }}; color:{{ $st['half'][3] }}"><div class="k">Half day</div><div class="v">{{ $totals['half'] }}</div></td><td class="gap"></td>
    <td class="tile" style="width:12%; background:{{ $st['absent'][2] }}; color:{{ $st['absent'][3] }}"><div class="k">Absent</div><div class="v">{{ $totals['absent'] }}</div></td><td class="gap"></td>
    <td class="tile" style="width:14%; background:#eaf0fb; color:#1d3c86"><div class="k">Study time</div><div class="v">{{ $totals['study'] }}<small> hrs</small></div></td><td class="gap"></td>
    <td class="tile" style="width:13%; background:#fdf2dc; color:#8a5a12"><div class="k">Overtime</div><div class="v">{{ $totals['ot'] }}<small> hrs</small></div></td><td class="gap"></td>
    <td class="tile" style="width:14%; background:#f2f4f8; color:#1c2230"><div class="k">Avg / day</div><div class="v">{{ $totals['avg'] }}<small> hrs</small></div></td>
</tr></table>

@if($totals['marked'] > 0)
    <table class="bar"><tr>
        @foreach(['full' => $totals['present'], 'half' => $totals['half'], 'absent' => $totals['absent']] as $k => $n)
            @if($n > 0)<td style="width:{{ $pct($n) }}%; background:{{ $st[$k][1] }}"></td>@endif
        @endforeach
    </tr></table>
@endif

{{-- Month calendar --}}
<div class="h2">Calendar</div>
<table class="cal">
    <tr>@foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $wi => $wd)@if($wi)<th class="gap"></th>@endif<th>{{ $wd }}</th>@endforeach</tr>
    @foreach($weeks as $week)
        <tr>
            @foreach($week as $ci => $c)
                @if($ci)<td class="gap"></td>@endif
                @if(!$c)
                    <td class="blank"></td>
                @else
                    @php $k = $c['in_range'] ? $c['status'] : 'none'; @endphp
                    <td style="background:{{ $st[$k][2] }}; color:{{ $st[$k][3] }}; border:1px solid {{ $k === 'none' ? '#eceef2' : $st[$k][1] }}">
                        <b>{{ $c['day'] }}</b>
                        <span>{{ $k === 'none' ? '' : ($c['stay_text'] ?: $st[$k][0]) }}</span>
                    </td>
                @endif
            @endforeach
        </tr>
    @endforeach
</table>

{{-- Every day --}}
<div class="h2">Day by day</div>
@if(count($logs))
    <table class="days">
        <thead><tr>
            <th style="width:17%">Date</th>
            <th style="width:14%">Status</th>
            <th style="width:15%">In</th>
            <th style="width:17%">Out</th>
            <th class="num" style="width:13%">Study time</th>
            <th class="num" style="width:12%">Overtime</th>
            <th class="num" style="width:11%">Punches</th>
        </tr></thead>
        <tbody>
            @foreach($logs as $i => $log)
                @php $s = $st[$log['status']] ?? $st['none']; $d = \Carbon\Carbon::parse($log['date']); @endphp
                <tr class="{{ $i % 2 ? 'alt' : '' }}">
                    <td class="dt"><b>{{ $d->format('d M') }}</b> <span class="muted">{{ $d->format('D') }}</span></td>
                    <td><span class="pill" style="background:{{ $s[2] }}; color:{{ $s[3] }}">{{ $s[0] }}</span></td>
                    <td>{{ $log['check_in'] ?? '—' }}</td>
                    <td>
                        @if($log['check_out']) {{ $log['check_out'] }}
                        @elseif($log['is_inside']) <span style="color:#17703f; font-weight:bold">Inside now</span>
                        @elseif($log['implied_out']) <span class="note">No check-out (shift end)</span>
                        @else —
                        @endif
                    </td>
                    <td class="num">{{ $log['stay_text'] ?: '—' }}</td>
                    <td class="num">@if($log['has_overtime'])<span class="ot">+{{ $log['overtime_text'] }}</span>@else — @endif</td>
                    <td class="num">{{ $log['punches'] ?? 0 }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@else
    <p class="muted">No attendance records for {{ $month->format('F Y') }}.</p>
@endif

<div class="lg">
    <i style="background:{{ $st['full'][1] }}; margin-left:0"></i>Present: in and out
    <i style="background:{{ $st['half'][1] }}"></i>Half day: in, no out
    <i style="background:{{ $st['absent'][1] }}"></i>Absent: no punch
    <i style="background:{{ $st['none'][1] }}"></i>Before joining / upcoming
</div>

</body>
</html>
