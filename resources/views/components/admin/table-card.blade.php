{{-- List card with search, count, optional filters, the table and a pager.
     <x-admin.table-card id="tblStates" search="Search states" :total="$states->count()">
         <x-slot:filters><select class="ax-select ax-input--sm" data-ax-filter="#tblStates" data-col="status">…</select></x-slot:filters>
         <table class="ax-table" id="tblStates" data-ax-table data-per-page="15">…</table>
     </x-admin.table-card> --}}
@props(['id', 'search' => 'Search…', 'total' => null, 'title' => null, 'subtitle' => null, 'icon' => null])
<section {{ $attributes->class(['ax-card']) }}>
    @if($title)
        <header class="ax-card__head">
            <div class="ax-row" style="gap:12px;flex-wrap:nowrap;min-width:0">
                @if($icon)<span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon :name="$icon" /></span>@endif
                <div style="min-width:0"><h2 class="ax-card__title">{{ $title }}</h2>@if($subtitle)<p class="ax-card__sub">{{ $subtitle }}</p>@endif</div>
            </div>
            @isset($actions)<div class="ax-row">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div class="ax-toolbar">
        <label class="ax-input-wrap ax-toolbar__search" style="margin:0">
            <x-admin.icon name="search" size="sm" />
            <input type="search" class="ax-input ax-input--sm ax-input--pill" placeholder="{{ $search }}" data-ax-search="#{{ $id }}" aria-label="{{ $search }}">
        </label>
        @isset($filters){{ $filters }}@endisset
        <div class="ax-toolbar__end"><span class="ax-count" data-ax-count-of="#{{ $id }}">@if($total !== null)<b>{{ $total }}</b> records @endif</span></div>
    </div>
    <div class="ax-table-wrap">{{ $slot }}</div>
    <div class="ax-pager" data-ax-pager-of="#{{ $id }}" style="display:none"></div>
</section>
