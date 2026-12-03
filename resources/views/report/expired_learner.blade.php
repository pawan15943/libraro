@extends('report.layout')

@section('title', __('Expired members'))
@section('rpt-name', __('Renewals'))
@section('rpt-desc', __('Members who have left — the easiest new admissions are the people who already liked your library.'))

@section('rpt-actions')
    <button type="button" class="lp-btn lp-btn--ghost" data-rpt-csv="expired-members"><x-lb-icon name="download" />{{ __('Export') }}</button>
@endsection

@section('rpt-tabs')
    @include('report._renew-tabs', ['on' => 'lost'])
@endsection

@section('rpt-filters')
    <form class="rpt-bar" data-rpt action="{{ route('expired.learner.report') }}">
        <input type="hidden" name="window" value="{{ $window }}">
        <div class="lpg-seg" role="group" aria-label="{{ __('Left within') }}">
            @foreach(['30' => __('Last 30 days'), '90' => __('Last 90 days'), '365' => __('Last year'), 'all' => __('All time')] as $k => $label)
                <button type="button" class="lpg-seg-b" data-set="window={{ $k }}">{{ $label }}</button>
            @endforeach
        </div>
        <label class="lpg-search">
            <x-lb-icon name="search" />
            <input type="search" name="search" value="{{ $search }}" placeholder="{{ __('Search name, mobile or seat') }}" autocomplete="off">
        </label>
    </form>
@endsection

@section('rpt-body')
    @include('report._expired')
@endsection
