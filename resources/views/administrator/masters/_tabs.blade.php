{{-- Tabs shared by every Masters page. Needs $mtab: states|cities|howto|festivals|videos|features.
     A tab shows only when the user may open that page (same permission as its route). --}}
@php
    $axTabs = [
        ['states', 'States', 'map-pin', route('admin.masters', ['tab' => 'states']), 'manage-masters'],
        ['cities', 'Cities', 'building-2', route('admin.masters', ['tab' => 'cities']), 'manage-masters'],
        ['howto', 'How to use', 'book-open', route('admin.masters.howto'), 'manage-how-to-use'],
        ['festivals', 'Festivals', 'party-popper', route('admin.app.festivals'), 'manage-festivals'],
        ['videos', 'Video tutorials', 'video', route('videos.index'), 'manage-videos'],
        ['features', 'Features', 'sparkles', route('feature.create'), 'manage-features'],
    ];
@endphp
<nav class="ax-tabs" aria-label="Masters" style="margin-bottom:24px">
    @foreach($axTabs as [$key, $label, $icon, $url, $perm])
        @if(Gate::allows('has-permission', [$perm]))
            <a href="{{ $url }}" class="ax-tab {{ $mtab === $key ? 'is-active' : '' }}" @if($mtab === $key) aria-current="page" @endif>
                <x-admin.icon :name="$icon" size="sm" /> {{ $label }}
            </a>
        @endif
    @endforeach
</nav>
{{-- phones: bring the open tab into view --}}
<script>(function (n) { var a = n.querySelector('.is-active'); if (a) n.scrollLeft = a.offsetLeft - n.offsetLeft - 24; })(document.currentScript.previousElementSibling);</script>
