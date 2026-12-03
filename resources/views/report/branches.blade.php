@extends('report.layout')

@section('title', __('All branches P&L'))
@section('rpt-name', __('All branches P&L'))
@section('rpt-desc', __('Seats, money in, expenses and profit or loss of every branch — side by side.'))
@section('rpt-class', 'is-bp')

@section('rpt-actions')
    <a href="{{ route('add.expense.list') }}" class="lp-btn lp-btn--ghost"><x-lb-icon name="plus" />{{ __('Add expense') }}</a>
    <button type="button" class="lp-btn lp-btn--ghost" data-rpt-csv="all-branches-pnl"><x-lb-icon name="download" />{{ __('Export') }}</button>
@endsection

@section('rpt-filters')
    <form class="rpt-bar" data-rpt action="{{ route('reports.branches') }}" id="bpForm">
        <input type="hidden" name="view" value="{{ $p['view'] }}">
        <div class="lpg-seg" role="group" aria-label="{{ __('Period') }}">
            <button type="button" class="lpg-seg-b" data-set="view=month">{{ __('Monthly') }}</button>
            <button type="button" class="lpg-seg-b" data-set="view=year">{{ __('Yearly') }}</button>
        </div>
        <label class="lpg-field is-select" data-bp-for="month" @if($p['view'] !== 'month') hidden @endif>
            <select name="month" aria-label="{{ __('Month') }}">
                @foreach($monthOptions as $mo)
                    <option value="{{ $mo->format('Y-m') }}" @selected($mo->format('Y-m') === $p['month'])>{{ $mo->translatedFormat('F Y') }}</option>
                @endforeach
            </select>
        </label>
        <label class="lpg-field is-select" data-bp-for="year" @if($p['view'] !== 'year') hidden @endif>
            <select name="year" aria-label="{{ __('Year') }}">
                @foreach($yearOptions as $y)
                    <option value="{{ $y }}" @selected($y === $p['year'])>{{ $y }}</option>
                @endforeach
            </select>
        </label>
    </form>
@endsection

@section('rpt-body')
    @include('report._branches')
@endsection

@push('rpt-scripts')
<script>
    (function () {
        var form = document.getElementById('bpForm');
        if (!form) return;
        // only the picker of the chosen view is sent (inputs inside [hidden] are skipped)
        function sync(view) {
            view = view || form.elements.view.value;
            form.querySelectorAll('[data-bp-for]').forEach(function (l) { l.hidden = l.dataset.bpFor !== view; });
        }
        // capture phase: runs before lb-reports.js reads the form for the Monthly / Yearly switch
        form.addEventListener('click', function (e) {
            var b = e.target.closest('[data-set^="view="]');
            if (b) sync(b.dataset.set.split('=')[1]);
        }, true);

        // ‹ › stepper and trend columns in the body jump to a month or a year
        document.addEventListener('click', function (e) {
            var b = e.target.closest('#rptBody [data-go]');
            if (!b || b.disabled) return;
            e.preventDefault();
            var v = b.dataset.go, isYear = /^\d{4}$/.test(v), sel = form.elements[isYear ? 'year' : 'month'];
            if (![].some.call(sel.options, function (o) { return o.value === v; })) {
                sel.add(new Option(b.dataset.label || v, v));
            }
            sel.value = v;
            form.elements.view.value = isYear ? 'year' : 'month';
            sync();
            form.requestSubmit();
        });
    })();
</script>
@endpush
