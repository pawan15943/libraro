@extends('layouts.admin')

@section('title', 'Festivals')
@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $todayStr = now()->toDateString();
    $failed = old('_ax_form') === 'festival';
    $formUrl = $failed ? old('_ax_url', route('admin.app.festivals.store')) : route('admin.app.festivals.store');
    $isEdit = $failed && old('_method') === 'PUT';
    // current year first (it is also the one opened by default), then the other years, newest first
    $tabYears = $years->merge([$thisYear, $year])->unique()->sortByDesc(fn ($y) => $y === $thisYear ? PHP_INT_MAX : $y)->values();
    $nextYearCount = (int) ($countsByYear[$year + 1] ?? 0);
@endphp

<x-admin.page-head title="Festivals" subtitle="On a festival's date the library dashboard and both apps show “Wish you happy …”."
    :crumbs="['Dashboard' => route('home'), 'Masters' => route('admin.masters'), 'Festivals' => route('admin.app.festivals')]">
    <x-slot:actions>
        @if($festivals->count())
            @can('has-permission', 'add-festivals')<form method="POST" action="{{ route('admin.app.festivals.copy') }}"
                  data-ax-confirm="{{ $festivals->count() }} festivals of {{ $year }} are added to {{ $year + 1 }} on the same day and month{{ $nextYearCount ? ' (ones already in ' . ($year + 1) . ' are skipped)' : '' }}. Festivals that move every year then need their new date."
                  data-ax-confirm-title="Copy {{ $year }} to {{ $year + 1 }}?" data-ax-confirm-text="Copy festivals">
                @csrf
                <input type="hidden" name="from_year" value="{{ $year }}">
                <x-admin.button type="submit" variant="secondary" icon="copy">Copy to {{ $year + 1 }}</x-admin.button>
            </form>@endcan
        @endif
        @can('has-permission', 'add-festivals')<x-admin.button icon="plus" data-ax-drawer="#drwFest">Add festival</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

@include('administrator.masters._tabs', ['mtab' => 'festivals'])

<div class="ax-stack" style="gap:24px">
    @if(! ($countsByYear[$thisYear] ?? 0))
        <x-admin.alert tone="warning" title="No festivals for {{ $thisYear }}">
            The dashboard and apps show no festival wishes this year until festivals are added.
            @if($years->contains($thisYear - 1)) Open {{ $thisYear - 1 }} and use <strong>Copy to {{ $thisYear }}</strong>, then fix the dates that change every year. @endif
        </x-admin.alert>
    @endif

    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="party-popper" /></span>
            <div><p class="ax-caption">Today</p><p class="ax-strip__val ax-strip__val--sm">{{ $today->festival_name ?? 'No festival' }}</p><p class="ax-small" style="font-size:12px;line-height:16px">{{ now()->format('d M Y') }}</p></div>
        </div>
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="calendar" /></span>
            <div><p class="ax-caption">Next festival</p><p class="ax-strip__val ax-strip__val--sm">{{ $next->festival_name ?? 'None added' }}</p>
                <p class="ax-small" style="font-size:12px;line-height:16px">@if($next){{ \Carbon\Carbon::parse($next->festival_date)->format('d M Y') }} · in {{ (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($next->festival_date)) }} days @else add upcoming dates @endif</p></div>
        </div>
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="list" /></span>
            <div><p class="ax-caption">In {{ $year }}</p><p class="ax-strip__val" data-ax-count="{{ $festivals->count() }}">{{ $festivals->count() }}</p><p class="ax-small" style="font-size:12px;line-height:16px">festivals</p></div>
        </div>
    </div>

    <div class="ax-chips" role="tablist" aria-label="Year">
        @foreach($tabYears as $y)
            <a href="{{ route('admin.app.festivals', ['year' => $y]) }}" class="ax-chip {{ $year === $y ? 'ax-chip--soft' : '' }}" style="text-decoration:none;gap:8px;height:32px" role="tab" aria-selected="{{ $year === $y ? 'true' : 'false' }}">
                {{ $y }} <x-admin.badge tone="{{ ($countsByYear[$y] ?? 0) ? 'neutral' : 'amber' }}">{{ (int) ($countsByYear[$y] ?? 0) }}</x-admin.badge>
            </a>
        @endforeach
    </div>

    <x-admin.card-list id="gridFest" search="Search festivals…" :total="$festivals->count()" :per-page="24"
        :sorts="['date:date:asc' => 'By date', 'name:text:asc' => 'Name A–Z']">
        <x-slot:filters>
            <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#gridFest" data-col="when" aria-label="When">
                <option value="">All dates</option><option value="upcoming">Upcoming</option><option value="past">Past</option>
            </select>
        </x-slot:filters>
        @foreach($festivals as $f)
            @php
                $d = \Carbon\Carbon::parse($f->festival_date);
                $when = $f->festival_date === $todayStr ? 'today' : ($f->festival_date < $todayStr ? 'past' : 'upcoming');
                $dup = in_array($f->festival_date, $dupDates, true);
            @endphp
            <article class="ax-card ax-icard ax-fcard is-{{ $when }}" data-when="{{ $when === 'today' ? 'upcoming' : $when }}" data-date="{{ $f->festival_date }}" data-name="{{ $f->festival_name }}">
                <div class="ax-icard__body">
                    <div class="ax-icard__head">
                        <span class="ax-fcard__date"><small>{{ $d->format('M') }}</small><b>{{ $d->format('d') }}</b></span>
                        <div class="ax-min0"><p class="ax-ttl ax-icard__title">{{ $f->festival_name }}</p><p class="ax-small">{{ $d->format('l, d M Y') }}</p></div>
                    </div>
                    @if($f->description)<p class="ax-small ax-clamp ax-icard__note" title="{{ $f->description }}">{{ $f->description }}</p>@endif
                    @if($dup)<x-admin.badge tone="amber" icon="triangle-alert">Same date as another — only one is shown</x-admin.badge>@endif
                </div>
                <div class="ax-icard__foot" data-nosearch>
                    @if($when === 'today')<x-admin.badge tone="green" dot>Today</x-admin.badge>@elseif($when === 'past')<span class="ax-small">Past</span>@else<span class="ax-small">@php $left = (int) now()->startOfDay()->diffInDays($d); @endphp in <b>{{ $left }}</b> {{ $left === 1 ? 'day' : 'days' }}</span>@endif
                    <div class="ax-actions">
                    @can('has-permission', 'edit-festivals')<x-admin.button variant="ghost" size="sm" icon="pencil" title="Edit" aria-label="Edit {{ $f->festival_name }}"
                        data-ax-drawer="#drwFest" data-ax-title="Edit festival"
                        data-ax-action="{{ route('admin.app.festivals.update', $f->festival_id) }}" data-ax-method="PUT"
                        :data-ax-fill="json_encode(['festival_name' => $f->festival_name, 'festival_date' => $f->festival_date, 'description' => $f->description])" />@endcan
                    @can('has-permission', 'delete-festivals')<form method="POST" action="{{ route('admin.app.festivals.destroy', $f->festival_id) }}" data-ax-confirm="{{ $f->festival_name }} ({{ $d->format('d M Y') }}) is removed. No wish is shown on that day." data-ax-confirm-title="Delete this festival?">
                        @csrf @method('DELETE')
                        <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete {{ $f->festival_name }}" />
                    </form>@endcan
                </div>
                </div>
            </article>
        @endforeach
        <x-slot:empty>
            <x-admin.empty icon="party-popper" title="No festivals in {{ $year }}" text="{{ $years->contains($year - 1) ? 'Copy last year\'s list from the ' . ($year - 1) . ' tab, or add festivals one by one.' : 'Add the festivals to wish libraries and learners on.' }}">
                @can('has-permission', 'add-festivals')<x-admin.button size="sm" icon="plus" data-ax-drawer="#drwFest">Add festival</x-admin.button>@endcan
            </x-admin.empty>
        </x-slot:empty>
    </x-admin.card-list>
</div>

{{-- Festival drawer --}}
<aside class="ax-drawer" id="drwFest" aria-labelledby="drwFestTitle" role="dialog" @if($failed) data-ax-reopen @endif>
    <form method="POST" action="{{ $formUrl }}" data-ax-create="{{ route('admin.app.festivals.store') }}" class="ax-stack" style="height:100%;gap:0" @if($failed) data-ax-keep @endif novalidate>
        @csrf
        <input type="hidden" name="_method" value="{{ $failed ? old('_method', 'POST') : 'POST' }}">
        <input type="hidden" name="_ax_form" value="festival">
        <input type="hidden" name="_ax_url" value="{{ $formUrl }}">
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="party-popper" /></span>
            <h2 id="drwFestTitle" data-ax-drawer-title data-create="Add festival">{{ $isEdit ? 'Edit festival' : 'Add festival' }}</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.field label="Festival name" name="festival_name" required help="Shown as “Wish you happy <name>”.">
                <input type="text" id="festival_name" name="festival_name" maxlength="100" class="ax-input @if($failed) @error('festival_name') is-invalid @enderror @endif" value="{{ $failed ? old('festival_name') : '' }}" autocomplete="off" placeholder="e.g. Diwali">
            </x-admin.field>
            <x-admin.field label="Date" name="festival_date" required>
                <input type="date" id="festival_date" name="festival_date" class="ax-input @if($failed) @error('festival_date') is-invalid @enderror @endif" value="{{ $failed ? old('festival_date') : '' }}" data-ax-clear="{{ $year === $thisYear ? $todayStr : $year . '-01-01' }}">
            </x-admin.field>
            <x-admin.field label="Description" name="description" help="Optional line shown under the wish. Up to 255 characters.">
                <textarea id="description" name="description" rows="3" maxlength="255" class="ax-textarea @if($failed) @error('description') is-invalid @enderror @endif">{{ $failed ? old('description') : '' }}</textarea>
            </x-admin.field>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check"><span data-ax-submit-label data-create="Add festival">{{ $isEdit ? 'Save changes' : 'Add festival' }}</span></x-admin.button>
        </div>
    </form>
</aside>
@endsection
