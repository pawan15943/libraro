{{-- Edit one payment's details (amount, paid amount, transaction id, date, mode). Plan and validity dates are
     not editable on purpose: they drive the plan status and the renewal queue.
     Open with: data-ax-drawer="#drwPayment" data-ax-action="{{ route('library.manage.payment.update', [$lib, $tx]) }}"
                data-ax-method="PUT" data-ax-fill='{...}' --}}
@php
    $axFailedTx = old('_ax_form') === 'payment' ? old('_ax_tx') : null;
    $axTxAction = $axFailedTx ? route('library.manage.payment.update', [$library->id, $axFailedTx]) : '#';
@endphp
<aside class="ax-drawer" id="drwPayment" role="dialog" aria-labelledby="drwPaymentT" @if($axFailedTx) data-ax-reopen @endif>
    <form method="POST" action="{{ $axTxAction }}" class="ax-stack" style="height:100%;gap:0" @if($axFailedTx) data-ax-keep @endif>
        @csrf
        <input type="hidden" name="_method" value="PUT">
        <input type="hidden" name="_ax_form" value="payment">
        <input type="hidden" name="_ax_tx" value="{{ $axFailedTx }}">
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="receipt" /></span>
            <h2 id="drwPaymentT" data-ax-drawer-title>Edit payment</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.alert tone="info">Only the payment details change. The plan and its start / end dates stay as they are.</x-admin.alert>
            <div class="ax-fgrid">
                <x-admin.field label="Plan amount (₹)" name="amount" required>
                    <input type="number" step="0.01" min="0" id="pay_amount" name="amount" class="ax-input @error('amount') is-invalid @enderror" value="{{ old('amount') }}">
                </x-admin.field>
                <x-admin.field label="Amount received (₹)" name="paid_amount" required>
                    <input type="number" step="0.01" min="0" id="pay_paid" name="paid_amount" class="ax-input @error('paid_amount') is-invalid @enderror" value="{{ old('paid_amount') }}">
                </x-admin.field>
            </div>
            <x-admin.field label="Transaction ID / reference" name="transaction_id">
                <input type="text" id="pay_txid" name="transaction_id" maxlength="191" class="ax-input @error('transaction_id') is-invalid @enderror" value="{{ old('transaction_id') }}">
            </x-admin.field>
            <div class="ax-fgrid">
                <x-admin.field label="Payment date" name="transaction_date" required>
                    <input type="date" id="pay_date" name="transaction_date" max="{{ now()->toDateString() }}" class="ax-input @error('transaction_date') is-invalid @enderror" value="{{ old('transaction_date') }}">
                </x-admin.field>
                <x-admin.field label="Mode" name="payment_mode" required>
                    <select id="pay_mode" name="payment_mode" class="ax-select @error('payment_mode') is-invalid @enderror">
                        <option value="2" @selected(old('payment_mode') == '2')>Offline</option>
                        <option value="1" @selected(old('payment_mode') == '1')>Online</option>
                    </select>
                </x-admin.field>
            </div>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check"><span data-ax-submit-label>Save changes</span></x-admin.button>
        </div>
    </form>
</aside>
