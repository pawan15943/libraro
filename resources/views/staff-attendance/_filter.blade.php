{{--
    Date filter of the records page and the staff's own log: quick ranges + from/to (+ staff select on records).
    In: $route, $from, $to (Carbon), $staffList (optional, records only), $staffId.
--}}
@php
    $keep = request()->only('staff');
    $t = today();
    $quick = [
        __('Today') => [$t, $t],
        __('7 days') => [$t->copy()->subDays(6), $t],
        __('30 days') => [$t->copy()->subDays(29), $t],
        __('This month') => [$t->copy()->startOfMonth(), $t],
        __('Last month') => [$t->copy()->subMonthNoOverflow()->startOfMonth(), $t->copy()->subMonthNoOverflow()->endOfMonth()],
    ];
    $withStaff = isset($staffList);
@endphp
<form class="sat-filter" method="GET" action="{{ route($route) }}">
    <div class="sat-quick-row">
        <nav class="sat-quick" aria-label="{{ __('Quick dates') }}">
            @foreach($quick as $label => [$a, $b])
                <a href="{{ route($route, $keep + ['from' => $a->toDateString(), 'to' => $b->toDateString()]) }}"
                   class="{{ $from->isSameDay($a) && $to->isSameDay($b) ? 'is-on' : '' }}">{{ $label }}</a>
            @endforeach
        </nav>
        @isset($action)
            <a href="{{ route($action[0]) }}" class="lp-btn lp-btn--sm sat-f-act"><x-lb-icon :name="$action[1]" />{{ $action[2] }}</a>
        @endisset
    </div>
    <div class="sat-fields {{ $withStaff ? '' : 'is-2' }}">
        <label><span>{{ __('From') }}</span><input type="date" name="from" value="{{ $from->toDateString() }}" max="{{ today()->toDateString() }}"></label>
        <label><span>{{ __('To') }}</span><input type="date" name="to" value="{{ $to->toDateString() }}" max="{{ today()->toDateString() }}"></label>
        @if($withStaff)
            <label class="sat-staff"><span>{{ __('Staff') }}</span>
                <select name="staff">
                    <option value="">{{ __('All staff') }}</option>
                    @foreach($staffList as $s)
                        <option value="{{ $s->id }}" @selected($staffId === $s->id)>{{ $s->name }}@if((int) $s->status !== 1) ({{ __('Inactive') }})@endif</option>
                    @endforeach
                </select>
            </label>
        @endif
        <div class="sat-f-btns">
            <button class="lp-btn"><x-lb-icon name="funnel" />{{ __('Apply') }}</button>
            @if(request()->hasAny(['from', 'to', 'staff']))
                <a href="{{ route($route) }}" class="lp-btn lp-btn--ghost">{{ __('Reset') }}</a>
            @endif
        </div>
    </div>
</form>
