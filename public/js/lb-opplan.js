/* Libraro — plan operations (upgrade / renew / change plan / edit plan / other payment).
   Pure presentation layer on top of the original form:
   - selects get tap-friendly chips (the select stays the source of truth and fires its normal change event)
   - a "current → after" journey card
   - a live bill + footer total that only READ the form values the page scripts already compute
   No field names, ids, validation or submit logic is changed. */
(function () {
    'use strict';
    var T = window.lpT || function (s, r) { s = String(s); if (r) Object.keys(r).sort(function (a, b) { return b.length - a.length; }).forEach(function (k) { s = s.split(':' + k).join(r[k]); }); return s; };
    var root = document.getElementById('operationContent');
    if (!root || !root.classList.contains('lop')) return;
    var op = root.getAttribute('data-op');
    var form = root.querySelector('form');
    if (!form) return;
    var $ = window.jQuery;

    var spriteUse = document.querySelector('svg.lb-i use');
    var SPRITE = spriteUse ? (spriteUse.getAttribute('href') || '').split('#')[0] : '';
    function ic(name) { return '<svg class="lb-i" aria-hidden="true"><use href="' + SPRITE + '#i-' + name + '"></use></svg>'; }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function el(id) { return (form && form.querySelector('[id="' + id + '"]')) || document.getElementById(id); }
    function num(id) { var e = el(id); if (!e) return 0; var v = parseFloat(String(e.value || '').replace(/[^0-9.\-]/g, '')); return isNaN(v) ? 0 : v; }
    function val(id) { var e = el(id); return e ? e.value : ''; }
    function money(n) { n = Math.round(Math.abs(n || 0)); return '₹' + n.toLocaleString('en-IN'); }
    function optText(id) { var e = el(id); if (!e || e.tagName !== 'SELECT') return ''; var o = e.options[e.selectedIndex]; return o && o.value !== '' ? o.text.trim() : ''; }
    function fmtDate(s) {
        if (!s) return '';
        var m = String(s).match(/^(\d{4})-(\d{2})-(\d{2})/); if (!m) return s;
        var d = new Date(+m[1], +m[2] - 1, +m[3]);
        return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    }

    /* ---------------- chip pickers ---------------- */
    var PAY = { '1': ['smartphone', 'Online', 'UPI, card or bank'], '2': ['banknote', 'Offline', 'Cash at the desk'], '3': ['calendar-clock', 'Pay later', 'Collect on the due date'] };
    // Plan and shift are picked on cards (as on the booking form); every other choice (payment
    // mode, pay now / later, locker, discount, payment type) stays a plain dropdown
    var CHIPS = {
        plan_id10: { icon: 'calendar-days' },
        plan_type_id10: { icon: 'clock', grid: true }    // every shift with its timing; a booked one is disabled
    };
    var chipState = {};

    function buildChips(id) {
        var cfg = CHIPS[id];
        if (op === 'change' || op === 'reactive' || op === 'upgrade') return;   // change plan / reactivate / upgrade: plan + shift dropdowns in the new plan card
        if (cfg.onlyIn && cfg.onlyIn !== op) return;
        var sel = form.querySelector('select[id="' + id + '"]');
        if (!sel) return;
        // custom plan (docs/CUSTOM_PLAN.md): one "Custom" chip for "Custom dates" and the hidden plan picked for them
        var isCustom = function (o) { return !!o && (o.hasAttribute('data-custom-trigger') || o.hasAttribute('data-custom-plan')); };
        var chipVal = function (o) { return o.hasAttribute('data-custom-trigger') ? '__custom' : o.value; };
        var curVal = function () { return isCustom(sel.options[sel.selectedIndex]) ? '__custom' : sel.value; };
        var opts = Array.prototype.filter.call(sel.options, function (o) { return !o.hasAttribute('data-custom-plan') && (o.value !== '' || cfg.withEmpty || o.hasAttribute('data-custom-trigger')); });
        var locked = sel.hasAttribute('readonly') || sel.disabled;
        var sig = opts.map(function (o) { return o.value + '|' + o.text + (o.disabled ? '|x' : ''); }).join('~') + (locked ? '#L' : '');
        var st = chipState[id];
        if (!st || st.sig !== sig) {
            var wrap = st ? st.wrap : document.createElement('div');
            if (!st) {
                wrap.className = 'lop-chips' + (cfg.cards ? ' is-cards' : '') + (cfg.seg ? ' is-seg' : '') + (cfg.grid ? ' is-grid' : '');
                wrap.setAttribute('role', 'radiogroup');
                var lab = sel.id && form.querySelector('label[for="' + sel.id + '"]');
                if (lab) { if (!lab.id) lab.id = 'lopLab_' + id; wrap.setAttribute('aria-labelledby', lab.id); }
                sel.classList.add('lop-native');
                sel.setAttribute('tabindex', '-1');
                sel.insertAdjacentElement('afterend', wrap);
                wrap.addEventListener('click', function (e) {
                    var b = e.target.closest('.lop-chip'); if (!b || b.disabled) return;
                    var v = b.getAttribute('data-v');
                    if (curVal() === v) return;
                    if (v === '__custom') sel.querySelector('option[data-custom-trigger]').selected = true;
                    else sel.value = v;
                    sel.dispatchEvent(new Event('change', { bubbles: true }));   // jQuery + native handlers both run
                    paintAll();
                });
                wrap.addEventListener('keydown', function (e) {
                    if (['ArrowRight', 'ArrowDown', 'ArrowLeft', 'ArrowUp'].indexOf(e.key) < 0) return;
                    var bs = Array.prototype.slice.call(wrap.querySelectorAll('.lop-chip:not(:disabled)'));
                    var i = bs.indexOf(document.activeElement); if (i < 0) return;
                    e.preventDefault(); i = (i + (e.key === 'ArrowRight' || e.key === 'ArrowDown' ? 1 : -1) + bs.length) % bs.length;
                    bs[i].focus(); bs[i].click();
                });
            }
            wrap.classList.toggle('is-locked', locked);
            wrap.innerHTML = opts.length ? opts.map(function (o) {
                var m = cfg.map && cfg.map[o.value];
                var label = o.hasAttribute('data-custom-trigger') ? T('Custom') : (m && m[1] ? m[1] : o.text.trim());
                var subTxt = m && m[2] && !cfg.seg ? m[2] : o.getAttribute('data-sub');
                var sub = subTxt ? '<small>' + esc(subTxt) + '</small>' : '';
                var icon = m ? m[0] : cfg.icon;
                return '<button type="button" class="lop-chip" role="radio" data-v="' + esc(chipVal(o)) + '"' + (locked || o.disabled ? ' disabled' : '') + '>' + (icon ? ic(icon) : '') + '<span>' + esc(label) + sub + '</span></button>';
            }).join('') : '<div class="lop-chips-empty">' + T('No options available') + '</div>';
            chipState[id] = st = { wrap: wrap, sig: sig };
        }
        Array.prototype.forEach.call(st.wrap.querySelectorAll('.lop-chip'), function (b) {
            var on = b.getAttribute('data-v') === curVal();
            b.classList.toggle('is-on', on);
            b.setAttribute('aria-checked', on ? 'true' : 'false');
            b.tabIndex = on || (!sel.value && b === st.wrap.querySelector('.lop-chip')) ? 0 : -1;
        });
        st.wrap.classList.toggle('is-invalid-ring', sel.classList.contains('is-invalid'));
    }

    /* ---------------- journey: current -> after ---------------- */
    // the learner card on top and the summary at the bottom already say what changes
    var journey = null;
    if (false) {
        journey = document.createElement('section');
        journey.className = 'lop-journey';
        journey.setAttribute('aria-label', 'Plan change');
        journey.innerHTML =
            '<div class="lop-jbox is-cur"><span class="lop-jk">Current plan ' + ic('lock') + '</span><strong data-j="cp"></strong><span class="lop-js" data-j="cs"></span><span class="lop-jd" data-j="cd"></span></div>' +
            '<span class="lop-jarrow" aria-hidden="true">' + ic('arrow-right') + '</span>' +
            '<div class="lop-jbox is-new"><span class="lop-jk"><span data-j="nk"></span><span class="lop-jtag" data-j="tag"></span></span><strong data-j="np"></strong><span class="lop-js" data-j="ns"></span><span class="lop-jd" data-j="nd"></span></div>';
        var firstCard = form.querySelector('.plan-card');
        if (firstCard) firstCard.parentNode.insertBefore(journey, firstCard);
    }
    var lastJ = '';
    function paintJourney() {
        if (!journey) return;
        var cp = root.getAttribute('data-cur-plan') || '—', cs = root.getAttribute('data-cur-shift') || '';
        var cStart = root.getAttribute('data-cur-start'), cEnd = root.getAttribute('data-cur-end');
        var np = optText('plan_id10') || cp, ns = optText('plan_type_id10') || cs;
        var nStart = (op === 'edit' || op === 'reactive') ? val('start_date10') : (root.getAttribute('data-new-start') || val('start_date10'));
        var nEnd = op === 'edit' ? val('plan_end_date_edit') : '';
        var seatTxt = op === 'reactive' && seatRail ? (function () { var o = seatRail.native.options[seatRail.native.selectedIndex]; return o ? (o.value ? o.text.replace(/^Seat No -\s*/, 'Seat ') : 'General seat') : ''; })() : '';
        var billed = (el('chargeable_days10') && el('chargeable_days10').textContent.trim()) || '';
        var same = np === cp && ns === cs;
        var tag = op === 'reactive' ? 'Reactivation' : op === 'renew' ? 'Next term' : op === 'edit' ? ((nStart !== cStart) ? 'Dates changed' : 'Same plan') : (same ? 'No change' : (np !== cp && ns !== cs ? 'Plan + shift' : np !== cp ? 'New plan' : 'New shift'));
        var nk = op === 'reactive' ? 'Starts again as' : op === 'renew' ? 'Renews as' : op === 'edit' ? 'After edit' : 'Changes to';
        var cd = (cStart ? '<b>' + fmtDate(cStart) + '</b> → ' : '') + '<b>' + (fmtDate(cEnd) || '—') + '</b>';
        var nd = nStart ? ('Starts <b>' + fmtDate(nStart) + '</b>' + (nEnd ? ' · ends <b>' + fmtDate(nEnd) + '</b>' : '') + (billed ? ' · ' + esc(billed) : '')) : esc(billed);
        if (seatTxt) nd = esc(seatTxt) + ' · ' + nd;
        var key = [np, ns, nd, tag].join('|');
        var q = function (k) { return journey.querySelector('[data-j="' + k + '"]'); };
        q('cp').textContent = cp; q('cs').textContent = cs; q('cd').innerHTML = cd;
        q('nk').textContent = nk; q('np').textContent = np; q('ns').textContent = ns; q('nd').innerHTML = nd;
        var t = q('tag'); t.textContent = tag; t.classList.toggle('is-same', tag === 'No change' || tag === 'Same plan');
        if (lastJ && key !== lastJ) { var nb = journey.querySelector('.is-new'); nb.classList.remove('is-pulse'); void nb.offsetWidth; nb.classList.add('is-pulse'); }
        lastJ = key;
    }

    /* ---------------- change plan: current plan card | new plan card (plan + shift dropdowns) ---------------- */
    var cmp = null, dds = [];
    function isCustomOpt(o) { return !!o && (o.hasAttribute('data-custom-trigger') || o.hasAttribute('data-custom-plan')); }
    function extrasCount() { return form.querySelectorAll('[data-os-inputs] input[name$="[plan_type_id]"]').length; }
    // a dropdown over a native select: the select stays the source of truth and fires its normal change event
    function makeDD(sel, cfg) {
        var w = document.createElement('div');
        w.className = 'lop-dd' + (cfg.multi ? ' is-multi' : '') + (cfg.end ? ' is-end' : '');
        var lab = form.querySelector('label[for="' + sel.id + '"]');
        w.innerHTML = '<button type="button" class="lop-dd-btn" aria-haspopup="listbox" aria-expanded="false"><span class="lop-dd-ic">' + ic(cfg.icon) + '</span>' +
            '<span class="lop-dd-v"><i class="lop-dd-cap">' + esc(T(cfg.label)) + '</i><span class="lop-dd-line"><b></b><small></small></span></span><em class="lop-dd-n" hidden></em><span class="lop-dd-chev">' + ic('chevron-down') + '</span></button>' +
            '<div class="lop-dd-pop" hidden>' + (cfg.multi ? '<span class="lop-dd-h">' + esc(T('Main shift')) + '</span>' : '') +
            '<div class="lop-dd-list" role="listbox"></div>' + (cfg.multi ? '<div class="lop-dd-more"></div><div class="lop-dd-foot"><button type="button" class="lop-dd-done">' + esc(T('Done')) + '</button></div>' : '') + '</div>';
        var btn = w.querySelector('.lop-dd-btn'), pop = w.querySelector('.lop-dd-pop'), list = w.querySelector('.lop-dd-list');
        btn.setAttribute('aria-label', T(cfg.label));
        if (lab) { if (!lab.id) lab.id = 'lopLab_' + sel.id; list.setAttribute('aria-labelledby', lab.id); }
        sel.classList.add('lop-native'); sel.setAttribute('tabindex', '-1');
        var d = { w: w, sel: sel, cfg: cfg, btn: btn, pop: pop, list: list, sig: '' };
        function curVal() { return isCustomOpt(sel.options[sel.selectedIndex]) ? '__custom' : sel.value; }
        d.curVal = curVal;
        function open(on) {
            if (on) dds.forEach(function (x) { if (x !== d) x.close(false); });
            pop.hidden = !on; w.classList.toggle('is-open', on); btn.setAttribute('aria-expanded', on ? 'true' : 'false');
            if (on) { var f = list.querySelector('.lop-dd-o.is-on') || list.querySelector('.lop-dd-o:not(:disabled)'); if (f) { f.focus({ preventScroll: true }); f.scrollIntoView({ block: 'nearest' }); } }
        }
        d.close = function (refocus) { if (pop.hidden) return; open(false); if (refocus) btn.focus(); };
        btn.addEventListener('click', function () { if (!btn.disabled) open(pop.hidden); });
        list.addEventListener('click', function (e) {
            var b = e.target.closest('.lop-dd-o'); if (!b || b.disabled) return;
            var v = b.getAttribute('data-v');
            if (curVal() !== v) {
                if (v === '__custom') sel.querySelector('option[data-custom-trigger]').selected = true; else sel.value = v;
                sel.dispatchEvent(new Event('change', { bubbles: true }));   // jQuery + native handlers both run
                sel.classList.remove('is-invalid');
            }
            // a single pick closes; the shift list stays open while more shifts can be added
            var more = w.querySelector('.lop-dd-more [data-os-add]');
            if (!cfg.multi || !more || more.hidden) d.close(true);
            paintAll();
        });
        w.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !pop.hidden) { e.preventDefault(); d.close(true); return; }
            if (['ArrowDown', 'ArrowUp'].indexOf(e.key) < 0) return;
            if (pop.hidden) { if (e.target === btn) { e.preventDefault(); open(true); } return; }
            var bs = Array.prototype.slice.call(pop.querySelectorAll('.lop-dd-o:not(:disabled), .lop-dd-more .lop-chip:not(:disabled)'));
            var i = bs.indexOf(document.activeElement); e.preventDefault();
            i = i < 0 ? 0 : (i + (e.key === 'ArrowDown' ? 1 : -1) + bs.length) % bs.length;
            if (bs[i]) bs[i].focus();
        });
        var done = w.querySelector('.lop-dd-done'); if (done) done.addEventListener('click', function () { d.close(true); });
        dds.push(d);
        return d;
    }
    function paintDD(d) {
        var sel = d.sel, cfg = d.cfg;
        var opts = Array.prototype.filter.call(sel.options, function (o) { return !o.hasAttribute('data-custom-plan') && (o.value !== '' || o.hasAttribute('data-custom-trigger')); });
        var locked = sel.hasAttribute('readonly') || sel.disabled;
        var sig = opts.map(function (o) { return o.value + '|' + o.text + '|' + (o.getAttribute('data-sub') || '') + (o.disabled ? '|x' : ''); }).join('~');
        if (sig !== d.sig) {
            d.sig = sig;
            d.list.innerHTML = opts.length ? opts.map(function (o) {
                var custom = o.hasAttribute('data-custom-trigger'), sub = custom ? T('Pick your own end date') : (o.getAttribute('data-sub') || '');
                return '<button type="button" class="lop-dd-o" role="option" data-v="' + esc(custom ? '__custom' : o.value) + '"' + (o.disabled ? ' disabled' : '') + '>' +
                    '<span><b>' + esc(custom ? T('Custom') : (o.getAttribute('data-label') || o.text.trim())) + '</b>' + (sub ? '<small>' + esc(sub) + '</small>' : '') + '</span><i class="lop-dd-r" aria-hidden="true"></i></button>';
            }).join('') : '<div class="lop-chips-empty">' + esc(T('No options available')) + '</div>';
        }
        var cv = d.curVal(), on = null;
        Array.prototype.forEach.call(d.list.querySelectorAll('.lop-dd-o'), function (b) {
            var is = b.getAttribute('data-v') === cv; b.classList.toggle('is-on', is); b.setAttribute('aria-selected', is ? 'true' : 'false'); if (is) on = b;
        });
        d.btn.disabled = locked;
        d.w.classList.toggle('is-invalid', sel.classList.contains('is-invalid'));
        d.w.classList.toggle('is-empty', !on);
        var bt = d.btn.querySelector('b'), st = d.btn.querySelector('small');
        var name = on ? on.querySelector('b').textContent : T(cfg.empty), sub = on && on.querySelector('small') ? on.querySelector('small').textContent : '';
        if (bt.textContent !== name) bt.textContent = name;
        if (st.textContent !== sub) st.textContent = sub;
        st.hidden = !sub;
        if (cfg.multi) {
            var n = extrasCount(), em = d.btn.querySelector('.lop-dd-n');
            em.hidden = !n; em.textContent = '+' + n;
            em.title = T(':n more shifts', { n: n });
        }
    }

    var RE = op === 'reactive', UP = op === 'upgrade';   // upgrade: the change plan look, for the next term
    if (op === 'change' || RE || UP) {
        var planSel = form.querySelector('select[id="plan_id10"]'), shiftSel = form.querySelector('select[id="plan_type_id10"]');
        var planCard = planSel ? planSel.closest('.plan-card') : null;
        cmp = document.createElement('section');
        cmp.className = 'lop-cmp';
        cmp.setAttribute('aria-label', T('Plan change'));
        cmp.innerHTML =
            '<article class="lop-pc is-cur">' + (RE ? (function () {
                var nm = root.getAttribute('data-who-name') || '', ph = root.getAttribute('data-who-photo') || '', mob = root.getAttribute('data-who-mobile') || '';
                return '<div class="lop-who"><span class="lop-who-av">' + (ph ? '<img src="' + esc(ph) + '" alt="">' : esc(root.getAttribute('data-who-ini') || 'L')) + '</span>' +
                    '<span class="lop-who-t"><b>' + esc(nm) + '</b><span><em>' + esc(T('UID: :no', { no: root.getAttribute('data-who-uid') || '' })) + '</em>' + (mob ? '<small>' + ic('smartphone') + esc(mob) + '</small>' : '') + '</span></span></div>';
            })() : '') + '<span class="lop-pc-k">' + ic(RE ? 'history' : 'calendar-days') + esc(T(RE ? 'Last plan' : 'Current plan')) + '<em class="lop-pc-tag is-same" data-c="left"></em></span>' +
                '<div class="lop-pc-pick is-static"><div class="lop-dd"><div class="lop-dd-btn"><span class="lop-dd-ic">' + ic('calendar-days') + '</span><span class="lop-dd-v"><i class="lop-dd-cap">' + esc(T('Plan')) + '</i><span class="lop-dd-line"><b data-c="plan"></b></span></span></div></div>' +
                '<div class="lop-dd"><div class="lop-dd-btn"><span class="lop-dd-ic">' + ic('clock') + '</span><span class="lop-dd-v"><i class="lop-dd-cap">' + esc(T('Shift')) + '</i><span class="lop-dd-line"><b data-c="shift"></b><small data-c="shiftt"></small></span></span></div></div>' +
                '<div class="lop-dd" data-c="ctimerow" hidden><div class="lop-dd-btn"><span class="lop-dd-ic">' + ic('alarm-clock') + '</span><span class="lop-dd-v"><i class="lop-dd-cap" data-c="ctimecap">' + esc(T('Shift time')) + '</i><span class="lop-dd-line"><b data-c="ctime"></b></span><span class="lop-tls" data-c="ctimes" hidden></span></span></div></div>' +
                (RE ? '<div class="lop-dd"><div class="lop-dd-btn"><span class="lop-dd-ic">' + ic('armchair') + '</span><span class="lop-dd-v"><i class="lop-dd-cap">' + esc(T('Seat')) + '</i><span class="lop-dd-line"><b data-c="seat"></b></span></span></div></div>' : '') + '</div>' +
                '<span class="lop-pc-d" data-c="dates"></span>' +
                '<ul class="lop-pc-bill" data-c="cbill"></ul></article>' +
            '<div class="lop-cmp-mid" aria-hidden="true"><i class="lop-cmp-arrow">' + ic('arrow-right') + '</i></div>' +
            '<article class="lop-pc is-new"><span class="lop-pc-k">' + ic('sparkles') + esc(T('New plan')) + '<em class="lop-pc-tag" data-c="tag"></em></span>' +
                (RE ? '<div class="lop-rc-seat"></div>' : '') +
                '<div class="lop-pc-pick"></div>' + (RE ? '<div class="lop-rc-add" hidden></div>' : '') + '<div class="row g-2 lop-pc-more"></div>' +
                '<span class="lop-pc-d" data-c="ndates"></span>' +
                '<ul class="lop-pc-bill" data-c="bill"></ul></article>';
        if (planCard) planCard.parentNode.insertBefore(cmp, planCard);
        var pick = cmp.querySelector('.is-new .lop-pc-pick'), more = cmp.querySelector('.lop-pc-more');
        if (planSel) pick.appendChild(makeDD(planSel, { icon: 'calendar-days', label: 'Plan', empty: 'Select Plan' }).w);
        if (shiftSel) {
            var sd = makeDD(shiftSel, { icon: 'clock', label: 'Shift', empty: 'Select shift', multi: true, end: true });
            pick.appendChild(sd.w);
            // "add more shifts" (lb-opshift.js) lives inside the shift dropdown
            var add = form.querySelector('[data-os-add]');
            if (add) sd.w.querySelector('.lop-dd-more').appendChild(add);
        }
        if (planCard) {
            // price (editable for a custom plan / free shift), custom dates, shift timing: under the dropdowns
            ['plan_price10'].concat(RE ? ['start_date10', 're_end_date'] : []).forEach(function (id) { var f = form.querySelector('[id="' + id + '"]'); var c = f && f.closest('[class*="col-"]'); if (c) { c.className = 'col-12 form-group ' + (id === 'plan_price10' ? 'lop-pc-price' : id === 're_end_date' ? 'lop-pc-end' : 'lop-pc-start'); more.appendChild(c); } });
            // reactivate: the seat comes first in the new plan card
            if (RE) {
                // start date reads "7 Dec 2026", as on the booking form (the native field stays for the picker)
                var sdI = form.querySelector('input[id="start_date10"]');
                if (sdI) { var wrapD = document.createElement('div'); wrapD.className = 'lop-datebox'; sdI.parentNode.insertBefore(wrapD, sdI); wrapD.appendChild(sdI); wrapD.insertAdjacentHTML('beforeend', '<span class="lop-date-txt" aria-hidden="true"></span>' + ic('calendar-days'));
                    wrapD.addEventListener('click', function () { if (typeof sdI.showPicker === 'function') { try { sdI.showPicker(); } catch (e) {} } }); }
            }
            if (RE) { var seatCol = form.querySelector('select[id="new_seat_id2"]'); seatCol = seatCol && seatCol.closest('[class*="col-"]'); if (seatCol) { seatCol.className = 'lop-seat-col'; cmp.querySelector('.lop-rc-seat').appendChild(seatCol); } }
            Array.prototype.forEach.call(planCard.querySelectorAll('[data-custom-plan-box], [data-op-shifts]'), function (b) { var c = b.closest('.col-12') || b; more.appendChild(c); });
            planCard.classList.add('lop-quiet');
        }
        // duration / free shift: its time is picked in a modal and shown as a row under the shift
        var tBox = form.querySelector('[data-os-timing]');
        if (tBox && shiftSel) {
            var tmRow = document.createElement('button');
            tmRow.type = 'button'; tmRow.className = 'lop-dd-btn lop-tm-row'; tmRow.hidden = true;
            tmRow.setAttribute('aria-haspopup', 'dialog');
            tmRow.innerHTML = '<span class="lop-dd-ic">' + ic('alarm-clock') + '</span><span class="lop-dd-v"><i class="lop-dd-cap">' + esc(T('Shift time')) + '</i><span class="lop-dd-line"><b></b></span><span class="lop-tls" hidden></span></span><span class="lop-tm-edit">' + ic('pencil') + '</span>';
            pick.appendChild(tmRow);
            var tm = document.createElement('div');
            tm.className = 'lop-tm'; tm.hidden = true;
            tm.innerHTML = '<div class="lop-tm-d" role="dialog" aria-modal="true" aria-labelledby="lopTmTitle">' +
                '<div class="lop-tm-h"><span class="lop-tm-ic">' + ic('alarm-clock') + '</span><div><b id="lopTmTitle">' + esc(T('Shift time')) + '</b><small data-tm-shift></small></div>' +
                '<button type="button" class="lop-ad-x lop-tm-x" aria-label="' + esc(T('Close')) + '">' + ic('x') + '</button></div>' +
                '<div class="lop-tm-b"></div><div class="lop-tm-f"><button type="button" class="lop-ad-done lop-tm-done">' + esc(T('Done')) + '</button></div></div>';
            var opsCol = tBox.closest('.col-12');
            tm.querySelector('.lop-tm-b').appendChild(tBox);
            // the fields now sit outside the form: they still post with it
            if (!form.id) form.id = 'lopForm';
            Array.prototype.forEach.call(tBox.querySelectorAll('input[name]'), function (i) { i.setAttribute('form', form.id); });
            if (opsCol && !opsCol.querySelector('input:not([type=hidden]), select, button')) opsCol.style.display = 'none';
            document.body.appendChild(tm);
            var tmOpen = function (on) {
                tm.hidden = !on; document.documentElement.classList.toggle('lop-tm-lock', on);
                tmRow.setAttribute('aria-expanded', on ? 'true' : 'false');
                if (on) {
                    var o = shiftSel.options[shiftSel.selectedIndex];
                    tm.querySelector('[data-tm-shift]').textContent = o ? (o.getAttribute('data-label') || o.text.trim()) : '';
                    var f = tBox.querySelector('#osShiftStart + .lbt-field') || tBox.querySelector('#osShiftStart');
                    setTimeout(function () { try { f.focus({ preventScroll: true }); } catch (e) {} }, 30);
                } else { try { tmRow.focus({ preventScroll: true, focusVisible: false }); } catch (e) { tmRow.focus(); } }
                paintAll();
            };
            tmRow.addEventListener('click', function () { tmOpen(true); });
            tm.querySelector('.lop-tm-x').addEventListener('click', function () { tmOpen(false); });
            tm.querySelector('.lop-tm-done').addEventListener('click', function () { tmOpen(false); });
            tm.addEventListener('click', function (e) { if (e.target === tm) tmOpen(false); });
            tm.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !document.querySelector('.lbt-pop.is-open')) { e.preventDefault(); tmOpen(false); } });
            // a new duration / free shift: ask for its time straight away
            shiftSel.addEventListener('change', function () {
                setTimeout(function () { if (!tBox.hidden && !val('osShiftStart')) tmOpen(true); }, 60);
            });
            cmp.tm = { row: tmRow, box: tBox, modal: tm };
            if (tBox.querySelector('[data-os-timing-server]')) setTimeout(function () { if (!tBox.hidden) tmOpen(true); }, 300);
        }
        var carry = form.querySelector('[data-carry-shifts]');
        if (carry) cmp.querySelector('.is-new').insertBefore(carry, cmp.querySelector('[data-c="ndates"]'));
        // the "add more shifts" list re-renders on a tick, so the clicked button is gone by now:
        // check the path the click took, not where its target is now
        document.addEventListener('click', function (e) {
            var path = e.composedPath ? e.composedPath() : [];
            dds.forEach(function (d) { if (path.indexOf(d.w) < 0 && !d.w.contains(e.target)) d.close(false); });
        });
    }
    function shiftSub(id) {
        var s = el('plan_type_id10'); if (!s || !id) return '';
        var o = s.querySelector('option[value="' + String(id).replace(/"/g, '') + '"]');
        return o ? (o.getAttribute('data-sub') || '') : '';
    }
    /* ---------------- shift-wise price breakdown (a booking with more than one shift) ---------------- */
    var brk = null, brkKey = '';
    function dropIds() { return Array.prototype.map.call(form.querySelectorAll('input[name="drop_slot_ids[]"]:checked'), function (i) { return i.value; }); }
    function loadBreak() {
        var ob = form.querySelector('[data-op-shifts]'); if (!ob || !$) return;
        var plan = val('plan_id10'), pt = val('plan_type_id10');
        if (!plan || !pt) { brk = null; brkKey = ''; return; }
        var lid = (form.querySelector('input[name="learner_id"]') || {}).value || '', st = val('start_date10'), dr = dropIds();
        var key = [plan, pt, st, lid, dr.join('-')].join('|'); if (key === brkKey) return;
        brkKey = key;
        $.ajax({ url: ob.getAttribute('data-price-url'), type: 'GET', dataType: 'json', global: false,
            data: { plan_id: plan, plan_type_id: pt, plan_start_date: st, learner_id: lid, drop_slot_ids: dr, breakdown: 1 } })
            .done(function (r) { if (brkKey === key) { brk = r && typeof r === 'object' && r.main ? r : null; paintAll(); } })
            .fail(function () { if (brkKey === key) brk = null; });
    }
    // the main shift's time: the picked time of a duration / free shift, else the shift's own
    function mainTime() {
        var tb = form.querySelector('[data-os-timing]') || document.querySelector('.lop-tm [data-os-timing]');
        if (tb && !tb.hidden && val('osShiftStart')) return tmLabel(val('osShiftStart')) + ' – ' + tmLabel(val('osShiftEnd'));
        var s = el('plan_type_id10'), o = s && s.options[s.selectedIndex];
        return (o && o.getAttribute('data-time')) || (brk && brk.main.time) || '';
    }
    // every shift of the new term with its price, or null for a single shift (then "Plan price" says it)
    function shiftLines(price) {
        var ob = form.querySelector('[data-op-shifts]'), cands = {};
        try { JSON.parse((ob && ob.getAttribute('data-candidates')) || '[]').forEach(function (c) { cands[c.id] = c; }); } catch (e) {}
        var added = Array.prototype.map.call(form.querySelectorAll('[data-os-inputs] input[name$="[plan_type_id]"]'), function (i) {
            var pi = form.querySelector('[data-os-inputs] input[name="' + i.name.replace('[plan_type_id]', '[price]') + '"]'), c = cands[i.value] || {};
            return { name: c.name || '', time: c.time || '', price: pi ? (parseFloat(pi.value) || 0) : 0 };
        });
        var kept = brk ? brk.slots : [];
        if (!brk || (!kept.length && !added.length)) return null;
        var out = [{ name: brk.main.name, time: mainTime(), price: +brk.main.price || 0 }].concat(kept.map(function (x) { return { name: x.name, time: x.time, price: +x.price || 0 }; }), added);
        var sum = out.reduce(function (a, x) { return a + x.price; }, 0);
        return Math.round(sum) === Math.round(price) ? out : null;   // a hand-edited price: one line
    }
    // the new term's other shifts, name + time: the kept shifts of the booking and the ones added here
    function extraTimes() {
        var out = [], cb = form.querySelector('[data-carry-shifts]'), tm = {};
        try { tm = JSON.parse((cb && cb.getAttribute('data-times')) || '{}'); } catch (e) {}
        Array.prototype.forEach.call(form.querySelectorAll('[data-carry-slot]'), function (r) {
            var x = r.querySelector('input[type="checkbox"]'); if (x && x.checked) return;
            var t = tm[r.getAttribute('data-pt')], nb = r.querySelector('.lp-carry-t b');
            out.push({ name: nb ? nb.textContent.trim() : '', time: t ? t[2] : '' });
        });
        var ob = form.querySelector('[data-op-shifts]'), cands = {};
        try { JSON.parse((ob && ob.getAttribute('data-candidates')) || '[]').forEach(function (c) { cands[c.id] = c; }); } catch (e) {}
        Array.prototype.forEach.call(form.querySelectorAll('[data-os-inputs] input[name$="[plan_type_id]"]'), function (i) { var c = cands[i.value] || {}; out.push({ name: c.name || '', time: c.time || '' }); });
        return out;
    }
    // one "time · shift" line per shift, for the Shift time rows of both cards
    function timesHtml(main, rest) {
        if (!rest.length) return '';
        return [main].concat(rest).map(function (x) { return '<span class="lop-tl"><b>' + esc(x.time || T('Any time')) + '</b><small>' + esc(x.name) + '</small></span>'; }).join('');
    }
    function shiftLi(x, cls) { return '<li class="is-shift ' + (cls || '') + '"><span>' + esc(x.name) + (x.time ? '<small>' + esc(x.time) + '</small>' : '') + '</span><b>' + money(x.price) + '</b></li>'; }
    // "Locker · No. 10", "Discount · 10%" / "Discount · flat"
    function lockerLabel() { var n = val('locker_no10'); return T('Locker') + (n ? ' · ' + T('No. :no', { no: n }) : ''); }
    function discLabel() { var t = val('discountType10'); return T('Discount') + (t === 'percentage' ? ' · ' + num('discount_amount10') + '%' : t === 'amount' ? ' · ' + T('Flat') : ''); }
    function rawLi(label, v, cls) { return '<li class="' + (cls || '') + '"><span>' + esc(label) + '</span><b>' + v + '</b></li>'; }
    var lastCmp = '';
    function paintCmp() {
        if (!cmp) return;
        dds.forEach(paintDD);
        var q = function (k) { return cmp.querySelector('[data-c="' + k + '"]'); };
        var curPlanId = root.getAttribute('data-cur-plan-id') || '', curShiftId = root.getAttribute('data-cur-shift-id') || '';
        var cp = root.getAttribute('data-cur-plan') || '—', cs = root.getAttribute('data-cur-shift') || '';
        var curTotal = +root.getAttribute('data-cur-total') || 0, paid = num('previous_amount10') || (+root.getAttribute('data-cur-paid') || 0);
        var cStart = root.getAttribute('data-cur-start'), cEnd = root.getAttribute('data-cur-end');
        q('plan').textContent = cp;
        q('shift').textContent = cs;
        // the time the learner holds now gets its own row; the shift line then says nothing ("Not free" is about others)
        var ctime = root.getAttribute('data-cur-shift-time') || '';
        q('ctimerow').hidden = !ctime; q('ctime').textContent = ctime;
        // a multi-shift booking: every shift's time in the one row
        var cxs = []; try { cxs = JSON.parse(root.getAttribute('data-cur-shifts') || '[]'); } catch (e) {}
        var cth = cxs.length > 1 ? timesHtml({ name: cxs[0].name, time: ctime || cxs[0].time }, cxs.slice(1)) : '';
        var ctb = q('ctimes'); if (ctb.innerHTML !== cth) ctb.innerHTML = cth;
        ctb.hidden = !cth; q('ctime').hidden = !!cth; if (cth) q('ctimerow').hidden = false;
        q('ctimecap').textContent = T(cth ? 'Shift times' : 'Shift time');
        var cst = ctime ? '' : shiftSub(curShiftId); q('shiftt').textContent = cst; q('shiftt').hidden = !cst;
        q('dates').textContent = (cStart ? fmtDate(cStart) + ' – ' : '') + (fmtDate(cEnd) || '—');
        var em = cEnd && String(cEnd).match(/^(\d{4})-(\d{2})-(\d{2})/), left = 0;
        if (em) { var now = new Date(); now.setHours(0, 0, 0, 0); left = Math.max(0, Math.round((new Date(+em[1], +em[2] - 1, +em[3]) - now) / 864e5)); }
        if (RE) {
            // the last plan has ended (or is about to): say how long ago
            var ago = 0; if (em) { var n0 = new Date(); n0.setHours(0, 0, 0, 0); ago = Math.round((n0 - new Date(+em[1], +em[2] - 1, +em[3])) / 864e5); }
            q('left').textContent = ago > 0 ? T('Ended :n days ago', { n: ago }) : ago === 0 ? T('Ends today') : T(':n days left', { n: -ago });
            q('seat').textContent = root.getAttribute('data-cur-seat') || T('General');
            var dtx = form.querySelector('.lop-date-txt'); if (dtx) { var fd = fmtDate(val('start_date10')); if (dtx.textContent !== fd) dtx.textContent = fd; }
        } else q('left').textContent = T(':n days left', { n: left });
        // the same breakdown as the new card, for what the learner holds now
        var cPrice = +root.getAttribute('data-cur-price') || 0, cLocker = +root.getAttribute('data-cur-locker') || 0, cDisc = +root.getAttribute('data-cur-discount') || 0;
        var cli = function (k, v, cls) { return '<li class="' + (cls || '') + '"><span>' + esc(T(k)) + '</span><b>' + v + '</b></li>'; };
        var cDue = Math.round(curTotal - paid);
        var cShifts = []; try { cShifts = JSON.parse(root.getAttribute('data-cur-shifts') || '[]'); } catch (e) {}
        var cPriceLines = cShifts.length > 1 ? cShifts.map(function (x) { return shiftLi(x); }).join('') + ((cLocker || cDisc) ? cli('Shifts total', money(cShifts.reduce(function (a, x) { return a + (+x.price || 0); }, 0)), 'is-sub') : '') : cli('Plan price', money(cPrice || curTotal));
        var cbill = cPriceLines +
            (cLocker ? cli('Locker', '+ ' + money(cLocker)) : '') +
            (cDisc ? cli('Discount', '− ' + money(cDisc), 'is-minus') : '') +
            cli('Total', money(curTotal), 'is-total') +
            cli('Already paid', '− ' + money(paid)) +
            cli(cDue > 0 ? 'Pending' : 'Fully paid', money(cDue), 'is-res ' + (cDue > 0 ? 'is-warn' : 'is-ok'));
        if (RE) {
            cPriceLines = '';
            var tile = function (k, v, cls) { return '<li class="' + (cls || '') + '"><span>' + esc(T(k)) + '</span><b>' + v + '</b></li>'; };
            cbill = tile('Plan price', money(cPrice || curTotal)) +
                (cLocker ? tile('Locker', money(cLocker)) : '') +
                (cDisc ? tile('Discount', '− ' + money(cDisc), 'is-minus') : '') +
                tile('Paid', money(paid)) +
                tile(cDue > 0 ? 'Pending' : 'Fully paid', money(cDue), 'is-res ' + (cDue > 0 ? 'is-warn' : 'is-ok'));
        }
        var cb = q('cbill'); if (cb.innerHTML !== cbill) cb.innerHTML = cbill;
        var planSel = el('plan_id10'), so = planSel && planSel.options[planSel.selectedIndex];
        var custom = isCustomOpt(so);
        var total = num('total_amount10');
        var planChanged = (val('plan_id10') || '') !== String(curPlanId) || custom, shiftChanged = String(val('plan_type_id10') || '') !== String(curShiftId) || extrasCount() > 0;
        var changed = RE || UP || planChanged || shiftChanged || Math.round(total) !== Math.round(curTotal);
        cmp.classList.toggle('is-changed', changed);
        var tag = q('tag');
        tag.textContent = RE ? T('Reactivation') : UP ? (planChanged || shiftChanged ? T('Upgrade') : T('Next term')) : !changed ? T('No change') : planChanged && shiftChanged ? T('Plan + shift') : planChanged ? T('New plan') : shiftChanged ? T('New shift') : T('New price');
        tag.classList.toggle('is-same', !changed);
        var billed = (el('chargeable_days10') && el('chargeable_days10').textContent.trim()) || '';
        var nStart = (RE ? val('start_date10') : '') || root.getAttribute('data-new-start') || val('start_date10');
        // start – end, like the current plan card: a custom plan's own end date, else the plan's end from this start
        var nEnd = '';
        if (!RE) {
            var ends = {}; try { ends = JSON.parse(root.getAttribute('data-new-ends') || '{}'); } catch (e) {}
            var ce = cmp.querySelector('[data-custom-end]');
            if (custom && ce && ce.value) nEnd = ce.value;
            else if (ends[val('plan_id10')]) nEnd = ends[val('plan_id10')];
            else if (!UP && String(val('plan_id10')) === String(curPlanId)) nEnd = cEnd;
        }
        q('ndates').textContent = nStart ? (nEnd ? fmtDate(nStart) + ' – ' + fmtDate(nEnd) : T('Starts :date', { date: fmtDate(nStart) })) + (billed ? ' · ' + billed : '') : billed;
        // the whole breakdown: plan price, locker, discount, new total, already paid → collect / refund
        var price = num('plan_price10'), locker = num('locker_amount10');
        var hasLocker = el('toggleFieldCheckbox10') ? val('toggleFieldCheckbox10') === 'yes' : false;
        var disc = discountValue(price + (hasLocker ? locker : 0)), d = Math.round(total - paid);
        var li = function (k, v, cls) { return '<li class="' + (cls || '') + '"><span>' + esc(T(k)) + '</span><b>' + v + '</b></li>'; };
        loadBreak();
        var sl = shiftLines(price), priceLines = sl ? sl.map(function (x) { return shiftLi(x); }).join('') + li('Shifts total', money(price), 'is-sub') : li('Plan price', money(price));
        var bill = priceLines +
            (locker > 0 && (hasLocker || Math.round(price + locker - disc) === Math.round(total)) ? rawLi(lockerLabel(), '+ ' + money(locker)) : '') +
            (disc ? rawLi(discLabel(), '− ' + money(disc), 'is-minus') : '') +
            li('New total', money(total), 'is-total') +
            li('Already paid', '− ' + money(paid)) +
            li(d > 0 ? 'Collect from learner' : d < 0 ? 'Refund to learner' : 'Nothing to settle', money(d), 'is-res ' + (d > 0 ? 'is-col' : d < 0 ? 'is-ref' : 'is-zero'));
        if (RE || UP) {
            // reactivate / upgrade: a fresh term, nothing paid on it yet; old dues are added in Payment
            var rt = Math.max(0, price + (hasLocker ? locker : 0) - disc);
            bill = priceLines +
                (hasLocker && locker > 0 ? rawLi(lockerLabel(), '+ ' + money(locker)) : '') +
                (disc ? rawLi(discLabel(), '− ' + money(disc), 'is-minus') : '') +
                li('New term total', money(rt), 'is-res ' + (rt > 0 ? 'is-col' : 'is-zero'));
        }
        var billEl = q('bill'); if (billEl.innerHTML !== bill) billEl.innerHTML = bill;
        var key = [changed, val('plan_id10'), val('plan_type_id10'), total].join('|');
        if (lastCmp && key !== lastCmp && changed) { var nb = cmp.querySelector('.is-new'); nb.classList.remove('is-pulse'); void nb.offsetWidth; nb.classList.add('is-pulse'); }
        lastCmp = key;
    }

    /* ---------------- add-on summary in the collapsible header ---------------- */
    var addonHead = form.querySelector('#planAddonsCollapse') ? form.querySelector('#planAddonsCollapse').closest('.plan-card').querySelector('.plan-card-header') : null;
    var addonSum = null;
    if (addonHead) {
        addonSum = document.createElement('span'); addonSum.className = 'lop-addon-sum';
        var tgl = addonHead.querySelector('.plan-header-toggle');
        if (tgl) addonHead.insertBefore(addonSum, tgl); else addonHead.appendChild(addonSum);
    }
    function discountValue(base) {
        var t = val('discountType10'), r = num('discount_amount10');
        return t === 'percentage' ? base * r / 100 : t === 'amount' ? r : 0;
    }
    function paintAddons() {
        if (!addonSum) return;
        var parts = [];
        var lk = el('toggleFieldCheckbox10');
        if (lk && lk.value === 'yes') parts.push(T('Locker :amount', { amount: money(num('locker_amount10')) }));
        var dt = val('discountType10');
        if (dt && num('discount_amount10') > 0) parts.push(T(':amount off', { amount: dt === 'percentage' ? num('discount_amount10') + '%' : money(num('discount_amount10')) }));
        addonSum.textContent = parts.length ? parts.join(' · ') : T('None');
        addonSum.classList.toggle('is-on', parts.length > 0);
        if (RE) addonSum.hidden = !parts.length;
    }



    /* ---------------- seat rail (reactivate): taps the original dropdown items, so the page script stays in charge ---------------- */
    var seatRail = null;
    (function () {
        var list = form.querySelector('#seatDropdownList'), native = form.querySelector('select[id="new_seat_id2"]');
        if (!list || !native) return;
        var items = Array.prototype.slice.call(list.querySelectorAll('.seat-dropdown-item'));
        var combo = form.querySelector('#seatSearchCombobox');
        var colEl = native.closest('[class*="col-"]');
        if (colEl) colEl.classList.add('lop-seat-col');
        var short = function (f) { return (f || '').split(/\s+/).filter(Boolean).map(function (w) { return w[0]; }).join('').toUpperCase().slice(0, 3); };
        var box = document.createElement('div'); box.className = 'lop-seatpick';
        box.innerHTML = '<div class="lop-seat-tools"><label class="lsw-search">' + ic('search') + '<input type="search" placeholder="' + esc(T('Search seat number, e.g. 12')) + '" autocomplete="off" aria-label="' + esc(T('Search seats')) + '"></label>' +
            '<span class="lsw-rail-nav"><button type="button" class="lsw-rail-btn" data-d="-1" aria-label="' + esc(T('Previous seats')) + '">' + ic('chevron-left') + '</button><button type="button" class="lsw-rail-btn" data-d="1" aria-label="' + esc(T('Next seats')) + '">' + ic('chevron-right') + '</button></span></div>' +
            '<div class="lsw-grid" role="listbox" aria-label="' + esc(T('Available seats')) + '"></div><p class="lop-seat-empty" hidden>' + esc(T('No free seat matches')) + '</p>';
        var grid = box.querySelector('.lsw-grid');
        items.forEach(function (it) {
            var v = it.getAttribute('data-value') || '', d = it.getAttribute('data-display') || 'General';
            var m = d.match(/(\d+)\s*(?:\((.+)\))?/), n = v ? (m ? m[1] : v) : 'Gen', fl = m && m[2] ? short(m[2]) : (v ? '' : T('Any seat'));
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'lsw-seat'; b.setAttribute('role', 'option'); b.setAttribute('data-value', v);
            b.setAttribute('data-q', (n + ' ' + v + ' ' + d + ' ' + fl).toLowerCase());
            b.innerHTML = ic('armchair') + '<b>' + esc(n) + '</b>' + (fl ? '<small>' + esc(fl) + '</small>' : '');
            b.addEventListener('click', function () { it.click(); paintAll(); });
            grid.appendChild(b);
        });
        if (combo) { combo.insertAdjacentElement('beforebegin', box); combo.classList.add('lop-native-box'); }
        var q = box.querySelector('input'), empty = box.querySelector('.lop-seat-empty');
        q.addEventListener('input', function () {
            var t = q.value.trim().toLowerCase(), n = 0;
            Array.prototype.forEach.call(grid.children, function (b) { var ok = !t || b.getAttribute('data-q').indexOf(t) >= 0; b.hidden = !ok; if (ok) n++; });
            empty.hidden = n > 0; grid.scrollLeft = 0;
        });
        q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var vis = Array.prototype.filter.call(grid.children, function (b) { return !b.hidden; }); if (vis.length === 1) vis[0].click(); } });
        box.querySelectorAll('.lsw-rail-btn').forEach(function (b) { b.addEventListener('click', function () { grid.scrollBy({ left: +b.getAttribute('data-d') * Math.max(160, grid.clientWidth - 90), behavior: 'smooth' }); }); });
        seatRail = { grid: grid, native: native, centered: false };
    })();
    function paintSeats() {
        if (!seatRail) return;
        var v = seatRail.native.value, on = null;
        Array.prototype.forEach.call(seatRail.grid.children, function (b) { var is = b.getAttribute('data-value') === v; b.classList.toggle('is-on', is); b.setAttribute('aria-selected', is ? 'true' : 'false'); if (is) on = b; });
        if (on && !seatRail.centered) { seatRail.centered = true; seatRail.grid.scrollLeft = Math.max(0, on.offsetLeft - seatRail.grid.clientWidth / 2 + on.offsetWidth / 2); }
    }

    /* ---------------- compact add-ons: two setting rows instead of a 5-field grid ---------------- */
    var addonSets = [];
    (function () {
        var col = function (id) { var f = form.querySelector('[id="' + id + '"]'); return f ? f.closest('[class*="col-"]') : null; };
        var collapse = form.querySelector('#planAddonsCollapse');
        if (!collapse || op === 'reactive') return;   // reactivate: the booking-form fold in the new plan card
        var card = collapse.closest('.plan-card'); if (!card) return;
        card.classList.add('lop-addons');
        var head = card.querySelector('.plan-card-header');
        var startOpen = collapse.classList.contains('show');
        if (head) { head.removeAttribute('data-bs-toggle'); head.removeAttribute('role'); head.classList.remove('collapsible-header'); }
        collapse.classList.add('show'); collapse.classList.remove('collapse'); collapse.style.height = '';
        if (op === 'change' && head) {
            // change plan: a fold like the booking form, closed unless it holds an error
            card.classList.add('is-fold');
            card.classList.toggle('is-open', startOpen || !!collapse.querySelector('.is-invalid'));
            head.setAttribute('role', 'button'); head.setAttribute('tabindex', '0');
            var syncFold = function () { head.setAttribute('aria-expanded', card.classList.contains('is-open') ? 'true' : 'false'); };
            var flip = function () { card.classList.toggle('is-open'); syncFold(); };
            head.addEventListener('click', flip);
            head.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); flip(); } });
            syncFold();
        }
        var body = collapse.querySelector('.plan-card-body') || collapse;
        var holder = document.createElement('div'); holder.className = 'lop-sets';
        function set(key, icon, title, sub, mainId, extraIds) {
            var main = col(mainId); if (!main || main.classList.contains('d-none')) return;
            var row = document.createElement('div'); row.className = 'lop-set'; row.setAttribute('data-set', key);
            row.innerHTML = '<div class="lop-set-t"><span class="lop-set-ic">' + ic(icon) + '</span><div><b>' + esc(T(title)) + '</b><small>' + esc(T(sub)) + '</small></div></div><div class="lop-set-c"></div><div class="lop-set-x"></div>';
            row.querySelector('.lop-set-c').appendChild(main);
            extraIds.forEach(function (x) { var c = col(x); if (c) row.querySelector('.lop-set-x').appendChild(c); });
            holder.appendChild(row); addonSets.push(row);
        }
        set('locker', 'key-round', 'Locker', 'Add a personal locker to this term', 'toggleFieldCheckbox10', ['locker_amount10', 'locker_no10']);
        if (!form.querySelector('.lbk-disc')) set('discount', 'tag', 'Discount', 'Flat amount or percent off', 'discountType10', ['discount_amount10']);
        if (!addonSets.length && !form.querySelector('.lbk-disc')) { if (op === 'change' || UP) card.classList.add('lop-quiet'); return; }   // locker off + discount hidden: nothing to show
        body.insertBefore(holder, body.firstChild);
        Array.prototype.forEach.call(body.querySelectorAll(':scope > .row'), function (r) { if (!r.querySelector('input, select, textarea')) r.style.display = 'none'; });
    })();
    function paintSets() {
        addonSets.forEach(function (row) {
            var k = row.getAttribute('data-set');
            var on = k === 'locker' ? val('toggleFieldCheckbox10') === 'yes' : !!val('discountType10');
            row.classList.toggle('is-on', on);
        });
        paintAd();
    }

    /* ---------------- reactivate: locker & discount right in the new plan card ---------------- */
    (function () {
        if (!RE || !cmp) return;
        var box = cmp.querySelector('.lop-rc-add'), collapse = form.querySelector('#planAddonsCollapse');
        if (!box || !collapse) return;
        var card = collapse.closest('.plan-card'), body = collapse.querySelector('.plan-card-body') || collapse;
        if (!body.querySelector('select:not([type=hidden]), input:not([type=hidden])')) { if (card) card.classList.add('lop-quiet'); return; }
        // the same fold as the booking form: icon, title + "Optional", what is on, chevron
        box.className = 'lop-rc-add lop-acc';
        box.innerHTML = '<button type="button" class="lop-acc-h" aria-expanded="false"><span class="lop-acc-ic">' + ic('layers') + '</span>' +
            '<span class="lop-acc-t"><b>' + esc(T('Locker & discount')) + '<em>' + esc(T('Optional')) + '</em></b><small></small></span><span class="lop-acc-chev">' + ic('chevron-down') + '</span></button><div class="lop-acc-b"></div>';
        box.querySelector('.lop-acc-b').appendChild(body);
        var h = box.querySelector('.lop-acc-h');
        h.addEventListener('click', function () { var on = !box.classList.contains('is-open'); box.classList.toggle('is-open', on); h.setAttribute('aria-expanded', on ? 'true' : 'false'); });
        addonSum = box.querySelector('.lop-acc-t small');
        box.hidden = false;
        if (body.querySelector('.is-invalid')) { box.classList.add('is-open'); h.setAttribute('aria-expanded', 'true'); }
        if (card) card.classList.add('lop-quiet');
    })();

    /* ---------------- change plan: locker & discount behind one icon in the new plan card (popover) ---------------- */
    var ad = null;
    (function () {
        if ((op !== 'change' && !UP) || !cmp) return;
        var newCard = cmp.querySelector('.lop-pc.is-new'), head = newCard && newCard.querySelector('.lop-pc-k');
        var collapse = form.querySelector('#planAddonsCollapse');
        if (!head || !collapse) return;
        var card = collapse.closest('.plan-card');
        var body = collapse.querySelector('.plan-card-body') || collapse;
        var btn = document.createElement('button');
        btn.type = 'button'; btn.className = 'lop-ad-btn';
        btn.setAttribute('aria-haspopup', 'dialog'); btn.setAttribute('aria-expanded', 'false');
        btn.setAttribute('aria-label', T('Locker & discount')); btn.title = T('Locker & discount');
        btn.innerHTML = ic('sliders-horizontal') + '<em class="lop-ad-n" hidden></em>';
        head.appendChild(btn);
        // reset: start over from what the page opened with (a fresh load, so every script starts clean too)
        var rst = document.createElement('button');
        rst.type = 'button'; rst.className = 'lop-ad-btn lop-reset';
        rst.setAttribute('aria-label', T('Reset')); rst.title = T('Reset');
        rst.innerHTML = ic('rotate-ccw');
        rst.addEventListener('click', function () {
            rst.disabled = true; rst.classList.add('is-busy');
            window.location.replace(window.location.pathname + window.location.search);
        });
        head.insertBefore(rst, btn);
        var pop = document.createElement('div');
        pop.className = 'lop-ad-pop'; pop.hidden = true;
        pop.setAttribute('role', 'dialog'); pop.setAttribute('aria-label', T('Locker & discount'));
        pop.innerHTML = '<div class="lop-ad-h"><b>' + esc(T('Locker & discount')) + '</b><button type="button" class="lop-ad-x" aria-label="' + esc(T('Close')) + '">' + ic('x') + '</button></div>' +
            '<div class="lop-ad-b"></div><div class="lop-ad-f"><button type="button" class="lop-ad-done">' + esc(T('Done')) + '</button></div>';
        newCard.appendChild(pop);
        var pb = pop.querySelector('.lop-ad-b');
        // the real fields move in (ids, names and page scripts unchanged); the old fold card goes quiet
        var lockerShown = !!(el('toggleFieldCheckbox10') && el('toggleFieldCheckbox10').type !== 'hidden' && !el('toggleFieldCheckbox10').closest('.d-none'));
        var discShown = !!form.querySelector('.lbk-disc') || addonSets.some(function (r) { return r.getAttribute('data-set') === 'discount'; });
        if (lockerShown || discShown) pb.appendChild(body);
        else body.style.display = 'none';
        if (card) card.classList.add('lop-quiet');
        // what is not editable here, in plain words
        var carried = form.querySelector('[data-locker-carried]');
        var note = function (icon, text) { return '<p class="lop-ad-note">' + ic(icon) + '<span>' + esc(text) + '</span></p>'; };
        var notes = '';
        if (!lockerShown) notes += note('key-round', carried ? T('Locker :amount stays on this bill. Lockers are off for this branch.', { amount: money(+carried.getAttribute('data-locker-carried') || 0) }) : T('Lockers are off for this branch.'));
        if (!discShown) notes += note('tag', T('Discount is hidden for this branch (Show / Hide Options).'));
        if (notes) pb.insertAdjacentHTML('beforeend', '<div class="lop-ad-notes">' + notes + '</div>');
        function open(on) {
            if (on) dds.forEach(function (x) { x.close(false); });
            pop.hidden = !on; btn.classList.toggle('is-open', on); btn.setAttribute('aria-expanded', on ? 'true' : 'false');
            newCard.classList.toggle('has-pop', on);
            if (on) { var f = pop.querySelector('select:not([type=hidden]), input:not([type=hidden]):not([readonly])'); if (f) f.focus({ preventScroll: true }); }
        }
        btn.addEventListener('click', function () { open(pop.hidden); });
        pop.querySelector('.lop-ad-x').addEventListener('click', function () { open(false); btn.focus(); });
        pop.querySelector('.lop-ad-done').addEventListener('click', function () { open(false); btn.focus(); });
        pop.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.preventDefault(); open(false); btn.focus(); } });
        document.addEventListener('click', function (e) {
            if (pop.hidden) return;
            var path = e.composedPath ? e.composedPath() : [];
            if (path.indexOf(pop) >= 0 || path.indexOf(btn) >= 0 || pop.contains(e.target) || btn.contains(e.target)) return;
            if (!document.body.contains(e.target)) return;   // a re-rendered list inside the popover
            open(false);
        });
        ad = { btn: btn, pop: pop, open: open };
        if (pb.querySelector('.is-invalid')) open(true);   // a server error on locker / discount: show it
    })();
    function paintAd() {
        if (!ad) return;
        var n = (val('toggleFieldCheckbox10') === 'yes' ? 1 : 0) + (val('discountType10') && num('discount_amount10') > 0 ? 1 : 0);
        var em = ad.btn.querySelector('.lop-ad-n');
        em.hidden = !n; em.textContent = n;
        ad.btn.classList.toggle('is-on', n > 0);
        ad.btn.classList.toggle('is-invalid', !!ad.pop.querySelector('.is-invalid'));
    }

    /* ---------------- compact payment: stat strip + only the fields that need a decision ---------------- */
    var pay = null;
    (function () {
        var modeSel = form.querySelector('select[id="payment_mode10"]') || (op === 'reactive' ? form.querySelector('select[name="payment_mode"]') : null);
        if (!modeSel) return;
        var card = modeSel.closest('.plan-card'); if (!card) return;
        var col = function (id) { var f = form.querySelector('[id="' + id + '"]'); return f ? f.closest('[class*="col-"]') : null; };
        card.classList.add('lop-pay');
        var body = card.querySelector('.plan-card-body');
        // change / edit: "previous paid + total" card is shown in the strip and the bill instead
        var prevCard = form.querySelector('[id="previous_amount10"]');
        prevCard = prevCard ? prevCard.closest('.plan-card') : null;
        if (prevCard && prevCard !== card) prevCard.classList.add('lop-quiet');
        var strip = document.createElement('div'); strip.className = 'lop-stats';
        var grid = document.createElement('div'); grid.className = 'lop-pay-grid';
        var hold = document.createElement('div'); hold.className = 'lop-hold'; hold.hidden = true;
        var timing = col('refund_pay_timing10'), diff = col('diffrence_amount10'), total = col('total_amount10');
        var due = col('due_date10'), mode = modeSel.closest('[class*="col-"]');
        var isDiffFlow = !!diff;
        if (timing) { timing.classList.add('lop-g-full'); grid.appendChild(timing); }
        if (isDiffFlow) { grid.appendChild(diff); } else if (total && total.closest('.lop-pay')) { grid.appendChild(total); var tl = total.querySelector('label'); if (tl) tl.innerHTML = 'Collecting now <span class="required-star">*</span>'; }
        if (UP) {
            // as on Change Plan: paying now | due date side by side, then how it is paid
            if (due) grid.appendChild(due);
            if (mode) { mode.classList.add('lop-g-full'); grid.appendChild(mode); }
        } else if (RE) {
            // as on the booking form: how it is paid first, then paying now | rest due on
            if (mode) { mode.classList.add('lop-g-full'); grid.insertBefore(mode, grid.firstChild); }
            if (due) grid.appendChild(due);
        } else if (isDiffFlow) {
            if (due) grid.appendChild(due);
            if (mode) { mode.classList.add('lop-g-full'); grid.appendChild(mode); }
        } else {
            if (mode) grid.appendChild(mode);          // "Collecting now" | "Payment mode" side by side
            if (due) grid.appendChild(due);
        }
        ['previous_pending10', 'pending_amt10'].forEach(function (id) { var c = col(id); if (c && c.closest('.lop-pay') && !grid.contains(c)) hold.appendChild(c); });
        var pl = form.querySelector('#payLaterInfoCol10'); if (pl && pl.closest('.lop-pay')) hold.appendChild(pl);
        body.insertBefore(strip, body.firstChild);
        strip.insertAdjacentElement('afterend', grid);
        grid.insertAdjacentElement('afterend', hold);
        Array.prototype.forEach.call(body.querySelectorAll('.row, .action-card-rows'), function (r) { if (!r.querySelector('input:not([type=hidden]), select, textarea')) r.style.display = 'none'; });
        pay = { card: card, strip: strip, diffFlow: isDiffFlow, when: null, res: null, modes: null };
        if (op === 'change' || RE || UP) {
            // the money first, in one line: collect / refund / nothing
            // the amount is in the new plan card; this card only asks when and how
            var ht = card.querySelector('.plan-header-title'); if (ht) ht.textContent = T('Payment');
            // payment mode as option cards (the select stays the source of truth)
            var modes = document.createElement('div'); modes.className = 'lop-modes'; modes.setAttribute('role', 'radiogroup');
            var ml = form.querySelector('label[for="' + modeSel.id + '"]'); if (ml) { if (!ml.id) ml.id = 'lopLab_payment_mode10'; modes.setAttribute('aria-labelledby', ml.id); }
            modeSel.classList.add('lop-native'); modeSel.setAttribute('tabindex', '-1');
            modeSel.insertAdjacentElement('afterend', modes);
            modes.addEventListener('click', function (e) {
                var b = e.target.closest('.lop-mode'); if (!b || b.disabled) return;
                var v = b.getAttribute('data-v'); if (modeSel.value === v) return;
                modeSel.value = v; modeSel.classList.remove('is-invalid');
                modeSel.dispatchEvent(new Event('change', { bubbles: true }));
                paintAll();
            });
            pay.modes = modes;
            if (RE || UP) {
                // the booking form's payment box: a heading, the mode cards, "Paying now" + Breakdown, the due date when something is due
                modes.classList.add('is-book');
                card.classList.add('lop-paybook');
                body.insertAdjacentHTML('afterbegin', '<div class="lop-sec-h">' + ic('wallet') + '<b>' + esc(T('Payment')) + '</b></div>');
                var tc = col('total_amount10');
                if (tc) {
                    var tl2 = tc.querySelector('label'); if (tl2) tl2.innerHTML = esc(T('Paying now (₹)')) + ' <span class="required-star">*</span>';
                    var ti = tc.querySelector('input'), row = document.createElement('div'); row.className = 'lop-payrow';
                    ti.parentNode.insertBefore(row, ti); row.appendChild(ti);
                    row.insertAdjacentHTML('beforeend', '<button type="button" class="lop-bd-btn" aria-expanded="false">' + ic('receipt-text') + '<span>' + esc(T('Breakdown')) + '</span></button>');
                    pay.hint = document.createElement('span'); pay.hint.className = 'lop-pay-hint'; tc.appendChild(pay.hint);
                    pay.tick = document.createElement('div'); pay.tick.className = 'lop-ticket'; pay.tick.hidden = true;
                    // upgrade: the ticket opens under the amount | due date pair, over the payment modes
                    var tAfter = UP && col('due_date10') && col('due_date10').parentNode === tc.parentNode ? col('due_date10') : tc;
                    tAfter.parentNode.insertBefore(pay.tick, tAfter.nextSibling);
                    var bd = row.querySelector('.lop-bd-btn');
                    bd.addEventListener('click', function () { var on = pay.tick.hidden; pay.tick.hidden = !on; bd.setAttribute('aria-expanded', on ? 'true' : 'false'); bd.classList.toggle('is-on', on); });
                }
                var dc = col('due_date10'); if (dc && RE) { var dl = dc.querySelector('label'); if (dl) { var star = dl.querySelector('.required-star'); dl.textContent = T('Rest due on') + ' '; if (star) dl.appendChild(star); } }
            }
        }
        var tsel = form.querySelector('select[id="refund_pay_timing10"]');
        if (tsel && op === 'change') {
            var when = document.createElement('div');
            when.className = 'lop-when'; when.setAttribute('role', 'radiogroup');
            when.innerHTML = ['now', 'later'].map(function (v) {
                return '<button type="button" class="lop-when-o" role="radio" data-v="' + v + '"><span class="lop-when-ic">' + ic(v === 'now' ? 'zap' : 'calendar-clock') + '</span>' +
                    '<span class="lop-when-t"><b></b><small></small></span><i class="lop-when-r" aria-hidden="true"></i></button>';
            }).join('');
            tsel.classList.add('lop-native'); tsel.setAttribute('tabindex', '-1');
            tsel.insertAdjacentElement('afterend', when);
            when.addEventListener('click', function (e) {
                var b = e.target.closest('.lop-when-o'); if (!b) return;
                var v = b.getAttribute('data-v'); if (tsel.value === v) return;
                tsel.value = v;
                tsel.dispatchEvent(new Event('change', { bubbles: true }));
                if ($) $(tsel).trigger('change');
                paintAll();
            });
            pay.when = when;
        }
    })();
    // as on the booking form for a reactivation
    var BOOK_PAY = { '1': ['smartphone', 'Online', 'UPI / card'], '2': ['banknote', 'Cash', 'At the desk'], '3': ['clock', 'Pay later', 'Collect later'] };
    function paintModes() {
        if (!pay || !pay.modes) return;
        // the page rewrites the options (pay later → only "Pay Later"), so the cards follow them
        var mSel = form.querySelector('select[id="payment_mode10"]') || form.querySelector('select[name="payment_mode"]');
        var MAP = (RE || UP) ? BOOK_PAY : PAY;
        var mOpts = Array.prototype.filter.call(mSel.options, function (o) { return o.value !== ''; });
        var mSig = mOpts.map(function (o) { return o.value + (o.disabled ? 'x' : ''); }).join(',');
        if (pay.modes.getAttribute('data-sig') !== mSig) {
            pay.modes.setAttribute('data-sig', mSig);
            pay.modes.setAttribute('data-n', mOpts.length);
            pay.modes.innerHTML = mOpts.map(function (o) {
                var m = MAP[o.value] || ['wallet', o.text.trim(), ''];
                return '<button type="button" class="lop-mode" role="radio" data-v="' + esc(o.value) + '"' + (o.disabled ? ' disabled' : '') + '><span class="lop-mode-ic">' + ic(m[0]) + '</span>' +
                    '<span class="lop-mode-t"><b>' + esc(T(m[1])) + '</b><small>' + esc(T(m[2])) + '</small></span><i class="lop-when-r" aria-hidden="true"></i></button>';
            }).join('');
        }
        if (!RE && !UP && mOpts.length === 1 && mSel.value !== mOpts[0].value && !mOpts[0].disabled) { mSel.value = mOpts[0].value; mSel.dispatchEvent(new Event('change', { bubbles: true })); }
        var mv = mSel.value;
        Array.prototype.forEach.call(pay.modes.querySelectorAll('.lop-mode'), function (b) { var on = b.getAttribute('data-v') === mv; b.classList.toggle('is-on', on); b.setAttribute('aria-checked', on ? 'true' : 'false'); });
        pay.modes.classList.toggle('is-invalid', mSel.classList.contains('is-invalid'));
    }
    function stat(label, amount, cls) { return '<div class="lop-stat ' + (cls || '') + '"><span>' + esc(T(label)) + '</span><b>' + money(amount) + '</b></div>'; }
    function paintPay() {
        if (!pay) return;
        var mode = val('payment_mode10') || (op === 'reactive' ? val('payment_mode') : '');
        var pending = num('pending_amt10'), timing = val('refund_pay_timing10');
        var html = '';
        if (pay.diffFlow) {
            // change / edit, in plain words: paid so far → new plan → collect more / give back / nothing
            var prevPaid = num('previous_amount10'), total = num('total_amount10'), d = Math.round(total - prevPaid);
            var res = d > 0 ? ['Collect from learner', 'is-acc'] : d < 0 ? ['Refund to learner', 'is-ok'] : ['Nothing to settle', ''];
            html = op === 'change' ? '' : stat('Paid so far', prevPaid) + stat('New plan costs', total) + stat(res[0], d, res[1] + ' is-res') + (pending > 0 ? stat(d < 0 ? 'Refund pending' : 'Stays pending', pending, 'is-warn') : '');
            if (pay.res) {
                var rk = d > 0 ? 'is-acc' : d < 0 ? 'is-ok' : 'is-zero';
                pay.res.className = 'lop-res ' + rk;
                var rIc = ic(d > 0 ? 'arrow-down-left' : d < 0 ? 'arrow-up-right' : 'circle-check');
                if (pay.res.getAttribute('data-ic') !== rk) { pay.res.querySelector('.lop-res-ic').innerHTML = rIc; pay.res.setAttribute('data-ic', rk); }
                pay.res.querySelector('small').textContent = T(d > 0 ? 'Collect from learner' : d < 0 ? 'Refund to learner' : 'Nothing to settle');
                var rb = pay.res.querySelector('b'), rv = money(d);
                if (rb.textContent !== rv) { rb.textContent = rv; rb.classList.remove('is-bump'); void rb.offsetWidth; rb.classList.add('is-bump'); }
                pay.res.querySelector('.lop-res-s').textContent = T(':new new price − :paid paid', { 'new': money(total), paid: money(prevPaid) });
            }
            paintModes();
            if (false) {
                var mSel = el('payment_mode10'), mOpts = Array.prototype.filter.call(mSel.options, function (o) { return o.value !== ''; });
                var mSig = mOpts.map(function (o) { return o.value + (o.disabled ? 'x' : ''); }).join(',');
                if (pay.modes.getAttribute('data-sig') !== mSig) {
                    pay.modes.setAttribute('data-sig', mSig);
                    pay.modes.setAttribute('data-n', mOpts.length);
                    pay.modes.innerHTML = mOpts.map(function (o) {
                        var m = PAY[o.value] || ['wallet', o.text.trim(), ''];
                        return '<button type="button" class="lop-mode" role="radio" data-v="' + esc(o.value) + '"' + (o.disabled ? ' disabled' : '') + '><span class="lop-mode-ic">' + ic(m[0]) + '</span>' +
                            '<span class="lop-mode-t"><b>' + esc(T(m[1])) + '</b><small>' + esc(T(m[2])) + '</small></span><i class="lop-when-r" aria-hidden="true"></i></button>';
                    }).join('');
                }
                // a single option (pay later) is the answer: pick it
                if (mOpts.length === 1 && mSel.value !== mOpts[0].value && !mOpts[0].disabled) { mSel.value = mOpts[0].value; mSel.dispatchEvent(new Event('change', { bubbles: true })); }
                var mv = val('payment_mode10');
                Array.prototype.forEach.call(pay.modes.querySelectorAll('.lop-mode'), function (b) { var on = b.getAttribute('data-v') === mv; b.classList.toggle('is-on', on); b.setAttribute('aria-checked', on ? 'true' : 'false'); });
                pay.modes.classList.toggle('is-invalid', el('payment_mode10').classList.contains('is-invalid'));
            }
            var say = d > 0 ? T('The new plan costs :amount more. Collect :amount from the learner.', { amount: money(d) })
                : d < 0 ? T('The new plan costs :amount less. Give :amount back to the learner.', { amount: money(d) })
                : T('The new plan costs the same as what was paid. Nothing to collect or refund.');
            if (op !== 'change') html += '<p class="lop-say ' + (d > 0 ? 'is-acc' : d < 0 ? 'is-ok' : '') + '">' + esc(say) + '</p>';
            pay.card.setAttribute('data-settle', d === 0 ? 'none' : (d > 0 ? 'collect' : 'refund'));
            // the questions follow the direction of the money
            var tl = el('refund_pay_timing_label10'), ts = el('refund_pay_timing10'), al = el('diffrence_amount_label10');
            var word = d < 0 ? 'refund' : 'collect';
            if (tl) tl.innerHTML = T(word === 'refund' ? 'When will you refund :amount?' : 'When will you collect :amount?', { amount: esc(money(d)) }) + ' <span class="required-star">*</span>';
            if (ts) { var on = ts.querySelector('option[value="now"]'), lt = ts.querySelector('option[value="later"]');
                if (on) on.textContent = T(d < 0 ? 'Refund now' : 'Collect now'); if (lt) lt.textContent = T(d < 0 ? 'Refund later' : 'Collect later (add to dues)'); }
            if (al) al.innerHTML = T(d < 0 ? 'Refunding now (₹)' : 'Collecting now (₹)') + ' <span class="required-star">*</span>';
            if (pay.when) {
                var refundW = d < 0, amt = money(d), cur = val('refund_pay_timing10');
                var txt = {
                    now: [T(refundW ? 'Refund now' : 'Collect now'), T(refundW ? 'Give :amount back today' : 'Take :amount today', { amount: amt })],
                    later: [T(refundW ? 'Refund later' : 'Collect later'), T(refundW ? 'Keep :amount as a pending refund' : 'Add :amount to dues, set a due date', { amount: amt })]
                };
                Array.prototype.forEach.call(pay.when.querySelectorAll('.lop-when-o'), function (b) {
                    var v = b.getAttribute('data-v'), on = cur === v;
                    b.querySelector('b').textContent = txt[v][0];
                    b.querySelector('small').textContent = txt[v][1];
                    b.classList.toggle('is-on', on);
                    b.setAttribute('aria-checked', on ? 'true' : 'false');
                });
                pay.when.classList.toggle('is-refund', refundW);
            }
        } else {
            var price = num('plan_price10'), locker = num('locker_amount10'), dtotal = Math.max(0, price + locker - discountValue(price + locker));
            var prev = num('previous_pending10');
            html = stat('Term total', dtotal) + (prev ? stat('Old dues', prev, 'is-warn') : '') + stat('Stays pending', pending, pending > 0 ? 'is-warn' : 'is-ok');
            if (RE || UP) {
                html = '';
                paintModes();
                if (pay.hint) {
                    var ht = mode === '3' ? T('Full :amount is due · pick the date', { amount: money(dtotal + prev) }) : pending > 0 ? T(':amount stays due · pick the date', { amount: money(pending) }) : '';
                    if (pay.hint.textContent !== ht) pay.hint.textContent = ht;
                    pay.hint.hidden = !ht;
                }
                if (pay.tick) {
                    // the price breakdown, as a ticket (the booking form's Breakdown)
                    var pName = optText('plan_id10'), sName = optText('plan_type_id10');
                    var lk = el('toggleFieldCheckbox10') ? val('toggleFieldCheckbox10') === 'yes' : locker > 0;
                    var dsc = discountValue(price + (lk ? locker : 0));
                    var row2 = function (k, sub, v, cls) { return '<div class="lop-tk-l ' + (cls || '') + '"><span>' + esc(k) + (sub ? '<small>' + esc(sub) + '</small>' : '') + '</span><b>' + v + '</b></div>'; };
                    var tk = '<div class="lop-tk-h">' + ic('receipt-text') + esc(T('Price breakdown')) + '</div><div class="lop-tk-b">' +
                        (function () { var tl = shiftLines(price); return tl ? tl.map(function (x) { return row2(x.name, x.time, money(x.price)); }).join('') : row2(pName || T('Plan fee'), sName, money(price)); })() +
                        (lk && locker ? row2(T('Locker'), val('locker_no10') ? T('No. :no', { no: val('locker_no10') }) : '', money(locker)) : '') +
                        (dsc ? row2(T('Discount'), val('discountType10') === 'percentage' ? num('discount_amount10') + '%' : T('Flat'), '− ' + money(dsc), 'is-ok') : '') +
                        (prev ? row2(T('Old dues'), T('Pending from earlier'), money(prev)) : '') +
                        '</div><div class="lop-tk-t"><span>' + esc(T('Total')) + '</span><span>' + money(Math.max(0, price + (lk ? locker : 0) - dsc) + prev) + '</span></div>';
                    if (pay.tick.innerHTML !== tk) pay.tick.innerHTML = tk;
                }
            }
        }
        if (pay.strip.innerHTML !== html) pay.strip.innerHTML = html;
        var needDue = mode === '3' || pending > 0 || timing === 'later';
        pay.card.setAttribute('data-need-due', needDue ? '1' : '0');
        pay.card.setAttribute('data-timing', timing || '');
    }

    /* ---------------- live bill + footer total ---------------- */
    var aside = el('lopAside');
    var bar = form.querySelector('.form-action-bar');
    var due = null;
    if (bar) { due = document.createElement('div'); due.className = 'lop-due'; due.innerHTML = '<span></span><strong></strong>'; bar.insertBefore(due, bar.firstChild); }
    if (aside && (op === 'change' || op === 'reactive' || op === 'upgrade')) { aside.remove(); aside = null; }
    if (aside) {
        aside.innerHTML = '<section class="lop-bill"><div class="lop-bill-h">' + ic('receipt-text') + '<h4>' + T(op === 'other' ? 'Payment summary' : 'Bill summary') + '</h4><span>' + T('Live') + '</span></div><ul class="lop-lines"></ul><div class="lop-due-box"><span class="lop-due-k"></span><strong class="lop-due-v"></strong><span class="lop-due-s"></span></div><div class="lop-after"></div></section>' +
            '';
        // one column: the summary sits at the end of the form, just above the save bar
        if (bar) bar.parentNode.insertBefore(aside, bar);
    }
    var lastDue = '';
    function line(label, amount, cls, sub) { return '<li class="' + (cls || '') + '"><span>' + esc(T(label)) + (sub ? '<small>' + esc(sub) + '</small>' : '') + '</span><b>' + (cls === 'is-minus' ? '− ' : cls === 'is-plus' ? '+ ' : '') + money(amount) + '</b></li>'; }

    function compute() {
        var r = { lines: '', k: '', v: 0, s: '', tone: '', after: [], steps: [], footK: '', footV: '' };
        var mode = val('payment_mode10') || (op === 'reactive' ? val('payment_mode') : '') || val('other_payment_mode'), modeName = PAY[mode] ? PAY[mode][1] : '';
        var dueDate = val('due_date10');
        if (op === 'other') {
            var tName = val('payment_type') === 'miscellaneous' && String(val('payment_for') || '').trim() ? String(val('payment_for')).trim() : optText('payment_type'), fees = num('fees');
            r.lines = '<li><span>' + T('Payment type') + '</span><b>' + esc(tName || T('Not chosen')) + '</b></li>' + line('Amount', fees, 'is-sub');
            r.k = 'Pay now'; r.v = fees; r.s = modeName ? T('Paid :mode', { mode: T(modeName.toLowerCase()) }) : T('Choose how it is paid'); r.tone = fees ? '' : 'is-zero';
            r.after.push(['circle-check', T('Adds to this learner’s transactions & your revenue'), 'is-ok']);
            r.steps = [['Pick what the payment is for', !!val('payment_type')], ['Enter the amount', fees > 0], ['Choose payment mode', !!mode]];
            r.footK = 'Pay now'; r.footV = money(fees);
            return r;
        }
        var price = num('plan_price10'), locker = num('locker_amount10');
        var hasLocker = !el('toggleFieldCheckbox10') || val('toggleFieldCheckbox10') === 'yes' || locker > 0;
        var disc = discountValue(price + (hasLocker ? locker : 0));
        var newTotal = Math.max(0, price + (hasLocker ? locker : 0) - disc);
        var pending = num('pending_amt10');
        var lines = line('Plan price', price, '', optText('plan_id10') ? optText('plan_id10') + ' · ' + optText('plan_type_id10') : (root.getAttribute('data-cur-plan') || ''));
        if (hasLocker && locker) lines += line('Locker', locker, 'is-plus');
        if (disc) lines += line('Discount', disc, 'is-minus');
        if (op === 'upgrade' || op === 'renew' || op === 'reactive') {
            var prevPending = num('previous_pending10'), paying = num('total_amount10');
            lines += line(op === 'renew' ? 'Next term total' : op === 'reactive' ? 'New term total' : 'New plan total', newTotal, 'is-sub');
            if (prevPending) lines += line('Old dues', prevPending, 'is-plus', T('Pending from earlier'));
            r.lines = lines;
            if (mode === '3') {
                r.k = 'Pay later'; r.v = pending || (paying + prevPending); r.tone = 'is-later'; r.s = dueDate ? T('Due on :date', { date: fmtDate(dueDate) }) : T('Pick a due date');
                r.footK = 'Pay later'; r.footV = money(r.v);
            } else {
                r.k = 'Pay now'; r.v = paying; r.tone = paying ? '' : 'is-zero'; r.s = modeName ? T('Paid :mode', { mode: T(modeName.toLowerCase()) }) : T('Choose how it is paid');
                r.footK = 'Pay now'; r.footV = money(paying);
                if (pending > 0) r.after.push(['clock-alert', T(':amount stays pending', { amount: money(pending) }) + (dueDate ? ' · ' + T('due :date', { date: fmtDate(dueDate) }) : ' — ' + T('add a due date')), 'is-warn']);
            }
            if (!(pending > 0) && mode && mode !== '3') r.after.push(['circle-check', T('Fully paid — nothing pending'), 'is-ok']);
            var needDue = mode === '3' || pending > 0;
            r.steps = [[op === 'renew' ? 'Plan & shift (locked)' : op === 'reactive' ? 'Choose plan, shift & seat' : 'Choose plan & shift', !!(val('plan_id10') && val('plan_type_id10'))], ['Check the amount', price > 0], ['Choose payment mode', !!mode], [needDue ? 'Set the due date' : 'Due date (not needed)', !needDue || !!dueDate]];
            return r;
        }
        // change / edit: compare with what was already paid
        var prevPaid = num('previous_amount10'), total = num('total_amount10') || newTotal;
        var diff = total - prevPaid, refund = diff < 0, timing = val('refund_pay_timing10');
        var nowAmt = num('diffrence_amount10');
        lines += line('New total', total, 'is-sub');
        lines += line('Already paid', prevPaid, 'is-minus');
        lines += '<li class="is-sub"><span>' + T(refund ? 'To refund' : 'Difference to pay') + '</span><b>' + (refund ? '− ' : '') + money(diff) + '</b></li>';
        r.lines = lines;
        if (Math.round(diff) === 0) {
            r.k = 'Nothing to settle'; r.v = 0; r.tone = 'is-zero'; r.s = T('New plan costs the same');
            r.footK = 'Nothing to settle'; r.footV = money(0);
        } else if (timing === 'later') {
            r.k = refund ? 'Refund later' : 'Pay later'; r.v = pending || Math.abs(diff); r.tone = 'is-later';
            r.s = dueDate ? T('Due on :date', { date: fmtDate(dueDate) }) : T('Pick a due date');
            r.footK = refund ? 'Refund later' : 'Pay later'; r.footV = money(r.v);
        } else {
            r.k = refund ? 'Refund now' : 'Pay now'; r.v = nowAmt; r.tone = refund ? 'is-refund' : (nowAmt ? '' : 'is-zero');
            r.s = timing === 'now' ? (modeName ? T(refund ? 'Given :mode' : 'Paid :mode', { mode: T(modeName.toLowerCase()) }) : T('Choose payment mode')) : T('Choose when to settle');
            r.footK = r.k; r.footV = money(nowAmt);
            if (pending > 0) r.after.push(['clock-alert', T(refund ? ':amount refund stays pending' : ':amount stays pending', { amount: money(pending) }) + (dueDate ? ' · ' + T('due :date', { date: fmtDate(dueDate) }) : ''), 'is-warn']);
        }
        var needDue2 = timing === 'later' || mode === '3' || pending > 0;
        r.steps = op === 'edit'
            ? [['Check start & end dates', !!val('start_date10')], ['Choose when to settle', !!timing || Math.round(diff) === 0], ['Choose payment mode', !!mode], [needDue2 ? 'Set the due date' : 'Due date (not needed)', !needDue2 || !!dueDate]]
            : [['Choose new plan & shift', !!(val('plan_id10') && val('plan_type_id10'))], ['Choose when to settle', !!timing || Math.round(diff) === 0], ['Choose payment mode', !!mode], [needDue2 ? 'Set the due date' : 'Due date (not needed)', !needDue2 || !!dueDate]];
        return r;
    }

    function paintBill() {
        var r = compute();
        if (aside) {
            aside.querySelector('.lop-lines').innerHTML = r.lines;
            var box = aside.querySelector('.lop-due-box');
            box.className = 'lop-due-box ' + (r.tone || '');
            aside.querySelector('.lop-due-k').textContent = T(r.k);
            var v = aside.querySelector('.lop-due-v'), txt = money(r.v);
            if (v.textContent !== txt) { v.textContent = txt; if (lastDue) { v.classList.remove('is-bump'); void v.offsetWidth; v.classList.add('is-bump'); } lastDue = txt; }
            aside.querySelector('.lop-due-s').textContent = r.s;
            aside.querySelector('.lop-after').innerHTML = r.after.map(function (a) { return '<div class="' + a[2] + '">' + ic(a[0]) + '<span>' + esc(a[1]) + '</span></div>'; }).join('');
            var stepsOl = aside.querySelector('.lop-steps ol');
            if (stepsOl) stepsOl.innerHTML = r.steps.map(function (s, i) { return '<li class="' + (s[1] ? 'is-done' : '') + '"><i><span>' + (i + 1) + '</span></i>' + esc(T(s[0])) + '</li>'; }).join('');
        }
        if (due) { due.querySelector('span').textContent = T(r.footK); due.querySelector('strong').textContent = r.footV; }
    }

    function paintAll() {
        Object.keys(CHIPS).forEach(buildChips);
        paintJourney(); paintCmp(); paintTm(); paintAddons(); paintSets(); paintPay(); paintSeats(); paintBill();
    }
    // the shift time row under the shift: "10:00 PM – 2:00 AM", or a nudge to pick one
    function tmLabel(v) { var x = /^(\d{1,2}):(\d{2})/.exec(v || ''); if (!x) return ''; var h = +x[1] % 24, m = +x[2]; return (h % 12 || 12) + ':' + (m < 10 ? '0' : '') + m + ' ' + (h < 12 ? 'AM' : 'PM'); }
    function paintTm() {
        var t = cmp && cmp.tm; if (!t) return;
        // a multi-shift term: every shift's time in the row (the main one first)
        var rest = extraTimes(), mt = mainTime(), sNm = optText('plan_type_id10');
        var th = timesHtml({ name: sNm, time: t.box.hidden ? mt : (val('osShiftStart') ? mt : T('Pick a time')) }, rest);
        var tls = t.row.querySelector('.lop-tls'), line = t.row.querySelector('.lop-dd-line'), cap = t.row.querySelector('.lop-dd-cap');
        if (tls.innerHTML !== th) tls.innerHTML = th;
        tls.hidden = !th; line.hidden = !!th; t.row.classList.toggle('is-multi', !!th);
        var capT = T(th ? 'Shift times' : 'Shift time'); if (cap.textContent !== capT) cap.textContent = capT;
        if (t.box.hidden) {
            if (!t.modal.hidden) { t.modal.hidden = true; document.documentElement.classList.remove('lop-tm-lock'); }
            // a fixed shift: its own time, read-only (the time is part of the shift)
            var ft = mainTime(), fb = t.row.querySelector('b');
            t.row.hidden = !ft && !th; t.row.disabled = true; t.row.classList.add('is-static'); t.row.classList.remove('is-empty', 'is-invalid');
            if (fb.textContent !== ft) fb.textContent = ft;
            return;
        }
        t.row.hidden = false; t.row.disabled = false; t.row.classList.remove('is-static');
        var s = tmLabel(val('osShiftStart')), e = tmLabel(val('osShiftEnd'));
        var alert = t.box.querySelector('[data-os-timing-alert]'), srv = t.box.querySelector('[data-os-timing-server]');
        var bad = (alert && !alert.hidden) || (srv && !srv.hidden);
        var txt = s ? s + ' – ' + (e || '…') : T('Pick a time');
        var b = t.row.querySelector('b'); if (b.textContent !== txt) b.textContent = txt;
        t.row.classList.toggle('is-empty', !s);
        t.row.classList.toggle('is-invalid', !!bad);
    }

    // values are filled by AJAX / other scripts without events, so repaint on input and on a light timer
    var raf = 0;
    function soon() { if (raf) return; raf = requestAnimationFrame(function () { raf = 0; paintAll(); }); }
    form.addEventListener('input', soon, true);
    form.addEventListener('change', function () { setTimeout(soon, 80); }, true);
    if ($) $(document).ajaxComplete(function () { setTimeout(soon, 30); });
    setInterval(function () { if (!document.hidden) paintAll(); }, 400);
    // upgrade: the amount field opens with the old bill's total; work out the next term's instead
    // (not after a failed submit: then the field holds what the owner typed)
    if (UP && root.getAttribute('data-has-errors') !== '1') {
        // the page's own plan handler (price, locker, chargeable days, total), as if the plan were picked again
        setTimeout(function () { var pe = el('plan_id10'); if (pe && pe.value && $) $(pe).trigger('change'); }, 0);
    }

    // submit: spinner instead of the icon, one tap only (only when no validator stopped it)
    form.addEventListener('submit', function (e) {
        setTimeout(function () {
            if (e.defaultPrevented) return;
            var b = form.querySelector('.form-action-bar [type="submit"]');
            if (b) { b.classList.add('is-busy'); b.setAttribute('disabled', 'disabled'); }
        }, 0);
    });
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        var b = form.querySelector('.form-action-bar [type="submit"]');
        if (b) { b.classList.remove('is-busy'); b.removeAttribute('disabled'); }
    });

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', paintAll); else paintAll();
})();
