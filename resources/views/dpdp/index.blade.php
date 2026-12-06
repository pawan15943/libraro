@extends('layouts.library')

@section('title', __('Data protection (DPDP)'))

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-opform.css') }}?v={{ @filemtime(public_path('css/lb-opform.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-pages.css') }}?v={{ @filemtime(public_path('css/lb-pages.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-dpdp.css') }}?v={{ @filemtime(public_path('css/lb-dpdp.css')) }}">
@endpush

@section('content')
{{--
    DPDP Act page (DpdpController::index, docs/DPDP.md): what the Digital Personal Data Protection Act, 2023
    asks of the library, what Libraro does, how to use the learner consent forms, and the owner's acceptance
    (checkbox + name, stored in library_dpdp_acceptances). Consent forms unlock once accepted.
--}}
@php
    $duties = [
        ['file-text', 'Tell learners and take consent', 'Before you collect a learner\'s details, tell them what you collect and why, and get their consent. The signed consent form does this.'],
        ['list-checks', 'Collect only what you need', 'Ask only for details you need to run the library: name, mobile, seat, plan, payments, and ID proof where required.'],
        ['locate-fixed', 'Use data only for that purpose', 'Use learner data for admission, seat booking, fees, attendance and reminders. Do not sell it or share it for unrelated marketing.'],
        ['users-round', 'Parent consent for minors', 'For a learner under 18, a parent or guardian must sign the consent form.'],
        ['lock-keyhole', 'Keep data safe', 'Give portal access only to trusted staff, keep paper forms and ID copies locked away, and never share passwords.'],
        ['user-check', 'Respect learners\' rights', 'If a learner asks to see, correct or delete their data, or withdraws consent, act on it without delay.'],
        ['trash', 'Delete when no longer needed', 'When a learner leaves and you no longer need their data for accounts or the law, delete it.'],
        ['circle-alert', 'Report a data breach', 'If learner data leaks or is misused, inform the affected learners and the Data Protection Board of India.'],
        ['clipboard-check', 'Keep signed forms safely', 'Store each signed consent form for as long as you hold that learner\'s data. It is your proof of consent.'],
    ];
    $libraro = [
        ['shield-check', 'Stores data securely', 'Learner data is kept on secured servers with encrypted connections (HTTPS).'],
        ['user-cog', 'Role-based access', 'Staff see only what their permissions allow.'],
        ['ban', 'Never sells your data', 'Libraro processes learner data only to run your library\'s account, on your instructions.'],
        ['file-text', 'Ready consent forms', 'A pre-filled consent form for every learner, ready to print and sign.'],
    ];
    $steps = [
        'Open the learner\'s profile and tap Consent form.',
        'Print the form. All details are filled in from the portal.',
        'Ask the learner (and a parent, if under 18) to read, tick their choices and sign.',
        'Sign and stamp it for the library, and keep it in your records.',
    ];
@endphp

<div class="lpg ldp">
    {{-- title + trail come from the layout (AppServiceProvider breadcrumbs) --}}
    <p class="ldp-sub">{{ __('Digital Personal Data Protection Act, 2023: what it means for your library') }}</p>


    {{-- status --}}
    @if($acceptance)
        <section class="ldp-hero is-ok">
            <span class="ldp-hero-ic"><x-lb-icon name="shield-check" /></span>
            <span class="ldp-hero-t">
                <b>{{ __('Accepted') }}</b>
                <small>{{ __('Accepted by :name on :date', ['name' => $acceptance->accepted_name, 'date' => \Carbon\Carbon::parse($acceptance->accepted_at)->format('d M Y, h:i A')]) }} · {{ __('Version :v', ['v' => $acceptance->version]) }}</small>
            </span>
            <span class="ldp-hero-tag">{{ __('Consent forms unlocked') }}</span>
        </section>
    @else
        <section class="ldp-hero is-due">
            <span class="ldp-hero-ic"><x-lb-icon name="circle-alert" /></span>
            <span class="ldp-hero-t">
                <b>{{ __('Not accepted yet') }}</b>
                <small>{{ __('Read this page and accept it at the bottom to download learner consent forms.') }}</small>
            </span>
        </section>
    @endif

    {{-- roles --}}
    <section class="ldp-sec">
        <div class="ldp-sec-h"><span class="ldp-sec-ic"><x-lb-icon name="scale" /></span><span><b>{{ __('Who is responsible') }}</b><small>{{ __('Under the Act, each side has a role.') }}</small></span></div>
        <div class="ldp-roles">
            <div class="ldp-role is-you">
                <small>{{ __('Your library') }}</small>
                <b>{{ __('Data Fiduciary') }}</b>
                <p>{{ __('You decide what learner data to collect and why. You are responsible for taking consent and using the data correctly.') }}</p>
            </div>
            <div class="ldp-role">
                <small>Libraro</small>
                <b>{{ __('Data Processor') }}</b>
                <p>{{ __('Libraro stores and processes the data for you, only to run your library\'s account.') }}</p>
            </div>
        </div>
    </section>

    {{-- duties --}}
    <section class="ldp-sec">
        <div class="ldp-sec-h"><span class="ldp-sec-ic"><x-lb-icon name="list-checks" /></span><span><b>{{ __('What your library must do') }}</b><small>{{ __('Follow these to stay on the right side of the Act.') }}</small></span></div>
        <ul class="ldp-list">
            @foreach($duties as [$ic, $t, $d])
                <li><span class="ldp-li-ic"><x-lb-icon :name="$ic" /></span><span><b>{{ __($t) }}</b><small>{{ __($d) }}</small></span></li>
            @endforeach
        </ul>
    </section>

    {{-- libraro --}}
    <section class="ldp-sec">
        <div class="ldp-sec-h"><span class="ldp-sec-ic"><x-lb-icon name="shield-check" /></span><span><b>{{ __('What Libraro does for you') }}</b></span></div>
        <ul class="ldp-grid">
            @foreach($libraro as [$ic, $t, $d])
                <li><x-lb-icon :name="$ic" /><b>{{ __($t) }}</b><small>{{ __($d) }}</small></li>
            @endforeach
        </ul>
    </section>

    {{-- how to --}}
    <section class="ldp-sec">
        <div class="ldp-sec-h"><span class="ldp-sec-ic"><x-lb-icon name="file-text" /></span><span><b>{{ __('How to use consent forms') }}</b><small>{{ __('One signed form per learner.') }}</small></span></div>
        <ol class="ldp-steps">
            @foreach($steps as $i => $s)
                <li><span>{{ $i + 1 }}</span>{{ __($s) }}</li>
            @endforeach
        </ol>
    </section>

    {{-- acceptance --}}
    <section class="ldp-sec ldp-accept" id="accept">
        <div class="ldp-sec-h"><span class="ldp-sec-ic"><x-lb-icon name="badge-check" /></span><span><b>{{ __('Your confirmation') }}</b></span></div>
        @if($acceptance)
            <p class="ldp-done"><x-lb-icon name="circle-check" />{{ __('You have confirmed these terms. Keep following them for every learner.') }}</p>
        @elseif(!$ready)
            <p class="ldp-note">{{ __('Data protection is not set up yet. Please try again later.') }}</p>
        @elseif(!$canAccept)
            <p class="ldp-note"><x-lb-icon name="info" />{{ __('Only the library owner can accept these terms. Ask the owner to sign in and accept.') }}</p>
        @else
            <form method="POST" action="{{ route('dpdp.accept') }}" class="ldp-form" novalidate>
                @csrf
                <label class="ldp-check">
                    <input type="checkbox" name="agree" value="1" @checked(old('agree'))>
                    <span>{{ __('I have read this page. On behalf of :library, I agree to collect and use learner data as described, take signed consent from every learner, and keep it safely.', ['library' => mb_strtoupper($libraryName)]) }}</span>
                </label>
                @error('agree')<p class="lef-err">{{ $message }}</p>@enderror
                <label class="ldp-name">
                    <span>{{ __('Your full name') }}</span>
                    <input type="text" name="accepted_name" value="{{ old('accepted_name', $ownerName) }}" maxlength="150" autocomplete="name" required>
                </label>
                @error('accepted_name')<p class="lef-err">{{ $message }}</p>@enderror
                <button type="submit" class="lp-btn"><x-lb-icon name="shield-check" />{{ __('Accept and continue') }}</button>
            </form>
        @endif
    </section>

    <p class="ldp-legal">{{ __('This page is general guidance, not legal advice. For questions about your case, talk to a lawyer.') }}</p>
</div>
@endsection
