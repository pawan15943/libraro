@extends('report.layout')

@section('title', __('Reports'))
@section('rpt-hub', '1')
@section('rpt-name', __('Reports'))
@section('rpt-desc', now()->format('l, j F') . ' — ' . __('your library at a glance, and every report in one place.'))

@section('rpt-body')
    @php
        $o = $k['occ'];
        $cards = [
            __('Money') => [
                ['payment.collection.report', 'Payment Collection Report', 'wallet', 'is-ok', __('Collections'), __('Every fee received — by day, mode and member.'), rptInr($k['in']), __('this month')],
                ['monthly.payment.collection.report', '', 'receipt-text', '', __('Cash book'), __('Daily money in and out, including expenses and refunds.'), rptInr($k['net']), __('net this month')],
                ['report.monthly', 'Monthly Revenue Report', 'scale', 'is-violet', __('Profit & loss'), __('Month-by-month income, expenses and what you kept.'), null, null],
                ['reports.branches', 'Monthly Revenue Report', 'building', 'is-ok', __('All branches P&L'), __('Seats, revenue, expenses and profit or loss of every branch together.'), null, null],
                ['partial.payment.collection.report', 'Partial Payment Report', 'hand-coins', 'is-bad', __('Dues to collect'), __('Balances members owe, oldest first, with reminders.'), rptInr($k['dues']), trans_choice(':count member|:count members', $k['dues_count'], ['count' => $k['dues_count']])],
            ],
            __('Members') => [
                ['upcoming.payment.report', 'Upcoming Payment Report', 'calendar-clock', 'is-warn', __('Renewals'), __('Expiring soon, in grace period and expired — act before seats go empty.'), $k['exp_count'], __('ending in 7 days')],
                ['learner.report', 'Learner Report', 'users', '', __('Members'), __('The booking register — seat, plan, dates and payment.'), $k['active'], __('active')],
                ['reports.growth', 'Manage Report', 'trending-up', 'is-ok', __('Growth & retention'), __('New members, renewals and leavers each month; renewal rate.'), $k['new'], __('joined this month')],
            ],
            __('Operations') => [
                ['reports.occupancy', 'Manage Report', 'gauge', 'is-violet', __('Seat occupancy'), __('How full each shift is and how much empty seats cost you.'), $o ? $o['pct'] . '%' : null, $o ? __('occupied') : null],
                ['attendance.report', 'Attendance Report', 'calendar-days', '', __('Attendance'), __('Daily register and members who have stopped coming.'), $k['present'], __('checked in today')],
                ['activities.all', '', 'activity', '', __('Activity log'), __('Every swap, renewal, plan change and edit, with who did it.'), null, null],
            ],
        ];
        $chg = $k['in_change'];
    @endphp

    <div class="rpt-kpis">
        <a class="rpt-kpi is-ok" href="{{ route('payment.collection.report') }}">
            <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="wallet" /></span>
                @if(!is_null($chg))<span class="lpg-tag {{ $chg >= 0 ? 'is-ok' : 'is-bad' }}"><x-lb-icon name="{{ $chg >= 0 ? 'trending-up' : 'trending-down' }}" />{{ abs($chg) }}%</span>@endif
            </div>
            <span>{{ __('Collected this month') }}</span>
            <b>{{ rptInr($k['in']) }}</b>
            <small>{{ __(':amount today · vs same day last month', ['amount' => rptInr($k['today_in'])]) }}</small>
        </a>
        <a class="rpt-kpi {{ $k['net'] >= 0 ? 'is-violet' : 'is-bad' }}" href="{{ route('report.monthly') }}">
            <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="scale" /></span><span class="rpt-kpi-go"><x-lb-icon name="arrow-up-right" /></span></div>
            <span>{{ __('Net this month') }}</span>
            <b>{{ rptInr($k['net']) }}</b>
            <small>{{ __('after :amount spent', ['amount' => rptInr($k['out'])]) }}</small>
        </a>
        <a class="rpt-kpi {{ $k['dues'] > 0 ? 'is-bad' : '' }}" href="{{ route('partial.payment.collection.report') }}">
            <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="hand-coins" /></span><span class="rpt-kpi-go"><x-lb-icon name="arrow-up-right" /></span></div>
            <span>{{ __('Dues outstanding') }}</span>
            <b>{{ rptInr($k['dues']) }}</b>
            <small>{{ trans_choice(':count member owe|:count members owe', $k['dues_count'], ['count' => $k['dues_count']]) }}</small>
        </a>
        @if($o)
            <a class="rpt-kpi" href="{{ route('reports.occupancy') }}">
                <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="gauge" /></span><span class="rpt-kpi-go"><x-lb-icon name="arrow-up-right" /></span></div>
                <span>{{ __('Occupancy') }}</span>
                <b>{{ $o['pct'] }}%</b>
                <small>{{ __(':vacant empty · :live active members', ['vacant' => $o['empty'], 'live' => $k['active']]) }}</small>
            </a>
        @else
            <a class="rpt-kpi" href="{{ route('learner.report') }}">
                <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="users" /></span><span class="rpt-kpi-go"><x-lb-icon name="arrow-up-right" /></span></div>
                <span>{{ __('Active members') }}</span>
                <b>{{ $k['active'] }}</b>
                <small>{{ __(':num joined this month', ['num' => $k['new']]) }}</small>
            </a>
        @endif
    </div>

    @php
        $tasks = array_filter([
            $k['exp_count'] ? ['upcoming.payment.report', 'calendar-clock', 'is-warn', trans_choice(':count plan ends in the next 7 days|:count plans end in the next 7 days', $k['exp_count'], ['count' => $k['exp_count']]), __('Send renewal reminders before the seats go empty'), rptInr($k['exp_value'])] : null,
            $k['dues'] > 0 ? ['partial.payment.collection.report', 'hand-coins', 'is-bad', trans_choice(':count member has a pending balance|:count members have a pending balance', $k['dues_count'], ['count' => $k['dues_count']]), __('Call the oldest dues first'), rptInr($k['dues'])] : null,
            $o && $o['empty'] > 0 ? ['reports.occupancy', 'sofa', '', trans_choice(':count seat is completely empty|:count seats are completely empty', $o['empty'], ['count' => $o['empty']]), __('See which shifts have room to sell'), __(':amount/mo', ['amount' => rptInr($o['potential'])])] : null,
        ]);
    @endphp

    @if(count($tasks))
        <section class="rh-att">
            <div class="rh-att-h"><span class="lpg-ic is-warn"><x-lb-icon name="bell-ring" /></span><h2>{{ __('Needs your attention') }}</h2></div>
            @foreach($tasks as [$route, $icon, $toneCls, $title, $sub, $val])
                <a class="rh-task" href="{{ route($route) }}">
                    <span class="lpg-ic {{ $toneCls }}"><x-lb-icon name="{{ $icon }}" /></span>
                    <div><b>{{ $title }}</b><small>{{ $sub }}</small></div>
                    <em>{{ $val }}</em>
                    <x-lb-icon name="chevron-right" />
                </a>
            @endforeach
        </section>
    @endif

    @foreach($cards as $group => $items)
        <div class="rpt-sec">{{ $group }}</div>
        <div class="rh-grid">
            @foreach($items as [$route, $perm, $icon, $toneCls, $title, $desc, $val, $valSub])
                @can('has-permission', $perm)
                    <a class="rh-card" href="{{ route($route) }}">
                        <span class="lpg-ic {{ $toneCls }}"><x-lb-icon name="{{ $icon }}" /></span>
                        <div>
                            <h3>{{ $title }}</h3>
                            <p>{{ $desc }}</p>
                            @if(!is_null($val))<strong>{{ $val }}<small>{{ $valSub }}</small></strong>@endif
                        </div>
                        <x-lb-icon name="chevron-right" />
                    </a>
                @endcan
            @endforeach
        </div>
    @endforeach
@endsection
