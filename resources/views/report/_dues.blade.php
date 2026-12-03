@php
    use Carbon\Carbon;
    $m = $metrics;
    $today = Carbon::today();
    $branchName = getCurrentBranchName();
    $oldestName = $m['oldest'] ? ucwords(strtolower(optional($m['oldest']->learner)->name ?? '')) : null;
@endphp

<div class="rpt-kpis">
    <div class="rpt-kpi is-bad">
        <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="hand-coins" /></span></div>
        <span>{{ __('Total outstanding') }}</span>
        <b>{{ rptInr($m['outstanding']) }}</b>
        <small>{{ trans_choice(':count member owe money|:count members owe money', $m['owing'], ['count' => $m['owing']]) }}</small>
    </div>
    <div class="rpt-kpi is-warn">
        <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="clock-alert" /></span></div>
        <span>{{ __('Overdue') }}</span>
        <b>{{ rptInr($m['overdue']) }}</b>
        <small>{{ __(':num past due date', ['num' => $m['overdue_count']]) }}</small>
    </div>
    <div class="rpt-kpi">
        <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="calendar-clock" /></span></div>
        <span>{{ __('Due in next 7 days') }}</span>
        <b>{{ rptInr($m['week']) }}</b>
        <small>{{ trans_choice(':count payment coming up|:count payments coming up', $m['week_count'], ['count' => $m['week_count']]) }}</small>
    </div>
    <a class="rpt-kpi is-ok" href="{{ route('payment.collection.report') }}">
        <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="wallet" /></span><span class="rpt-kpi-go"><x-lb-icon name="arrow-up-right" /></span></div>
        <span>{{ __('Collected this month') }}</span>
        <b>{{ rptInr(\App\Models\LearnerTransaction::where('library_id', getLibraryId())->when(getCurrentBranch(), fn ($q) => $q->where('branch_id', getCurrentBranch()))->whereBetween('paid_date', [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()])->sum('paid_amount')) }}</b>
        <small>{{ __('See collections') }}</small>
    </a>
</div>

@if($m['outstanding'] > 0)
    <p class="rpt-insight {{ $m['overdue'] > 0 ? 'is-warn' : '' }}">
        <x-lb-icon name="sparkles" />
        <span>
            {!! __(':amount is waiting to be collected.', ['amount' => '<b>' . e(rptInr($m['outstanding'])) . '</b>']) !!}
            @if($m['oldest'])
                {!! __('Start with :name — overdue for :days.', ['name' => '<b>' . e($oldestName) . '</b>', 'days' => e(trans_choice(':count day|:count days', $m['oldest_days'], ['count' => $m['oldest_days']]))]) !!}
            @endif
            {{ __('A friendly WhatsApp reminder usually brings most of it in within a week.') }}
        </span>
    </p>
@endif

<div class="rpt-sec">{{ __(['pending' => 'Everyone who owes', 'overdue' => 'Overdue', 'week' => 'Due in the next 7 days', 'cleared' => 'Cleared in the last 30 days'][$due_status] ?? 'Dues') }} <span class="lpg-n">{{ $rows->count() }}</span></div>

@if($rows->isEmpty())
    <div class="lpg-empty">
        <span><x-lb-icon name="circle-check" /></span>
        <b>{{ $due_status === 'cleared' ? __('Nothing cleared recently') : __('No dues here') }}</b>
        <p>{{ $due_status === 'cleared' ? __('Balances settled in the last 30 days will show here.') : __('Everyone in this list has paid in full. Nice!') }}</p>
    </div>
@else
    <div class="rpt-list">
        @foreach($rows as $i => $t)
            @php
                $l = $t->learner;
                $d = $t->learnerDetail;
                $name = ucwords(strtolower($l->name ?? ('Learner #' . $t->learner_id)));
                $seat = $l && $l->seat_no ? getSeatDisplayByMainNo($l->seat_no) : null;
                $phone = rptPhone(optional($l)->mobile);
                $due = $dueOf($t);
                $days = $due ? (int) $today->diffInDays($due, false) : null;
                $pending = (float) $t->pending_amount;
                $state = $due_status === 'cleared' ? ['Cleared', 'is-ok', __('Cleared')]
                    : ($days === null ? ['No due date', '', __('No due date')] : ($days < 0 ? [abs($days) . 'd overdue', 'is-bad', __(':days overdue', ['days' => abs($days) . 'd'])] : ($days === 0 ? ['Due today', 'is-warn', __('Due today')] : ['Due in ' . $days . 'd', 'is-acc', __('Due in :days', ['days' => $days . 'd'])])));
                $msg = "Hi {$name},\n\nA balance of " . rptInr($pending) . " is pending for your seat" . ($seat ? " ({$seat})" : '') . ($due ? ', due on ' . $due->format('j M Y') : '') . ".\nPlease clear it at the desk or pay online at your convenience.\n\n– {$branchName}";
            @endphp
            <article class="rpt-row" data-q="{{ strtolower($name . ' ' . $seat . ' ' . $phone) }}"
                data-csv="{{ json_encode(['Name' => $name, 'Seat' => $seat, 'Mobile' => $phone, 'Plan' => optional(optional($d)->plan)->name, 'Bill total' => (float) $t->total_amount, 'Paid' => (float) $t->paid_amount, 'Pending' => $pending, 'Due date' => optional($due)->format('d-m-Y'), 'Status' => $state[0]]) }}">
                <span class="lp-face c{{ $i % 5 + 1 }}">{{ rptInitials($name) }}</span>
                <div class="rpt-who">
                    <div class="rpt-who-t">
                        <a href="{{ route('learners.show', $t->learner_id) }}">{{ $name }}</a>
                        @if($seat)<span class="rpt-seat"><x-lb-icon name="armchair" />{{ $seat }}</span>@endif
                        <span class="lpg-tag {{ $state[1] }}">{{ $state[2] }}</span>
                    </div>
                    <small>
                        @if($due)<span>{{ __('Due :date', ['date' => $due->format('j M Y')]) }}</span>@endif
                        <span>{{ __('Paid :amt of :total', ['amt' => rptInr($t->paid_amount), 'total' => rptInr($t->total_amount)]) }}</span>
                        @if($phone)<span class="is-ph">+91 {{ $phone }}</span>@endif
                    </small>
                </div>
                <div class="rpt-amt">
                    @if($due_status === 'cleared')
                        <b class="is-ok">{{ rptInr($t->paid_amount) }}</b><small>{{ __('paid') }}</small>
                    @else
                        <b class="is-bad">{{ rptInr($pending) }}</b><small>{{ __('to collect') }}</small>
                    @endif
                </div>
                <div class="rpt-acts">
                    @if($phone)
                        <a href="tel:+91{{ $phone }}" class="lpg-round" title="{{ __('Call') }}" aria-label="{{ __('Call :name', ['name' => $name]) }}"><x-lb-icon name="phone" /></a>
                        @if($due_status !== 'cleared')
                            <a href="https://wa.me/91{{ $phone }}?text={{ rawurlencode(appendPayLink($msg, learnerPayLink($t->learner_id, 'due'), 'due')) }}" target="_blank" rel="noopener" class="lpg-round is-wa noLoader" title="{{ __('Send reminder on WhatsApp') }}" aria-label="{{ __('Remind :name on WhatsApp', ['name' => $name]) }}"><x-lb-icon name="message-circle" /></a>
                        @endif
                    @endif
                    @if($due_status !== 'cleared')
                        <a href="javascript:void(0)" class="lpg-round is-pri settlement-learner" data-id="{{ $t->learner_id }}" data-learnerDetail="{{ $t->learner_detail_id }}" title="{{ __('Collect payment') }}" aria-label="{{ __('Collect from :name', ['name' => $name]) }}"><x-lb-icon name="indian-rupee" /></a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
    <div class="lpg-empty" data-rpt-none hidden><span><x-lb-icon name="search" /></span><b>{{ __('No match') }}</b><p>{{ __('Nobody in this list matches your search.') }}</p></div>
@endif
