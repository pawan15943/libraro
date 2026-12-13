{{--
    One staff_attendances row (records page and the staff's own log): avatar, title, in/out chips, a 6 AM → 10 PM
    timeline with a dot per scan, and the hours worked.
    In: $r (StaffAttendance with logs), $rowTitle, $rowSub (optional), $ava (initials, or null for the map-pin icon), $hue.
--}}
@php
    $tlFrom = 6 * 60; $tlTo = 22 * 60;
    $pos = fn ($t) => round(max(0, min(100, (($t->hour * 60 + $t->minute) - $tlFrom) / ($tlTo - $tlFrom) * 100)), 2);
    $mins = $r->workedMinutes();
    $end = $r->out_time ?? ($r->date->isToday() ? now() : null);
    $hrs = \App\Http\Controllers\StaffAttendanceController::hours($mins);
@endphp
<li class="sat-r has-tl">
    <span class="sat-ava" style="--h: {{ $hue }}">@if($ava){{ $ava }}@else<x-lb-icon name="map-pin" />@endif</span>
    <div class="sat-r-t">
        <b>{{ $rowTitle }}</b>
        <small>{{ $rowSub ?? trans_choice(':count scan|:count scans', $r->punches) }}</small>
    </div>
    <div class="sat-chips" aria-label="{{ __('Scans') }}">
        @foreach($r->logs as $log)
            <span class="sat-t {{ $log->type === 'in' ? 'is-in' : 'is-out' }}"><x-lb-icon :name="$log->type === 'in' ? 'log-in' : 'log-out'" />{{ $log->punch_at->format('h:i A') }}</span>
        @endforeach
    </div>
    <div class="sat-tlw" aria-hidden="true">
        <div class="sat-tl">
            @if($end)
                @php $a = $pos($r->in_time); $b = $pos($end); @endphp
                <i class="{{ $r->out_time ? '' : 'is-open' }}" style="left: {{ $a }}%; width: {{ max(0, $b - $a) }}%"></i>
            @endif
            @foreach($r->logs as $log)
                <u class="{{ $log->type === 'out' ? 'is-out' : '' }}" style="left: {{ $pos($log->punch_at) }}%"></u>
            @endforeach
        </div>
        <div class="sat-tl-scale"><span>6 AM</span><span style="left: 25%">10 AM</span><span style="left: 50%">2 PM</span><span style="left: 75%">6 PM</span><span>10 PM</span></div>
    </div>
    <div class="sat-r-end">
        @if($hrs)
            <span class="sat-hrs">{{ $hrs }}<span>{{ __('hrs') }}</span></span>
            <span class="sat-badge is-in">{{ __('Done') }}</span>
        @elseif($r->date->isToday())
            <span class="sat-hrs">—</span>
            <span class="sat-badge is-open">{{ __('Working') }}</span>
        @else
            <span class="sat-hrs">—</span>
            <span class="sat-badge is-bad">{{ __('No out') }}</span>
        @endif
    </div>
</li>
