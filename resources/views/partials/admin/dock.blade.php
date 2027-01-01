{{-- Mobile bottom dock (≤767px). Only shortcuts the user is allowed to open; "Menu" opens the full sidebar drawer. --}}
@php
    $axRoute = \App\Support\AdminMenuUi::activeRoute(Route::currentRouteName());
    $axDock = collect([
        ['route' => 'home',      'perm' => 'view-dashboard',   'icon' => 'layout-dashboard', 'label' => 'Home',      'match' => ['home']],
        ['route' => 'library',   'perm' => 'manage-libraries', 'icon' => 'building-2',       'label' => 'Libraries', 'match' => ['library', 'library.show', 'library.create']],
        ['route' => 'crm.queue', 'perm' => 'crm-view-leads',   'icon' => 'headset',          'label' => 'CRM',       'match' => ['crm.*']],
        ['route' => 'blogs',     'perm' => 'manage-blogs',     'icon' => 'pen-line',         'label' => 'Blog',      'match' => ['blogs', 'blog.*']],
    ])->filter(fn ($i) => Route::has($i['route']) && Gate::allows('has-permission', [$i['perm']]))->take(4);
@endphp
<nav class="ax-dock" aria-label="Quick navigation">
    @foreach($axDock as $item)
        @php($on = request()->routeIs(...$item['match']))
        <a href="{{ route($item['route']) }}" class="ax-dock__item {{ $on ? 'is-active' : '' }}" @if($on) aria-current="page" @endif>
            <span class="ax-dock__icon"><x-admin.icon :name="$item['icon']" /></span>
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
    <button type="button" class="ax-dock__item" data-ax-toggle="sidebar" aria-label="Open full menu">
        <span class="ax-dock__icon"><x-admin.icon name="layout-grid" /></span>
        <span>Menu</span>
    </button>
</nav>
