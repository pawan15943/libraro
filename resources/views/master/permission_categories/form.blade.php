@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php $category = $category ?? null; @endphp

<x-admin.page-head :title="$category ? 'Edit category' : 'Add category'" :subtitle="$category ? $category->name : 'A new group for permissions.'"
    :crumbs="['Dashboard' => route('home'), 'Permissions' => route('permissions'), 'Categories' => route('permission-categories.index'), ($category ? 'Edit' : 'Add') => url()->current()]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('permission-categories.index')">All categories</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

<form method="POST" action="{{ route('permission-categories.store', $category->id ?? null) }}" class="ax-form" novalidate>
    @csrf
    <div class="ax-card">
        <x-admin.form-section title="Category" description="Shown as a group heading on the plan form.">
            @include('master.permission_categories.partials.fields', ['category' => $category])
        </x-admin.form-section>
    </div>
    <div class="ax-actionbar">
        <x-admin.button variant="secondary" :href="route('permission-categories.index')">Cancel</x-admin.button>
        <x-admin.button type="submit" icon="check">{{ $category ? 'Save changes' : 'Add category' }}</x-admin.button>
    </div>
</form>
@endsection
