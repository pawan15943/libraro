<header style="position: sticky; top: 0; z-index: 1050; background: #ffffff;">
    <nav class="navbar navbar-expand-lg bg-body-tertiary">
        <div class="container">
            <a class="navbar-brand" href="{{url('/')}}"><img src="{{ asset('public/img/libraro.webp') }}" alt="logo" class="logo"></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                @php
                    // Highlight only the nav item of the current page (was: Home on every page).
                    $navActive = request()->routeIs('/') ? 'home'
                        : (request()->routeIs('about-us') ? 'about'
                        : (request()->routeIs('find-my-library', 'libraries.*', 'libraryDetail') ? 'find'
                        : (request()->routeIs('blog', 'blog-detail') ? 'blog'
                        : (request()->routeIs('contact-us') ? 'contact' : null))));
                @endphp
                <ul class="navbar-nav ms-auto mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link {{ $navActive === 'home' ? 'active' : '' }}" @if($navActive === 'home') aria-current="page" @endif href="{{url('/')}}">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $navActive === 'about' ? 'active' : '' }}" @if($navActive === 'about') aria-current="page" @endif href="{{route('about-us')}}">About Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{url('/#pricing')}}">Pricing</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link border-dashed {{ $navActive === 'find' ? 'active' : '' }}" @if($navActive === 'find') aria-current="page" @endif href="{{route('find-my-library')}}">FIND MY LIBRARY</a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link {{ $navActive === 'blog' ? 'active' : '' }}" @if($navActive === 'blog') aria-current="page" @endif href="{{route('blog')}}">Blog</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $navActive === 'contact' ? 'active' : '' }}" @if($navActive === 'contact') aria-current="page" @endif href="{{route('contact-us')}}">Contact Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link button" href="{{route('login.library')}}">Sign In</a>
                    </li>
                </ul>

            </div>
        </div>
    </nav>
</header>