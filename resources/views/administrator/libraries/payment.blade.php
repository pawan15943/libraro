@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d M Y') : '—';
    $kind = $state['kind'];
    $isRenew = $kind !== 'new';
    $current = $state['current'];
    $daysLeft = $current ? \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($current->end_date), false) : null;
    $durLabel = fn ($m) => $m === 12 ? '1 year' : ($m === 24 ? '2 years' : $m . ' month' . ($m === 1 ? '' : 's'));
    $oldPlan = (string) old('subscription_id', $library->library_type);
    $oldMonths = (string) old('months', $state['last']->month ?? 1);
    $planJs = $subscriptionPlans->mapWithKeys(fn ($p) => [$p->id => ['name' => $p->name, 'options' => $p->options]]);
@endphp

<x-admin.page-head :lib="$library->library_name" :title="$isRenew ? 'Renew plan' : 'First payment'" :subtitle="'Record a payment for ' . $library->library_name . '.'"
    :crumbs="['Dashboard' => route('home'), 'Libraries' => route('library'), $library->library_name => route('library.show', $library->id), 'Payment' => route('library.payment', $library->id)]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('library.show', $library->id)">Back to library</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">

    {{-- where the library stands right now --}}
    @if($kind === 'renew_advance')
        <div class="ax-paystate ax-paystate--ok">
            <span class="ax-tile ax-tone-green"><x-admin.icon name="badge-check" /></span>
            <div class="ax-min0" style="flex:1">
                <p class="ax-paystate__title">Already paid</p>
                <p class="ax-paystate__text">
                    @if($current)
                        <b>{{ $planNames[$current->subscription] ?? 'Plan' }}</b> is running till <b>{{ $fmt($current->end_date) }}</b>
                        ({{ $daysLeft }} {{ $daysLeft == 1 ? 'day' : 'days' }} left).
                    @endif
                    @if($state['queued']->isNotEmpty())
                        {{ $state['queued']->count() }} renewal{{ $state['queued']->count() > 1 ? 's are' : ' is' }} already paid in advance — covered till <b>{{ $fmt($state['last']->end_date) }}</b>.
                    @endif
                    A new payment can only be a <b>renewal</b>, starting <b>{{ $fmt($state['start']) }}</b>.
                </p>
            </div>
        </div>
    @elseif($kind === 'renew')
        <div class="ax-paystate ax-paystate--warn">
            <span class="ax-tile ax-tone-amber"><x-admin.icon name="hourglass" /></span>
            <div class="ax-min0" style="flex:1">
                <p class="ax-paystate__title">Plan expired</p>
                <p class="ax-paystate__text">The last plan ended on <b>{{ $fmt($state['last']->end_date) }}</b>. A renewal starts <b>today, {{ $fmt($state['start']) }}</b>, and is active at once.</p>
            </div>
        </div>
    @else
        <div class="ax-paystate">
            <span class="ax-tile ax-tone-navy"><x-admin.icon name="sparkles" /></span>
            <div class="ax-min0" style="flex:1">
                <p class="ax-paystate__title">No paid plan yet</p>
                <p class="ax-paystate__text">This will be the library's first plan. It starts <b>today, {{ $fmt($state['start']) }}</b>.</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.library.payment.store') }}" class="ax-paygrid" id="payForm">
        @csrf
        <input type="hidden" name="library_id" value="{{ $library->id }}">
        <input type="hidden" name="expected_start" value="{{ $state['start']->toDateString() }}">

        <div class="ax-stack" style="gap:24px;min-width:0">
            <x-admin.card :title="'1. Choose plan'" subtitle="Libraro subscription the library is paying for." icon="crown" icon-tone="amber">
                <div class="ax-choice-grid">
                    @foreach($subscriptionPlans as $p)
                        <label class="ax-choice">
                            <input type="radio" name="subscription_id" value="{{ $p->id }}" @checked($oldPlan === (string) $p->id)>
                            <span class="ax-choice__box">
                                <span class="ax-choice__title">{{ $p->name }}</span>
                                <span class="ax-choice__meta">from ₹{{ number_format(collect($p->options)->filter()->min('fee') ?? 0) }} · {{ $p->max_seats ?: '∞' }} seats · {{ $p->max_branches ?: '∞' }} {{ (int) $p->max_branches === 1 ? 'branch' : 'branches' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="ax-help ax-help--error" id="planErr" role="alert" @unless($errors->has('subscription_id')) hidden @endunless>{{ $errors->first('subscription_id') ?: 'Choose a plan.' }}</p>
            </x-admin.card>

            <x-admin.card :title="'2. Choose duration'" subtitle="Same options the library sees when it pays online." icon="calendar-clock" icon-tone="teal">
                <div class="ax-choice-grid ax-choice-grid--5" id="durGrid">
                    @foreach(array_keys(\App\Http\Controllers\Admin\LibraryBillingController::DURATIONS) as $m)
                        <label class="ax-choice ax-choice--sm">
                            <input type="radio" name="months" value="{{ $m }}" @checked($oldMonths === (string) $m)>
                            <span class="ax-choice__box">
                                <span class="ax-choice__title">{{ $durLabel($m) }}</span>
                                <span class="ax-choice__meta" data-dur-price="{{ $m }}">—</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="ax-help ax-help--error" id="durErr" role="alert" @unless($errors->has('months')) hidden @endunless>{{ $errors->first('months') ?: 'Choose a duration.' }}</p>
            </x-admin.card>

            <x-admin.card :title="'3. Payment details'" subtitle="How the money was received." icon="wallet" icon-tone="navy">
                <div class="ax-fgrid">
                    <x-admin.field label="Payment mode" name="payment_mode" required>
                        <select id="payment_mode" name="payment_mode" class="ax-select @error('payment_mode') is-invalid @enderror">
                            <option value="2" @selected(old('payment_mode', '2') == '2')>Offline</option>
                            <option value="1" @selected(old('payment_mode') == '1')>Online</option>
                        </select>
                    </x-admin.field>
                    <x-admin.field label="Transaction ID / reference" name="transaction_id" help="Cash receipt no., UPI ref. or bank ref. Leave empty to auto-generate.">
                        <input type="text" id="transaction_id" name="transaction_id" maxlength="191" class="ax-input @error('transaction_id') is-invalid @enderror" value="{{ old('transaction_id') }}" placeholder="e.g. UPI 4521 8890 1234">
                    </x-admin.field>
                    <x-admin.field label="Payment date" name="transaction_date" required>
                        <input type="date" id="transaction_date" name="transaction_date" max="{{ now()->toDateString() }}" class="ax-input @error('transaction_date') is-invalid @enderror" value="{{ old('transaction_date', now()->toDateString()) }}">
                    </x-admin.field>
                </div>
            </x-admin.card>
        </div>

        {{-- summary --}}
        <aside class="ax-card ax-paysum">
            <div class="ax-paysum__head">
                <p class="ax-caption">{{ $isRenew ? 'Renewal' : 'First plan' }} · <span id="sumMode">Offline</span></p>
                <p class="ax-paysum__total">₹<span id="sumTotal">0</span></p>
                <p class="ax-small" id="sumHint">Choose a plan and a duration.</p>
            </div>
            <dl class="ax-paysum__rows">
                <div><dt>Plan</dt><dd id="sumPlan">—</dd></div>
                <div><dt>Duration</dt><dd id="sumDur">—</dd></div>
                <div><dt>Starts</dt><dd>{{ $fmt($state['start']) }}</dd></div>
                <div><dt>Ends</dt><dd id="sumEnd">—</dd></div>
                <div><dt>Plan price</dt><dd>₹<span id="sumFee">0</span></dd></div>
                <div><dt>Discount</dt><dd>{{ rtrim(rtrim(number_format($discount, 2), '0'), '.') }}%</dd></div>
                <div><dt>GST</dt><dd>{{ rtrim(rtrim(number_format($gst, 2), '0'), '.') }}%</dd></div>
            </dl>
            @if($kind === 'renew_advance')
                <p class="ax-small ax-paysum__note"><x-admin.icon name="info" size="sm" /><span>Starts after the current plan, so it shows as <b>Upcoming</b> until {{ $fmt($state['start']) }}.</span></p>
            @endif
            <x-admin.button type="submit" icon="check" :block="true" id="payBtn">{{ $isRenew ? 'Record renewal' : 'Record payment' }}</x-admin.button>
        </aside>
    </form>

    <x-admin.card title="Payment history" :subtitle="Gate::allows('has-permission', ['view-financials']) ? 'Newest first. Edit fixes a payment\'s amount, reference or date.' : 'Newest first.'" icon="receipt" icon-tone="navy" :flush="true">
        @include('administrator.libraries.partials.payments-table', ['canEdit' => true])
    </x-admin.card>
</div>

@include('administrator.libraries.partials.payment-edit-drawer')

<script>
(function () {
    var plans = @json($planJs), ends = @json($endDates);
    var form = document.getElementById('payForm'), btn = document.getElementById('payBtn');
    var $ = function (id) { return document.getElementById(id); };
    var money = function (n) { return Number(n).toLocaleString('en-IN', { maximumFractionDigits: 2 }); };
    var fmtDate = function (iso) { var d = new Date(iso + 'T00:00:00'); return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }); };
    var label = { 1: '1 month', 3: '3 months', 6: '6 months', 12: '1 year', 24: '2 years' };

    function val(name) { var c = form.querySelector('input[name="' + name + '"]:checked'); return c ? c.value : null; }

    function render() {
        var pid = val('subscription_id'), plan = pid ? plans[pid] : null;
        // duration cards: price for the chosen plan, disabled when the plan has no price for it
        form.querySelectorAll('input[name="months"]').forEach(function (r) {
            var o = plan ? plan.options[r.value] : null, meta = form.querySelector('[data-dur-price="' + r.value + '"]');
            r.disabled = !!plan && !o;
            if (r.disabled && r.checked) r.checked = false;
            meta.textContent = !plan ? '—' : (o ? '₹' + money(o.total) : 'Not offered');
        });
        var m = val('months'), o = plan && m ? plan.options[m] : null;
        $('sumPlan').textContent = plan ? plan.name : '—';
        $('sumDur').textContent = m ? label[m] : '—';
        $('sumEnd').textContent = m ? fmtDate(ends[m]) : '—';
        $('sumFee').textContent = o ? money(o.fee) : '0';
        $('sumTotal').textContent = o ? money(o.total) : '0';
        $('sumHint').textContent = o ? 'To collect from the library' : 'Choose a plan and a duration.';
        $('sumMode').textContent = form.elements.payment_mode.selectedOptions[0].text;
        if (pid) $('planErr').hidden = true;
        if (m) $('durErr').hidden = true;
        return o;
    }
    form.addEventListener('change', render);
    form.addEventListener('submit', function (e) {
        if (!render()) { // say what is missing instead of a button that does nothing
            e.preventDefault();
            var noPlan = !val('subscription_id'), err = $(noPlan ? 'planErr' : 'durErr');
            err.hidden = false; err.closest('.ax-card').scrollIntoView({ behavior: 'smooth', block: 'center' });
            axToast('error', noPlan ? 'Choose a plan first.' : 'Choose a duration first.');
            return;
        }
        btn.disabled = true; btn.classList.add('is-loading');
    });
    window.addEventListener('pageshow', function () { btn.disabled = false; btn.classList.remove('is-loading'); render(); }); // back button
    render();
})();
</script>
@endsection
