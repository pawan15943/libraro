/*
 * Calling CRM on phones (up to 767px): the parts that make it feel like an app. Look: public/css/crm-app.css.
 *
 *  - a tap anywhere on a lead card opens the lead; "…" opens a sheet with the other actions
 *  - lists load the next page by themselves while scrolling, and come back to the same place with Back
 *  - Log call / Follow-up / Status / Done are saved without a reload; the card then updates or leaves the list
 *  - filters open as a bottom sheet; sheets close by pulling them down or with the phone's Back button
 *
 * Wider screens and browsers without this file keep the normal links, page numbers and form posts.
 */
(function () {
    'use strict';

    var root = document.documentElement, phone = window.matchMedia('(max-width: 767.98px)');
    function $(s, r) { return (r || document).querySelector(s); }
    function $$(s, r) { return [].slice.call((r || document).querySelectorAll(s)); }
    function modal(el) { return el && window.bootstrap ? bootstrap.Modal.getOrCreateInstance(el) : null; }
    function toast(type, msg) { if (window.axToast) window.axToast(type, msg); }

    // admin-crm.js moves the sheets to the end of <body> on the screens that have them; do the same on the others
    var stray = $$('.crm-sheet').filter(function (s) { return !s.closest('.crm-sheet-holder'); });
    if (stray.length) {
        var holder = $('.crm-sheet-holder');
        if (!holder) {
            holder = document.createElement('div');
            holder.className = $('.crm-scope').className + ' crm-sheet-holder';
            document.body.appendChild(holder);
        }
        stray.forEach(function (s) { holder.appendChild(s); });
    }

    /* ---------- sheets: phone Back button, pull down to close ---------- */
    $$('.crm-sheet').forEach(function (sheet) {
        sheet.addEventListener('shown.bs.modal', function () {
            if (phone.matches && !(history.state && history.state.crmSheet)) history.pushState({ crmSheet: 1 }, '', location.href);
        });
        sheet.addEventListener('hidden.bs.modal', function () {
            if ($('.crm-sheet.show') || !(history.state && history.state.crmSheet)) return; // another sheet took over
            window.crmSkipPop = true;
            history.back();
        });

        var dialog = $('.modal-dialog', sheet), y0 = null, dy = 0;
        sheet.addEventListener('touchstart', function (e) {
            var body = $('.modal-body', sheet), inBody = body && body.contains(e.target);
            // from the top part, or from a body that cannot scroll further up
            var can = phone.matches && e.touches.length === 1 && !e.target.closest('input,select,textarea') && (!inBody || (body.scrollTop <= 0 && !sheet.matches('.modal-dialog-scrollable') && body.scrollHeight <= body.clientHeight + 1));
            y0 = can ? e.touches[0].clientY : null; dy = 0;
        }, { passive: true });
        sheet.addEventListener('touchmove', function (e) {
            if (y0 === null) return;
            dy = Math.max(0, e.touches[0].clientY - y0);
            if (dy > 6) dialog.style.cssText = 'transition:none!important;transform:translateY(' + dy + 'px)';
        }, { passive: true });
        ['touchend', 'touchcancel'].forEach(function (n) {
            sheet.addEventListener(n, function () {
                if (y0 === null) return;
                y0 = null;
                dialog.style.cssText = '';
                if (dy > 90) modal(sheet).hide();
            });
        });
    });
    window.addEventListener('popstate', function () {
        if (window.crmSkipPop) { setTimeout(function () { window.crmSkipPop = false; }, 0); return; } // a sheet closed itself
        var open = $('.crm-sheet.show');
        if (open && !(history.state && history.state.crmSheet)) { window.crmSkipPop = true; modal(open).hide(); setTimeout(function () { window.crmSkipPop = false; }, 0); }
    }, true);
    // a link inside a sheet takes the place of the sheet's history step
    document.addEventListener('click', function (e) {
        var a = e.target.closest('.crm-sheet a[href]');
        if (!a || e.defaultPrevented || a.target === '_blank' || !/^https?:/.test(a.href) || e.metaKey || e.ctrlKey || a.hasAttribute('data-crm-live-link') || !(history.state && history.state.crmSheet)) return;
        e.preventDefault();
        location.replace(a.href);
    });

    /* ---------- lead card ---------- */
    var menuLead = null;
    function leadOf(el) { var h = el.closest('[data-lead]'); try { return h ? JSON.parse(h.getAttribute('data-lead')) : null; } catch (e) { return null; } }

    document.addEventListener('click', function (e) {
        if (!phone.matches || e.defaultPrevented) return;
        var dots = e.target.closest('[data-crm-lead-menu]');
        if (dots) {
            menuLead = leadOf(dots);
            var m = $('#crmLeadMenu');
            $('[data-crm-menu-name]', m).textContent = menuLead.name;
            $('[data-crm-menu-mobile]', m).textContent = '+91 ' + menuLead.mobile;
            $('[data-crm-menu-show]', m).href = menuLead.urls.show;
            modal(m).show();
            return;
        }
        var card = e.target.closest('.crm-lead');
        if (card && !e.target.closest('a,button,input,select,label')) {
            card.classList.add('is-tap');
            setTimeout(function () { card.classList.remove('is-tap'); }, 600);
            location.href = leadOf(card).urls.show;
        }
    });
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-crm-menu]');
        if (!b || !menuLead) return;
        var what = b.getAttribute('data-crm-menu'), lead = menuLead, m = $('#crmLeadMenu');
        if (what === 'copy') {
            (navigator.clipboard ? navigator.clipboard.writeText(lead.mobile) : Promise.reject()).then(function () { toast('success', 'Number copied.'); }, function () { toast('info', '+91 ' + lead.mobile); });
            modal(m).hide();
            return;
        }
        m.addEventListener('hidden.bs.modal', function () {
            // after the history step of this sheet is gone
            setTimeout(function () {
                if (what === 'sms') window.crmSheets.message(lead, 'sms'); else window.crmSheets[what](lead, null);
            }, 60);
        }, { once: true });
        modal(m).hide();
    });

    /* ---------- lists that load more by themselves ---------- */
    var feed = null, next = null, page = 1, loading = false, io = null, end = null, job = null, KEY = 'crm.feed:' + location.pathname; // the lead page must not overwrite the list's place
    function pagerNext(doc) { var a = $('[data-crm-live-main] .ui-pager a[rel=next]', doc); return a ? a.getAttribute('href') : null; }

    function startFeed() {
        if (io) io.disconnect();
        if (end) end.remove();
        end = null; page = 1; loading = false;
        feed = $('[data-crm-feed]');
        next = pagerNext(document);
        var on = !!feed && phone.matches && 'IntersectionObserver' in window;
        root.classList.toggle('crm-app--feed', on);
        if (!on) return;
        mark(feed.children, 1);
        if (!next) return;
        end = document.createElement('div');
        end.className = 'crm-feed-end';
        end.innerHTML = '<span class="ui-spinner"></span>Loading more…';
        (feed.closest('.ui-card') || feed).insertAdjacentElement('afterend', end);
        io = new IntersectionObserver(function (es) { if (es[0].isIntersecting) more(); }, { rootMargin: '700px 0px' });
        io.observe(end);
    }
    function mark(items, n) { [].forEach.call(items, function (el) { el.setAttribute('data-feed-page', n); }); }
    function getPage(url) {
        return fetch(url, { headers: { 'X-CRM-Partial': '1', 'Accept': 'text/html' }, credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.ok ? r.text() : Promise.reject(r.status); })
            .then(function (t) { return new DOMParser().parseFromString(t, 'text/html'); });
    }
    function idOf(el) { var l = el.getAttribute('data-lead'); return l ? JSON.parse(l).id : null; }

    function more() {
        if (loading) return job;
        if (!next) return Promise.resolve();
        loading = true;
        var mine = feed, url = next;
        return job = getPage(url).then(function (doc) {
            var fresh = $('[data-crm-feed]', doc);
            if (mine !== feed || !feed.isConnected) return;
            var ids = {}, heads = $$('.crm-group-line', feed), lastHead = heads.length ? heads[heads.length - 1].textContent.trim() : '';
            $$(':scope > [data-lead]', feed).forEach(function (el) { if (el.classList.contains('crm-lead')) ids[idOf(el)] = 1; });
            page++;
            $$(':scope > *', fresh).forEach(function (el) {
                if (el.classList.contains('crm-group-line')) { if (el.textContent.trim() === lastHead) return; lastHead = el.textContent.trim(); }
                if (el.classList.contains('crm-lead') && ids[idOf(el)]) return; // the order changed meanwhile
                mark([el], page);
                feed.appendChild(document.importNode(el, true));
            });
            next = pagerNext(doc);
            loading = false;
            if (!next) { io.disconnect(); end.textContent = 'That is everything'; }
            else { io.unobserve(end); io.observe(end); } // still on screen: go on
        }).catch(function () {
            loading = false;
            if (!end) return;
            end.innerHTML = '<button type="button" class="ui-btn ui-btn--gray">Try again</button>';
            end.firstChild.onclick = function () { end.innerHTML = '<span class="ui-spinner"></span>Loading more…'; more(); };
        });
    }

    // Back from a lead: load as many pages as before and go to the same place
    window.addEventListener('pagehide', function () {
        try { sessionStorage.setItem(KEY, JSON.stringify({ url: location.href, page: page, y: window.scrollY })); } catch (e) {}
    });
    function restore() {
        var nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0], was = null;
        try { was = JSON.parse(sessionStorage.getItem(KEY)); } catch (e) {}
        if (!nav || nav.type !== 'back_forward' || !was || was.url !== location.href || was.page < 2 || !feed) return;
        var left = Math.min(was.page, 12) - 1;
        (function step() { if (page <= left && next) more().then(step); else window.scrollTo(0, was.y); })();
    }

    document.addEventListener('crm:live', startFeed);
    phone.addEventListener('change', startFeed);
    startFeed();
    restore();

    /* ---------- save without a reload (lists only) ---------- */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!phone.matches || !form.matches('[data-crm-form]') || e.defaultPrevented || !$('[data-crm-feed]')) return;
        e.preventDefault();
        var btn = $('.crm-submit, button:not([type=button])', form), sheet = form.closest('.crm-sheet');
        if (btn.classList.contains('is-loading')) return;
        btn.classList.add('is-loading');
        var host = form.closest('[data-lead]'), id = host ? idOf(host) : (/\/leads\/(\d+)\//.exec(form.action) || [])[1];

        fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { return { ok: r.ok, status: r.status, d: d }; }); })
            .then(function (a) {
                btn.classList.remove('is-loading'); btn.removeAttribute('aria-busy');
                if (!a.ok) {
                    if (a.status === 419) { location.reload(); return; }
                    var errs = a.d.errors ? Object.keys(a.d.errors).map(function (k) { return a.d.errors[k][0]; }) : [a.d.message || 'Could not save. Please try again.'];
                    toast('error', errs[0]);
                    return;
                }
                if (sheet) { var f = $('form', sheet); if (f) delete f.dataset.submitting; modal(sheet).hide(); }
                toast('success', a.d.message || 'Saved.');
                refresh(id);
            })
            .catch(function () { btn.classList.remove('is-loading'); toast('error', 'No internet. Nothing was saved, please try again.'); });
    });

    /** Take the lead's new card from the server; if it no longer belongs on this page of the list, it slides out. */
    function refresh(id) {
        var old = $$('[data-crm-feed] > [data-lead]').filter(function (el) { return String(idOf(el)) === String(id); })[0];
        if (!old) return;
        var url = new URL(location.href), n = +old.getAttribute('data-feed-page') || 1;
        if (n > 1) url.searchParams.set('page', n); else url.searchParams.delete('page');
        getPage(url.href).then(function (doc) {
            var fresh = $$('[data-crm-feed] > [data-lead]', doc).filter(function (el) { return String(idOf(el)) === String(id); })[0];
            ['tabs'].forEach(function (k) { var a = $('[data-crm-live="' + k + '"]'), b = $('[data-crm-live="' + k + '"]', doc); if (a && b) a.innerHTML = b.innerHTML; });
            $$('.crm-toolbar .ui-seg').forEach(function (a) { var b = $('.crm-toolbar .ui-seg', doc); if (b) a.innerHTML = b.innerHTML; });
            var nb = $('.crm-nav [data-crm-due-badge]', doc), ob = $('.crm-nav [data-crm-due-badge]');
            if (nb && ob) { ob.textContent = nb.textContent; ob.hidden = nb.hidden; }
            showTab();
            if (fresh) { mark([fresh], n); old.replaceWith(document.importNode(fresh, true)); return; }
            old.classList.add('is-gone');
            setTimeout(function () {
                var head = old.previousElementSibling, after = old.nextElementSibling;
                old.remove();
                if (head && head.classList.contains('crm-group-line') && (!after || after.classList.contains('crm-group-line'))) head.remove();
                if (!$('[data-crm-feed] > [data-lead]') ) location.reload(); // last one: show "nothing left"
            }, 260);
        }).catch(function () {});
    }

    /* ---------- filters as a bottom sheet ---------- */
    var fSheet = $('#crmFilterSheet'), fBox = $('#crmFilters');
    if (fSheet && fBox) {
        var fForm = $('form', fBox), fBody = $('[data-crm-filter-body]', fSheet);
        document.addEventListener('click', function (e) {
            if (!phone.matches) return;
            if (e.target.closest('[data-bs-target="#crmFilters"]')) { // before Bootstrap opens it inside the page
                e.preventDefault(); e.stopImmediatePropagation();
                fBody.appendChild(fForm);
                modal(fSheet).show();
            } else if (e.target.closest('#crmFilterSheet [type=submit], #crmFilterSheet [data-crm-live-link]')) {
                setTimeout(function () { modal(fSheet).hide(); }, 0);
            }
        }, true);
        fSheet.addEventListener('hidden.bs.modal', function () { fBox.appendChild(fForm); });
    }

    /* ---------- small things ---------- */
    // the chosen tab / step is in view
    function showTab() {
        $$('.crm-toolbar .ui-seg, .crm-toolbar--row, [data-crm-steps], .mb-4 > .ui-seg').forEach(function (box) {
            var a = $('.is-active, .crm-step.now', box);
            if (a && box.scrollWidth > box.clientWidth) box.scrollLeft += a.getBoundingClientRect().left - box.getBoundingClientRect().left - (box.clientWidth - a.offsetWidth) / 2;
        });
    }
    showTab();
    document.addEventListener('crm:live', showTab);

    // one lead: Activity | Details
    function pane() {
        var on = $('[name=crm_ptab]:checked');
        if (on) $$('.crm-pane').forEach(function (p) { p.classList.toggle('is-off', p.getAttribute('data-pane') !== on.value); });
    }
    document.addEventListener('change', function (e) { if (e.target.name === 'crm_ptab') pane(); });
    pane();

    // settings: sub-stages start closed everywhere, the other rows only on phones; the row just saved opens again
    var folds = $$('.crm-fold');
    function setFolds() { folds.forEach(function (d) { if (!d.closest('.crm-stage-card')) d.open = !phone.matches; }); }
    setFolds();
    phone.addEventListener('change', setFolds);
    document.addEventListener('submit', function (e) {
        var d = e.target.closest('.crm-fold');
        if (d) try { sessionStorage.setItem('crm.fold', location.search + folds.indexOf(d)); } catch (x) {}
    });
    try {
        var was = sessionStorage.getItem('crm.fold');
        sessionStorage.removeItem('crm.fold');
        folds.forEach(function (d, i) { if (was === location.search + i) d.open = true; });
    } catch (x) {}

    // the arrow in the app bar goes back to where the person came from (same filters, same place)
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-crm-back]');
        if (!b || history.length < 2 || document.referrer.indexOf(location.origin + '/') !== 0 || document.referrer === location.href || !/\/crm\//.test(document.referrer) || /\/edit|\/create/.test(document.referrer)) return;
        e.preventDefault();
        history.back();
    });

    // Android: "Add to home screen" opens the CRM without the browser bars
    var install = null, installBtn = $('[data-crm-install]');
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); install = e; if (installBtn) installBtn.hidden = false; });
    if (installBtn) installBtn.addEventListener('click', function () { if (install) { install.prompt(); install = null; installBtn.hidden = true; } });
})();
