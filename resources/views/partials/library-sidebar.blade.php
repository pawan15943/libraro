@php
$current_route = Route::currentRouteName();
// report pages that live as tabs inside another report highlight that report's menu item
$current_route = [
    'pending.payment.report' => 'upcoming.payment.report',
    'expired.learner.report' => 'upcoming.payment.report',
][$current_route] ?? $current_route;
// Reports is one link to the hub: every report page lights it up
if (in_array($current_route, ['payment.collection.report', 'monthly.payment.collection.report', 'report.monthly',
    'partial.payment.collection.report', 'upcoming.payment.report', 'learner.report', 'reports.growth',
    'reports.occupancy', 'attendance.report', 'activity.report'], true)) {
    $current_route = 'reports.hub';
}
$user = getAuthenticatedUser();

// Hoisted out of the menu loop below: none of this depends on the loop's $menu,
// so it was previously re-querying the same two toggle_features lookups once per
// menu item instead of once per page render.
$toggleHidden = toggleHideField(); // Dynamic hidden toggle
$toglleCategory = "Menu";
$predefinedHidden = DB::table('toggle_features')->where('category', $toglleCategory)->pluck('id')->toArray();
$finalHidden = array_intersect($toggleHidden, $predefinedHidden);
$finalHiddenName = DB::table('toggle_features')->whereIn('id', $finalHidden)
            ->pluck('name')
            ->toArray();
// Orders links the owner hid on Show / Hide Options (category "Orders"), plus every page of a feature
// switched off there (App\Support\FeatureToggles: attendance, reports, chat, quiz …)
$lpHiddenUrls = array_merge(\App\Services\Ordering\OrderingVisibility::hiddenMenuUrls(), \App\Support\FeatureToggles::hiddenRoutes());
// all-branches P&L only means something with two or more branches
if (count($branches ?? []) < 2) {
    $lpHiddenUrls[] = 'reports.branches';
}
// Staff attendance (docs/STAFF_ATTENDANCE.md): the owner shows the QR and reads the records, staff only scan.
$lpHiddenUrls = array_merge($lpHiddenUrls, Auth::guard('library_user')->check()
    ? ['staff.attendance.qr', 'staff.attendance.records']
    : ['staff.attendance.my']);
// Staff (library_user) see only what their role allows: a menu row without any permission, its own or its group's
// (Settings → Data protection, Delete Renewed Trxn, Setup → Shift …), and any page behind the library.owner middleware
// (Student Chat …) is the owner's. Allowed anyway: Dashboard and their own attendance page.
if (Auth::guard('library_user')->check()) {
    $lpStaffFree = ['library.home', 'staff.attendance.my'];
    $lpOwnerRoute = function ($name) {
        $route = $name ? \Illuminate\Support\Facades\Route::getRoutes()->getByName($name) : null;
        return $route && in_array('library.owner', $route->gatherMiddleware(), true);
    };
    // $menus holds the child rows too: start from the top-level rows only
    foreach (collect($menus ?? [])->whereNull('parent_id') as $lpM) {
        foreach ($lpM->children->isEmpty() ? [$lpM] : $lpM->children as $lpK) {
            // a link without a permission under a group that has one (Attendance → Via QR / Scanner) follows the group's
            $lpNoPerm = blank($lpK->has_permissions) && ($lpK->id === $lpM->id || blank($lpM->has_permissions));
            if ($lpK->url && (int) ($lpK->status ?? 1) === 1 && !in_array($lpK->url, $lpStaffFree, true) && ($lpNoPerm || $lpOwnerRoute($lpK->url))) {
                $lpHiddenUrls[] = $lpK->url;
            }
        }
    }
}

$lib = getLibrary();
$isPlanExpired = (!$inExtension_lib && (!empty($is_expire) || empty($is_renew_comp) || empty($checkSub) || optional($lib)->status != 1 || optional($lib)->is_paid != 1));

// Lucide icon for each menu (falls back to the menu's own Font Awesome icon).
$lpMenuIcon = function ($menu) {
    $hay = strtolower(($menu->name ?? '') . ' ' . ($menu->icon ?? '') . ' ' . ($menu->url ?? ''));
    $map = [
        // new groups first: 'setup library' would otherwise match 'library'
        'reports.branches' => 'building',
        'ordering' => 'coffee', 'setup' => 'sliders-horizontal', 'staff' => 'users-round', 'advanced' => 'settings', 'settings' => 'settings', 'subscription' => 'gem',
        'learners' => 'graduation-cap', 'chat' => 'message-circle',
        'dashboard' => 'layout-dashboard', 'attendance' => 'clipboard-check', 'report' => 'chart-column',
        'master' => 'sliders-horizontal', 'custom' => 'settings', 'account' => 'user-round', 'enquiry' => 'message-square-text',
        'trxn' => 'credit-card', 'transaction' => 'credit-card', 'referral' => 'gift', 'feedback' => 'message-square',
        'corner' => 'lightbulb', 'suggestion' => 'lightbulb', 'user' => 'users-round', 'library' => 'library-big',
        'building' => 'library-big',
    ];
    foreach ($map as $k => $icon) {
        if (str_contains($hay, $k)) return $icon;
    }
    return null;
};

$lpLibName = optional($lib)->library_name ?: ($user->library_name ?? 'Libraro');
$lpRole = Auth::guard('library_user')->check() ? 'Staff' : 'Owner';
@endphp

<aside class="sidebar scroll lp-sb" id="lpSidebar" aria-label="{{ __('Main menu') }}">
    <script>try { if (window.innerWidth > 991 && localStorage.getItem('lp-sbc') === '1') document.currentScript.parentNode.classList.add('w-120'); } catch (e) {}</script>
    <div class="lp-sb-inner">
        <div class="lp-sb-head">
            <span class="lp-sb-brand">
                <span class="lp-sb-word" aria-label="Libraro">LIBRARO</span>
                <span class="lp-sb-name" title="{{ $lpLibName }}">{{ $lpLibName }}</span>
            </span>
            <span class="lp-sb-role">{{ __($lpRole) }}</span>
            <button type="button" class="lp-sb-close" id="sidebar_mob" aria-label="{{ __('Close menu') }}"><x-lb-icon name="x" /></button>
        </div>

        {{-- first-time setup: only the setup steps (Choose plan → Branch → Shift); the menus come after --}}
        @php $lpSetup = librarySetup(); @endphp
        @if($lpSetup['in_setup'])
            @php
                $lpSetupItems = [
                    'plan' => ['Choose plan', 'gem', 'subscriptions.choosePlan'],
                    'branch' => ['Branch', 'building', 'branch.configure.create'],
                    'shift' => ['Shift', 'clock-3', 'library.configration'],
                ];
            @endphp
            <p class="lp-setup-h">{{ __('Set up your library') }}</p>
            <ul class="lp-nav lp-setup-nav">
                @foreach($lpSetupItems as $key => [$label, $icon, $routeName])
                    @php
                        $isDone = $lpSetup['done'][$key];
                        $isNow = $lpSetup['current'] === $key;
                        $n = array_search($key, array_keys($lpSetupItems)) + 1;
                    @endphp
                    <li>
                        @if($isNow)
                            <a class="lp-nav-item is-on" href="{{ route($routeName) }}" aria-current="step">
                                <span class="lp-nav-ic"><x-lb-icon :name="$icon" /></span><span class="lp-nav-t">{{ __($label) }}</span><em class="lp-setup-n">{{ $n }}</em>
                            </a>
                        @else
                            <span class="lp-nav-item lp-setup-item {{ $isDone ? 'is-done' : 'is-locked' }}" aria-disabled="true">
                                <span class="lp-nav-ic"><x-lb-icon :name="$isDone ? 'circle-check' : $icon" /></span><span class="lp-nav-t">{{ __($label) }}</span>
                                @unless($isDone)<x-lb-icon name="lock" class="lp-setup-lock" />@endunless
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
        <ul class="lp-nav" id="lpNav">
            @foreach($menus as $menu)
                @php
                if ($isPlanExpired) {
                    $show = ($menu->name == 'Dashboard') ? 1 : 0;
                } else {
                    $show = ($menu->name == 'Dashboard' || $inExtension_lib || optional($lib)->status == 1 || (optional($lib)->is_paid == 1 && $menu->children->contains('url', 'branch.list'))) ? 1 : 0;
                }
                // Check if any submenu matches the current route
                $isSubmenuActive = $menu->children->contains(function ($submenu) use ($current_route) {
                    return $current_route == $submenu->url;
                });
                // Parent active if its own URL or a submenu is active
                $isMenuActive = $current_route == $menu->url || $isSubmenuActive;
                $hasKids = $menu->children->count() > 0;
                $lpIcon = $lpMenuIcon($menu);
                // links of this group the viewer can actually open (same rules as the list below);
                // a group with none left is not shown at all
                $lpBase = function ($submenu) use ($user, $checkSub, $ispaid, $isProfile, $iscomp, $is_renew_comp, $inExtension_lib, $finalHiddenName, $lpHiddenUrls) {
                    return ($submenu->guard === null || $submenu->guard == 'library')
                        && $user && (($checkSub && $ispaid && $isProfile && $iscomp) || $is_renew_comp || $inExtension_lib)
                        && !in_array($submenu->has_permissions, $finalHiddenName)
                        && !in_array($submenu->url, $lpHiddenUrls, true)
                        && !($submenu->url == 'toggle.feature' && !$iscomp)
                        // a menu row whose route is not deployed yet (live SQL run before the code) is skipped, not an error
                        && (!$submenu->url || \Illuminate\Support\Facades\Route::has($submenu->url));
                };
                $lpParentOk = Gate::allows('has-permission', [$menu->has_permissions]);
                // not in the library's plan but in Pro: shown with a Pro badge, a click opens the upgrade modal
                $lpParentLocked = !$lpParentOk && planLocked($menu->has_permissions);
                $lpKids = $lpParentOk ? $menu->children->filter(fn ($k) => $lpBase($k) && Gate::allows('has-permission', [$k->has_permissions])) : collect();
                $lpLocked = $menu->children->filter(fn ($k) => $lpBase($k) && ($lpParentLocked || (!Gate::allows('has-permission', [$k->has_permissions]) && planLocked($k->has_permissions))));
                // Staff attendance links sit inside "Staff" (permission "Add User") but need no permission of their own:
                // staff without "Add User", and plans without it, still get them; the rest of the group keeps its rules.
                if (!$lpParentOk) {
                    $lpFree = $menu->children->filter(fn ($k) => str_starts_with((string) $k->url, 'staff.attendance.') && $lpBase($k));
                    if ($lpFree->isNotEmpty()) {
                        $lpParentOk = true;
                        $lpParentLocked = false;
                        $lpKids = $lpFree;
                        $lpLocked = $lpLocked->reject(fn ($k) => $lpFree->contains('id', $k->id));
                    }
                }
                $lpShowGroup = $lpParentOk ? (!$hasKids || $lpKids->isNotEmpty() || $lpLocked->isNotEmpty()) : ($lpParentLocked && (!$hasKids || $lpLocked->isNotEmpty()));
                @endphp

                @if(is_null($menu->parent_id) && $show==1 && $lpShowGroup && ($menu->guard === null || $menu->guard == 'library') && !in_array($menu->has_permissions, $finalHiddenName) && ($hasKids || !in_array($menu->url, $lpHiddenUrls, true)))
                    @if($user)
                    @php
                        // the whole menu as the viewer sees it (Pro-locked links left out), for the bottom dock's
                        // navigation panel, partials/library-bottom-nav
                        if (!$lpParentLocked && (!$hasKids || $lpKids->isNotEmpty())) {
                            $lpNavTree = request()->attributes->get('lp.navTree', []);
                            $lpNavTree[] = [
                                'name' => __($menu->name),
                                'en' => $menu->name,
                                'icon' => $lpIcon ?: 'layout-grid',
                                'route' => $hasKids ? null : $menu->url,
                                'on' => $isMenuActive,
                                'items' => $hasKids ? $lpKids->map(fn ($k) => ['label' => __($k->name), 'en' => $k->name, 'route' => $k->url, 'on' => $current_route == $k->url])->values()->all() : [],
                            ];
                            request()->attributes->set('lp.navTree', $lpNavTree);
                        }
                    @endphp
                    @if($hasKids && $isMenuActive && $lpKids->isNotEmpty())
                        {{-- the open module's links (same filter as this list) for the bottom dock, partials/library-bottom-nav --}}
                        @php
                            request()->attributes->set('lp.dockModule', [
                                'name' => __($menu->name),
                                'icon' => $lpIcon ?: 'layout-grid',
                                'items' => $lpKids->map(fn ($k) => ['label' => __($k->name), 'route' => $k->url, 'on' => $current_route == $k->url])->values()->all(),
                            ]);
                        @endphp
                    @endif
                    <li>
                        @if($hasKids)
                            <button type="button" class="lp-nav-item {{ $isMenuActive && !$isSubmenuActive ? 'is-on' : '' }}"
                                data-bs-toggle="collapse" data-bs-target="#menu_{{ $menu->id }}"
                                aria-expanded="{{ $isSubmenuActive ? 'true' : 'false' }}" aria-controls="menu_{{ $menu->id }}">
                                <span class="lp-nav-ic">@if($lpIcon)<x-lb-icon :name="$lpIcon" />@else<i class="{{ $menu->icon }}"></i>@endif</span>
                                <span class="lp-nav-t">{{ __($menu->name) }}@if($lpParentLocked)<span class="lp-pro-badge"><x-lb-icon name="gem" />Pro</span>@endif</span>
                                <x-lb-icon name="chevron-down" class="lp-chev" />
                            </button>
                            <div class="collapse {{ $isSubmenuActive ? 'show' : '' }}" id="menu_{{ $menu->id }}" data-bs-parent="#lpNav">
                                <ul class="lp-nav-kids">
                                    @foreach($menu->children as $submenu)
                                        @if($lpKids->contains('id', $submenu->id))
                                        <li>
                                            <a href="{{ route($submenu->url) }}" class="{{ $current_route == $submenu->url ? 'is-on active' : '' }}" @if($current_route == $submenu->url) aria-current="page" @endif>{{ __($submenu->name) }}</a>
                                        </li>
                                        @elseif($lpLocked->contains('id', $submenu->id))
                                        <li>
                                            <a href="javascript:;" class="is-pro-locked" data-pro-lock="{{ $submenu->name }}">{{ __($submenu->name) }}<span class="lp-pro-badge"><x-lb-icon name="gem" />Pro</span></a>
                                        </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        @elseif($lpParentLocked)
                            <a class="lp-nav-item is-pro-locked" href="javascript:;" data-pro-lock="{{ __($menu->name) }}">
                                <span class="lp-nav-ic">@if($lpIcon)<x-lb-icon :name="$lpIcon" />@else<i class="{{ $menu->icon }}"></i>@endif</span>
                                <span class="lp-nav-t">{{ __($menu->name) }}<span class="lp-pro-badge"><x-lb-icon name="gem" />Pro</span></span>
                            </a>
                        @else
                            <a class="lp-nav-item {{ $isMenuActive ? 'is-on' : '' }}" href="{{ $menu->url ? route($menu->url) : '#' }}" @if($isMenuActive) aria-current="page" @endif>
                                <span class="lp-nav-ic">@if($lpIcon)<x-lb-icon :name="$lpIcon" />@else<i class="{{ $menu->icon }}"></i>@endif</span>
                                <span class="lp-nav-t">{{ __($menu->name) }}</span>
                                @if ($menu->url === 'chat.index')<em data-lc-badge hidden title="{{ __('Chats with new messages') }}">0</em>@endif
                            </a>
                        @endif
                    </li>
                    @endif
                @endif
            @endforeach
            {{-- Reports is one sidebar link (the hub): on any report page the bottom dock's "More" lists every report the
                 viewer may open (config/panel_dock.php → reports), partials/library-bottom-nav and partials/footer. --}}
            @php
                $lpReports = config('panel_dock.reports', []);
                // the real page ($current_route is folded into reports.hub above); a tab lights up its report
                $lpRptRoute = Route::currentRouteName();
                $lpRptRoute = ['pending.payment.report' => 'upcoming.payment.report', 'expired.learner.report' => 'upcoming.payment.report'][$lpRptRoute] ?? $lpRptRoute;
                $lpOnReports = in_array($lpRptRoute, array_merge(array_column($lpReports, 0), config('panel_dock.report_pages', [])), true);
                if ($lpOnReports && !$isPlanExpired && Gate::allows('has-permission', ['Manage Report']) && !in_array('reports.hub', $lpHiddenUrls, true)) {
                    $lpRptItems = collect($lpReports)
                        ->filter(fn ($r) => \Illuminate\Support\Facades\Route::has($r[0]) && !in_array($r[0], $lpHiddenUrls, true) && Gate::allows('has-permission', [$r[1]]))
                        ->map(fn ($r) => ['label' => __($r[2]), 'route' => $r[0], 'on' => $lpRptRoute === $r[0]])
                        ->values()->all();
                    if ($lpRptItems) {
                        request()->attributes->set('lp.dockModule', ['name' => __('Reports'), 'icon' => 'chart-column', 'items' => $lpRptItems]);
                    }
                }
            @endphp
            {{-- More features: always at the end of the menu, opens Show / Hide Options (switch modules on / off).
                 Owners of a Simple start library get it on every plan (App\Support\FeatureToggles::canManage). --}}
            @if($user && !$isPlanExpired && $iscomp && \App\Support\FeatureToggles::canManage())
            <li class="lp-nav-more">
                <a class="lp-nav-item {{ $current_route === 'toggle.feature' ? 'is-on' : '' }}" href="{{ route('toggle.feature') }}" @if($current_route === 'toggle.feature') aria-current="page" @endif>
                    <span class="lp-nav-ic"><x-lb-icon name="circle-plus" /></span>
                    <span class="lp-nav-t">{{ __('More features') }}</span>
                </a>
            </li>
            @endif
        </ul>
        @endif

        <div class="lp-sb-foot">
            <div class="lp-help">
                <b><x-lb-icon name="headset" />{{ __('Need help?') }}</b>
                <p>{{ __('Talk to the Libraro team, 9 am – 8 pm.') }}</p>
                <a href="tel:+918114479678"><x-lb-icon name="phone" />+91 81144 79678</a>
            </div>
        </div>
    </div>
</aside>
<script>
    // one menu group open at a time (backs up data-bs-parent, which needs every group to be a direct child)
    document.addEventListener('show.bs.collapse', function (e) {
        var nav = document.getElementById('lpNav');
        if (!nav || !nav.contains(e.target) || !window.bootstrap) return;
        nav.querySelectorAll('.collapse.show').forEach(function (el) {
            if (el !== e.target) bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).hide();
        });
    });
</script>
