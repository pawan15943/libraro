{{-- Payments of one library. Needs: $transactions, $planNames (id => name), $library, $canEdit.
     Amounts, and Edit (it changes them), only with "view-financials". --}}
@php $seesMoney = Gate::allows('has-permission', ['view-financials']); $canEdit = $canEdit && $seesMoney; @endphp
@php $axToday = \Carbon\Carbon::today(); $axFmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d M Y') : '—'; @endphp
@if($transactions->isEmpty())
    <x-admin.empty icon="receipt" title="No payments yet" text="Plan purchases and renewals will show up here." />
@else
    <div class="ax-table-wrap">
        <table class="ax-table ax-table--dense" data-stack-sm data-hide-sm="3 {{ $seesMoney ? 6 : 5 }}">
            <thead><tr><th>Plan</th><th>Validity</th><th>Transaction</th>@if($seesMoney)<th class="is-right">Amount</th>@endif<th>Status</th><th>Paid on</th>@if($canEdit)<th class="is-right">Edit</th>@endif</tr></thead>
            <tbody>
                @foreach($transactions as $t)
                    @php
                        $s = $t->start_date ? \Carbon\Carbon::parse($t->start_date) : null;
                        $e = $t->end_date ? \Carbon\Carbon::parse($t->end_date) : null;
                        $phase = ! $t->is_paid ? 'pending' : (! $e ? 'paid' : ($s && $s->gt($axToday) ? 'upcoming' : ($e->lt($axToday) ? 'ended' : 'running')));
                    @endphp
                    <tr>
                        <td><p class="ax-line"><b>{{ $planNames[$t->subscription] ?? 'Plan #' . $t->subscription }}</b></p>
                            <p class="ax-sub">{{ (int) $t->month === 12 ? '1 year' : ((int) $t->month === 24 ? '2 years' : ((int) $t->month ?: '—') . ' month' . ((int) $t->month === 1 ? '' : 's')) }}</p></td>
                        <td><p class="ax-line" style="white-space:nowrap">{{ $axFmt($t->start_date) }} → {{ $axFmt($t->end_date) }}</p></td>
                        <td><p class="ax-line ax-mono ax-ellipsis" style="max-width:200px" title="{{ $t->transaction_id }}">{{ $t->transaction_id ?: '—' }}</p>
                            <p class="ax-sub">{{ (int) $t->payment_mode === 1 ? 'Online' : ((int) $t->payment_mode === 2 ? 'Offline' : '—') }} · #{{ $t->id }}</p></td>
                        @if($seesMoney)<td class="is-right" style="white-space:nowrap"><b>₹{{ number_format((float) ($t->paid_amount ?? $t->amount), 2) }}</b>
                            @if((float) $t->amount && (float) $t->paid_amount != (float) $t->amount)<p class="ax-sub">Plan ₹{{ number_format((float) $t->amount, 2) }}</p>@endif</td>@endif
                        <td>
                            @switch($phase)
                                @case('running') <x-admin.badge tone="green" dot>Running</x-admin.badge> @break
                                @case('upcoming') <x-admin.badge tone="blue" dot>Upcoming</x-admin.badge> @break
                                @case('ended') <x-admin.badge tone="neutral" dot>Ended</x-admin.badge> @break
                                @case('pending') <x-admin.badge tone="amber" dot>Not paid</x-admin.badge> @break
                                @default <x-admin.badge tone="green" dot>Paid</x-admin.badge>
                            @endswitch
                        </td>
                        <td style="white-space:nowrap">{{ $axFmt($t->transaction_date) }}</td>
                        @if($canEdit)
                            <td class="is-right" data-nosearch>
                                @if($t->is_paid)
                                    <x-admin.button variant="ghost" size="sm" icon="pencil" title="Edit payment" aria-label="Edit payment #{{ $t->id }}"
                                        data-ax-drawer="#drwPayment" data-ax-title="Edit payment #{{ $t->id }}" data-ax-method="PUT"
                                        data-ax-action="{{ route('library.manage.payment.update', [$library->id, $t->id]) }}"
                                        :data-ax-fill="json_encode([
                                            'amount' => (float) $t->amount,
                                            'paid_amount' => (float) ($t->paid_amount ?? $t->amount),
                                            'transaction_id' => $t->transaction_id,
                                            'transaction_date' => $t->transaction_date ? \Carbon\Carbon::parse($t->transaction_date)->toDateString() : '',
                                            'payment_mode' => (string) ((int) $t->payment_mode === 1 ? 1 : 2),
                                            '_ax_tx' => $t->id,
                                        ])" />
                                @else
                                    <span class="ax-muted" title="Unpaid online attempt">—</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
