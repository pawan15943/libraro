{{-- <x-admin.empty icon="inbox" title="Nothing here" text="Explain what to do next">optional button</x-admin.empty> --}}
@props(['icon' => 'inbox', 'title' => 'Nothing here yet', 'text' => null])
<div {{ $attributes->class(['ax-empty']) }}>
    <span class="ax-empty__icon"><x-admin.icon :name="$icon" size="xl" /></span>
    <p class="ax-empty__title">{{ $title }}</p>
    @if($text)<p class="ax-empty__text">{{ $text }}</p>@endif
    @if(! $slot->isEmpty())<div style="margin-top:8px">{{ $slot }}</div>@endif
</div>
