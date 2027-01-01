{{-- ⋮ menu for one library. $context = 'list' (edit items link to the hub and open the drawer there)
     or 'hub' (edit items open the drawer on the same page). Each item needs the same permission as its route;
     e-mail, password and the two "delete all" items are superadmin-only. --}}
@php
    $may = fn ($perm) => Gate::allows('has-permission', [$perm]);
    $inHub = ($context ?? 'list') === 'hub';
    $hubUrl = fn ($section) => route('library.show', $lib->id) . '?edit=' . $section;
    $editAttr = fn ($section, $drawer) => $inHub ? 'href="#" data-ax-drawer="' . $drawer . '"' : 'href="' . e($hubUrl($section)) . '"';
@endphp
<div class="dropdown">
    <button type="button" class="ax-btn ax-btn--{{ $inHub ? 'secondary' : 'ghost' }} ax-btn--sm {{ $inHub ? '' : 'ax-btn--icon' }}"
            data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false"
            title="More actions" aria-label="More actions for {{ mb_strtoupper($lib->library_name) }}">
        <x-admin.icon name="{{ $inHub ? 'settings' : 'ellipsis-vertical' }}" />@if($inHub)<span>Manage</span><x-admin.icon name="chevron-down" size="sm" />@endif
    </button>
    <div class="dropdown-menu dropdown-menu-end ax-menu ax-menu--grouped">
        @if($may('edit-libraries') || $may('change-library-status') || $may('manage-branch-plans'))<p class="ax-menu__label">Edit</p>@endif
        @if($may('edit-libraries'))<a class="ax-menu__item" {!! $editAttr('basic', '#drwBasic') !!}><x-admin.icon name="user-pen" />Basic info</a>@endif
        @if($isSuper)
            <a class="ax-menu__item" {!! $editAttr('email', '#drwEmail') !!}><x-admin.icon name="at-sign" />Login e-mail</a>
            <a class="ax-menu__item" {!! $editAttr('password', '#drwPassword') !!}><x-admin.icon name="key-round" />Reset password</a>
        @endif
        @if($may('change-library-status'))<a class="ax-menu__item" {!! $editAttr('status', '#drwStatus') !!}><x-admin.icon name="toggle-right" />Status &amp; plan</a>@endif

        @php
            // one branch: straight to its page; several: the hub's Shifts & plans card lists them all
            $axBc = $branchCount ?? 0; $axFb = $firstBranchId ?? null;
            $axShiftsUrl = $axBc === 1 && $axFb ? route('library.branch.plantypes', $axFb) : ($axBc ? route('library.show', $lib->id) . '#shifts' : null);
            $axPlansUrl = $axFb ? route('library.branch.plans', $axFb) : null;
        @endphp
        @if($axShiftsUrl && ! $lib->deleted_at && $may('manage-branch-plans'))
            <a class="ax-menu__item" href="{{ $axShiftsUrl }}"><x-admin.icon name="clock" />Shifts{{ $axBc > 1 ? ' (' . $axBc . ' branches)' : '' }}</a>
            <a class="ax-menu__item" href="{{ $axPlansUrl }}"><x-admin.icon name="layers" />Plans</a>
        @endif

        @if($may('edit-libraries'))
        <p class="ax-menu__label">Verification</p>
        @if(! $lib->email_verified_at)
            <form method="POST" action="{{ route('library.manage.sendVerification', $lib->id) }}"
                  data-ax-confirm-title="Send verification mail?" data-ax-confirm="A new OTP will be generated and mailed to {{ $lib->email === 'LIBMAIL' ? 'LIBMAIL' : \App\Support\LibraryContact::email($lib->email) }}." data-ax-confirm-text="Send mail">
                @csrf
                <button type="submit" class="ax-menu__item"><x-admin.icon name="send" />Send verification mail</button>
            </form>
        @else
            <span class="ax-menu__item is-disabled" aria-disabled="true"><x-admin.icon name="mail-check" />E-mail verified</span>
        @endif
        <form method="POST" action="{{ route('library.generateAppVerificationCode', $lib->id) }}"
              data-ax-confirm-title="Generate a new app code?" data-ax-confirm="A new 6-digit app verification code will replace the current one for {{ mb_strtoupper($lib->library_name) }}." data-ax-confirm-text="Generate">
            @csrf
            <button type="submit" class="ax-menu__item"><x-admin.icon name="qr-code" />Generate app code</button>
        </form>
        <form method="POST" action="{{ route('library.toggleAppVerification', $lib->id) }}"
              data-ax-confirm-title="{{ $lib->is_app_verified ? 'Mark the app as unverified?' : 'Mark the app as verified?' }}"
              data-ax-confirm="{{ $lib->is_app_verified ? 'The library will need a new app code.' : 'The current app code will be cleared.' }}" data-ax-confirm-text="{{ $lib->is_app_verified ? 'Mark unverified' : 'Mark verified' }}">
            @csrf
            <button type="submit" class="ax-menu__item"><x-admin.icon name="smartphone" />{{ $lib->is_app_verified ? 'Mark app unverified' : 'Mark app verified' }}</button>
        </form>

        @endif

        @if($may('manage-library-payments') && Route::has('library.payment'))
            <p class="ax-menu__label">Billing</p>
            <a class="ax-menu__item" href="{{ route('library.payment', $lib->id) }}"><x-admin.icon name="credit-card" />Payment / renew</a>
        @endif

        @if($isSuper || $may('delete-libraries'))<p class="ax-menu__label">Danger zone</p>@endif
        @if($isSuper)
            <button type="button" class="ax-menu__item ax-menu__item--danger ax-js-wipe"
                    data-url="{{ route('library.learners.destroy', $lib->id) }}"
                    data-title="Delete ALL learners of {{ mb_strtoupper($lib->library_name) }}?"
                    data-text="Every learner and their transactions will be removed permanently. This cannot be undone.">
                <x-admin.icon name="user-x" />Delete all learners</button>
            <button type="button" class="ax-menu__item ax-menu__item--danger ax-js-wipe"
                    data-url="{{ route('library.masters.destroy', $lib->id) }}"
                    data-title="Delete all masters of {{ mb_strtoupper($lib->library_name) }}?"
                    data-text="Plans, plan types, prices and hours set up by this library will be removed permanently.">
                <x-admin.icon name="layers" />Delete library masters</button>
        @endif
        @if($may('delete-libraries'))<a class="ax-menu__item ax-menu__item--danger" {!! $editAttr('delete', '#drwDelete') !!}><x-admin.icon name="trash-2" />Delete library</a>@endif
    </div>
</div>
