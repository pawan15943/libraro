@extends('report.layout')

@section('title', __('Profit & loss'))
@section('rpt-name', __('Profit & loss'))
@section('rpt-desc', __('What came in, what went out and what you kept — month by month.'))

@section('rpt-actions')
    <a href="{{ route('add.expense.list') }}" class="lp-btn lp-btn--ghost"><x-lb-icon name="plus" />{{ __('Add expense') }}</a>
    <button type="button" class="lp-btn lp-btn--ghost" data-rpt-csv="profit-and-loss"><x-lb-icon name="download" />{{ __('Export') }}</button>
@endsection

@section('rpt-filters')
    <form class="rpt-bar" data-rpt action="{{ route('report.monthly') }}">
        <input type="hidden" name="year" value="{{ $year }}">
        <div class="lpg-seg" role="group" aria-label="{{ __('Period') }}">
            <button type="button" class="lpg-seg-b" data-set="year=">{{ __('Last 12 months') }}</button>
            @foreach($years as $y)
                <button type="button" class="lpg-seg-b" data-set="year={{ $y }}">{{ $y }}</button>
            @endforeach
        </div>
    </form>
@endsection

@section('rpt-body')
    @include('report._pnl')
@endsection
