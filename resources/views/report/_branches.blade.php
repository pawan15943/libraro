@php
    $t = $tot;
    $isYear = $p['view'] === 'year';
    $prevWhen = $isYear ? $p['prevLabel'] : ($p['isOpen'] ? __('same days of :when', ['when' => $p['prevLabel']]) : $p['prevLabel']);
    $maxFlow = max(1, $rows->max('income'), $rows->max('out'));
    $maxTrend = max(1, $trend->max('income'), $trend->max('out'));
    $best = $rows->filter(fn ($r) => $r['income'] > 0 || $r['out'] > 0)->first();
    $topSeat = $rows->filter(fn ($r) => !is_null($r['per_seat']) && $r['income'] > 0)->sortByDesc('per_seat')->first();
    $hasMoney = $t['income'] > 0 || $t['out'] > 0;
    $tone = fn ($v) => $v < 0 ? 'is-bad' : 'is-ok';
    // nothing was recorded before the first month / year, so there is nothing to go back to
    $noPrev = $isYear ? (int) $p['prevKey'] < (int) substr($firstKey, 0, 4) : $p['prevKey'] < $firstKey;
@endphp

<div class="rpt-step bp-step">
    <button type="button" class="lpg-ibtn" @unless($noPrev) data-go="{{ $p['prevKey'] }}" data-label="{{ $p['prevLabel'] }}" @endunless aria-label="{{ $isYear ? __('Previous year') : __('Previous month') }}" @disabled($noPrev)><x-lb-icon name="chevron-left" /></button>
    <b>{{ $p['label'] }}@if($p['isOpen'])<small>{{ __('so far') }}</small>@endif</b>
    <button type="button" class="lpg-ibtn" @if($p['nextKey']) data-go="{{ $p['nextKey'] }}" @endif aria-label="{{ $isYear ? __('Next year') : __('Next month') }}" @disabled(!$p['nextKey'])><x-lb-icon name="chevron-right" /></button>
</div>

@if(!$branchCount)
    <div class="lpg-empty">
        <span class="lpg-ic"><x-lb-icon name="building" /></span>
        <b>{{ __('No branch to show') }}</b>
        <p>{{ __('You have not been given any branch yet. Ask the library owner to add you to one.') }}</p>
    </div>
@else
    {{-- ===== combined numbers ===== --}}
    <section class="bp-hero {{ $t['profit'] < 0 ? 'is-loss' : '' }}">
        <div class="bp-hero-main">
            <span class="bp-hero-k">{{ $t['profit'] < 0 ? __('Combined loss') : __('Combined profit') }}</span>
            <b class="bp-hero-v">{{ rptInr($t['profit']) }}</b>
            <div class="bp-hero-sub">
                @if(!is_null($t['margin']))
                    <span class="lpg-tag {{ $t['margin'] >= 0 ? 'is-ok' : 'is-bad' }}">{{ $t['margin'] < -100 ? __('Loss') : __(':pct% margin', ['pct' => $t['margin']]) }}</span>
                @endif
                <span>{{ trans_choice(':count branch|:count branches', $branchCount, ['count' => $branchCount]) }} · {{ $p['label'] }}</span>
                @if(!is_null($t['profit_change']))
                    <span class="{{ $t['profit_change'] >= 0 ? 'is-up' : 'is-down' }}"><x-lb-icon name="{{ $t['profit_change'] >= 0 ? 'trending-up' : 'trending-down' }}" />{{ __(':pct% vs :when', ['pct' => abs($t['profit_change']), 'when' => $prevWhen]) }}</span>
                @endif
            </div>
        </div>
        {{-- money in → out → left, as one equation --}}
        <div class="bp-eq" aria-label="{{ __('How the profit is worked out') }}">
            <div class="bp-eq-i is-in"><small>{{ __('Revenue') }}</small><b>{{ rptInr($t['income']) }}</b></div>
            <span class="bp-eq-op">−</span>
            <div class="bp-eq-i is-out"><small>{{ __('Expenses') }}</small><b>{{ rptInr($t['expense']) }}</b></div>
            <span class="bp-eq-op">−</span>
            <div class="bp-eq-i is-out"><small>{{ __('Refunds') }}</small><b>{{ rptInr($t['refunds']) }}</b></div>
            <span class="bp-eq-op">=</span>
            <div class="bp-eq-i is-net {{ $tone($t['profit']) }}"><small>{{ $t['profit'] < 0 ? __('Loss') : __('Profit') }}</small><b>{{ rptInr($t['profit']) }}</b></div>
        </div>
    </section>

    <div class="rpt-kpis bp-kpis">
        <div class="rpt-kpi">
            <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="armchair" /></span></div>
            <span>{{ __('Total seats') }}</span>
            <b>{{ number_format($t['seats']) }}</b>
            <small>{{ __(':num members in this period', ['num' => number_format($t['members'])]) }}</small>
        </div>
        <div class="rpt-kpi is-ok">
            <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="trending-up" /></span>
                @if(!is_null($t['change']))<span class="lpg-tag {{ $t['change'] >= 0 ? 'is-ok' : 'is-bad' }}"><x-lb-icon name="{{ $t['change'] >= 0 ? 'trending-up' : 'trending-down' }}" />{{ abs($t['change']) }}%</span>@endif
            </div>
            <span>{{ __('Total revenue') }}</span>
            <b>{{ rptInr($t['income']) }}</b>
            <small>{{ trans_choice(':count receipt|:count receipts', $t['receipts'], ['count' => number_format($t['receipts'])]) }}</small>
        </div>
        <div class="rpt-kpi is-warn">
            <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="receipt" /></span></div>
            <span>{{ __('Total expenses') }}</span>
            <b>{{ rptInr($t['out']) }}</b>
            <small>{{ __('refunds :amount', ['amount' => rptInr($t['refunds'])]) }}</small>
        </div>
        <div class="rpt-kpi is-violet">
            <div class="rpt-kpi-top"><span class="rpt-kpi-ic"><x-lb-icon name="indian-rupee" /></span></div>
            <span>{{ __('Revenue per seat') }}</span>
            <b>{{ is_null($t['per_seat']) ? '—' : rptInr($t['per_seat']) }}</b>
            <small>{{ $topSeat ? __('best: :name', ['name' => $topSeat['name']]) : __('add seats to see this') }}</small>
        </div>
    </div>

    @if($hasMoney && $branchCount > 1 && $best)
        <p class="rpt-insight {{ $t['losing'] ? 'is-warn' : 'is-ok' }}">
            <x-lb-icon name="sparkles" />
            <span>
                {!! __(':name earned the most profit (:amount).', ['name' => '<b>' . e($best['name']) . '</b>', 'amount' => e(rptInr($best['profit']))]) !!}
                @if($t['losing'])
                    {!! trans_choice('<b>:count branch</b> is running at a loss — check its expenses below.|<b>:count branches</b> are running at a loss — check their expenses below.', $t['losing'], ['count' => $t['losing']]) !!}
                @else
                    {{ __('Every branch is in profit.') }}
                @endif
            </span>
        </p>
    @elseif(!$hasMoney)
        <p class="rpt-insight"><x-lb-icon name="info" /><span>{{ __('No money was recorded in any branch in this period.') }}</span></p>
    @endif

    {{-- ===== branch by branch ===== --}}
    <div class="rpt-sec">{{ __('Branch by branch') }} <span class="lpg-n">{{ $branchCount }}</span></div>
    <div class="bp-grid">
        @foreach($rows as $i => $r)
            @php
                $spent = $r['income'] > 0 ? min(100, round($r['out'] / $r['income'] * 100)) : ($r['out'] > 0 ? 100 : 0);
                $loss = $r['profit'] < 0;
            @endphp
            <article class="bp-card {{ $loss ? 'is-loss' : '' }} {{ $r['income'] > 0 || $r['out'] > 0 ? '' : 'is-idle' }}">
                <header class="bp-card-h">
                    <span class="bp-rank">{{ $i + 1 }}</span>
                    <div class="bp-card-t">
                        <h3>{{ $r['name'] }}</h3>
                        <small>
                            <span><x-lb-icon name="armchair" />{{ trans_choice(':count seat|:count seats', $r['seats'], ['count' => $r['seats']]) }}</span>
                            <span><x-lb-icon name="users" />{{ trans_choice(':count member|:count members', $r['members'], ['count' => $r['members']]) }}</span>
                        </small>
                    </div>
                    @if($r['income'] > 0 || $r['out'] > 0)
                        <span class="bp-pill {{ $loss ? 'is-bad' : 'is-ok' }}">{{ $loss ? __('Loss') : __('Profit') }}</span>
                    @endif
                </header>

                <div class="bp-net {{ $tone($r['profit']) }}">
                    <b>{{ rptInr($r['profit']) }}</b>
                    @if(!is_null($r['margin']))<small>{{ $r['margin'] < -100 ? __('loss') : __(':pct% margin', ['pct' => $r['margin']]) }}</small>@endif
                </div>

                <dl class="bp-flow">
                    <div><dt><i class="c-in"></i>{{ __('Revenue') }}</dt><dd>{{ rptInr($r['income']) }}</dd></div>
                    <div><dt><i class="c-out"></i>{{ __('Expenses') }}</dt><dd>{{ rptInr($r['expense']) }}</dd></div>
                    <div><dt><i class="c-ref"></i>{{ __('Refunds') }}</dt><dd>{{ rptInr($r['refunds']) }}</dd></div>
                </dl>

                <div class="bp-spent">
                    <div class="rpt-meter {{ $spent >= 100 ? 'is-bad' : ($spent >= 70 ? 'is-warn' : 'is-ok') }}"><i style="width: {{ $spent }}%"></i></div>
                    <small>{{ $r['income'] > 0 ? __(':pct% of revenue went out', ['pct' => $spent]) : ($r['out'] > 0 ? __('Spent with no revenue yet') : __('No money recorded')) }}</small>
                </div>

                <div class="bp-card-f">
                    <div><small>{{ __('Per seat') }}</small><b>{{ is_null($r['per_seat']) ? '—' : rptInr($r['per_seat']) }}</b></div>
                    <div><small>{{ __('Revenue share') }}</small><b>{{ rtrim(rtrim(number_format($r['share'], 1), '0'), '.') }}%</b></div>
                    <div><small>{{ __('vs :when', ['when' => $prevWhen]) }}</small>
                        @if(is_null($r['change']))<b class="is-mut">—</b>
                        @else<b class="{{ $r['change'] >= 0 ? 'is-up' : 'is-down' }}"><x-lb-icon name="{{ $r['change'] >= 0 ? 'trending-up' : 'trending-down' }}" />{{ abs($r['change']) }}%</b>@endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- ===== charts ===== --}}
    <div class="bp-charts">
        <section class="rpt-chart">
            <div class="rpt-chart-h">
                <div>
                    <h2>{{ __('Revenue vs expenses') }}</h2>
                    <p>{{ __('Each branch, side by side.') }}</p>
                </div>
                <div class="rpt-legend"><span><i class="c-in"></i>{{ __('Revenue') }}</span><span><i class="c-out"></i>{{ __('Expenses + refunds') }}</span></div>
            </div>
            <div class="bp-bars">
                @foreach($rows as $r)
                    <div class="bp-bar" title="{{ $r['name'] }} · {{ __('Revenue') }} {{ rptInr($r['income']) }} · {{ __('Expenses + refunds') }} {{ rptInr($r['out']) }}">
                        <span class="bp-bar-n">{{ $r['name'] }}</span>
                        <div class="bp-bar-t">
                            <i class="c-in" style="width: {{ round($r['income'] / $maxFlow * 100, 1) }}%"></i>
                            <i class="c-out" style="width: {{ round($r['out'] / $maxFlow * 100, 1) }}%"></i>
                        </div>
                        <span class="bp-bar-v"><b>{{ rptShort($r['income']) }}</b><small>{{ rptShort($r['out']) }}</small></span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rpt-chart">
            <div class="rpt-chart-h">
                <div>
                    <h2>{{ $isYear ? __('Month by month in :year', ['year' => $p['label']]) : __('Last 6 months') }}</h2>
                    <p>{{ __('All branches together. Tap a month to open it.') }}</p>
                </div>
                <div class="rpt-legend"><span><i class="c-in"></i>{{ __('In') }}</span><span><i class="c-out"></i>{{ __('Out') }}</span></div>
            </div>
            <div class="rpt-cols bp-cols">
                @foreach($trend as $m)
                    <button type="button" class="rpt-col {{ !$isYear && $m['key'] === $p['key'] ? 'is-now' : '' }}" data-go="{{ $m['key'] }}" data-label="{{ $m['date']->translatedFormat('F Y') }}"
                        title="{{ $m['date']->translatedFormat('M Y') }} · {{ __('In') }} {{ rptInr($m['income']) }} · {{ __('Out') }} {{ rptInr($m['out']) }} · {{ $m['profit'] < 0 ? __('Loss') : __('Profit') }} {{ rptInr($m['profit']) }}">
                        <i class="c-in" style="height: {{ round($m['income'] / $maxTrend * 100, 1) }}%"></i>
                        <i class="c-out" style="height: {{ round($m['out'] / $maxTrend * 100, 1) }}%"></i>
                        <small>{{ $m['date']->translatedFormat('M') }}</small>
                    </button>
                @endforeach
            </div>
        </section>
    </div>

    {{-- ===== where the money went ===== --}}
    <div class="rpt-sec">{{ __('Where the money went') }}
        @if($heads['total'] > 0)<span class="rpt-sec-r"><span class="lpg-n">{{ rptInr($heads['total']) }}</span></span>@endif
    </div>
    @if($heads['total'] > 0)
        <div class="rpt-list bp-heads">
            @foreach($heads['top'] as $h)
                <div class="bp-head">
                    <span class="rpt-flow is-exp"><x-lb-icon name="receipt" /></span>
                    <div class="bp-head-t">
                        <div><b>{{ __($h['head']) }}</b><em>{{ rptInr($h['amount']) }}</em></div>
                        <div class="rpt-meter is-warn"><i style="width: {{ $h['pct'] }}%"></i></div>
                        <small>{{ trans_choice(':count entry|:count entries', $h['count'], ['count' => $h['count']]) }} · {{ trans_choice(':count branch|:count branches', $h['branches'], ['count' => $h['branches']]) }} · {{ __(':pct% of expenses', ['pct' => rtrim(rtrim(number_format($h['pct'], 1), '0'), '.')]) }}</small>
                    </div>
                </div>
            @endforeach
            @if($heads['rest_count'])
                <div class="bp-head is-rest">
                    <span class="rpt-flow is-exp"><x-lb-icon name="layers" /></span>
                    <div class="bp-head-t"><div><b>{{ trans_choice(':count other head|:count other heads', $heads['rest_count'], ['count' => $heads['rest_count']]) }}</b><em>{{ rptInr($heads['rest']) }}</em></div></div>
                </div>
            @endif
        </div>
    @else
        <div class="lpg-empty bp-empty">
            <span class="lpg-ic"><x-lb-icon name="receipt" /></span>
            <b>{{ __('No expenses in this period') }}</b>
            <p>{{ __('Record rent, electricity, salaries and other bills to see the real profit.') }}</p>
            <a href="{{ route('add.expense.list') }}" class="lp-btn lp-btn--ghost"><x-lb-icon name="plus" />{{ __('Add expense') }}</a>
        </div>
    @endif

    {{-- ===== table ===== --}}
    <div class="rpt-sec">{{ __('Summary table') }}</div>
    <div class="rpt-tbl-wrap">
        <table class="rpt-tbl">
            <thead>
                <tr><th>{{ __('Branch') }}</th><th>{{ __('Seats') }}</th><th>{{ __('Revenue') }}</th><th>{{ __('Expenses') }}</th><th>{{ __('Refunds') }}</th><th>{{ __('Profit / loss') }}</th><th>{{ __('Margin') }}</th><th>{{ __('Per seat') }}</th></tr>
            </thead>
            <tbody>
                @foreach($rows as $r)
                    <tr data-csv="{{ json_encode(['Period' => $p['key'], 'Branch' => $r['name'], 'Seats' => $r['seats'], 'Members' => $r['members'], 'Revenue' => $r['income'], 'Expenses' => $r['expense'], 'Refunds' => $r['refunds'], 'Profit' => $r['profit'], 'Margin %' => $r['margin'], 'Revenue per seat' => is_null($r['per_seat']) ? '' : round($r['per_seat'], 2)]) }}">
                        <td>{{ $r['name'] }}</td>
                        <td>{{ $r['seats'] }}</td>
                        <td class="{{ $r['income'] ? 'is-ok' : 'is-mut' }}">{{ rptInr($r['income']) }}</td>
                        <td class="{{ $r['expense'] ? '' : 'is-mut' }}">{{ rptInr($r['expense']) }}</td>
                        <td class="{{ $r['refunds'] ? '' : 'is-mut' }}">{{ rptInr($r['refunds']) }}</td>
                        <td class="{{ $r['profit'] < 0 ? 'is-bad' : '' }}"><b>{{ rptInr($r['profit']) }}</b></td>
                        <td class="is-mut">{{ is_null($r['margin']) ? '—' : ($r['margin'] < -100 ? __('loss') : $r['margin'] . '%') }}</td>
                        <td>{{ is_null($r['per_seat']) ? '—' : rptInr($r['per_seat']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>{{ __('Total') }}</td>
                    <td>{{ $t['seats'] }}</td>
                    <td class="is-ok">{{ rptInr($t['income']) }}</td>
                    <td>{{ rptInr($t['expense']) }}</td>
                    <td>{{ rptInr($t['refunds']) }}</td>
                    <td class="{{ $t['profit'] < 0 ? 'is-bad' : '' }}">{{ rptInr($t['profit']) }}</td>
                    <td>{{ is_null($t['margin']) ? '—' : ($t['margin'] < -100 ? __('loss') : $t['margin'] . '%') }}</td>
                    <td>{{ is_null($t['per_seat']) ? '—' : rptInr($t['per_seat']) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
@endif
