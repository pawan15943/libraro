@extends('layouts.admin')

@section('title', 'Roles')
@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
<x-admin.page-head title="Roles" subtitle="A role decides what its users can open and do. Change the role and all its users change with it."
    :crumbs="['Dashboard' => route('home'), 'Users' => route('admin.users'), 'Roles' => route('admin.roles')]">
    <x-slot:actions>@can('has-permission', 'add-roles')<x-admin.button icon="plus" :href="route('admin.roles.create')">Add role</x-admin.button>@endcan</x-slot:actions>
</x-admin.page-head>

@include('administrator.users._tabs', ['utab' => 'roles'])

<x-admin.card-list id="gridRoles" search="Search roles or permissions…" :total="$roles->count()">
    @foreach($roles as $role)
        @php
            $locked = in_array($role->name, ['superadmin', 'Super Admin'], true);
            $label = $locked ? 'Super Admin' : $role->name;
            $n = (int) ($userCounts[$role->id] ?? 0);
            $p = $role->permissions->count();
        @endphp
        <article class="ax-card ax-icard">
            <div class="ax-icard__body">
                <div class="ax-icard__head">
                    <span class="ax-tile ax-tone-{{ $locked ? 'brand' : 'teal' }}"><x-admin.icon :name="$locked ? 'crown' : 'shield'" /></span>
                    <div class="ax-min0"><p class="ax-name ax-icard__title">{{ $label }}</p><p class="ax-small"><b>{{ $locked ? 'All' : $p }}</b> {{ $p === 1 && ! $locked ? 'permission' : 'permissions' }} · <b>{{ $n }}</b> {{ \Illuminate\Support\Str::plural('user', $n) }}</p></div>
                    @if($locked)<x-admin.badge tone="navy" icon="lock">Fixed</x-admin.badge>@else
                <div class="ax-actions">
                        @can('has-permission', 'edit-roles')<x-admin.button variant="ghost" size="sm" icon="pencil" :href="route('admin.roles.edit', $role->id)" title="Edit" aria-label="Edit {{ $label }}" />@endcan
                        @can('has-permission', 'delete-roles')<form method="GET" action="{{ route('admin.roles.destroy', $role->id) }}" data-ax-confirm="{{ $n ? $n . ' ' . \Illuminate\Support\Str::plural('user', $n) . ' still ' . ($n === 1 ? 'has' : 'have') . ' this role. Give them another role first, then delete it.' : 'No user has this role.' }}" data-ax-confirm-title="Delete {{ $label }}?">
                            <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete {{ $label }}" />
                        </form>@endcan
                </div>
                    @endif
                </div>
                @if($locked)
                    <p class="ax-small ax-icard__note">Full access. This cannot be changed.</p>
                @elseif(! $p)
                    <p class="ax-small ax-icard__note">No permissions chosen yet.</p>
                @else
                    <details class="ax-more-list">
                        <summary><x-admin.icon name="chevron-right" size="sm" />Show permissions</summary>
                        <div class="ax-chips">
                            @foreach($role->permissions->sortBy('name') as $perm)
                                <span class="ax-chip">{{ preg_replace('/^Crm\b/', 'CRM', ucfirst(str_replace('-', ' ', $perm->name))) }}</span>
                            @endforeach
                        </div>
                    </details>
                @endif
            </div>
        </article>
    @endforeach
    <x-slot:empty><x-admin.empty icon="shield" title="No roles yet" text="Add a role and tick what its users can open." /></x-slot:empty>
</x-admin.card-list>
@endsection
