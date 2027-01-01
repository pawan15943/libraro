/* Libraro Admin UI — shell behaviour + small UI helpers (admin panel only).
   No page logic lives here: sidebar/drawer, reveal, count-up,
   button ripple and the top loading bar. Vanilla JS, no dependencies. */
(function () {
    'use strict';

    var doc = document, body = doc.body, html = doc.documentElement;
    var mqDesktop = window.matchMedia('(min-width: 992px)');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var side = doc.getElementById('axSide');
    var backdrop = doc.getElementById('sidebarBackdrop');
    var KEY = 'ax.side.collapsed';

    /* ---------- sidebar: desktop collapse / mobile drawer ---------- */
    function openDrawer() {
        if (!side) return;
        side.classList.add('is-open');
        backdrop && backdrop.classList.add('active');
        body.style.overflow = 'hidden';
    }
    function closeDrawer() {
        if (!side) return;
        side.classList.remove('is-open');
        backdrop && backdrop.classList.remove('active');
        body.style.overflow = '';
    }
    function setCollapsed(on) {
        closeBnav();
        body.classList.toggle('ax-side-collapsed', on);
        try { localStorage.setItem(KEY, on ? '1' : '0'); } catch (e) {}
    }
    function toggleSidebar() {
        if (mqDesktop.matches) setCollapsed(!body.classList.contains('ax-side-collapsed'));
        else side && side.classList.contains('is-open') ? closeDrawer() : openDrawer();
    }

    doc.addEventListener('click', function (e) {
        var t = e.target;
        if (t.closest('#sidebar, [data-ax-toggle="sidebar"]')) { e.preventDefault(); toggleSidebar(); return; }
        if (t.closest('#sidebar_mob') || t === backdrop) { e.preventDefault(); closeDrawer(); return; }
    });
    mqDesktop.addEventListener && mqDesktop.addEventListener('change', function () { closeDrawer(); });
    doc.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeDrawer();
    });

    /* ---------- bottom dock (collapsed sidebar): full menu, "More", hide / show ---------- */
    var bnav = doc.getElementById('axBnav'), bnavBtn = null;
    function closeBnav(refocus) {
        if (!bnavBtn) return;
        var pop = doc.getElementById(bnavBtn.getAttribute('aria-controls'));
        pop.classList.add('is-closing'); // short fade, then hidden
        clearTimeout(pop.__axT);
        pop.__axT = setTimeout(function () { pop.hidden = true; pop.classList.remove('is-closing'); }, 140);
        bnavBtn.setAttribute('aria-expanded', 'false');
        if (refocus) bnavBtn.focus();
        bnavBtn = null;
    }
    if (bnav) {
        doc.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-ax-bnav]');
            var grpBtn = e.target.closest('.ax-bnav__grp > .ax-bnav__g');
            if (grpBtn) { // full menu: one group open at a time
                var grp = grpBtn.parentNode, open = !grp.classList.contains('is-open');
                [].forEach.call(grp.parentNode.querySelectorAll('.ax-bnav__grp'), function (g) {
                    g.classList.toggle('is-open', g === grp && open);
                    g.firstElementChild.setAttribute('aria-expanded', g === grp && open ? 'true' : 'false');
                });
                if (open) grp.scrollIntoView({ block: 'nearest' });
                return;
            }
            if (e.target.closest('[data-ax-bnav-close]')) { closeBnav(true); return; }
            if (e.target.closest('[data-ax-dock-toggle]')) {
                closeBnav();
                var off = html.classList.toggle('ax-dock-off');
                try { localStorage.setItem('ax.dock.off', off ? '1' : '0'); } catch (err) {}
                var next = doc.querySelector(off ? '.ax-bnav-show' : '#axBnav [data-ax-dock-toggle]');
                if (next && e.detail === 0) setTimeout(function () { next.focus({ preventScroll: true }); }, 60); // keyboard users stay on it
                return;
            }
            if (!btn) { if (bnavBtn && !e.target.closest('.ax-bnav__pop')) closeBnav(); return; }
            var same = btn === bnavBtn;
            closeBnav();
            if (same) return;
            bnavBtn = btn;
            var pop = doc.getElementById(btn.getAttribute('aria-controls'));
            clearTimeout(pop.__axT);
            pop.classList.remove('is-closing');
            pop.hidden = false;
            btn.setAttribute('aria-expanded', 'true');
            if (e.detail === 0) { var first = pop.querySelector('a, .ax-bnav__g'); if (first) first.focus(); } // opened with the keyboard
        });
        doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeBnav(true); });
        bnav.addEventListener('focusout', function (e) { if (bnavBtn && e.relatedTarget && !bnav.contains(e.relatedTarget)) closeBnav(); });
    }

    /* ---------- theme: light / dark (navy) / black. Saved in this browser, set before the first paint by layouts/admin.
       Black = data-theme="dark" + data-shade="black", so every dark rule holds and only the surfaces change. ---------- */
    var THEME = 'ax.theme', MODES = ['light', 'dark', 'black'];
    function theme() { return html.getAttribute('data-theme') !== 'dark' ? 'light' : (html.getAttribute('data-shade') === 'black' ? 'black' : 'dark'); }
    function setTheme(mode) {
        if (MODES.indexOf(mode) < 0) mode = 'light';
        if (mode === theme()) return;
        html.classList.add('ax-switching');
        if (mode === 'light') { html.removeAttribute('data-theme'); html.removeAttribute('data-bs-theme'); }
        else { html.setAttribute('data-theme', 'dark'); html.setAttribute('data-bs-theme', 'dark'); }
        if (mode === 'black') html.setAttribute('data-shade', 'black'); else html.removeAttribute('data-shade');
        markTheme();
        // let the new colours paint first, then the charts
        requestAnimationFrame(function () {
            setTimeout(function () {
                html.classList.remove('ax-switching');
                doc.dispatchEvent(new CustomEvent('ax:theme', { detail: { dark: mode !== 'light', mode: mode } }));
            }, 0);
        });
    }
    function markTheme() {
        var now = theme();
        [].forEach.call(doc.querySelectorAll('[data-ax-theme]'), function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-ax-theme') === now ? 'true' : 'false'); });
    }
    markTheme();
    doc.addEventListener('click', function (e) {
        var b = e.target.closest('[data-ax-theme]');
        if (!b) return;
        setTheme(b.getAttribute('data-ax-theme'));
        try { localStorage.setItem(THEME, theme()); } catch (err) {}
    });
    // other open admin tabs follow
    window.addEventListener('storage', function (e) { if (e.key === THEME && doc.querySelector('[data-ax-theme]')) setTheme(e.newValue); });

    // keep the active link in view when the menu is long
    var active = side && side.querySelector('.ax-subnav-link.is-active, .ax-nav-link.is-active');
    if (active && active.scrollIntoView) {
        var nav = side.querySelector('.ax-side__nav');
        if (nav && active.offsetTop > nav.clientHeight - 80) nav.scrollTop = active.offsetTop - nav.clientHeight / 2;
    }

    /* ---------- row menus (Bootstrap + Popper): fade out where they stood; Popper wipes the position on hide ---------- */
    function rowMenu(e) {
        var m = e.target.closest('.ax-top') ? null : e.target.parentNode.querySelector('.ax-menu');
        return m;
    }
    function endClose(m) { clearTimeout(m.__axT); if (m.classList.contains('is-closing')) { m.classList.remove('is-closing'); m.style.cssText = ''; } }
    doc.addEventListener('show.bs.dropdown', function (e) { var m = rowMenu(e); if (m) endClose(m); });
    doc.addEventListener('hide.bs.dropdown', function (e) { var m = rowMenu(e); if (m) m.__axPos = m.style.cssText; });
    doc.addEventListener('hidden.bs.dropdown', function (e) {
        var m = rowMenu(e);
        if (!m || reduceMotion) return;
        m.style.cssText = m.__axPos || '';
        m.classList.add('is-closing');
        m.__axT = setTimeout(function () { endClose(m); }, 140);
    });

    /* ---------- staggered reveal (blocks on screen are started earlier, by layouts/admin) ---------- */
    var reveals = [].slice.call(doc.querySelectorAll('[data-ax-reveal]'));
    reveals.forEach(function (el) {
        [].forEach.call(el.children, function (c, i) { c.style.setProperty('--i', i); });
    });
    if (!reduceMotion && 'IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); runCounts(en.target); }
            });
        }, { rootMargin: '0px 0px -40px 0px' });
        reveals.forEach(function (el) { io.observe(el); });
    } else {
        reveals.forEach(function (el) { el.classList.add('is-in'); });
    }

    /* ---------- count-up: <span data-ax-count="12345.5" data-decimals="2" data-prefix="₹"> ---------- */
    var fmtCache = {};
    function fmt(n, d) {
        var k = d;
        if (!fmtCache[k]) fmtCache[k] = new Intl.NumberFormat('en-IN', { minimumFractionDigits: d, maximumFractionDigits: d });
        return fmtCache[k].format(n);
    }
    function countUp(el) {
        if (el.__axDone) return; el.__axDone = true;
        var to = parseFloat(el.getAttribute('data-ax-count')) || 0;
        var d = parseInt(el.getAttribute('data-decimals') || '0', 10);
        var pre = el.getAttribute('data-prefix') || '', suf = el.getAttribute('data-suffix') || '';
        if (reduceMotion || to === 0) { el.textContent = pre + fmt(to, d) + suf; return; }
        var start = null, dur = 900;
        function step(ts) {
            if (!start) start = ts;
            var p = Math.min((ts - start) / dur, 1), e = 1 - Math.pow(1 - p, 3);
            el.textContent = pre + fmt(to * e, d) + suf;
            if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }
    function runCounts(scope) { [].forEach.call((scope || doc).querySelectorAll('[data-ax-count]'), countUp); }
    // counters outside any reveal block run at once
    [].forEach.call(doc.querySelectorAll('[data-ax-count]'), function (el) { if (!el.closest('[data-ax-reveal]')) countUp(el); });
    if (reduceMotion || !('IntersectionObserver' in window)) runCounts();

    /* ---------- button ripple ---------- */
    if (!reduceMotion) {
        doc.addEventListener('pointerdown', function (e) {
            var b = e.target.closest('.ax-btn, .ax-dock__item');
            if (!b || b.classList.contains('ax-btn--link')) return;
            var r = b.getBoundingClientRect(), s = Math.max(r.width, r.height);
            var dot = doc.createElement('span');
            dot.className = 'ax-ripple';
            dot.style.cssText = 'width:' + s + 'px;height:' + s + 'px;left:' + (e.clientX - r.left - s / 2) + 'px;top:' + (e.clientY - r.top - s / 2) + 'px';
            b.appendChild(dot);
            setTimeout(function () { dot.remove(); }, 560);
        });
    }

    /* ---------- top loading bar on page navigation ---------- */
    var bar = doc.createElement('div');
    bar.className = 'ax-loadbar';
    body.appendChild(bar);
    var barTimer;
    function barOn() {
        bar.classList.add('is-on');
        clearTimeout(barTimer);
        barTimer = setTimeout(barOff, 8000); // downloads never unload the page
    }
    function barOff() { bar.classList.remove('is-on'); }
    doc.addEventListener('click', function (e) {
        var a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var href = a.getAttribute('href') || '';
        if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-bs-toggle') || href.charAt(0) === '#' || /^(javascript:|mailto:|tel:)/i.test(href)) return;
        if (a.origin && a.origin !== location.origin) return;
        // let page scripts decide first (they may preventDefault)
        setTimeout(function () { if (!e.defaultPrevented) barOn(); }, 0);
    });
    window.addEventListener('pageshow', barOff);
})();

/* ---------- Phase 2 helpers: toast, confirm, drawer, client table, file input ---------- */
(function () {
    'use strict';
    var doc = document;
    var sprite = (doc.querySelector('use[href*="admin-icons.svg"]') || { getAttribute: function () { return ''; } }).getAttribute('href').split('#')[0];
    function icon(n) { return '<svg class="ax-i" aria-hidden="true"><use href="' + sprite + '#i-' + n + '"/></svg>'; }
    function esc(s) { var d = doc.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

    /* toast: window.axToast('success'|'error'|'warning'|'info', 'Message') */
    var box;
    window.axToast = function (type, msg) {
        if (!msg) return;
        if (!box) { box = doc.createElement('div'); box.className = 'ax-toasts'; box.setAttribute('aria-live', 'polite'); doc.body.appendChild(box); }
        var ic = { success: 'circle-check', error: 'circle-x', warning: 'triangle-alert', info: 'info' }[type] || 'info';
        var t = doc.createElement('div');
        t.className = 'ax-toast ax-toast--' + (ic === 'info' && type !== 'info' ? 'info' : type);
        t.setAttribute('role', type === 'error' ? 'alert' : 'status');
        t.innerHTML = '<span class="ax-toast__icon">' + icon(ic) + '</span><div class="ax-toast__msg">' + esc(msg) + '</div><button type="button" class="ax-toast__x" aria-label="Dismiss">' + icon('x') + '</button>';
        box.appendChild(t);
        var close = function () { t.classList.add('is-out'); setTimeout(function () { t.remove(); }, 260); };
        t.querySelector('.ax-toast__x').addEventListener('click', close);
        setTimeout(close, 4500);
    };
    [].forEach.call(doc.querySelectorAll('[data-ax-flash]'), function (el) { window.axToast(el.getAttribute('data-ax-flash'), el.textContent.trim()); });

    /* Form submits. main-scripts.js (shared with the owner panel) cancels a submit when the button is already
       disabled, so a page that disables its own button, or a confirm popup, could never send its form.
       "noLoader" makes it skip the admin's forms; the double-click guard and the loader are done here instead. */
    function submitBtn(f) { return f.querySelector('button[type="submit"]') || f.querySelector('.button'); }
    doc.addEventListener('submit', function (e) {
        var b = e.target.querySelector && submitBtn(e.target);
        if (b) b.classList.add('noLoader');
    }, true);
    window.addEventListener('submit', function (e) { // last in line: nobody cancelled it, the form is being sent
        var f = e.target, b = f.querySelector && submitBtn(f);
        if (e.defaultPrevented) return;
        if (f.__axSent) { e.preventDefault(); return; }
        if (!b || f.target === '_blank') return;
        f.__axSent = true;
        setTimeout(function () { b.disabled = true; b.classList.add('is-loading'); }, 0);
    });
    function resetSent(f) {
        if (!f || !f.__axSent) return;
        f.__axSent = false;
        var b = submitBtn(f); if (b) { b.disabled = false; b.classList.remove('is-loading'); }
    }
    doc.addEventListener('input', function (e) { resetSent(e.target.form); });  // e.g. a download form used again
    doc.addEventListener('change', function (e) { resetSent(e.target.form); });
    window.addEventListener('pageshow', function (e) { if (e.persisted) [].forEach.call(doc.forms, resetSent); }); // back button

    /* confirm before submit: <form data-ax-confirm="Delete this state?" data-ax-confirm-text="Yes, delete"> */
    doc.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f.hasAttribute || !f.hasAttribute('data-ax-confirm') || f.__axOk) return;
        e.preventDefault();
        var msg = f.getAttribute('data-ax-confirm'), ok = f.getAttribute('data-ax-confirm-text') || 'Yes, delete';
        var go = function () { f.__axOk = true; (f.requestSubmit ? f.requestSubmit() : f.submit()); };
        if (window.Swal) {
            Swal.fire({ title: f.getAttribute('data-ax-confirm-title') || 'Are you sure?', text: msg, icon: 'warning', showCancelButton: true,
                confirmButtonText: ok, cancelButtonText: 'Cancel', reverseButtons: true, focusCancel: true })
                .then(function (r) { if (r.isConfirmed) go(); });
        } else if (window.confirm(msg)) { go(); }
    }, true);

    /* drawer: open with [data-ax-drawer="#id"]; edit buttons pass data-ax-fill='{"field":"value"}', data-ax-action, data-ax-method, data-ax-title */
    var backdrop;
    function openDrawer(d, trigger) {
        if (!backdrop) { backdrop = doc.createElement('div'); backdrop.className = 'ax-drawer-backdrop'; doc.body.appendChild(backdrop); backdrop.addEventListener('click', closeAll); }
        var form = d.querySelector('form');
        // data-ax-static: a fixed edit form (values rendered by the server) — just open it, never reset/re-mode it
        if (form && trigger && !form.hasAttribute('data-ax-static')) {
            if (!form.__axDefault) form.__axDefault = { action: form.getAttribute('action'), title: (d.querySelector('[data-ax-drawer-title]') || {}).textContent, submit: (form.querySelector('[data-ax-submit-label]') || {}).textContent };
            var fill = trigger.getAttribute('data-ax-fill');
            if (!form.hasAttribute('data-ax-keep')) form.reset();
            [].forEach.call(form.querySelectorAll('.is-invalid'), function (x) { x.classList.remove('is-invalid'); });
            [].forEach.call(form.querySelectorAll('.ax-help--error'), function (x) { x.remove(); });
            var m = form.querySelector('input[name="_method"]');
            if (fill) {
                var data = JSON.parse(fill);
                Object.keys(data).forEach(function (k) { var el = form.elements[k]; if (el) { if (el.type === 'checkbox') el.checked = !!+data[k]; else el.value = data[k] == null ? '' : data[k]; } });
                form.setAttribute('action', trigger.getAttribute('data-ax-action') || form.__axDefault.action);
                if (m) m.value = trigger.getAttribute('data-ax-method') || 'PUT';
            } else {
                // create mode: explicit defaults win over whatever the page opened with (e.g. an edit URL)
                form.setAttribute('action', form.getAttribute('data-ax-create') || form.__axDefault.action);
                if (m) m.value = 'POST';
                [].forEach.call(form.querySelectorAll('[data-ax-clear]'), function (x) { x.value = x.getAttribute('data-ax-clear'); });
                [].forEach.call(form.querySelectorAll('input[type=text],input[type=url],input[type=search],textarea'), function (x) { if (!fill) x.value = ''; });
            }
            var tt = d.querySelector('[data-ax-drawer-title]'); if (tt) tt.textContent = trigger.getAttribute('data-ax-title') || (fill ? form.__axDefault.title : (tt.getAttribute('data-create') || form.__axDefault.title));
            var sb = form.querySelector('[data-ax-submit-label]'); if (sb) sb.textContent = fill ? 'Save changes' : (sb.getAttribute('data-create') || form.__axDefault.submit);
            var mode = form.querySelector('input[name="_ax_mode"]'); if (mode) mode.value = fill ? 'edit' : 'create';
            if (form.elements._ax_url) form.elements._ax_url.value = form.getAttribute('action');
        }
        d.classList.add('is-open'); backdrop.classList.add('is-open'); doc.body.style.overflow = 'hidden';
        setTimeout(function () { var f = d.querySelector('input:not([type=hidden]),select,textarea'); f && f.focus(); }, 260);
    }
    function closeAll() {
        [].forEach.call(doc.querySelectorAll('.ax-drawer.is-open'), function (d) { d.classList.remove('is-open'); });
        backdrop && backdrop.classList.remove('is-open'); doc.body.style.overflow = '';
    }
    window.axDrawer = { open: function (sel) { var d = doc.querySelector(sel); d && openDrawer(d, null); }, close: closeAll };
    doc.addEventListener('click', function (e) {
        var o = e.target.closest('[data-ax-drawer]');
        if (o) { e.preventDefault(); var d = doc.querySelector(o.getAttribute('data-ax-drawer')); d && openDrawer(d, o); return; }
        if (e.target.closest('[data-ax-drawer-close]')) { e.preventDefault(); closeAll(); }
    });
    doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });
    // re-open a drawer after a failed submit (server sets data-ax-reopen on it)
    var re = doc.querySelector('.ax-drawer[data-ax-reopen]');
    if (re) { openDrawer(re, null); }

    /* client list: <table data-ax-table data-per-page="15"> or a card grid <div data-ax-cards data-per-page="12"> (x-admin.card-list), search <input data-ax-search="#tbl">, filter <select data-ax-filter="#tbl" data-col="status"> */
    [].forEach.call(doc.querySelectorAll('table[data-ax-table],[data-ax-cards]'), function (tbl) {
        var cards = tbl.hasAttribute('data-ax-cards');
        var tbody = cards ? tbl : tbl.tBodies[0]; if (!tbody) return;
        var rows = [].slice.call(tbody.children).filter(function (r) { return !r.classList.contains('ax-empty-row'); });
        var per = parseInt(tbl.getAttribute('data-per-page') || '15', 10), page = 1, q = '', filters = {}, view = rows;
        var id = '#' + tbl.id;
        var search = doc.querySelector('[data-ax-search="' + id + '"]');
        var counter = doc.querySelector('[data-ax-count-of="' + id + '"]');
        var pager = doc.querySelector('[data-ax-pager-of="' + id + '"]');
        var noMatch = doc.createElement(cards ? 'div' : 'tr'); noMatch.className = cards ? 'ax-card ax-empty-row' : 'ax-empty-row';
        noMatch.innerHTML = (cards ? '' : '<td colspan="' + (tbl.tHead ? tbl.tHead.rows[0].cells.length : 1) + '">') + '<div class="ax-empty"><span class="ax-empty__icon">' + icon('search') + '</span><p class="ax-empty__title">No matching records</p><p class="ax-empty__text">Try a different search or clear the filters.</p></div>' + (cards ? '' : '</td>');
        // searchable text = every cell except ones marked data-nosearch (row action menus)
        function textOf(n) { return n.nodeType === 3 ? n.nodeValue : n.nodeType !== 1 || n.hasAttribute('data-nosearch') ? '' : [].map.call(n.childNodes, textOf).join(' '); }
        rows.forEach(function (r) { r.__text = (cards ? textOf(r) : [].map.call(r.cells, function (c) { return c.hasAttribute('data-nosearch') ? '' : c.textContent; }).join(' ')).toLowerCase().replace(/\s+/g, ' '); });

        function apply() {
            view = rows.filter(function (r) {
                if (q && r.__text.indexOf(q) === -1) return false;
                for (var k in filters) { if (filters[k] !== '' && (r.getAttribute('data-' + k) || '') !== filters[k]) return false; }
                return true;
            });
            var pages = Math.max(1, Math.ceil(view.length / per)); if (page > pages) page = pages;
            rows.forEach(function (r) { r.classList.add('is-hidden'); });
            view.slice((page - 1) * per, page * per).forEach(function (r) { r.classList.remove('is-hidden'); });
            if (!view.length && rows.length) tbody.appendChild(noMatch); else if (noMatch.parentNode) noMatch.remove();
            if (counter) counter.innerHTML = '<b>' + view.length + '</b> of ' + rows.length;
            if (pager) renderPager(pages);
        }
        function renderPager(pages) {
            if (pages <= 1) { pager.innerHTML = ''; pager.style.display = 'none'; return; }
            pager.style.display = '';
            var from = (page - 1) * per + 1, to = Math.min(page * per, view.length), h = '<span class="ax-count">Showing <b>' + from + '–' + to + '</b> of ' + view.length + '</span><div class="ax-pager__btns">';
            h += '<button type="button" class="ax-pager__btn" data-p="' + (page - 1) + '"' + (page === 1 ? ' disabled' : '') + ' aria-label="Previous page">' + icon('chevron-left') + '</button>';
            var list = [], i;
            for (i = 1; i <= pages; i++) { if (i === 1 || i === pages || Math.abs(i - page) <= 1) list.push(i); else if (list[list.length - 1] !== '…') list.push('…'); }
            list.forEach(function (n) { h += n === '…' ? '<span class="ax-pager__btn is-disabled">…</span>' : '<button type="button" class="ax-pager__btn' + (n === page ? ' is-active' : '') + '" data-p="' + n + '">' + n + '</button>'; });
            h += '<button type="button" class="ax-pager__btn" data-p="' + (page + 1) + '"' + (page === pages ? ' disabled' : '') + ' aria-label="Next page">' + icon('chevron-right') + '</button></div>';
            pager.innerHTML = h;
        }
        if (pager) pager.addEventListener('click', function (e) { var b = e.target.closest('[data-p]'); if (b && !b.disabled) { page = +b.getAttribute('data-p'); apply(); var top = tbl.closest(cards ? '.ax-clist' : '.ax-card'); top && top.scrollIntoView({ block: 'start', behavior: 'smooth' }); } });
        if (search) search.addEventListener('input', function () { q = search.value.trim().toLowerCase(); page = 1; apply(); });
        [].forEach.call(doc.querySelectorAll('[data-ax-filter="' + id + '"]'), function (s) {
            filters[s.getAttribute('data-col')] = s.value;
            s.addEventListener('change', function () { filters[s.getAttribute('data-col')] = s.value; page = 1; apply(); });
        });
        // card grids: <select data-ax-sort="#id"> with values "attribute:text|num|date:asc|desc"
        var sorter = doc.querySelector('[data-ax-sort="' + id + '"]');
        if (sorter) sorter.addEventListener('change', function () {
            var k = sorter.value.split(':'), dir = k[2] === 'desc' ? -1 : 1;
            var val = function (r) { var v = r.getAttribute('data-' + k[0]) || ''; return k[1] === 'num' ? parseFloat(v) || 0 : k[1] === 'date' ? Date.parse(v) || 0 : v.toLowerCase(); };
            rows.sort(function (a, b) { var x = val(a), y = val(b); return x > y ? dir : x < y ? -dir : 0; });
            rows.forEach(function (r) { tbody.appendChild(r); });
            page = 1; apply();
        });
        // sort by clicking a header with data-sort (text|num|date)
        [].forEach.call(tbl.querySelectorAll('th[data-sort]'), function (th) {
            th.setAttribute('tabindex', '0');
            var go = function () {
                var idx = th.cellIndex, type = th.getAttribute('data-sort'), dir = th.classList.contains('is-asc') ? -1 : 1;
                [].forEach.call(tbl.querySelectorAll('th[data-sort]'), function (x) { x.classList.remove('is-asc', 'is-desc'); });
                th.classList.add(dir === 1 ? 'is-asc' : 'is-desc');
                var val = function (r) { var c = r.cells[idx]; var v = c ? (c.getAttribute('data-v') || c.textContent.trim()) : ''; return type === 'num' ? parseFloat(v.replace(/[^\d.-]/g, '')) || 0 : type === 'date' ? Date.parse(v) || 0 : v.toLowerCase(); };
                rows.sort(function (a, b) { var x = val(a), y = val(b); return x > y ? dir : x < y ? -dir : 0; });
                rows.forEach(function (r) { tbody.appendChild(r); });
                page = 1; apply();
            };
            th.addEventListener('click', go);
            th.addEventListener('keydown', function (e) { if (e.key === 'Enter') go(); });
        });
        apply();
    });

    /* file input label: shows chosen file name */
    doc.addEventListener('change', function (e) {
        var inp = e.target; if (!inp.matches || !inp.matches('.ax-file input[type=file]')) return;
        var t = inp.closest('.ax-file').querySelector('.ax-file__text');
        if (t) t.innerHTML = inp.files && inp.files.length ? '<b>' + esc(inp.files[0].name) + '</b> · ' + Math.max(1, Math.round(inp.files[0].size / 1024)) + ' KB' : esc(t.getAttribute('data-empty') || 'Choose a file');
    });
})();
