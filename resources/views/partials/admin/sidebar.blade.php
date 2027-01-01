{{--
    Admin sidebar (layouts/admin only). Visibility rules are the same as the old
    partials/sidebar.blade.php — only the markup changed. Icons + groups come
    from App\Support\AdminMenuUi (presentation only).
--}}
@php

    $current_route = \App\Support\AdminMenuUi::activeRoute(Route::currentRouteName());

    // A menu with no permission set is shown to the super admin alone (unchanged rule).
    $sidebarAdmin = Auth::guard('web')->user();
    $sidebarIsSuperadmin = $sidebarAdmin && ($sidebarAdmin->hasRole('superadmin') || $sidebarAdmin->hasRole('Super Admin'));
    $menuPermitted = function ($item) use ($sidebarAdmin, $sidebarIsSuperadmin) {
        if ($sidebarAdmin && trim((string) $item->has_permissions) === '') {
            return $sidebarIsSuperadmin;
        }
        return Gate::allows('has-permission', [$item->has_permissions]);
    };

    $libFlags = [
        'checkSub' => $checkSub ?? null, 'ispaid' => $ispaid ?? null, 'isProfile' => $isProfile ?? null,
        'iscomp' => $iscomp ?? null, 'is_renew_comp' => $is_renew_comp ?? null, 'inExtension_lib' => $inExtension_lib ?? null,
    ];
    $inExtension_lib = $libFlags['inExtension_lib'];
    $subVisible = function ($submenu) use ($menuPermitted, $libFlags) {
        if (! ($submenu->guard === null || Auth::guard($submenu->guard)->check())) {
            return false;
        }
        if ($submenu->guard !== 'library') {
            return $menuPermitted($submenu);
        }
        return Auth::guard('library')->check()
            && (($libFlags['checkSub'] && $libFlags['ispaid'] && $libFlags['isProfile'] && $libFlags['iscomp']) || $libFlags['is_renew_comp'] || $libFlags['inExtension_lib'])
            && Gate::allows('has-permission', [$submenu->has_permissions]);
    };

    $navGroups = array_fill_keys(\App\Support\AdminMenuUi::groupOrder(), []);
    // the old menu page passes its own full list as $menus, so drop switched-off / deleted ones here as well
    foreach ($menus->where('status', 1)->whereNull('deleted_at')->sortBy('order') as $menu) {
        // a sub-menu switched off in the menus table stays hidden (the permission form skips it too)
        $menu->setRelation('children', $menu->children->where('status', 1)->values());
        $lib = getLibrary();
        $isPlanExpired = (!$inExtension_lib && (!empty($is_expire) || empty($is_renew_comp) || empty($checkSub) || optional($lib)->status != 1 || optional($lib)->is_paid != 1));

        if ($isPlanExpired && $menu->guard == 'library') {
            $show = ($menu->name == 'Dashboard') ? 1 : 0;
        } elseif ($menu->guard == 'web') {
            $show = 1;
        } elseif ($menu->guard == 'library') {
            $show = ($menu->name == 'Dashboard' || $inExtension_lib || (optional(Auth::user())->is_paid ?? 0) != 0) ? 1 : 0;
        } else {
            $show = ($menu->name == 'Dashboard' || $inExtension_lib || (optional(Auth::user())->status ?? 1) == 1) ? 1 : 0;
        }

        if ($menu->guard === 'web' && $menu->children->count()) {
            $menuAllowed = $menu->children->contains(fn ($child) => $menuPermitted($child));
        } else {
            $menuAllowed = $menuPermitted($menu);
        }

        if (is_null($menu->parent_id) && $show == 1 && ($menu->guard === null || Auth::guard($menu->guard)->check()) && $menuAllowed) {
            $navGroups[\App\Support\AdminMenuUi::group($menu->url)][] = $menu;
        }
    }
    $navGroups = array_filter($navGroups);

    $axUser = $sidebarAdmin ?? Auth::user();
    $axRole = $axUser && method_exists($axUser, 'getRoleNames') ? ($axUser->getRoleNames()->first() ?? 'Admin') : 'Admin';
    $axInitials = collect(preg_split('/\s+/', trim((string) ($axUser->name ?? 'A'))))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('');
@endphp

<aside class="ax-side" id="axSide" aria-label="Main menu">
    <div class="ax-side__brand">
        <a href="{{ Route::has('home') ? route('home') : url('/') }}" aria-label="Libraro home">
            <img src="{{ asset('public/img/libraro-logo.svg') }}" alt="Libraro" width="132" height="32">
        </a>
        <button type="button" class="ax-iconbtn ax-side__close" id="sidebar_mob" aria-label="Close menu">
            <x-admin.icon name="x" />
        </button>
    </div>

    <nav class="ax-side__nav" id="axSideNav">
        @foreach($navGroups as $groupLabel => $groupMenus)
            <div class="ax-nav-group">
                <span class="ax-nav-label">{{ $groupLabel }}</span>
                <ul class="ax-nav">
                    @foreach($groupMenus as $menu)
                        @php
                            $children = $menu->children;
                            $hasChildren = $children->count() > 0;
                            $hasActiveChild = $children->pluck('url')->contains($current_route);
                            $isActive = $current_route == $menu->url || $hasActiveChild;
                            $icon = \App\Support\AdminMenuUi::icon($menu->url, $menu->icon);
                        @endphp
                        <li class="ax-nav-item" data-name="{{ $menu->name }}">
                            @if($hasChildren)
                                <a class="ax-nav-link {{ $isActive ? 'is-active' : '' }}" href="#menu_{{ $menu->id }}"
                                   data-bs-toggle="collapse" data-bs-target="#menu_{{ $menu->id }}" role="button"
                                   aria-expanded="{{ $hasActiveChild ? 'true' : 'false' }}" aria-controls="menu_{{ $menu->id }}" title="{{ $menu->name }}">
                                    <x-admin.icon :name="$icon" />
                                    <span class="ax-nav-link__text">{{ $menu->name }}</span>
                                    <x-admin.icon name="chevron-right" size="sm" class="ax-nav-link__chev" />
                                </a>
                                <div class="collapse {{ $hasActiveChild ? 'show' : '' }}" id="menu_{{ $menu->id }}" data-bs-parent="#axSideNav">
                                    <ul class="ax-subnav">
                                        @foreach($children as $submenu)
                                            @if($subVisible($submenu))
                                                <li>
                                                    <a href="{{ Route::has($submenu->url) ? route($submenu->url) : '#' }}"
                                                       class="ax-subnav-link {{ $current_route == $submenu->url ? 'is-active' : '' }}"
                                                       @if($current_route == $submenu->url) aria-current="page" @endif>
                                                        <span>{{ $submenu->name }}</span>
                                                    </a>
                                                </li>
                                            @endif
                                        @endforeach
                                    </ul>
                                </div>
                            @else
                                <a class="ax-nav-link {{ $isActive ? 'is-active' : '' }}" href="{{ Route::has($menu->url) ? route($menu->url) : '#' }}"
                                   title="{{ $menu->name }}" @if($isActive) aria-current="page" @endif>
                                    <x-admin.icon :name="$icon" />
                                    <span class="ax-nav-link__text">{{ $menu->name }}</span>
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    @if($axUser)
        <div class="ax-side__foot">
            <div class="ax-usercard" title="{{ $axUser->name }}">
                <span class="ax-avatar">{{ $axInitials ?: 'A' }}</span>
                <div class="ax-usercard__meta">
                    <div class="ax-usercard__name">{{ $axUser->name }}</div>
                    <div class="ax-usercard__role">{{ ucwords(str_replace(['-', '_'], ' ', $axRole)) }}</div>
                </div>
            </div>
        </div>
    @endif
</aside>

{{-- same menus, same permission rules: shown at the bottom while the sidebar is collapsed (desktop) --}}
@include('partials.admin.bottom-nav')
