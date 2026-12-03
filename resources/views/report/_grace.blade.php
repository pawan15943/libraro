@php
    use Carbon\Carbon;
    $m = $metrics;
    $today = Carbon::today();
    $branchName = getCurrentBranchName();
@endphp

<div class="rpt-kpis">
    <div class="rpt-kpi is-warn">
        <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="hourglass" /></span></div>
        <span>{{ __('In grace period') }}</span>
        <b>{{ $m['total_pending'] }}</b>
        <small>{{ trans_choice(':count grace day allowed|:count grace days allowed', $extendDay, ['count' => $extendDay]) }}</small>
    </div>
    <div class="rpt-kpi is-ok">
        <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="indian-rupee" /></span></div>
        <span>{{ __('Renewal value') }}</span>
        <b>{{ rptInr($m['renewal_value']) }}</b>
        <small>{{ __('on their current plans') }}</small>
    </div>
    <div class="rpt-kpi is-bad">
        <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="hand-coins" /></span></div>
        <span>{{ __('Old balance due') }}</span>
        <b>{{ rptInr($m['total_settlement_due']) }}</b>
        <small>{{ __(':num also owe on the last bill', ['num' => $m['settlement_count']]) }}</small>
    </div>
    <a class="rpt-kpi" href="{{ route('upcoming.payment.report') }}">
        <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="calendar-clock" /></span><span class="rpt-kpi-go"><x-lb-icon name="arrow-up-right" /></span></div>
        <span>{{ __('Next in line') }}</span>
        <b>{{ __('Expiring soon') }}</b>
        <small>{{ __('see who ends this week') }}</small>
    </a>
</div>

@if($m['total_pending'])
    <p class="rpt-insight is-warn">
        <x-lb-icon name="clock-alert" />
        <span>{{ trans_choice('These :count member still sit on their seats without a valid plan.|These :count members still sit on their seats without a valid plan.', $m['total_pending'], ['count' => $m['total_pending']]) }} {{ __('Once the grace days run out the seat is released — renew or free it today.') }}</span>
    </p>
@endif

<div class="rpt-sec">{{ __('Least grace left first') }} <span class="lpg-n">{{ count($learners) }}</span></div>

@if(count($learners) === 0)
    <div class="lpg-empty">
        <span><x-lb-icon name="circle-check" /></span>
        <b>{{ __('Nobody is in the grace period') }}</b>
        <p>{{ __('Every member with a seat has a running plan.') }}</p>
    </div>
@else
    <div class="rpt-list">
        @foreach($learners as $i => $v)
            @php
                $l = $v->learner;
                $name = ucwords(strtolower(optional($l)->name ?? 'Learner #' . $v->learner_id));
                $seat = optional($l)->seat_no ? getSeatDisplayByMainNo($l->seat_no) : null;
                $phone = rptPhone(optional($l)->mobile);
                $end = Carbon::parse($v->plan_end_date);
                $graceLeft = (int) $today->diffInDays($end->copy()->addDays($extendDay ?? 0), false);
                $trx = learnerTransaction($v->learner_id, $v->id);
                $owed = $trx ? (float) $trx->pending_amount : 0;
                $plan = optional($v->plan)->name;
                $shift = optional($v->planType)->name;
                $msg = "Hi {$name},\n\nYour library plan ended on " . $end->format('j M Y') . '. You are in the grace period' . ($graceLeft > 0 ? " for {$graceLeft} more " . ($graceLeft === 1 ? 'day' : 'days') : '') . ".\nPlease renew soon" . ($seat ? " to keep seat {$seat}" : '') . ".\n\n– {$branchName}";
            @endphp
            <article class="rpt-row" data-csv="{{ json_encode(['Name' => $name, 'Seat' => $seat, 'Mobile' => $phone, 'Plan' => $plan, 'Shift' => $shift, 'Ended on' => $end->format('d-m-Y'), 'Grace days left' => max(0, $graceLeft), 'Old balance' => $owed]) }}">
                <span class="lp-face c{{ $i % 5 + 1 }}">{{ rptInitials($name) }}</span>
                <div class="rpt-who">
                    <div class="rpt-who-t">
                        <a href="{{ route('learners.show', $v->learner_id) }}">{{ $name }}</a>
                        @if($seat)<span class="rpt-seat"><x-lb-icon name="armchair" />{{ $seat }}</span>@endif
                        <span class="lpg-tag {{ $graceLeft <= 1 ? 'is-bad' : 'is-warn' }}">{{ $graceLeft > 0 ? __(':days grace left', ['days' => $graceLeft . 'd']) : __('Last day') }}</span>
                    </div>
                    <small>
                        <span>{{ __('Ended :date', ['date' => $end->format('j M Y')]) }}</span>
                        @if($plan)<span>{{ $plan }}@if($shift) · {{ $shift }}@endif</span>@endif
                        @if($phone)<span class="is-ph">+91 {{ $phone }}</span>@endif
                    </small>
                </div>
                <div class="rpt-amt">
                    <b>{{ rptInr($v->plan_price_id) }}</b>
                    @if($owed > 0)<small class="is-bad">+ {{ __(':amount old due', ['amount' => rptInr($owed)]) }}</small>@else<small>{{ __('to renew') }}</small>@endif
                </div>
                <div class="rpt-acts">
                    @if($phone)
                        <a href="https://wa.me/91{{ $phone }}?text={{ rawurlencode(appendPayLink($msg, learnerPayLink($v->learner_id, 'renew'), 'renew')) }}" target="_blank" rel="noopener" class="lpg-round is-wa noLoader" title="{{ __('Send reminder') }}" aria-label="{{ __('Remind :name on WhatsApp', ['name' => $name]) }}"><x-lb-icon name="message-circle" /></a>
                    @endif
                    @if($owed > 0)
                        <a href="javascript:void(0)" class="lpg-round is-pri settlement-learner" data-id="{{ $v->learner_id }}" data-learnerDetail="{{ $v->id }}" title="{{ __('Collect pending balance') }}" aria-label="{{ __('Collect from :name', ['name' => $name]) }}"><x-lb-icon name="indian-rupee" /></a>
                    @else
                        <a href="{{ route('learner.other.payment', $v->id) }}" class="lpg-round is-pri" title="{{ __('Renew') }}" aria-label="{{ __('Renew :name', ['name' => $name]) }}"><x-lb-icon name="refresh-cw" /></a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@endif
