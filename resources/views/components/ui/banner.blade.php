{{-- <x-ui.banner tone="success|danger|warning|info" dismissible>Saved.</x-ui.banner> --}}
@props(['tone' => 'info', 'dismissible' => false, 'icon' => null])
@php $icons = ['success' => 'ci ci-circle-check', 'danger' => 'ci ci-triangle-alert', 'warning' => 'ci ci-triangle-alert', 'info' => 'ci ci-info']; @endphp
<div {{ $attributes->merge(['class' => 'ui-banner'.($tone !== 'info' ? ' ui-banner--'.$tone : '')]) }} role="{{ $tone === 'danger' ? 'alert' : 'status' }}">
    <i class="{{ $icon ?? $icons[$tone] ?? $icons['info'] }}" aria-hidden="true"></i>
    <div class="ui-banner__body">{{ $slot }}</div>
    @if($dismissible)<button type="button" class="ui-banner__close" aria-label="Close" onclick="this.parentNode.remove()">&times;</button>@endif
</div>
