{{-- <x-admin.badge tone="neutral|navy|teal|green|amber|red|blue|brand" icon="check" dot>Text</x-admin.badge> --}}
@props(['tone' => 'neutral', 'icon' => null, 'dot' => false])
<span {{ $attributes->class(['ax-badge', 'ax-badge--' . $tone, 'ax-badge--dot' => $dot]) }}>@if($icon)<x-admin.icon :name="$icon" />@endif{{ $slot }}</span>
