{{-- Calling CRM tabs (tablet, desktop). Phones get the bottom navigation + "More" sheet below instead. --}}
@php
    $crmTabs = collect([
        ['crm.dashboard', 'Dashboard', 'ci ci-chart-line', $crm['can']['dashboard'], null],
        ['crm.queue', 'Call queue', 'ci ci-phone-call', true, null],
        ['crm.reminders.index', 'Follow-ups', 'ci ci-bell', $crm['can']['followups'], $crm['dueCount'] ?: null],
        ['crm.leads.index', 'All leads', 'ci ci-users', $crm['can']['leads'], null],
        ['crm.calls.index', 'Call log', 'ci ci-history', $crm['can']['calls'], null],
        ['crm.import', 'Import', 'ci ci-upload', $crm['can']['import'], null],
        ['crm.settings.index', 'Settings', 'ci ci-sliders', $crm['can']['settings'], null],
    ])->filter(fn ($t) => $t[3])->map(fn ($t) => [
        'label' => $t[1],
        'href' => route($t[0]),
        'icon' => $t[2],
        'count' => $t[4],
        'active' => request()->routeIs($t[0])
            || ($t[0] === 'crm.leads.index' && request()->routeIs('crm.leads.*'))
            || ($t[0] === 'crm.import' && request()->routeIs('crm.import*'))
            || ($t[0] === 'crm.settings.index' && request()->routeIs('crm.settings.*')),
    ])->values()->all();
@endphp
<x-ui.tabs :items="$crmTabs" aria-label="Calling CRM" />

@php
    $crmMain = array_values(array_filter([
        ['crm.queue', 'Calls', 'ci ci-phone-call', request()->routeIs('crm.queue')],
        ! $crm['can']['followups'] ? null : ['crm.reminders.index', 'Follow-ups', 'ci ci-bell', request()->routeIs('crm.reminders.*')],
        ! $crm['can']['leads'] ? null : ['crm.leads.index', 'Leads', 'ci ci-users', request()->routeIs('crm.leads.*')],
    ]));
    $crmMore = array_values(array_filter($crmTabs, fn ($t) => ! in_array($t['label'], ['Call queue', 'Follow-ups', 'All leads'], true)));
    $crmMoreOn = (bool) collect($crmMore)->firstWhere('active', true);
    $crmTone = ['Dashboard' => 'navy', 'Call log' => 'teal', 'Import' => 'violet', 'Settings' => 'amber'];
@endphp
<nav class="crm-nav" aria-label="Calling CRM screens">
    @foreach($crmMain as $n => [$navRoute, $navLabel, $navIcon, $navOn])
        @if($n === 2 && $crm['can']['create'])
            <a href="{{ route('crm.leads.create') }}" class="crm-nav__add" aria-label="Add lead"><i class="ci ci-plus"></i></a>
        @endif
        <a href="{{ route($navRoute) }}" class="crm-nav__i {{ $navOn ? 'is-active' : '' }}" @if($navOn) aria-current="page" @endif>
            <i class="{{ $navIcon }}"></i><span>{{ $navLabel }}</span>
            @if($navRoute === 'crm.reminders.index')<b data-crm-due-badge @if(!$crm['dueCount']) hidden @endif>{{ $crm['dueCount'] > 99 ? '99+' : $crm['dueCount'] }}</b>@endif
        </a>
    @endforeach
    <button type="button" class="crm-nav__i {{ $crmMoreOn ? 'is-active' : '' }}" data-bs-toggle="modal" data-bs-target="#crmMoreSheet"><i class="ci ci-layout-grid"></i><span>More</span></button>
</nav>

{{-- phones: everything that is not in the bottom navigation --}}
<div class="modal fade crm-sheet" id="crmMoreSheet" tabindex="-1" aria-label="More" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content"><div class="modal-body">
        <div class="crm-tiles">
            @foreach($crmMore as $t)
                <a href="{{ $t['href'] }}" class="crm-tile is-{{ $crmTone[$t['label']] ?? 'navy' }} {{ $t['active'] ? 'is-active' : '' }}"><i class="{{ $t['icon'] }}"></i><span>{{ $t['label'] }}</span></a>
            @endforeach
        </div>
        <div class="crm-theme" role="group" aria-label="Theme">
            @foreach(['light' => ['ci ci-sun', 'Light'], 'dark' => ['ci ci-moon', 'Dark'], 'black' => ['ci ci-contrast', 'Black']] as $mode => [$mIcon, $mLabel])
                <button type="button" data-ax-theme="{{ $mode }}" aria-pressed="false"><i class="{{ $mIcon }}"></i>{{ $mLabel }}</button>
            @endforeach
        </div>
        <div class="crm-menu">
            <button type="button" class="crm-menu__i" data-crm-install hidden><i class="ci ci-smartphone"></i><span>Add to home screen</span></button>
            <a href="{{ route('home') }}" class="crm-menu__i"><i class="ci ci-house"></i><span>Admin home</span></a>
            <button type="button" class="crm-menu__i" data-bs-dismiss="modal" data-ax-toggle="sidebar"><i class="ci ci-menu"></i><span>Full admin menu</span></button>
            <button type="button" class="crm-menu__i is-bad" onclick="document.getElementById('logout-form').submit()"><i class="ci ci-log-out"></i><span>Log out</span></button>
        </div>
    </div></div></div>
</div>

{{-- phones: the "…" button of a lead card (admin-crm-app.js fills it from the card's data-lead) --}}
<div class="modal fade crm-sheet" id="crmLeadMenu" tabindex="-1" aria-labelledby="crmLeadMenuT" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><div class="min-w-0"><h5 class="modal-title truncate ax-lib" id="crmLeadMenuT" data-crm-menu-name></h5><div class="crm-sheet-lead crm-mono" data-crm-menu-mobile></div></div></div>
        <div class="modal-body"><div class="crm-menu">
            <a href="#" class="crm-menu__i" data-crm-menu-show><i class="ci ci-user"></i><span>Open lead</span></a>
            @if($crm['can']['call'])<button type="button" class="crm-menu__i" data-crm-menu="call"><i class="ci ci-clipboard-check"></i><span>Log a call</span></button>@endif
            @if($crm['can']['remind'])<button type="button" class="crm-menu__i" data-crm-menu="reminder"><i class="ci ci-bell"></i><span>Set follow-up</span></button>@endif
            @if($crm['can']['edit'])<button type="button" class="crm-menu__i" data-crm-menu="stage"><i class="ci ci-flag"></i><span>Update status</span></button>@endif
            @if($crm['can']['message'])<button type="button" class="crm-menu__i" data-crm-menu="sms"><i class="ci ci-message-square"></i><span>Text message</span></button>@endif
            @if(\App\Support\LibraryContact::seesMobile())<button type="button" class="crm-menu__i" data-crm-menu="copy"><i class="ci ci-copy"></i><span>Copy number</span></button>@endif
        </div></div>
    </div></div>
</div>
