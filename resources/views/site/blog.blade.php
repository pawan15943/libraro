@extends('sitelayouts.layout')

@section('seo')
    <title>Blog & Articles | Libraro</title>
    <meta name="description" content="Explore expert articles, guides, and updates on library management, study room operations, and educational tech solutions.">
    <meta name="keywords" content="library management blog, study room software, reading hall tips, libraro updates">
    <link rel="canonical" href="{{ route('blog') }}" />
    <meta property="og:title" content="Blog & Articles | Libraro" />
    <meta property="og:description" content="Explore expert articles, guides, and updates on library management, study room operations, and educational tech solutions." />
    <meta property="og:type" content="website" />
    <meta property="og:url" content="{{ route('blog') }}" />
    <meta property="og:image" content="{{ asset('public/img/blog.png') }}" />
@endsection

@section('content')
<link rel="stylesheet" href="{{ site_css_asset('public/css/blog-pages.css') }}">

@php
    $activeCategory = request('category');
    $search = trim((string) request('search'));
    $activeChip = $activeCategory ? $categories->firstWhere('id', (int) $activeCategory) : null;
@endphp

<div class="blog-ui">
    {{-- Compact hero with search --}}
    <section class="blog-hero">
        <div class="container">
            <h1>Blog & Knowledge Hub</h1>
            <p>Practical guides to run, grow and digitise your study library.</p>
            <form class="blog-search" action="{{ route('blog') }}" method="get" role="search" toolname="search_libraro_blog" tooldescription="Search Libraro blog articles about running and managing a study library.">
                @if($activeCategory)<input type="hidden" name="category" value="{{ $activeCategory }}">@endif
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search articles, e.g. seat management" aria-label="Search articles">
                <button type="submit">Search</button>
            </form>
        </div>
    </section>

    <nav class="blog-crumbs" aria-label="breadcrumb">
        <div class="container">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('/') }}">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Blog</li>
            </ol>
        </div>
    </nav>

    <section class="blog-list-section">
        <div class="container">
            @if($chipCategories->isNotEmpty())
                <div class="blog-chips" role="list">
                    <a role="listitem" class="blog-chip {{ $activeCategory ? '' : 'active' }}" href="{{ route('blog', array_filter(['search' => $search ?: null])) }}">All articles</a>
                    @foreach($chipCategories as $cat)
                        <a role="listitem" class="blog-chip {{ $activeChip && mb_strtolower($activeChip->display_name) === mb_strtolower($cat->display_name) ? 'active' : '' }}"
                           href="{{ route('blog', array_filter(['category' => $cat->id, 'search' => $search ?: null])) }}">{{ $cat->display_name }}</a>
                    @endforeach
                </div>
            @endif

            @if($search || $activeChip || request('tag'))
                <p class="blog-results">
                    {{ $data->total() }} {{ \Illuminate\Support\Str::plural('article', $data->total()) }}
                    @if($search) for “{{ $search }}”@endif
                    @if($activeChip) in {{ $activeChip->display_name }}@endif
                    @if(request('tag')) tagged “{{ request('tag') }}”@endif
                    · <a href="{{ route('blog') }}">Clear</a>
                </p>
            @endif

            {{-- Featured article (unfiltered listing, page 1) --}}
            @if($featuredBlog && $data->currentPage() == 1)
                @php $fUrl = route('blog-detail', ['slug' => $featuredBlog->page_slug]); $fCat = $featuredBlog->primary_category; @endphp
                <article class="blog-featured">
                    <a class="blog-featured-img" href="{{ $fUrl }}" tabindex="-1" aria-hidden="true">
                        <img src="{{ $featuredBlog->header_image_url }}" alt="{{ $featuredBlog->image_alt ?: $featuredBlog->page_title }}"
                             onerror="this.onerror=null; this.src='{{ asset('public/img/blog.png') }}';">
                    </a>
                    <div class="blog-featured-body">
                        <div class="blog-meta">
                            <span class="blog-tag featured"><i class="fa-solid fa-star"></i> Featured</span>
                            @if($fCat)<span class="blog-tag">{{ $fCat->display_name }}</span>@endif
                        </div>
                        <h2><a href="{{ $fUrl }}">{{ $featuredBlog->page_title }}</a></h2>
                        <p>{{ $featuredBlog->cardExcerpt(220) }}</p>
                        <div class="blog-meta muted">
                            <span>{{ $featuredBlog->formatted_date }}</span>
                            <span>{{ $featuredBlog->read_minutes }} min read</span>
                        </div>
                        <a class="blog-btn" href="{{ $fUrl }}">Read article <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </article>
            @endif

            @if($data->isNotEmpty())
                <div class="blog-grid">
                    @foreach($data as $value)
                        @php $url = route('blog-detail', ['slug' => $value->page_slug]); $cat = $value->primary_category; @endphp
                        <article class="blog-card">
                            <a class="blog-card-img" href="{{ $url }}" tabindex="-1" aria-hidden="true">
                                <img src="{{ $value->header_image_url }}" alt="{{ $value->image_alt ?: $value->page_title }}" loading="lazy"
                                     onerror="this.onerror=null; this.src='{{ asset('public/img/blog.png') }}';">
                            </a>
                            <div class="blog-card-body">
                                <div class="blog-meta">
                                    @if($cat)<span class="blog-tag">{{ $cat->display_name }}</span>@endif
                                    <span class="muted">{{ $value->read_minutes }} min read</span>
                                </div>
                                <h3><a href="{{ $url }}">{{ $value->page_title }}</a></h3>
                                <p>{{ $value->cardExcerpt(150) }}</p>
                                <div class="blog-card-foot">
                                    <span>{{ $value->formatted_date }}</span>
                                    <a href="{{ $url }}" aria-label="Read {{ $value->page_title }}">Read <i class="fa-solid fa-arrow-right"></i></a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="blog-pagination">
                    {{ $data->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="blog-empty">
                    <i class="fa-regular fa-newspaper"></i>
                    <h2>No articles found</h2>
                    <p>Try another word, or browse all articles.</p>
                    <a class="blog-btn" href="{{ route('blog') }}">See all articles</a>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
