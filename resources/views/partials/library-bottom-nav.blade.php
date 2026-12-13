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
                <p class="lp-bnav-menu-h"><x-lb-icon :name="$lpDockMod['icon']" />{{ $lpDockMod['name'] }}</p>
                @foreach($lpDockItems as $i)
                    <a href="{{ route($i['route']) }}" role="menuitem" class="{{ $i['on'] ? 'is-on' : '' }}" @if($i['on']) aria-current="page" @endif>{{ $i['label'] }}</a>
                @endforeach
            </div>
        </div>
        <script>
        (function () {
            const dd = document.querySelector('#lpBottomNav .lp-bnav-dd');
            if (!dd) return;
            const btn = dd.querySelector('.lp-bnav-more'), menu = dd.querySelector('.lp-bnav-menu');
            const set = (open) => { menu.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false'); dd.classList.toggle('is-open', open); };
            btn.addEventListener('click', (e) => { e.stopPropagation(); set(menu.hidden); });
            document.addEventListener('click', (e) => { if (!dd.contains(e.target)) set(false); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !menu.hidden) { set(false); btn.focus(); } });
        })();
        </script>
    @endif
</nav>
