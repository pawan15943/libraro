{{-- Floor rows with add / remove. $floorRows = list of ['id','name','from','to']; field names floors[i][...].
     Server errors: floors.i.name / .from / .to --}}
<div class="ax-floors" data-floors>
    @foreach($floorRows as $i => $f)
        @include('administrator.libraries.partials.floor-row', ['i' => $i, 'f' => $f])
    @endforeach
</div>
<template data-floor-tpl>@include('administrator.libraries.partials.floor-row', ['i' => '__I__', 'f' => []])</template>
@error('floors')<span class="ax-help ax-help--error">{{ $message }}</span>@enderror
<p class="ax-help" data-floor-total aria-live="polite"></p>
<x-admin.button variant="secondary" size="sm" icon="plus" data-floor-add style="margin-top:12px">Add floor</x-admin.button>

<script>
(function () {
    var list = document.querySelector('[data-floors]'), tpl = document.querySelector('[data-floor-tpl]').innerHTML, form = list.closest('form');
    var info = document.querySelector('[data-floor-total]'), seats = {{ isset($floorSeats) ? (int) $floorSeats : 'null' }}, next = list.children.length;
    function rows() { return [].slice.call(list.querySelectorAll('[data-floor]')); }
    function total() {
        var all = seats === null ? parseInt((form.elements.seats || {}).value, 10) || 0 : seats, used = 0;
        rows().forEach(function (r) { var i = r.querySelectorAll('input[type=number]'), a = +i[0].value, b = +i[1].value; if (a && b && b >= a) used += b - a + 1; });
        info.textContent = used ? used + ' of ' + all + ' seats are on floors.' + (used > all ? ' That is more than the branch has.' : '') : '';
        info.classList.toggle('ax-help--error', used > all);
        rows().forEach(function (r) { r.querySelector('[data-floor-rm]').disabled = rows().length === 1; });
    }
    document.querySelector('[data-floor-add]').addEventListener('click', function () {
        list.insertAdjacentHTML('beforeend', tpl.replace(/__I__/g, next++));
        list.lastElementChild.querySelector('input:not([type=hidden])').focus(); total();
    });
    list.addEventListener('click', function (e) { var b = e.target.closest('[data-floor-rm]'); if (b && !b.disabled) { b.closest('[data-floor]').remove(); total(); } });
    form.addEventListener('input', total); total();
})();
</script>
