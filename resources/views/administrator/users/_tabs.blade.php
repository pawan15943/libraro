{{-- Tabs shared by the User Management pages. Needs $utab: users|roles|permissions. --}}
<nav class="ax-tabs" aria-label="User management" style="margin-bottom:24px">
    @foreach([
        ['users', 'Users', 'users', 'admin.users', 'view-users'],
        ['roles', 'Roles', 'shield', 'admin.roles', 'view-roles'],
        ['permissions', 'Permissions', 'key-round', 'admin-permissions', 'view-permissions'],
    ] as [$key, $label, $icon, $route, $perm])
        @if(Gate::allows('has-permission', [$perm]))
            <a href="{{ route($route) }}" class="ax-tab {{ $utab === $key ? 'is-active' : '' }}" @if($utab === $key) aria-current="page" @endif><x-admin.icon :name="$icon" size="sm" /> {{ $label }}</a>
        @endif
    @endforeach
</nav>
