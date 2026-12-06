<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt {{ $invoice_ref_no ?? '' }}</title>
    @include('receipts.partials.brand', ['part' => 'style'])
</head>
<body>
{{--
    Subscription receipt (ReceiptService::libraryReceiptPayload, Controller::generateReceipt). Same data as before,
    same look as the other receipts (receipts/partials/brand).
--}}
@php
    $money = function ($v) { return is_numeric($v) ? '₹' . rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.') : ($v ?: '—'); };
    $date = function ($v, $fmt = 'd M Y') { if (!$v || $v === 'NA') return '—'; try { return \Carbon\Carbon::parse($v)->format($fmt); } catch (\Throwable $e) { return (string) $v; } };
    $mode = ($payment_mode ?? null) == 1 ? 'Online' : (($payment_mode ?? null) == 2 ? 'Offline' : 'Pay Later');
    $logoRel = !empty($branch_logo) && is_file(public_path($branch_logo)) ? $branch_logo : 'img/logo-socials.png';
    $site = !empty($branch_slug) ? 'www.libraro.in/' . $branch_slug : 'www.libraro.in';
    $paid = ($paid_amount ?? null) !== null && ($paid_amount ?? 'NA') !== 'NA' ? $paid_amount : ($monthly_amount ?? null);
@endphp

@include('receipts.partials.brand', [
    'part' => 'band',
    'brandName' => $library_name ?? '',
    'brandLines' => [
        empty($library_address) ? 'Address: Not Updated Yet' : $library_address,
        trim(implode(' · ', array_filter([$library_email ?? null, !empty($library_mobile) ? '+91 ' . $library_mobile : null]))),
    ],
    'brandLogo' => $logoRel,
    'docTitle' => 'PAYMENT RECEIPT',
    'docNo' => $invoice_ref_no ?? '—',
    'docDate' => $date($transactiondate ?? null, 'd/m/Y'),
])

<div class="rc-page">
    <table class="rc-kpis">
        <tr>
            <td><div class="rc-kpi"><div class="rc-kpi-l">Invoice No.</div><div class="rc-kpi-v">{{ $invoice_ref_no ?? '—' }}</div></div></td>
            <td><div class="rc-kpi"><div class="rc-kpi-l">Payment Date</div><div class="rc-kpi-v">{{ $date($transactiondate ?? null) }}</div></div></td>
            <td><div class="rc-kpi is-main"><div class="rc-kpi-l">Amount Paid</div><div class="rc-kpi-v">{{ $money($paid) }}</div></div></td>
            <td><div class="rc-kpi"><div class="rc-kpi-l">Status</div><span class="rc-stamp is-paid">SUCCESS</span></div></td>
        </tr>
    </table>

    <div class="rc-gap"></div>

    <table class="rc-cols rc-avoid">
        <tr>
            <td class="rc-col">
                <div class="rc-card">
                    <div class="rc-h">Subscriber details</div>
                    <div class="rc-big">{{ $name ?? '' }}</div>
                    <table class="rc-kv">
                        <tr><td class="k">Email</td><td class="v">{{ empty($email) || $email === 'NA' ? 'Not Updated Yet' : $email }}</td></tr>
                        <tr><td class="k">Website</td><td class="v"><a href="{{ !empty($branch_slug) ? url('library-detail/' . $branch_slug) : 'https://www.libraro.in/' }}" style="color:#1d3c86;text-decoration:none;">{{ $site }}</a></td></tr>
                    </table>
                </div>
            </td>
            <td class="rc-col">
                <div class="rc-card">
                    <div class="rc-h">Subscription details</div>
                    <div class="rc-big">{{ $subscription ?? '' }}</div>
                    <table class="rc-kv">
                        @if(!empty($month) && $month !== 'NA')<tr><td class="k">Duration</td><td class="v">{{ $month }} Month(s)</td></tr>@endif
                        <tr><td class="k">Start date</td><td class="v">{{ $date($transactiondate ?? null) }}</td></tr>
                        <tr><td class="k">End date</td><td class="v">{{ $date($end_date ?? null) }}</td></tr>
                        @if(!empty($shift_timing))<tr><td class="k">Shift timing</td><td class="v">{{ $shift_timing }}</td></tr>@endif
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <div class="rc-gap"></div>

    <div class="rc-items rc-avoid">
        <table>
            <thead><tr><th>Description</th><th class="r" style="width:30%;">Amount</th></tr></thead>
            <tbody>
                <tr><td>{{ $subscription ?? 'Subscription' }}<small>{{ !empty($month) && $month !== 'NA' ? $month . ' Month(s) · ' : '' }}{{ $date($transactiondate ?? null) }} – {{ $date($end_date ?? null) }}</small></td><td class="r">{{ $money($monthly_amount ?? null) }}</td></tr>
                <tr class="is-total"><td>Total amount</td><td class="r">{{ $money($monthly_amount ?? null) }}</td></tr>
                <tr class="is-paid"><td>Amount paid<small>{{ $date($transactiondate ?? null) }} · {{ $mode }}</small></td><td class="r">{{ $money($paid) }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="rc-gap"></div>

    <table class="rc-avoid">
        <tr>
            <td class="rc-notes" style="width:62%;">
                <b style="color:#1e293b;">Terms &amp; Conditions</b>
                <ul>
                    <li>This is a computer-generated receipt; no signature is required.</li>
                    <li>All subscription plans (Basic, Standard, and Premium) are non-refundable and non-transferable.</li>
                    <li>Plan upgrades are available at any time with additional charges applied.</li>
                </ul>
                <b style="color:#1e293b;">Refund Policy</b>
                <ul>
                    <li>No refunds will be issued once the subscription is activated. Please review your plan carefully before making a purchase.</li>
                </ul>
            </td>
            <td class="rc-thanks">Thank you!<small>{{ mb_strtoupper($library_name ?? '') }}</small></td>
        </tr>
    </table>
</div>

<div class="rc-foot">
    <table>
        <tr>
            <td><b>Website:</b> {{ $site }} · <b>Call us:</b> +91-{{ $library_mobile ?? '' }}@if(!empty($library_address)) · <b>Head office:</b> {{ $library_address }}@endif</td>
            <td style="text-align:right;">Powered by <b>Libraro</b></td>
        </tr>
    </table>
</div>
</body>
</html>
