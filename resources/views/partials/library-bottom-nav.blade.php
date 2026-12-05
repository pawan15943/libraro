{{-- Desktop: a glass dock with the four most-used pages. It shows only while the left sidebar is
     collapsed (.lp-sb.w-120) and hides again when the sidebar opens — see "Bottom dock" in lb-panel.css.
     Phones keep their own dock (.mobile-app in partials/footer). --}}
@php($lpDockRoute = Route::currentRouteName())
<nav class="lp-bnav" id="lpBottomNav" aria-label="{{ __('Quick navigation') }}">
    <a href="{{ route('library.home') }}" class="lp-bnav-i {{ $lpDockRoute === 'library.home' ? 'is-on' : '' }}" @if($lpDockRoute === 'library.home') aria-current="page" @endif>
        <x-lb-icon name="layout-dashboard" /><span>{{ __('Dashboard') }}</span>
    </a>
    @can('has-permission', 'Seat Booking')
    <a href="{{ route('seats') }}" class="lp-bnav-i {{ $lpDockRoute === 'seats' ? 'is-on' : '' }}" @if($lpDockRoute === 'seats') aria-current="page" @endif>
        <x-lb-icon name="layout-grid" /><span>{{ __('Seat Map') }}</span>
    </a>
    @endcan
    {{-- centre action: opens the same booking popup as the quick rail (learner/script binds .noseat_popup) --}}
    @can('has-permission', 'Book Seat')
    {{-- icon only; the name stays for screen readers and as the tooltip --}}
    <a href="javascript:;" class="lp-bnav-i lp-bnav-main noseat_popup {{ $lpDockRoute === 'seat.book' ? 'is-on' : '' }}" title="{{ __('Book seat') }}" aria-label="{{ __('Book seat') }}">
        <x-lb-icon name="armchair" /><span class="visually-hidden">{{ __('Book seat') }}</span>
    </a>
    @endcan
    @can('has-permission', 'Learner List')
    <a href="{{ route('learners') }}" class="lp-bnav-i {{ $lpDockRoute === 'learners' ? 'is-on' : '' }}" @if($lpDockRoute === 'learners') aria-current="page" @endif>
        <x-lb-icon name="graduation-cap" /><span>{{ __('Learners') }}</span>
    </a>
    @endcan
    {{-- today's learner fee collection (Collections report, "today" preset) --}}
    @can('has-permission', 'Manage Report')
    @php($lpDockTrxn = $lpDockRoute === 'payment.collection.report' && request('preset') === 'today')
    <a href="{{ route('payment.collection.report', ['preset' => 'today']) }}" class="lp-bnav-i {{ $lpDockTrxn ? 'is-on' : '' }}" @if($lpDockTrxn) aria-current="page" @endif>
        <x-lb-icon name="credit-card" /><span>{{ __('Daily Trxn') }}</span>
    </a>
    @endcan
</nav>
