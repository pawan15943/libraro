{{-- Admin top bar (layouts/admin only). Notification query, dropdown and
     mark-as-read script are copied unchanged from partials/header.blade.php. --}}
<div id="loader">
    <div class="spinner"></div>
</div>
<style>
    @php if( !empty($primary_color)) @endphp :root {
        --c1: {{ $primary_color ? $primary_color : '#151F38' }};
    }
</style>
@php
    $axTopUser = Auth::guard('web')->user() ?? Auth::user();
    $axTopRole = $axTopUser && method_exists($axTopUser, 'getRoleNames') ? ($axTopUser->getRoleNames()->first() ?? 'Admin') : 'Admin';
@endphp

<header class="ax-top">
    <button type="button" class="ax-iconbtn" id="sidebar" aria-label="Toggle menu" title="Toggle menu">
        <x-admin.icon name="panel-left" />
    </button>
    <a class="ax-top__brand" href="{{ Route::has('home') ? route('home') : url('/') }}" aria-label="Libraro home">
        <img src="{{ asset('public/img/libraro-logo.svg') }}" alt="Libraro" width="115" height="28">
    </a>

    {{-- Search: quick links + every sidebar page this admin can open (admin panel only) --}}
    @if(Auth::guard('web')->check())
        <button type="button" class="ax-search" data-ax-search-open aria-haspopup="dialog" aria-controls="axCmd" title="Search (Ctrl+K)">
            <x-admin.icon name="search" />
            <span class="ax-search__text">Search pages and quick links…</span>
            <kbd class="ax-search__kbd" data-ax-kbd>Ctrl K</kbd>
        </button>
    @endif

    <div class="ax-top__right">
        @php
            $authUser = Auth::user() ?? getAuthenticatedUser();
            $unreadNotifications = collect();
            $unreadCount = 0;
            $todayDate = now()->toDateString();
            if ($authUser) {
                $notifQuery = DB::table('notifications')
                    ->where('notifiable_id', $authUser->id)
                    ->whereNull('read_at')
                    ->whereDate('start_date', '<=', $todayDate)
                    ->whereDate('end_date', '>=', $todayDate);

                $unreadNotifications = (clone $notifQuery)
                    ->orderBy('created_at', 'desc')
                    ->take(5)
                    ->get();
                $unreadCount = (clone $notifQuery)->count();
            }
        @endphp

        @if(Auth::guard('web')->check())
            {{-- Light / Dark (navy) / Black. Saved in this browser (admin-ui.js). --}}
            <div class="dropdown ax-theme">
                <button type="button" class="ax-iconbtn" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="Theme" title="Theme">
                    <x-admin.icon name="sun" /><x-admin.icon name="moon" /><x-admin.icon name="contrast" />
                </button>
                <div class="dropdown-menu dropdown-menu-end ax-menu ax-theme__menu" role="group" aria-label="Theme">
                    @foreach(['light' => ['sun', 'Light', 'Light navy'], 'dark' => ['moon', 'Dark', 'Navy'], 'black' => ['contrast', 'Black', 'Full black']] as $axMode => [$axIcon, $axLabel, $axHint])
                        <button type="button" class="ax-menu__item" data-ax-theme="{{ $axMode }}" aria-pressed="false"><x-admin.icon :name="$axIcon" />{{ $axLabel }}<small>{{ $axHint }}</small><x-admin.icon name="check" size="sm" class="ax-theme__tick" /></button>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="libraro-header-notification">
            <div class="dropdown">
                <a class="ax-iconbtn" type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" title="Notifications" aria-label="Notifications{{ $unreadCount > 0 ? ' (' . $unreadCount . ' unread)' : '' }}">
                    <x-admin.icon name="bell" />
                    @if($unreadCount > 0)
                        <span class="ax-iconbtn__dot"></span>
                    @endif
                </a>
                <div class="dropdown-menu dropdown-menu-end notif-dropdown-menu">
                    <!-- Dropdown Header -->
                    <div class="notif-dropdown-header">
                        <div>
                            <h6 class="notif-header-title"><i class="fa-solid fa-bell me-1" style="font-size: 12px;"></i> Notifications</h6>
                            <div class="notif-header-subtitle">
                                {{ $unreadCount > 0 ? $unreadCount . ' unread alert' . ($unreadCount == 1 ? '' : 's') : 'All notifications read' }}
                            </div>
                        </div>
                        @if($unreadCount > 0)
                            <form action="{{ route('notifications.markAllAsRead') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="notif-mark-read-btn">
                                    <i class="fa-solid fa-check-double me-1" style="font-size: 10px;"></i> Mark all read
                                </button>
                            </form>
                        @endif
                    </div>

                    <!-- Scrollable Notifications List -->
                    <div class="notif-list-container">
                        @forelse($unreadNotifications as $n)
                            @php
                                $nData = json_decode($n->data ?? '{}', true);
                            @endphp
                            <a href="{{ $nData['link'] ?? route('list.notification') }}" class="notif-item">
                                <div class="notif-icon-box">
                                    <i class="fa-solid fa-envelope-open-text"></i>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="notif-item-header d-flex align-items-center justify-content-between gap-1">
                                        <div class="notif-title">{{ $nData['title'] ?? 'New Notification' }}</div>
                                        <span class="notif-unread-dot" title="Unread"></span>
                                    </div>
                                    <div class="notif-description">{{ $nData['description'] ?? '' }}</div>
                                    <div class="notif-time">
                                        <i class="fa-regular fa-clock"></i>
                                        <span>{{ \Carbon\Carbon::parse($n->created_at)->diffForHumans() }}</span>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <!-- Empty State -->
                            <div class="notif-empty-box">
                                <div class="notif-empty-icon">
                                    <i class="fa-solid fa-bell-slash"></i>
                                </div>
                                <div class="notif-empty-title">All Caught Up!</div>
                                <div class="notif-empty-text">You have no unread notifications right now.</div>
                            </div>
                        @endforelse
                    </div>

                    <!-- Dropdown Footer -->
                    <div class="notif-dropdown-footer">
                        <a href="{{ route('list.notification') }}" class="notif-footer-link">
                            <span>View All Notifications</span>
                            <i class="fa-solid fa-arrow-right-long" style="font-size: 11px;"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        @if($axTopUser)
        <div class="dropdown">
            <button type="button" class="ax-profile" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="Account menu">
                <x-admin.avatar :name="$axTopUser->name" />
                <span class="ax-profile__name">{{ $axTopUser->name }}</span>
                <x-admin.icon name="chevron-down" size="sm" class="ax-muted" />
            </button>
            <div class="dropdown-menu dropdown-menu-end ax-menu">
                <div class="ax-menu__head">
                    <x-admin.avatar :name="$axTopUser->name" size="lg" />
                    <div style="min-width:0">
                        <div class="ax-h3" style="font-size:14px;line-height:20px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $axTopUser->name }}</div>
                        <div class="ax-small" style="font-size:12px;line-height:16px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $axTopUser->email }}</div>
                        <x-admin.badge tone="teal" style="margin-top:4px">{{ ucwords(str_replace(['-', '_'], ' ', $axTopRole)) }}</x-admin.badge>
                    </div>
                </div>
                @if(Route::has('admin.ui.components') && $axTopUser->hasRole('superadmin'))
                    <a class="ax-menu__item" href="{{ route('admin.ui.components') }}">
                        <x-admin.icon name="component" />
                        UI components
                    </a>
                @endif
                <a class="ax-menu__item" href="{{ route('admin.security') }}">
                    <x-admin.icon name="shield-check" />
                    Login security
                </a>
                <a class="ax-menu__item ax-menu__item--danger" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <x-admin.icon name="log-out" />
                    Logout
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                    @if(Auth::guard('web')->check())<input type="hidden" name="from" value="admin">@endif
                </form>
            </div>
        </div>
        @endif
    </div>
</header>

@if(Auth::guard('web')->check())
    <div class="ax-cmd" id="axCmd" hidden>
        <div class="ax-cmd__backdrop" data-ax-search-close></div>
        <div class="ax-cmd__panel" role="dialog" aria-modal="true" aria-label="Search pages and quick links">
            <div class="ax-cmd__field">
                <x-admin.icon name="search" />
                <input type="text" id="axCmdInput" class="ax-cmd__input" placeholder="Search pages and quick links…" autocomplete="off" spellcheck="false"
                       role="combobox" aria-expanded="true" aria-controls="axCmdList" aria-autocomplete="list">
                <button type="button" class="ax-cmd__esc" data-ax-search-close aria-label="Close search">Esc</button>
            </div>
            <div class="ax-cmd__list" id="axCmdList" role="listbox" aria-label="Results"></div>
            <div class="ax-cmd__foot"><span><kbd>↑</kbd><kbd>↓</kbd> move</span><span><kbd>Enter</kbd> open</span><span><kbd>Esc</kbd> close</span></div>
        </div>
    </div>
    <script type="application/json" id="axCmdData">@json(['sprite' => asset('public/img/admin-icons.svg') . '?v=' . @filemtime(public_path('img/admin-icons.svg')), 'quick' => \App\Support\AdminQuickLinks::groups()])</script>
    <script src="{{ asset('public/js/admin-search.js') }}?v={{ @filemtime(public_path('js/admin-search.js')) }}" defer></script>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.dropdown-item').forEach(function(notificationItem) {
            notificationItem.addEventListener('click', function(e) {
                const notificationId = this.getAttribute('data-notification-id');

                if (notificationId) {
                    fetch('{{ route("notifications.markAsRead") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                notification_id: notificationId
                            })
                        }).then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                console.log('Notification marked as read.');
                            }
                        }).catch(error => console.error('Error:', error));
                }
            });
        });
    });
</script>
