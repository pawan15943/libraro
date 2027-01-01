/*
 * Calling CRM: pages, tabs, search and filters without a page reload.
 *
 *  data-crm-live="name"   a part of the page that is replaced by the same part of the answer
 *  data-crm-live-main     the list itself: if the answer does not have it (session over, error), the
 *                         browser opens the page the normal way
 *  data-crm-live-form     GET form sent in the background ("search": also while typing)
 *  data-crm-live-link     a link opened in the background; page numbers and the segmented tabs inside
 *                         or next to the live parts work the same way
 *
 * The server sends only the CRM content when it sees X-CRM-Partial (resources/views/layouts/crm.blade.php).
 * Without this file every link and form still works as a normal page load.
 */
(function () {
    'use strict';

    if (!window.fetch || !window.DOMParser || !window.URLSearchParams || !document.querySelector('[data-crm-live-main]')) return;

    var MAIN = '[data-crm-live-main]';
    var running = null;
    var typing = null;

    function busy(on) {
        var main = document.querySelector(MAIN);
        if (main) {
            main.classList.toggle('is-loading', on);
            main.setAttribute('aria-busy', on ? 'true' : 'false');
        }
    }

    function swap(doc) {
        var focused = document.activeElement, keep = null;
        if (focused && focused.name && focused.closest('[data-crm-live]')) keep = focused.name;

        document.querySelectorAll('[data-crm-live]').forEach(function (old) {
            var fresh = doc.querySelector('[data-crm-live="' + old.getAttribute('data-crm-live') + '"]');
            if (fresh) old.innerHTML = fresh.innerHTML;
        });

        if (keep) {
            var again = document.querySelector('[data-crm-live] [name="' + keep + '"]');
            if (again) again.focus({ preventScroll: true });
        }
        document.dispatchEvent(new CustomEvent('crm:live')); // admin-crm-app.js: a new list is on the page
    }

    /** history: 'push' (a new step for the Back button), 'replace' (search typing) or null (Back / Forward) */
    function load(url, history, scroll) {
        clearTimeout(typing);
        if (running) running.abort();
        var mine = running = new AbortController();
        busy(true);

        // no-store: Back must never show the content-only answer from the browser cache
        fetch(url, { headers: { 'X-CRM-Partial': '1', 'Accept': 'text/html' }, credentials: 'same-origin', cache: 'no-store', signal: mine.signal })
            .then(function (r) { return r.ok ? r.text() : Promise.reject(r.status); })
            .then(function (html) {
                if (mine !== running) return;
                var doc = new DOMParser().parseFromString(html, 'text/html');
                if (!doc.querySelector(MAIN)) throw new Error('no list');
                if (history === 'push') window.history.pushState({ crm: 1 }, '', url);
                if (history === 'replace') window.history.replaceState({ crm: 1 }, '', url);
                swap(doc);
                running = null;
                busy(false);
                if (scroll) {
                    var main = document.querySelector(MAIN), top = main.getBoundingClientRect().top;
                    if (top < 0) window.scrollBy({ top: top - 90, behavior: 'smooth' });
                }
            })
            .catch(function (e) {
                if (e && e.name === 'AbortError') return;
                window.location.href = url;
            });
    }

    function formUrl(form) {
        var query = new URLSearchParams();
        new FormData(form).forEach(function (v, k) { if (typeof v === 'string' && v.trim() !== '') query.append(k, v.trim()); });
        var q = query.toString();
        return form.action.split('?')[0] + (q ? '?' + q : '');
    }

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var a = e.target.closest('[data-crm-live] .ui-pager a[href], [data-crm-live] .ui-seg a[href], a[data-crm-live-link]');
        if (!a) return;
        e.preventDefault();
        load(a.href, 'push', !!a.closest('.ui-pager'));
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches('[data-crm-live-form]')) return;
        e.preventDefault();
        load(formUrl(form), 'push');
    });

    document.addEventListener('input', function (e) {
        var form = e.target.closest('[data-crm-live-form="search"]');
        if (!form) return;
        clearTimeout(typing);
        typing = setTimeout(function () { load(formUrl(form), 'replace'); }, 400);
    });

    window.addEventListener('popstate', function (e) {
        if (window.crmSkipPop) { window.crmSkipPop = false; return; } // Back only closed a sheet (admin-crm-app.js)
        if (!e.state || !e.state.crm) return;
        document.querySelectorAll('[data-crm-live-form="search"] [name="q"]').forEach(function (q) {
            q.value = new URLSearchParams(window.location.search).get('q') || '';
        });
        load(window.location.href, null);
    });
    window.history.replaceState({ crm: 1 }, '', window.location.href);
})();
