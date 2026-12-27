@extends('sitelayouts.layout')

@section('seo')
    <title>{{ $data->meta_title ?: $data->page_title }} | Libraro</title>
    <meta name="description" content="{{ $data->meta_description ?: ($data->excerpt ?: Str::limit(strip_tags($data->page_content), 155)) }}">
    <meta name="keywords" content="{{ $data->meta_keyword ?: (is_array($tagsArray) ? implode(',', $tagsArray) : '') }}">
    <link rel="canonical" href="{{ $data->canonical_url ?: route('blog-detail', ['slug' => $data->page_slug]) }}" />
    <meta name="robots" content="{{ $data->meta_robots ?: 'index, follow' }}">

    <!-- OpenGraph Tags -->
    <meta property="og:title" content="{{ $data->meta_title ?: $data->page_title }}" />
    <meta property="og:description" content="{{ $data->meta_description ?: ($data->excerpt ?: Str::limit(strip_tags($data->page_content), 155)) }}" />
    <meta property="og:type" content="article" />
    <meta property="og:url" content="{{ route('blog-detail', ['slug' => $data->page_slug]) }}" />
    <meta property="og:image" content="{{ $data->header_image_url }}" />
    <meta property="article:published_time" content="{{ $data->published_at ? $data->published_at->toIso8601String() : $data->created_at->toIso8601String() }}" />
    <meta property="article:author" content="{{ $data->author_name ?: 'Libraro Team' }}" />

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $data->meta_title ?: $data->page_title }}">
    <meta name="twitter:description" content="{{ $data->meta_description ?: ($data->excerpt ?: Str::limit(strip_tags($data->page_content), 155)) }}">
    <meta name="twitter:image" content="{{ $data->header_image_url }}">

    <!-- JSON-LD Structured Data Schema -->
    <script type="application/ld+json">
    {!! json_encode($jsonLdSchema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>

    <!-- BreadcrumbList Schema -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "BreadcrumbList",
        "itemListElement": [
            {
                "@type": "ListItem",
                "position": 1,
                "name": "Home",
                "item": "{{ route('/') }}"
            },
            {
                "@type": "ListItem",
                "position": 2,
                "name": "Blog",
                "item": "{{ route('blog') }}"
            },
            {
                "@type": "ListItem",
                "position": 3,
                "name": "{{ $data->page_title }}",
                "item": "{{ route('blog-detail', ['slug' => $data->page_slug]) }}"
            }
        ]
    }
    </script>
@endsection

@section('content')
<link rel="stylesheet" href="{{ site_css_asset('public/css/blog-pages.css') }}">
<style>
    /* Slider Card Styling */
    .theme-blog-card {
        background: #ffffff !important;
        border-radius: 16px !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 4px 20px rgba(24, 34, 95, 0.05) !important;
        overflow: hidden !important;
        display: flex !important;
        flex-direction: column !important;
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
    }
    .theme-blog-card:hover {
        transform: translateY(-6px) !important;
        box-shadow: 0 12px 30px rgba(24, 34, 95, 0.12) !important;
    }
    .theme-blog-card-img-wrap {
        position: relative !important;
        height: 170px !important;
        width: 100% !important;
        overflow: hidden !important;
        background: #f1f5f9 !important;
    }
    .theme-blog-card-img {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
    }
    .theme-blog-card-badge {
        position: absolute !important;
        top: 10px !important;
        left: 10px !important;
        background: #18225f !important;
        color: #ffffff !important;
        padding: 4px 10px !important;
        border-radius: 50px !important;
        font-family: "Outfit", sans-serif !important;
        font-size: 0.7rem !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        z-index: 2 !important;
    }
    .theme-blog-card-title {
        font-family: "Outfit", sans-serif !important;
        font-size: 1.05rem !important;
        font-weight: 700 !important;
        line-height: 1.35 !important;
        color: #18225f !important;
    }
    .theme-blog-card-title a {
        color: #18225f !important;
        text-decoration: none !important;
    }
    .theme-blog-card-title a:hover {
        color: #34939F !important;
    }
    .theme-blog-readmore {
        font-family: "Outfit", sans-serif !important;
        font-weight: 700 !important;
        color: #18225f !important;
        text-decoration: none !important;
    }
    .theme-blog-readmore:hover {
        color: #34939F !important;
    }

    /* Owl Carousel Custom Arrows */
    .owl-nav {
        margin-top: 15px !important;
        text-align: center !important;
    }
    .owl-nav button.owl-prev,
    .owl-nav button.owl-next {
        width: 40px !important;
        height: 40px !important;
        border-radius: 50% !important;
        background: #18225f !important;
        color: #ffffff !important;
        font-size: 18px !important;
        margin: 0 5px !important;
        transition: background 0.2s !important;
    }
    .owl-nav button.owl-prev:hover,
    .owl-nav button.owl-next:hover {
        background: #34939F !important;
    }
</style>

@php $cat = $data->primary_category; @endphp

<div class="blog-ui">
    <nav class="blog-crumbs" aria-label="breadcrumb">
        <div class="container">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('/') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('blog') }}">Blog</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $data->page_title }}</li>
            </ol>
        </div>
    </nav>

    <section class="blog-article-section">
        <div class="container">
            <div class="blog-article-wrap">
                <article itemscope itemtype="https://schema.org/BlogPosting">
                    <div class="blog-article-head">
                        <div class="blog-meta">
                            @if($cat)<a class="blog-tag" href="{{ route('blog', ['category' => $cat->id]) }}">{{ $cat->display_name }}</a>@endif
                            <span class="muted">{{ $data->read_minutes }} min read</span>
                        </div>

                        <h1 class="blog-article-title" itemprop="headline">{{ $data->page_title }}</h1>

                        @if($data->excerpt)
                            <p class="blog-article-lead" itemprop="description">{{ $data->excerpt }}</p>
                        @endif

                        <div class="blog-byline">
                            <span class="blog-avatar" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                            <span>
                                <strong itemprop="author">{{ $data->author_name ?: 'Libraro Team' }}</strong>
                                <span class="muted">
                                    @if($data->updated_date)
                                        Updated <time datetime="{{ $data->updated_at->toDateString() }}" itemprop="dateModified">{{ $data->updated_date }}</time>
                                        · Published {{ $data->formatted_date }}
                                    @else
                                        Published {{ $data->formatted_date }}
                                    @endif
                                </span>
                            </span>
                        </div>
                    </div>

                    <figure class="blog-article-img">
                        <img src="{{ $data->header_image_url }}" alt="{{ $data->image_alt ?: $data->page_title }}" itemprop="image"
                             onerror="this.onerror=null; this.src='{{ asset('public/img/blog.png') }}';">
                    </figure>

                    {{-- Table of contents, filled by the script below; closed by default --}}
                    <details id="tocContainer" class="blog-toc d-none">
                        <summary><i class="fa-solid fa-list-ul"></i> In this article <span class="blog-toc-count" id="tocCount"></span></summary>
                        <ol id="tocList"></ol>
                    </details>

                    <div class="blog-article-body" itemprop="articleBody" id="postArticleBody">
                        {!! $data->page_content !!}
                    </div>

                    @if(!empty($tagsArray) && is_array($tagsArray))
                        <div class="blog-tags">
                            <span class="blog-tags-label">Tags</span>
                            @foreach($tagsArray as $tag)
                                <a href="{{ route('blog', ['tag' => $tag]) }}">#{{ $tag }}</a>
                            @endforeach
                        </div>
                    @endif

                    <div class="blog-share">
                        <span>Share this article</span>
                        <div>
                            <a href="https://api.whatsapp.com/send?text={{ urlencode($data->page_title . ' - ' . url()->current()) }}" target="_blank" rel="noopener" class="wa" title="Share on WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener" title="Share on Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                            <a href="https://twitter.com/intent/tweet?text={{ urlencode($data->page_title) }}&url={{ urlencode(url()->current()) }}" target="_blank" rel="noopener" title="Share on X"><i class="fa-brands fa-x-twitter"></i></a>
                            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}" target="_blank" rel="noopener" title="Share on LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
                            <button type="button" onclick="copyPostLink()" title="Copy link"><i class="fa-solid fa-link"></i></button>
                        </div>
                    </div>

                    <div class="blog-author">
                        <span class="blog-avatar lg" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                        <div>
                            <strong>{{ $data->author_name ?: 'Libraro Team' }}</strong>
                            <p>EdTech Specialist and Content Lead at Libraro. Empowering library owners and study room entrepreneurs with tech automation solutions.</p>
                        </div>
                    </div>
                </article>

                <!-- RELATED ARTICLES SLIDER (Owl Carousel) -->
                @if(isset($relatedBlogs) && $relatedBlogs->isNotEmpty())
                    <div class="mt-5 pt-4 border-top">
                        <h3 class="fw-bold mb-4 text-center" style="font-family: 'Outfit', sans-serif; color: #18225f;">
                            <i class="fa fa-newspaper text-primary me-2"></i> Related Articles
                        </h3>
                        
                        <div id="relatedBlogsSlider" class="owl-carousel owl-theme">
                            @foreach($relatedBlogs as $rel)
                                <div class="item py-2">
                                    <div class="theme-blog-card h-100">
                                        <div class="theme-blog-card-img-wrap">
                                            <a href="{{ route('blog-detail', ['slug' => $rel->page_slug]) }}">
                                                <img src="{{ $rel->header_image_url }}" 
                                                     alt="{{ $rel->page_title }}" 
                                                     onerror="this.onerror=null; this.src='https://placehold.co/600x400/18225f/ffffff?text=Libraro+Blog';"
                                                     class="theme-blog-card-img">
                                            </a>
                                            @php $firstCat = $rel->categories_models->first(); @endphp
                                            @if($firstCat)
                                                <span class="theme-blog-card-badge">
                                                    {{ $firstCat->name }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="p-3 d-flex flex-column flex-grow-1">
                                            <div class="text-muted small mb-2" style="font-family: 'Mulish', sans-serif; font-size: 0.78rem; font-weight: 500;">
                                                <i class="fa fa-calendar-alt text-primary me-1"></i> {{ $rel->formatted_date }}
                                            </div>
                                            <h6 aria-level="4" class="theme-blog-card-title mb-3" style="font-size: 0.98rem;">
                                                <a href="{{ route('blog-detail', ['slug' => $rel->page_slug]) }}">
                                                    {{ Str::limit($rel->page_title, 48) }}
                                                </a>
                                            </h6>
                                            <a href="{{ route('blog-detail', ['slug' => $rel->page_slug]) }}" class="theme-blog-readmore small mt-auto">
                                                Read Article <i class="fa fa-chevron-right ms-1" style="font-size: 10px;"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>
</div>

<!-- Auto Table of Contents, Copy Link & Owl Carousel Slider JS -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Robust Table of Contents Generator (Ignores Empty Headings & &nbsp;)
        const articleBody = document.getElementById('postArticleBody');
        const tocContainer = document.getElementById('tocContainer');
        const tocList = document.getElementById('tocList');

        if (articleBody && tocContainer && tocList) {
            const headings = articleBody.querySelectorAll('h2, h3');
            const validHeadings = Array.from(headings).filter(h => {
                const text = h.innerText.replace(/\s+/g, ' ').trim();
                return text.length > 0 && text !== '&nbsp;';
            });

            if (validHeadings.length >= 2) {
                tocList.innerHTML = '';
                tocContainer.classList.remove('d-none');
                const tocCount = document.getElementById('tocCount');
                if (tocCount) tocCount.textContent = '(' + validHeadings.filter(h => h.tagName.toLowerCase() === 'h2').length + ')';
                
                validHeadings.forEach((heading, index) => {
                    const id = 'toc-heading-' + index;
                    heading.setAttribute('id', id);

                    const li = document.createElement('li');
                    if (heading.tagName.toLowerCase() === 'h3') {
                        li.className = 'toc-sub-item';
                    }

                    const a = document.createElement('a');
                    a.href = '#' + id;
                    a.innerText = heading.innerText.trim();
                    a.addEventListener('click', function(e) {
                        e.preventDefault();
                        const target = document.getElementById(id);
                        if (target) {
                            tocContainer.open = false;
                            const offset = 90; // sticky header clearance
                            const bodyRect = document.body.getBoundingClientRect().top;
                            const elementRect = target.getBoundingClientRect().top;
                            const elementPosition = elementRect - bodyRect;
                            const offsetPosition = elementPosition - offset;

                            window.scrollTo({
                                top: offsetPosition,
                                behavior: 'smooth'
                            });
                        }
                    });

                    li.appendChild(a);
                    tocList.appendChild(li);
                });
            } else {
                tocContainer.classList.add('d-none');
            }
        }

        // Initialize Owl Carousel Slider for Related Blogs
        if (typeof $ !== 'undefined' && $('#relatedBlogsSlider').length) {
            $('#relatedBlogsSlider').owlCarousel({
                loop: true,
                margin: 20,
                nav: true,
                dots: true,
                autoplay: true,
                autoplayTimeout: 4000,
                autoplayHoverPause: true,
                responsive: {
                    0: { items: 1 },
                    576: { items: 2 },
                    992: { items: 3 }
                }
            });
        }
    });

    function copyPostLink() {
        navigator.clipboard.writeText(window.location.href).then(() => {
            if (typeof toastr !== 'undefined') {
                toastr.success('Article link copied to clipboard!');
            } else {
                alert('Article link copied to clipboard!');
            }
        });
    }
</script>
@endsection