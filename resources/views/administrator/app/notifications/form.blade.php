@extends('layouts.admin')

@section('title', $batch ? 'Edit notification' : 'New notification')
@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    use App\Http\Controllers\Admin\AppNotificationController as N;
    $editing = (bool) $batch;
    $v = fn ($key, $default = '') => old($key, $payload[$key] ?? $default);
    $guard = old('guard', $batch->guard ?? 'library');
    $scope = old('scope', 'all');
    $chosen = array_map('intval', (array) old('library_ids', []));
    $type = $v('notification_type', 'important');
    $start = old('start_date', $batch->start_date ?? now()->toDateString());
    $end = old('end_date', $batch->end_date ?? now()->addDays(7)->toDateString());
    $status = (string) old('status', $batch->status ?? 1);
    $image = $v('image');
    $title = $editing ? 'Edit notification' : 'New notification';
@endphp

<x-admin.page-head :title="$title" :subtitle="$editing ? 'Changes reach everyone it was sent to. Who it was sent to cannot change.' : 'Shows in the apps and on the web between the start and end dates.'"
    :crumbs="['Dashboard' => route('home'), 'App Management' => route('admin.app.settings'), 'Notifications' => route('admin.notifications.index'), ($editing ? 'Edit' : 'New') => url()->current()]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('admin.notifications.index')">All notifications</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

@if($errors->any())
    <x-admin.alert tone="danger" title="Please fix the highlighted fields">{{ $errors->count() }} {{ $errors->count() === 1 ? 'field needs' : 'fields need' }} attention.</x-admin.alert>
@endif

<form method="POST" action="{{ $editing ? route('notifications.update') : route('notifications.send') }}" @unless($editing) data-ax-confirm="Send this notification?" data-ax-confirm-title="Send notification?" data-ax-confirm-text="Send now" @endunless enctype="multipart/form-data" class="ax-form" id="ntForm" novalidate style="margin-top:24px">
    @csrf
    @if($editing) @method('PUT') <input type="hidden" name="batch_id" value="{{ $batch->batch_id }}"> @endif
    <div class="ax-card">
        {{-- Audience --}}
        <x-admin.form-section title="Send to" :description="$editing ? 'Fixed once sent.' : 'Deleted accounts are skipped.'">
            @if($editing)
                @php [$aLabel, $aIcon, $aWhere] = N::AUDIENCES[$batch->guard] ?? [ucfirst($batch->guard), 'users', []]; @endphp
                <div class="ax-ntaud-fixed">
                    <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon :name="$aIcon" /></span>
                    <div style="min-width:0">
                        <p class="ax-ttl">{{ $aLabel }}@if($batch->guard !== 'web') · {{ $recipients['everyone'] ? 'everyone' : 'chosen libraries' }}@endif</p>
                        <p class="ax-small">@if($batch->guard === 'web')Every website visitor · admin bell for {{ number_format($recipients['total']) }} admins @else{{ number_format($recipients['total']) }} recipients · {{ number_format($batch->read_count) }} read @endif· sent {{ \Carbon\Carbon::parse($batch->created_at)->format('d M Y, h:i A') }}</p>
                        <p class="ax-where">@foreach($aWhere as $w)<span><x-admin.icon name="{{ str_starts_with($w, 'Library app') || str_starts_with($w, 'Learner app') ? 'smartphone' : 'globe' }}" size="sm" /> {{ $w }}</span>@endforeach</p>
                    </div>
                </div>
                @if(! $recipients['everyone'] && $recipients['libraries']->count())
                    <div class="ax-chips" style="margin-top:12px">
                        @foreach($recipients['libraries'] as $l)
                            <span class="ax-chip"><span class="ax-lib">{{ $l->name }}</span>@if($l->n) <b>{{ $l->n }}</b>@endif</span>
                        @endforeach
                        @if($recipients['libraries']->count() >= 60)<span class="ax-small">and more…</span>@endif
                    </div>
                @endif
            @else
                <div class="ax-ntaud" role="radiogroup" aria-label="Audience">
                    @foreach(N::AUDIENCES as $k => [$label, $icon, $where])
                        <label class="ax-ntopt">
                            <input type="radio" name="guard" value="{{ $k }}" {{ $guard === $k ? 'checked' : '' }} data-total="{{ $audienceTotals[$k] }}" data-where="{{ json_encode($where) }}">
                            <span class="ax-ntopt__box">
                                <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon :name="$icon" /></span>
                                <span><b>{{ $label }}</b><small>{{ $k === 'web' ? 'Every visitor of libraro.in' : number_format($audienceTotals[$k]) . ' active' }}</small></span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('guard')<span class="ax-help ax-help--error">{{ $message }}</span>@enderror

                <div id="ntScopeWrap" style="margin-top:16px">
                    <div class="ax-ntseg" role="radiogroup" aria-label="Which libraries">
                        <label><input type="radio" name="scope" value="all" {{ $scope === 'all' ? 'checked' : '' }}><span id="ntAllLabel">Everyone</span></label>
                        <label><input type="radio" name="scope" value="selected" {{ $scope === 'selected' ? 'checked' : '' }}><span id="ntSelLabel">Chosen libraries</span></label>
                    </div>

                    <div class="ax-ntpick @error('library_ids') is-invalid @enderror" id="ntPicker" @if($scope !== 'selected') hidden @endif>
                        <div class="ax-ntpick__bar">
                            <div class="ax-ntsearch">
                                <x-admin.icon name="search" size="sm" />
                                <input type="search" class="ax-input ax-input--sm" id="ntLibSearch" placeholder="Search library, email or mobile…" autocomplete="off">
                            </div>
                            <x-admin.button variant="ghost" size="sm" id="ntSelAll">Select shown</x-admin.button>
                            <x-admin.button variant="ghost" size="sm" id="ntClear">Clear</x-admin.button>
                        </div>
                        <div class="ax-ntpick__list" id="ntLibList">
                            @foreach($libraries as $l)
                                <label class="ax-ntlib" data-q="{{ strtolower($l->name . ' ' . $l->meta) }}">
                                    <input type="checkbox" name="library_ids[]" value="{{ $l->id }}" data-learners="{{ $l->learners }}" {{ in_array($l->id, $chosen, true) ? 'checked' : '' }}>
                                    <span class="ax-ntlib__main"><b class="ax-lib">{{ $l->name }}</b><small>{{ $l->meta ?: '—' }}</small></span>
                                    <span class="ax-ntlib__n" title="Learners">{{ $l->learners }} <x-admin.icon name="users" size="sm" /></span>
                                </label>
                            @endforeach
                        </div>
                        <p class="ax-ntpick__empty" id="ntNoMatch" hidden>No library matches.</p>
                    </div>
                    @error('library_ids')<span class="ax-help ax-help--error">{{ $message }}</span>@enderror
                </div>
                <p class="ax-ntcount" id="ntCount" aria-live="polite"></p>
                <p class="ax-where" id="ntWhere"></p>
            @endif
        </x-admin.form-section>

        {{-- Message --}}
        <x-admin.form-section title="Message" description="Keep the title short. The website banner and the library panel banner show the title and message in one line.">
            <div class="ax-stack" style="gap:16px">
                <div>
                    <span class="ax-label">Type <span class="ax-req">*</span></span>
                    <div class="ax-nttypes" role="radiogroup" aria-label="Type">
                        @foreach(N::TYPES as $k => [$label, $icon, $tone])
                            <label class="ax-nttype">
                                <input type="radio" name="notification_type" value="{{ $k }}" {{ $type === $k ? 'checked' : '' }} data-icon="{{ $icon }}" data-tone="{{ $tone }}">
                                <span><x-admin.icon :name="$icon" size="sm" /> {{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('notification_type')<span class="ax-help ax-help--error">{{ $message }}</span>@enderror
                </div>
                <x-admin.field label="Title" name="title" required>
                    <input type="text" id="title" name="title" maxlength="255" class="ax-input @error('title') is-invalid @enderror" value="{{ $v('title') }}" placeholder="e.g. New feature: QR attendance" data-count="#ntTitleCount">
                </x-admin.field>
                <x-admin.field label="Message" name="description" required>
                    <textarea id="description" name="description" rows="4" maxlength="2000" class="ax-textarea @error('description') is-invalid @enderror" data-count="#ntDescCount">{{ $v('description') }}</textarea>
                    <span class="ax-help" style="text-align:right"><span id="ntDescCount">0</span> / 2000</span>
                </x-admin.field>
                <x-admin.field label="Link" name="link" help="Opened when the notification is tapped. Optional.">
                    <input type="url" id="link" name="link" maxlength="500" class="ax-input @error('link') is-invalid @enderror" value="{{ $v('link') }}" placeholder="https://">
                </x-admin.field>
            </div>
        </x-admin.form-section>

        {{-- Image --}}
        <x-admin.form-section title="Image" description="Optional. Upload one or paste an image URL.">
            <div class="ax-stack" style="gap:12px">
                <div class="ax-ntimg" id="ntImgBox" @if(! $image) hidden @endif>
                    <img id="ntImg" src="{{ $image }}" alt="Notification image" onerror="this.closest('.ax-ntimg').classList.add('is-missing')">
                    <button type="button" class="ax-iconbtn ax-ntimg__x" id="ntImgRemove" aria-label="Remove image" title="Remove image"><x-admin.icon name="x" /></button>
                </div>
                <label class="ax-file @error('image_file') is-invalid @enderror">
                    <x-admin.icon name="upload" size="sm" /> <span id="ntFileLabel">Upload image (JPG, PNG or WEBP, up to 2 MB)</span>
                    <input type="file" id="image_file" name="image_file" accept="image/jpeg,image/png,image/webp" hidden>
                </label>
                @error('image_file')<span class="ax-help ax-help--error">{{ $message }}</span>@enderror
                @if($errors->any() && ! $errors->has('image_file'))<span class="ax-help">If you had chosen an image file, choose it again — files are not kept after an error.</span>@endif
                <x-admin.field label="or image URL" name="image">
                    <input type="url" id="image" name="image" maxlength="500" class="ax-input @error('image') is-invalid @enderror" value="{{ $image }}" placeholder="https://…/image.jpg">
                </x-admin.field>
            </div>
        </x-admin.form-section>

        {{-- Schedule --}}
        <x-admin.form-section title="When" description="It shows from the start date to the end date.">
            <div class="ax-fgrid">
                <x-admin.field label="Start date" name="start_date" required>
                    <input type="date" id="start_date" name="start_date" class="ax-input @error('start_date') is-invalid @enderror" value="{{ $start }}">
                </x-admin.field>
                <x-admin.field label="End date" name="end_date" required>
                    <input type="date" id="end_date" name="end_date" class="ax-input @error('end_date') is-invalid @enderror" value="{{ $end }}">
                </x-admin.field>
                <div class="ax-field is-full">
                    <input type="hidden" name="status" value="0">
                    <label class="ax-switch"><input type="checkbox" name="status" value="1" {{ $status === '1' ? 'checked' : '' }}><span>Active</span></label>
                    <span class="ax-help">Inactive keeps it saved and hides it from the library app, library panel banner and website banner. The learner app and the web bells still list it (their existing behaviour).@if($editing && $batch->state === 'ended') It has ended: making it active with a past end date runs it from today for 7 days.@endif</span>
                </div>
            </div>
        </x-admin.form-section>

        {{-- Preview --}}
        <x-admin.form-section title="Preview" description="Roughly how it looks in a notification list.">
            <div class="ax-ntprev">
                <span class="ax-tile ax-tile--sm" id="pvTile"><svg class="ax-i" aria-hidden="true"><use id="pvIcon" href=""/></svg></span>
                <div style="min-width:0;flex:1">
                    <p class="ax-ntprev__title" id="pvTitle">Title</p>
                    <p class="ax-ntprev__desc" id="pvDesc">Message</p>
                    <img id="pvImg" alt="" hidden>
                    <span class="ax-ntprev__meta" id="pvMeta"></span>
                </div>
            </div>
        </x-admin.form-section>
    </div>

    <div class="ax-actionbar">
        <span class="ax-actionbar__note" id="ntNote">{{ $editing ? 'Saving updates it for all ' . number_format($recipients['total']) . ' recipients.' : 'It is sent as soon as you click Send.' }}</span>
        <x-admin.button variant="secondary" :href="route('admin.notifications.index')">Cancel</x-admin.button>
        <x-admin.button type="submit" :icon="$editing ? 'check' : 'send'" id="ntSave">{{ $editing ? 'Save changes' : 'Send notification' }}</x-admin.button>
    </div>
</form>

<script>
(function () {
    var form = document.getElementById('ntForm'), editing = {{ $editing ? 'true' : 'false' }};
    var sprite = '{{ asset('public/img/admin-icons.svg') }}';
    var $ = function (s) { return document.querySelector(s); };
    var nf = function (n) { return Number(n).toLocaleString('en-IN'); };

    /* ---- audience ---- */
    var count = $('#ntCount');
    function audience() {
        if (editing) return 0;
        var g = form.querySelector('input[name=guard]:checked'), guard = g ? g.value : 'library';
        var scopeWrap = $('#ntScopeWrap'), sel = form.querySelector('input[name=scope][value=selected]');
        scopeWrap.hidden = guard === 'web';
        $('#ntAllLabel').textContent = guard === 'learner' ? 'All learners' : 'All libraries';
        $('#ntSelLabel').textContent = guard === 'learner' ? 'Learners of chosen libraries' : 'Chosen libraries';
        var selected = guard !== 'web' && sel.checked;
        $('#ntPicker').hidden = !selected;
        var n = +g.getAttribute('data-total'), libs = 0;
        if (selected) {
            n = 0;
            form.querySelectorAll('input[name="library_ids[]"]:checked').forEach(function (c) { libs++; n += guard === 'learner' ? +c.getAttribute('data-learners') : 1; });
        }
        var who = guard === 'learner' ? 'learner' : 'library owner';
        count.innerHTML = guard === 'web' ? 'Shows on the <b>libraro.in</b> banner for every visitor, and in the admin bell.'
            : selected && !libs ? 'Choose at least one library.'
            : 'Goes to <b>' + nf(n) + '</b> ' + who + (n === 1 ? '' : 's') + (selected ? ' in ' + libs + ' librar' + (libs === 1 ? 'y' : 'ies') : '') + '.';
        count.classList.toggle('is-warn', guard !== 'web' && ((selected && !libs) || n === 0));
        var where = JSON.parse(g.getAttribute('data-where') || '[]');
        $('#ntWhere').innerHTML = 'Shows in: ' + where.map(function (w) { return '<span>' + w.replace(/[<>&]/g, '') + '</span>'; }).join('');
        form.setAttribute('data-ax-confirm', guard === 'web'
            ? 'It appears on the public website banner for every visitor between its dates (you can edit or delete it later).'
            : 'It goes to ' + nf(n) + ' ' + who + (n === 1 ? '' : 's') + ' at once, in the app and on the web, and cannot be unsent (you can edit or delete it later).');
        return n;
    }
    if (!editing) {
        form.addEventListener('change', function (e) { if (/^(guard|scope|library_ids\[\])$/.test(e.target.name)) audience(); });
        var search = $('#ntLibSearch'), rows = [].slice.call(document.querySelectorAll('.ax-ntlib'));
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase(), shown = 0;
            rows.forEach(function (r) { var ok = !q || r.getAttribute('data-q').indexOf(q) > -1; r.hidden = !ok; if (ok) shown++; });
            $('#ntNoMatch').hidden = shown > 0;
        });
        $('#ntSelAll').addEventListener('click', function () { rows.forEach(function (r) { if (!r.hidden) r.querySelector('input').checked = true; }); audience(); });
        $('#ntClear').addEventListener('click', function () { rows.forEach(function (r) { r.querySelector('input').checked = false; }); audience(); });
        audience();
    }

    /* ---- image: upload or URL ---- */
    var file = $('#image_file'), url = $('#image'), box = $('#ntImgBox'), img = $('#ntImg'), label = $('#ntFileLabel'), labelText = label.textContent;
    function showImg(src) { box.classList.remove('is-missing'); if (src) { img.src = src; box.hidden = false; } else { img.removeAttribute('src'); box.hidden = true; } preview(); }
    file.addEventListener('change', function () {
        var f = file.files[0]; if (!f) return;
        if (f.size > 2 * 1024 * 1024) { window.axToast && axToast('error', 'The image must be 2 MB or smaller.'); file.value = ''; return; }
        if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { window.axToast && axToast('error', 'Choose a JPG, PNG or WEBP image.'); file.value = ''; return; }
        label.textContent = f.name; url.value = ''; showImg(URL.createObjectURL(f));
    });
    url.addEventListener('input', function () { if (url.value) { file.value = ''; label.textContent = labelText; } showImg(url.value.trim()); });
    $('#ntImgRemove').addEventListener('click', function () { file.value = ''; url.value = ''; label.textContent = labelText; showImg(''); });

    /* ---- live preview ---- */
    function preview() {
        var t = form.querySelector('input[name=notification_type]:checked');
        $('#pvTitle').textContent = $('#title').value.trim() || 'Title';
        $('#pvDesc').textContent = $('#description').value.trim() || 'Message';
        $('#ntDescCount').textContent = $('#description').value.length;
        if (t) { $('#pvTile').className = 'ax-tile ax-tile--sm ax-tone-' + t.getAttribute('data-tone'); $('#pvIcon').setAttribute('href', sprite + '#i-' + t.getAttribute('data-icon')); }
        var pv = $('#pvImg'), src = box.hidden ? '' : img.getAttribute('src');
        if (src) { pv.src = src; pv.hidden = false; } else { pv.hidden = true; }
        var s = $('#start_date').value, e = $('#end_date').value;
        $('#pvMeta').textContent = (t ? t.parentNode.textContent.trim() : '') + (s ? ' · shows ' + s.split('-').reverse().join('/') + (e ? ' – ' + e.split('-').reverse().join('/') : '') : '');
    }
    form.addEventListener('input', preview); form.addEventListener('change', preview); preview();

    // empty audience: stop before the confirm dialog (that one listens on document, this runs first on window)
    window.addEventListener('submit', function (e) {
        if (e.target !== form || editing || audience() > 0) return;
        e.preventDefault(); e.stopPropagation();
        count.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, true);
    form.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        var b = $('#ntSave'); b.classList.add('is-loading'); b.setAttribute('aria-busy', 'true');
    });
})();
</script>
@endsection
