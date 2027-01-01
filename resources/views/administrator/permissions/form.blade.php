@extends('layouts.admin')

@php($editing = isset($permission))
@section('title', $editing ? 'Edit permission' : 'Add permission')
@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
<x-admin.page-head :title="$editing ? 'Edit permission' : 'Add permission'" subtitle="The key must match the one used by the menu or page."
    :crumbs="['Dashboard' => route('home'), 'Permissions' => route('admin-permissions'), ($editing ? 'Edit' : 'Add') => url()->current()]">
    <x-slot:actions><x-admin.button variant="secondary" icon="chevron-left" :href="route('admin-permissions')">All permissions</x-admin.button></x-slot:actions>
</x-admin.page-head>

@if($editing)
    <x-admin.alert tone="warning" title="Renaming can lock people out" style="margin-bottom:24px">Menus and pages that check the old key stop working for everyone except super admins.</x-admin.alert>
@endif

<form method="POST" action="{{ route('admin-permissions.store', $permission->id ?? null) }}" class="ax-form" novalidate>
    @csrf
    <div class="ax-card">
        <x-admin.form-section title="Permission key" description="Saved in small letters with hyphens.">
            <x-admin.field label="Key" name="name" required help="Example: “Manage Blogs” is saved as manage-blogs.">
                <input type="text" id="name" name="name" maxlength="191" class="ax-input @error('name') is-invalid @enderror" value="{{ old('name', $permission->name ?? '') }}" placeholder="e.g. manage-blogs">
            </x-admin.field>
        </x-admin.form-section>
    </div>
    <div class="ax-actionbar">
        <span class="ax-actionbar__note"></span>
        <x-admin.button variant="secondary" :href="route('admin-permissions')">Cancel</x-admin.button>
        <x-admin.button type="submit" icon="check">{{ $editing ? 'Save changes' : 'Add permission' }}</x-admin.button>
    </div>
</form>
@endsection
