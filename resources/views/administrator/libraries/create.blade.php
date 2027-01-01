@extends('layouts.admin')

@section('title', 'Add library')
@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
<x-admin.page-head title="Add library" subtitle="Create a library account for an owner. They get a verification code by email and can log in to the app and the web panel."
    :crumbs="['Dashboard' => route('home'), 'Libraries' => route('library'), 'Add library' => route('library.create')]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('library')">All libraries</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

@if($errors->any())
    <x-admin.alert tone="danger" title="Please fix the highlighted fields">{{ $errors->count() }} {{ $errors->count() === 1 ? 'field needs' : 'fields need' }} attention.</x-admin.alert>
@endif

<div class="ax-newlib" style="margin-top:24px">
    <form method="POST" action="{{ route('admin.library.create.store') }}" class="ax-form" id="newLibForm" novalidate>
        @csrf
        <div class="ax-card">
            <x-admin.form-section title="Library" description="The name the owner and learners see.">
                <div class="ax-fgrid">
                    <x-admin.field label="Library name" name="library_name" required class="is-full">
                        <input type="text" id="library_name" name="library_name" maxlength="191" class="ax-input @error('library_name') is-invalid @enderror" value="{{ old('library_name') }}" placeholder="e.g. Saraswati Study Point" autocomplete="off" autofocus>
                    </x-admin.field>
                    <x-admin.field label="Owner name" name="library_owner" help="Optional.">
                        <input type="text" id="library_owner" name="library_owner" maxlength="50" class="ax-input @error('library_owner') is-invalid @enderror" value="{{ old('library_owner') }}" autocomplete="off">
                    </x-admin.field>
                    <x-admin.field label="Mobile number" name="library_mobile" required>
                        <div class="ax-prefix">
                            <span class="ax-prefix__p">+91</span>
                            <input type="tel" id="library_mobile" name="library_mobile" maxlength="10" inputmode="numeric" class="ax-input @error('library_mobile') is-invalid @enderror" value="{{ old('library_mobile') }}" placeholder="10 digits" autocomplete="off">
                        </div>
                    </x-admin.field>
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Login" description="The owner signs in with this email.">
                <div class="ax-stack" style="gap:16px">
                    <x-admin.field label="Login email" name="email" required help="A 6-digit verification code is sent here.">
                        <input type="email" id="email" name="email" maxlength="191" class="ax-input @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="owner@example.com" autocomplete="off">
                    </x-admin.field>
                    <div class="ax-pwnote">
                        <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="key-round" /></span>
                        <div>
                            <p class="ax-ttl">Password is created for you</p>
                            <p class="ax-small">A strong password is generated when you save and shown once on the next page, so you can share it with the owner. They can change it after logging in.</p>
                        </div>
                    </div>
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Referral" description="Optional. Only if another library referred this one.">
                <x-admin.field label="Referral code" name="referral_code" help="The referring library's code, e.g. LIB-321-E1JL. Leave empty if none.">
                    <input type="text" id="referral_code" name="referral_code" maxlength="100" class="ax-input @error('referral_code') is-invalid @enderror" value="{{ old('referral_code') }}" style="max-width:280px;text-transform:uppercase" autocomplete="off">
                </x-admin.field>
            </x-admin.form-section>
        </div>

        <div class="ax-actionbar">
            <span class="ax-actionbar__note">Next: set up branch and plans from the library page.</span>
            <x-admin.button variant="secondary" :href="route('library')">Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check" id="newLibSave">Create library</x-admin.button>
        </div>
    </form>

    <aside class="ax-card ax-newlib__steps" aria-label="What happens next">
        <p class="ax-caption" style="margin-bottom:12px">What happens next</p>
        <ol>
            <li><span>1</span><div><b>Account is created</b><small>with a strong password you can copy</small></div></li>
            <li><span>2</span><div><b>Owner verifies email</b><small>with the code we email them</small></div></li>
            <li><span>3</span><div><b>Set up the library</b><small>branch, shifts, plans and subscription from its page</small></div></li>
        </ol>
    </aside>
</div>

<script>
(function () {
    var form = document.getElementById('newLibForm'), mobile = document.getElementById('library_mobile');
    mobile.addEventListener('input', function () { var v = mobile.value.replace(/\D/g, '').slice(0, 10); if (v !== mobile.value) mobile.value = v; });
    form.addEventListener('submit', function () { var b = document.getElementById('newLibSave'); b.classList.add('is-loading'); b.setAttribute('aria-busy', 'true'); });
})();
</script>
@endsection
