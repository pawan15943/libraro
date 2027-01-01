@extends('layouts.admin-auth')
@section('title', 'Admin login')

@section('content')
<h1>Log in to your account</h1>
<p class="ax-auth__sub">For authorised Libraro team members only.</p>

@if($errors->has('error'))
    <div class="ax-alert ax-alert--danger" role="alert"><x-admin.icon name="triangle-alert" /><div class="ax-alert__body">{{ $errors->first('error') }}</div></div>
@elseif(session('session_expired'))
    <div class="ax-alert ax-alert--warning" role="alert"><x-admin.icon name="clock" /><div class="ax-alert__body">{{ session('session_expired') }}</div></div>
@elseif(session('success'))
    <div class="ax-alert ax-alert--success" role="status"><x-admin.icon name="circle-check" /><div class="ax-alert__body">{{ session('success') }}</div></div>
@endif

<form method="POST" action="{{ route('login.store') }}" data-main>
    @csrf
    <input type="hidden" name="user_type" value="superadmin">
    <div class="ax-auth__trap" aria-hidden="true"><label>Company URL <input type="text" name="company_url" tabindex="-1" autocomplete="off"></label></div>

    <x-admin.field label="Email address" name="email">
        <div class="ax-input-wrap">
            <x-admin.icon name="mail" size="sm" />
            <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="191" required autocomplete="username" @if(! old('email')) autofocus @endif class="ax-input @error('email') is-invalid @enderror" placeholder="Enter your email">
        </div>
    </x-admin.field>
    <x-admin.field label="Password" name="password">
        <div class="ax-input-wrap ax-input-wrap--end">
            <x-admin.icon name="lock" size="sm" />
            <input id="password" type="password" name="password" maxlength="200" required autocomplete="current-password" placeholder="Enter your password" @if(old('email')) autofocus @endif class="ax-input @error('password') is-invalid @enderror">
            <button type="button" class="ax-iconbtn" id="pwEye" aria-label="Show password" aria-pressed="false"><x-admin.icon name="eye" /></button>
        </div>
        <span class="ax-help ax-auth__caps" id="capsNote" role="status" hidden>Caps Lock is on.</span>
    </x-admin.field>
    <label class="ax-check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me signed in</label>
    <x-admin.button type="submit" size="lg" class="ax-btn--block">Log in</x-admin.button>
</form>
<p class="ax-auth__note">Forgot your password? Ask a super admin.</p>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    var pw = document.getElementById('password'), eye = document.getElementById('pwEye'), caps = document.getElementById('capsNote');
    eye.addEventListener('click', function () {
        var show = pw.type === 'password'; pw.type = show ? 'text' : 'password';
        eye.setAttribute('aria-pressed', show ? 'true' : 'false'); eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        var use = eye.querySelector('use'); use.setAttribute('href', use.getAttribute('href').replace(/#.*/, show ? '#i-eye-off' : '#i-eye'));
        pw.focus();
    });
    ['keydown', 'keyup'].forEach(function (n) { pw.addEventListener(n, function (e) { if (e.getModifierState) caps.hidden = !e.getModifierState('CapsLock'); }); });
    pw.addEventListener('blur', function () { caps.hidden = true; });
})();
</script>
@endpush
