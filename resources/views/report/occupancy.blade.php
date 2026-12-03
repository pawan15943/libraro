@extends('report.layout')

@section('title', __('Seat occupancy'))
@section('rpt-name', __('Seat occupancy'))
@section('rpt-desc', __('How full your library is right now, which shifts sell and how much more you could earn.'))

@section('rpt-actions')
    <a href="{{ route('seats') }}" class="lp-btn lp-btn--ghost"><x-lb-icon name="layout-grid" />{{ __('Seat map') }}</a>
@endsection

@section('rpt-body')
    @php
        $o = $occ;
        $tone = fn ($p) => $p >= 85 ? 'is-ok' : ($p >= 50 ? '' : ($p >= 25 ? 'is-warn' : 'is-bad'));
        $topShift = $o['shifts']->first();
        $weakShift = $o['shifts']->last();
    @endphp

    @if($o['totalSeats'] < 1)
        <div class="lpg-empty">
            <span><x-lb-icon name="armchair" /></span>
            <b>{{ __('No seats set up for :branch', ['branch' => $branchName ?: __('this branch')]) }}</b>
            <p>{{ __('Add seats and shifts in Library setup to see occupancy.') }}</p>
        </div>
    @else
        <div class="rpt-kpis">
            <div class="rpt-kpi is-violet">
                <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="gauge" /></span></div>
                <span>{{ __('Occupancy') }}</span>
                <b>{{ $o['pct'] }}%</b>
                <small>{{ __(':num active bookings', ['num' => $o['active']]) }}</small>
            </div>
            <div class="rpt-kpi is-ok">
                <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="armchair" /></span></div>
                <span>{{ __('Fully booked seats') }}</span>
                <b>{{ $o['full'] }} <small>/ {{ $o['totalSeats'] }}</small></b>
                <small>{{ __(':num have a shift still free', ['num' => $o['partial']]) }}</small>
            </div>
            <div class="rpt-kpi is-warn">
                <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="sofa" /></span></div>
                <span>{{ __('Empty seats') }}</span>
                <b>{{ $o['empty'] }}</b>
                <small>{{ __('no booking in any shift') }}</small>
            </div>
            <div class="rpt-kpi">
                <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="indian-rupee" /></span></div>
                <span>{{ __('Left on the table') }}</span>
                <b>{{ rptInr($o['potential']) }}</b>
                <small>{{ __('per month if empty seats fill') }}</small>
            </div>
        </div>

        @if($topShift && $weakShift && $topShift['id'] !== $weakShift['id'])
            <p class="rpt-insight">
                <x-lb-icon name="sparkles" />
                <span>{!! __(':top is your best-selling shift (:tpct% full) while :weak is only :wpct% full. Promote the slow shift — a small price cut or a referral offer there costs you nothing on seats that would stay empty anyway.', ['top' => '<b>' . e($topShift['name']) . '</b>', 'tpct' => e($topShift['pct']), 'weak' => '<b>' . e($weakShift['name']) . '</b>', 'wpct' => e($weakShift['pct'])]) !!}</span>
            </p>
        @endif

        <div class="rpt-sec">{{ __('By shift') }} <span class="lpg-n">{{ $o['shifts']->count() }}</span></div>
        <div class="rpt-list">
            @foreach($o['shifts'] as $s)
                @php
                    $time = '';
                    try { $time = \Carbon\Carbon::parse($s['start'])->format('g:i A') . ' – ' . \Carbon\Carbon::parse($s['end'])->format('g:i A'); } catch (\Throwable $e) {}
                @endphp
                <article class="rpt-row no-face">
                    <div class="rpt-who">
                        <div class="rpt-who-t"><b>{{ $s['name'] }}</b>@if($s['price'])<span class="lpg-tag">{{ rptInr($s['price']) }}</span>@endif</div>
                        <small>@if($time)<span>{{ $time }}</span>@endif<span>{{ __(':taken booked · :open free', ['taken' => $s['booked'], 'open' => $s['free']]) }}</span></small>
                        <div class="rpt-meter {{ $tone($s['pct']) }}" style="margin-top: 6px"><i style="width: {{ $s['pct'] }}%"></i></div>
                    </div>
                    <div class="rpt-amt">
                        <b>{{ $s['pct'] }}%</b>
                        <small>{{ $s['free'] ? __(':num seats to sell', ['num' => $s['free']]) : __('Sold out') }}</small>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="rpt-sec">{{ __('Every seat') }} <span class="lpg-n">{{ $o['totalSeats'] }}</span>
            <span class="rpt-sec-r rpt-legend"><span><i class="c-ren"></i>{{ __('Full') }}</span><span><i class="c-off"></i>{{ __('Partly free') }}</span><span><i class="c-free"></i>{{ __('Empty') }}</span></span>
        </div>
        <div class="occ-grid">
            @foreach($o['seats'] as $seat)
                @php
                    $label = (string) (getSeatDisplayByMainNo($seat['no']) ?: $seat['no']);
                    preg_match('/^\s*([^\s(]+)\s*(?:\(([^)]*)\))?/', $label, $pm);
                @endphp
                <span class="occ-seat is-{{ $seat['state'] }}" title="{{ __('Seat :no', ['no' => $label]) }} · {{ $seat['state'] === 'full' ? __('fully booked') : ($seat['state'] === 'empty' ? __('empty') : __('free in: :shifts', ['shifts' => $seat['free']->pluck('name')->implode(', ')])) }}">{{ $pm[1] ?? $label }}@if(!empty($pm[2]))<small>{{ $pm[2] }}</small>@endif</span>
            @endforeach
        </div>
    @endif
@endsection
