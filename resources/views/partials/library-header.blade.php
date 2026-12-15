@php
$user = getAuthenticatedUser();
$isLibraryActiveAndSetup = (($checkSub ?? false) && ($ispaid ?? false) && ($isProfile ?? false) && ($iscomp ?? false) && ($isBranch ?? false)) || ($is_renew_comp ?? false);
@endphp

@if(!empty($primary_color))
<style>
    :root {
        --c1: {{ $primary_color ? $primary_color : '#151F38'}} ;
        --lp-brand: {{ $primary_color ? $primary_color : '#1d3c86'}};
    }
</style>
@else
<style>
    :root {
        --c1: #151F38;
    }
</style>
@endif

<!-- Expiry Warning -->
<div class="modal" id="planExpiryModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content lp-expiry">
            <div class="modal-body">
                <button type="button" class="btn-close align-self-right" data-bs-dismiss="modal" aria-label="Close"></button>
                <span class="lp-expiry-ic"><x-lb-icon name="clock-alert" /></span>
                @php $lpDays = fn ($n) => trans_choice(':count day|:count days', $n, ['count' => $n]); @endphp
                @if(isset($librarydiffInDays) && $librarydiffInDays > 0)
                    <h5>{{ __('Plan ends in :days', ['days' => $lpDays($librarydiffInDays)]) }}</h5>
                    <p>{{ __('Your library plan will expire in :days. Please consider renewing your plan!', ['days' => $lpDays($librarydiffInDays)]) }}</p>
                @elseif(isset($librarydiffInDays) && $librarydiffInDays == 0)
                    <h5>{{ __('Plan ends today') }}</h5>
                    <p>{{ __('Your library plan expires today. Please consider renewing your plan!') }}</p>
                @elseif(isset($inExtension_lib) && $inExtension_lib && $diffInExtensionDays > 0)
                    <h5>{{ __('Extension active') }}</h5>
                    <p>{{ __('Your plan has expired. Your extension of :ext is active and will end in :days.', ['ext' => $lpDays($lib_extenday), 'days' => $lpDays($diffInExtensionDays)]) }}</p>
                @elseif(isset($inExtension_lib) && $inExtension_lib && $diffInExtensionDays == 0)
                    <h5>{{ __('Extension ends today') }}</h5>
                    <p>{{ __('Your plan has expired. Your extension of :ext ends today. Please renew your plan to avoid deactivation.', ['ext' => $lpDays($lib_extenday)]) }}</p>
                @else
                    <h5>{{ __('Plan expired') }}</h5>
                    <p>{{ __('Your library plan and extension expired :days ago. Please renew your plan to regain access.', ['days' => $lpDays(abs($diffInExtensionDays))]) }}</p>
                @endif

                <a href="{{ route('subscriptions.choosePlan', ['action' => 'renew']) }}" class="lp-btn w-100">{{ __('Renew your subscription') }}</a>
            </div>
        </div>
    </div>
</div>
<!-- Expiry Warning Ends -->

@php
    $lpLib = getLibrary();
    $lpPlanName = optional(optional($lpLib)->subscription)->name;
    $lpPlanName = $lpPlanName ? __(':name plan', ['name' => preg_replace('/\s*plan$/i', '', $lpPlanName)]) : __('Your plan');
    $lpD = fn ($n) => trans_choice(':count day|:count days', $n, ['count' => $n]);
    $lpIsPlanExpired = (!$inExtension_lib && (!empty($is_expire) || empty($is_renew_comp) || empty($checkSub) || optional($lpLib)->status != 1 || optional($lpLib)->is_paid != 1));

    // Plan status pill (same conditions as before, new look)
    $lpPill = null;
    if ($librarydiffInDays > 0) {
        $lpPill = ['tone' => $librarydiffInDays <= 5 ? 'warn' : 'ok', 'tag' => __('Active'), 'text' => __(':days left', ['days' => $lpD($librarydiffInDays)]), 'fill' => max(6, min(100, round($librarydiffInDays / 30 * 100)))];
    } elseif (isset($librarydiffInDays) && $user && !$is_renew && $anyTranLib) {
        if ($librarydiffInDays == 0) {
            $lpPill = ['tone' => 'warn', 'tag' => __('Today'), 'text' => __('Plan expires today'), 'fill' => 4];
        } elseif ($inExtension_lib && $diffInExtensionDays > 0) {
            $lpPill = ['tone' => 'warn', 'tag' => __('Extension'), 'text' => __(':days left', ['days' => $lpD($diffInExtensionDays)]), 'fill' => 4];
        } elseif ($inExtension_lib && $diffInExtensionDays == 0) {
            $lpPill = ['tone' => 'bad', 'tag' => __('Extension'), 'text' => __('Ends today'), 'fill' => 2];
        } else {
            $lpPill = ['tone' => 'bad', 'tag' => __('Expired'), 'text' => __(':days ago', ['days' => $lpD(abs($librarydiffInDays))]), 'fill' => 0];
        }
    } elseif (isset($upcomingdiffInDays) && $user && $is_renew) {
        if ($upcomingdiffInDays > 0) {
            $lpPill = ['tone' => 'ok', 'tag' => __('Upcoming'), 'text' => __('Starts in :days', ['days' => $lpD($upcomingdiffInDays)]), 'fill' => 100];
        }
    }
    $lpPillHref = Auth::guard('library')->check() ? route('library.myplan') : 'javascript:;';
    $lpShowPlanActions = (($librarydiffInDays <= 5 || $inExtension_lib || $is_expire) && !$is_renew && $anyTranLib);
    $libHeaderType = (int) (optional($lpLib)->library_type ?? 1);
    $lpBranch = getBranch();
    $lpHasQr = !$lpIsPlanExpired && $lpBranch?->uuid && $lpBranch?->upi_id && $user && $user->can('has-permission', 'QR Seat Booking');
@endphp

<div class="header libraro-main-header lp-top">
    @if($isLibraryActiveAndSetup)
    <button type="button" class="lp-ibtn" id="sidebar" title="{{ __('Show or hide menu') }}" aria-label="{{ __('Show or hide menu') }}" aria-controls="lpSidebar">
        <x-lb-icon name="panel-left-close" class="lp-show-d lp-hide-m" />
        <x-lb-icon name="menu" class="lp-show-m" />
    </button>
    @endif

    @if(countBranch() > 0 && !$lpIsPlanExpired)
        @php
            $lpCur = collect($branches ?? [])->firstWhere('id', $user->current_branch);
            $lpCurName = $lpCur ? (trim($lpCur->display_name) !== '' ? $lpCur->display_name : $lpCur->name) : __('Select branch');
        @endphp
        <div class="lp-branch dropdown libraro-branch-switcher">
            <button type="button" data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('Switch branch') }}">
                <span class="lp-branch-ic"><x-lb-icon name="building" /></span>
                <span class="lp-branch-t"><small>{{ __('Branch') }}</small><b>{{ $lpCurName }}</b></span>
                <x-lb-icon name="chevrons-up-down" />
            </button>
            <form action="{{ route('branch.switch') }}" method="POST" id="branchSwitchForm" class="dropdown-menu lp-menu">
                @csrf
                {{-- noLoader: main-scripts.js disables the form's first submit button on submit; a disabled
                     clicked button drops its name/value, so branch_id never reached the server. --}}
                @foreach($branches as $b)
                    @php $bName = trim($b->display_name) !== '' ? $b->display_name : $b->name; $on = $user->current_branch == $b->id; @endphp
                    <button type="{{ $on ? 'button' : 'submit' }}" name="branch_id" value="{{ $b->id }}" class="lp-mi noLoader {{ $on ? 'is-on' : '' }}">
                        <x-lb-icon name="building" />
                        <span style="flex:1;min-width:0">{{ $bName }}</span>
                        @if($on)<x-lb-icon name="check" />@endif
                    </button>
                @endforeach
                @if(Auth::guard('library')->check() && Route::has('branch.list'))
                <hr>
                <a href="{{ route('branch.list') }}" class="lp-mi" style="color:var(--lp-acc-ink)"><x-lb-icon name="circle-plus" />{{ __('Manage branches') }}</a>
                @endif
            </form>
        </div>
    @endif

    {{-- Menu search (command palette, Ctrl/⌘ K or "/"): every page the viewer may open — the sidebar's own tree,
         shared by partials/library-sidebar as request attribute lp.navTree (that partial renders before this one). --}}
    @php
        $lpCmdItems = [];
        foreach (request()->attributes->get('lp.navTree', []) as $g) {
            $lpCmdKids = empty($g['items']) ? [['label' => $g['name'], 'en' => $g['en'], 'route' => $g['route'], 'on' => $g['on'], 'top' => true]] : $g['items'];
            foreach ($lpCmdKids as $i) {
                if (!$i['route'] || !Route::has($i['route'])) {
                    continue;
                }
                $lpCmdUrl = route($i['route']);
                if (isset($lpCmdItems[$lpCmdUrl])) {
                    continue;
                }
                $lpCmdTop = !empty($i['top']);
                $lpCmdItems[$lpCmdUrl] = [
                    't' => $i['label'], 'g' => $lpCmdTop ? '' : $g['name'], 'ic' => $g['icon'], 'u' => $lpCmdUrl, 'r' => $i['route'], 'on' => (bool) $i['on'],
                    'q' => mb_strtolower($i['label'] . ' ' . $i['en'] . ($lpCmdTop ? '' : ' ' . $g['name'] . ' ' . $g['en'])),
                ];
            }
        }
        // Reports is one sidebar link; its report pages (config/panel_dock.php) are searchable on their own,
        // plus "Daily Trxn" (today's collections, as on the bottom dock)
        if (collect($lpCmdItems)->contains('r', 'reports.hub')) {
            $lpCmdHidden = \App\Support\FeatureToggles::hiddenRoutes();
            $lpCmdRpt = __('Reports');
            $lpCmdExtra = [['payment.collection.report', 'Manage Report', 'Daily Trxn', ['preset' => 'today']]];
            foreach (array_merge($lpCmdExtra, config('panel_dock.reports', [])) as $r) {
                if (!Route::has($r[0]) || in_array($r[0], $lpCmdHidden, true) || !Gate::allows('has-permission', [$r[1]])) {
                    continue;
                }
                $lpCmdUrl = route($r[0], $r[3] ?? []);
                if (isset($lpCmdItems[$lpCmdUrl])) {
                    continue;
                }
                $lpCmdItems[$lpCmdUrl] = [
                    't' => __($r[2]), 'g' => $lpCmdRpt, 'ic' => 'chart-column', 'u' => $lpCmdUrl, 'r' => isset($r[3]) ? 'daily.trxn' : $r[0],
                    'on' => isset($r[3]) ? (Route::currentRouteName() === $r[0] && request('preset') === 'today') : (Route::currentRouteName() === $r[0] && request('preset') !== 'today'),
                    'q' => mb_strtolower(__($r[2]) . ' ' . $r[2] . ' ' . $lpCmdRpt . ' reports'),
                ];
            }
        }
        // the everyday pages carry their own icon (the dock's), not their module's
        $lpCmdIcons = ['library.home' => 'layout-dashboard', 'learners' => 'graduation-cap', 'seats' => 'layout-grid', 'attendance' => 'clipboard-check',
            'daily.trxn' => 'credit-card', 'reports.hub' => 'chart-column', 'library-users.index' => 'users-round', 'staff.attendance.my' => 'calendar-check', 'add.expense.list' => 'wallet'];
        foreach ($lpCmdItems as &$lpCmdI) {
            $lpCmdI['ic'] = $lpCmdIcons[$lpCmdI['r']] ?? $lpCmdI['ic'];
        }
        unset($lpCmdI);
        // report pages sit right after the Reports link
        [$lpCmdRp, $lpCmdRest] = collect($lpCmdItems)->partition(fn ($i) => $i['g'] !== '' && $i['g'] === ($lpCmdRpt ?? null));
        $lpCmdItems = $lpCmdRest->flatMap(fn ($i) => $i['r'] === 'reports.hub' ? array_merge([$i], $lpCmdRp->values()->all()) : [$i])->values()->all();
        // shown before anything is typed: the everyday pages, in this order, if the viewer has them
        $lpCmdPick = ['learners', 'seats', 'daily.trxn', 'attendance', 'reports.hub', 'staff.attendance.my', 'library-users.index', 'add.expense.list'];
        $lpCmdSugg = collect($lpCmdItems)->filter(fn ($i) => in_array($i['r'], $lpCmdPick, true))
            ->sortBy(fn ($i) => array_search($i['r'], $lpCmdPick, true))->pluck('u')->take(6)->values()->all();
    @endphp
    <div class="lp-top-spacer lp-top-mid">
        @if($lpCmdItems)
        <button type="button" class="lp-cmdk-pill" id="lpCmdkBtn" aria-haspopup="dialog" aria-controls="lpCmdk" title="{{ __('Search menus…') }}" aria-label="{{ __('Search menus…') }}">
            <x-lb-icon name="search" />
            <span class="lp-cmdk-ph">{{ __('Search menus…') }}</span>
            <kbd class="lp-cmdk-kbd" data-lp-kbd>Ctrl K</kbd>
        </button>
        @endif
    </div>
    @if($lpCmdItems)
    <div class="lp-cmdk" id="lpCmdk" role="dialog" aria-modal="true" aria-label="{{ __('Search menus…') }}" hidden>
        <div class="lp-cmdk-box">
            <label class="lp-cmdk-in">
                <x-lb-icon name="search" />
                <input type="text" id="lpCmdkQ" placeholder="{{ __('Search menus…') }}" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="true" aria-controls="lpCmdkList" aria-autocomplete="list">
                <button type="button" class="lp-cmdk-esc" data-lp-cmdk-close aria-label="{{ __('Close') }}">Esc</button>
            </label>
            <div class="lp-cmdk-list" id="lpCmdkList" role="listbox"></div>
            <p class="lp-cmdk-none" hidden><x-lb-icon name="search" />{{ __('No menu matches') }}</p>
            <div class="lp-cmdk-foot" aria-hidden="true">
                <span><kbd>↑</kbd><kbd>↓</kbd>{{ __('Navigate') }}</span>
                <span><kbd>↵</kbd>{{ __('Open') }}</span>
                <span><kbd>Esc</kbd>{{ __('Close') }}</span>
            </div>
        </div>
    </div>
    <script>
    (function () {
        const items = @json($lpCmdItems), sugg = @json($lpCmdSugg);
        const T = {!! json_encode(['sugg' => __('Suggestions'), 'recent' => __('Recently opened'), 'all' => __('All menus'), 'clear' => __('Clear')], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!};
        const ov = document.getElementById('lpCmdk'), pill = document.getElementById('lpCmdkBtn');
        // the header is sticky with a backdrop blur, which would trap a fixed overlay inside it
        document.body.appendChild(ov);
        const q = document.getElementById('lpCmdkQ'), list = document.getElementById('lpCmdkList'), none = ov.querySelector('.lp-cmdk-none');
        const sprite = ov.querySelector('use').getAttribute('href').split('#')[0];
        const byUrl = new Map(items.map((i) => [i.u, i]));
        const KEY = 'lpCmdkRecent';
        let recent = [];
        try { recent = JSON.parse(localStorage.getItem(KEY) || '[]').filter((u) => byUrl.has(u)); } catch (e) {}
        // the page being viewed counts as opened
        const cur = items.find((i) => i.on);
        if (cur) { recent = [cur.u].concat(recent.filter((u) => u !== cur.u)).slice(0, 5); try { localStorage.setItem(KEY, JSON.stringify(recent)); } catch (e) {} }
        if (/Mac|iPhone|iPad/.test(navigator.platform)) document.querySelectorAll('[data-lp-kbd]').forEach((k) => { k.textContent = '⌘K'; });

        let rows = [], at = 0;
        const icon = (n) => '<svg class="lb-i" aria-hidden="true"><use href="' + sprite + '#i-' + n + '"></use></svg>';
        const head = (txt, btn) => {
            const h = document.createElement('p'); h.className = 'lp-cmdk-h'; h.textContent = txt;
            if (btn) { const b = document.createElement('button'); b.type = 'button'; b.textContent = T.clear; b.addEventListener('click', (e) => { e.stopPropagation(); recent = []; try { localStorage.removeItem(KEY); } catch (x) {} draw(); q.focus(); }); h.appendChild(b); }
            list.appendChild(h);
        };
        const row = (i, kind, v) => {
            const a = document.createElement('a');
            a.href = i.u; a.className = 'lp-cmdk-row' + (i.on ? ' is-on' : ''); a.setAttribute('role', 'option'); a.id = 'lpCmdkO' + rows.length;
            a.innerHTML = '<span class="lp-cmdk-ic">' + icon(kind === 'recent' ? 'clock' : i.ic) + '</span><span class="lp-cmdk-t"><b></b><small></small></span>' + icon('arrow-up-right');
            const b = a.querySelector('b');
            const k = v ? i.t.toLowerCase().indexOf(v) : -1;
            if (k >= 0) { b.append(i.t.slice(0, k)); const m = document.createElement('mark'); m.textContent = i.t.slice(k, k + v.length); b.append(m, i.t.slice(k + v.length)); } else b.textContent = i.t;
            a.querySelector('small').textContent = i.g;
            const n = rows.length;
            a.addEventListener('mousemove', () => { if (at !== n) { at = n; mark(false); } });
            list.appendChild(a); rows.push(a);
        };
        const mark = (scroll) => {
            rows.forEach((r, n) => r.classList.toggle('is-hl', n === at));
            if (rows[at]) { q.setAttribute('aria-activedescendant', rows[at].id); if (scroll) rows[at].scrollIntoView({ block: 'nearest' }); }
        };
        const draw = () => {
            const v = q.value.trim().toLowerCase();
            list.innerHTML = ''; rows = []; at = 0;
            if (v) {
                // whole words first, then names that start with it, then anywhere (page or its module)
                const words = v.split(/\s+/);
                const hit = items.filter((i) => words.every((w) => i.q.includes(w)))
                    .map((i) => ({ i, s: i.t.toLowerCase().startsWith(v) ? 0 : (i.t.toLowerCase().includes(v) ? 1 : 2) }))
                    .sort((a, b) => a.s - b.s).slice(0, 40);
                hit.forEach((h) => row(h.i, '', v));
            } else {
                const rec = recent.filter((u) => byUrl.has(u));
                if (rec.length) { head(T.recent, true); rec.forEach((u) => row(byUrl.get(u), 'recent')); }
                const sg = sugg.filter((u) => !rec.includes(u));
                if (sg.length) { head(T.sugg); sg.forEach((u) => row(byUrl.get(u), '')); }
                head(T.all);
                let g = null;
                items.forEach((i) => { if (i.g && i.g !== g) { g = i.g; const s = document.createElement('p'); s.className = 'lp-cmdk-sub'; s.textContent = g; list.appendChild(s); } if (!i.g) g = null; row(i, ''); });
            }
            none.hidden = rows.length > 0; list.hidden = rows.length === 0;
            mark(false); list.scrollTop = 0;
        };
        let back = null;
        const open = () => { if (!ov.hidden) return; back = document.activeElement; q.value = ''; draw(); ov.hidden = false; document.documentElement.classList.add('lp-cmdk-on'); requestAnimationFrame(() => q.focus()); };
        const close = () => { if (ov.hidden) return; ov.hidden = true; document.documentElement.classList.remove('lp-cmdk-on'); if (back && back.focus) back.focus(); };
        pill.addEventListener('click', open);
        q.addEventListener('input', draw);
        q.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); if (rows.length) { at = (at + (e.key === 'ArrowDown' ? 1 : rows.length - 1)) % rows.length; mark(true); } }
            else if (e.key === 'Enter' && rows[at]) { e.preventDefault(); location.href = rows[at].href; }
        });
        ov.addEventListener('mousedown', (e) => { if (e.target === ov) close(); });
        ov.querySelectorAll('[data-lp-cmdk-close]').forEach((b) => b.addEventListener('click', close));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !ov.hidden) { e.preventDefault(); close(); return; }
            const typing = /^(INPUT|TEXTAREA|SELECT)$/.test((e.target.tagName || '')) || e.target.isContentEditable;
            if ((e.key === 'k' || e.key === 'K') && (e.metaKey || e.ctrlKey)) { e.preventDefault(); ov.hidden ? open() : close(); }
            else if (e.key === '/' && !typing && ov.hidden && !document.querySelector('.modal.show')) { e.preventDefault(); open(); }
        });
    })();
    </script>
    @endif

    @if($lpPill)
        <a href="{{ $lpPillHref }}" class="lp-plan {{ $lpPill['tone'] !== 'ok' ? 'is-' . $lpPill['tone'] : '' }}" title="{{ __('Your Libraro plan') }}">
            <span class="lp-plan-ic"><x-lb-icon name="gem" /></span>
            <span class="lp-plan-t">
                <b>{{ $lpPlanName }}<span class="lp-tag lp-tag--{{ $lpPill['tone'] }}">{{ $lpPill['tag'] }}</span></b>
                <small>{{ $lpPill['text'] }}</small>
            </span>
            <span class="lp-plan-bar"><span style="width:{{ $lpPill['fill'] }}%"></span></span>
        </a>
        <a href="{{ $lpPillHref }}" class="lp-plan-mini {{ $lpPill['tone'] !== 'ok' ? 'is-' . $lpPill['tone'] : '' }}" title="{{ $lpPlanName }}"><x-lb-icon name="gem" />{{ $lpPill['text'] }}</a>
    @endif

    @if($lpShowPlanActions)
        <script>
            window.addEventListener('load', function () {
                if (!sessionStorage.getItem("planExpiryModalShown")) {
                    setTimeout(function () {
                        var modal = new bootstrap.Modal(document.getElementById('planExpiryModal'));
                        modal.show();
                        sessionStorage.setItem("planExpiryModalShown", "true");
                    }, 1000);
                }
            });
        </script>
        <div class="lp-plan-act">
            @if($libHeaderType < 3)
            <a href="{{ route('subscriptions.choosePlan', ['action' => 'upgrade']) }}" class="lp-btn lp-btn--soft lp-btn--sm btn-header-upgrade"><x-lb-icon name="arrow-up-right" />{{ __('Upgrade') }}</a>
            @endif
            <a href="{{ route('subscriptions.choosePlan', ['action' => 'renew']) }}" class="lp-btn lp-btn--sm btn-header-renew"><x-lb-icon name="refresh-cw" />{{ __('Renew') }}</a>
        </div>
    @endif

    @if($lpHasQr)
    <button type="button" class="lp-ibtn lp-hide-xs" data-bs-toggle="modal" data-bs-target="#branchQR" title="{{ __('Seat booking QR code') }}" aria-label="{{ __('Seat booking QR code') }}"><x-lb-icon name="qr-code" /></button>
    @endif

    <button type="button" class="lp-ibtn" id="lpThemeBtn" title="{{ __('Switch light / dark') }}" aria-label="{{ __('Switch light / dark') }}">
        <x-lb-icon name="moon" class="lp-theme-moon" />
        <x-lb-icon name="sun" class="lp-theme-sun" />
    </button>

    <!-- Notifications Dropdown -->
    @php
        $authUser = Auth::guard('library')->user() ?? Auth::guard('library_user')->user() ?? Auth::guard('web')->user() ?? Auth::user() ?? getAuthenticatedUser();
        $unreadNotifications = collect();
        $unreadCount = 0;
        $todayDate = now()->toDateString();
        $libId = function_exists('getLibraryId') ? getLibraryId() : null;

        if ($authUser || $libId) {
            $notifQuery = DB::table('notifications')
                ->where(function ($q) use ($authUser, $libId) {
                    if ($authUser) {
                        $q->where('notifiable_id', $authUser->id);
                    }
                    if ($libId) {
                        $q->orWhere('notifiable_id', $libId);
                    }
                })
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

    <div class="dropdown libraro-header-notification">
        <button type="button" class="lp-ibtn" data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('Notifications') }}" aria-label="{{ __('Notifications') }}{{ $unreadCount > 0 ? ' (' . trans_choice(':count unread alert|:count unread alerts', $unreadCount, ['count' => $unreadCount]) . ')' : '' }}">
            <x-lb-icon name="bell" />
            @if($unreadCount > 0)<span class="lp-dot"></span>@endif
        </button>
        <div class="dropdown-menu dropdown-menu-end lp-menu lp-notif">
            <div class="lp-notif-h">
                <div>
                    <b>{{ __('Notifications') }}</b>
                    <small>{{ $unreadCount > 0 ? trans_choice(':count unread alert|:count unread alerts', $unreadCount, ['count' => $unreadCount]) : __('All notifications read') }}</small>
                </div>
                @if($unreadCount > 0)
                    <form action="{{ route('notifications.markAllAsRead') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit">{{ __('Mark all read') }}</button>
                    </form>
                @endif
            </div>
            <div class="lp-notif-list">
                @forelse($unreadNotifications as $n)
                    @php $nData = json_decode($n->data ?? '{}', true); @endphp
                    <a href="{{ $nData['link'] ?? route('list.notification') }}" class="lp-notif-item">
                        <span><x-lb-icon name="megaphone" /></span>
                        <span style="min-width:0">
                            <b>{{ $nData['title'] ?? __('New notification') }}</b>
                            <p>{{ $nData['description'] ?? '' }}</p>
                            <small>{{ \Carbon\Carbon::parse($n->created_at)->diffForHumans() }}</small>
                        </span>
                    </a>
                @empty
                    <div class="lp-notif-empty"><b>{{ __('All caught up!') }}</b>{{ __('You have no unread notifications right now.') }}</div>
                @endforelse
            </div>
            <a href="{{ route('list.notification') }}" class="lp-notif-f">{{ __('View all notifications') }}</a>
        </div>
    </div>

    <!-- Profile Dropdown -->
    @php
        $displayInitials = strtoupper(substr($user->library_name ?? 'LB', 0, 2));
        if (Auth::guard('library_user')->user() && getLibrary()) {
            $displayInitials = strtoupper(substr(getLibrary()->library_name, 0, 2));
        }
        $uniqueLibNo = $user->library_no ?? (Auth::guard('library_user')->user() ? (optional(getLibrary())->library_no ?? '') : '');
        $hasCustomPic = Auth::guard('library_user')->user() && !empty($user->profile_picture);
        $profilePicUrl = $hasCustomPic ? asset('storage/app/public/' . $user->profile_picture) : asset('public/img/user.png');
    @endphp
    <div class="dropdown lp-profile libraro-header-profile">
        <button type="button" data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('Account menu') }}">
            <span class="lp-av">@if($hasCustomPic)<img src="{{ $profilePicUrl }}" alt="">@else{{ $displayInitials }}@endif</span>
            <span class="lp-profile-t"><b>{{ $user->library_name }}</b><small>{{ $user->name ? $user->name : __('Library owner') }}</small></span>
            <x-lb-icon name="chevron-down" />
        </button>
        <div class="dropdown-menu dropdown-menu-end lp-menu">
            <div class="lp-menu-head">
                <span class="lp-av lp-av--lg">@if($hasCustomPic)<img src="{{ $profilePicUrl }}" alt="">@else{{ $displayInitials }}@endif</span>
                <span style="min-width:0">
                    <b>{{ $user->library_name }}</b>
                    <small>{{ $user->name ? $user->name : __('Administrator') }}@if($uniqueLibNo) · #{{ $uniqueLibNo }}@endif</small>
                </span>
            </div>
            <hr>
            @if(Auth::guard('library')->check())
                <a class="lp-mi" href="{{ route('library.myplan') }}"><x-lb-icon name="gem" />{{ __('My plan') }}</a>
                <a class="lp-mi" href="{{ route('profile') }}"><x-lb-icon name="user-round" />{{ __('My profile') }}</a>
            @endif
            @if(Auth::guard('library')->user() || Auth::guard('library_user')->user())
                <a class="lp-mi" href="{{ route('change.password') }}"><x-lb-icon name="key-round" />{{ __('Change password') }}</a>
            @endif
            <hr>
            <a class="lp-mi is-danger" href="{{ route('logout', ['portal' => currentPortal()]) }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();"><x-lb-icon name="log-out" />{{ __('Log out') }}</a>
            <form id="logout-form" action="{{ route('logout', ['portal' => currentPortal()]) }}" method="POST" class="d-none">@csrf</form>
        </div>
    </div>

    @if(isset($today_renew) && $today_renew==true)
    <script>
        window.onload = function() {
            setTimeout(function() {
                var el = document.getElementById('todayrenew');
                if (!el) return;
                var modal = new bootstrap.Modal(el);
                modal.show();
            }, 1000);
        };

        function renewPlan() {
            document.getElementById('renewButton').disabled = true;

            $.ajax({
                url: "{{ route('renew.configration') }}",
                type: 'GET',
                success: function(response) {
                    alert(lpT("Plan successfully renewed!"));
                    var modal = bootstrap.Modal.getInstance(document.getElementById('todayrenew'));
                    modal.hide();
                    location.reload();
                },
                error: function(xhr, status, error) {
                    console.error("Error renewing plan:", error);
                    alert(lpT("Failed to renew the plan. Please try again later."));
                },
                complete: function() {
                    document.getElementById('renewButton').disabled = false;
                }
            });
        }
    </script>
    @endif
</div>
