@extends('layouts.admin')

@section('title', 'Users')
@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
@php
    $isSuper = fn ($u) => $u->roles->contains(fn ($r) => in_array($r->name, ['superadmin', 'Super Admin'], true));
    $isOn = fn ($u) => (int) ($u->status ?? 1) === 1;
    $active = $users->filter($isOn)->count();
    $supers = $users->filter($isSuper)->count();
    $roleName = fn ($n) => in_array($n, ['superadmin', 'Super Admin'], true) ? 'Super Admin' : $n;
@endphp

<x-admin.page-head title="Users" subtitle="People who can log in to this admin panel, and what each of them can open."
    :crumbs="['Dashboard' => route('home'), 'Users' => route('admin.users')]">
    <x-slot:actions>@can('has-permission', 'add-users')<x-admin.button icon="user-plus" :href="route('admin.users.create')">Add user</x-admin.button>@endcan</x-slot:actions>
</x-admin.page-head>

@include('administrator.users._tabs', ['utab' => 'users'])

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip">
        @foreach([['All users', $users->count(), 'users', 'navy'], ['Active', $active, 'user-check', 'green'], ['Inactive', $users->count() - $active, 'user-x', 'amber'], ['Super admins', $supers, 'crown', 'teal']] as [$label, $n, $icon, $tone])
            <div class="ax-strip__item">
                <span class="ax-tile ax-tile--sm ax-tone-{{ $tone }}"><x-admin.icon :name="$icon" /></span>
                <div><p class="ax-caption">{{ $label }}</p><p class="ax-strip__val" data-ax-count="{{ $n }}">{{ $n }}</p></div>
            </div>
        @endforeach
    </div>

    <x-admin.card-list id="gridUsers" search="Search name or email…" :total="$users->count()"
        :sorts="['order:num:asc' => 'Default order', 'name:text:asc' => 'Name A–Z', 'access:num:desc' => 'Most access first', 'added:date:desc' => 'Newest first']">
        <x-slot:filters>
            <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#gridUsers" data-col="role" aria-label="Role">
                <option value="">All roles</option>
                @foreach($users->flatMap(fn ($u) => $u->roles->pluck('name'))->unique()->sort() as $n)<option value="{{ $n }}">{{ $roleName($n) }}</option>@endforeach
                <option value="none">No role</option>
            </select>
            <select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#gridUsers" data-col="status" aria-label="Status">
                <option value="">All status</option><option value="active">Active</option><option value="inactive">Inactive</option>
            </select>
        </x-slot:filters>
        @foreach($users as $user)
            @php
                $super = $isSuper($user);
                $on = $isOn($user);
                $self = Auth::guard('web')->id() == $user->id;
                $canManage = $actorIsSuperadmin || ! $super;
                $n = (int) $user->roles->sum(fn ($r) => $accessCounts[$r->id] ?? 0);
            @endphp
            <article class="ax-card ax-icard ax-ucard {{ $on ? '' : 'is-off' }}" data-status="{{ $on ? 'active' : 'inactive' }}" data-role="{{ $user->roles->first()->name ?? 'none' }}"
                data-order="{{ $loop->index }}" data-name="{{ $user->name }}" data-access="{{ $super ? 9999 : $n }}" data-added="{{ optional($user->created_at)->toDateString() }}">
                <div class="ax-icard__body">
                    <div class="ax-icard__head">
                        <x-admin.avatar :name="$user->name" class="ax-ucard__avatar" :tone="$super ? null : 'teal'" />
                        <div class="ax-min0">
                            <p class="ax-name ax-icard__title">{{ $user->name }} @if($self)<span class="ax-small">(You)</span>@endif</p>
                            <p class="ax-small ax-ellip" title="{{ $user->email }}">{{ $user->email }}</p>
                        </div>
                    </div>
                    <dl class="ax-facts">
                        <div><dt>Role</dt><dd>
                            @forelse($user->roles as $r)
                                <span class="ax-facts__ic"><x-admin.icon :name="$super ? 'crown' : 'shield'" size="sm" />{{ $roleName($r->name) }}</span>
                            @empty<span class="ax-muted">No role</span>@endforelse
                        </dd></div>
                        <div><dt>Menu access</dt><dd>
                            @if($super)Full access
                            @elseif($n){{ $n }} {{ \Illuminate\Support\Str::plural('permission', $n) }}
                            @else<span class="ax-facts__ic ax-warn"><x-admin.icon name="triangle-alert" size="sm" />Nothing yet</span>@endif
                        </dd></div>
                    </dl>
                </div>
                <div class="ax-icard__foot" data-nosearch>
                    <span class="ax-small"><x-admin.badge :tone="$on ? 'green' : 'neutral'" dot>{{ $on ? 'Active' : 'Inactive' }}</x-admin.badge> <span title="Added on">{{ $user->created_at ? $user->created_at->format('d M Y') : '—' }}</span></span>
                    <div class="ax-actions">
                        @if(! $canManage)
                            <x-admin.button variant="ghost" size="sm" icon="lock" disabled title="Only a super admin can change this account" aria-label="Locked" />
                        @else
                            @can('has-permission', 'edit-users')<x-admin.button variant="ghost" size="sm" icon="pencil" :href="route('admin.users.edit', $user->id)" title="Edit" aria-label="Edit {{ $user->name }}" />@endcan
                            @unless($self)
                                @can('has-permission', 'edit-users')<form method="GET" action="{{ route('admin.users.toggle-status', $user->id) }}"
                                      data-ax-confirm="{{ $on ? 'They will be logged out and cannot log in until you activate them again.' : 'They will be able to log in again.' }}"
                                      data-ax-confirm-title="{{ $on ? 'Deactivate' : 'Activate' }} {{ $user->name }}?" data-ax-confirm-text="{{ $on ? 'Deactivate' : 'Activate' }}">
                                    <x-admin.button type="submit" variant="ghost" size="sm" :icon="$on ? 'toggle-right' : 'circle-dot'" :title="$on ? 'Deactivate' : 'Activate'" aria-label="Change status of {{ $user->name }}" />
                                </form>@endcan
                                @can('has-permission', 'delete-users')<form method="GET" action="{{ route('admin.users.destroy', $user->id) }}" data-ax-confirm="{{ $user->name }} loses access to the admin panel." data-ax-confirm-title="Delete this user?">
                                    <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete {{ $user->name }}" />
                                </form>@endcan
                            @endunless
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
        <x-slot:empty><x-admin.empty icon="users" title="No users yet" text="Add the first admin user." /></x-slot:empty>
    </x-admin.card-list>
</div>
@endsection
