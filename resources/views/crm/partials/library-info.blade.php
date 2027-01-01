{{-- Library owner, city / state and total seats of a lead's library (lists only; see CrmLeadService::attachLibraryInfo) --}}
@php
    $info = $lead->relationLoaded('libraryInfo') ? clone $lead->getRelation('libraryInfo') : null;
    // the contact name is already shown on the line above: don't repeat the same person
    if ($info && $info->owner && $lead->library_name && $lead->contact_name
        && mb_strtolower(trim($info->owner)) === mb_strtolower(trim($lead->contact_name))) {
        $info->owner = null;
    }
@endphp
@if($info && ($info->owner || $info->place || $info->seats))
    <div class="{{ $class ?? 'ui-table__sub' }} crm-libinfo">
        @if($info->owner)<span title="Library owner"><i class="ci ci-user"></i> {{ $info->owner }}</span>@endif
        @if($info->place)<span title="City, State"><i class="ci ci-map-pin"></i> {{ $info->place }}</span>@endif
        @if($info->seats)<span title="Total seats"><i class="ci ci-armchair"></i> {{ $info->seats }} {{ \Illuminate\Support\Str::plural('seat', $info->seats) }}</span>@endif
    </div>
@endif
