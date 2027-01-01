@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $axUser = auth()->user();
    $isSuper = $axUser && ($axUser->hasRole('superadmin') || $axUser->hasRole('Super Admin'));
    $seesMobile = \App\Support\LibraryContact::seesMobile(); // others see 9xxx5xxx10
    $may = fn ($perm) => Gate::allows('has-permission', [$perm]);
    [$mayEdit, $mayStatus, $mayPay, $mayDelete] = [$may('edit-libraries'), $may('change-library-status'), $may('manage-library-payments'), $may('delete-libraries')];
    $hasMenu = $isSuper || $mayEdit || $mayStatus || $mayPay || $mayDelete || $may('manage-branch-plans');
    $deleted = ! is_null($library->deleted_at);
    $today = \Carbon\Carbon::today();
    $end = ($current && $current->end_date) ? \Carbon\Carbon::parse($current->end_date) : null;
    $days = $end ? $today->diffInDays($end, false) : null;
    $plansById = $subscriptionPlans->keyBy('id');
    // a renewal paid in advance ($queued) means there is nothing to remind about
    $canRemind = $may('send-library-reminders') && ! $deleted && $current && $queued->isEmpty() && \App\Services\Admin\RenewalReminderService::isDue($days);

    // which drawer opens on load: failed save (old _ax_form) wins over ?edit= from the list menu
    $open = old('_ax_form') ?: request('edit');
    $allowed = ['basic' => $mayEdit, 'email' => $isSuper, 'password' => $isSuper, 'status' => $mayStatus, 'delete' => $mayDelete];
    $open = ($open && ($allowed[$open] ?? false) && ! $deleted) ? $open : null;
    $reopen = fn ($k) => $open === $k ? 'data-ax-reopen' : '';
    $fmtDate = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d M Y') : '—';
@endphp

<x-admin.page-head :lib="$library->library_name" title="Library details" :subtitle="'Everything about ' . $library->library_name . ' in one place — edit each section on its own.'"
    :crumbs="['Dashboard' => route('home'), 'Libraries' => route('library'), $library->library_name => route('library.show', $library->id)]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('library')">All libraries</x-admin.button>
        @unless($deleted)
            <x-admin.button variant="secondary" icon="building-2" :href="route('library.branches', $library->id)">Branches</x-admin.button>
            @includeWhen($hasMenu, 'administrator.libraries.partials.actions-menu', ['lib' => $library, 'isSuper' => $isSuper, 'context' => 'hub', 'branchCount' => $branches->count(), 'firstBranchId' => $branches->first()->id ?? null])
        @endunless
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    {{-- shown once, right after "Add library" (flash) --}}
    @php $newPw = session('new_library_password'); @endphp
    @if(is_array($newPw) && (int) ($newPw['id'] ?? 0) === (int) $library->id)
        <div class="ax-card ax-newpw" role="status">
            <span class="ax-tile ax-tone-green"><x-admin.icon name="circle-check" /></span>
            <div class="ax-newpw__main">
                <p class="ax-ttl">Library created — share these login details with the owner</p>
                <p class="ax-small">This password is shown only now. Copy it before leaving this page. A verification code was emailed to {{ $newPw['email'] }}.</p>
                <div class="ax-newpw__creds">
                    <div><span class="ax-caption">Email</span><code>{{ $newPw['email'] }}</code></div>
                    <div><span class="ax-caption">Password</span><code id="newPwVal">{{ $newPw['password'] }}</code></div>
                </div>
            </div>
            <x-admin.button variant="secondary" size="sm" icon="copy" id="newPwCopy" data-copy="Email: {{ $newPw['email'] }}&#10;Password: {{ $newPw['password'] }}">Copy</x-admin.button>
        </div>
        <script>
        document.getElementById('newPwCopy').addEventListener('click', function () {
            var t = this.getAttribute('data-copy');
            (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { window.axToast && axToast('success', 'Login details copied.'); },
                function () { var r = document.createRange(); r.selectNodeContents(document.getElementById('newPwVal')); var s = getSelection(); s.removeAllRanges(); s.addRange(r); window.axToast && axToast('info', 'Password selected — press Ctrl/Cmd + C.'); });
        });
        </script>
    @endif

    {{-- identity --}}
    <div class="ax-card ax-libhead">
        <x-admin.avatar :name="$library->library_name" size="lg" :tone="(int) $library->status === 1 ? 'teal' : null" />
        <div class="ax-min0" style="flex:1">
            <p class="ax-name ax-name--lg">{{ $library->library_name }}</p>
            <p class="ax-sub">
                <span class="ax-mono">#{{ $library->id }}</span>
                @if($library->referral_code) · Code <span class="ax-mono">{{ $library->referral_code }}</span>@endif
                · Joined {{ $fmtDate($library->created_at) }}
            </p>
            <div class="ax-chips" style="margin-top:8px">
                @if($deleted)
                    <x-admin.badge tone="red" icon="trash-2">Deleted {{ $fmtDate($library->deleted_at) }}</x-admin.badge>
                @endif
                @if((int) $library->status === 1)
                    <x-admin.badge tone="green" dot>Active</x-admin.badge>
                @else
                    <x-admin.badge tone="neutral" dot>Inactive</x-admin.badge>
                @endif
                @if($library->email_verified_at)
                    <x-admin.badge tone="green" icon="mail-check">E-mail verified</x-admin.badge>
                @else
                    <x-admin.badge tone="amber" icon="mail">E-mail pending</x-admin.badge>
                @endif
                @if($library->is_app_verified)
                    <x-admin.badge tone="green" icon="smartphone">App verified</x-admin.badge>
                @else
                    <x-admin.badge tone="neutral" icon="smartphone">App unverified</x-admin.badge>
                @endif
            </div>
        </div>
        @if($canRemind)<x-admin.button icon="bell-ring" data-ax-remind="{{ $library->id }}">Send renewal reminder</x-admin.button>@endif
    </div>

    @if($deleted)
        <x-admin.alert tone="danger" title="This library is deleted">
            The owner cannot log in. Branches, learners and payments are kept as they were.
            @if($mayDelete)
                <x-slot:actions>
                    <form method="POST" action="{{ route('library.manage.restore', $library->id) }}"
                          data-ax-confirm-title="Restore {{ mb_strtoupper($library->library_name) }}?" data-ax-confirm="The owner will be able to log in again." data-ax-confirm-text="Restore">
                        @csrf @method('PATCH')
                        <x-admin.button type="submit" size="sm" icon="archive-restore">Restore library</x-admin.button>
                    </form>
                </x-slot:actions>
            @endif
        </x-admin.alert>
    @endif

    @if(! $deleted && (int) $library->status !== 1)
        @include('administrator.libraries.partials.setup-card')
    @endif

    {{-- at a glance --}}
    @php $axSeats = (int) $hoursByBranch->sum('seats'); $axFloors = $floorsByBranch->flatten(1)->count(); @endphp
    <div class="ax-card ax-strip ax-strip--lib" style="--cols:6">
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="crown" /></span><div><p class="ax-caption">Plan</p><p class="ax-strip__val ax-strip__val--sm">{{ $plan->name ?? 'No plan' }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-{{ $days === null ? 'navy' : ($days < 0 ? 'red' : ($days <= 7 ? 'amber' : 'green')) }}"><x-admin.icon name="calendar-clock" /></span><div><p class="ax-caption">Valid till</p><p class="ax-strip__val ax-strip__val--sm">{{ $end ? $end->format('d M Y') : '—' }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="building-2" /></span><div><p class="ax-caption">Branches</p><p class="ax-strip__val" data-ax-count="{{ $branches->count() }}">{{ $branches->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-green"><x-admin.icon name="armchair" /></span><div><p class="ax-caption">Total seats</p><p class="ax-strip__val" data-ax-count="{{ $axSeats }}">{{ number_format($axSeats) }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="layers" /></span><div><p class="ax-caption">Floors</p><p class="ax-strip__val" data-ax-count="{{ $axFloors }}">{{ $axFloors }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-blue"><x-admin.icon name="users" /></span><div><p class="ax-caption">Learners</p><p class="ax-strip__val" data-ax-count="{{ $learnerCount }}">{{ number_format($learnerCount) }}</p></div></div>
    </div>

    <div class="ax-libgrid">
        {{-- basic info --}}
        <x-admin.card title="Basic info" subtitle="Name, contact number and owner." icon="user-pen" icon-tone="navy">
            @unless($deleted)
                <x-slot:actions>@can('has-permission', 'edit-libraries')<x-admin.button variant="secondary" size="sm" icon="pencil" data-ax-drawer="#drwBasic">Edit</x-admin.button>@endcan</x-slot:actions>
            @endunless
            <dl class="ax-kv">
                <div><dt>Library name</dt><dd class="ax-name ax-lib">{{ $library->library_name }}</dd></div>
                <div><dt>Mobile</dt><dd>@if($seesMobile)<a class="ax-link" href="tel:{{ $library->library_mobile }}">+91 {{ $library->library_mobile }}</a>@else<span>+91 {{ \App\Support\LibraryContact::mobile($library->library_mobile) }}</span>@endif</dd></div>
                <div><dt>Owner</dt><dd class="ax-name">{{ $library->library_owner ?: '—' }}</dd></div>
                <div><dt>Last updated</dt><dd>{{ $library->updated_at ? $library->updated_at->format('d M Y, h:i A') : '—' }}</dd></div>
            </dl>
        </x-admin.card>

        {{-- login & security --}}
        <x-admin.card title="Login & security" subtitle="The owner logs in with this e-mail." icon="shield-check" icon-tone="teal">
            <dl class="ax-kv">
                <div class="is-full"><dt>Login e-mail</dt><dd class="ax-line">@if(\App\Support\LibraryContact::seesEmail())<a class="ax-link" href="mailto:{{ $library->email }}">{{ $library->email }}</a>@else<span>{{ \App\Support\LibraryContact::email($library->email) }}</span>@endif
                    @if($library->email_verified_at)<x-admin.badge tone="green" icon="circle-check">Verified</x-admin.badge>@else<x-admin.badge tone="amber">Not verified</x-admin.badge>@endif
                    @if($isSuper && ! $deleted)<button type="button" class="ax-link ax-inline-btn" data-ax-drawer="#drwEmail"><x-admin.icon name="pencil" size="sm" />Change</button>@endif</dd></div>
                <div><dt>Password</dt><dd><span class="ax-mono">••••••••</span>
                    @if($isSuper && ! $deleted)<button type="button" class="ax-link ax-inline-btn" data-ax-drawer="#drwPassword"><x-admin.icon name="key-round" size="sm" />Reset</button>@endif</dd></div>
                <div><dt>Panel language</dt><dd>{{ strtoupper($library->panel_language ?: 'en') }}</dd></div>
            </dl>
        </x-admin.card>

        {{-- plan & status --}}
        <x-admin.card title="Plan & status" subtitle="Current subscription of this library." icon="crown" icon-tone="amber">
            @if(! $deleted)
                @if($mayStatus)<x-slot:actions><x-admin.button variant="secondary" size="sm" icon="pencil" data-ax-drawer="#drwStatus">Edit</x-admin.button></x-slot:actions> @endif
                @if($mayPay && Route::has('library.payment'))
                    <x-slot:footer>
                        <span class="ax-small">{{ $current ? 'Plan paid — renew it here.' : 'No paid plan yet.' }}</span>
                        <x-admin.button size="sm" icon="{{ $current ? 'refresh-cw' : 'credit-card' }}" :href="route('library.payment', $library->id)">{{ $current ? 'Renew plan' : 'Record payment' }}</x-admin.button>
                    </x-slot:footer>
                @endif
            @endif
            <dl class="ax-kv">
                <div><dt>Plan</dt><dd><b>{{ $plan->name ?? 'No plan' }}</b>@if($current) · {{ (int) $current->month === 12 ? 'Yearly' : $current->month . ' month' . ((int) $current->month === 1 ? '' : 's') }}@endif</dd></div>
                <div><dt>Status</dt><dd>@if((int) $library->status === 1)<x-admin.badge tone="green" dot>Active</x-admin.badge>@else<x-admin.badge tone="neutral" dot>Inactive</x-admin.badge>@endif</dd></div>
                <div><dt>Starts</dt><dd>{{ $fmtDate($current->start_date ?? null) }}</dd></div>
                <div><dt>Ends</dt><dd>{{ $end ? $end->format('d M Y') : '—' }}
                    @if($days !== null)
                        @if($days > 7)<x-admin.badge tone="green">{{ $days }} days left</x-admin.badge>
                        @elseif($days > 0)<x-admin.badge tone="amber">{{ $days }} {{ $days == 1 ? 'day' : 'days' }} left</x-admin.badge>
                        @elseif($days == 0)<x-admin.badge tone="amber">Expires today</x-admin.badge>
                        @else<x-admin.badge tone="red">Expired {{ abs($days) }}d ago</x-admin.badge>@endif
                    @endif</dd></div>
                @can('has-permission', 'view-financials')<div><dt>Amount paid</dt><dd>@if($current)₹{{ number_format((float) ($current->paid_amount ?? $current->amount)) }}@else — @endif</dd></div>@endcan
                <div><dt>Limits</dt><dd>@if($plan){{ $plan->max_seats ?: '∞' }} seats · {{ $plan->max_branches ?: '∞' }} branches @else — @endif</dd></div>
                @if($queued->isNotEmpty())
                    <div class="is-full"><dt>Renewal paid in advance</dt><dd><x-admin.badge tone="blue" dot>Upcoming</x-admin.badge>
                        {{ $plansById[$queued->first()->subscription]->name ?? 'Plan' }} from {{ $fmtDate($queued->first()->start_date) }} · covered till {{ $fmtDate($queued->last()->end_date) }}</dd></div>
                @endif
            </dl>
        </x-admin.card>

        {{-- verification --}}
        <x-admin.card title="Verification" subtitle="E-mail OTP and mobile-app verification." icon="badge-check" icon-tone="green">
            <div class="ax-verify">
                <div class="ax-verify__row">
                    <span class="ax-tile ax-tile--sm ax-tone-{{ $library->email_verified_at ? 'green' : 'amber' }}"><x-admin.icon name="{{ $library->email_verified_at ? 'mail-check' : 'mail' }}" /></span>
                    <div class="ax-min0" style="flex:1">
                        <p class="ax-line"><b>E-mail</b>
                            @if($library->email_verified_at)<x-admin.badge tone="green">Verified {{ $fmtDate($library->email_verified_at) }}</x-admin.badge>@else<x-admin.badge tone="amber">Pending</x-admin.badge>@endif</p>
                        <p class="ax-sub">Current OTP: <span class="ax-mono ax-otp">{{ $library->email_otp ?: '—' }}</span></p>
                    </div>
                    @if(! $library->email_verified_at && ! $deleted)
                        @can('has-permission', 'edit-libraries')<form method="POST" action="{{ route('library.manage.sendVerification', $library->id) }}"
                              data-ax-confirm-title="Send verification mail?" data-ax-confirm="A new OTP will be generated and mailed to {{ \App\Support\LibraryContact::email($library->email) }}." data-ax-confirm-text="Send mail">
                            @csrf
                            <x-admin.button type="submit" size="sm" icon="send">Send mail</x-admin.button>
                        </form>@endcan
                    @endif
                </div>
                <div class="ax-verify__row">
                    <span class="ax-tile ax-tile--sm ax-tone-{{ $library->is_app_verified ? 'green' : 'navy' }}"><x-admin.icon name="smartphone" /></span>
                    <div class="ax-min0" style="flex:1">
                        <p class="ax-line"><b>Mobile app</b>
                            @if($library->is_app_verified)<x-admin.badge tone="green">Verified</x-admin.badge>@else<x-admin.badge tone="neutral">Unverified</x-admin.badge>@endif</p>
                        <p class="ax-sub">App code: <span class="ax-mono ax-otp">{{ $library->app_verification_code ?: '—' }}</span></p>
                    </div>
                    @unless($deleted)
                        <div class="ax-row" style="gap:8px;flex:none">
                            @can('has-permission', 'edit-libraries')<form method="POST" action="{{ route('library.generateAppVerificationCode', $library->id) }}"
                                  data-ax-confirm-title="Generate a new app code?" data-ax-confirm="The new 6-digit code replaces the current one." data-ax-confirm-text="Generate">
                                @csrf
                                <x-admin.button type="submit" variant="secondary" size="sm" icon="qr-code">New code</x-admin.button>
                            </form>@endcan
                            @can('has-permission', 'edit-libraries')<form method="POST" action="{{ route('library.toggleAppVerification', $library->id) }}"
                                  data-ax-confirm="{{ $library->is_app_verified ? 'The library will need a new app code.' : 'The current app code will be cleared.' }}" data-ax-confirm-text="{{ $library->is_app_verified ? 'Mark unverified' : 'Mark verified' }}" data-ax-confirm-title="{{ $library->is_app_verified ? 'Mark the app as unverified?' : 'Mark the app as verified?' }}">
                                @csrf
                                <x-admin.button type="submit" variant="secondary" size="sm" icon="{{ $library->is_app_verified ? 'circle-x' : 'circle-check' }}">{{ $library->is_app_verified ? 'Unverify' : 'Verify' }}</x-admin.button>
                            </form>@endcan
                        </div>
                    @endunless
                </div>
            </div>
        </x-admin.card>
    </div>

    {{-- branches --}}
    <x-admin.card title="Branches" subtitle="Each branch has its own address, seats, plans and prices." icon="building-2" icon-tone="teal" :flush="true">
        <x-slot:actions>
            @if(! $deleted && $setupSteps['verified'] && $setupSteps['paid'])@can('has-permission', 'add-branches')<x-admin.button size="sm" icon="plus" :href="route('library.branch.create', $library->id)">Add branch</x-admin.button>@endcan @endif
            <x-admin.button variant="secondary" size="sm" icon="arrow-right" :href="route('library.branches', $library->id)">Branch cards &amp; QR</x-admin.button>
        </x-slot:actions>
        @if($branches->isEmpty())
            <x-admin.empty icon="building-2" title="No branches yet" text="Branches are added after the e-mail is verified and the plan is paid." />
        @else
            <div class="ax-table-wrap">
                <table class="ax-table" data-stack-sm data-hide-sm="2 3">
                    <thead><tr><th>Branch</th><th>Address</th><th>Contact</th><th>Status</th><th class="is-right">Manage</th></tr></thead>
                    <tbody>
                        @foreach($branches as $i => $b)
                            <tr>
                                <td>
                                    <div class="ax-cell">
                                        <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="building-2" /></span>
                                        <div class="ax-min0"><p class="ax-name">{{ $b->display_name ?: $b->name }}</p><p class="ax-sub">Branch {{ $i + 1 }} · #{{ $b->id }}</p></div>
                                    </div>
                                </td>
                                <td><p class="ax-line ax-clamp" style="max-width:280px">{{ $b->library_address ?: 'Not added yet' }}</p>
                                    <p class="ax-sub">{{ collect([$b->city_name, $b->state_name, $b->library_zip])->filter()->implode(', ') ?: '—' }}</p></td>
                                <td><p class="ax-line">{{ $b->mobile ? '+91 ' . \App\Support\LibraryContact::mobile($b->mobile) : '—' }}</p><p class="ax-sub">{{ \App\Support\LibraryContact::email($b->email) }}</p></td>
                                <td>@if($b->status)<x-admin.badge tone="green" dot>Active</x-admin.badge>@else<x-admin.badge tone="neutral" dot>Inactive</x-admin.badge>@endif</td>
                                <td class="is-right">
                                    <div class="ax-actions">
                                        @can('has-permission', 'edit-branches')<x-admin.button variant="ghost" size="sm" icon="pencil" :href="route('library.branch.edit', $b->id)" title="Edit branch" aria-label="Edit branch" />@endcan
                                        @can('has-permission', 'edit-branches')<x-admin.button variant="ghost" size="sm" icon="armchair" :href="route('library.branch.seatHour', $b->id)" title="Seats, hours & floors" aria-label="Seats, hours and floors" />@endcan
                                        @can('has-permission', 'manage-branch-plans')<x-admin.button variant="ghost" size="sm" icon="layers" :href="route('library.branch.plans', $b->id)" title="Plans" aria-label="Plans" />@endcan
                                        @can('has-permission', 'manage-branch-plans')<x-admin.button variant="ghost" size="sm" icon="clock" :href="route('library.branch.plantypes', $b->id)" title="Plan types / shifts" aria-label="Plan types" />@endcan
                                        @can('has-permission', 'manage-branch-plans')<x-admin.button variant="ghost" size="sm" icon="indian-rupee" :href="route('library.branch.prices', $b->id)" title="Prices" aria-label="Prices" />@endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>

    {{-- seats, hours, foundation day & floors --}}
    @include('administrator.libraries.partials.summary-card')

    {{-- shifts & plans --}}
    @include('administrator.libraries.partials.shifts-card')

    {{-- payments --}}
    <x-admin.card title="Payments & renewals" subtitle="Every plan purchase or renewal, newest first." icon="receipt" icon-tone="navy" :flush="true">
        @if($mayPay && ! $deleted)
            <x-slot:actions><x-admin.button variant="secondary" size="sm" icon="{{ $current ? 'refresh-cw' : 'credit-card' }}" :href="route('library.payment', $library->id)">{{ $current ? 'Renew' : 'Record payment' }}</x-admin.button></x-slot:actions>
        @endif
        @include('administrator.libraries.partials.payments-table', ['planNames' => $subscriptionPlans->pluck('name', 'id'), 'canEdit' => $mayPay && ! $deleted])
    </x-admin.card>
</div>

@includeWhen($canRemind, 'administrator.libraries.partials.remind-drawer')

@unless($deleted)
{{-- ───── drawers: one per section ───── --}}
<aside class="ax-drawer" id="drwBasic" role="dialog" aria-labelledby="drwBasicT" {{ $reopen('basic') }}>
    <form method="POST" action="{{ route('library.manage.basic', $library->id) }}" class="ax-stack" style="height:100%;gap:0" data-ax-static>
        @csrf @method('PUT')
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="user-pen" /></span>
            <h2 id="drwBasicT">Basic info</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.field label="Library name" name="library_name" required>
                <input type="text" id="library_name" name="library_name" maxlength="191" class="ax-input @error('library_name') is-invalid @enderror" value="{{ old('library_name', $library->library_name) }}">
            </x-admin.field>
            <x-admin.field label="Mobile number" name="library_mobile" :required="$seesMobile" :help="$seesMobile ? '10 digits, without +91.' : 'Leave empty to keep the saved number.'">
                <input type="tel" id="library_mobile" name="library_mobile" maxlength="10" inputmode="numeric" class="ax-input @error('library_mobile') is-invalid @enderror" value="{{ \App\Support\LibraryContact::input('library_mobile', $library->library_mobile) }}" @unless($seesMobile) placeholder="{{ \App\Support\LibraryContact::mobile($library->library_mobile) }}" @endunless>
            </x-admin.field>
            <x-admin.field label="Owner name" name="library_owner">
                <input type="text" id="library_owner" name="library_owner" maxlength="50" class="ax-input @error('library_owner') is-invalid @enderror" value="{{ old('library_owner', $library->library_owner) }}">
            </x-admin.field>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check">Save changes</x-admin.button>
        </div>
    </form>
</aside>

@if($isSuper)
<aside class="ax-drawer" id="drwEmail" role="dialog" aria-labelledby="drwEmailT" {{ $reopen('email') }}>
    <form method="POST" action="{{ route('library.manage.email', $library->id) }}" class="ax-stack" style="height:100%;gap:0" data-ax-static>
        @csrf @method('PUT')
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="at-sign" /></span>
            <h2 id="drwEmailT">Login e-mail</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.alert tone="warning">After the change the e-mail must be verified again. A new OTP is mailed to the new address and the owner sees the OTP screen at the next login.</x-admin.alert>
            <x-admin.field label="Current e-mail"><input type="email" class="ax-input" value="{{ $library->email }}" disabled></x-admin.field>
            <x-admin.field label="New e-mail" name="email" required>
                <input type="email" id="email" name="email" maxlength="191" class="ax-input @error('email') is-invalid @enderror" value="{{ old('email', $library->email) }}" autocomplete="off">
            </x-admin.field>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check">Change e-mail</x-admin.button>
        </div>
    </form>
</aside>

<aside class="ax-drawer" id="drwPassword" role="dialog" aria-labelledby="drwPasswordT" {{ $reopen('password') }}>
    <form method="POST" action="{{ route('library.manage.password', $library->id) }}" class="ax-stack" style="height:100%;gap:0" data-ax-static autocomplete="off">
        @csrf @method('PUT')
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="key-round" /></span>
            <h2 id="drwPasswordT">Reset password</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.alert tone="info">The new password is saved encrypted only. No mail is sent — share it with the owner yourself.</x-admin.alert>
            <x-admin.field label="New password" name="password" required help="At least 8 characters with upper & lower case, a number and a symbol.">
                <div class="ax-input-wrap ax-input-wrap--end">
                    <input type="password" id="password" name="password" class="ax-input @error('password') is-invalid @enderror" autocomplete="new-password">
                    <button type="button" class="ax-iconbtn ax-iconbtn--sm" data-ax-reveal-pass="#password" aria-label="Show password"><x-admin.icon name="eye" /></button>
                </div>
            </x-admin.field>
            <x-admin.field label="Confirm password" name="password_confirmation" required>
                <input type="password" id="password_confirmation" name="password_confirmation" class="ax-input" autocomplete="new-password">
            </x-admin.field>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check">Update password</x-admin.button>
        </div>
    </form>
</aside>

@endif
@if($mayStatus)
<aside class="ax-drawer" id="drwStatus" role="dialog" aria-labelledby="drwStatusT" {{ $reopen('status') }}>
    <form method="POST" action="{{ route('library.manage.status', $library->id) }}" class="ax-stack" style="height:100%;gap:0" data-ax-static>
        @csrf @method('PUT')
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="toggle-right" /></span>
            <h2 id="drwStatusT">Status &amp; plan</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.alert tone="warning">Active needs a verified e-mail, a running paid plan and a complete set-up. If this library has a running paid plan, the system may switch the status and plan back automatically. To sell or renew a plan use <b>Make payment</b>.</x-admin.alert>
            @php $st = (string) old('status', (int) $library->status); @endphp
            <x-admin.field label="Status" name="status" required>
                <select id="status" name="status" class="ax-select @error('status') is-invalid @enderror">
                    <option value="1" @selected($st === '1')>Active</option>
                    <option value="0" @selected($st === '0')>Inactive</option>
                </select>
            </x-admin.field>
            @php $pt = (string) old('library_type', $library->library_type); @endphp
            <x-admin.field label="Plan" name="library_type">
                <select id="library_type" name="library_type" class="ax-select @error('library_type') is-invalid @enderror">
                    <option value="">No plan</option>
                    @foreach($subscriptionPlans->filter(fn ($p) => ! $p->deleted_at || (int) $p->id === (int) $library->library_type) as $p)<option value="{{ $p->id }}" @selected($pt === (string) $p->id)>{{ $p->name }}{{ $p->deleted_at ? ' (inactive)' : '' }}</option>@endforeach
                </select>
            </x-admin.field>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check">Save changes</x-admin.button>
        </div>
    </form>
</aside>

@endif
@if($mayDelete)
<aside class="ax-drawer" id="drwDelete" role="dialog" aria-labelledby="drwDeleteT" {{ $reopen('delete') }}>
    <form method="POST" action="{{ route('library.manage.destroy', $library->id) }}" class="ax-stack" style="height:100%;gap:0" data-ax-static>
        @csrf @method('DELETE')
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-red"><x-admin.icon name="trash-2" /></span>
            <h2 id="drwDeleteT">Delete library</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.alert tone="danger" title="The owner will not be able to log in">Branches, learners and payments are kept. You can restore the library later from the list's <b>Deleted</b> filter.</x-admin.alert>
            <x-admin.field label="Type the library name to confirm" name="confirm_name" required :help="'Type: ' . mb_strtoupper($library->library_name) . ' (small letters are fine too)'">
                <input type="text" id="confirm_name" name="confirm_name" class="ax-input @error('confirm_name') is-invalid @enderror" autocomplete="off" data-ax-match="{{ mb_strtolower(trim($library->library_name)) }}">
            </x-admin.field>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" variant="danger" icon="trash-2" id="btnDeleteLib" disabled>Delete library</x-admin.button>
        </div>
    </form>
</aside>
@endif
@endunless

@if($mayPay && ! $deleted)
    @include('administrator.libraries.partials.payment-edit-drawer')
@endif
@include('administrator.libraries.partials.actions-script')
<script>
(function () {
    // delete: enable the button only when the typed name matches
    var i = document.getElementById('confirm_name'), b = document.getElementById('btnDeleteLib');
    if (i && b) i.addEventListener('input', function () { b.disabled = i.value.trim().toLowerCase() !== i.getAttribute('data-ax-match'); });
    // password show / hide
    document.addEventListener('click', function (e) {
        var t = e.target.closest('[data-ax-reveal-pass]'); if (!t) return;
        var f = document.querySelector(t.getAttribute('data-ax-reveal-pass')); if (!f) return;
        f.type = f.type === 'password' ? 'text' : 'password';
    });
})();
</script>
@endsection
