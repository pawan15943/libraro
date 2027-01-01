@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php $p = $permission ?? null; @endphp

<x-admin.page-head :title="$p ? 'Edit permission' : 'Add permission'" :subtitle="$p ? $p->name : 'A new library-panel feature that plans can switch on.'"
    :crumbs="['Dashboard' => route('home'), 'Permissions' => route('permissions'), ($p ? 'Edit' : 'Add') => url()->current()]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('permissions')">All permissions</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

<form method="POST" action="{{ route('permissions.store', $p->id ?? null) }}" class="ax-form" novalidate>
    @csrf
    <div class="ax-card">
        <x-admin.form-section title="Permission" description="Name, key and the category it is listed under on the plan form.">
            <div class="ax-stack" style="gap:var(--s-3)">
                @include('master.permissions.partials.fields', ['p' => $p])
            </div>
        </x-admin.form-section>
    </div>
    <div class="ax-actionbar">
        <x-admin.button variant="secondary" :href="route('permissions')">Cancel</x-admin.button>
        <x-admin.button type="submit" icon="check">{{ $p ? 'Save changes' : 'Add permission' }}</x-admin.button>
    </div>
</form>
@endsection
