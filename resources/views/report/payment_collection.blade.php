@extends('report.layout')

@section('title', __('Collections'))
@section('rpt-name', __('Collections'))
@section('rpt-desc', __('Every fee received — who paid, how much and how.'))

@section('rpt-actions')
    <button type="button" class="lp-btn lp-btn--ghost" data-rpt-csv="collections"><x-lb-icon name="download" />{{ __('Export') }}</button>
@endsection

@section('rpt-filters')
    <form class="rpt-bar" data-rpt action="{{ route('payment.collection.report') }}">
        <input type="hidden" name="preset" value="{{ $preset }}">
        <div class="lpg-seg" role="group" aria-label="{{ __('Period') }}">
            @foreach(['today' => __('Today'), 'this_week' => __('This week'), 'this_month' => __('This month'), 'last_month' => __('Last month'), 'last_90' => trans_choice(':count day|:count days', 90, ['count' => 90]), 'all' => __('All time'), 'custom' => __('Custom')] as $k => $label)
                <button type="button" class="lpg-seg-b" data-set="preset={{ $k }}">{{ $label }}</button>
            @endforeach
        </div>
        <label class="lpg-field is-date" data-show-custom @if($preset !== 'custom') hidden @endif>
            <small>{{ __('From') }}</small><input type="date" name="start_date" value="{{ optional($start)->toDateString() }}">
        </label>
        <label class="lpg-field is-date" data-show-custom @if($preset !== 'custom') hidden @endif>
            <small>{{ __('To') }}</small><input type="date" name="end_date" value="{{ optional($end)->toDateString() }}">
        </label>
        <label class="lpg-field is-select">
            <select name="payment_mode" aria-label="{{ __('Payment mode') }}">
                <option value="">{{ __('All modes') }}</option>
                <option value="online" @selected($payment_mode === 'online')>{{ __('Online') }}</option>
                <option value="offline" @selected($payment_mode === 'offline')>{{ __('Offline / cash') }}</option>
                <option value="paylater" @selected($payment_mode === 'paylater')>{{ __('Pay later') }}</option>
            </select>
        </label>
        <label class="lpg-search">
            <x-lb-icon name="search" />
            <input type="search" data-rpt-find placeholder="{{ __('Find name, seat or plan') }}" autocomplete="off">
        </label>
    </form>
@endsection

@section('rpt-body')
    @include('report._collections')
@endsection

@push('rpt-scripts')
<script>
    // custom dates only make sense for the "Custom" preset
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-set^="preset="]');
        if (!b) return;
        var custom = b.dataset.set === 'preset=custom';
        document.querySelectorAll('[data-show-custom]').forEach(function (el) { el.hidden = !custom; });
    }, true);
</script>
@endpush
