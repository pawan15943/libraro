{{-- One locker on the locker map (locker/map.blade.php): $c from LockerService::map().
     A small locker door (#lkm-door, drawn once in the map) tinted by state, then the number and who has it. --}}
@php
    $lkL = $c['learner'];
    $lkSearch = mb_strtolower($c['label'] . ' ' . ($lkL['name'] ?? '') . ' ' . ($lkL['seat'] ?? ''));
@endphp
<button type="button" class="lkm-cell is-{{ $c['state'] }}" data-lkm-cell data-state="{{ $c['state'] }}" data-search="{{ $lkSearch }}"
        data-locker="{{ $cellJson($c) }}"
        aria-label="{{ $lkL ? __('Locker :locker, :name', ['locker' => $c['label'], 'name' => $lkL['name']]) : __('Locker :locker, free', ['locker' => $c['label']]) }}">
    <span class="lkm-art" aria-hidden="true">
        <svg class="lkm-door" viewBox="0 0 40 52"><use href="#lkm-door"></use></svg>
        @if($lkL)<span class="lkm-lock"><x-lb-icon name="lock" /></span>@endif
    </span>
    <span class="lkm-info">
        <span class="lkm-no">{{ $c['label'] }}</span>
        @if($lkL)
            <b class="lkm-name" title="{{ $lkL['name'] }}">{{ $short($lkL['name']) }}</b>
            <small class="lkm-sub">
                @if($c['state'] === 'due'){{ __(':amount due', ['amount' => $inr($lkL['pending'])]) }}
                @elseif(in_array($c['state'], ['expiring', 'extension'], true)){{ __('Till :date', ['date' => $lkL['end']]) }}
                @elseif($lkL['seat'] && (string) $lkL['seat'] !== '0'){{ __('Seat :no', ['no' => $lkL['seat']]) }}
                @else{{ __('General seat') }}@endif
            </small>
        @else
            <small class="lkm-sub lkm-sub--free">{{ __('Free') }}</small>
        @endif
    </span>
</button>
