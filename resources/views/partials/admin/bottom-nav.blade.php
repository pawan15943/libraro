{{--
    Bottom dock for desktop, shown only while the sidebar is collapsed. Same build as the library panel's dock
    (branch feature/advanced-shifts, partials/library-bottom-nav) in the admin colours.
    Included by sidebar.blade.php, which hands over $navGroups / $subVisible / $current_route, so every
    permission rule is the sidebar's own.

    Order: full menu | Dashboard, menus of the open module (4 at most) around LIBRARY (centre) | More (the rest) | hide.
    A module without other menus (Dashboard, Library) shows the main modules.
--}}
@php
    $bnUrl = fn ($route) => $route && Route::has($route) ? route($route) : null;
    $bnModules = collect($navGroups)->flatten(1)->map(function ($menu) use ($subVisible, $current_route, $bnUrl) {
        $subs = $menu->children->filter($subVisible)->filter(fn ($s) => $bnUrl($s->url))->map(fn ($s) => [
            'route' => $s->url, 'name' => $s->name, 'url' => $bnUrl($s->url), 'on' => $current_route === $s->url,
            'icon' => $s->url === 'admin.masters' ? 'map-pin' : \App\Support\AdminMenuUi::icon($s->url, $s->icon),
        ])->values();

        return [
            'route' => $menu->url, 'name' => $menu->name, 'subs' => $subs,
            'url' => $subs->first()['url'] ?? $bnUrl($menu->url),
            'icon' => \App\Support\AdminMenuUi::icon($menu->url, $menu->icon),
            'on' => $current_route === $menu->url || $subs->contains('on', true),
        ];
    })->filter(fn ($m) => $m['url'])->values();

    // staff logins open one page in this layout: their menus have other routes ("Learners" is also `library`)
    $bnAdmin = Auth::guard('web')->check();
    $bnHome = $bnModules->firstWhere('route', $bnAdmin ? 'home' : 'library.home');
    $bnLibrary = $bnAdmin ? $bnModules->firstWhere('route', 'library') : null;
    $bnFixed = $bnAdmin ? ['home', 'library'] : ['library.home'];
    $bnOpen = $bnModules->firstWhere('on', true);

    $bnItems = $bnOpen ? $bnOpen['subs']->whereNotIn('route', $bnFixed)->values() : collect();
    $bnIsModule = $bnItems->isNotEmpty();
    if (! $bnIsModule) {
        $bnItems = $bnModules->whereNotIn('route', $bnFixed)->take(4)
            ->map(fn ($m) => array_merge($m, ['name' => preg_replace('/^Manage\s+/i', '', $m['name'])]))->values();
    }
    $bnMore = $bnItems->slice(4)->values();
    $bnItems = $bnItems->take(4);
    $bnLeft = $bnItems->take((int) ceil($bnItems->count() / 2));
    $bnRight = $bnItems->slice($bnLeft->count());
    $bnMoreOn = $bnMore->firstWhere('on', true);
@endphp

@php($bnPill = fn ($on) => 'ax-bnav__i' . ($on ? ' is-on' : ''))
<nav class="ax-bnav" id="axBnav" aria-label="Bottom navigation">
    {{-- full menu: every sidebar group, its links fold out underneath, one group at a time --}}
    <div class="ax-bnav__dd ax-bnav__dd--all">
        <button type="button" class="ax-bnav__i ax-bnav__i--round" data-ax-bnav="axBnavAll" title="All menus" aria-label="All menus" aria-haspopup="true" aria-expanded="false" aria-controls="axBnavAll"><x-admin.icon name="menu" /></button>
        <div class="ax-bnav__pop" id="axBnavAll" hidden>
            <p class="ax-bnav__h"><x-admin.icon name="layout-grid" />All menus<button type="button" class="ax-bnav__x" data-ax-bnav-close aria-label="Close"><x-admin.icon name="x" /></button></p>
            @foreach($bnModules as $m)
                @if($m['subs']->isEmpty())
                    <a href="{{ $m['url'] }}" class="ax-bnav__g {{ $m['on'] ? 'is-on' : '' }}" @if($m['on']) aria-current="page" @endif><span class="ax-bnav__gi"><x-admin.icon :name="$m['icon']" /></span><span class="ax-bnav__gt">{{ $m['name'] }}</span></a>
                @else
                    <div class="ax-bnav__grp {{ $m['on'] ? 'is-open' : '' }}">
                        <button type="button" class="ax-bnav__g" aria-expanded="{{ $m['on'] ? 'true' : 'false' }}"><span class="ax-bnav__gi"><x-admin.icon :name="$m['icon']" /></span><span class="ax-bnav__gt">{{ $m['name'] }}</span><x-admin.icon name="chevron-down" class="ax-bnav__chev" /></button>
                        <div class="ax-bnav__kids">
                            @foreach($m['subs'] as $it)
                                <a href="{{ $it['url'] }}" class="ax-bnav__link {{ $it['on'] ? 'is-on' : '' }}" @if($it['on']) aria-current="page" @endif>{{ $it['name'] }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
    <i class="ax-bnav__sep" aria-hidden="true"></i>

    @if($bnHome)
        <a href="{{ $bnHome['url'] }}" class="{{ $bnPill($bnHome['on']) }} ax-bnav__i--ico" title="Dashboard" aria-label="Dashboard" @if($bnHome['on']) aria-current="page" @endif><x-admin.icon name="layout-dashboard" /></a>
    @endif
    @foreach($bnLeft as $it)
        <a href="{{ $it['url'] }}" class="{{ $bnPill($it['on']) }}" @if($it['on']) aria-current="page" @endif><x-admin.icon :name="$it['icon']" /><span>{{ $it['name'] }}</span></a>
    @endforeach
    @if($bnLibrary)
        <a href="{{ $bnLibrary['url'] }}" class="{{ $bnPill($bnLibrary['on']) }} ax-bnav__i--main" title="Libraries" aria-label="Libraries" @if($bnLibrary['on']) aria-current="page" @endif><x-admin.icon name="library" /></a>
    @endif
    @foreach($bnRight as $it)
        <a href="{{ $it['url'] }}" class="{{ $bnPill($it['on']) }}" @if($it['on']) aria-current="page" @endif><x-admin.icon :name="$it['icon']" /><span>{{ $it['name'] }}</span></a>
    @endforeach

    @if($bnMore->isNotEmpty())
        <i class="ax-bnav__sep" aria-hidden="true"></i>
        <div class="ax-bnav__dd">
            <button type="button" class="ax-bnav__i ax-bnav__i--round {{ $bnMoreOn ? 'has-on' : '' }}" data-ax-bnav="axBnavMore" title="More · {{ $bnOpen['name'] }}" aria-label="More: {{ $bnOpen['name'] }}" aria-haspopup="true" aria-expanded="false" aria-controls="axBnavMore"><x-admin.icon name="ellipsis" /></button>
            <div class="ax-bnav__pop" id="axBnavMore" hidden>
                <p class="ax-bnav__h"><x-admin.icon :name="$bnOpen['icon']" />{{ $bnOpen['name'] }}<button type="button" class="ax-bnav__x" data-ax-bnav-close aria-label="Close"><x-admin.icon name="x" /></button></p>
                @foreach($bnMore as $it)
                    <a href="{{ $it['url'] }}" class="ax-bnav__link {{ $it['on'] ? 'is-on' : '' }}" @if($it['on']) aria-current="page" @endif>{{ $it['name'] }}</a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- tuck the dock away; the round button with two arrows brings it back (remembered in this browser) --}}
    <i class="ax-bnav__sep" aria-hidden="true"></i>
    <button type="button" class="ax-bnav__i ax-bnav__i--round" data-ax-dock-toggle title="Hide navigation" aria-label="Hide navigation" aria-controls="axBnav"><x-admin.icon name="chevron-down" /></button>
</nav>
<button type="button" class="ax-bnav-show" data-ax-dock-toggle title="Show navigation" aria-label="Show navigation" aria-controls="axBnav"><x-admin.icon name="chevron-up" /><x-admin.icon name="chevron-up" /></button>
<script>
(function () { // the two sides differ in width: slide the dock so Library sits in the exact centre on every page
    var nav = document.getElementById('axBnav'), mid = nav.querySelector('.ax-bnav__i--main');
    if (!mid) return;
    function centre() {
        var off = mid.offsetLeft + mid.offsetWidth / 2 - nav.offsetWidth / 2;
        var room = Math.max(0, (window.innerWidth - nav.offsetWidth) / 2 - 80); // stay clear of the support button
        nav.style.marginLeft = -Math.max(-room, Math.min(room, off)) + 'px';
    }
    centre();
    window.addEventListener('resize', centre);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(centre);
})();
</script>
