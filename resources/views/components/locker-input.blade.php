{{--
    Locker number field (docs/LOCKERS.md). With the branch's locker series it is a dropdown of the free
    lockers (plus the learner's own, on renew / edit); without one it is the old free-text box. Same
    name / id either way, so learner/script.blade.php keeps working (readonly toggle, .val('')).
    <x-locker-input id="locker_no10" :value="$customer->locker_no" :learner-id="$customer->id" :readonly="$locker_read" />
--}}
@props(['id', 'value' => null, 'learnerId' => null, 'readonly' => false, 'placeholder' => null, 'branchId' => null])
@php
    $lkBranch = $branchId ?: getCurrentBranch();
    $lkSeries = \App\Services\LockerService::series($lkBranch);
    $lkValue = old('locker_no', $value);
    $lkReadonly = $readonly === true || $readonly === 'readonly' || $readonly === 'readonly="readonly"';
    $lkInvalid = $errors->has('locker_no') ? ' is-invalid' : '';
@endphp
@if($lkSeries)
    @php($lkOptions = \App\Services\LockerService::options($lkBranch, $learnerId ? (int) $learnerId : null, $lkValue))
    <select name="locker_no" id="{{ $id }}" {{ $attributes->merge(['class' => 'form-select lb-locker-select' . $lkInvalid]) }}
            data-locker-prefix="{{ $lkSeries['prefix'] }}" data-locker-pad="{{ $lkSeries['pad'] }}" @if($lkReadonly) readonly @endif>
        <option value="">{{ $lkOptions ? __('Choose a locker') : __('No free locker') }}</option>
        @foreach($lkOptions as $lkNo => $lkLabel)
            <option value="{{ $lkNo }}" @selected((string) $lkValue === (string) $lkNo)>{{ $lkLabel }}</option>
        @endforeach
    </select>
    @once
    <script>
    /* adds the learner's own locker to a locker dropdown filled by JS (renew popup), then selects it */
    window.lbLockerEnsure = window.lbLockerEnsure || function (sel, no) {
        var el = typeof sel === 'string' ? document.querySelector(sel) : (sel && sel.jquery ? sel[0] : sel);
        if (!el || el.tagName !== 'SELECT' || no === null || no === undefined || no === '' || +no <= 0) return;
        no = String(parseInt(no, 10));
        // a locker added for the previous learner is not free for this one
        Array.prototype.slice.call(el.querySelectorAll('option[data-own]')).forEach(function (x) { if (x.value !== no) x.remove(); });
        if (!el.querySelector('option[value="' + no + '"]')) {
            var pad = parseInt(el.getAttribute('data-locker-pad') || '0', 10), label = no;
            while (label.length < pad) label = '0' + label;
            var o = document.createElement('option'); o.value = no; o.textContent = (el.getAttribute('data-locker-prefix') || '') + label;
            o.setAttribute('data-own', '1');
            var after = Array.prototype.find.call(el.options, function (x) { return x.value !== '' && +x.value > +no; });
            el.insertBefore(o, after || null);
        }
    };
    </script>
    @endonce
@else
    <input type="text" name="locker_no" id="{{ $id }}" {{ $attributes->merge(['class' => 'form-control digit-only' . $lkInvalid]) }}
           placeholder="{{ $placeholder ?? __('Enter Locker No.') }}" value="{{ $lkValue }}" @if($lkReadonly) readonly @endif>
@endif
