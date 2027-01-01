@extends('layouts.admin')
@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
@php
    $resultLabel = [
        'ok' => ['green', 'Logged in'], 'ok_new' => ['blue', 'Logged in, new device'], 'failed' => ['amber', 'Wrong password'],
        'blocked' => ['red', 'Paused after 5 tries'], 'wrong_code' => ['amber', 'Wrong 2-step code'], 'inactive' => ['neutral', 'Inactive account'],
    ];
    $deviceName = function ($ua) {
        $ua = (string) $ua;
        $browser = match (true) {
            str_contains($ua, 'Edg') => 'Edge', str_contains($ua, 'OPR') => 'Opera', str_contains($ua, 'Firefox') => 'Firefox',
            str_contains($ua, 'Chrome') || str_contains($ua, 'CriOS') => 'Chrome', str_contains($ua, 'Safari') => 'Safari', default => 'Other browser',
        };
        $os = match (true) {
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS', str_contains($ua, 'Android') => 'Android', str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'Mac', str_contains($ua, 'Linux') => 'Linux', default => 'unknown device',
        };
        return "$browser on $os";
    };
    $on = $ready && $user->hasTwoFactor();
@endphp

<x-admin.page-head title="Login security" subtitle="Your password, 2-step login and recent logins to this admin panel."
    :crumbs="['Dashboard' => route('home'), 'Login security' => route('admin.security')]" />

@unless($ready)
    <div class="ax-alert ax-alert--warning" style="margin-bottom:24px"><x-admin.icon name="triangle-alert" /><div class="ax-alert__body">2-step login and login history need a database update first. Run <b>2027_01_01_admin_login_security.sql</b>.</div></div>
@endunless

@if($codes)
    <section class="ax-card ax-sec ax-sec--codes">
        <h2 class="ax-sec__t"><x-admin.icon name="key-round" />Save your recovery codes now</h2>
        <p class="ax-small">Each code works once when your phone is not with you. Keep them somewhere safe outside this computer. They are shown only this time.</p>
        <div class="ax-sec__codes" id="recCodes">@foreach($codes as $c)<code>{{ $c }}</code>@endforeach</div>
        <div><x-admin.button variant="secondary" size="sm" icon="copy" id="copyCodes">Copy codes</x-admin.button></div>
    </section>
@endif

<div class="ax-sec__grid">
    @if($ready)
    <section class="ax-card ax-sec">
        <h2 class="ax-sec__t"><x-admin.icon name="smartphone" />2-step login <x-admin.badge :tone="$on ? 'green' : 'amber'" dot>{{ $on ? 'On' : 'Off' }}</x-admin.badge></h2>
        @if($on)
            <p class="ax-small">On since {{ $user->two_factor_confirmed_at->format('d M Y') }}. Login asks for a code from your phone. {{ count($user->two_factor_recovery_codes ?? []) }} recovery codes left.</p>
            <form method="POST" action="{{ route('admin.security.recovery') }}" class="ax-stack">
                @csrf
                <x-admin.field label="Current password" name="twofa_password"><input type="password" id="twofa_password" name="twofa_password" required maxlength="200" autocomplete="current-password" class="ax-input @error('twofa_password') is-invalid @enderror"></x-admin.field>
                <div class="ax-row">
                    <x-admin.button type="submit" variant="secondary" icon="refresh-cw">New recovery codes</x-admin.button>
                    <x-admin.button type="submit" variant="danger" formaction="{{ route('admin.security.disable') }}">Turn off</x-admin.button>
                </div>
            </form>
        @elseif($secret)
            <ol class="ax-sec__steps">
                <li>Install <b>Google Authenticator</b> or <b>Microsoft Authenticator</b> on your phone.</li>
                <li>In the app, scan this QR code.
                    <div class="ax-sec__qr">{!! $qr !!}</div>
                    <span class="ax-small">Cannot scan? Type this key: <code class="ax-sec__key">{{ trim(chunk_split($secret, 4, ' ')) }}</code></span></li>
                <li>Type the 6-digit code it shows, and your password.</li>
            </ol>
            <form method="POST" action="{{ route('admin.security.enable') }}" class="ax-stack">
                @csrf
                <div class="ax-sec__two">
                    <x-admin.field label="6-digit code" name="code"><input id="code" name="code" inputmode="numeric" maxlength="7" required autocomplete="one-time-code" class="ax-input @error('code') is-invalid @enderror"></x-admin.field>
                    <x-admin.field label="Current password" name="enable_password"><input type="password" id="enable_password" name="enable_password" required maxlength="200" autocomplete="current-password" class="ax-input @error('enable_password') is-invalid @enderror"></x-admin.field>
                </div>
                <div class="ax-row">
                    <x-admin.button type="submit" icon="check">Turn on</x-admin.button>
                    <x-admin.button type="submit" variant="ghost" formaction="{{ route('admin.security.cancel') }}" formnovalidate>Cancel</x-admin.button>
                </div>
            </form>
        @else
            <p class="ax-small">Even if someone learns your password, they cannot log in without your phone. This is the strongest protection for your account.</p>
            <form method="POST" action="{{ route('admin.security.start') }}">@csrf<x-admin.button type="submit" icon="shield-check">Set up 2-step login</x-admin.button></form>
        @endif
    </section>
    @endif

    <section class="ax-card ax-sec">
        <h2 class="ax-sec__t"><x-admin.icon name="lock" />Change password</h2>
        <form method="POST" action="{{ route('admin.security.password') }}" class="ax-stack">
            @csrf @method('PUT')
            <input type="text" name="username" value="{{ $user->email }}" autocomplete="username" hidden>
            <x-admin.field label="Current password" name="current_password"><input type="password" id="current_password" name="current_password" required maxlength="200" autocomplete="current-password" class="ax-input @error('current_password') is-invalid @enderror"></x-admin.field>
            <div class="ax-sec__two">
                <x-admin.field label="New password" name="new_password" help="10 characters or more, letters and numbers."><input type="password" id="new_password" name="new_password" required minlength="10" maxlength="200" autocomplete="new-password" class="ax-input @error('new_password') is-invalid @enderror"></x-admin.field>
                <x-admin.field label="New password again" name="new_password_confirmation"><input type="password" id="new_password_confirmation" name="new_password_confirmation" required maxlength="200" autocomplete="new-password" class="ax-input"></x-admin.field>
            </div>
            <div><x-admin.button type="submit" icon="check">Change password</x-admin.button></div>
        </form>
    </section>
</div>

@if($others->isNotEmpty())
<section class="ax-card ax-sec">
    <h2 class="ax-sec__t"><x-admin.icon name="users" />Team members with 2-step login</h2>
    <p class="ax-small">Turn it off only when a team member has lost both the phone and the recovery codes, and you have confirmed it is really them.</p>
    <form method="POST" action="{{ route('admin.security.disable-for', $others->first()->id) }}" class="ax-sec__two" id="offForm">
        @csrf
        <x-admin.field label="Team member" name="other"><select id="other" class="ax-select">@foreach($others as $o)<option value="{{ route('admin.security.disable-for', $o->id) }}">{{ $o->name }} ({{ $o->email }})</option>@endforeach</select></x-admin.field>
        <x-admin.field label="Your password" name="others_password"><input type="password" id="others_password" name="others_password" required maxlength="200" autocomplete="current-password" class="ax-input @error('others_password') is-invalid @enderror"></x-admin.field>
        <div><x-admin.button type="submit" variant="secondary">Turn off for this person</x-admin.button></div>
    </form>
</section>
@endif

@if($ready)
<x-admin.table-card id="tblLogins" search="Search email, IP or device…" :total="$logs->count()">
    <table class="ax-table" id="tblLogins" data-ax-table data-per-page="15">
        <thead><tr><th>When</th>@if($super)<th>Email</th>@endif<th>Result</th><th>IP address</th><th>Device</th></tr></thead>
        <tbody>
            @foreach($logs as $log)
                @php [$tone, $label] = $resultLabel[$log->result] ?? ['neutral', $log->result]; $at = \Carbon\Carbon::parse($log->created_at); @endphp
                <tr>
                    <td style="white-space:nowrap" title="{{ $at->diffForHumans() }}">{{ $at->format('d M Y, h:i A') }}</td>
                    @if($super)<td>{{ $log->email }}</td>@endif
                    <td><x-admin.badge :tone="$tone" dot>{{ $label }}</x-admin.badge></td>
                    <td class="ax-mono">{{ $log->ip }}</td>
                    <td>{{ $deviceName($log->user_agent) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-admin.table-card>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var c = document.getElementById('copyCodes'), o = document.getElementById('other');
    if (c) c.addEventListener('click', function () {
        var t = [].map.call(document.querySelectorAll('#recCodes code'), function (e) { return e.textContent; }).join('\n');
        navigator.clipboard && navigator.clipboard.writeText(t).then(function () { c.lastChild.textContent = ' Copied'; });
    });
    if (o) o.addEventListener('change', function () { document.getElementById('offForm').action = o.value; });
})();
</script>
@endpush
