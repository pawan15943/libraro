{{-- <x-admin.card title="Recent" subtitle="Last 5" icon="users" icon-tone="teal" :flush="true" hover>
         <x-slot:actions>…buttons…</x-slot:actions>
         body…
         <x-slot:footer>…</x-slot:footer>
     </x-admin.card> --}}
@props(['title' => null, 'subtitle' => null, 'icon' => null, 'iconTone' => 'navy', 'flush' => false, 'hover' => false])
<section {{ $attributes->class(['ax-card', 'ax-card--hover' => $hover]) }}>
    @if($title || isset($actions))
        <header class="ax-card__head">
            <div class="ax-row" style="gap:12px;min-width:0;flex-wrap:nowrap">
                @if($icon)<span class="ax-tile ax-tile--sm ax-tone-{{ $iconTone }}"><x-admin.icon :name="$icon" /></span>@endif
                <div style="min-width:0">
                    @if($title)<h2 class="ax-card__title">{{ $title }}</h2>@endif
                    @if($subtitle)<p class="ax-card__sub">{{ $subtitle }}</p>@endif
                </div>
            </div>
            @isset($actions)<div class="ax-row">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div class="ax-card__body {{ $flush ? 'ax-card__body--flush' : '' }}">{{ $slot }}</div>
    @isset($footer)<footer class="ax-card__foot">{{ $footer }}</footer>@endisset
</section>
