<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt {{ $invoice_ref_no }}</title>
    @include('receipts.partials.brand', ['part' => 'style'])
</head>
<body>
{{--
    Other payment receipt: token money / other fees (ReceiptService::otherPaymentPayload). Same data as before,
    same look as the fee receipt (receipts/partials/brand).
--}}
@php
    $money = fn ($v) => '₹' . rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.');
    $date = function ($v, $fmt = 'd M Y') { try { return $v ? \Carbon\Carbon::parse($v)->format($fmt) : '—'; } catch (\Throwable $e) { return (string) $v; } };
    $paymentTitle = $payment_title ?? ucwords(strtolower(str_replace('_', ' ', $payment_type ?? 'Other Payment')));
    $hasExpected = $expected_amount !== null && $expected_amount !== '';
    $pending = (float) ($pending_amount ?? 0);
    $isPaid = !$hasExpected || $pending <= 0.009;
    $planLabel = trim(($plan_name ?? '') . (!empty($plan_type) ? ' · ' . $plan_type : ''), ' ·');
@endphp

@include('receipts.partials.brand', [
    'part' => 'band',
    'brandName' => $library_name,
    'brandLines' => [!empty($library_no) ? 'Library ID: ' . $library_no : null, $library_address ?? null],
    'brandLogo' => $branch_logo ?? '',
    'docTitle' => 'PAYMENT RECEIPT',
    'docNo' => $invoice_ref_no,
    'docDate' => $date($invoice_date, 'd/m/Y'),
])

<div class="rc-page">
    <table class="rc-kpis">
        <tr>
            <td><div class="rc-kpi"><div class="rc-kpi-l">Receipt No.</div><div class="rc-kpi-v">{{ $invoice_ref_no }}</div></div></td>
            <td><div class="rc-kpi"><div class="rc-kpi-l">Receipt Date</div><div class="rc-kpi-v">{{ $date($invoice_date) }}</div></div></td>
            <td><div class="rc-kpi is-main"><div class="rc-kpi-l">Amount Paid</div><div class="rc-kpi-v">{{ $money($current_paid ?? 0) }}</div></div></td>
            <td><div class="rc-kpi"><div class="rc-kpi-l">Status</div>
                @if($isPaid)<span class="rc-stamp is-paid">PAID</span>@else<span class="rc-stamp is-due">BALANCE DUE</span>@endif
            </div></td>
        </tr>
    </table>

    <div class="rc-gap"></div>

    <table class="rc-cols rc-avoid">
        <tr>
            <td class="rc-col">
                <div class="rc-card">
                    <div class="rc-h">Billed to</div>
                    <div class="rc-big">{{ $learner_name }}</div>
                    <table class="rc-kv">
                        <tr><td class="k">Learner ID</td><td class="v">{{ $learner_no }}</td></tr>
                        <tr><td class="k">Seat No.</td><td class="v">{{ $seat_no }}</td></tr>
                        @if($planLabel)<tr><td class="k">Plan</td><td class="v">{{ $planLabel }}</td></tr>@endif
                    </table>
                </div>
            </td>
            <td class="rc-col">
                <div class="rc-card">
                    <div class="rc-h">Payment</div>
                    <div class="rc-big">{{ $paymentTitle }}</div>
                    <table class="rc-kv">
                        <tr><td class="k">Payment mode</td><td class="v">{{ ($payment_mode ?? '') ?: '—' }}</td></tr>
                        <tr><td class="k">Generated</td><td class="v">{{ now()->format('d/m/Y, h:i A') }}</td></tr>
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
                @if($hasExpected)
                    <tr class="is-total"><td>Expected amount<small>{{ $paymentTitle }}</small></td><td class="r">{{ $money($expected_amount) }}</td></tr>
                @endif
                <tr class="is-paid"><td>Paid now<small>{{ $date($invoice_date) }}{{ !empty($payment_mode) ? ' · ' . $payment_mode : '' }}</small></td><td class="r">{{ $money($current_paid ?? 0) }}</td></tr>
                @if($hasExpected)
                    <tr class="is-bal {{ $isPaid ? 'is-clear' : 'is-due' }}"><td>Balance due</td><td class="r">{{ $money($pending) }}</td></tr>
                @endif
            </tbody>
        </table>
    </div>

    @if(!empty($activities) && count($activities) > 1)
        <div class="rc-gap"></div>
        <div class="rc-card rc-avoid">
            <div class="rc-h">Payment history</div>
            <table class="rc-hist">
                <thead><tr><th>Type</th><th>Date &amp; time</th><th class="r">Amount</th><th>Mode</th><th class="r">Due after</th></tr></thead>
                <tbody>
                @foreach($activities as $i => $a)
                    <tr class="{{ $i % 2 ? 'z' : '' }}">
                        <td>{{ $a['payment_type'] ?: 'Cash' }}</td>
                        <td>{{ $a['date'] }}</td>
                        <td class="r green">{{ $money($a['amount'] ?? 0) }}</td>
                        <td><span class="rc-pill">{{ $a['payment_mode'] ?: 'Cash' }}</span></td>
                        <td class="r {{ ($a['due_after'] ?? 0) > 0 ? 'red' : '' }}">{{ $money($a['due_after'] ?? 0) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="rc-gap"></div>

    <table class="rc-avoid">
        <tr>
            <td class="rc-notes" style="width:62%;">
                <b style="color:#1e293b;">Notes</b>
                <ul>
                    <li>This is a computer-generated receipt; no signature is required.</li>
                    <li>This receipt is generated only for the other payment shown above.</li>
                </ul>
            </td>
            <td class="rc-thanks">Thank you!<small>{{ mb_strtoupper($library_name ?? '') }} · {{ $learner_no }}</small></td>
        </tr>
    </table>
</div>

<div class="rc-foot">
    <table>
        <tr>
            <td>{{ mb_strtoupper($library_name ?? '') }} · {{ $learner_no }} · Computer generated · {{ now()->format('d/m/Y') }}</td>
            <td style="text-align:right;">Powered by <b>Libraro</b> · www.libraro.in</td>
        </tr>
    </table>
</div>
</body>
</html>
