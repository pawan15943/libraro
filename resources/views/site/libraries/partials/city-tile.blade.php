{{-- One city link tile (hub A–Z list and "other cities"). Expects $c and $directory. --}}
<a class="lib-seo-city" href="{{ $directory->cityUrl($c) }}" data-city="{{ \Illuminate\Support\Str::lower($c['name'] . ' ' . ($c['state'] ?? '')) }}">
    <span class="lib-seo-city-icon" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span>
    <span class="lib-seo-city-text">
        <span class="lib-seo-city-name">{{ $c['name'] }}</span>
        <span class="lib-seo-city-meta">
            {{ $c['count'] }} {{ \Illuminate\Support\Str::plural('library', $c['count']) }}@if(!empty($c['state'])) · {{ $c['state'] }}@endif
        </span>
    </span>
    <i class="fa-solid fa-arrow-right lib-seo-city-arrow" aria-hidden="true"></i>
</a>
