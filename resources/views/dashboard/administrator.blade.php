@extends('layouts.admin')

@section('title', 'Admin Executive Dashboard')
@section('ax_hide_head', '1')

@section('content')
@php
    use App\Services\AdminDashboardService as Dash;
    use Illuminate\Support\Str;

    $axAdmin = Auth::guard('web')->user();
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $firstName = Str::of($axAdmin->name ?? 'Admin')->explode(' ')->first();

    $can = fn (string $perm) => Gate::allows('has-permission', [$perm]);
    $link = fn (string $route, array $params = []) => Route::has($route) ? route($route, $params) : null;
    $inr = fn ($v) => '₹' . number_format((float) $v, fmod((float) $v, 1) ? 2 : 0);

    $canLibraries = $can('manage-libraries');
    $canLeads = $can('crm-view-leads');
    $canMoney = $can('view-financials'); // without it no amount is written into the page

    $dSignups = Dash::delta($kpi['signups'], $kpi['signups_prev']);
    $dRevenue = Dash::delta($kpi['revenue'], $kpi['revenue_prev']);
    $dPaying = Dash::delta($kpi['new_paying'], $kpi['new_paying_prev']);
    $prevHint = 'vs previous ' . ($period['days'] == 1 ? 'day' : $period['days'] . ' days');
    $paidConv = $kpi['total'] ? round($kpi['ever_paid'] / $kpi['total'] * 100) : 0;

    // fixed order, checked for colour-blind readers; a plan keeps its colour
    // light and dark sets, each checked for colour-blind safety on its own card colour
    $planDark = ['#6478ee', '#2aa3b2', '#d9780f', '#9468ec', '#1fa653', '#3b8cf0', '#e0558a', '#bd8400'];
    $planColors = ['#7183e2', '#45bfc9', '#e8963f', '#a67fe6', '#55ba76', '#5a9fea', '#e5799f', '#c49f2e'];
    $planTotal = max(1, collect($subPlans)->sum('total'));
    $ck = $crm['kpis'] ?? null;
    $planShort = fn ($name) => $name ? trim(preg_replace('/\s+plan$/i', '', $name)) : 'No plan';
    $avTones = ['navy', 'teal'];
    $avTone = fn ($id) => 'is-' . $avTones[(int) $id % count($avTones)];
@endphp

<div class="ax-dash" data-ax-reveal>

    {{-- 1 · Greeting + period --}}
    <section class="ax-hello">
        <div class="ax-hello__text">
            <p class="ax-caption" style="color:var(--ax-teal-700)">{{ now()->format('l, d F Y') }}</p>
            <h1 class="ax-display">{{ $greeting }}, {{ $firstName }} <span class="ax-wave" aria-hidden="true">👋</span></h1>
            <p class="ax-body ax-muted">Sign-ups, payments and calling for <b class="ax-ink">{{ $period['label'] }}</b>.</p>
        </div>
        <div class="ax-hello__actions">
            @if($canLibraries && Route::has('library.create'))
                @can('has-permission', 'add-libraries')<x-admin.button variant="primary" icon="plus" :href="route('library.create')">Add library</x-admin.button>@endcan
            @endif
        </div>
        <div class="ax-hello__period"><nav class="ax-period" aria-label="Period">
            @foreach(Dash::PERIODS as $key => $name)
                @continue($key === 'custom')
                <a href="{{ route('home', ['period' => $key]) }}" class="ax-period__opt {{ $period['key'] === $key ? 'is-on' : '' }}" @if($period['key'] === $key) aria-current="true" @endif>{{ $name }}</a>
            @endforeach
            <details class="ax-period__custom" @if($period['key'] === 'custom') open @endif>
                <summary class="ax-period__opt {{ $period['key'] === 'custom' ? 'is-on' : '' }}"><x-admin.icon name="calendar" /> Custom</summary>
                <form method="GET" action="{{ route('home') }}" class="ax-period__form">
                    <input type="hidden" name="period" value="custom">
                    <label><span>From</span><input type="date" name="from" class="ax-input" required max="{{ now()->toDateString() }}" value="{{ $period['key'] === 'custom' ? $period['from']->toDateString() : now()->startOfMonth()->toDateString() }}"></label>
                    <label><span>To</span><input type="date" name="to" class="ax-input" required max="{{ now()->toDateString() }}" value="{{ $period['key'] === 'custom' ? $period['to']->toDateString() : now()->toDateString() }}"></label>
                    <x-admin.button type="submit" size="sm" icon="check">Apply</x-admin.button>
                </form>
            </details>
        </nav></div>
    </section>

    {{-- 2 · Needs attention --}}
    @php
        $attn = array_filter([
            $kpi['due'] ? ['teal', 'calendar-clock', $kpi['due'], Str::plural('renewal', $kpi['due']) . ' due soon', 'Call before the plan ends', '#dash-renewals'] : null,
            ($ck && $ck['overdue'] && $canLeads && $can('crm-view-follow-ups')) ? ['red', 'bell-ring', $ck['overdue'], 'overdue ' . Str::plural('follow-up', $ck['overdue']), 'Promised calls not made yet', $link('crm.reminders.index', ['tab' => 'overdue'])] : null,
            $kpi['expired'] ? ['amber', 'repeat', $kpi['expired'], 'did not renew', 'Easiest to win back', '#dash-winback'] : null,
        ]);
    @endphp
    @if(count($attn))
        <div class="ax-attn">
            @foreach($attn as [$tone, $icon, $num, $title, $text, $href])
                <a class="ax-act ax-act--{{ $tone }}" @if($href) href="{{ $href }}" @endif>
                    <span class="ax-ico"><x-admin.icon :name="$icon" /></span>
                    <b class="ax-act__num ax-num">{{ number_format($num) }}</b>
                    <span class="ax-act__text"><b>{{ $title }}</b><small>{{ $text }}</small></span>
                    <span class="ax-act__go"><x-admin.icon name="arrow-right" /></span>
                </a>
            @endforeach
        </div>
    @endif

    {{-- 3 · Period KPIs --}}
    @php
        $kpis = [
            ['navy', '#93a1ea', 'New sign-ups', 'user-plus', $kpi['signups'], '', $dSignups, $dSignups ? $prevHint : 'in this period', $trend['signups']],
            ['teal', '#7fcbd3', 'Revenue collected', 'indian-rupee', $kpi['revenue'], '₹', $dRevenue, $dRevenue ? $prevHint : $kpi['payments'] . ' ' . Str::plural('payment', $kpi['payments']), $trend['revenue']],
            ['navy', '#93a1ea', 'New paying libraries', 'badge-check', $kpi['new_paying'], '', $dPaying, $dPaying ? $prevHint : 'first payment', $trend['paying']],
            ['teal', '#7fcbd3', 'Renewals collected', 'repeat', $kpi['renewals'], '', null, 'from returning libraries', $trend['renewals']],
        ];
        if (! $canMoney) {
            unset($kpis[1]);
        }
    @endphp
    <div class="ax-kpis {{ $canMoney ? '' : 'ax-kpis--3' }}">
        @foreach($kpis as [$tone, $color, $label, $icon, $value, $prefix, $delta, $hint, $points])
            <div class="ax-card ax-kpi ax-kpi--{{ $tone }}">
                <div class="ax-kpi__top">
                    <span class="ax-ico"><x-admin.icon :name="$icon" /></span>
                    <span class="ax-kpi__label">{{ $label }}</span>
                </div>
                <div class="ax-kpi__row">
                    <b class="ax-kpi__val" data-ax-count="{{ (float) $value }}" data-decimals="0" data-prefix="{{ $prefix }}">{{ $prefix . number_format($value) }}</b>
                    @if($delta)<span class="ax-delta ax-delta--{{ $delta['trend'] }}"><x-admin.icon :name="$delta['trend'] === 'down' ? 'arrow-down-right' : ($delta['trend'] === 'flat' ? 'arrow-right' : 'arrow-up-right')" />{{ $delta['text'] }}</span>@endif
                </div>
                <p class="ax-kpi__hint">{{ $hint }}</p>
                <x-admin.sparkline :points="$points" :color="$color" class="ax-kpi__spark" />
            </div>
        @endforeach
    </div>

    {{-- Right now (not tied to the period) --}}
    <x-admin.card :flush="true">
        <div class="ax-strip ax-strip--now" style="--cols:{{ $canMoney ? 5 : 4 }}">
            <div class="ax-strip__item">
                <span class="ax-tile ax-tile--sm ax-tone-green"><x-admin.icon name="circle-check" /></span>
                <div><p class="ax-caption">Active now</p><p class="ax-strip__val ax-num">{{ number_format($kpi['active']) }}</p></div>
            </div>
            <div class="ax-strip__item">
                <span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="calendar-clock" /></span>
                <div><p class="ax-caption">Due in {{ Dash::RENEWAL_DAYS }} days</p><p class="ax-strip__val ax-num">{{ number_format($kpi['due']) }}</p></div>
            </div>
            <div class="ax-strip__item">
                <span class="ax-tile ax-tile--sm ax-tone-red"><x-admin.icon name="hourglass" /></span>
                <div><p class="ax-caption">Not renewed</p><p class="ax-strip__val ax-num">{{ number_format($kpi['expired']) }}</p></div>
            </div>
            <div class="ax-strip__item">
                <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="gauge" /></span>
                <div>
                    <p class="ax-caption">Sign-up → paid</p>
                    <div class="ax-row" style="flex-wrap:nowrap;gap:12px"><p class="ax-strip__val ax-num">{{ $paidConv }}%</p><x-admin.progress :value="$paidConv" thin style="width:56px" /></div>
                </div>
            </div>
            @if($canMoney)
                <div class="ax-strip__item">
                    <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="wallet" /></span>
                    <div><p class="ax-caption">All-time revenue</p><p class="ax-strip__val ax-num">{{ $inr($kpi['lifetime_revenue']) }}</p></div>
                </div>
            @endif
        </div>
    </x-admin.card>

    {{-- 4 · Registration funnel + calling summary --}}
    <div class="{{ $crm ? 'ax-split' : '' }}">
        <x-admin.card title="Registration funnel" subtitle="Where every library stands today · {{ number_format($kpi['total']) }} sign-ups" icon="target" icon-tone="navy">
            <ol class="ax-funnel">
                @foreach($funnel as $i => $step)
                    <li class="ax-funnel__row is-s{{ $i + 1 }}">
                        <span class="ax-tile ax-tile--sm ax-funnel__ico"><x-admin.icon :name="$step['icon']" /></span>
                        <div class="ax-funnel__label"><b>{{ $step['label'] }}</b><small>{{ $step['hint'] }}</small></div>
                        <div class="ax-funnel__bar" aria-hidden="true"><span style="width:{{ max(2, $step['pct']) }}%"></span></div>
                        <div class="ax-funnel__num"><b class="ax-num">{{ number_format($step['count']) }}</b><small>{{ $step['pct'] }}%</small></div>
                        <div class="ax-funnel__drop">@if($step['drop'])<x-admin.badge tone="red" icon="arrow-down-right">{{ number_format($step['drop']) }}</x-admin.badge>
@endif</div>
                    </li>
                @endforeach
            </ol>
            <p class="ax-funnel__note"><x-admin.icon name="info" /> % is out of all sign-ups. Red shows how many stopped at the step above. Paid and Active come from payments.</p>
        </x-admin.card>

        @if($crm)
            <x-admin.card title="Calling summary" :subtitle="$period['label']" icon="headset" icon-tone="teal">
                <x-slot:actions>
                    @if(Route::has('crm.dashboard'))<x-admin.button variant="link" size="sm" icon-right="arrow-right" :href="route('crm.dashboard')">Open CRM</x-admin.button>
@endif
                </x-slot:actions>
                <div class="ax-crm">
                    <div class="ax-crm__kpis">
                        <div class="is-indigo"><span class="ax-caption">Calls</span><b class="ax-num">{{ number_format($ck['calls']) }}</b></div>
                        <div class="is-teal"><span class="ax-caption">Connected</span><b class="ax-num">{{ $ck['connect_rate'] }}%</b></div>
                        <div class="is-indigo"><span class="ax-caption">Talk time</span><b class="ax-num">{{ number_format($ck['talk_minutes']) }}<small>min</small></b></div>
                        <div class="is-teal"><span class="ax-caption">Enrolled</span><b class="ax-num">{{ number_format($ck['enrolled']) }}</b></div>
                    </div>
                    <p class="ax-crm__sub">{{ number_format($ck['new']) }} new {{ Str::plural('lead', $ck['new']) }} · {{ number_format($ck['open']) }} open</p>

                    <p class="ax-caption ax-crm__h">Today’s work</p>
                    @php
                        $todo = [
                            ['Due today', 'bell', $ck['due_today'], $can('crm-view-follow-ups') ? $link('crm.reminders.index', ['tab' => 'today']) : null, 'amber'],
                            ['Overdue', 'clock', $ck['overdue'], $can('crm-view-follow-ups') ? $link('crm.reminders.index', ['tab' => 'overdue']) : null, 'red'],
                            ['Not called', 'circle-dot', $ck['never_called'], $link('crm.queue', ['tab' => 'new']), 'navy'],
                            ['Silent 7+ days', 'hourglass', $ck['stale'], $can('crm-view-lead-list') ? $link('crm.leads.index', ['follow' => 'stale']) : null, 'navy'],
                        ];
                    @endphp
                    <ul class="ax-todo">
                        @foreach($todo as [$tName, $tIcon, $tCount, $tHref, $tTone])
                            <li>
                                @if($canLeads && $tHref)<a href="{{ $tHref }}">@else<div>@endif
                                    <x-admin.icon :name="$tIcon" /><span>{{ $tName }}</span>
                                    <x-admin.badge :tone="$tCount ? $tTone : 'neutral'">{{ number_format($tCount) }}</x-admin.badge>
                                @if($canLeads && $tHref)</a>@else</div>@endif
                            </li>
                        @endforeach
                    </ul>

                    <p class="ax-caption ax-crm__h">Top callers this week</p>
                    @if(count($crm['top']))
                        <ol class="ax-callers">
                            @foreach($crm['top'] as $r => $row)
                                <li>
                                    <span class="ax-callers__rank {{ $r === 0 ? 'is-first' : '' }}">{{ $r + 1 }}</span>
                                    <x-admin.avatar :name="$row['user']->name" tone="soft" />
                                    <span class="ax-callers__name">{{ $row['user']->name }}</span>
                                    <span class="ax-callers__stats"><b>{{ $row['calls'] }}</b> calls · <b>{{ $row['connect_rate'] }}%</b> conn. · <b>{{ $row['enrolled'] }}</b> won</span>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <div class="ax-crm__empty">
                            <span class="ax-ico"><x-admin.icon name="phone-call" /></span>
                            <p><b>No calls yet this week</b>The top 3 callers show up here.</p>
                            @if($canLeads && $link('crm.queue'))<x-admin.button size="sm" icon="phone" :href="$link('crm.queue')">Start calling</x-admin.button>@endif
                        </div>
                    @endif
                </div>
            </x-admin.card>
        @endif
    </div>

    {{-- 5 · Trend + plans --}}
    <div class="ax-split">
        <x-admin.card :title="$canMoney ? 'Sign-ups & revenue' : 'Sign-ups'" subtitle="Last 12 months" icon="chart-line" icon-tone="navy">
            <div class="ax-trend" @unless($canMoney) style="grid-template-rows:1fr" @endunless>
                @if($canMoney)<section>
                    <p class="ax-trend__head"><i style="background:var(--bar-teal)"></i>Revenue <b class="ax-num">{{ $inr(array_sum($trend['revenue'])) }}</b></p>
                    <div class="ax-trend__plot"><canvas id="axRevChart" role="img" aria-label="Revenue per month, last 12 months: {{ collect($trend['labels'])->map(fn ($l, $i) => $l . ' ' . $inr($trend['revenue'][$i]))->implode(', ') }}"></canvas></div>
                </section>
                @endif
                <section>
                    <p class="ax-trend__head"><i style="background:var(--bar-navy)"></i>Sign-ups <b class="ax-num">{{ number_format(array_sum($trend['signups'])) }}</b></p>
                    <div class="ax-trend__plot"><canvas id="axSignChart" role="img" aria-label="Sign-ups per month, last 12 months: {{ collect($trend['labels'])->map(fn ($l, $i) => $l . ' ' . $trend['signups'][$i])->implode(', ') }}"></canvas></div>
                </section>
            </div>
        </x-admin.card>

        <x-admin.card title="Plans" :subtitle="$canMoney ? 'Libraries and revenue per plan' : 'Libraries per plan'" icon="layers" icon-tone="teal">
            @if(Route::has('admin.subscriptions') && $can('view-subscriptions'))
                <x-slot:actions><x-admin.button variant="link" size="sm" icon-right="arrow-right" :href="route('admin.subscriptions')">Manage</x-admin.button></x-slot:actions>
            @endif
            @if(count($subPlans))
                <div class="ax-donut">
                    <canvas id="axPlanChart" role="img" aria-label="Libraries per plan: {{ collect($subPlans)->map(fn ($p) => $p['name'] . ' ' . $p['total'])->implode(', ') }}"></canvas>
                    <p><b class="ax-num">{{ number_format(collect($subPlans)->sum('total')) }}</b>libraries</p>
                </div>
                <ul class="ax-plist">
                    @foreach($subPlans as $i => $pl)
                        <li style="--pl:{{ $planColors[$i % count($planColors)] }};--pd:{{ $planDark[$i % count($planDark)] }}">
                            <div class="ax-plist__head">
                                <i class="ax-legend__dot" style="background:var(--pc)"></i>
                                <b>{{ $pl['name'] }}</b>
                                <span class="ax-plist__share">{{ round($pl['total'] / $planTotal * 100) }}%</span>
                                @if($canMoney)<span class="ax-plist__rev ax-num">{{ $inr($pl['revenue']) }}</span>@endif
                            </div>
                            <div class="ax-plist__facts">
                                <span><b>{{ $pl['total'] }}</b> on plan</span>
                                <span><b>{{ $pl['paid'] }}</b> paid</span>
                                <span><b style="color:var(--ax-green)">{{ $pl['active'] }}</b> active now</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-admin.empty icon="layers" title="No plans yet" text="Create a subscription plan to see the split here." />
            @endif
        </x-admin.card>
    </div>

    {{-- 6 · Who to act on --}}
    <div class="ax-grid ax-grid-3 ax-dash__lists">
        <x-admin.card id="dash-renewals" title="Renewals due" subtitle="Plans ending in the next {{ Dash::RENEWAL_DAYS }} days" icon="calendar-clock" icon-tone="amber" :flush="true">
            @if(count($renewals) || count($renewalsLater))
                <ul class="ax-list">
                    @if(! count($renewals))<li class="ax-list__sub">Nothing ends in the next {{ Dash::RENEWAL_DAYS }} days</li>@endif
                    @foreach($renewals->concat($renewalsLater) as $n => $lib)
                        @if($n === count($renewals))<li class="ax-list__sub">Ending later</li>@endif
                        @php $left = today()->diffInDays(\Carbon\Carbon::parse($lib->last_end), false); @endphp
                        <li class="ax-list__item">
                            <x-admin.avatar :name="$lib->library_name" class="{{ $avTone($lib->id) }}" />
                            <div class="ax-list__main">
                                <p class="ax-list__title ax-lib" title="{{ $lib->library_name }}">{{ $lib->library_name }}</p>
                                <div class="ax-list__meta">@if($lib->library_mobile)@if(\App\Support\LibraryContact::seesMobile())<a href="tel:+91{{ $lib->library_mobile }}">{{ $lib->library_mobile }}</a>@else<span>{{ \App\Support\LibraryContact::mobile($lib->library_mobile) }}</span>@endif<span aria-hidden="true">·</span>@endif<span>{{ $planShort($lib->plan) }}</span></div>
                            </div>
                            <div class="ax-list__end">
                                <x-admin.badge :tone="$left <= 3 ? 'red' : ($left <= Dash::RENEWAL_DAYS ? 'amber' : 'green')">{{ $left <= 0 ? 'Today' : $left . 'd left' }}</x-admin.badge>
                                @if($canLibraries && $left <= Dash::RENEWAL_DAYS)@can('has-permission', 'send-library-reminders')<x-admin.button variant="ghost" size="sm" icon="bell-ring" data-ax-remind="{{ $lib->id }}" title="Send renewal reminder" aria-label="Send renewal reminder to {{ $lib->library_name }}" />@endcan @endif
                                @if($canLibraries)<x-admin.button variant="ghost" size="sm" icon="eye" :href="route('library.show', $lib->id)" aria-label="View {{ $lib->library_name }}" />
@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if($kpi['due'] > count($renewals))<p class="ax-dash__more">+ {{ $kpi['due'] - count($renewals) }} more</p>@endif
            @else
                <x-admin.empty icon="calendar-clock" title="No renewals due" text="No plan ends in the next {{ Dash::RENEWAL_DAYS }} days." />
            @endif
        </x-admin.card>

        <x-admin.card id="dash-winback" title="Win back" subtitle="Paid before, did not renew" icon="repeat" icon-tone="red" :flush="true">
            @if(count($winBack))
                <ul class="ax-list">
                    @foreach($winBack as $lib)
                        @php $ago = \Carbon\Carbon::parse($lib->last_end)->diffInDays(today()); @endphp
                        <li class="ax-list__item">
                            <x-admin.avatar :name="$lib->library_name" class="{{ $avTone($lib->id) }}" />
                            <div class="ax-list__main">
                                <p class="ax-list__title ax-lib" title="{{ $lib->library_name }}">{{ $lib->library_name }}</p>
                                <div class="ax-list__meta">@if($lib->library_mobile)@if(\App\Support\LibraryContact::seesMobile())<a href="tel:+91{{ $lib->library_mobile }}">{{ $lib->library_mobile }}</a>@else<span>{{ \App\Support\LibraryContact::mobile($lib->library_mobile) }}</span>@endif<span aria-hidden="true">·</span>@endif<span>{{ $planShort($lib->plan) }}</span></div>
                            </div>
                            <div class="ax-list__end">
                                <x-admin.badge tone="neutral">{{ $ago }}d ago</x-admin.badge>
                                @if($canLibraries)@can('has-permission', 'send-library-reminders')<x-admin.button variant="ghost" size="sm" icon="bell-ring" data-ax-remind="{{ $lib->id }}" title="Send renewal reminder" aria-label="Send renewal reminder to {{ $lib->library_name }}" />@endcan @endif
                                @if($canLibraries)<x-admin.button variant="ghost" size="sm" icon="eye" :href="route('library.show', $lib->id)" aria-label="View {{ $lib->library_name }}" />
@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if($kpi['expired'] > count($winBack))<p class="ax-dash__more">+ {{ number_format($kpi['expired'] - count($winBack)) }} more</p>@endif
            @else
                <x-admin.empty icon="repeat" title="Nobody to win back" text="Every library that paid is still on a running plan." />
            @endif
        </x-admin.card>

        <x-admin.card title="Recent sign-ups" subtitle="Newest and their stage" icon="user-plus" icon-tone="navy" :flush="true">
            @if($canLibraries && Route::has('library'))
                <x-slot:actions><x-admin.button variant="link" size="sm" icon-right="arrow-right" :href="route('library')">All</x-admin.button></x-slot:actions>
            @endif
            @if(count($recent))
                <ul class="ax-list">
                    @foreach($recent as $lib)
                        <li class="ax-list__item">
                            <x-admin.avatar :name="$lib->library_name" class="{{ $avTone($lib->id) }}" />
                            <div class="ax-list__main">
                                <p class="ax-list__title ax-lib" title="{{ $lib->library_name }}">{{ $lib->library_name }}</p>
                                <div class="ax-list__meta"><span>{{ $planShort($lib->plan) }}</span>@if($lib->created_at)<span aria-hidden="true">·</span><span>{{ \Carbon\Carbon::parse($lib->created_at)->diffForHumans(['short' => true]) }}</span>@endif</div>
                            </div>
                            <div class="ax-list__end">
                                <x-admin.badge :tone="$lib->stage[1]" dot>{{ $lib->stage[0] }}</x-admin.badge>
                                @if($canLibraries)<x-admin.button variant="ghost" size="sm" icon="eye" :href="route('library.show', $lib->id)" aria-label="View {{ $lib->library_name }}" />
@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-admin.empty icon="building-2" title="No sign-ups yet" text="New libraries show up here as soon as they sign up." />
            @endif
        </x-admin.card>
    </div>
</div>

@includeWhen($can('send-library-reminders'), 'administrator.libraries.partials.remind-drawer')
@push('scripts')
<script>
(function () {
    if (!window.Chart) return;
    var $ = function (id) { return document.getElementById(id); };
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 12;
    var inr = function (v) { return '₹' + Number(v).toLocaleString('en-IN'); };
    var fade = function (from, to) { // vertical gradient that follows the plot size
        return function (c) {
            var a = c.chart.chartArea; if (!a) return from;
            var g = c.chart.ctx.createLinearGradient(0, a.top, 0, a.bottom); g.addColorStop(0, from); g.addColorStop(1, to); return g;
        };
    };
    var anim = reduce ? false : { duration: 800, easing: 'easeOutCubic' };
    var charts = [];
    function draw() {
    var dark = document.documentElement.getAttribute('data-theme') === 'dark';
    var black = dark && document.documentElement.getAttribute('data-shade') === 'black';
    Chart.defaults.color = black ? '#a1a1aa' : (dark ? '#9ba7c9' : '#566179');
    var card = black ? '#111113' : (dark ? '#151c3a' : '#fff'), grid = black ? '#2a2a2f' : (dark ? '#28325f' : '#e7ebf5'), rev = dark ? '#3fa3b0' : '#5fb8c2';
    var tip = { backgroundColor: black ? '#3a3a42' : (dark ? '#36417a' : '#18225F'), padding: 12, cornerRadius: 12, displayColors: false };
    var labels = @json($trend['labels']);
    function month(id, type, data, style, format, axis) {
        if (!$(id)) return;
        charts.push(new Chart($(id), {
            type: type,
            data: { labels: labels, datasets: [Object.assign({ data: data }, style)] },
            options: {
                maintainAspectRatio: false, animation: anim, interaction: { mode: 'index', intersect: false },
                plugins: { datalabels: { display: false }, legend: { display: false }, tooltip: Object.assign({}, tip, { callbacks: { label: function (c) { return format(c.parsed.y); } } }) },
                scales: {
                    x: { offset: true, grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
                    y: { beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 4, callback: axis }, grid: { color: grid }, border: { display: false }, afterFit: function (s) { s.width = 40; } }
                }
            }
        }));
    }
    @if($canMoney)
    month('axRevChart', 'line', @json($trend['revenue']), { borderColor: rev, backgroundColor: fade('rgba(95,184,194,.28)', 'rgba(95,184,194,.02)'), fill: true, cubicInterpolationMode: 'monotone', borderWidth: 2.5, pointRadius: 4, pointHoverRadius: 7, pointBackgroundColor: rev, pointBorderColor: card, pointBorderWidth: 2 },
        inr, function (v) { return v >= 1000 ? '₹' + (v / 1000) + 'k' : '₹' + v; });
    @endif
    month('axSignChart', 'bar', @json($trend['signups']), { backgroundColor: dark ? '#7487ea' : '#93a1ea', hoverBackgroundColor: dark ? '#cdd6ff' : '#4457c4', borderRadius: { topLeft: 6, topRight: 6 }, maxBarThickness: 26 },
        function (v) { return v + (v === 1 ? ' sign-up' : ' sign-ups'); }, function (v) { return v; });

    if ($('axPlanChart')) charts.push(new Chart($('axPlanChart'), {
        type: 'doughnut',
        data: { labels: @json(collect($subPlans)->pluck('name')), datasets: [{ data: @json(collect($subPlans)->pluck('total')), backgroundColor: dark ? @json(collect($subPlans)->keys()->map(fn ($i) => $planDark[$i % count($planDark)])) : @json(collect($subPlans)->keys()->map(fn ($i) => $planColors[$i % count($planColors)])), borderColor: card, borderWidth: 3, borderRadius: 6, hoverOffset: 4 }] },
        options: { maintainAspectRatio: false, cutout: '72%', animation: anim, layout: { padding: 4 },
            plugins: { datalabels: { display: false }, legend: { display: false }, tooltip: Object.assign({}, tip, { callbacks: { label: function (c) { return c.parsed + ' libraries'; } } }) } }
    }));
    }
    draw();
    document.addEventListener('ax:theme', function () { // dark / light switched: same charts in the other colours
        charts.forEach(function (c) { c.destroy(); });
        charts = []; anim = false;
        draw();
    });
})();
</script>
@endpush
@endsection
