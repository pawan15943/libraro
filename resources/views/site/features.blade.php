@extends('lb.layouts.site')
@php
    extract(require resource_path('views/lb/i18n/boot.php')); // website language: lb/i18n/boot.php
@endphp

{{--
    Features — Libraro's top 15 features as a filterable bento grid.
    Big cards carry a real portal screenshot (public/img/site/shots), the rest a one-line "proof" chip.
    "Only in Libraro" marks what a register / Excel / generic software can't do. Copy: $t() + lb/i18n/dict.php.
--}}
@php
    $meta_title = $t('Libraro features: 15 tools to run your study library');
    $meta_description = $t('Live seat map, WhatsApp fee reminders, QR attendance, multi-branch reports and more. See the 15 Libraro features owners use every day.');

    $shot = fn ($n) => asset('public/img/site/shots/' . $n . '.webp');
    $cats = [
        'seats' => [$t('Seats & learners'), 'armchair'],
        'money' => [$t('Fees & money'), 'indian-rupee'],
        'attend' => [$t('Attendance'), 'qr-code'],
        'growth' => [$t('Growth'), 'trending-up'],
        'control' => [$t('Control & safety'), 'shield-check'],
    ];
    // [category, icon, title, one line, proof chip, size (xl | lg | ''), screenshot, only-in-Libraro]
    $features = [
        ['seats', 'layout-grid', $t('Live seat map'), $t('Every seat, every shift and floor on one screen. Double bookings simply can’t happen.'), $t('Free seats show in green'), 'xl', 'seats', true],
        ['control', 'building', $t('Many branches, one login'), $t('Switch branches in one click. Seats, money and staff of each branch stay separate.'), $t('2, 5 or 20 branches'), 'lg', 'dashboard', true],
        ['money', 'bell-ring', $t('Automatic fee reminders'), $t('WhatsApp and SMS reminders go out before the due date, without you lifting a finger.'), $t('Sent before the due date'), '', null, false],
        ['money', 'receipt', $t('Instant receipts'), $t('A neat receipt reaches the learner the moment you collect, by WhatsApp or print.'), $t('Cash, UPI or online'), '', null, false],
        ['attend', 'qr-code', $t('QR attendance'), $t('Learners scan once at the door. Check-in and check-out are saved on their own.'), $t('No registers at the door'), 'lg', 'attendance', false],
        ['growth', 'smartphone', $t('QR seat booking'), $t('New learners scan your library’s QR, pick a plan and pay online. You just get the booking.'), $t('Bookings while you sleep'), '', null, true],
        ['control', 'users-round', $t('Staff logins & staff attendance'), $t('Give each staff member their own login and rights. They mark their own attendance by QR.'), $t('Every rupee has a name'), '', null, true],
        ['money', 'chart-column', $t('Reports & profit-loss'), $t('Collections, cash book, dues, renewals and P&L for every branch, always up to date.'), $t('Month-end in one click'), 'lg', 'reports', false],
        ['seats', 'calendar-clock', $t('Expiry & renewal alerts'), $t('Expiring and expired learners are listed every morning, with one-tap renew.'), $t('No silent free days'), '', null, false],
        ['seats', 'arrow-left-right', $t('Seat swap & plan change'), $t('Move a learner, upgrade a plan or freeze days. The fee difference is worked out for you.'), $t('Fee worked out for you'), '', null, false],
        ['seats', 'id-card', $t('Learner ID cards'), $t('Print smart ID cards with photo and QR, one at a time or in bulk.'), $t('Bulk print ready'), '', null, false],
        ['growth', 'map-pin', $t('Free listing on Find my library'), $t('Students nearby find your library, see seats and prices, and book online.'), $t('New enquiries, free'), 'lg', null, true],
        ['money', 'wallet', $t('Lockers, discounts & token money'), $t('Locker fees, offers, advance and part payments are all tracked with the learner.'), $t('Nothing slips through'), '', null, false],
        ['control', 'lock', $t('Encrypted learner data'), $t('Phone numbers and emails are encrypted, with consent records for every learner.'), $t('Privacy built in'), 'lg', null, false],
        ['control', 'languages', $t('Mobile, dark mode & your language'), $t('Use it on a phone or laptop, in light or dark, in English, Hindi and more.'), $t('No app to install'), 'lg', 'learners', false],
    ];
    $catCount = collect($features)->countBy(0);
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('public/css/lb-features.css') }}?v={{ @filemtime(public_path('css/lb-features.css')) }}">
@endpush

@section('body_class', 'lf-page')

@section('content')
{{-- ============ HERO: copy on the left, a giant "15" ringed by feature chips on the right ============ --}}
@php
    // chips around the "15": feature index => position class; a click jumps to that card
    // feature index => [position, short chip label]
    $lfOrbit = [0 => ['a', $t('Seat map')], 2 => ['b', $t('Fee reminders')], 4 => ['c', $t('QR attendance')], 7 => ['d', $t('Reports')], 1 => ['e', $t('Multi-branch')], 11 => ['f', $t('Free listing')]];
    $lfWords = [$t('seats'), $t('fees'), $t('attendance'), $t('team'), $t('branches')];
@endphp
<section class="lf-hero" aria-labelledby="lf-title">
    <div class="lf-hero-glow" aria-hidden="true"></div>
    <div class="lf-wrap lf-hero-in">
        <div class="lf-hero-copy">
            <span class="lf-chip"><span class="lf-chip-dot" aria-hidden="true"></span>{{ $t('Libraro features') }}</span>
            <h1 id="lf-title">{{ $t('15 tools.') }} <span class="lf-grad">{{ $t('One calm library.') }}</span></h1>
            <p class="lf-rot">
                {{ $t('Run your') }}
                <span class="lf-rot-w" data-lf-words aria-live="polite">@foreach($lfWords as $k => $w)<b class="{{ $k === 0 ? 'is-on' : '' }}">{{ $w }}</b>@endforeach</span>
                {{ $t('from one screen.') }}
            </p>
            <div class="lf-hero-act">
                <a href="{{ route('register') }}" class="lb-btn lb-btn--lg lb-btn--accent">{{ $t('Add your library') }}<x-lb-icon name="arrow-right" size="18" /></a>
                <a href="#lf-grid" class="lb-btn lb-btn--lg lb-btn--ghost">{{ $t('Explore all 15') }}<x-lb-icon name="chevron-down" size="18" /></a>
            </div>
            <ul class="lf-trust">
                <li><x-lb-icon name="circle-check" />{{ $t('Free setup help') }}</li>
                <li><x-lb-icon name="circle-check" />{{ $t('7-day full refund') }}</li>
                <li><x-lb-icon name="circle-check" />{{ $t('No app to install') }}</li>
            </ul>
        </div>
        <div class="lf-stage">
            <div class="lf-ring" aria-hidden="true"></div>
            <div class="lf-big" aria-hidden="true"><span>15</span></div>
            @foreach($lfOrbit as $fi => [$pos, $fShort])
                @php [$fCat, $fIcon, $fTitle] = $features[$fi]; @endphp
                <a href="#lf-f-{{ $fi + 1 }}" class="lf-orb lf-orb--{{ $pos }} lf-c-{{ $fCat }}" data-lf-jump style="--d: {{ $loop->index * .7 }}s" title="{{ $fTitle }}">
                    <i><x-lb-icon :name="$fIcon" /></i><span>{{ $fShort }}</span>
                </a>
            @endforeach
            <p class="lf-stage-hint"><x-lb-icon name="sparkles" />{{ $t('Tap a feature to see it') }}</p>
        </div>
    </div>
    <div class="lf-wrap">
        <dl class="lf-stats" data-lf-count>
            <div><dt><b data-to="30">30</b> {{ $t('sec') }}</dt><dd>{{ $t('to admit a learner') }}</dd></div>
            <div><dt><b data-to="1">1</b></dt><dd>{{ $t('login for every branch') }}</dd></div>
            <div><dt><b data-to="15">15</b></dt><dd>{{ $t('tools in every plan') }}</dd></div>
            <div><dt><b data-to="7">7</b> {{ $t('days') }}</dt><dd>{{ $t('full refund') }}</dd></div>
        </dl>
    </div>
</section>
{{-- ============ FILTER + BENTO ============ --}}
<section class="lf-sec" aria-label="{{ $t('Libraro features') }}">
    <div class="lf-wrap">
        <div class="lf-filter" role="tablist" aria-label="{{ $t('Filter features') }}" data-lf-filter>
            <button type="button" role="tab" aria-selected="true" data-cat="all"><x-lb-icon name="layout-grid" />{{ $t('All') }}<em>{{ count($features) }}</em></button>
            @foreach($cats as $key => [$label, $icon])
                <button type="button" role="tab" aria-selected="false" data-cat="{{ $key }}"><x-lb-icon :name="$icon" />{{ $label }}<em>{{ $catCount[$key] ?? 0 }}</em></button>
            @endforeach
        </div>

        <div class="lf-grid" id="lf-grid" data-lf-grid>
            @foreach($features as $i => [$cat, $icon, $title, $text, $proof, $size, $img, $only])
                <article id="lf-f-{{ $i + 1 }}" class="lf-card lf-c-{{ $cat }} {{ $size ? 'lf-' . $size : '' }} {{ $img ? 'has-shot' : '' }}" data-cat="{{ $cat }}" data-lf-spot>
                    <div class="lf-card-top">
                        <span class="lf-ic"><x-lb-icon :name="$icon" /></span>
                        <span class="lf-num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    @if($only)<span class="lf-only"><x-lb-icon name="crown" />{{ $t('Only in Libraro') }}</span>@endif
                    <h2>{{ $title }}</h2>
                    <p>{{ $text }}</p>
                    <span class="lf-proof"><x-lb-icon name="circle-check" />{{ $proof }}</span>
                    @if($img)
                        <figure class="lf-shot" aria-hidden="true">
                            <span class="lf-shot-bar"><i></i><i></i><i></i></span>
                            <img src="{{ $shot($img) }}" alt="" width="1600" height="1000" loading="{{ $i < 2 ? 'eager' : 'lazy' }}" decoding="async">
                        </figure>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- ============ CTA ============ --}}
<section class="lf-sec lf-sec--cta" aria-labelledby="lf-cta-title">
    <div class="lf-wrap">
        <div class="lf-cta">
            <h2 id="lf-cta-title" data-reveal>{{ $t('All 15, from your first day.') }}</h2>
            <p>{{ $t('Free setup help and a 7-day full refund on every plan.') }}</p>
            <div class="lf-hero-act">
                <a href="{{ route('register') }}" class="lb-btn lb-btn--lg lb-btn--accent">{{ $t('Add your library') }}<x-lb-icon name="arrow-right" size="18" /></a>
                <button type="button" class="lb-btn lb-btn--lg lf-btn-glass" data-lb-qc-open><x-lb-icon name="phone-call" size="18" />{{ $t('Book a call') }}</button>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    // category filter: cards fade/scale out, the grid re-packs
    var bar = document.querySelector('[data-lf-filter]'), grid = document.querySelector('[data-lf-grid]');
    if (bar && grid) {
        var cards = grid.querySelectorAll('.lf-card');
        bar.addEventListener('click', function (e) {
            var b = e.target.closest('button[data-cat]'); if (!b) return;
            bar.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
            var c = b.dataset.cat;
            grid.classList.toggle('is-filtered', c !== 'all');
            grid.classList.remove('is-anim'); void grid.offsetWidth; grid.classList.add('is-anim');
            cards.forEach(function (card) { card.hidden = c !== 'all' && card.dataset.cat !== c; });
        });
    }
    // hero: the word after "Run your" changes every 2.2s
    var wbox = document.querySelector('[data-lf-words]');
    var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (wbox && !still) {
        var ws = wbox.querySelectorAll('b'), wi = 0;
        // the box takes the width of the word on show, so the sentence closes up around it
        var fit = function () { wbox.style.width = ws[wi].getBoundingClientRect().width + 'px'; };
        fit(); window.addEventListener('resize', fit);
        setInterval(function () { ws[wi].classList.remove('is-on'); wi = (wi + 1) % ws.length; ws[wi].classList.add('is-on'); fit(); }, 2200);
    }
    // stats count up once they come into view
    var st = document.querySelector('[data-lf-count]');
    if (st && 'IntersectionObserver' in window && !still) {
        var nums = st.querySelectorAll('b[data-to]');
        nums.forEach(function (n) { n.textContent = '0'; });
        new IntersectionObserver(function (en, io) {
            if (!en[0].isIntersecting) return; io.disconnect();
            var t0 = performance.now();
            (function tick(t) {
                var p = Math.min(1, (t - t0) / 1100), e = 1 - Math.pow(1 - p, 3);
                nums.forEach(function (n) { n.textContent = Math.round(e * +n.dataset.to); });
                if (p < 1) requestAnimationFrame(tick);
            })(t0);
        }, { threshold: .4 }).observe(st);
    }
    // a chip around the "15" (or any #lf-f-N link) shows that card: clear the filter, scroll, flash
    document.querySelectorAll('[data-lf-jump]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            var card = document.querySelector(a.getAttribute('href')); if (!card) return;
            e.preventDefault();
            var all = bar && bar.querySelector('[data-cat="all"]'); if (all && card.hidden) all.click();
            card.scrollIntoView({ behavior: still ? 'auto' : 'smooth', block: 'center' });
            card.classList.remove('is-flash'); void card.offsetWidth; card.classList.add('is-flash');
        });
    });
    // spotlight that follows the pointer on each card
    if (window.matchMedia('(hover: hover)').matches) {
        document.querySelectorAll('[data-lf-spot]').forEach(function (card) {
            card.addEventListener('pointermove', function (e) {
                var r = card.getBoundingClientRect();
                card.style.setProperty('--lf-x', (e.clientX - r.left) + 'px');
                card.style.setProperty('--lf-y', (e.clientY - r.top) + 'px');
            });
        });
    }
})();
</script>
@endpush
