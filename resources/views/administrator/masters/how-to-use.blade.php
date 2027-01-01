@extends('layouts.admin')

@section('title', 'How to use')
@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $failed = old('_ax_form') === 'howto';
    $formUrl = $failed ? old('_ax_url', route('admin.masters.howto.store')) : route('admin.masters.howto.store');
    $isEdit = $failed && old('_method') === 'PUT';
    $bad = fn ($f) => $failed && $errors->has($f) ? 'is-invalid' : '';
    $noHindi = $topics->filter(fn ($t) => trim((string) $t->usage_hindi) === '')->count();
@endphp

<x-admin.page-head title="How to use" subtitle="Step-by-step help shown in the library panel and the library app, in English and Hindi."
    :crumbs="['Dashboard' => route('home'), 'Masters' => route('admin.masters'), 'How to use' => route('admin.masters.howto')]">
    <x-slot:actions>@can('has-permission', 'add-help-topics')<x-admin.button icon="plus" data-ax-drawer="#drwHow">Add topic</x-admin.button>@endcan</x-slot:actions>
</x-admin.page-head>

@include('administrator.masters._tabs', ['mtab' => 'howto'])

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip" style="--cols:3">
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="book-open" /></span>
            <div><p class="ax-caption">Topics</p><p class="ax-strip__val" data-ax-count="{{ $topics->count() }}">{{ $topics->count() }}</p></div>
        </div>
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="layers" /></span>
            <div><p class="ax-caption">Categories</p><p class="ax-strip__val">{{ $topics->pluck('category')->filter()->unique()->count() }}</p></div>
        </div>
        <div class="ax-strip__item">
            <span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="triangle-alert" /></span>
            <div><p class="ax-caption">Hindi missing</p><p class="ax-strip__val">{{ $noHindi }}</p></div>
        </div>
    </div>

    @if($topics->isEmpty())
        <div class="ax-card"><x-admin.empty icon="book-open" title="No help topics yet" text="Add the first topic to guide library owners.">@can('has-permission', 'add-help-topics')<x-admin.button size="sm" icon="plus" data-ax-drawer="#drwHow">Add topic</x-admin.button>@endcan</x-admin.empty></div>
    @else
    {{-- one list, two languages: the tab only switches which text is shown (data-lang) --}}
    <section class="ax-howto" id="howto" data-lang="en">
        <div class="ax-card ax-toolbar">
            <div class="ax-seg" role="tablist" aria-label="Language">
                <button type="button" class="ax-seg__btn is-active" role="tab" id="howTabEn" aria-selected="true" aria-controls="howList" data-how-lang="en">English</button>
                <button type="button" class="ax-seg__btn" role="tab" id="howTabHi" aria-selected="false" aria-controls="howList" data-how-lang="hi" tabindex="-1" lang="hi">हिंदी</button>
            </div>
            <label class="ax-input-wrap ax-toolbar__search" style="margin:0">
                <x-admin.icon name="search" size="sm" />
                <input type="search" class="ax-input ax-input--sm ax-input--pill" placeholder="Search topics or steps…" id="howSearch" aria-label="Search topics or steps">
            </label>
            <select class="ax-select ax-input--sm ax-pill-select" id="howCat" aria-label="Category">
                <option value="">All categories</option>
                @foreach($categories as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
            </select>
            <div class="ax-toolbar__end"><span class="ax-count" id="howCount"><b>{{ $topics->count() }}</b> topics</span></div>
        </div>
        <div id="howList" role="tabpanel" aria-labelledby="howTabEn" class="ax-howto__list">
            @foreach($topics->groupBy(fn ($t) => (string) $t->category) as $cat => $group)
                <section class="ax-card ax-howto__group" data-cat="{{ $cat }}">
                    <h2 class="ax-howto__cat">{{ $categories[$cat] ?? 'No category' }} <x-admin.badge tone="neutral">{{ $group->count() }}</x-admin.badge></h2>
                    @foreach($group as $t)
                        @php
                            $lines = fn ($v) => array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $v)), 'strlen'));
                            $en = $lines($t->usage_english); $hi = $lines($t->usage_hindi);
                        @endphp
                        <details class="ax-acc" name="howto">
                            <summary>
                                <span class="ax-acc__q">Que</span>
                                <span class="ax-acc__t"><span class="is-en">{{ $t->operation_name }}</span><span class="is-hi" lang="hi">{{ $t->hindi_question ?: $t->operation_name }}</span></span>
                                @if(! $hi)<x-admin.badge tone="amber" icon="triangle-alert">Hindi missing</x-admin.badge>@endif
                                <x-admin.icon name="chevron-down" class="ax-acc__chev" />
                            </summary>
                            <div class="ax-acc__body">
                                <ul class="ax-acc__steps is-en">@foreach($en as $l)<li>{{ $l }}</li>@endforeach</ul>
                                @if($hi)<ul class="ax-acc__steps is-hi" lang="hi">@foreach($hi as $l)<li>{{ $l }}</li>@endforeach</ul>
                                @else<p class="ax-small is-hi">The Hindi steps are not written yet. Use Edit to add them.</p>@endif
                                <div class="ax-acc__foot" data-nosearch>
                                    @can('has-permission', 'edit-help-topics')<x-admin.button variant="secondary" size="sm" icon="pencil" aria-label="Edit {{ $t->operation_name }}"
                                        data-ax-drawer="#drwHow" data-ax-title="Edit topic"
                                        data-ax-action="{{ route('admin.masters.howto.update', $t->id) }}" data-ax-method="PUT"
                                        :data-ax-fill="json_encode(['category' => $t->category, 'operation_name' => $t->operation_name, 'hindi_question' => $t->hindi_question, 'usage_english' => $t->usage_english, 'usage_hindi' => $t->usage_hindi])">Edit</x-admin.button>@endcan
                                    @can('has-permission', 'delete-help-topics')<form method="POST" action="{{ route('admin.masters.howto.destroy', $t->id) }}" data-ax-confirm="“{{ $t->operation_name }}” is removed from the library panel and the app." data-ax-confirm-title="Delete this topic?">
                                        @csrf @method('DELETE')
                                        <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" aria-label="Delete {{ $t->operation_name }}">Delete</x-admin.button>
                                    </form>@endcan
                                </div>
                            </div>
                        </details>
                    @endforeach
                </section>
            @endforeach
            <div class="ax-card" id="howNone" hidden><x-admin.empty icon="search" title="No matching topics" text="Try a different search or clear the category." /></div>
        </div>
    </section>
    @push('scripts')
    <script>
    (function () {
        var box = document.getElementById('howto'), tabs = [].slice.call(box.querySelectorAll('[data-how-lang]')), list = document.getElementById('howList');
        var q = document.getElementById('howSearch'), cat = document.getElementById('howCat'), count = document.getElementById('howCount'), none = document.getElementById('howNone');
        var items = [].slice.call(box.querySelectorAll('.ax-acc'));
        items.forEach(function (d) { // both languages are searchable, whichever tab is open
            d.__text = [].map.call(d.querySelectorAll('.ax-acc__t,.ax-acc__steps'), function (n) { return n.textContent; }).join(' ').toLowerCase().replace(/\s+/g, ' ');
        });
        function lang(l, focus) {
            box.setAttribute('data-lang', l);
            tabs.forEach(function (t) {
                var on = t.getAttribute('data-how-lang') === l;
                t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); t.tabIndex = on ? 0 : -1;
                if (on) { list.setAttribute('aria-labelledby', t.id); if (focus) t.focus(); }
            });
            try { localStorage.setItem('ax.howto.lang', l); } catch (e) {}
        }
        tabs.forEach(function (t) {
            t.addEventListener('click', function () { lang(t.getAttribute('data-how-lang')); });
            t.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { e.preventDefault(); lang(box.getAttribute('data-lang') === 'en' ? 'hi' : 'en', true); } });
        });
        try { if (localStorage.getItem('ax.howto.lang') === 'hi') lang('hi'); } catch (e) {}
        function apply() {
            var s = q.value.trim().toLowerCase(), n = 0;
            [].forEach.call(box.querySelectorAll('.ax-howto__group'), function (g) {
                var inCat = !cat.value || g.getAttribute('data-cat') === cat.value, m = 0;
                [].forEach.call(g.querySelectorAll('.ax-acc'), function (d) { var on = inCat && (!s || d.__text.indexOf(s) > -1); d.hidden = !on; if (on) m++; });
                g.hidden = !m; n += m;
            });
            count.innerHTML = '<b>' + n + '</b> of ' + items.length; none.hidden = n > 0;
        }
        q.addEventListener('input', apply); cat.addEventListener('change', apply); apply();
    })();
    </script>
    @endpush
    @endif
</div>

<aside class="ax-drawer" id="drwHow" style="width:640px" aria-labelledby="drwHowTitle" role="dialog" @if($failed) data-ax-reopen @endif>
    <form method="POST" action="{{ $formUrl }}" data-ax-create="{{ route('admin.masters.howto.store') }}" class="ax-stack" style="height:100%;gap:0" @if($failed) data-ax-keep @endif novalidate>
        @csrf
        <input type="hidden" name="_method" value="{{ $failed ? old('_method', 'POST') : 'POST' }}">
        <input type="hidden" name="_ax_form" value="howto">
        <input type="hidden" name="_ax_url" value="{{ $formUrl }}">
        <div class="ax-drawer__head">
            <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="book-open" /></span>
            <h2 id="drwHowTitle" data-ax-drawer-title data-create="Add topic">{{ $isEdit ? 'Edit topic' : 'Add topic' }}</h2>
            <button type="button" class="ax-iconbtn" data-ax-drawer-close aria-label="Close"><x-admin.icon name="x" /></button>
        </div>
        <div class="ax-drawer__body">
            <x-admin.field label="Category" name="category" required>
                <select id="category" name="category" class="ax-select {{ $bad('category') }}">
                    <option value="">Choose category</option>
                    @foreach($categories as $value => $label)<option value="{{ $value }}" @selected($failed && old('category') === $value)>{{ $label }}</option>@endforeach
                </select>
            </x-admin.field>
            <x-admin.field label="Topic name" name="operation_name" required help="English title, e.g. Book Seat.">
                <input type="text" id="operation_name" name="operation_name" maxlength="255" class="ax-input {{ $bad('operation_name') }}" value="{{ $failed ? old('operation_name') : '' }}" autocomplete="off">
            </x-admin.field>
            <x-admin.field label="Topic name in Hindi" name="hindi_question">
                <input type="text" id="hindi_question" name="hindi_question" maxlength="500" lang="hi" class="ax-input {{ $bad('hindi_question') }}" value="{{ $failed ? old('hindi_question') : '' }}" autocomplete="off" placeholder="सीट बुक करें">
            </x-admin.field>
            <x-admin.field label="Steps in English" name="usage_english" required help="One step per line.">
                <textarea id="usage_english" name="usage_english" rows="7" class="ax-textarea {{ $bad('usage_english') }}">{{ $failed ? old('usage_english') : '' }}</textarea>
            </x-admin.field>
            <x-admin.field label="Steps in Hindi" name="usage_hindi" required help="One step per line, in the same order.">
                <textarea id="usage_hindi" name="usage_hindi" rows="7" lang="hi" class="ax-textarea {{ $bad('usage_hindi') }}">{{ $failed ? old('usage_hindi') : '' }}</textarea>
            </x-admin.field>
        </div>
        <div class="ax-drawer__foot">
            <x-admin.button variant="secondary" data-ax-drawer-close>Cancel</x-admin.button>
            <x-admin.button type="submit" icon="check"><span data-ax-submit-label data-create="Add topic">{{ $isEdit ? 'Save changes' : 'Add topic' }}</span></x-admin.button>
        </div>
    </form>
</aside>
@endsection
