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
    <a href="javascript:;" class="lp-bnav-i lp-bnav-main noseat_popup {{ $lpDockRoute === 'seat.book' ? 'is-on' : '' }}">
        <x-lb-icon name="armchair" /><span>{{ __('Book seat') }}</span>
    </a>
    @endcan
    @can('has-permission', 'Learner List')
    <a href="{{ route('learners') }}" class="lp-bnav-i {{ $lpDockRoute === 'learners' ? 'is-on' : '' }}" @if($lpDockRoute === 'learners') aria-current="page" @endif>
        <x-lb-icon name="graduation-cap" /><span>{{ __('Learners') }}</span>
    </a>
    @endcan
    @can('has-permission', 'My Transactions')
    <a href="{{ route('library.transaction') }}" class="lp-bnav-i {{ $lpDockRoute === 'library.transaction' ? 'is-on' : '' }}" @if($lpDockRoute === 'library.transaction') aria-current="page" @endif>
        <x-lb-icon name="credit-card" /><span>{{ __('Transactions') }}</span>
    </a>
    @endcan
</nav>
