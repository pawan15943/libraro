@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    // Drawer opens by itself on the edit URL, or after a failed save (old input present).
    $failed = $errors->any() && old('_ax_form') === 'feature';
    $editing = $failed ? old('_ax_edit') === '1' : (bool) $feature;
    $formUrl = $failed ? old('_ax_url', route('feature.storeFeature')) : ($feature ? route('feature.storeFeature', $feature->id) : route('feature.storeFeature'));
    $openDrawer = $failed || $feature;
    $withIcon = $features->filter(fn ($f) => filled($f->image))->count();
@endphp

<x-admin.page-head title="Library features" subtitle="Facilities a library can show on its public profile — AC, Wi-Fi, lockers and more."
    :crumbs="['Dashboard' => route('home'), 'Masters' => route('admin.masters'), 'Features' => route('feature.create')]">
    <x-slot:actions>
        @can('has-permission', 'add-features')<x-admin.button icon="plus" data-ax-drawer="#drwFeature">Add feature</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

@include('administrator.masters._tabs', ['mtab' => 'features'])

<x-admin.card-list id="gridFeatures" search="Search features…" :total="$features->count()" :per-page="24"
    :sorts="['order:num:asc' => 'Default order', 'name:text:asc' => 'Name A–Z', 'added:date:desc' => 'Newest first']">
    <x-slot:filters>
        <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#gridFeatures" data-col="icon" aria-label="Icon">
            <option value="">All features</option><option value="yes">With icon ({{ $withIcon }})</option><option value="no">No icon ({{ $features->count() - $withIcon }})</option>
        </select>
    </x-slot:filters>
    @foreach($features as $item)
        <article class="ax-card ax-icard" data-icon="{{ $item->image ? 'yes' : 'no' }}" data-order="{{ $loop->index }}" data-name="{{ $item->name }}" data-added="{{ optional($item->created_at)->toIso8601String() }}">
            <div class="ax-icard__body">
                <div class="ax-icard__head">
                    @if($item->image)
                        <span class="ax-featicon"><img src="{{ asset('public/' . $item->image) }}" alt="" loading="lazy"></span>
                    @else
                        <span class="ax-featicon is-none"><x-admin.icon name="image" /></span>
                    @endif
                    <div class="ax-min0"><p class="ax-name ax-icard__title">{{ $item->name }}</p>
                        @if($item->image)<p class="ax-small">Added {{ optional($item->created_at)->format('d M Y') ?: '—' }}</p>@else<x-admin.badge tone="amber" dot>No icon</x-admin.badge>@endif
                    </div>
                    <div class="ax-actions">
                    @can('has-permission', 'edit-features')<x-admin.button variant="ghost" size="sm" icon="pencil" title="Edit" aria-label="Edit {{ $item->name }}"
                        data-ax-drawer="#drwFeature" data-ax-title="Edit feature"
                        data-ax-action="{{ route('feature.storeFeature', $item->id) }}"
                        :data-ax-fill="json_encode(['name' => $item->name, '_ax_edit' => '1'])" />@endcan
                </div>
                </div>
            </div>
        </article>
    @endforeach
    <x-slot:empty>
        <x-admin.empty icon="sparkles" title="No features yet" text="Add facilities libraries can pick for their profile.">
            @can('has-permission', 'add-features')<x-admin.button size="sm" icon="plus" data-ax-drawer="#drwFeature">Add feature</x-admin.button>@endcan
        </x-admin.empty>
    </x-slot:empty>
</x-admin.card-list>

<aside class="ax-drawer" id="drwFeature" role="dialog" aria-labelledby="drwFeatureTitle" @if($openDrawer) data-ax-reopen @endif>
    <form method="POST" action="{{ $formUrl }}" data-ax-create="{{ route('feature.storeFeature') }}" enctype="multipart/form-data" class="ax-stack" style="height:100%;gap:0" @if($openDrawer) data-ax-keep @endif>
        @csrf
        <input type="hidden" name="_ax_form" value="feature">
        <input type="hidden" name="_ax_url" value="{{ $formUrl }}">
        <input type="hidden" name="_ax_edit" value="{{ $editing ? '1' : '0' }}" data-ax-clear="0">
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="sparkles" /></span>
            <h2 id="drwFeatureTitle" data-ax-drawer-title data-create="Add feature">{{ $editing ? 'Edit feature' : 'Add feature' }}</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.field label="Feature name" name="name" required>
                <input type="text" id="name" name="name" maxlength="255" class="ax-input @error('name') is-invalid @enderror"
                       value="{{ old('name', $feature->name ?? '') }}" placeholder="e.g. Air conditioning" autocomplete="off">
            </x-admin.field>
            <x-admin.field label="Icon image" name="image" for="image" :help="$editing ? 'Leave empty to keep the current icon. JPG, PNG or GIF · up to 2 MB.' : 'JPG, PNG or GIF · up to 2 MB.'">
                <label class="ax-file" for="image">
                    <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="image" /></span>
                    <span class="ax-file__text" data-empty="Choose an icon">Choose an icon</span>
                    <span class="ax-btn ax-btn--secondary ax-btn--sm">Browse</span>
                    <input type="file" id="image" name="image" accept="image/png,image/jpeg,image/gif">
                </label>
            </x-admin.field>
            @if($feature && $feature->image && ! $failed)
                <div class="ax-row" style="gap:12px">
                    <img class="ax-thumb ax-thumb--sq" style="object-fit:contain;padding:6px;background:#fff" src="{{ asset('public/' . $feature->image) }}" alt="Current icon">
                    <span class="ax-small">Current icon</span>
                </div>
            @endif
        </div>
        <div class="ax-drawer__foot">
            @if($feature)
                <x-admin.button variant="secondary" :href="route('feature.create')">Cancel</x-admin.button>
            @else
                <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            @endif
            <x-admin.button type="submit" icon="check"><span data-ax-submit-label data-create="Add feature">{{ $editing ? 'Save changes' : 'Add feature' }}</span></x-admin.button>
        </div>
    </form>
</aside>
@endsection
