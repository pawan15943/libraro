@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    // drawer re-opens after a failed save, in the mode it was used in
    $failed = $errors->any() && old('_ax_form') === 'permission';
    $editing = $failed && old('_ax_edit') === '1';
    $formUrl = $failed ? old('_ax_url', route('permissions.store')) : route('permissions.store');
    $uncategorized = $permissions->filter(fn ($p) => ! $p->category)->count();
@endphp

<x-admin.page-head title="Permissions" subtitle="Library-panel features that subscription plans switch on, grouped by category."
    :crumbs="['Dashboard' => route('home'), 'Subscription plans' => route('admin.subscriptions'), 'Permissions' => route('permissions')]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="folder" :href="route('permission-categories.index')">Categories</x-admin.button>
        @can('has-permission', 'add-plan-permissions')<x-admin.button icon="plus" data-ax-drawer="#drwPerm">Add permission</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="shield-check" /></span><div><p class="ax-caption">Permissions</p><p class="ax-strip__val">{{ $permissions->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="folder" /></span><div><p class="ax-caption">Categories</p><p class="ax-strip__val">{{ $categories->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="circle-dot" /></span><div><p class="ax-caption">Without category</p><p class="ax-strip__val">{{ $uncategorized }}</p></div></div>
    </div>

    <x-admin.card-list id="gridPerm" search="Search name, slug or description" :total="$permissions->count()" :per-page="24"
        :sorts="['order:num:asc' => 'Newest first', 'name:text:asc' => 'Name A–Z', 'category:text:asc' => 'Category A–Z', 'plans:num:desc' => 'In most plans first']">
        <x-slot:filters>
            <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#gridPerm" data-col="cat" aria-label="Category">
                <option value="">All categories</option>
                @foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach
                <option value="none">Without category</option>
            </select>
        </x-slot:filters>
        @foreach($permissions as $p)
            @php $uses = (int) ($planUse[$p->id] ?? 0); @endphp
            <article class="ax-card ax-icard" data-cat="{{ $p->permission_category_id ?: 'none' }}" data-order="{{ $loop->index }}" data-name="{{ $p->name }}" data-category="{{ $p->category->name ?? 'zzz' }}" data-plans="{{ $uses }}">
                <div class="ax-icard__body">
                    <div class="ax-icard__head">
                        <span class="ax-tile ax-tone-teal"><x-admin.icon name="shield-check" /></span>
                        <div class="ax-min0"><p class="ax-name ax-icard__title" style="text-transform:none">{{ $p->name }}</p><p class="ax-mono">{{ $p->slug ?? \Illuminate\Support\Str::slug($p->name) }}</p></div>
                    </div>
                    <p class="ax-small ax-clamp ax-icard__note">{{ $p->description ? ucfirst($p->description) : 'No description' }}</p>
                </div>
                <div class="ax-icard__foot">
                    <span class="ax-small ax-min0"><span class="{{ $p->category ? '' : 'ax-warn' }}">{{ $p->category->name ?? 'No category' }}</span> · @if($uses)in <b>{{ $uses }}</b> {{ $uses === 1 ? 'plan' : 'plans' }}@else in no plan @endif</span>
                    <div class="ax-actions">
                    @can('has-permission', 'edit-plan-permissions')<x-admin.button variant="ghost" size="sm" icon="pencil" title="Edit" aria-label="Edit {{ $p->name }}"
                        data-ax-drawer="#drwPerm" data-ax-title="Edit permission" data-ax-action="{{ route('permissions.store', $p->id) }}" data-ax-method="POST"
                        :data-ax-fill="json_encode(['name' => $p->name, 'slug' => $p->slug ?? \Illuminate\Support\Str::slug($p->name), 'permission_category_id' => (string) $p->permission_category_id, 'guard_name' => $p->guard_name, 'description' => $p->description, '_ax_edit' => '1'])" />@endcan
                    @can('has-permission', 'delete-plan-permissions')<form method="POST" action="{{ route('permissions.delete', $p->id) }}"
                          data-ax-confirm="{{ $uses ? 'It is part of ' . $uses . ' ' . ($uses === 1 ? 'plan' : 'plans') . '. Libraries on those plans lose this feature.' : 'It is not part of any plan.' }}"
                          data-ax-confirm-text="Delete" data-ax-confirm-title="Delete “{{ $p->name }}”?">
                        @csrf @method('DELETE')
                        <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete {{ $p->name }}" />
                    </form>@endcan
                </div>
                </div>
            </article>
        @endforeach
        <x-slot:empty><x-admin.empty icon="shield-check" title="No permissions yet" /></x-slot:empty>
    </x-admin.card-list>
</div>

<aside class="ax-drawer" id="drwPerm" role="dialog" aria-labelledby="drwPermT" @if($failed) data-ax-reopen @endif>
    <form method="POST" action="{{ $formUrl }}" data-ax-create="{{ route('permissions.store') }}" class="ax-stack" style="height:100%;gap:0" @if($failed) data-ax-keep @endif>
        @csrf
        <input type="hidden" name="_ax_form" value="permission">
        <input type="hidden" name="_ax_url" value="{{ $formUrl }}">
        <input type="hidden" name="_ax_edit" value="{{ $editing ? '1' : '0' }}" data-ax-clear="0">
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="shield-check" /></span>
            <h2 id="drwPermT" data-ax-drawer-title data-create="Add permission">{{ $editing ? 'Edit permission' : 'Add permission' }}</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            @include('master.permissions.partials.fields', ['p' => null])
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check"><span data-ax-submit-label data-create="Add permission">{{ $editing ? 'Save changes' : 'Add permission' }}</span></x-admin.button>
        </div>
    </form>
</aside>
<script>
// create mode: guard back to "library", slug cleared with the name
document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ax-drawer="#drwPerm"]'); if (!b || b.hasAttribute('data-ax-fill')) return;
    setTimeout(function () { var f = document.querySelector('#drwPerm form'); f.elements.guard_name.value = 'library'; f.elements.slug.value = ''; f.elements.permission_category_id.value = ''; f.elements.description.value = ''; }, 0);
});
</script>
@endsection
