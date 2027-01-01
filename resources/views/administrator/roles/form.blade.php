@extends('layouts.admin')

@php($editing = isset($role))
@section('title', $editing ? 'Edit role' : 'Add role')
@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
<x-admin.page-head :title="$editing ? 'Edit ' . $role->name : 'Add role'" subtitle="Everyone with this role gets exactly what is ticked here. Changes apply to them at once."
    :crumbs="['Dashboard' => route('home'), 'Roles' => route('admin.roles'), ($editing ? 'Edit role' : 'Add role') => url()->current()]">
    <x-slot:actions><x-admin.button variant="secondary" icon="chevron-left" :href="route('admin.roles')">All roles</x-admin.button></x-slot:actions>
</x-admin.page-head>

<form method="POST" action="{{ route('admin.roles.store', $role->id ?? null) }}" class="ax-form" novalidate>
    @csrf
    <div class="ax-card">
        <x-admin.form-section title="Role name" description="Shown when you add or edit a user.">
            <x-admin.field label="Name" name="name" required>
                <input type="text" id="name" name="name" maxlength="191" class="ax-input @error('name') is-invalid @enderror" value="{{ old('name', $role->name ?? '') }}" placeholder="e.g. Content Manager">
            </x-admin.field>
        </x-admin.form-section>
        <x-admin.form-section title="Menus in this role" description="Bold is the menu; under it, what the person may do there.">
            @include('administrator.users._permission_tree', ['checked' => (array) old('permissions', $errors->any() ? [] : ($rolePermissions ?? []))])
        </x-admin.form-section>
    </div>
    <div class="ax-actionbar">
        <span class="ax-actionbar__note"></span>
        <x-admin.button variant="secondary" :href="route('admin.roles')">Cancel</x-admin.button>
        <x-admin.button type="submit" icon="check">{{ $editing ? 'Save changes' : 'Add role' }}</x-admin.button>
    </div>
</form>
@endsection
