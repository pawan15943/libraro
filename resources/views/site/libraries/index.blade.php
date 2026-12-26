@extends('sitelayouts.layout')

@section('seo')
    @include('site.libraries.partials.seo-head')
@endsection

@section('content')
<link rel="stylesheet" href="{{ site_css_asset('public/css/library-directory-upgrade.css') }}">
<link rel="stylesheet" href="{{ site_css_asset('public/css/libraries-seo.css') }}">

@php
    $popular = $cities->sortByDesc('count')->take(6)->values();
@endphp

@include('site.libraries.partials.hero', [
    'heading' => 'Study Libraries in India',
    'subtitle' => 'Find self study libraries and reading rooms in your city. Compare fees, timings and facilities.',
    'chips' => array_values(array_filter([
        ['fa-solid fa-book-open', $total . ' ' . \Illuminate\Support\Str::plural('Library', $total)],
        ['fa-solid fa-city', $cities->count() . ' ' . \Illuminate\Support\Str::plural('City', $cities->count())],
    ])),
])

@include('site.libraries.partials.breadcrumbs')

<div class="lib-seo directory-upgrade-wrap">
    <section class="lib-seo-section pt-4">
        <div class="container">
            <p class="lib-seo-intro">
                Find self study libraries and reading rooms near you. Libraro lists {{ $total }} {{ \Illuminate\Support\Str::plural('library', $total) }}
                in {{ $cities->count() }} {{ \Illuminate\Support\Str::plural('city', $cities->count()) }} with their monthly fees, timings, AC and facilities.
                Pick your city to compare libraries, or <a href="{{ route('find-my-library') }}">search libraries near you</a>.
            </p>

            @if($popular->isNotEmpty())
                <h2 class="lib-seo-h2">Popular cities</h2>
                <div class="lib-seo-popular">
                    @foreach($popular as $c)
                        <a class="lib-seo-pop" href="{{ $directory->cityUrl($c) }}">
                            <span class="lib-seo-pop-top">
                                <span class="lib-seo-city-icon" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span>
                                <i class="fa-solid fa-arrow-right lib-seo-city-arrow" aria-hidden="true"></i>
                            </span>
                            <span class="lib-seo-pop-name">{{ $c['name'] }}</span>
                            @if($c['state'])<span class="lib-seo-pop-state">{{ $c['state'] }}</span>@endif
                            <span class="lib-seo-pop-meta">
                                <span><strong>{{ $c['count'] }}</strong> {{ \Illuminate\Support\Str::plural('library', $c['count']) }}</span>
                                @if($c['min_fee'])<span>from <strong>₹{{ $c['min_fee'] }}</strong>/mo</span>@endif
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="lib-seo-az-head">
                <h2 class="lib-seo-h2 mb-0">All cities A–Z</h2>
                <label class="lib-seo-find">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="libSeoCityFind" placeholder="Search your city" aria-label="Search your city" autocomplete="off">
                </label>
            </div>
            <div class="lib-seo-city-grid" id="libSeoCityGrid">
                @foreach($cities as $c)
                    @include('site.libraries.partials.city-tile', ['c' => $c])
                @endforeach
            </div>
            <p class="lib-seo-nomatch" id="libSeoNoMatch" hidden>
                No city found. <a href="{{ route('find-my-library') }}">Search libraries near you</a>
            </p>
        </div>
    </section>

    @include('site.libraries.partials.cta')
</div>

<script>
    (function () {
        var input = document.getElementById('libSeoCityFind');
        if (!input) return;
        var tiles = document.querySelectorAll('#libSeoCityGrid .lib-seo-city');
        var none = document.getElementById('libSeoNoMatch');
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase(), shown = 0;
            tiles.forEach(function (t) {
                var hit = !q || t.getAttribute('data-city').indexOf(q) !== -1;
                t.hidden = !hit;
                if (hit) shown++;
            });
            none.hidden = shown > 0;
        });
    })();
</script>
@endsection
