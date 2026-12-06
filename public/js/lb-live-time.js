/*
 * Libraro: a stay that is still going, counted up every second.
 *
 *   <span data-live-since="2026-12-06T20:49:00+05:30" data-live-fmt="hms">1h 2m</span>
 *
 * data-live-since : check-in time (ISO 8601, with offset)
 * data-live-fmt   : "hms" (default)  → 1h 02m 35s
 *                   "clock"          → 1:02:35
 * <script src="lb-live-time.js" data-server-now="…"> corrects a wrong clock on the device.
 * Each second a "lb:live-tick" event fires on document, for pages that also add the live
 * seconds to totals.
 */
(function () {
    var skew = 0;
    var me = document.currentScript;
    var serverNow = me && me.dataset.serverNow;
    if (serverNow) {
        var t = Date.parse(serverNow);
        if (!isNaN(t)) skew = t - Date.now();
    }

    function seconds(since) {
        var t = Date.parse(since);
        return isNaN(t) ? 0 : Math.max(0, Math.floor((Date.now() + skew - t) / 1000));
    }

    function pad(n) { return (n < 10 ? '0' : '') + n; }

    function format(sec, fmt) {
        var h = Math.floor(sec / 3600), m = Math.floor(sec % 3600 / 60), s = sec % 60;
        if (fmt === 'clock') return h + ':' + pad(m) + ':' + pad(s);
        return (h > 0 ? h + 'h ' + pad(m) + 'm ' : (m > 0 ? m + 'm ' : '')) + pad(s) + 's';
    }

    function tick() {
        document.querySelectorAll('[data-live-since]').forEach(function (el) {
            el.textContent = format(seconds(el.dataset.liveSince), el.dataset.liveFmt);
        });
        document.dispatchEvent(new CustomEvent('lb:live-tick'));
    }

    window.lbLive = { seconds: seconds, format: format, tick: tick };

    function start() {
        if (!document.querySelector('[data-live-since]')) return;
        tick();
        setInterval(tick, 1000);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
