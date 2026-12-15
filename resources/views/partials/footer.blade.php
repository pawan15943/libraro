<div class="footer text-center d-none d-lg-block">© {{date('Y')}} Libraro · All rights reserved · Copying or reverse engineering of this software is not allowed · Made in India for India's libraries</div>
@if(optional(getLibrary())->is_paid == 1 && optional(getLibrary())->status == 1)
{{-- Phone dock: Home, Search, Book (centre), Members, Seat Map --}}
<div class="mobile-app d-block d-lg-none">
    <ul class="mobile-menu">
        <li class="{{ request()->routeIs('library.home') ? 'active' : '' }}">
            <a href="{{ route('library.home') }}">
                <x-lb-icon name="house" />
                <span>{{ __('Home') }}</span>
            </a>
        </li>

        @can('has-permission', 'Search Learner')
        <li class="{{ request()->routeIs('learner.search') ? 'active' : '' }}">
            <a href="{{ route('learner.search') }}">
                <x-lb-icon name="search" />
                <span>{{ __('Search') }}</span>
            </a>
        </li>
        @endcan

        @can('has-permission', 'Book Seat')
        <li class="lp-dock-main {{ request()->routeIs('seat.book') ? 'active' : '' }}">
            <a href="javascript:;" class="noseat_popup" aria-label="{{ __('Book seat') }}">
                <x-lb-icon name="armchair" />
                <span>{{ __('Book') }}</span>
            </a>
        </li>
        @endcan

        <li class="{{ request()->routeIs('learners') ? 'active' : '' }}">
            <a href="{{ route('learners') }}">
                <x-lb-icon name="users-round" />
                <span>{{ __('Members') }}</span>
            </a>
        </li>

        <li class="{{ request()->routeIs('seats') ? 'active' : '' }}">
            <a href="{{ route('seats') }}">
                <x-lb-icon name="layout-grid" />
                <span>{{ __('Seat Map') }}</span>
            </a>
        </li>
    </ul>
</div>
@endif
@include('partials.ai-chat-widget')