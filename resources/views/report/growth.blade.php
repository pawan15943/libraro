@extends('report.layout')

@section('title', __('Growth & retention'))
@section('rpt-name', __('Growth & retention'))
@section('rpt-desc', __('Are you growing? New members, renewals and leavers every month — and how many stay.'))

@section('rpt-actions')
    <button type="button" class="lp-btn lp-btn--ghost" data-rpt-csv="growth"><x-lb-icon name="download" />{{ __('Export') }}</button>
@endsection

@section('rpt-filters')
    <form class="rpt-bar" data-rpt action="{{ route('reports.growth') }}">
        <input type="hidden" name="span" value="{{ $span }}">
        <div class="lpg-seg" role="group" aria-label="{{ __('Period') }}">
            <button type="button" class="lpg-seg-b" data-set="span=6">{{ trans_choice(':count month|:count months', 6, ['count' => 6]) }}</button>
            <button type="button" class="lpg-seg-b" data-set="span=12">{{ trans_choice(':count month|:count months', 12, ['count' => 12]) }}</button>
            <button type="button" class="lpg-seg-b" data-set="span=24">{{ trans_choice(':count month|:count months', 24, ['count' => 24]) }}</button>
        </div>
    </form>
@endsection

@section('rpt-body')
    @include('report._growth')
@endsection
