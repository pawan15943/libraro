@extends('report.layout')

@section('title', __('Renewals'))
@section('rpt-name', __('Renewals'))
@section('rpt-desc', __('Members whose plan ends soon — remind them before the seat goes empty.'))

@section('rpt-actions')
    <button type="button" class="lp-btn lp-btn--ghost" data-rpt-csv="expiring-soon"><x-lb-icon name="download" />{{ __('Export') }}</button>
@endsection

@section('rpt-tabs')
    @include('report._renew-tabs', ['on' => 'soon'])
@endsection

@section('rpt-filters')
    <form class="rpt-bar" data-rpt action="{{ route('upcoming.payment.report') }}">
        <input type="hidden" name="days" value="{{ $filters['days'] }}">
        <div class="lpg-seg" role="group" aria-label="{{ __('Ending within') }}">
            @foreach([3 => trans_choice(':count day|:count days', 3, ['count' => 3]), 7 => trans_choice(':count day|:count days', 7, ['count' => 7]), 15 => trans_choice(':count day|:count days', 15, ['count' => 15]), 30 => trans_choice(':count day|:count days', 30, ['count' => 30])] as $d => $label)
                <button type="button" class="lpg-seg-b" data-set="days={{ $d }}">{{ $label }}</button>
            @endforeach
        </div>
        <label class="lpg-field is-select">
            <select name="plan_id" aria-label="{{ __('Plan') }}">
                <option value="">{{ __('All plans') }}</option>
                @foreach($plans as $p)
                    <option value="{{ $p->id }}" @selected($filters['plan_id'] == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="lpg-search">
            <x-lb-icon name="search" />
            <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Search name, mobile or seat') }}" autocomplete="off">
        </label>
    </form>
@endsection

@section('rpt-body')
    @include('report._expiring')
@endsection
