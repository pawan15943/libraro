@extends('layouts.admin')

@section('title', 'Masters')
@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $activeStates = $states->where('is_active', 1)->count();
    $activeCities = $cities->where('is_active', 1)->count();
    $failedForm = old('_ax_form');
    $stateFormUrl = $failedForm === 'state' ? old('_ax_url', route('admin.masters.states.store')) : route('admin.masters.states.store');
    $cityFormUrl  = $failedForm === 'city' ? old('_ax_url', route('admin.masters.cities.store')) : route('admin.masters.cities.store');
    $isEdit = fn ($form) => $failedForm === $form && old('_method') === 'PUT';
@endphp

<x-admin.page-head title="Masters" subtitle="Lists and help content used across Libraro: addresses, guides, festivals and videos."
    :crumbs="['Dashboard' => route('home'), 'Masters' => route('admin.masters')]">
    <x-slot:actions>
        @if($tab === 'states')
            @can('has-permission', 'add-states-cities')<x-admin.button icon="plus" data-ax-drawer="#drwState">Add state</x-admin.button>@endcan
        @else
            @can('has-permission', 'add-states-cities')<x-admin.button icon="plus" data-ax-drawer="#drwCity">Add city</x-admin.button>@endcan
        @endif
    </x-slot:actions>
</x-admin.page-head>

@include('administrator.masters._tabs', ['mtab' => $tab])

<div class="ax-stack" style="gap:24px">
    @php $inactive = ($states->count() - $activeStates) + ($cities->count() - $activeCities); @endphp
    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="map-pin" /></span>
            <div><p class="ax-caption">States</p><p class="ax-strip__val" data-ax-count="{{ $states->count() }}">{{ $states->count() }}</p><p class="ax-small" style="font-size:12px;line-height:16px">{{ $activeStates }} active</p></div>
        </div>
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="building-2" /></span>
            <div><p class="ax-caption">Cities</p><p class="ax-strip__val" data-ax-count="{{ $cities->count() }}">{{ $cities->count() }}</p><p class="ax-small" style="font-size:12px;line-height:16px">{{ $activeCities }} active</p></div>
        </div>
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="eye" /></span>
            <div><p class="ax-caption">Inactive</p><p class="ax-strip__val" data-ax-count="{{ $inactive }}">{{ $inactive }}</p><p class="ax-small" style="font-size:12px;line-height:16px">hidden from forms</p></div>
        </div>
    </div>

    @if($tab === 'states')
        <x-admin.table-card id="tblStates" search="Search states…" :total="$states->count()">
            <x-slot:filters>
                <select class="ax-select ax-input--sm" style="width:auto;border-radius:999px" data-ax-filter="#tblStates" data-col="status" aria-label="Status">
                    <option value="">All status</option><option value="active">Active</option><option value="inactive">Inactive</option>
                </select>
            </x-slot:filters>
            <table class="ax-table" data-stack-sm id="tblStates" data-ax-table data-per-page="15">
                <thead>
                    <tr>
                        <th data-sort="text">State</th>
                        <th data-sort="num" class="is-center">Cities</th>
                        <th data-sort="num" class="is-center">Branches using</th>
                        <th>Status</th>
                        <th class="is-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($states as $state)
                        <tr data-status="{{ $state->is_active ? 'active' : 'inactive' }}">
                            <td>
                                <div class="ax-cell">
                                    <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="map-pin" /></span>
                                    <div><p class="ax-name">{{ $state->state_name }}</p></div>
                                </div>
                            </td>
                            <td class="is-center ax-num" data-label="Cities">
                                <a class="ax-link" href="{{ route('admin.masters', ['tab' => 'cities', 'state' => $state->id]) }}" title="Show cities of {{ $state->state_name }}">{{ $state->cities_count }}</a>
                            </td>
                            <td class="is-center ax-num" data-label="Branches">{{ $state->branches_count }}</td>
                            <td>
                                @if($state->is_active)<x-admin.badge tone="green" dot>Active</x-admin.badge>@else<x-admin.badge tone="neutral" dot>Inactive</x-admin.badge>@endif
                            </td>
                            <td class="is-right">
                                <div class="ax-actions">
                                    @can('has-permission', 'edit-states-cities')<x-admin.button variant="ghost" size="sm" icon="pencil" aria-label="Edit {{ $state->state_name }}" title="Edit"
                                        data-ax-drawer="#drwState" data-ax-title="Edit state"
                                        data-ax-action="{{ route('admin.masters.states.update', $state) }}" data-ax-method="PUT"
                                        :data-ax-fill="json_encode(['state_name' => $state->state_name])" />@endcan
                                    @can('has-permission', 'edit-states-cities')<form method="POST" action="{{ route('admin.masters.states.toggle', $state) }}"
                                          data-ax-confirm="{{ $state->is_active ? 'It will be hidden from library and branch forms.' : 'It will show again in library and branch forms.' }}"
                                          data-ax-confirm-title="{{ $state->is_active ? 'Mark ' . $state->state_name . ' inactive?' : 'Make ' . $state->state_name . ' active?' }}"
                                          data-ax-confirm-text="{{ $state->is_active ? 'Mark inactive' : 'Make active' }}">
                                        @csrf @method('PATCH')
                                        <x-admin.button type="submit" variant="ghost" size="sm" :icon="$state->is_active ? 'toggle-right' : 'circle-dot'" :title="$state->is_active ? 'Mark inactive' : 'Make active'" aria-label="Change status" />
                                    </form>@endcan
                                    @if($state->branches_count || $state->cities_count)
                                        <x-admin.button variant="ghost" size="sm" icon="lock" disabled title="In use — mark inactive instead" aria-label="Cannot delete, in use" />
                                    @else
                                        @can('has-permission', 'delete-states-cities')<form method="POST" action="{{ route('admin.masters.states.destroy', $state) }}" data-ax-confirm="{{ $state->state_name }} will be removed." data-ax-confirm-title="Delete this state?">
                                            @csrf @method('DELETE')
                                            <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete {{ $state->state_name }}" />
                                        </form>@endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="ax-empty-row"><td colspan="5"><x-admin.empty icon="map-pin" title="No states yet" text="Add the first state to use it in library addresses.">@can('has-permission', 'add-states-cities')<x-admin.button size="sm" icon="plus" data-ax-drawer="#drwState">Add state</x-admin.button>@endcan</x-admin.empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-admin.table-card>
    @else
        @php $preState = (string) request('state', ''); @endphp
        <x-admin.table-card id="tblCities" search="Search cities…" :total="$cities->count()">
            <x-slot:filters>
                <select class="ax-select ax-input--sm" style="width:auto;max-width:220px;border-radius:999px" data-ax-filter="#tblCities" data-col="state" aria-label="State">
                    <option value="">All states</option>
                    @foreach($states as $s)
                        <option value="{{ $s->id }}" {{ $preState === (string) $s->id ? 'selected' : '' }}>{{ $s->state_name }}</option>
                    @endforeach
                </select>
                <select class="ax-select ax-input--sm" style="width:auto;border-radius:999px" data-ax-filter="#tblCities" data-col="status" aria-label="Status">
                    <option value="">All status</option><option value="active">Active</option><option value="inactive">Inactive</option>
                </select>
            </x-slot:filters>
            <table class="ax-table" data-stack-sm id="tblCities" data-ax-table data-per-page="20">
                <thead>
                    <tr>
                        <th data-sort="text">City</th>
                        <th data-sort="text">State</th>
                        <th data-sort="num" class="is-center">Branches using</th>
                        <th>Status</th>
                        <th class="is-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cities as $city)
                        <tr data-status="{{ $city->is_active ? 'active' : 'inactive' }}" data-state="{{ $city->state_id }}">
                            <td>
                                <div class="ax-cell">
                                    <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="building-2" /></span>
                                    <div><p class="ax-name">{{ $city->city_name }}</p></div>
                                </div>
                            </td>
                            <td><span class="ax-small" style="color:var(--ax-ink-2)">{{ $city->state_name ?? '—' }}</span></td>
                            <td class="is-center ax-num" data-label="Branches">{{ $city->branches_count }}</td>
                            <td>
                                @if($city->is_active)<x-admin.badge tone="green" dot>Active</x-admin.badge>@else<x-admin.badge tone="neutral" dot>Inactive</x-admin.badge>@endif
                            </td>
                            <td class="is-right">
                                <div class="ax-actions">
                                    @can('has-permission', 'edit-states-cities')<x-admin.button variant="ghost" size="sm" icon="pencil" aria-label="Edit {{ $city->city_name }}" title="Edit"
                                        data-ax-drawer="#drwCity" data-ax-title="Edit city"
                                        data-ax-action="{{ route('admin.masters.cities.update', $city) }}" data-ax-method="PUT"
                                        :data-ax-fill="json_encode(['city_name' => $city->city_name, 'state_id' => $city->state_id])" />@endcan
                                    @can('has-permission', 'edit-states-cities')<form method="POST" action="{{ route('admin.masters.cities.toggle', $city) }}"
                                          data-ax-confirm="{{ $city->is_active ? 'It will be hidden from library and branch forms.' : 'It will show again in library and branch forms.' }}"
                                          data-ax-confirm-title="{{ $city->is_active ? 'Mark ' . $city->city_name . ' inactive?' : 'Make ' . $city->city_name . ' active?' }}"
                                          data-ax-confirm-text="{{ $city->is_active ? 'Mark inactive' : 'Make active' }}">
                                        @csrf @method('PATCH')
                                        <x-admin.button type="submit" variant="ghost" size="sm" :icon="$city->is_active ? 'toggle-right' : 'circle-dot'" :title="$city->is_active ? 'Mark inactive' : 'Make active'" aria-label="Change status" />
                                    </form>@endcan
                                    @if($city->branches_count)
                                        <x-admin.button variant="ghost" size="sm" icon="lock" disabled title="In use — mark inactive instead" aria-label="Cannot delete, in use" />
                                    @else
                                        @can('has-permission', 'delete-states-cities')<form method="POST" action="{{ route('admin.masters.cities.destroy', $city) }}" data-ax-confirm="{{ $city->city_name }} will be removed." data-ax-confirm-title="Delete this city?">
                                            @csrf @method('DELETE')
                                            <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete {{ $city->city_name }}" />
                                        </form>@endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="ax-empty-row"><td colspan="5"><x-admin.empty icon="building-2" title="No cities yet" text="Add a city under a state.">@can('has-permission', 'add-states-cities')<x-admin.button size="sm" icon="plus" data-ax-drawer="#drwCity">Add city</x-admin.button>@endcan</x-admin.empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-admin.table-card>
    @endif
</div>

{{-- State drawer --}}
<aside class="ax-drawer" id="drwState" aria-labelledby="drwStateTitle" role="dialog" @if($failedForm === 'state') data-ax-reopen @endif>
    <form method="POST" action="{{ $stateFormUrl }}" data-ax-create="{{ route('admin.masters.states.store') }}" class="ax-stack" style="height:100%;gap:0" @if($failedForm === 'state') data-ax-keep @endif>
        @csrf
        <input type="hidden" name="_method" value="{{ $failedForm === 'state' ? old('_method', 'POST') : 'POST' }}">
        <input type="hidden" name="_ax_form" value="state">
        <input type="hidden" name="_ax_url" value="{{ $stateFormUrl }}">
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="map-pin" /></span>
            <h2 id="drwStateTitle" data-ax-drawer-title data-create="Add state">{{ $isEdit('state') ? 'Edit state' : 'Add state' }}</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.field label="State name" name="state_name" required help="Saved in capital letters, e.g. RAJASTHAN.">
                <input type="text" id="state_name" name="state_name" maxlength="191" class="ax-input @if($failedForm === 'state') @error('state_name') is-invalid @enderror @endif"
                       value="{{ $failedForm === 'state' ? old('state_name') : '' }}" autocomplete="off" required>
            </x-admin.field>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check"><span data-ax-submit-label data-create="Add state">{{ $isEdit('state') ? 'Save changes' : 'Add state' }}</span></x-admin.button>
        </div>
    </form>
</aside>

{{-- City drawer --}}
<aside class="ax-drawer" id="drwCity" aria-labelledby="drwCityTitle" role="dialog" @if($failedForm === 'city') data-ax-reopen @endif>
    <form method="POST" action="{{ $cityFormUrl }}" data-ax-create="{{ route('admin.masters.cities.store') }}" class="ax-stack" style="height:100%;gap:0" @if($failedForm === 'city') data-ax-keep @endif>
        @csrf
        <input type="hidden" name="_method" value="{{ $failedForm === 'city' ? old('_method', 'POST') : 'POST' }}">
        <input type="hidden" name="_ax_form" value="city">
        <input type="hidden" name="_ax_url" value="{{ $cityFormUrl }}">
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="building-2" /></span>
            <h2 id="drwCityTitle" data-ax-drawer-title data-create="Add city">{{ $isEdit('city') ? 'Edit city' : 'Add city' }}</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.field label="State" name="state_id" required>
                <select id="state_id" name="state_id" class="ax-select @if($failedForm === 'city') @error('state_id') is-invalid @enderror @endif" required>
                    <option value="">Choose state</option>
                    @foreach($states as $s)
                        <option value="{{ $s->id }}" {{ $failedForm === 'city' && (string) old('state_id') === (string) $s->id ? 'selected' : '' }}>{{ $s->state_name }}{{ $s->is_active ? '' : ' (inactive)' }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            <x-admin.field label="City name" name="city_name" required help="Saved in capital letters, e.g. JAIPUR.">
                <input type="text" id="city_name" name="city_name" maxlength="191" class="ax-input @if($failedForm === 'city') @error('city_name') is-invalid @enderror @endif"
                       value="{{ $failedForm === 'city' ? old('city_name') : '' }}" autocomplete="off" required>
            </x-admin.field>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check"><span data-ax-submit-label data-create="Add city">{{ $isEdit('city') ? 'Save changes' : 'Add city' }}</span></x-admin.button>
        </div>
    </form>
</aside>
@endsection
