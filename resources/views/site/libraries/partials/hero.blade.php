{{--
    Compact light header for the directory pages: H1, one-line subtitle and a row of stat chips
    (chips scroll sideways on small screens instead of wrapping). Expects $heading, optional
    $subtitle and $chips = [[icon, text], ...].
--}}
<section class="lib-seo-hero">
    <div class="container">
        <h1>{{ $heading }}</h1>
        @if(!empty($subtitle))
            <p class="lib-seo-hero-sub">{{ $subtitle }}</p>
        @endif
        @if(!empty($chips))
            <div class="lib-seo-chips" role="list">
                @foreach($chips as [$icon, $text])
                    <span class="lib-seo-chip" role="listitem"><i class="{{ $icon }}" aria-hidden="true"></i> {{ $text }}</span>
                @endforeach
            </div>
        @endif
    </div>
</section>
