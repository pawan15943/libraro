{{-- A date and time in a table: small calendar tile, time, day. @include('crm.partials.when', ['at' => $call->called_at]) --}}
@php
    $day = $at->isToday() ? 'Today' : ($at->isYesterday() ? 'Yesterday' : ($at->isTomorrow() ? 'Tomorrow' : $at->format('D')));
@endphp
<time class="crm-when {{ $at->isToday() ? 'is-today' : '' }}" datetime="{{ $at->toIso8601String() }}" title="{{ $at->format('l, j F Y, g:i A') }}">
    <span class="crm-when__d" aria-hidden="true"><small>{{ $at->format('M') }}</small><b>{{ $at->format('j') }}</b></span>
    <span class="crm-when__t"><b>{{ $at->format('g:i A') }}</b><small>{{ $day }}{{ $at->year !== now()->year ? ', '.$at->year : '' }}</small></span>
</time>
