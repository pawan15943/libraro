@extends('layouts.admin')

@section('title', $user ? 'Edit user' : 'Add user')
@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
@php
    $currentRole = old('role', $userRole ?? '');
    $menuCount = fn ($name) => $roleAccess[$name]->except(array_keys(\App\Support\AdminPermissions::SHOWN))->count();
    $roleCards = $roles->map(fn ($r) => in_array($r->name, ['superadmin', 'Super Admin'], true)
        ? [$r->name, 'Super Admin', 'Full access to every page', 'crown']
        : [$r->name, $r->name, $menuCount($r->name) . ' ' . \Illuminate\Support\Str::plural('menu', $menuCount($r->name)), 'shield']);
@endphp

<x-admin.page-head :title="$user ? 'Edit ' . $user->name : 'Add user'" subtitle="{{ $user ? 'Update the login and role of this user.' : 'Create a login for a team member and choose their role.' }}"
    :crumbs="['Dashboard' => route('home'), 'Users' => route('admin.users'), ($user ? 'Edit user' : 'Add user') => url()->current()]">
    <x-slot:actions><x-admin.button variant="secondary" icon="chevron-left" :href="route('admin.users')">All users</x-admin.button></x-slot:actions>
</x-admin.page-head>

<form method="POST" action="{{ route('admin.users.store', $user->id ?? null) }}" class="ax-form" id="userForm" autocomplete="off" novalidate>
    @csrf
    <div class="ax-card">
        <x-admin.form-section title="Login details" description="The user logs in to the admin panel with this email and password.">
            <div class="ax-fgrid">
                <x-admin.field label="Full name" name="name" required>
                    <input type="text" id="name" name="name" maxlength="191" class="ax-input @error('name') is-invalid @enderror" value="{{ old('name', $user->name ?? '') }}" placeholder="e.g. Priya Sharma">
                </x-admin.field>
                <x-admin.field label="Email" name="email" required>
                    <input type="email" id="email" name="email" maxlength="191" class="ax-input @error('email') is-invalid @enderror" value="{{ old('email', $user->email ?? '') }}" placeholder="name@example.com">
                </x-admin.field>
                <x-admin.field label="Password" name="password" :required="! $user" :help="$user ? 'Leave empty to keep the current password. A new one needs 10 characters with letters and numbers.' : 'At least 10 characters, with letters and numbers.'">
                    <div class="ax-input-wrap ax-input-wrap--end">
                        <x-admin.icon name="lock" size="sm" />
                        <input type="password" id="password" name="password" class="ax-input @error('password') is-invalid @enderror" autocomplete="new-password">
                        <button type="button" class="ax-iconbtn" id="pwEye" aria-label="Show password" aria-pressed="false"><x-admin.icon name="eye" /></button>
                    </div>
                </x-admin.field>
                <x-admin.field label="Status" name="status" :help="$isSelf ? 'You cannot deactivate your own account.' : 'Inactive users cannot log in.'">
                    <select id="status" name="status" class="ax-select" @disabled($isSelf)>
                        <option value="1" @selected((string) old('status', $user->status ?? 1) === '1')>Active</option>
                        <option value="0" @selected((string) old('status', $user->status ?? 1) === '0')>Inactive</option>
                    </select>
                </x-admin.field>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Role" :description="$isSelf ? 'You cannot change your own role.' : 'The user can open only what the role allows. To change that, edit the role.'">
            <div class="ax-rolecards" id="roleCards">
                @foreach($roleCards as [$value, $label, $hint, $icon])
                    <label class="ax-rolecard">
                        <input type="radio" name="role" value="{{ $value }}" @checked((string) $currentRole === (string) $value) @disabled($isSelf)>
                        <span class="ax-rolecard__box">
                            <span class="ax-tile ax-tile--sm ax-tone-{{ $icon === 'crown' ? 'brand' : ($icon === 'user' ? 'navy' : 'teal') }}"><x-admin.icon :name="$icon" /></span>
                            <span style="min-width:0"><b>{{ $label }}</b><small>{{ $hint }}</small></span>
                            <x-admin.icon name="circle-check" class="ax-rolecard__tick" />
                        </span>
                    </label>
                @endforeach
            </div>
            @error('role')<span class="ax-help ax-help--error">{{ $message }}</span>@enderror
            @foreach($roles as $r)
                <div class="ax-roleaccess" data-role-access="{{ $r->name }}" hidden>
                    @if(in_array($r->name, ['superadmin', 'Super Admin'], true))
                        <p class="ax-small">A super admin can open every page and do everything.</p>
                    @else
                        <p class="ax-caption">{{ $r->name }} can open</p>
                        @forelse($roleAccess[$r->name] as $menu => $actions)
                            <p class="ax-roleaccess__row"><b>{{ $menu }}</b><span>{{ $actions->implode(' · ') ?: 'Open' }}</span></p>
                        @empty
                            <p class="ax-small ax-warn">Nothing yet. Tick its menus on the Roles page.</p>
                        @endforelse
                        @can('has-permission', 'edit-roles')<a class="ax-link ax-small" href="{{ route('admin.roles.edit', $r->id) }}">Edit this role</a>@endcan
                    @endif
                </div>
            @endforeach
        </x-admin.form-section>

    </div>

    <div class="ax-actionbar">
        <span class="ax-actionbar__note">{{ $user ? 'A new role applies on the user’s next page load.' : 'The user can log in as soon as you save.' }}</span>
        <x-admin.button variant="secondary" :href="route('admin.users')">Cancel</x-admin.button>
        <x-admin.button type="submit" icon="check" id="userSave">{{ $user ? 'Save changes' : 'Add user' }}</x-admin.button>
    </div>
</form>

@push('styles')
<style>
    .ax-roleaccess{margin-top:16px;padding:12px 16px;border:1px solid var(--ax-line);border-radius:12px;background:var(--ax-surface-2)}
    .ax-roleaccess__row{display:grid;grid-template-columns:150px minmax(0,1fr);gap:12px;margin:0;padding:8px 0;border-bottom:1px solid var(--ax-line-2);font:500 13px/20px var(--f-body);color:var(--ax-muted)}
    .ax-roleaccess__row b{font-weight:600;color:var(--ax-ink)}
    .ax-roleaccess .ax-link{display:inline-block;margin-top:8px}
    @media (max-width:575.98px){.ax-roleaccess__row{grid-template-columns:minmax(0,1fr);gap:0}}
    .ax-rolecards{display:grid;grid-template-columns:repeat(auto-fill,minmax(224px,1fr));gap:12px}
    .ax-rolecard{position:relative;margin:0;cursor:pointer}
    .ax-rolecard input{position:absolute;opacity:0;pointer-events:none}
    .ax-rolecard__box{display:flex;align-items:center;gap:12px;height:100%;padding:12px 40px 12px 12px;border:1px solid var(--ax-line);border-radius:12px;background:var(--ax-surface);transition:border-color var(--t-fast),background var(--t-fast),box-shadow var(--t-fast)}
    .ax-rolecard b{display:block;font:600 14px/20px var(--f-body);color:var(--ax-ink)}
    .ax-rolecard small{display:block;font:500 12px/16px var(--f-body);color:var(--ax-muted)}
    .ax-rolecard__tick{position:absolute;right:12px;top:50%;margin-top:-10px;color:var(--ax-teal);opacity:0;transform:scale(.6);transition:opacity var(--t-fast),transform var(--t-fast)}
    .ax-rolecard:hover .ax-rolecard__box{border-color:var(--ax-teal-200)}
    .ax-rolecard input:checked + .ax-rolecard__box{border-color:var(--ax-teal);background:var(--ax-grad-soft)}
    .ax-rolecard input:checked + .ax-rolecard__box .ax-rolecard__tick{opacity:1;transform:none}
    .ax-rolecard input:focus-visible + .ax-rolecard__box{box-shadow:var(--ring)}
    .ax-rolecard input:disabled + .ax-rolecard__box{cursor:not-allowed;opacity:.6}
</style>
@endpush

@push('scripts')
<script>
(function () {
    var cards = document.getElementById('roleCards');
    function showRole() {
        var r = cards.querySelector('input:checked');
        document.querySelectorAll('[data-role-access]').forEach(function (b) { b.hidden = !r || b.dataset.roleAccess !== r.value; });
    }
    cards.addEventListener('change', showRole);
    showRole();

    var pw = document.getElementById('password'), eye = document.getElementById('pwEye');
    eye.addEventListener('click', function () {
        var show = pw.type === 'password'; pw.type = show ? 'text' : 'password';
        eye.setAttribute('aria-pressed', show); eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        var u = eye.querySelector('use'); u.setAttribute('href', u.getAttribute('href').replace(/#.*/, show ? '#i-eye-off' : '#i-eye'));
    });
    document.getElementById('userForm').addEventListener('submit', function () { var b = document.getElementById('userSave'); b.disabled = true; b.classList.add('is-loading'); });
})();
</script>
@endpush
@endsection
