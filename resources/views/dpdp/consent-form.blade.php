<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Data Consent Form {{ $form_no }}</title>
    @include('receipts.partials.brand', ['part' => 'style'])
    <style>
        .cf-intro { font-size: 9.5px; color: #334155; line-height: 1.55; }
        .cf-sec { margin-top: 14px; }
        .cf-p { font-size: 9px; color: #334155; line-height: 1.55; margin: 0 0 4px; }
        .cf-ul { margin: 2px 0 0; padding-left: 14px; font-size: 9px; color: #334155; line-height: 1.55; }
        .cf-ul li { margin-bottom: 2px; }
        .cf-ul b { color: #0f172a; }
        .cf-blank { color: #94a3b8; font-weight: normal; }
        .cf-items td { font-size: 9px; padding: 6px 12px; }
        .cf-items th { padding: 7px 12px; }
        .cf-opt td { padding: 6px 0; border-bottom: 1px solid #eef2f7; font-size: 9.5px; color: #1e293b; }
        .cf-opt td.yn { width: 120px; text-align: right; white-space: nowrap; font-weight: bold; color: #0f172a; }
        .cf-box { font-size: 12px; }
        .cf-decl { border: 1.5px solid #c9d6f3; background: #eef3fc; border-radius: 10px; padding: 11px 14px; font-size: 9.5px; color: #0f172a; line-height: 1.6; }
        .cf-signs td.cf-sign { padding: 0 7px; }
        .cf-signs td.cf-sign:first-child { padding-left: 0; }
        .cf-signs td.cf-sign:last-child { padding-right: 0; }
        .cf-sign-box { border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px 9px; }
        .cf-sign-space { height: 46px; border-bottom: 1px solid #94a3b8; }
        .cf-sign-l { font-size: 8px; letter-spacing: 1.2px; text-transform: uppercase; color: #1d3c86; font-weight: bold; margin-top: 6px; }
        .cf-sign-m { font-size: 8.5px; color: #64748b; margin-top: 3px; }
        .cf-minor { display: inline-block; margin-left: 6px; padding: 1px 7px; border-radius: 99px; background: #fef3c7; color: #b45309; font-size: 8px; font-weight: bold; letter-spacing: .5px; }
    </style>
</head>
<body>
{{--
    Learner data consent form under the DPDP Act, 2023 (DpdpController::consentForm, DpdpService::consentPayload,
    docs/DPDP.md). Pre-filled from the portal; the library prints it, the learner (and a parent / guardian if under
    18 or age unknown) signs it, and the library keeps it. English only (dompdf cannot shape Indic scripts well).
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
    <table class="rc-cols" style="margin-top: 12px;">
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
            <tr><th style="width: 38%;">Data</th><th>Purpose</th></tr>
            <tr><td>Name, mobile, email, address, date of birth, father / guardian name</td><td>Admission, identifying you, contacting you, emergency contact</td></tr>
            <tr><td>ID proof type and number{{ $has_photo ? ', photograph' : ', photograph (if given)' }}</td><td>Verifying identity, ID card, safety of the premises</td></tr>
            <tr><td>Seat, plan, shift, fees and payments</td><td>Seat booking, billing, receipts and accounts</td></tr>
            <tr><td>Attendance (entry / exit time)</td><td>Attendance records and safety of the premises</td></tr>
        </table>
    </div>

    {{-- use, sharing, retention --}}
    <div class="cf-sec rc-avoid">
        <div class="rc-h">2. How your data is used, shared and kept</div>
        <ul class="cf-ul">
            <li>Your data is used <b>only</b> for the purposes above. It is <b>not sold</b> to anyone.</li>
            <li>It is stored on <b>Libraro</b>, the software the Library uses to manage seats and fees. Libraro processes it only on the Library's behalf.</li>
            <li>Payment details are handled by the payment provider you choose (e.g. UPI / Razorpay). Data may be shared with authorities only where the law requires.</li>
            <li>The Library keeps your data while you are a member, and after you leave only as long as needed for accounts or the law. Then it is deleted.</li>
            <li>Reasonable security is used: limited staff access, password-protected software and safe storage of paper forms.</li>
        </ul>
    </div>

    {{-- rights --}}
    <div class="cf-sec rc-avoid">
        <div class="rc-h">3. Your rights</div>
        <ul class="cf-ul">
            <li><b>Access:</b> ask for a summary of the data the Library holds about you.</li>
            <li><b>Correction and erasure:</b> ask the Library to correct, complete, update or delete your data.</li>
            <li><b>Withdraw consent:</b> at any time, as easily as you gave it. Data already used stays lawful; services that need the data may stop.</li>
            <li><b>Grievance:</b> raise a complaint with the Library (contact below). If not resolved, you may complain to <b>the Data Protection Board of India</b>.</li>
            <li><b>Nominate:</b> name a person to use these rights for you in case of death or incapacity.</li>
        </ul>
    </div>

    {{-- contact: page 2 starts here, with its own top space (the page has no margin, for the band) --}}
    <div class="cf-sec rc-avoid" style="page-break-before: always; padding-top: 36px; margin-top: 0;">
        <div class="rc-h">4. Contact for data requests and complaints</div>
        <div class="rc-card">
            <table class="rc-kv">
                <tr><td class="k">Library</td><td class="v">{{ mb_strtoupper($library_name) }}{{ $branch_name ? ' · ' . $branch_name : '' }}</td></tr>
                <tr><td class="k">Contact person</td><td class="v">{!! $v($library_owner) !!}</td></tr>
                <tr><td class="k">Mobile</td><td class="v">{!! $v($contact_mobile) !!}</td></tr>
                <tr><td class="k">Email</td><td class="v">{!! $v($contact_email) !!}</td></tr>
            </table>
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

    {{-- declaration --}}
    <div class="cf-sec rc-avoid">
        <div class="rc-h">6. Declaration</div>
        <div class="cf-decl">
            I have read (or had explained to me) this form in a language I understand. The details above are correct.
            I freely give my consent to <b>{{ $lib }}</b> to collect and use my personal data for the purposes stated above.
            I know I can withdraw this consent at any time.
            @if($needs_guardian)
                <br><b>Parent / Guardian:</b> I am the parent / lawful guardian of the learner and I give this consent on their behalf.
            @endif
        </div>
    </div>

    {{-- signatures --}}
    <table class="rc-cols cf-signs cf-sec rc-avoid">
        <tr>
            <td class="cf-sign" style="width: {{ $needs_guardian ? '33.3%' : '50%' }};">
                <div class="cf-sign-box">
                    <div class="cf-sign-space"></div>
                    <div class="cf-sign-l">Learner's signature</div>
                    <div class="cf-sign-m">{{ $learner_name }} · Date: ____________</div>
                </div>
            </td>
            @if($needs_guardian)
            <td class="cf-sign" style="width: 33.3%;">
                <div class="cf-sign-box">
                    <div class="cf-sign-space"></div>
                    <div class="cf-sign-l">Parent / Guardian</div>
                    <div class="cf-sign-m">Name: {{ $father_name ?: '________________' }} · Relation: ________</div>
                </div>
            </td>
            @endif
            <td class="cf-sign" style="width: {{ $needs_guardian ? '33.3%' : '50%' }};">
                <div class="cf-sign-box">
                    <div class="cf-sign-space"></div>
                    <div class="cf-sign-l">For the Library (sign &amp; stamp)</div>
                    <div class="cf-sign-m">Name: ________________ · Date: ____________</div>
                </div>
            </td>
        </tr>
    </table>
    @if($needs_guardian && !$is_minor)
        <p class="cf-p" style="margin-top: 6px; color: #64748b;">Date of birth is not on record: if the learner is under 18, a parent / guardian must sign.</p>
    @endif
</div>

</body>
</html>
