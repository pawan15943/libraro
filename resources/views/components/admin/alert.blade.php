{{-- <x-admin.alert tone="info|success|warning|danger|brand" title="Heads up">Message <x-slot:actions>…</x-slot:actions></x-admin.alert> --}}
@props(['tone' => 'info', 'title' => null, 'icon' => null])
@php($axIcon = $icon ?? ['info' => 'info', 'success' => 'circle-check', 'warning' => 'triangle-alert', 'danger' => 'circle-x', 'brand' => 'sparkles'][$tone] ?? 'info')
<div {{ $attributes->class(['ax-alert', 'ax-alert--' . $tone]) }} role="{{ in_array($tone, ['danger', 'warning']) ? 'alert' : 'status' }}">
    <x-admin.icon :name="$axIcon" />
    <div class="ax-alert__body">
        @if($title)<p class="ax-alert__title">{{ $title }}</p>@endif
        <p>{{ $slot }}</p>
    </div>
    @isset($actions)<div class="ax-row" style="flex:none">{{ $actions }}</div>@endisset
</div>
