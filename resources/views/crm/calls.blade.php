@extends('layouts.crm')

@section('body_class', 'ax-custom-page crm-page')

@section('crm_content')
@include('crm.partials.nav')
@include('crm.partials.flash')

@php
    $range = request('range', 'today');
    $talk = (int) ($summary->talk ?? 0);
    $rangeLinks = collect(['today' => 'Today', 'yesterday' => 'Yesterday', 'week' => 'This week', 'month' => 'This month', '30' => '30 days', 'custom' => 'Custom'])->map(fn ($v, $k) => [
        'label' => $v,
        'href' => route('crm.calls.index', array_merge(request()->except(['range', 'page']), ['range' => $k])),
        'active' => (string) $range === (string) $k,
    ])->values()->all();
@endphp

<div data-crm-live="list" data-crm-live-main>
<form method="GET" action="{{ route('crm.calls.index') }}" data-crm-live-form="filters" class="crm-toolbar crm-toolbar--row mb-5 flex flex-wrap items-center gap-2.5">
    <x-ui.segmented :links="$rangeLinks" class="w-full sm:w-auto" />
    <input type="hidden" name="range" value="{{ $range }}">
    @if($range === 'custom')
        <input type="date" name="from" value="{{ request('from') }}" class="ui-input w-[calc(50%-5px)] sm:w-40" aria-label="From">
        <input type="date" name="to" value="{{ request('to') }}" class="ui-input w-[calc(50%-5px)] sm:w-40" aria-label="To">
    @endif
    <select name="disposition" onchange="this.form.requestSubmit()" class="ui-select w-[calc(50%-5px)] sm:w-auto sm:min-w-[150px]" aria-label="Result">
        <option value="">All results</option>
        @foreach($crm['dispositions'] as $d)<option value="{{ $d->id }}" @selected(request('disposition') == $d->id)>{{ $d->name }}</option>@endforeach
    </select>
    <select name="connected" onchange="this.form.requestSubmit()" class="ui-select w-[calc(50%-5px)] sm:w-auto sm:min-w-[150px]" aria-label="Connected">
        <option value="">All calls</option>
        <option value="1" @selected(request('connected') === '1')>Connected</option>
        <option value="0" @selected(request('connected') === '0')>Not connected</option>
    </select>
    @if($crm['seesAll'])
        <select name="agent" onchange="this.form.requestSubmit()" class="ui-select w-[calc(50%-5px)] sm:w-auto sm:min-w-[150px]" aria-label="Agent">
            <option value="">Everyone</option>
            @foreach($crm['agents'] as $a)<option value="{{ $a->id }}" @selected(request('agent') == $a->id)>{{ $a->name }}</option>@endforeach
        </select>
    @endif
    @if($range === 'custom')<x-ui.button type="submit" icon="ci ci-filter">Apply</x-ui.button>@endif
    <noscript><x-ui.button type="submit" variant="tinted">Apply</x-ui.button></noscript>
</form>

<div class="ui-stats ui-stats--4 crm-stats-strip">
    <x-ui.stat label="Calls" :value="number_format($summary->calls ?? 0)" icon="ci ci-phone" />
    <x-ui.stat label="Connected" :value="number_format($summary->connected ?? 0)" icon="ci ci-circle-check"
        :note="(($summary->calls ?? 0) ? round($summary->connected / $summary->calls * 100) : 0).'% connect rate'" />
    <x-ui.stat label="Leads reached" :value="number_format($summary->leads ?? 0)" icon="ci ci-users" />
    <x-ui.stat label="Talk time" :value="(intdiv($talk, 3600) ? intdiv($talk, 3600).'h ' : '').intdiv($talk % 3600, 60).'m'" icon="ci ci-clock" />
</div>

@if($calls->isEmpty())
    <x-ui.card>
        <x-ui.empty icon="ci ci-phone" title="No calls in this period" text="Calls logged from the queue show up here." />
    </x-ui.card>
@else
    <x-ui.card flush class="crm-calls-table hidden lg:block">
        <x-ui.table>
            <x-slot:head><th>When</th><th>Lead</th><th>Result</th><th class="is-num">Duration</th><th>Notes</th><th>Next call</th>@if($crm['seesAll'])<th>Agent</th>@endif</x-slot:head>
            @foreach($calls as $c)
                <tr>
                    <td class="is-nowrap">@include('crm.partials.when', ['at' => $c->called_at])</td>
                    <td class="crm-col-name">
                        @if($c->lead)
                            <a href="{{ route('crm.leads.show', $c->lead_id) }}" class="ui-table__title ax-lib">{{ $c->lead->display_name }}</a>
                            <div class="ui-table__sub crm-mono">+91 {{ $c->lead->shown_mobile }}</div>
                        @else
                            <span class="text-label-4">Deleted lead</span>
                        @endif
                    </td>
                    <td class="is-nowrap"><span class="crm-result" style="--c: {{ $c->disposition->color ?? '#8e8e93' }}">{{ $c->disposition->name ?? '—' }}</span></td>
                    <td class="is-num">{{ $c->duration_label ?? '—' }}</td>
                    <td class="crm-col-note" title="{{ $note = $c->lead ? $c->lead->hideContactIn($c->notes) : $c->notes }}"><div>{{ $note ?: '—' }}</div></td>
                    <td class="is-nowrap text-label-3">@if($c->follow_up_at)@include('crm.partials.when', ['at' => $c->follow_up_at])@else—@endif</td>
                    @if($crm['seesAll'])<td class="is-nowrap">{{ $c->agent->name ?? '—' }}</td>@endif
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
    <x-ui.card flush class="crm-calls-list lg:hidden">
        <ul class="ui-list" data-crm-feed>
            @foreach($calls as $c)
                <li>
                    <a href="{{ $c->lead ? route('crm.leads.show', $c->lead_id) : '#' }}" class="ui-row items-start !py-3">
                        <span class="ui-row__main">
                            <span class="flex items-baseline justify-between gap-3">
                                <span class="ui-row__title ax-lib">{{ $c->lead->display_name ?? 'Deleted lead' }}</span>
                                <span class="shrink-0 text-xs text-label-3 tabular-nums">{{ $c->called_at->isToday() ? 'Today' : ($c->called_at->isYesterday() ? 'Yesterday' : $c->called_at->format('j M')) }}, {{ $c->called_at->format('g:i A') }}</span>
                            </span>
                            <span class="mt-1.5 flex flex-wrap items-center gap-2 text-[12.5px] text-label-3">
                                <span class="crm-result" style="--c: {{ $c->disposition->color ?? '#8e8e93' }}">{{ $c->disposition->name ?? '—' }}</span>
                                @if($c->duration_label)<span><i class="ci ci-clock"></i> {{ $c->duration_label }}</span>@endif
                                @if($crm['seesAll'] && $c->agent)<span>· {{ $c->agent->name }}</span>@endif
                            </span>
                            @if($c->notes)<span class="mt-1.5 block text-[13.5px] text-label-2">{{ $c->lead ? $c->lead->hideContactIn($c->notes) : $c->notes }}</span>@endif
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </x-ui.card>
    {{ $calls->links('pagination::ui') }}
@endif
</div>
@endsection
