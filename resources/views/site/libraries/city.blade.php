@extends('sitelayouts.layout')

@section('seo')
    @include('site.libraries.partials.seo-head')
@endsection

@section('content')
<link rel="stylesheet" href="{{ site_css_asset('public/css/library-directory-upgrade.css') }}">
<link rel="stylesheet" href="{{ site_css_asset('public/css/libraries-seo.css') }}">

@php
    $libLabel = \Illuminate\Support\Str::plural('Library', $cards->count());
@endphp
@include('site.libraries.partials.hero', [
    'heading' => $heading,
    'chips' => array_values(array_filter([
        ['fa-solid fa-book-open', $cards->count() . ' ' . $libLabel],
        $fees['min'] ? ['fa-solid fa-indian-rupee-sign', '₹' . $fees['min'] . (($fees['max'] && $fees['max'] != $fees['min']) ? '–₹' . $fees['max'] : '') . ' / month'] : null,
        $fees['avg'] ? ['fa-solid fa-scale-balanced', 'Avg ₹' . $fees['avg'] . ' / month'] : null,
        $acCount ? ['fa-solid fa-snowflake', $acCount . ' with AC'] : null,
        $fullDayCount ? ['fa-solid fa-clock', $fullDayCount . ' open 24 hours'] : null,
    ])),
])

@include('site.libraries.partials.breadcrumbs')

<div class="lib-seo directory-upgrade-wrap">
    <section class="lib-seo-section pt-4">
        <div class="container">
            <p class="lib-seo-intro">
                {{ $cards->count() }} {{ \Illuminate\Support\Str::plural('library', $cards->count()) }} in {{ $city['name'] }}{{ $city['state'] ? ', ' . $city['state'] : '' }} on Libraro.
                @if($fees['min'])
                    Monthly fees start at ₹{{ $fees['min'] }}@if($fees['max'] && $fees['max'] != $fees['min']) and go up to ₹{{ $fees['max'] }}@endif.
                @endif
                Compare timings, AC and facilities, then enquire or reserve your seat.
            </p>

            @if($filters)
                <div class="lib-seo-pills">
                    <a class="lib-seo-pill {{ $filter ? '' : 'active' }}" href="{{ $directory->cityUrl($city) }}">All libraries</a>
                    @foreach($filters as $f)
                        <a class="lib-seo-pill {{ $filter === $f ? 'active' : '' }}" href="{{ $directory->cityUrl($city, $f) }}">
                            {{ \App\Services\LibraryDirectoryService::FILTERS[$f]['label'] }} libraries
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="row g-4 libraries-grid">
                @foreach($cards as $card)
                    <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 col-12">
                        @include('site.libraries.partials.card', ['card' => $card])
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="lib-seo-section alt">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h2 class="lib-seo-h2 text-center">Frequently Asked Questions</h2>
                    <div class="accordion" id="cityFaq">
                        @foreach($faqs as $faq)
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#city_faq_{{ $loop->index }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="city_faq_{{ $loop->index }}">
                                        {{ $faq['q'] }}
                                    </button>
                                </h3>
                                <div id="city_faq_{{ $loop->index }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#cityFaq">
                                    <div class="accordion-body">{{ $faq['a'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if($otherCities->isNotEmpty())
        <section class="lib-seo-section">
            <div class="container">
                <h2 class="lib-seo-h2">Study libraries in other cities</h2>
                <div class="lib-seo-city-grid">
                    @foreach($otherCities as $c)
                        @include('site.libraries.partials.city-tile', ['c' => $c])
                    @endforeach
                </div>
                <div class="text-center mt-4">
                    <a class="lib-seo-allcities" href="{{ route('libraries.index') }}">See all cities <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>
        </section>
    @endif

    @include('site.libraries.partials.cta', ['cityName' => $city['name']])
</div>
@endsection
