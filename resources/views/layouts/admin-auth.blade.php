{{-- Admin login pages (password, 2-step code). Own files only: the strict CSP of AdminLoginHeaders blocks everything else,
     and every <script> needs nonce="{{ $cspNonce }}". --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · Libraro</title>
    <link rel="icon" href="{{ asset('public/img/favicon.ico') }}" type="image/x-icon">
    <script nonce="{{ $cspNonce ?? '' }}">try{var t=localStorage.getItem('ax.theme');if(t==='dark'||t==='black'){if(t==='black')document.documentElement.setAttribute('data-shade','black');document.documentElement.setAttribute('data-theme','dark')}}catch(e){}</script>
    <link rel="preload" as="image" href="{{ asset('public/img/admin/login-hall.webp') }}" media="(min-width: 768px)">
    <link rel="preload" as="image" href="{{ asset('public/img/admin/login-hall-sm.webp') }}" media="(max-width: 767.98px)">
    <link rel="stylesheet" href="{{ asset('public/css/admin-login.css') }}?v={{ @filemtime(public_path('css/admin-login.css')) }}">
</head>
<body class="ax-auth">
    <div class="ax-bg" aria-hidden="true">
        <div class="ax-bg__photo"></div>
        <div class="ax-bg__glass"></div>
        <div class="ax-ball"><div class="ax-ball__y"><div class="ax-ball__back"><div class="ax-ball__photo"></div></div></div></div>
    </div>
    <div class="ax-auth__theme" role="group" aria-label="Theme">
        @foreach(['light' => ['sun', 'Light'], 'dark' => ['moon', 'Dark'], 'black' => ['contrast', 'Black']] as $axMode => [$axIcon, $axLabel])
            <button type="button" data-ax-theme="{{ $axMode }}" aria-pressed="false" aria-label="{{ $axLabel }} theme" title="{{ $axLabel }}"><x-admin.icon :name="$axIcon" /></button>
        @endforeach
    </div>
    <a href="{{ url('/') }}" class="ax-auth__logo"><img src="{{ asset('public/img/libraro-white.svg') }}" alt="Libraro" width="148" height="36"></a>
    <main>
        <div class="ax-auth__glass">
            <span class="ax-auth__edge" aria-hidden="true"></span>
            <div class="ax-auth__card">
                <span class="ax-auth__tag"><x-admin.icon name="shield-check" />Admin panel</span>
                @yield('content')
            </div>
        </div>
    </main>
    <script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        var form = document.querySelector('.ax-auth form[data-main]'), btn = form.querySelector('[type=submit]');
        form.addEventListener('submit', function (e) { // one click, one request
            if (btn.classList.contains('is-loading')) { e.preventDefault(); return; }
            btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true');
        });
        // theme: same saved choice as the panel (admin-ui.js), so it stays after login
        var root = document.documentElement, themes = [].slice.call(document.querySelectorAll('[data-ax-theme]'));
        function theme(mode) {
            if (mode) {
                if (mode === 'dark' || mode === 'black') root.setAttribute('data-theme', 'dark'); else root.removeAttribute('data-theme');
                if (mode === 'black') root.setAttribute('data-shade', 'black'); else root.removeAttribute('data-shade');
            }
            var now = root.getAttribute('data-shade') || root.getAttribute('data-theme') || 'light';
            themes.forEach(function (b) { b.setAttribute('aria-pressed', String(b.getAttribute('data-ax-theme') === now)); });
        }
        theme();
        themes.forEach(function (b) {
            b.addEventListener('click', function () {
                theme(b.getAttribute('data-ax-theme'));
                try { localStorage.setItem('ax.theme', b.getAttribute('data-ax-theme')); } catch (e) {}
            });
        });
        window.addEventListener('storage', function (e) { if (e.key === 'ax.theme') theme(e.newValue || 'light'); });
        // back button: the browser may show an old copy with a dead token
        window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
        // the tab was left open: take a fresh form token
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState !== 'visible') return;
            fetch(@json(route('csrf.refresh')), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
                if (d && d.token) [].forEach.call(document.querySelectorAll('input[name=_token]'), function (i) { i.value = d.token; });
            }).catch(function () {});
        });
    })();
    </script>
    @stack('scripts')
</body>
</html>
