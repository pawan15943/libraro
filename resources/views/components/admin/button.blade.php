{{-- <x-admin.button variant="primary|teal|secondary|soft|ghost|danger|link" size="sm|lg" icon="plus" icon-right="arrow-right" href="…">Label</x-admin.button>
     With href it renders <a>, otherwise <button type="button"> (pass type="submit" for forms). --}}
@props(['variant' => 'primary', 'size' => null, 'icon' => null, 'iconRight' => null, 'href' => null, 'type' => 'button', 'block' => false])
@php($classes = ['ax-btn', 'ax-btn--' . $variant, 'ax-btn--' . $size => $size, 'ax-btn--block' => $block, 'ax-btn--icon' => $slot->isEmpty()])
@if($href)
<a href="{{ $href }}" {{ $attributes->class($classes) }}>@if($icon)<x-admin.icon :name="$icon" />@endif{{ $slot }}@if($iconRight)<x-admin.icon :name="$iconRight" />@endif</a>
@else
<button type="{{ $type }}" {{ $attributes->class($classes) }}>@if($icon)<x-admin.icon :name="$icon" />@endif{{ $slot }}@if($iconRight)<x-admin.icon :name="$iconRight" />@endif</button>
@endif
