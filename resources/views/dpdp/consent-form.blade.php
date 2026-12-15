<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Data Consent Form {{ $form_no }}</title>
    @include('receipts.partials.brand', ['part' => 'style'])
    <style>
        /* one A4 page: tighter than the receipt defaults */
        .rc-page { padding: 16px 32px 54px; }
        .rc-card { padding: 9px 12px; }
        .rc-kv td { padding: 1.5px 0; font-size: 9px; }
        .rc-big { font-size: 12.5px; margin-bottom: 2px; }
        .cf-intro { font-size: 9px; color: #334155; line-height: 1.5; margin: 0; }
        .cf-sec { margin-top: 10px; }
        .cf-p { font-size: 9px; color: #334155; line-height: 1.5; margin: 0 0 4px; }
        .cf-ul { margin: 0; padding-left: 13px; font-size: 8.8px; color: #334155; line-height: 1.45; }
        .cf-ul li { margin-bottom: 1px; }
        .cf-ul b { color: #0f172a; }
        .cf-blank { color: #94a3b8; font-weight: normal; }
        .cf-items td { font-size: 8.8px; padding: 4px 10px; }
        .cf-items th { padding: 5px 10px; }
        .cf-opt td { padding: 4px 0; border-bottom: 1px solid #eef2f7; font-size: 9.5px; color: #1e293b; }
        .cf-opt td.yn { width: 120px; text-align: right; white-space: nowrap; font-weight: bold; color: #0f172a; }
        .cf-box { font-size: 12px; }
        .cf-decl { border: 1.5px solid #c9d6f3; background: #eef3fc; border-radius: 10px; padding: 9px 12px; font-size: 9px; color: #0f172a; line-height: 1.6; }
        .cf-signs td.cf-sign { padding: 0 7px; }
        .cf-signs td.cf-sign:first-child { padding-left: 0; }
        .cf-signs td.cf-sign:last-child { padding-right: 0; }
        .cf-sign-box { border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px 9px; }
        .cf-sign-space { height: 40px; border-bottom: 1px solid #94a3b8; }
        .cf-sign-l { font-size: 8px; letter-spacing: 1.2px; text-transform: uppercase; color: #1d3c86; font-weight: bold; margin-top: 6px; }
        .cf-sign-m { font-size: 8.5px; color: #64748b; margin-top: 3px; }
        .cf-two td.rc-col { vertical-align: top; }
        .cf-contact { font-size: 9px; color: #334155; line-height: 1.5; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 12px; }
        .cf-contact b { color: #0f172a; }
        .cf-end td.rc-col { vertical-align: top; }
        .cf-minor { display: inline-block; margin-left: 6px; padding: 1px 7px; border-radius: 99px; background: #fef3c7; color: #b45309; font-size: 8px; font-weight: bold; letter-spacing: .5px; }
    </style>
</head>
<body>
{{--
    Learner data consent form under the DPDP Act, 2023 (DpdpController::consentForm, DpdpService::consentPayload,
    docs/DPDP.md). Pre-filled from the portal; the library prints it, the learner signs it (the only
    signature on the form) and the library keeps it. One A4 page. English only (dompdf cannot shape Indic scripts well).
--}}
@php
    $v = fn ($x) => trim((string) $x) !== '' ? e($x) : '<span class="cf-blank">________________________</span>';
    $box = '<span class="cf-box">&#9744;</span>';
    $lib = $library_name !== '' ? mb_strtoupper($library_name) : 'the Library';
@endphp

{{-- fixed footer first, so dompdf repeats it on every page --}}
<div class="rc-foot">
    <table>
        <tr>
            <td>Form <b>{{ $form_no }}</b> · Version {{ $version }} · Generated {{ $generated_at->format('d M Y, h:i A') }} · Keep this signed form in the Library's records.</td>
            <td style="text-align: right; white-space: nowrap;">Powered by <b>Libraro</b></td>
        </tr>
    </table>
</div>

@include('receipts.partials.brand', [
    'part' => 'band',
    'brandName' => $library_name,
    'brandLines' => [
        !empty($library_no) ? 'Library ID: ' . $library_no : null,
        $branch_name ?: null,
        $branch_address ?: null,
    ],
    'brandLogo' => $branch_logo ?? '',
    'docTitle' => 'DATA CONSENT FORM',
    'docNo' => $form_no,
    'docDate' => $generated_at->format('d/m/Y'),
])

<div class="rc-page">
    <p class="cf-intro">
        This form is given under the <b>Digital Personal Data Protection Act, 2023</b>. It tells you what personal data
        <b>{{ $lib }}</b> ("the Library") collects about you, why, and what your rights are. Please read it, tick your
        choices and sign. You may ask the Library any question before signing.
    </p>

    {{-- learner details --}}
    <table class="rc-cols" style="margin-top: 9px;">
        <tr>
            <td class="rc-col">
                <div class="rc-card">
                    <div class="rc-h">Learner details</div>
                    <div class="rc-big">{{ $learner_name }} @if($is_minor)<span class="cf-minor">UNDER 18</span>@endif</div>
                    <table class="rc-kv">
                        <tr><td class="k">Learner No.</td><td class="v">{!! $v($learner_no) !!}</td></tr>
                        <tr><td class="k">Mobile</td><td class="v">{!! $v($mobile) !!}</td></tr>
                        <tr><td class="k">Alternate mobile</td><td class="v">{!! $v($alternate_mobile) !!}</td></tr>
                        <tr><td class="k">Email</td><td class="v">{!! $v($email) !!}</td></tr>
                        <tr><td class="k">Date of birth</td><td class="v">{!! $v($dob . ($age !== null ? ' (' . $age . ' yrs)' : '')) !!}</td></tr>
                    </table>
                </div>
            </td>
            <td class="rc-col">
                <div class="rc-card">
                    <div class="rc-h">More details</div>
                    <table class="rc-kv">
                        <tr><td class="k">Father / Guardian</td><td class="v">{!! $v($father_name) !!}</td></tr>
                        <tr><td class="k">Address</td><td class="v">{!! $v($address) !!}</td></tr>
                        <tr><td class="k">ID proof</td><td class="v">{!! $v(trim($id_proof_name . ($id_proof_masked !== '' ? ' · ' . $id_proof_masked : ''), ' ·')) !!}</td></tr>
                        <tr><td class="k">Seat / Plan</td><td class="v">{!! $v(trim($seat_no . ($plan !== '' ? ' · ' . $plan : ''), ' ·')) !!}</td></tr>
                        <tr><td class="k">Joined on</td><td class="v">{!! $v($joined) !!}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    {{-- what and why --}}
    <div class="cf-sec rc-avoid">
        <div class="rc-h">1. Data we collect and why</div>
        <table class="rc-items cf-items">
            <tr><th style="width: 42%;">Data</th><th>Purpose</th></tr>
            <tr><td>Name, mobile, email, address, date of birth, father / guardian name</td><td>Admission, identifying and contacting you, emergency contact</td></tr>
            <tr><td>ID proof type and number{{ $has_photo ? ', photograph' : ', photograph (if given)' }}</td><td>Verifying identity, ID card, safety of the premises</td></tr>
            <tr><td>Seat, plan, shift, fees and payments</td><td>Seat booking, billing, receipts and accounts</td></tr>
            <tr><td>Attendance (entry / exit time)</td><td>Attendance records and safety of the premises</td></tr>
        </table>
    </div>

    {{-- use and rights, side by side so the form stays on one page --}}
    <table class="rc-cols cf-sec cf-two">
        <tr>
            <td class="rc-col">
                <div class="rc-h">2. How your data is used and kept</div>
                <ul class="cf-ul">
                    <li>Used <b>only</b> for the purposes above. It is <b>never sold</b>.</li>
                    <li>Stored on <b>Libraro</b>, the software the Library uses, only on the Library's behalf.</li>
                    <li>Payments go through the provider you choose (UPI / Razorpay). Shared with authorities only if the law requires.</li>
                    <li>Kept while you are a member, then only as long as accounts or the law need. Then deleted.</li>
                </ul>
            </td>
            <td class="rc-col">
                <div class="rc-h">3. Your rights</div>
                <ul class="cf-ul">
                    <li><b>Access</b> a summary of your data.</li>
                    <li><b>Correct or delete</b> your data.</li>
                    <li><b>Withdraw consent</b> any time, as easily as you gave it.</li>
                    <li><b>Complain</b> to the Library (below), then to the Data Protection Board of India.</li>
                    <li><b>Nominate</b> a person to use these rights for you.</li>
                </ul>
            </td>
        </tr>
    </table>

    {{-- contact, on one line --}}
    <div class="cf-sec rc-avoid">
        <div class="rc-h">4. Contact for data requests and complaints</div>
        <div class="cf-contact">
            <b>{{ mb_strtoupper($library_name) }}{{ $branch_name ? ' · ' . $branch_name : '' }}</b>
            &nbsp;·&nbsp; {!! $v($library_owner) !!} &nbsp;·&nbsp; {!! $v($contact_mobile) !!} &nbsp;·&nbsp; {!! $v($contact_email) !!}
        </div>
    </div>

    {{-- optional consents --}}
    <div class="cf-sec rc-avoid">
        <div class="rc-h">5. Your choices (tick one in each row)</div>
        <table class="cf-opt">
            <tr><td>Fee reminders, receipts and notices on WhatsApp / SMS / email</td><td class="yn">{!! $box !!} Yes &nbsp; {!! $box !!} No</td></tr>
            <tr><td>My photograph on my ID card and in the Library's records</td><td class="yn">{!! $box !!} Yes &nbsp; {!! $box !!} No</td></tr>
            <tr><td>Offers, new plans and events from the Library</td><td class="yn">{!! $box !!} Yes &nbsp; {!! $box !!} No</td></tr>
        </table>
    </div>

    {{-- declaration + the learner's signature (the only signature on the form) --}}
    <table class="rc-cols cf-sec cf-end rc-avoid">
        <tr>
            <td class="rc-col" style="width: 58%;">
                <div class="rc-h">6. Declaration</div>
                <div class="cf-decl">
                    I have read (or had explained to me) this form in a language I understand. The details above are correct.
                    I freely give my consent to <b>{{ $lib }}</b> to collect and use my personal data for the purposes stated above,
                    and I know I can withdraw it at any time.
                </div>
            </td>
            <td class="rc-col" style="width: 42%;">
                <div class="rc-h">7. Learner's signature</div>
                <div class="cf-sign-box">
                    <div class="cf-sign-space"></div>
                    <div class="cf-sign-l">Signature of {{ $learner_name ?: 'learner' }}</div>
                    <div class="cf-sign-m">Date: ____________ &nbsp;·&nbsp; Place: ______________</div>
                </div>
            </td>
        </tr>
    </table>
</div>

</body>
</html>
