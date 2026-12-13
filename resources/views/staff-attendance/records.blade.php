@extends('layouts.library')

@section('title', __('Staff records'))

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-pages.css') }}?v={{ @filemtime(public_path('css/lb-pages.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-staff-attendance.css') }}?v={{ @filemtime(public_path('css/lb-staff-attendance.css')) }}">
@endpush

@section('content')
{{-- Staff attendance records for the owner, current branch (StaffAttendanceController@records, docs/STAFF_ATTENDANCE.md). --}}
@php
    use App\Http\Controllers\StaffAttendanceController as SA;
    $groups = $rows->getCollection()->groupBy(fn ($r) => $r->date->toDateString());
@endphp

<div class="lpg sat">
    <div class="sat-kpis">
        <div class="sat-kpi"><span class="sat-kpi-ic"><x-lb-icon name="users-round" /></span><small>{{ __('Active staff') }}</small><b>{{ $stats['staff'] }}</b></div>
        <div class="sat-kpi is-ok"><span class="sat-kpi-ic"><x-lb-icon name="user-check" /></span><small>{{ __('Present today') }}</small><b>{{ $stats['present'] }}</b></div>
        <div class="sat-kpi is-bad"><span class="sat-kpi-ic"><x-lb-icon name="user-x" /></span><small>{{ __('Not marked today') }}</small><b>{{ $stats['absent'] }}</b></div>
        <div class="sat-kpi is-violet"><span class="sat-kpi-ic"><x-lb-icon name="timer" /></span><small>{{ __('Hours in these dates') }}</small><b>{{ SA::hours($stats['minutes']) }}<span>{{ __('hrs') }}</span></b></div>
    </div>

    @include('staff-attendance._filter', ['route' => 'staff.attendance.records', 'action' => ['staff.attendance.qr', 'qr-code', __('Show QR')]])

    @if($rows->isEmpty())
        <div class="sat-empty is-box">
            <span><x-lb-icon name="calendar-x" /></span>
            <b>{{ __('No attendance in these dates') }}</b>
            <p>{{ __('Open Show QR at the entrance and ask staff to scan it from their login.') }}</p>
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
                            <small>{{ trans_choice(':count staff present|:count staff present', $list->pluck('library_user_id')->unique()->count()) }}</small>
                        </div>
                        @if($dayMins)<em>{{ SA::hours($dayMins) }}<span>{{ __('hrs') }}</span></em>@endif
                    </div>
                    <ul class="sat-rows">
                        @foreach($list as $r)
                            @php
                                $name = $r->staff->name ?? __('Deleted staff');
                                $inactive = $r->staff && ((int) $r->staff->status !== 1 || $r->staff->deleted_at);
                            @endphp
                            @include('staff-attendance._row', [
                                'rowTitle' => $name,
                                'rowSub' => trans_choice(':count scan|:count scans', $r->punches) . ($inactive ? ' · ' . __('Inactive') : ''),
                                'ava' => SA::initials($r->staff->name ?? '?'),
                                'hue' => SA::hue($name),
                            ])
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
        <div class="sat-pager">{{ $rows->links() }}</div>
    @endif
</div>
@endsection
