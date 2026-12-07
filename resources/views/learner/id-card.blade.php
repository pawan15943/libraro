@extends('layouts.library')

@section('title', $bulk ? __('Print ID cards') : __('ID Card'))

@push('lp-styles')
<link rel="stylesheet" href="{{ asset('public/css/lb-idcard.css') }}?v={{ @filemtime(public_path('css/lb-idcard.css')) }}">
@endpush

@section('content')
@php
    $bulk = $bulk ?? false;
    $photo = fn ($c, $cls) => $c['photo']
        ? '<img class="' . $cls . '" src="' . e($c['photo']) . '" alt="">'
        : '<span class="' . $cls . ' is-initials">' . e($c['initials']) . '</span>';
    $brand = fn ($c) => $c['logo']
        ? '<img class="ic-logo" src="' . e($c['logo']) . '" alt="">'
        : '<span class="ic-logo is-initials">' . e($c['library_initials']) . '</span>';
    // QR is filled in by the script (one copy per member, not one per design)
    $qr = fn ($i) => '<span class="ic-scan"><span class="ic-qr" data-qr="' . $i . '"></span><small class="ic-scan-t">Scan for attendance</small></span>';
@endphp

@if(!$bulk)
{{-- ===== one member: the Classic card, shown large, one download (JPG or PDF) ===== --}}
<div class="idv" id="idv">
    <div class="idv-head">
        <div class="idv-title">
            <h2>{{ $cards[0]['name'] }}</h2>
            <p>{{ __('Student ID card') }} · UID {{ $cards[0]['uid'] }}</p>
        </div>
        <div class="idv-dl" id="idvDl">
            <button type="button" class="lp-btn idv-dl-btn" id="idvDlBtn" aria-haspopup="menu" aria-expanded="false">
                <x-lb-icon name="download" /><span>{{ __('Download') }}</span><x-lb-icon name="chevron-down" class="idv-chev" />
            </button>
            <div class="idv-menu" id="idvMenu" role="menu" hidden>
                <button type="button" role="menuitem" data-dl="jpg"><span class="idv-ic is-jpg"><x-lb-icon name="image" /></span><span><b>{{ __('JPG image') }}</b><small>{{ __('Front and back in one picture') }}</small></span></button>
                <button type="button" role="menuitem" data-dl="pdf"><span class="idv-ic is-pdf"><x-lb-icon name="file-text" /></span><span><b>{{ __('PDF') }}</b><small>{{ __('A4 sheet: front and back side by side') }}</small></span></button>
            </div>
        </div>
    </div>
    <section class="idv-stage" aria-label="{{ __('ID Card') }}">
        <div id="idvHost"></div>
        <div class="idv-flipbar">
            <div class="idv-seg" role="radiogroup" aria-label="{{ __('Side') }}">
                <button type="button" role="radio" data-side="front" aria-checked="true" class="is-on">{{ __('Front') }}</button>
                <button type="button" role="radio" data-side="back" aria-checked="false">{{ __('Back') }}</button>
            </div>
            <button type="button" class="idv-flip-btn" id="idvFlip"><x-lb-icon name="refresh-cw" />{{ __('Flip card') }}</button>
        </div>
    </section>
    <p class="idv-err" id="idvErr" role="alert" hidden>{{ __('Could not create the file. Please try again.') }}</p>
</div>
@else
{{-- ===== many members: the same Classic card, laid out on A4 sheets for printing ===== --}}
<div class="idv idb" id="idp">
    <div class="idv-head">
        <div class="idv-title">
            <h2>{{ __(':n members', ['n' => count($cards)]) }}</h2>
            <p><span id="idpSheets">1</span> {{ __('A4 sheets') }}</p>
        </div>
        <button type="button" class="lp-btn idv-dl-btn" id="idpPrint"><x-lb-icon name="printer" /><span>{{ __('Print / Save as PDF') }}</span></button>
    </div>
    <div class="idb-bar">
        <div class="idb-opt">
            <span class="idb-lbl">{{ __('Print sides') }}</span>
            <div class="idv-seg" role="radiogroup" aria-label="{{ __('Print sides') }}">
                <button type="button" role="radio" data-sides="both" aria-checked="false">{{ __('Front + Back') }}</button>
                <button type="button" role="radio" data-sides="front" aria-checked="false">{{ __('Front only') }}</button>
                <button type="button" role="radio" data-sides="back" aria-checked="false">{{ __('Back only') }}</button>
            </div>
        </div>
        <label class="idp-switch"><input type="checkbox" id="idpCut" checked><span></span>{{ __('Cut lines') }}</label>
    </div>
    <div class="idb-hint">
        <p data-hint="both">{{ __('Each row holds one member: front and back side by side. Cut along the dashed lines, then fold or laminate them together.') }}</p>
        <p data-hint="front" hidden>{{ __('8 fronts per sheet. For two-sided cards: print the fronts, put the same pages back in the printer, then print again with Back only.') }}</p>
        <p data-hint="back" hidden>{{ __('Backs are placed mirror-wise, so each one lands right behind its own front when printed on the other side of the same page.') }}</p>
        <p class="idp-note">{!! __('Cards print at real ID-card size (85.6 × 54 mm). In the print window choose :a4, scale :scale and turn on :bg.', ['a4' => '<span class="idp-k">A4</span>', 'scale' => '<span class="idp-k">100%</span>', 'bg' => '<span class="idp-k">' . e(__('Background graphics')) . '</span>']) !!}</p>
    </div>
    <section class="idp-stage idb-stage" aria-label="{{ __('A4 preview') }}">
        <div class="idp-fit" id="idpFit">
            {{-- the sheets live in a shadow root, so page styles can't change the cards --}}
            <div id="idpSheetHost"></div>
        </div>
    </section>
</div>
@endif

{{-- card styles, put straight into the shadow root: an inline <style> applies at once, so the
     cards keep their look when the sheet is moved for printing (a <link> would reload first) --}}
<template id="idp-css"><style>{!! file_get_contents(public_path('css/lb-idcard-cards.css')) !!}</style></template>

{{-- ===== card designs (cloned into the sheet by the script below) ===== --}}
<template id="idp-qrs">@foreach($cards as $i => $c)<i data-qr="{{ $i }}">{!! $c['qr'] !!}</i>@endforeach</template>

@foreach(['classic'] as $d)
<template id="idp-tpl-{{ $d }}">
    @foreach($cards as $i => $c)
    <div class="ic-pair">
    @if($d === 'classic')
        <article class="ic ic-classic is-land is-front">
            <i class="ic-guil" aria-hidden="true"></i>
            <header class="ic-band">
                {!! $brand($c) !!}
                <span class="ic-brand-t"><b>{{ $c['library'] }}</b><small>Student identity card</small></span>
                <span class="ic-pill">MEMBER</span>
            </header>
            <i class="ic-gold" aria-hidden="true"></i>
            <div class="ic-body">
                <span class="ic-photo-wrap">{!! $photo($c, 'ic-photo') !!}</span>
                <div class="ic-main">
                    <h4 class="ic-name">{{ $c['name'] }}</h4>
                    <span class="ic-uid"><i>UID</i>{{ $c['uid'] }}</span>
                    <dl class="ic-facts">
                        <div><dt>Seat</dt><dd>{{ $c['seat'] }}</dd></div>
                        <div><dt>Valid till</dt><dd>{{ $c['valid_till'] ?? '—' }}</dd></div>
                        <div class="is-wide"><dt>Shift</dt><dd>{{ $c['shift_time'] ?? $c['shift'] ?? '—' }}</dd></div>
                    </dl>
                </div>
                {!! $qr($i) !!}
            </div>
            <footer class="ic-foot"><span>{{ $c['mobile'] ?? '' }}</span><span>{{ $c['valid_from'] ?? '' }} – {{ $c['valid_till'] ?? '' }}</span></footer>
        </article>
        <article class="ic ic-classic is-land is-back">
            <i class="ic-guil" aria-hidden="true"></i>
            <header class="ic-band is-thin">
                {!! $brand($c) !!}
                <span class="ic-brand-t"><b>{{ $c['library'] }}</b></span>
                <span class="ic-pill is-ghost">{{ $c['uid'] }}</span>
            </header>
            <i class="ic-gold" aria-hidden="true"></i>
            <span class="ic-wm" aria-hidden="true">{{ $c['library_initials'] }}</span>
            <div class="ic-back">
                <p class="ic-k">If found, please return to</p>
                <p class="ic-addr">{{ $c['address'] ?? $c['library'] }}</p>
                <p class="ic-contact">@if($c['phone'])<span><svg class="ic-gi" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>{{ $c['phone'] }}</span>@endif @if($c['email'])<span><svg class="ic-gi" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>{{ $c['email'] }}</span>@endif</p>
                <ul class="ic-rules">
                    <li>Carry this card in the library at all times.</li>
                    <li>Card is personal and not transferable.</li>
                    <li>Scan the QR on the front to mark attendance.</li>
                </ul>
                <div class="ic-sign"><span><i>Issued</i>{{ $c['issued'] }}</span><span class="ic-sign-line">Authorised signatory</span></div>
            </div>
        </article>
    @elseif($d === 'modern')
        <article class="ic ic-modern is-port is-front">
            <header class="ic-top">
                {!! $brand($c) !!}
                <b class="ic-lib">{{ $c['library'] }}</b>
            </header>
            {!! $photo($c, 'ic-photo') !!}
            <h4 class="ic-name">{{ $c['name'] }}</h4>
            <span class="ic-uid">UID {{ $c['uid'] }}</span>
            <dl class="ic-grid">
                <div><dt>Seat</dt><dd>{{ $c['seat'] }}</dd></div>
                <div><dt>Valid till</dt><dd>{{ $c['valid_till'] ?? '—' }}</dd></div>
                <div class="is-wide"><dt>Shift</dt><dd>{{ $c['shift_time'] ?? $c['shift'] ?? '—' }}</dd></div>
            </dl>
            {!! $qr($i) !!}
            <footer class="ic-foot"><span><b>STUDENT ID</b><i class="ic-dot"></i>{{ $c['mobile'] ?? '' }}</span></footer>
        </article>
        <article class="ic ic-modern is-port is-back">
            <header class="ic-top is-thin">{!! $brand($c) !!}<b class="ic-lib">{{ $c['library'] }}</b></header>
            <div class="ic-back">
                <p class="ic-k">If found, please return to</p>
                <p class="ic-addr">{{ $c['address'] ?? $c['library'] }}</p>
                @if($c['phone'])<p class="ic-contact"><span>☎ {{ $c['phone'] }}</span></p>@endif
                @if($c['email'])<p class="ic-contact"><span>✉ {{ $c['email'] }}</span></p>@endif
                <ul class="ic-rules">
                    <li>Carry this card in the library.</li>
                    <li>Personal, not transferable.</li>
                    <li>Scan the QR to mark attendance.</li>
                </ul>
                <div class="ic-sign"><span class="ic-sign-line">Authorised signatory</span><span>Issued {{ $c['issued'] }}</span></div>
            </div>
            <footer class="ic-foot">Valid {{ $c['valid_from'] ?? '' }} – {{ $c['valid_till'] ?? '' }}</footer>
        </article>
    @else
        <article class="ic ic-minimal is-land is-front">
            <span class="ic-stripe"><i>MEMBER</i></span>
            <div class="ic-in">
                <div class="ic-head">{!! $brand($c) !!}<b class="ic-lib">{{ $c['library'] }}</b></div>
                {!! $qr($i) !!}
                <div class="ic-who">
                    {!! $photo($c, 'ic-photo') !!}
                    <div>
                        <h4 class="ic-name">{{ $c['name'] }}</h4>
                        <span class="ic-uid">{{ $c['uid'] }}</span>
                        <span class="ic-tag">Student ID card</span>
                    </div>
                </div>
                <dl class="ic-line">
                    <div><dt>Seat</dt><dd>{{ $c['seat'] }}</dd></div>
                    <div><dt>Shift</dt><dd>{{ $c['shift_time'] ?? $c['shift'] ?? '—' }}</dd></div>
                    <div><dt>Valid till</dt><dd>{{ $c['valid_till'] ?? '—' }}</dd></div>
                </dl>
            </div>
        </article>
        <article class="ic ic-minimal is-land is-back">
            <span class="ic-stripe"><i>{{ $c['library_initials'] }}</i></span>
            <div class="ic-in ic-back">
                <b class="ic-lib">{{ $c['library'] }}</b>
                <p class="ic-addr">{{ $c['address'] ?? '' }}</p>
                <p class="ic-contact">@if($c['phone'])<span>☎ {{ $c['phone'] }}</span>@endif @if($c['email'])<span>✉ {{ $c['email'] }}</span>@endif</p>
                <ul class="ic-rules">
                    <li>Carry this card in the library at all times.</li>
                    <li>Personal and not transferable. If found, please return.</li>
                </ul>
                <div class="ic-sign"><span>Issued {{ $c['issued'] }}</span><span class="ic-sign-line">Authorised signatory</span></div>
            </div>
        </article>
    @endif
    </div>
    @endforeach
</template>
@endforeach

@if(!$bulk)
<script>
(function () {
    var T = window.lpT || function (s) { return s; };
    var host = document.getElementById('idvHost');
    var shadow = host.attachShadow({ mode: 'open' });
    shadow.appendChild(document.getElementById('idp-css').content.cloneNode(true));
    var CARD_W = 85.6 * 96 / 25.4;   // px at zoom 1
    var st = document.createElement('style');
    st.textContent =
        '.idv-sheet{--ic:#0f766e;--ic-d:color-mix(in srgb,var(--ic) 72%,#000);--ic-l:color-mix(in srgb,var(--ic) 12%,#fff);display:flex;justify-content:center;font-family:var(--lp-font,"Geist",system-ui,sans-serif);color:#0f172a;-webkit-print-color-adjust:exact;print-color-adjust:exact}' +
        '.idv-3d{perspective:1600px;zoom:var(--z,1.6)}' +
        '.idv-flip{position:relative;width:85.6mm;height:54mm;transform-style:preserve-3d;transition:transform .75s cubic-bezier(.3,.7,.2,1);cursor:pointer}' +
        '.idv-flip.is-back{transform:rotateY(180deg)}' +
        '.idv-face{position:absolute;inset:0;backface-visibility:hidden;-webkit-backface-visibility:hidden}' +
        '.idv-face.is-b{transform:rotateY(180deg)}' +
        '.idv-face .ic{box-shadow:none}' +
        /* export copies: flat, off screen */
        '.idv-out{position:fixed;left:-10000px;top:0;display:flex;gap:10px}';
    shadow.appendChild(st);
    // one fixed, premium colour here (charcoal with gold); the bulk print page keeps its own colour choice
    var colour = '#1c1c1e';
    var qrs = {};
    Array.prototype.forEach.call(document.getElementById('idp-qrs').content.children, function (i) { qrs[i.dataset.qr] = i.innerHTML; });
    var pair = document.getElementById('idp-tpl-classic').content.querySelector('.ic-pair');
    function card(side) {
        var c = pair.querySelector('.ic.' + side).cloneNode(true);
        c.querySelectorAll('.ic-qr[data-qr]').forEach(function (q) { q.innerHTML = qrs[q.dataset.qr] || ''; });
        return c;
    }
    var sheet = document.createElement('div');
    sheet.className = 'idv-sheet';
    sheet.style.setProperty('--ic', colour);
    sheet.innerHTML = '<div class="idv-3d"><div class="idv-flip" role="img" aria-label="' + T('ID Card') + '"><div class="idv-face is-f"></div><div class="idv-face is-b"></div></div></div><div class="idv-out"></div>';
    var flip = sheet.querySelector('.idv-flip');
    sheet.querySelector('.is-f').appendChild(card('is-front'));
    sheet.querySelector('.is-b').appendChild(card('is-back'));
    var out = { front: card('is-front'), back: card('is-back') };
    sheet.querySelector('.idv-out').appendChild(out.front);
    sheet.querySelector('.idv-out').appendChild(out.back);
    shadow.appendChild(sheet);

    // one card, as large as the stage allows
    function fit() { var w = host.clientWidth; sheet.style.setProperty('--z', Math.max(.6, Math.min(1.75, (w - 8) / CARD_W)).toFixed(3)); }
    fit(); if (window.ResizeObserver) new ResizeObserver(fit).observe(host); else window.addEventListener('resize', fit);

    // flip: the button, the Front / Back switch, or a tap on the card
    var segs = document.querySelectorAll('.idv-seg [data-side]');
    function side(back) {
        flip.classList.toggle('is-back', back);
        segs.forEach(function (b) { var on = (b.dataset.side === 'back') === back; b.classList.toggle('is-on', on); b.setAttribute('aria-checked', on ? 'true' : 'false'); });
    }
    flip.addEventListener('click', function () { side(!flip.classList.contains('is-back')); });
    document.getElementById('idvFlip').addEventListener('click', function () { side(!flip.classList.contains('is-back')); });
    segs.forEach(function (b) { b.addEventListener('click', function () { side(b.dataset.side === 'back'); }); });

    /* ---- one download: JPG (front above back) or PDF (A4, front + back in one row) ---- */
    var btn = document.getElementById('idvDlBtn'), menu = document.getElementById('idvMenu'), err = document.getElementById('idvErr');
    var fileBase = 'ID-card-' + (@json($cards[0]['name']) || 'member').replace(/[^\w\-]+/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
    function open(on) { menu.hidden = !on; btn.setAttribute('aria-expanded', on ? 'true' : 'false'); }
    btn.addEventListener('click', function (e) { e.stopPropagation(); open(menu.hidden); });
    document.addEventListener('click', function (e) { if (!document.getElementById('idvDl').contains(e.target)) open(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') open(false); });
    var libs = null;
    function load(src) { return new Promise(function (ok, no) { var s = document.createElement('script'); s.src = src; s.onload = ok; s.onerror = no; document.head.appendChild(s); }); }
    function needLibs() {
        return libs || (libs = Promise.all([
            window.htmlToImage ? 0 : load('https://cdn.jsdelivr.net/npm/html-to-image@1.11.11/dist/html-to-image.js'),
            (window.jspdf && window.jspdf.jsPDF) ? 0 : load('https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js')
        ]).catch(function (e) { libs = null; throw e; }));
    }
    function shot(node) { return window.htmlToImage.toJpeg(node, { quality: 0.95, pixelRatio: 5, backgroundColor: '#ffffff', cacheBust: true }); }
    function save(url, name) { var a = document.createElement('a'); a.href = url; a.download = name; document.body.appendChild(a); a.click(); a.remove(); }
    function img(src) { return new Promise(function (ok, no) { var i = new Image(); i.onload = function () { ok(i); }; i.onerror = no; i.src = src; }); }
    function a4(urls) {
        // real card size (85.6 x 54 mm); front | back in one row, dashed cut lines
        var W = 85.6, H = 54, gapX = 8, gapY = 10, rows = 1;
        var x0 = (210 - (W * 2 + gapX)) / 2, y0 = 30;   // one card per member, at the top of the sheet
        var pdf = new window.jspdf.jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
        pdf.setFontSize(8); pdf.setTextColor(120);
        pdf.text(@json($cards[0]['name']) + '  ·  UID ' + @json($cards[0]['uid']) + '  ·  cut along the dashed lines, fold or laminate front + back', 105, y0 - 8, { align: 'center' });
        pdf.setDrawColor(170); pdf.setLineWidth(0.2);
        if (pdf.setLineDashPattern) pdf.setLineDashPattern([1.2, 1.2], 0);
        for (var r = 0; r < rows; r++) {
            var y = y0 + r * (H + gapY);
            [0, 1].forEach(function (k) {
                var x = x0 + k * (W + gapX);
                pdf.addImage(urls[k], 'JPEG', x, y, W, H);
                pdf.roundedRect(x - 1, y - 1, W + 2, H + 2, 3.5, 3.5, 'S');
            });
        }
        pdf.save(fileBase + '-A4.pdf');
    }
    menu.addEventListener('click', function (e) {
        var b = e.target.closest('[data-dl]'); if (!b || btn.classList.contains('is-busy')) return;
        var kind = b.getAttribute('data-dl');
        open(false); err.hidden = true;
        btn.classList.add('is-busy'); btn.disabled = true;
        needLibs().then(function () { return Promise.all([shot(out.front), shot(out.back)]); })
            .then(function (urls) {
                if (kind === 'pdf') { a4(urls); return; }
                return Promise.all(urls.map(img)).then(function (im) {
                    var pad = Math.round(im[0].width * 0.06), gap = pad;
                    var c = document.createElement('canvas');
                    c.width = im[0].width + pad * 2; c.height = im[0].height + im[1].height + pad * 2 + gap;
                    var x = c.getContext('2d'); x.fillStyle = '#ffffff'; x.fillRect(0, 0, c.width, c.height);
                    x.drawImage(im[0], pad, pad); x.drawImage(im[1], pad, pad + im[0].height + gap);
                    save(c.toDataURL('image/jpeg', 0.95), fileBase + '.jpg');
                });
            })
            .catch(function () { err.hidden = false; })
            .then(function () { btn.classList.remove('is-busy'); btn.disabled = false; });
    });
})();
</script>
@else
<script>
(function () {
    var KEY = 'lb-idcard-bulk';
    var state = { sides: 'both', cut: true };
    try { Object.assign(state, JSON.parse(localStorage.getItem(KEY) || '{}')); } catch (e) {}
    if (!@json($backDefault ?? true)) state.sides = 'front';   // "single side" chosen on the members list
    if (['both', 'front', 'back'].indexOf(state.sides) < 0) state.sides = 'both';
    var COLOUR = '#1c1c1e';   // same charcoal + gold card as the single ID card page
    var host = document.getElementById('idpSheetHost'), fit = document.getElementById('idpFit'), root = document.getElementById('idp');
    var shadow = host.attachShadow({ mode: 'open' });
    shadow.appendChild(document.getElementById('idp-css').content.cloneNode(true));
    var pages = document.createElement('div');
    pages.className = 'idp-pages';
    shadow.appendChild(pages);

    var qrs = {};
    Array.prototype.forEach.call(document.getElementById('idp-qrs').content.children, function (i) { qrs[i.dataset.qr] = i.innerHTML; });
    var pairs = Array.prototype.slice.call(document.getElementById('idp-tpl-classic').content.children);
    function face(p, side) { return p.querySelector('.ic.' + side).cloneNode(true); }
    function blank() { var b = document.createElement('div'); b.className = 'ic is-land idb-blank'; return b; }

    function render() {
        var both = state.sides === 'both', n = both ? 4 : 8;
        pages.innerHTML = '';
        for (var i = 0; i < pairs.length; i += n) {
            var chunk = pairs.slice(i, i + n), sheet = document.createElement('div');
            sheet.className = 'idp-sheet is-classic' + (both ? '' : ' is-grid') + (state.cut ? ' has-cut' : '');
            sheet.style.setProperty('--ic', COLOUR);
            if (both) chunk.forEach(function (p) { sheet.appendChild(p.cloneNode(true)); });
            else if (state.sides === 'front') chunk.forEach(function (p) { sheet.appendChild(face(p, 'is-front')); });
            else {
                // two cards a row: swap left and right so each back sits behind its own front (long-edge flip)
                for (var j = 0; j < chunk.length; j += 2) {
                    sheet.appendChild(chunk[j + 1] ? face(chunk[j + 1], 'is-back') : blank());
                    sheet.appendChild(face(chunk[j], 'is-back'));
                }
            }
            pages.appendChild(sheet);
        }
        pages.querySelectorAll('.ic-qr[data-qr]').forEach(function (q) { q.innerHTML = qrs[q.dataset.qr] || ''; });
        document.getElementById('idpSheets').textContent = pages.children.length;
        root.querySelectorAll('[data-sides]').forEach(function (b) {
            var on = b.dataset.sides === state.sides;
            b.classList.toggle('is-on', on); b.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        root.querySelectorAll('[data-hint]').forEach(function (h) { h.hidden = h.dataset.hint !== state.sides; });
        document.getElementById('idpCut').checked = !!state.cut;
        scale();
        try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {}
    }
    // the sheets are real A4 (210 mm); shrink them to fit the screen, centred
    function scale() {
        if (!pages.offsetWidth) return;
        var w = fit.parentElement.clientWidth, s = Math.min(1, w / pages.offsetWidth);
        fit.style.setProperty('--s', s);
        fit.style.width = (pages.offsetWidth * s) + 'px';
        fit.style.height = (pages.offsetHeight * s) + 'px';
    }
    root.querySelectorAll('[data-sides]').forEach(function (b) { b.addEventListener('click', function () { state.sides = b.dataset.sides; render(); }); });
    document.getElementById('idpCut').addEventListener('change', function () { state.cut = this.checked; render(); });
    document.getElementById('idpPrint').addEventListener('click', function () { window.print(); });
    if (window.ResizeObserver) new ResizeObserver(scale).observe(fit.parentElement); else window.addEventListener('resize', scale);

    // Print only the sheets: move them straight under <body> (everything else is hidden by
    // lb-idcard.css), then put them back. Works for the button and for Ctrl/Cmd + P.
    var home = host.parentNode;
    window.addEventListener('beforeprint', function () {
        document.body.appendChild(host);
        document.body.classList.add('idp-printing');
    });
    window.addEventListener('afterprint', function () {
        home.appendChild(host);
        document.body.classList.remove('idp-printing');
        scale();
    });
    render();
})();
</script>
@endif
@endsection
