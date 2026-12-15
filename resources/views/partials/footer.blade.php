<div class="footer text-center d-none d-lg-block">© {{date('Y')}} Libraro · All rights reserved · Copying or reverse engineering of this software is not allowed · Made in India for India's libraries</div>
@if(optional(getLibrary())->is_paid == 1 && optional(getLibrary())->status == 1)
{{-- Phone dock. Always the same: Home (icon), Learners, Seat Map, Book (centre), Daily Trxn, Attendance. After them an icon-only
     "More" with the links of the module that is open (the sidebar group of this page, request attribute
     lp.dockModule from partials/library-sidebar) in a sheet above the dock; no module open, no "More". --}}
@php
    $lpMDockMod = request()->attributes->get('lp.dockModule');
    $lpMDockItems = collect($lpMDockMod['items'] ?? [])
        ->reject(fn ($i) => in_array($i['route'], ['library.home', 'seats', 'learners', 'attendance'], true) || !Route::has($i['route']))
        ->values();
    $lpMDockTrxn = request()->routeIs('payment.collection.report') && request('preset') === 'today';
    // learner operation pages (config/panel_dock.php): "Back to Learners" takes the place of "More"
    $lpMDockBack = in_array(Route::currentRouteName(), config('panel_dock.learner_operation_routes', []), true);
    if ($lpMDockBack) {
        $lpMDockItems = collect();
    }
    $lpMDockAtt = Route::has('attendance') && Gate::allows('has-permission', ['Manage Attendence'])
        && !in_array('attendance', \App\Support\FeatureToggles::hiddenRoutes(), true);
@endphp
<div class="mobile-app d-block d-lg-none">
    <ul class="mobile-menu">
        <li class="lp-mdock-ico {{ request()->routeIs('library.home') ? 'active' : '' }}">
            <a href="{{ route('library.home') }}" aria-label="{{ __('Home') }}">
                <x-lb-icon name="house" />
            </a>
        </li>

        <li class="{{ request()->routeIs('learners') ? 'active' : '' }}">
            <a href="{{ route('learners') }}">
                <x-lb-icon name="users-round" />
                <span>{{ __('Learners') }}</span>
            </a>
        </li>

        <li class="{{ request()->routeIs('seats') ? 'active' : '' }}">
            <a href="{{ route('seats') }}">
                <x-lb-icon name="layout-grid" />
                <span>{{ __('Seat Map') }}</span>
            </a>
        </li>

        @can('has-permission', 'Book Seat')
        <li class="lp-dock-main {{ request()->routeIs('seat.book') ? 'active' : '' }}">
            <a href="javascript:;" class="noseat_popup" aria-label="{{ __('Book seat') }}">
                <x-lb-icon name="armchair" />
                <span>{{ __('Book') }}</span>
            </a>
        </li>
        @endcan

        @can('has-permission', 'Manage Report')
        <li class="{{ $lpMDockTrxn ? 'active' : '' }}">
            <a href="{{ route('payment.collection.report', ['preset' => 'today']) }}">
                <x-lb-icon name="credit-card" />
                <span>{{ __('Daily Trxn') }}</span>
            </a>
        </li>
        @endcan

        @if($lpMDockAtt)
        <li class="{{ request()->routeIs('attendance') ? 'active' : '' }}">
            <a href="{{ route('attendance') }}">
                <x-lb-icon name="clipboard-check" />
                <span>{{ __('Attendance') }}</span>
            </a>
        </li>
        @endif

        @if($lpMDockBack)
        <li class="lp-mdock-mod lp-mdock-back">
            <a href="{{ route('learners') }}" aria-label="{{ __('Back to learners') }}">
                <x-lb-icon name="arrow-left" />
            </a>
        </li>
        @endif
        @if($lpMDockItems->isNotEmpty())
        <li class="lp-mdock-mod {{ $lpMDockItems->contains('on', true) ? 'active' : '' }}">
            <a href="javascript:;" id="lpMDockBtn" aria-label="{{ __('More') }}: {{ $lpMDockMod['name'] }}" aria-expanded="false" aria-controls="lpMDockSheet">
                <x-lb-icon name="ellipsis" />
            </a>
        </li>
        @endif
    </ul>

    @if($lpMDockItems->isNotEmpty())
    <div class="lp-mdock-sheet" id="lpMDockSheet" hidden>
        <p class="lp-mdock-h"><x-lb-icon :name="$lpMDockMod['icon']" />{{ $lpMDockMod['name'] }}<button type="button" class="lp-bnav-x" data-lp-close aria-label="{{ __('Close') }}"><x-lb-icon name="x" /></button></p>
        <div class="lp-mdock-grid">
            @foreach($lpMDockItems as $i)
                <a href="{{ route($i['route']) }}" class="{{ $i['on'] ? 'is-on' : '' }}" @if($i['on']) aria-current="page" @endif>{{ $i['label'] }}</a>
            @endforeach
        </div>
    </div>
    <script>
    (function () {
        const btn = document.getElementById('lpMDockBtn'), sheet = document.getElementById('lpMDockSheet');
        if (!btn || !sheet) return;
        const set = (open) => { sheet.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false'); btn.parentNode.classList.toggle('is-open', open); };
        btn.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); set(sheet.hidden); });
        document.addEventListener('click', (e) => { if (!sheet.hidden && !sheet.contains(e.target)) set(false); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') set(false); });
        sheet.querySelector('[data-lp-close]').addEventListener('click', (e) => { e.stopPropagation(); set(false); });
    })();
    </script>
    @endif
</div>
@endif
@include('partials.ai-chat-widget')