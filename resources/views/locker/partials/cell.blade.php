{{-- One locker on the locker map (locker/map.blade.php): $c from LockerService::map(). --}}
@php
    $lkL = $c['learner'];
    $lkSearch = mb_strtolower($c['label'] . ' ' . ($lkL['name'] ?? '') . ' ' . ($lkL['seat'] ?? ''));
@endphp
<button type="button" class="lkm-cell is-{{ $c['state'] }}" data-lkm-cell data-state="{{ $c['state'] }}" data-search="{{ $lkSearch }}"
        data-locker="{{ $cellJson($c) }}"
        aria-label="{{ $lkL ? __('Locker :locker, :name', ['locker' => $c['label'], 'name' => $lkL['name']]) : __('Locker :locker, free', ['locker' => $c['label']]) }}">
    <span class="lkm-cell-top">
        <span class="lkm-no">{{ $c['label'] }}</span>
        <x-lb-icon :name="$lkL ? 'lock' : 'lock-keyhole'" class="lkm-cell-ic" />
    </span>
    <span class="lkm-door" aria-hidden="true"><i></i><i></i></span>
    @if($lkL)
        <b class="lkm-name" title="{{ $lkL['name'] }}">{{ $short($lkL['name']) }}</b>
        <small class="lkm-sub">
            @if($c['state'] === 'due'){{ __(':amount due', ['amount' => $inr($lkL['pending'])]) }}
            @elseif(in_array($c['state'], ['expiring', 'extension'], true)){{ __('Till :date', ['date' => $lkL['end']]) }}
            @elseif($lkL['seat'] && (string) $lkL['seat'] !== '0'){{ __('Seat :no', ['no' => $lkL['seat']]) }}
            @else{{ __('General seat') }}@endif
        </small>
    @else
        <b class="lkm-name lkm-name--free">{{ __('Free') }}</b>
        <small class="lkm-sub">{{ __('Available') }}</small>
    @endif
</button>
