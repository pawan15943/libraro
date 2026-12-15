{{-- Desktop: a glass dock. It shows only while the left sidebar is collapsed (.lp-sb.w-120) and hides again when
     the sidebar opens — see "Bottom dock" in lb-panel.css. Phones keep their own dock (.mobile-app in partials/footer).
     Always the same: Dashboard (icon), Learners, Seat Map, Book seat (centre icon), Daily Trxn, Attendance. After them an icon-only
     "More" button with the links of the module that is open (the sidebar group of this page, set by
     partials/library-sidebar as request attribute lp.dockModule); no module open, no "More". On learner operation
     pages (config/panel_dock.php) a "Back to Learners" icon takes its place. --}}
@php
    $lpDockRoute = Route::currentRouteName();
    $lpDockTrxn = $lpDockRoute === 'payment.collection.report' && request('preset') === 'today';
    // Attendance: the panel's attendance page (sidebar Attendance → Manual), unless the owner switched attendance off
    $lpDockAtt = Route::has('attendance') && Gate::allows('has-permission', ['Manage Attendence'])
        && !in_array('attendance', \App\Support\FeatureToggles::hiddenRoutes(), true);
    $lpNavTree = request()->attributes->get('lp.navTree', []);
    $lpDockMod = request()->attributes->get('lp.dockModule');
    $lpDockItems = collect($lpDockMod['items'] ?? [])
        ->reject(fn ($i) => in_array($i['route'], ['library.home', 'seats', 'learners', 'attendance'], true) || !Route::has($i['route']))
        ->values();
    // learner operation pages (config/panel_dock.php): "Back to Learners" takes the place of "More"
    $lpDockBack = in_array($lpDockRoute, config('panel_dock.learner_operation_routes', []), true);
    if ($lpDockBack) {
        $lpDockItems = collect();
    }
@endphp
<nav class="lp-bnav" id="lpBottomNav" aria-label="{{ __('Quick navigation') }}">
    {{-- full menu: every sidebar group the viewer can open, its links fold out underneath (accordion) --}}
    @if($lpNavTree)
    <div class="lp-bnav-dd lp-bnav-nav">
        <button type="button" class="lp-bnav-i lp-bnav-more lp-bnav-navbtn" title="{{ __('All menus') }}" aria-label="{{ __('All menus') }}" aria-expanded="false" aria-haspopup="true" aria-controls="lpBnavNav">
            <x-lb-icon name="menu" />
        </button>
        <div class="lp-bnav-menu lp-bnav-tree" id="lpBnavNav" role="menu" hidden>
            <div class="lp-bt-top">
                <p class="lp-bnav-menu-h"><x-lb-icon name="list-tree" />{{ __('All menus') }}<button type="button" class="lp-bnav-x" data-lp-close aria-label="{{ __('Close') }}"><x-lb-icon name="x" /></button></p>
            </div>
            <div class="lp-bt-list">
                @foreach($lpNavTree as $g)
                    @if(empty($g['items']))
                        @if($g['route'] && Route::has($g['route']))
                        <a href="{{ route($g['route']) }}" role="menuitem" class="lp-bt-g {{ $g['on'] ? 'is-on' : '' }}" data-q="{{ mb_strtolower($g['name'] . ' ' . $g['en']) }}" data-grp="" data-ic="{{ $g['icon'] }}"><span class="lp-bt-ic"><x-lb-icon :name="$g['icon']" /></span><span class="lp-bt-t">{{ $g['name'] }}</span></a>
                        @endif
                    @else
                        <div class="lp-bt-grp {{ $g['on'] ? 'is-open' : '' }}">
                            <button type="button" class="lp-bt-g {{ $g['on'] ? 'is-cur' : '' }}" aria-expanded="{{ $g['on'] ? 'true' : 'false' }}">
                                <span class="lp-bt-ic"><x-lb-icon :name="$g['icon']" /></span><span class="lp-bt-t">{{ $g['name'] }}</span><x-lb-icon name="chevron-down" class="lp-bt-chev" />
                            </button>
                            <div class="lp-bt-kids">
                                @foreach($g['items'] as $i)
                                    @if(Route::has($i['route']))
                                    <a href="{{ route($i['route']) }}" role="menuitem" class="{{ $i['on'] ? 'is-on' : '' }}" @if($i['on']) aria-current="page" @endif
                                       data-q="{{ mb_strtolower($i['label'] . ' ' . $i['en'] . ' ' . $g['name'] . ' ' . $g['en']) }}" data-grp="{{ $g['name'] }}" data-ic="{{ $g['icon'] }}">{{ $i['label'] }}</a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
    <span class="lp-bnav-sep" aria-hidden="true"></span>
    @endif
    {{-- icon only; the name stays for screen readers and as the tooltip --}}
    <a href="{{ route('library.home') }}" class="lp-bnav-i lp-bnav-ico {{ $lpDockRoute === 'library.home' ? 'is-on' : '' }}" title="{{ __('Dashboard') }}" aria-label="{{ __('Dashboard') }}" @if($lpDockRoute === 'library.home') aria-current="page" @endif>
        <x-lb-icon name="layout-dashboard" />
    </a>
    @can('has-permission', 'Learner List')
    <a href="{{ route('learners') }}" class="lp-bnav-i {{ $lpDockRoute === 'learners' ? 'is-on' : '' }}" @if($lpDockRoute === 'learners') aria-current="page" @endif>
        <x-lb-icon name="graduation-cap" /><span>{{ __('Learners') }}</span>
    </a>
    @endcan
    @can('has-permission', 'Seat Booking')
    <a href="{{ route('seats') }}" class="lp-bnav-i {{ $lpDockRoute === 'seats' ? 'is-on' : '' }}" @if($lpDockRoute === 'seats') aria-current="page" @endif>
        <x-lb-icon name="layout-grid" /><span>{{ __('Seat Map') }}</span>
    </a>
    @endcan
    {{-- centre action: opens the same booking popup as the quick rail (learner/script binds .noseat_popup) --}}
    @can('has-permission', 'Book Seat')
    <a href="javascript:;" class="lp-bnav-i lp-bnav-main noseat_popup {{ $lpDockRoute === 'seat.book' ? 'is-on' : '' }}" title="{{ __('Book seat') }}" aria-label="{{ __('Book seat') }}">
        <x-lb-icon name="armchair" /><span class="visually-hidden">{{ __('Book seat') }}</span>
    </a>
    @endcan
    {{-- today's learner fee collection (Collections report, "today" preset) --}}
    @can('has-permission', 'Manage Report')
    <a href="{{ route('payment.collection.report', ['preset' => 'today']) }}" class="lp-bnav-i {{ $lpDockTrxn ? 'is-on' : '' }}" @if($lpDockTrxn) aria-current="page" @endif>
        <x-lb-icon name="credit-card" /><span>{{ __('Daily Trxn') }}</span>
    </a>
    @endcan
    @if($lpDockAtt)
    <a href="{{ route('attendance') }}" class="lp-bnav-i {{ $lpDockRoute === 'attendance' ? 'is-on' : '' }}" @if($lpDockRoute === 'attendance') aria-current="page" @endif>
        <x-lb-icon name="clipboard-check" /><span>{{ __('Attendance') }}</span>
    </a>
    @endif

    @if($lpDockBack)
        <span class="lp-bnav-sep" aria-hidden="true"></span>
        <a href="{{ route('learners') }}" class="lp-bnav-i lp-bnav-more lp-bnav-back" title="{{ __('Back to learners') }}" aria-label="{{ __('Back to learners') }}">
            <x-lb-icon name="arrow-left" />
        </a>
    @endif
    @if($lpDockItems->isNotEmpty())
        <span class="lp-bnav-sep" aria-hidden="true"></span>
        <div class="lp-bnav-dd">
            <button type="button" class="lp-bnav-i lp-bnav-more {{ $lpDockItems->contains('on', true) ? 'has-on' : '' }}" title="{{ __('More') }} · {{ $lpDockMod['name'] }}"
                    aria-label="{{ __('More') }}: {{ $lpDockMod['name'] }}" aria-expanded="false" aria-haspopup="true" aria-controls="lpBnavMenu">
                <x-lb-icon name="ellipsis" />
            </button>
            <div class="lp-bnav-menu" id="lpBnavMenu" role="menu" hidden>
                <p class="lp-bnav-menu-h"><x-lb-icon :name="$lpDockMod['icon']" />{{ $lpDockMod['name'] }}<button type="button" class="lp-bnav-x" data-lp-close aria-label="{{ __('Close') }}"><x-lb-icon name="x" /></button></p>
                @foreach($lpDockItems as $i)
                    <a href="{{ route($i['route']) }}" role="menuitem" class="{{ $i['on'] ? 'is-on' : '' }}" @if($i['on']) aria-current="page" @endif>{{ $i['label'] }}</a>
                @endforeach
            </div>
        </div>
    @endif
    {{-- right-most: tuck the dock away; a double-up arrow (.lp-bnav-show) brings it back. Remembered per browser. --}}
    <span class="lp-bnav-sep" aria-hidden="true"></span>
    <button type="button" class="lp-bnav-i lp-bnav-more lp-bnav-hide" data-lp-dock-toggle title="{{ __('Hide navigation') }}" aria-label="{{ __('Hide navigation') }}" aria-controls="lpBottomNav">
        <x-lb-icon name="chevron-down" />
    </button>
</nav>
<button type="button" class="lp-bnav-show" data-lp-dock-toggle title="{{ __('Show navigation') }}" aria-label="{{ __('Show navigation') }}" aria-controls="lpBottomNav">
    <span class="lp-bnav-show-arr" aria-hidden="true"><x-lb-icon name="chevron-up" /><x-lb-icon name="chevron-up" /></span>
</button>
<script>
(function () {
    // hidden dock: set before paint so it doesn't flash in and slide away
    const root = document.documentElement, KEY = 'lpDockHidden';
    try { root.classList.toggle('lp-dock-off', localStorage.getItem(KEY) === '1'); } catch (e) {}
    document.querySelectorAll('[data-lp-dock-toggle]').forEach((b) => b.addEventListener('click', () => {
        const off = !root.classList.contains('lp-dock-off');
        root.classList.toggle('lp-dock-off', off);
        try { localStorage.setItem(KEY, off ? '1' : '0'); } catch (e) {}
        document.querySelectorAll('#lpBottomNav .lp-bnav-dd').forEach((dd) => { const m = dd.querySelector(':scope > .lp-bnav-menu'); if (m) m.hidden = true; dd.classList.remove('is-open'); });
        const next = document.querySelector(off ? '.lp-bnav-show' : '.lp-bnav-hide');
        if (next) setTimeout(() => next.focus({ preventScroll: true }), 50);
    }));
    // dock pop-ups ("…" module links, full menu): one open at a time, close on outside click / Esc
    const dds = document.querySelectorAll('#lpBottomNav .lp-bnav-dd');
    const set = (dd, open) => {
        const btn = dd.querySelector(':scope > .lp-bnav-more'), menu = dd.querySelector(':scope > .lp-bnav-menu');
        menu.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false'); dd.classList.toggle('is-open', open);
    };
    dds.forEach((dd) => {
        dd.querySelector(':scope > .lp-bnav-more').addEventListener('click', (e) => {
            e.stopPropagation();
            const open = dd.querySelector(':scope > .lp-bnav-menu').hidden;
            dds.forEach((o) => set(o, false));
            set(dd, open);
        });
    });
    document.addEventListener('click', (e) => dds.forEach((dd) => { if (!dd.contains(e.target)) set(dd, false); }));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') dds.forEach((dd) => set(dd, false)); });
    dds.forEach((dd) => dd.querySelectorAll('[data-lp-close]').forEach((x) => x.addEventListener('click', (e) => {
        e.stopPropagation(); set(dd, false); dd.querySelector(':scope > .lp-bnav-more').focus();
    })));
    // full menu: a group folds its links out, one group at a time
    document.querySelectorAll('#lpBnavNav .lp-bt-grp > .lp-bt-g').forEach((b) => b.addEventListener('click', () => {
        const grp = b.parentNode, open = !grp.classList.contains('is-open');
        grp.parentNode.querySelectorAll('.lp-bt-grp.is-open').forEach((g) => { g.classList.remove('is-open'); g.firstElementChild.setAttribute('aria-expanded', 'false'); });
        grp.classList.toggle('is-open', open); b.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) setTimeout(() => grp.scrollIntoView({ block: 'nearest', behavior: 'smooth' }), 60);
    }));
})();
</script>
