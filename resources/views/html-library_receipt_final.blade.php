<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt {{ $invoice_ref_no }}</title>
    @include('receipts.partials.brand', ['part' => 'style'])
</head>
<body>
{{--
    Learner fee receipt (ReceiptService::pdf, learnerReceiptPayloadByTransactionId). Branded with the library;
    the same data as before, laid out as an invoice. Receipts stay in English.
--}}
@php
    $money = fn ($v) => '₹' . rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.');
    $date = function ($v, $fmt = 'd M Y') { try { return $v ? \Carbon\Carbon::parse($v)->format($fmt) : '—'; } catch (\Throwable $e) { return (string) $v; } };
    $pending = (float) ($pending_amount ?? 0);
    $isPaid = $pending <= 0.009;
    $currentTxnId = (int) ($current_transaction_id ?? 0);
    // the mode of this payment: the last history row of this bill
    $thisRows = collect($activities ?? [])->filter(fn ($a) => (int) ($a['learner_transaction_id'] ?? 0) === 0 || (int) ($a['learner_transaction_id'] ?? 0) === $currentTxnId);
    $paidMode = optional($thisRows->last())['payment_mode'] ?? '';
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
    {{-- summary --}}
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

    {{-- learner + subscription --}}
    <table class="rc-cols rc-avoid">
        <tr>
            <td class="rc-col">
                <div class="rc-card">
                    <div class="rc-h">Billed to</div>
                    <div class="rc-big">{{ $learner_name }}</div>
                    <table class="rc-kv">
                        <tr><td class="k">Learner ID</td><td class="v">{{ $learner_no }}</td></tr>
                        <tr><td class="k">Seat No.</td><td class="v">{{ $seat_no }}</td></tr>
                        <tr><td class="k">Locker</td><td class="v">{{ ($locker_charge ?? 0) > 0 ? 'Yes' . (!empty($locker_no) ? ' · #' . lockerLabel($locker_no) : '') : 'No' }}</td></tr>
                    </table>
                </div>
            </td>
            <td class="rc-col">
                <div class="rc-card">
                    <div class="rc-h">Subscription</div>
                    <div class="rc-big">{{ $planLabel ?: '—' }}</div>
                    <table class="rc-kv">
                        <tr><td class="k">Starts</td><td class="v">{{ $date($plan_start_date) }}</td></tr>
                        <tr><td class="k">Valid till</td><td class="v">{{ $date($plan_end_date) }}</td></tr>
                        <tr><td class="k">Generated</td><td class="v">{{ now()->format('d/m/Y, h:i A') }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <div class="rc-gap"></div>

    {{-- the bill --}}
    <div class="rc-items rc-avoid">
        <table>
            <thead><tr><th>Description</th><th class="r" style="width:30%;">Amount</th></tr></thead>
            <tbody>
                <tr><td>Plan price<small>{{ $planLabel }}</small></td><td class="r">{{ $money($plan_price) }}</td></tr>
                <tr><td>Locker charges</td><td class="r">{{ $money($locker_charge) }}</td></tr>
                <tr><td>Discount</td><td class="r">@if((float) $discount_amount > 0)<span class="rc-neg">− {{ $money($discount_amount) }}</span>@else{{ $money(0) }}@endif</td></tr>
                <tr><td>Carry forward / extra<small>as of {{ now()->format('d/m/Y') }}</small></td><td class="r">{{ $money($carry_forward) }}</td></tr>
                <tr class="is-total"><td>Final subscription price</td><td class="r">{{ $money($final_amount) }}</td></tr>
                <tr class="is-sub is-paid"><td>Paid earlier</td><td class="r">{{ $money($paid_earlier ?? 0) }}</td></tr>
                <tr class="is-paid"><td>Paid now<small>{{ $date($invoice_date) }}{{ $paidMode ? ' · ' . $paidMode : '' }}</small></td><td class="r">{{ $money($current_paid ?? 0) }}</td></tr>
                <tr class="is-bal {{ $isPaid ? 'is-clear' : 'is-due' }}"><td>Balance due</td><td class="r">{{ $money($pending) }}</td></tr>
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
                @php
                    $carryBase = max(0, (float) ($carry_forward ?? 0));
                    $planBase = max(0, (float) ($final_amount ?? 0));
                    $carryPaid = 0;
                    $planPaid = 0;
                @endphp
                @foreach($activities as $i => $a)
                    @php
                        $rowAmount = (float) ($a['amount'] ?? 0);
                        $rowTxnId = (int) ($a['learner_transaction_id'] ?? 0);
                        if ($rowTxnId !== 0 && $rowTxnId !== $currentTxnId) {
                            $carryPaid += $rowAmount;
                            $dueAfter = max(0, $carryBase - $carryPaid);
                        } else {
                            $planPaid += $rowAmount;
                            $dueAfter = max(0, $planBase - $planPaid);
                        }
                    @endphp
                    <tr class="{{ $i % 2 ? 'z' : '' }}">
                        <td>{{ $a['payment_type'] ?: 'Cash' }}</td>
                        <td>{{ $a['date'] }}</td>
                        <td class="r green">{{ $money($rowAmount) }}</td>
                        <td><span class="rc-pill">{{ $a['payment_mode'] ?: 'Cash' }}</span></td>
                        <td class="r {{ $dueAfter > 0 ? 'red' : '' }}">{{ $money($dueAfter) }}</td>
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
                    <li>No refunds will be issued once the subscription is activated. Please review your plan carefully before making a purchase.</li>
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
            <td style="text-align:right;">Powered by <b>Libraro</b> · www.libraro.in · +91-8114479678 · 955, Vinoba Bhave Nagar, Kota</td>
        </tr>
    </table>
</div>
</body>
</html>
