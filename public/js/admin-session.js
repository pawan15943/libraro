/* Admin panel only. The login holds for 1 hour after the last activity (EnsureAdminUserActive).
   - typing or clicking keeps it alive, so a long form is never lost
   - 2 minutes before the end a small notice appears; any click or key keeps the login
   - when it has ended the page is opened again, and the server sends it to the admin login and back here after it
   All open tabs share one clock. */
(function () {
    'use strict';
    var me = document.currentScript, URL_ = me.getAttribute('data-url'), KEY = 'ax.session';
    var WARN = 120e3, KEEP = 300e3, left = me.getAttribute('data-left');
    var end = left === '' ? null : Date.now() + left * 1000; // null = "Keep me signed in"
    var kept = Date.now(), asked = Date.now(), asking = false, leaving = false, box = null;
    var send = window.fetch.bind(window);

    function share() { if (end) try { localStorage.setItem(KEY, String(end)); } catch (e) {} }
    share();
    window.addEventListener('storage', function (e) {
        if (e.key === KEY && end && +e.newValue > end) { end = +e.newValue; kept = Date.now(); tick(); }
    });

    function leave() {
        if (leaving) return;
        leaving = true;
        location.replace(location.pathname + location.search);
        setTimeout(function () { leaving = false; }, 8000); // the page asked "leave without saving?" and the answer was no
    }

    function token() { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : ''; }
    function newToken(t) {
        var m = document.querySelector('meta[name="csrf-token"]'), old = m && m.content;
        if (!t || t === old) return;
        if (m) m.content = t;
        [].forEach.call(document.querySelectorAll('input[name=_token]'), function (i) { i.value = t; });
    }

    /** keep = true: the admin is working. Otherwise only ask; another tab may have kept the login alive. */
    function ask(keep, again, done) {
        if (asking || leaving) return;
        asking = true; asked = Date.now();
        var opt = { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
        if (keep) { opt.method = 'POST'; opt.headers['X-CSRF-TOKEN'] = token(); }
        send(URL_, opt).then(function (r) {
            if (r.status === 401 || r.status === 403) { leave(); return; }
            if (r.status === 419 && keep && !again) return 'retry'; // old token: take the new one, then keep
            return r.ok ? r.json() : null;
        }).then(function (d) {
            asking = false;
            if (d === 'retry') { ask(false, false, function () { ask(true, true); }); return; }
            if (!d) return;
            newToken(d.token);
            end = d.left === null ? null : Date.now() + d.left * 1000;
            if (keep) kept = Date.now();
            share(); paint();
            if (done) done();
        }).catch(function () { asking = false; if (keep) kept = Date.now() - KEEP + 15e3; }); // offline: try again soon
    }

    function active() { if (end && (box || Date.now() - kept > KEEP)) { if (!asking) kept = Date.now(); ask(true); } }
    ['pointerdown', 'keydown', 'input'].forEach(function (n) { document.addEventListener(n, active, { capture: true, passive: true }); });

    function paint() {
        var ms = end ? end - Date.now() : Infinity;
        if (ms > WARN || ms <= 0) { if (box) { box.remove(); box = null; } return; }
        if (!box) {
            box = document.createElement('div');
            box.className = 'ax-session'; box.setAttribute('role', 'alert');
            box.innerHTML = '<div><b>Still working?</b><p>You will be logged out in <span aria-hidden="true"></span></p></div><button type="button" class="ax-btn ax-btn--primary ax-btn--sm">Stay logged in</button>';
            document.body.appendChild(box); // the click itself is activity, see active()
        }
        var s = Math.ceil(ms / 1000);
        box.querySelector('span').textContent = Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2);
    }

    var slow = 0;
    function tick() {
        if (!end || leaving) { paint(); return; }
        var ms = end - Date.now();
        if (ms <= 0) { if (Date.now() - asked > 3000) ask(false); }
        else if (ms <= WARN && !box && Date.now() - asked > WARN) { ask(false); return; } // check before showing the notice
        paint();
    }
    setInterval(function () { if (box || ++slow % 5 === 0) tick(); }, 1000);

    // back to this tab, or an old copy from the Back button: is the login still there?
    function back() { if (Date.now() - asked > 20e3) ask(false); else tick(); }
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') back(); });
    window.addEventListener('pageshow', function (e) { if (e.persisted) { asking = leaving = false; ask(false); } });

    // any background request of the page that is refused: ask once, leave if the login has ended
    function refused(status, url) {
        if (status === 401 || status === 419 || /\/administrator\/login(\?|$)/.test(url || '')) ask(false);
    }
    window.fetch = function () {
        return send.apply(null, arguments).then(function (r) {
            if (r.url.indexOf(location.origin + '/') === 0) refused(r.status, r.redirected ? r.url : '');
            return r;
        });
    };
    if (window.jQuery) window.jQuery(document).ajaxError(function (e, x, s) { if (!s.crossDomain) refused(x.status); });
})();
