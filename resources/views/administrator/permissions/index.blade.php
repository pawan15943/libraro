@extends('layouts.admin')

@section('title', 'Admin permissions')
@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
<x-admin.page-head title="Admin permissions" subtitle="Keys that the admin menus and pages check. Add one only when a developer asks for it."
    :crumbs="['Dashboard' => route('home'), 'Users' => route('admin.users'), 'Permissions' => route('admin-permissions')]">
    <x-slot:actions><x-admin.button icon="plus" :href="route('admin-permissions.create')">Add permission</x-admin.button></x-slot:actions>
</x-admin.page-head>

@include('administrator.users._tabs', ['utab' => 'permissions'])

<x-admin.card-list id="gridPerms" search="Search permissions…" :total="$permissions->count()" :per-page="24"
    :sorts="['order:num:asc' => 'Default order', 'name:text:asc' => 'Name A–Z', 'users:num:desc' => 'Most used first', 'added:date:desc' => 'Newest first']">
    @foreach($permissions as $perm)
        @php($n = (int) ($userCounts[$perm->id] ?? 0))
        <article class="ax-card ax-icard" data-order="{{ $loop->index }}" data-name="{{ $perm->name }}" data-users="{{ $n }}" data-added="{{ optional($perm->created_at)->toDateString() }}">
            <div class="ax-icard__body">
                <div class="ax-icard__head">
                    <span class="ax-tile ax-tone-navy"><x-admin.icon name="key-round" /></span>
                    <div class="ax-min0"><p class="ax-name ax-icard__title">{{ str_replace('-', ' ', $perm->name) }}</p><p class="ax-mono">{{ $perm->name }}</p></div>
                </div>
                <p class="ax-small ax-clamp ax-icard__note">{{ $perm->description ?: 'No description' }}</p>
            </div>
            <div class="ax-icard__foot" data-nosearch>
                <span class="ax-small" title="Added {{ $perm->created_at ? $perm->created_at->format('d M Y') : '—' }}"><b>{{ $n }}</b> {{ \Illuminate\Support\Str::plural('user', $n) }}@if($perm->created_at) · {{ $perm->created_at->format('d M Y') }}@endif</span>
                <div class="ax-actions">
                    <x-admin.button variant="ghost" size="sm" icon="pencil" :href="route('admin-permissions.edit', $perm->id)" title="Edit" aria-label="Edit {{ $perm->name }}" />
                    <form method="GET" action="{{ route('admin-permissions.destroy', $perm->id) }}" data-ax-confirm="Pages that check “{{ $perm->name }}” will open only for super admins.{{ $n ? ' ' . $n . ' ' . \Illuminate\Support\Str::plural('user', $n) . ' will lose it.' : '' }}" data-ax-confirm-title="Delete this permission?">
                        <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete {{ $perm->name }}" />
                    </form>
                </div>
            </div>
        </article>
    @endforeach
    <x-slot:empty><x-admin.empty icon="key-round" title="No permissions found" /></x-slot:empty>
</x-admin.card-list>
@endsection
