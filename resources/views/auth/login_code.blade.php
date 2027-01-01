@extends('layouts.admin-auth')
@section('title', '2-step login')

@section('content')
<h1>Enter your code</h1>
<p class="ax-auth__sub">Type the 6-digit code from your authenticator app.</p>

<form method="POST" action="{{ route('login.administrator.code.store') }}" data-main>
    @csrf
    <x-admin.field label="Code" name="code" help="No phone? Use a recovery code.">
        <input id="code" name="code" type="text" maxlength="20" required autofocus autocomplete="one-time-code" autocapitalize="off" spellcheck="false" class="ax-input ax-auth__code @error('code') is-invalid @enderror">
    </x-admin.field>
    <x-admin.button type="submit" size="lg" class="ax-btn--block">Verify and log in</x-admin.button>
</form>
<p class="ax-auth__note"><a href="{{ route('login.administrator') }}">Back to login</a></p>
@endsection
