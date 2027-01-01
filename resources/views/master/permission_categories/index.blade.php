@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $failed = $errors->any() && old('_ax_form') === 'category';
    $editing = $failed && old('_ax_edit') === '1';
    $formUrl = $failed ? old('_ax_url', route('permission-categories.store')) : route('permission-categories.store');
@endphp

<x-admin.page-head title="Permission categories" subtitle="Groups that keep permissions tidy on the plan form."
    :crumbs="['Dashboard' => route('home'), 'Permissions' => route('permissions'), 'Categories' => route('permission-categories.index')]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('permissions')">Permissions</x-admin.button>
        @can('has-permission', 'add-plan-permissions')<x-admin.button icon="plus" data-ax-drawer="#drwCat">Add category</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

<x-admin.card-list id="gridCat" search="Search categories" :total="$categories->count()" :per-page="15">
    @foreach($categories as $cat)
        <article class="ax-card ax-icard">
            <div class="ax-icard__body">
                <div class="ax-icard__head">
                    <span class="ax-tile ax-tone-navy"><x-admin.icon name="folder" /></span>
                    <div class="ax-min0"><p class="ax-name ax-icard__title" style="text-transform:none">{{ $cat->name }}</p><p class="ax-small"><b>{{ $cat->permissions_count }}</b> {{ (int) $cat->permissions_count === 1 ? 'permission' : 'permissions' }}</p></div>
                    <div class="ax-actions">
                    @can('has-permission', 'edit-plan-permissions')<x-admin.button variant="ghost" size="sm" icon="pencil" title="Edit" aria-label="Edit {{ $cat->name }}"
                        data-ax-drawer="#drwCat" data-ax-title="Edit category" data-ax-action="{{ route('permission-categories.store', $cat->id) }}" data-ax-method="POST"
                        :data-ax-fill="json_encode(['name' => $cat->name, '_ax_edit' => '1'])" />@endcan
                    @can('has-permission', 'delete-plan-permissions')<form method="POST" action="{{ route('permission-categories.delete', $cat->id) }}"
                          data-ax-confirm="{{ $cat->permissions_count ? 'Its ' . $cat->permissions_count . ' permissions stay, without a category.' : 'It has no permissions.' }}"
                          data-ax-confirm-text="Delete" data-ax-confirm-title="Delete “{{ $cat->name }}”?">
                        @csrf @method('DELETE')
                        <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete {{ $cat->name }}" />
                    </form>@endcan
                </div>
                </div>
            </div>
        </article>
    @endforeach
    <x-slot:empty><x-admin.empty icon="folder" title="No categories yet" /></x-slot:empty>
</x-admin.card-list>
@if($categories->hasPages())<div style="margin-top:16px">{{ $categories->withQueryString()->links() }}</div>@endif

<aside class="ax-drawer" id="drwCat" role="dialog" aria-labelledby="drwCatT" @if($failed) data-ax-reopen @endif>
    <form method="POST" action="{{ $formUrl }}" data-ax-create="{{ route('permission-categories.store') }}" class="ax-stack" style="height:100%;gap:0" @if($failed) data-ax-keep @endif>
        @csrf
        <input type="hidden" name="_ax_form" value="category">
        <input type="hidden" name="_ax_url" value="{{ $formUrl }}">
        <input type="hidden" name="_ax_edit" value="{{ $editing ? '1' : '0' }}" data-ax-clear="0">
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="folder" /></span>
            <h2 id="drwCatT" data-ax-drawer-title data-create="Add category">{{ $editing ? 'Edit category' : 'Add category' }}</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            @include('master.permission_categories.partials.fields', ['category' => null])
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check"><span data-ax-submit-label data-create="Add category">{{ $editing ? 'Save changes' : 'Add category' }}</span></x-admin.button>
        </div>
    </form>
</aside>
@endsection
