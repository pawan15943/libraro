@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
{{-- same fields as the owner's branch set-up (register/branch-configure); saved by the same code --}}
<x-admin.page-head :lib="$library->library_name" title="Add branch" :subtitle="$library->library_name . ' · after this come the shifts and their prices.'"
    :crumbs="['Dashboard' => route('home'), 'Libraries' => route('library'), $library->library_name => route('library.show', $library->id), 'Add branch' => route('library.branch.create', $library->id)]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('library.show', $library->id)">Back to library</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

<form method="POST" action="{{ route('library.branch.store', $library->id) }}" enctype="multipart/form-data" id="branchNew" class="ax-form" novalidate>
    @csrf
    <div id="branchErr" hidden style="margin-bottom:16px"><x-admin.alert tone="danger" title="The branch was not saved"><span></span></x-admin.alert></div>

    <div class="ax-card">
        <x-admin.form-section title="Branch details" description="Name for internal use, and how learners reach the branch.">
            <div class="ax-fgrid">
                <x-admin.field label="Branch name" name="name" required help="For internal use. It cannot be changed later.">
                    <input type="text" id="name" name="name" maxlength="255" class="ax-input" value="{{ $isFirst ? $library->library_name : '' }}">
                </x-admin.field>
                <x-admin.field label="Founder day" name="founder_day" required>
                    <input type="date" id="founder_day" name="founder_day" class="ax-input">
                </x-admin.field>
                <x-admin.field label="E-mail" name="email" :required="\App\Support\LibraryContact::seesEmail()" :help="\App\Support\LibraryContact::seesEmail() ? null : 'Leave empty to keep the one shown.'">
                    <input type="email" id="email" name="email" maxlength="255" class="ax-input" value="{{ \App\Support\LibraryContact::input('email', $library->email) }}" @unless(\App\Support\LibraryContact::seesEmail()) placeholder="{{ \App\Support\LibraryContact::email($library->email) }}" @endunless>
                </x-admin.field>
                <x-admin.field label="Contact no. (WhatsApp)" name="mobile" :required="\App\Support\LibraryContact::seesMobile()" :help="\App\Support\LibraryContact::seesMobile() ? '10 digits, without +91.' : 'Leave empty to keep the one shown.'">
                    <input type="tel" id="mobile" name="mobile" maxlength="10" inputmode="numeric" class="ax-input" value="{{ \App\Support\LibraryContact::input('mobile', $library->library_mobile) }}" @unless(\App\Support\LibraryContact::seesMobile()) placeholder="{{ \App\Support\LibraryContact::mobile($library->library_mobile) }}" @endunless>
                </x-admin.field>
                <x-admin.field label="UPI ID" name="upi_id" class="is-full" help="Needed for online and QR-code bookings from the listing page.">
                    <input type="text" id="upi_id" name="upi_id" maxlength="250" class="ax-input" placeholder="name@bank">
                </x-admin.field>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Branch master" description="Seats, opening hours and amounts.">
            <div class="ax-fgrid">
                <x-admin.field label="Seats" name="seats" required help="Can be increased later, not decreased.">
                    <input type="number" id="seats" name="seats" min="1" max="5000" class="ax-input">
                </x-admin.field>
                <x-admin.field label="Operating hours" name="hour" required>
                    <select id="hour" name="hour" class="ax-select">
                        <option value="">Select hours</option>
                        @for($h = 10; $h <= ($allow24 ? 24 : 23); $h++)<option value="{{ $h }}">{{ $h }}</option>@endfor
                    </select>
                </x-admin.field>
                <x-admin.field label="Locker amount" name="locker_amount" required help="Enter 0 if there are no lockers.">
                    <div class="ax-suffix"><input type="number" id="locker_amount" name="locker_amount" min="0" class="ax-input"><span class="ax-suffix__u">₹</span></div>
                </x-admin.field>
                <x-admin.field label="Extend days" name="extend_days" required help="Days allowed after a plan ends (0 – 30).">
                    <div class="ax-suffix"><input type="number" id="extend_days" name="extend_days" min="0" max="30" class="ax-input"><span class="ax-suffix__u">days</span></div>
                </x-admin.field>
                <x-admin.field label="Token money" name="token_money">
                    <div class="ax-suffix"><input type="number" id="token_money" name="token_money" min="0" class="ax-input"><span class="ax-suffix__u">₹</span></div>
                </x-admin.field>
                <x-admin.field label="Billing fix date" name="fixed_billing_date" help="Day of the month (1–31). Leave empty for none.">
                    <input type="number" id="fixed_billing_date" name="fixed_billing_date" min="1" max="31" class="ax-input">
                </x-admin.field>
            </div>
        </x-admin.form-section>

        @if($isFirst || $needsPlans)
            <x-admin.form-section title="Plans" description="What learners can buy. 1 MONTH is required: shift prices are set on it.">
                <div data-err="plans">
                    @foreach(['MONTH' => ['Months', 12], 'WEEK' => ['Weeks', 4], 'DAY' => ['Days', 31]] as $type => [$label, $max])
                        <p class="ax-caption" style="margin:{{ $loop->first ? '0' : '16px' }} 0 8px">{{ $label }}</p>
                        <div class="ax-chipchecks">
                            @for($i = 1; $i <= $max; $i++)
                                <label class="ax-chipcheck">
                                    <input type="checkbox" name="plans[]" value="{{ $i }} {{ $type }}" @checked($type === 'MONTH' && $i === 1)>
                                    <span><x-admin.icon name="check" size="sm" />{{ $i }} {{ $type }}</span>
                                </label>
                            @endfor
                        </div>
                    @endforeach
                </div>
                <x-admin.field label="Month is counted as" name="monthdays" style="margin-top:16px;max-width:280px">
                    <select id="monthdays" name="monthdays" class="ax-select">
                        <option value="">According to months</option>
                        <option value="30">30 days</option>
                        <option value="28">28 days</option>
                    </select>
                </x-admin.field>
            </x-admin.form-section>
        @endif

        <x-admin.form-section title="Floors" description="Optional. Which seat numbers are on which floor. You can add them later too.">
            @include('administrator.libraries.partials.floor-rows', ['floorRows' => [[]]])
        </x-admin.form-section>

        <x-admin.form-section title="Logo" description="Optional. Shown in the panel and on receipts.">
            <div>
                <label class="ax-file" for="library_logo">
                    <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="image" /></span>
                    <span class="ax-file__text" data-empty="Upload a logo">Upload a logo</span>
                    <input type="file" id="library_logo" name="library_logo" accept="image/jpeg,image/png,image/webp">
                </label>
                <span class="ax-help">JPG, PNG or WEBP · up to 2 MB.</span>
            </div>
        </x-admin.form-section>
    </div>

    <div class="ax-actionbar">
        <span class="ax-actionbar__note">Next: shifts and prices.</span>
        <x-admin.button variant="secondary" :href="route('library.show', $library->id)">Cancel</x-admin.button>
        <x-admin.button type="submit" icon="check" id="branchNewSave">Save &amp; next</x-admin.button>
    </div>
</form>

<script>
(function () {
    var form = document.getElementById('branchNew'), btn = document.getElementById('branchNewSave'), box = document.getElementById('branchErr');
    function busy(on) { btn.disabled = on; btn.classList.toggle('is-loading', on); }
    function general(msg) { box.hidden = false; box.querySelector('.ax-alert__body p:last-child').textContent = msg; box.scrollIntoView({ behavior: 'smooth', block: 'center' }); axToast('error', msg); }
    form.addEventListener('submit', function (e) {
        e.preventDefault(); if (btn.disabled) return;
        box.hidden = true;
        [].forEach.call(form.querySelectorAll('.is-invalid'), function (x) { x.classList.remove('is-invalid'); });
        [].forEach.call(form.querySelectorAll('[data-js-err]'), function (x) { x.remove(); });
        var logo = form.elements.library_logo.files[0];
        if (logo && logo.size > 2 * 1024 * 1024) { general('The logo must be 2 MB or smaller.'); return; }
        busy(true);
        fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (j.status === true && j.redirect) { location.href = j.redirect; return; }
                busy(false);
                var first = null, lost = [];
                Object.keys(j.errors || {}).forEach(function (key) {
                    var name = key.split('.').reduce(function (a, p, i) { return i ? a + '[' + p + ']' : p; }, '');
                    var el = form.querySelector('[data-err="' + key.split('.')[0] + '"]') || form.querySelector('[name="' + name + '"]');
                    if (!el) { lost.push(j.errors[key][0]); return; }
                    var p = document.createElement('span'); p.className = 'ax-help ax-help--error'; p.setAttribute('data-js-err', ''); p.textContent = j.errors[key][0];
                    if (!el.hasAttribute('data-err')) el.classList.add('is-invalid');
                    (el.closest('.ax-field') || el).appendChild(p); first = first || el;
                });
                if (first && !lost.length) { first.scrollIntoView({ behavior: 'smooth', block: 'center' }); axToast('error', 'Please fix the highlighted fields.'); }
                else general(lost[0] || j.message || 'Could not save the branch.');
            })
            .catch(function () { busy(false); general('Could not save the branch. Please try again.'); });
    });
})();
</script>
@endsection
