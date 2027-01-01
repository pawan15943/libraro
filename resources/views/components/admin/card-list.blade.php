{{-- Searchable grid of cards, 3 in a row (2 on tablets, 1 on phones). Same search / filter / pager as x-admin.table-card.
     <x-admin.card-list id="gridUsers" search="Search users…" :total="$users->count()" :sorts="['name:text:asc' => 'Name A–Z']">
         <x-slot:filters><select class="ax-select ax-input--sm ax-pill-select" data-ax-filter="#gridUsers" data-col="status">…</select></x-slot:filters>
         <article class="ax-card ax-icard" data-status="active" data-name="…">…</article>
         <x-slot:empty><x-admin.empty … /></x-slot:empty>
     </x-admin.card-list>
     Sort keys are "attribute:text|num|date:asc|desc" and read data-{attribute} of each card. Mark parts the search must skip with data-nosearch. --}}
@props(['id', 'search' => 'Search…', 'total' => 0, 'perPage' => 12, 'sorts' => []])
<section {{ $attributes->class(['ax-clist']) }}>
    @if($total)
        <div class="ax-card ax-toolbar ax-clist__bar">
            <label class="ax-input-wrap ax-toolbar__search" style="margin:0">
                <x-admin.icon name="search" size="sm" />
                <input type="search" class="ax-input ax-input--sm ax-input--pill" placeholder="{{ $search }}" data-ax-search="#{{ $id }}" aria-label="{{ $search }}">
            </label>
            @isset($filters){{ $filters }}@endisset
            @if($sorts)
                <select class="ax-select ax-input--sm ax-pill-select" data-ax-sort="#{{ $id }}" aria-label="Sort">
                    @foreach($sorts as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            @endif
            <div class="ax-toolbar__end"><span class="ax-count" data-ax-count-of="#{{ $id }}"><b>{{ $total }}</b> records</span></div>
        </div>
        <div class="ax-cgrid" id="{{ $id }}" data-ax-cards data-per-page="{{ $perPage }}">{{ $slot }}</div>
        <div class="ax-card ax-pager ax-clist__pager" data-ax-pager-of="#{{ $id }}" style="display:none"></div>
    @else
        <div class="ax-card">{{ $empty ?? '' }}</div>
    @endif
</section>
