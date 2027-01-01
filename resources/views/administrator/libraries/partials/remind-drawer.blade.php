{{-- Renewal reminder drawer. Any <button data-ax-remind="LIBRARY_ID"> on the page opens it; text and history come from the server. --}}
<aside class="ax-drawer" id="drwRemind" role="dialog" aria-labelledby="drwRemindT" data-url="{{ route('library.manage.reminder', '__ID__') }}">
    <div class="ax-drawer__head">
        <span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="bell-ring" /></span>
        <h2 id="drwRemindT">Renewal reminder</h2>
        <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
    </div>
    <div class="ax-drawer__body">
        <div class="ax-remind__lib"><p class="ax-lib" data-r="name">…</p><p class="ax-small" data-r="plan"></p></div>
        <x-admin.field label="Message" name="remind_message" help="You can change the text before sending. Words between *stars* are bold.">
            <textarea id="remind_message" class="ax-textarea" rows="12" maxlength="2000"></textarea>
        </x-admin.field>
        <div class="ax-remind__log" data-r="log" hidden><p class="ax-caption">Already sent</p><ul data-r="history"></ul></div>
    </div>
    <div class="ax-drawer__foot">
        <x-admin.button variant="secondary" icon="mail" data-ax-remind-send="email" disabled>E-mail</x-admin.button>
        {{-- WhatsApp would show the owner's number, so only those who may see it get the button --}}
        @if(\App\Support\LibraryContact::seesMobile())<x-admin.button icon="message-square" data-ax-remind-send="whatsapp" disabled>WhatsApp</x-admin.button>@endif
    </div>
</aside>
@push('scripts')
<script>
(function () {
    var box = document.getElementById('drwRemind'); if (!box) return;
    var $ = function (k) { return box.querySelector('[data-r="' + k + '"]'); }, text = document.getElementById('remind_message');
    var btns = [].slice.call(box.querySelectorAll('[data-ax-remind-send]')), id = null, info = null;
    var token = document.querySelector('meta[name="csrf-token"]').content;
    function url() { return box.dataset.url.replace('__ID__', id); }
    function ready() { btns.forEach(function (b) {
        var to = b.dataset.axRemindSend === 'email' ? info && info.email : info && info.mobile;
        b.classList.remove('is-loading'); b.disabled = !info || !info.due || !to;
        b.title = info && !to ? (b.dataset.axRemindSend === 'email' ? 'No valid e-mail saved' : 'No valid mobile number saved') : '';
    }); }
    function show() {
        $('name').textContent = info.name || 'Library #' + id;
        var d = info.days, left = d === null ? 'No paid plan' : d < 0 ? 'Ended ' + info.end + ' (' + -d + (d === -1 ? ' day ago)' : ' days ago)') : d === 0 ? 'Ends today' : 'Ends ' + info.end + ' (' + d + (d === 1 ? ' day left)' : ' days left)');
        $('plan').textContent = [info.plan, left, info.mobile && '+91\u00a0' + info.mobile, info.email].filter(Boolean).join(' · ');
        history();
        ready();
    }
    function history() {
        var ul = $('history'); ul.textContent = '';
        info.history.forEach(function (h) { var li = document.createElement('li'), b = document.createElement('b'); b.textContent = h.channel; li.appendChild(b); li.appendChild(document.createTextNode(' · ' + h.when + ' · ' + h.by)); ul.appendChild(li); });
        $('log').hidden = !info.history.length;
    }
    function load(keepText) {
        var asked = id;
        return fetch(url(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (d) {
            if (asked !== id) return; // another library was opened meanwhile
            info = d; if (!keepText) text.value = d.message; show();
        });
    }
    document.addEventListener('click', function (e) {
        var o = e.target.closest('[data-ax-remind]');
        if (o) {
            e.preventDefault();
            id = o.getAttribute('data-ax-remind'); info = null; text.value = ''; $('name').textContent = 'Loading…'; $('plan').textContent = ''; $('log').hidden = true; ready();
            axDrawer.open('#drwRemind');
            load().catch(function () { $('name').textContent = 'Could not load this library'; axToast('error', 'Could not load the reminder. Please try again.'); });
            return;
        }
        var b = e.target.closest('[data-ax-remind-send]');
        if (!b || b.disabled || !info) return;
        var ch = b.dataset.axRemindSend, msg = text.value.trim(), sentId = id;
        if (!msg) { axToast('error', 'Write a message first.'); text.focus(); return; }
        if (ch === 'whatsapp') window.open('https://wa.me/91' + info.mobile + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
        btns.forEach(function (x) { x.disabled = true; }); b.classList.add('is-loading');
        fetch(url(), { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: new URLSearchParams({ channel: ch, message: msg }) })
            .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { return { ok: r.ok, d: d }; }); })
            .then(function (r) {
                axToast(r.ok ? 'success' : 'error', r.d.message || 'Something went wrong. Please try again.');
                if (r.ok) [].forEach.call(document.querySelectorAll('[data-ax-reminded="' + sentId + '"]'), function (x) { x.textContent = 'Reminded today'; x.hidden = false; });
                return r.ok && sentId === id ? load(true) : null;
            })
            .catch(function () { axToast('error', 'No connection. Please try again.'); })
            .then(function () { if (sentId === id) ready(); });
    });
})();
</script>
@endpush
