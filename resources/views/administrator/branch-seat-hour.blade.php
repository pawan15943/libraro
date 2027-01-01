@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $libName = $library->library_name;
    $branchName = $branch->display_name ?: $branch->name;
    $curHour = (int) old('hour', $hourRow->hour ?? 0);
    $floorRows = old('floors') !== null
        ? (array) old('floors')
        : $branchFloors->map(fn ($f) => ['id' => $f->id, 'name' => $f->name, 'from' => $f->from_seat, 'to' => $f->to_seat])->all();
    $floorRows = $floorRows ?: [[]];
@endphp

<x-admin.page-head :lib="$libName" title="Seats, hours & floors" :subtitle="$branchName . ' · ' . $libName"
    :crumbs="['Dashboard' => route('home'), 'Libraries' => route('library'), $libName => route('library.show', $library->id), 'Seats, hours & floors' => route('library.branch.seatHour', $branch->id)]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('library.show', $library->id)">Back to library</x-admin.button>
        @can('has-permission', 'manage-branch-plans')<x-admin.button variant="secondary" icon="clock" :href="route('library.branch.plantypes', $branch->id)">Shifts</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    <form method="POST" action="{{ route('library.branch.seatHour.save', $branch->id) }}" novalidate>
        @csrf
        <x-admin.card title="Seats & operating hours" subtitle="Seats can be increased, never decreased." icon="armchair" icon-tone="teal">
            <div class="ax-fgrid">
                <x-admin.field label="Total seats" name="seats" required>
                    <input type="number" id="seats" name="seats" min="{{ $hourRow->seats ?? 1 }}" max="5000" class="ax-input @error('seats') is-invalid @enderror" value="{{ old('seats', $hourRow->seats ?? '') }}">
                </x-admin.field>
                <x-admin.field label="Operating hours" name="hour" required help="Hours the branch is open each day.">
                    <select id="hour" name="hour" class="ax-select @error('hour') is-invalid @enderror">
                        <option value="">Select hours</option>
                        @if($curHour && $curHour < 10)<option value="{{ $curHour }}" selected>{{ $curHour }}</option>@endif
                        @for($h = 10; $h <= ($allow24 ? 24 : 23); $h++)
                            <option value="{{ $h }}" @selected($curHour === $h)>{{ $h }}</option>
                        @endfor
                    </select>
                </x-admin.field>
            </div>
            <x-slot:footer><span></span><x-admin.button type="submit" icon="check">Save seats &amp; hours</x-admin.button></x-slot:footer>
        </x-admin.card>
    </form>

    @if($hourRow)
        <form method="POST" action="{{ route('library.branch.floors.save', $branch->id) }}" id="floors" novalidate>
            @csrf
            <x-admin.card title="Floors" subtitle="Optional. Which seat numbers are on which floor." icon="layers" icon-tone="navy">
                @include('administrator.libraries.partials.floor-rows', ['floorSeats' => $hourRow->seats])
                <x-slot:footer><span class="ax-small">Floors removed here are deleted when you save.</span><x-admin.button type="submit" icon="check">Save floors</x-admin.button></x-slot:footer>
            </x-admin.card>
        </form>
    @endif
</div>
@endsection
