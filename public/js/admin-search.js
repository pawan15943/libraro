/*
 * Admin top-bar search (layouts/admin, web guard only).
 * Items = quick links (from #axCmdData, already permission-filtered on the server)
 *       + every page link the sidebar is showing (so the sidebar's own visibility rules apply).
 * Pure client-side filtering; it only navigates, it never changes data.
 */
(function () {
    'use strict';

    var root = document.getElementById('axCmd');
    var dataEl = document.getElementById('axCmdData');
    if (!root || !dataEl) return;

    var input = document.getElementById('axCmdInput');
    var list = document.getElementById('axCmdList');
    var data = {};
    try { data = JSON.parse(dataEl.textContent || '{}'); } catch (e) { data = {}; }
    var sprite = data.sprite || '';

    var isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
    document.querySelectorAll('[data-ax-kbd]').forEach(function (k) { k.textContent = isMac ? '⌘K' : 'Ctrl K'; });

    var items = null;      // built lazily on first open (sidebar is in the DOM by then)
    var shown = [];        // items currently rendered, in order
    var active = 0;
    var lastFocus = null;

    function text(el) { return (el && el.textContent || '').replace(/\s+/g, ' ').trim(); }
    function norm(s) { return (s || '').toLowerCase(); }

    function build() {
        var out = [];
        var seen = {};
        var push = function (it) {
            var key = it.url.replace(/\/$/, '');
            if (seen[key]) return;
            seen[key] = true;
            // quick links match on their own label + keywords (not their section name);
            // sidebar pages also match on the parent menu ("website" finds every Manage Website page)
            it.hay = norm(it.label + ' ' + (it.group === 'Pages' ? (it.sub || '') : '') + ' ' + (it.keywords || ''));
            out.push(it);
        };

        (data.quick || []).forEach(function (g) {
            (g.links || []).forEach(function (l) {
                push({ label: l.label, url: l.url, icon: l.icon, group: 'Quick links', sub: g.group, keywords: l.keywords });
            });
        });

        document.querySelectorAll('#axSideNav a.ax-nav-link, #axSideNav a.ax-subnav-link').forEach(function (a) {
            var href = a.getAttribute('href') || '';
            if (!href || href.charAt(0) === '#') return;            // parent toggles / missing routes
            var label = text(a.querySelector('.ax-nav-link__text, span')) || text(a);
            var parentLi = a.closest('.collapse') && a.closest('.collapse').parentElement;
            var parent = parentLi ? text(parentLi.querySelector('.ax-nav-link__text')) : '';
            var useEl = a.querySelector('use') || (parentLi && parentLi.querySelector('.ax-nav-link use'));
            var icon = useEl ? (useEl.getAttribute('href') || '').split('#i-')[1] : 'file-text';
            push({ label: label, url: a.href, icon: icon || 'file-text', group: 'Pages', sub: parent });
        });
        return out;
    }

    function score(it, q, words) {
        var label = norm(it.label);
        for (var i = 0; i < words.length; i++) if (it.hay.indexOf(words[i]) === -1) return -1;
        if (label === q) return 100;
        if (label.indexOf(q) === 0) return 80;
        if (label.indexOf(q) !== -1) return 60;
        return 40;
    }

    function icon(name) {
        return '<svg class="ax-i" aria-hidden="true" focusable="false"><use href="' + sprite + '#i-' + name + '"/></svg>';
    }

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    }

    function mark(label, q) {
        var i = q ? norm(label).indexOf(q) : -1;
        if (i < 0) return esc(label);
        return esc(label.slice(0, i)) + '<mark>' + esc(label.slice(i, i + q.length)) + '</mark>' + esc(label.slice(i + q.length));
    }

    function render() {
        var q = norm(input.value.trim());
        var words = q.split(/\s+/).filter(Boolean);
        var pool = items;

        if (q) {
            pool = items.map(function (it) { return { it: it, s: score(it, q, words) }; })
                .filter(function (r) { return r.s >= 0; })
                .sort(function (a, b) { return b.s - a.s; })
                .map(function (r) { return r.it; });
            // keep each group together (group with the best match first)
            var order = [];
            pool.forEach(function (it) { if (order.indexOf(it.group) === -1) order.push(it.group); });
            pool = order.reduce(function (acc, g) { return acc.concat(pool.filter(function (it) { return it.group === g; })); }, []);
        } else {
            pool = items.filter(function (it) { return it.group === 'Quick links'; });
        }
        shown = pool.slice(0, 40);
        active = 0;

        if (!shown.length) {
            list.innerHTML = '<div class="ax-cmd__empty">' + icon('search') + '<p>No page or link matches “' + esc(input.value.trim()) + '”.</p></div>';
            input.removeAttribute('aria-activedescendant');
            return;
        }

        var html = '';
        var lastHead = null;
        shown.forEach(function (it, i) {
            var head = q ? it.group : it.sub;   // empty search: group quick links by section
            if (head !== lastHead) {
                html += '<div class="ax-cmd__head" role="presentation">' + esc(head) + '</div>';
                lastHead = head;
            }
            html += '<a class="ax-cmd__item" id="axCmdOpt' + i + '" role="option" href="' + esc(it.url) + '" data-i="' + i + '">' +
                '<span class="ax-cmd__ico">' + icon(it.icon) + '</span>' +
                '<span class="ax-cmd__label">' + mark(it.label, q) + '</span>' +
                (q && it.sub ? '<span class="ax-cmd__sub">' + esc(it.sub) + '</span>' : '') +
                '<span class="ax-cmd__go">' + icon('arrow-right') + '</span></a>';
        });
        list.innerHTML = html;
        highlight();
    }

    function highlight() {
        list.querySelectorAll('.ax-cmd__item').forEach(function (el) {
            var on = +el.getAttribute('data-i') === active;
            el.classList.toggle('is-active', on);
            el.setAttribute('aria-selected', on ? 'true' : 'false');
            if (on) {
                input.setAttribute('aria-activedescendant', el.id);
                var top = el.offsetTop, bottom = top + el.offsetHeight;
                if (top < list.scrollTop + 28) list.scrollTop = Math.max(0, top - 28);
                else if (bottom > list.scrollTop + list.clientHeight) list.scrollTop = bottom - list.clientHeight;
            }
        });
    }

    function open() {
        if (!root.hidden) return;
        if (!items) items = build();
        lastFocus = document.activeElement;
        root.hidden = false;
        document.documentElement.classList.add('ax-cmd-open');
        input.value = '';
        render();
        setTimeout(function () { input.focus(); }, 0);
    }

    function close() {
        if (root.hidden) return;
        root.hidden = true;
        document.documentElement.classList.remove('ax-cmd-open');
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    function go(i) {
        var it = shown[i];
        if (!it) return;
        close();
        // same-page anchor (e.g. dashboard "Renewals due"): scroll instead of reloading
        var u = new URL(it.url, location.href);
        if (u.hash && u.pathname === location.pathname && document.querySelector(u.hash)) {
            document.querySelector(u.hash).scrollIntoView({ behavior: 'smooth', block: 'start' });
            history.replaceState(null, '', u.hash);
            return;
        }
        location.href = it.url;
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-ax-search-open]')) { e.preventDefault(); open(); return; }
        if (e.target.closest('[data-ax-search-close]')) { e.preventDefault(); close(); return; }
        var item = e.target.closest('.ax-cmd__item');
        if (item && root.contains(item) && !e.metaKey && !e.ctrlKey && !e.shiftKey && e.button === 0) {
            e.preventDefault();
            go(+item.getAttribute('data-i'));
        }
    });

    list.addEventListener('mousemove', function (e) {
        var item = e.target.closest('.ax-cmd__item');
        if (item && +item.getAttribute('data-i') !== active) { active = +item.getAttribute('data-i'); highlight(); }
    });

    input.addEventListener('input', render);

    document.addEventListener('keydown', function (e) {
        var k = e.key;
        if ((e.metaKey || e.ctrlKey) && (k === 'k' || k === 'K')) {
            e.preventDefault();
            root.hidden ? open() : close();
            return;
        }
        if (root.hidden) {
            var t = e.target;
            var typing = t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName));
            if (k === '/' && !typing && !e.metaKey && !e.ctrlKey && !e.altKey) { e.preventDefault(); open(); }
            return;
        }
        if (k === 'Escape') { e.preventDefault(); close(); }
        else if (k === 'ArrowDown') { e.preventDefault(); if (shown.length) { active = (active + 1) % shown.length; highlight(); } }
        else if (k === 'ArrowUp') { e.preventDefault(); if (shown.length) { active = (active - 1 + shown.length) % shown.length; highlight(); } }
        else if (k === 'Enter' && document.activeElement === input) { e.preventDefault(); go(active); }
        else if (k === 'Tab') { e.preventDefault(); input.focus(); }   // keep focus inside the dialog
    });
})();
