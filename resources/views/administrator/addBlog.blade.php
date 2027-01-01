@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')
@section('ax_flash_no_errors', '1')

@section('content')
@php
    $post = $data ?? null;
    $failed = $errors->any(); // after a failed save an unticked box is missing from old(), so never fall back to the saved value
    $status = old('status', $post ? $post->live_status : 'published'); // a scheduled post whose date has passed is published
    $isLive = $post && $post->live_status === 'published';
    // old posts have no publish date: show the date the website shows, so a save does not turn it into today
    $publishAt = $post ? ($post->published_at ?? ($isLive ? $post->created_at : null)) : null;

    $pickedCats = $post ? (is_array($post->categories_id) ? $post->categories_id : json_decode((string) $post->categories_id, true)) : [];
    $pickedCats = array_map('intval', (array) ($failed ? old('categories_id', []) : $pickedCats));
    // the same name is saved more than once: list it once, but always keep the ones this post uses
    $cats = $categories->filter(fn ($c) => $c->display_name !== '')
        ->sortBy(fn ($c) => in_array($c->id, $pickedCats, true) ? 0 : 1)->values();
    $seen = [];
    $cats = $cats->filter(function ($c) use (&$seen, $pickedCats) {
        $key = mb_strtolower($c->display_name);
        $new = ! isset($seen[$key]);
        $seen[$key] = true;
        return $new || in_array($c->id, $pickedCats, true);
    });

    $tagsVal = $failed ? old('tags') : ($post ? implode(',', $post->tags_array) : '');
    $robots = old('meta_robots', $post->meta_robots ?? 'index, follow');
    $schema = old('schema_type', $post->schema_type ?? 'BlogPosting');
    $image = $post && $post->header_image ? upload_url($post->header_image) : '';
    $checks = ['keyword' => 'Focus keyword is set', 'title' => 'Keyword is in the title', 'slug' => 'Keyword is in the web address',
        'titleLen' => 'Title is 40–65 characters', 'descLen' => 'Description is 110–165 characters', 'alt' => 'Header image has alt text'];
@endphp

<link href="https://cdn.jsdelivr.net/npm/@yaireo/tagify@4/dist/tagify.css" rel="stylesheet">

<x-admin.page-head :title="$post ? 'Edit blog post' : 'New blog post'"
    :subtitle="$post ? 'Update the article, its SEO and publishing settings.' : 'Write the article, set its SEO and publish when ready.'"
    :crumbs="['Dashboard' => route('home'), 'Blog posts' => route('blogs'), ($post ? 'Edit' : 'New post') => url()->current()]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('blogs')">Back to posts</x-admin.button>
        @if($isLive)<x-admin.button variant="secondary" icon="external-link" :href="route('blog-detail', $post->page_slug)" target="_blank" rel="noopener">View post</x-admin.button>@endif
    </x-slot:actions>
</x-admin.page-head>

@if($failed)
    <x-admin.alert tone="danger" title="The post is not saved yet" style="margin-bottom:24px">
        {{ implode(' ', $errors->all()) }} If you had picked a new header image, please choose it again.
    </x-admin.alert>
@endif

<form action="{{ $post ? route('blog.store', $post->id) : route('blog.store') }}" method="POST" enctype="multipart/form-data" id="blogForm" class="ax-form" novalidate>
    @csrf
    <div class="ax-blog">
        <div class="ax-blog__main">
            <x-admin.card title="Article" subtitle="What readers see on the website." icon="pen-line">
                <div class="ax-form">
                    <x-admin.field label="Title" name="page_title" required>
                        <input type="text" id="page_title" name="page_title" maxlength="255" class="ax-input ax-blog__title @error('page_title') is-invalid @enderror" value="{{ old('page_title', $post->page_title ?? '') }}" placeholder="e.g. Library Attendance System: QR vs Register">
                    </x-admin.field>
                    <x-admin.field label="Web address" name="page_slug" required :help="$post ? 'Changing this breaks links already shared and on Google.' : 'Made from the title. You can change it.'">
                        <div class="ax-prefix"><span class="ax-prefix__p">/blog/</span><input type="text" id="page_slug" name="page_slug" maxlength="255" class="ax-input @error('page_slug') is-invalid @enderror" value="{{ old('page_slug', $post->page_slug ?? '') }}"></div>
                    </x-admin.field>
                    <x-admin.field label="Short summary" name="excerpt" help="Shown on blog cards, and on Google when the SEO description is empty.">
                        <textarea id="excerpt" name="excerpt" rows="3" maxlength="1000" class="ax-textarea @error('excerpt') is-invalid @enderror" placeholder="One or two lines about the article">{{ old('excerpt', $post->excerpt ?? '') }}</textarea>
                    </x-admin.field>
                    <x-admin.field label="Content" name="page_content" for="editor" required>
                        <div class="ax-editor @error('page_content') is-invalid @enderror" id="editorBox">
                            <textarea id="editor" name="page_content" class="ax-textarea" rows="16">{{ old('page_content', $post->page_content ?? '') }}</textarea>
                            <p class="ax-editor__foot" id="wordCount" aria-live="off"></p>
                        </div>
                    </x-admin.field>
                </div>
            </x-admin.card>

            <x-admin.card title="SEO" subtitle="How the post looks and ranks on Google." icon="search" icon-tone="teal">
                <x-slot:actions><span class="ax-badge ax-badge--neutral" id="seoScore"></span></x-slot:actions>
                <div class="ax-form">
                    <x-admin.field label="Focus keyword" name="focus_keyword" help="The words people type on Google to find this post.">
                        <input type="text" id="focus_keyword" name="focus_keyword" maxlength="255" class="ax-input @error('focus_keyword') is-invalid @enderror" value="{{ old('focus_keyword', $post->focus_keyword ?? '') }}" placeholder="e.g. library attendance system">
                    </x-admin.field>
                    <x-admin.field name="meta_title">
                        <div class="ax-blog__lbl"><label class="ax-label" for="meta_title">SEO title</label><span class="ax-help" id="titleCount"></span></div>
                        <input type="text" id="meta_title" name="meta_title" maxlength="255" class="ax-input @error('meta_title') is-invalid @enderror" value="{{ old('meta_title', $post->meta_title ?? '') }}" placeholder="Leave empty to use the post title">
                    </x-admin.field>
                    <x-admin.field name="meta_description">
                        <div class="ax-blog__lbl"><label class="ax-label" for="meta_description">SEO description</label><span class="ax-help" id="descCount"></span></div>
                        <textarea id="meta_description" name="meta_description" rows="3" maxlength="500" class="ax-textarea @error('meta_description') is-invalid @enderror" placeholder="Leave empty to use the short summary">{{ old('meta_description', $post->meta_description ?? '') }}</textarea>
                    </x-admin.field>

                    <div class="ax-serp">
                        <div class="ax-blog__lbl">
                            <span class="ax-label">Google preview</span>
                            <div class="ax-seg" role="group" aria-label="Preview size">
                                <button type="button" class="ax-seg__btn is-active" data-serp="desktop" aria-pressed="true">Desktop</button>
                                <button type="button" class="ax-seg__btn" data-serp="mobile" aria-pressed="false">Mobile</button>
                            </div>
                        </div>
                        <div class="ax-serp__box" id="serpBox">
                            <p class="ax-serp__url">{{ parse_url(url('/'), PHP_URL_HOST) }} › blog › <span id="serpSlug"></span></p>
                            <p class="ax-serp__title" id="serpTitle"></p>
                            <p class="ax-serp__desc" id="serpDesc"></p>
                        </div>
                    </div>

                    <ul class="ax-seocheck" aria-label="SEO checklist">
                        @foreach($checks as $key => $label)
                            <li data-check="{{ $key }}"><x-admin.icon name="check" size="sm" class="is-yes" /><x-admin.icon name="circle-dot" size="sm" class="is-no" />{{ $label }}</li>
                        @endforeach
                    </ul>

                    <details class="ax-more" @if($errors->hasAny(['canonical_url', 'meta_robots', 'schema_type', 'meta_keyword'])) open @endif>
                        <summary>Advanced SEO<x-admin.icon name="chevron-down" /></summary>
                        <div class="ax-fgrid">
                            <x-admin.field label="Canonical URL" name="canonical_url" help="Leave empty to use this post's own address.">
                                <input type="url" id="canonical_url" name="canonical_url" maxlength="255" class="ax-input @error('canonical_url') is-invalid @enderror" value="{{ old('canonical_url', $post->canonical_url ?? '') }}" placeholder="https://">
                            </x-admin.field>
                            <x-admin.field label="Meta keywords" name="meta_keyword" help="Separate with commas.">
                                <input type="text" id="meta_keyword" name="meta_keyword" maxlength="500" class="ax-input @error('meta_keyword') is-invalid @enderror" value="{{ old('meta_keyword', $post->meta_keyword ?? '') }}">
                            </x-admin.field>
                            <x-admin.field label="Show on Google" name="meta_robots">
                                <select name="meta_robots" id="meta_robots" class="ax-select">
                                    @foreach(['index, follow' => 'Yes (recommended)', 'noindex, follow' => 'No, but follow its links', 'index, nofollow' => 'Yes, but ignore its links', 'noindex, nofollow' => 'No, and ignore its links'] as $v => $l)
                                        <option value="{{ $v }}" @selected($robots === $v)>{{ $l }}</option>
                                    @endforeach
                                </select>
                            </x-admin.field>
                            <x-admin.field label="Schema type" name="schema_type">
                                <select name="schema_type" id="schema_type" class="ax-select">
                                    @foreach(['BlogPosting' => 'Blog post (recommended)', 'Article' => 'Article', 'NewsArticle' => 'News article'] as $v => $l)
                                        <option value="{{ $v }}" @selected($schema === $v)>{{ $l }}</option>
                                    @endforeach
                                </select>
                            </x-admin.field>
                        </div>
                    </details>
                </div>
            </x-admin.card>
        </div>

        <div class="ax-blog__side">
            <x-admin.card title="Publishing" icon="send">
                <div class="ax-form" style="gap:16px">
                    <x-admin.field label="Status" name="status">
                        <select name="status" id="status" class="ax-select @error('status') is-invalid @enderror">
                            @foreach(['published' => 'Published', 'draft' => 'Draft', 'scheduled' => 'Scheduled'] as $v => $l)
                                <option value="{{ $v }}" @selected($status === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                        <span class="ax-help" id="statusHelp"></span>
                    </x-admin.field>
                    <x-admin.field label="Publish date & time" name="published_at" help="Indian time.">
                        <input type="datetime-local" id="published_at" name="published_at" class="ax-input @error('published_at') is-invalid @enderror" value="{{ old('published_at', $publishAt ? $publishAt->format('Y-m-d\TH:i') : '') }}">
                    </x-admin.field>
                    <x-admin.field label="Author" name="author_name">
                        <input type="text" id="author_name" name="author_name" maxlength="255" class="ax-input @error('author_name') is-invalid @enderror" value="{{ old('author_name', $post->author_name ?? 'Libraro Team') }}">
                    </x-admin.field>
                    <label class="ax-switch"><input type="checkbox" id="is_featured" name="is_featured" value="1" @checked($failed ? old('is_featured') : ($post->is_featured ?? false))><span>Featured post</span></label>
                </div>
            </x-admin.card>

            <x-admin.card title="Header image" icon="image">
                <div class="ax-form" style="gap:16px">
                    <x-admin.field name="header_image" help="JPG, PNG or WebP, up to 3 MB. Best size 1200 × 630.">
                        <label class="ax-hero @error('header_image') is-invalid @enderror {{ $image ? 'has-image' : '' }}" id="heroBox" for="header_image">
                            <img id="heroImg" src="{{ $image }}" data-saved="{{ $image }}" alt="Header image" @if(! $image) hidden @endif>
                            <span class="ax-hero__empty"><x-admin.icon name="cloud-upload" size="lg" /><b>Choose an image{{ $post ? '' : ' *' }}</b><small>or drop it here</small></span>
                            <input type="file" id="header_image" name="header_image" accept="image/jpeg,image/png,image/webp">
                        </label>
                        <div class="ax-hero__act" id="heroAct" @if(! $image) hidden @endif>
                            <x-admin.button variant="secondary" size="sm" icon="refresh-cw" id="heroChange">Change</x-admin.button>
                            <x-admin.button variant="ghost" size="sm" icon="x" id="heroUndo" hidden>{{ $image ? 'Keep the old one' : 'Remove' }}</x-admin.button>
                        </div>
                    </x-admin.field>
                    <x-admin.field label="Alt text" name="image_alt" help="Say what is in the image.">
                        <input type="text" id="image_alt" name="image_alt" maxlength="255" class="ax-input @error('image_alt') is-invalid @enderror" value="{{ old('image_alt', $post->image_alt ?? '') }}">
                    </x-admin.field>
                </div>
            </x-admin.card>

            <x-admin.card title="Categories & tags" icon="list-checks">
                <div class="ax-form" style="gap:16px">
                    <x-admin.field label="Categories" name="categories_id">
                        <div class="ax-catlist" role="group" aria-label="Categories">
                            @forelse($cats as $category)
                                <label class="ax-check"><input type="checkbox" name="categories_id[]" value="{{ $category->id }}" @checked(in_array($category->id, $pickedCats, true))><span>{{ $category->display_name }}</span></label>
                            @empty
                                <span class="ax-help">No categories yet.</span>
                            @endforelse
                        </div>
                    </x-admin.field>
                    <x-admin.field label="Tags" name="tags" help="Type a tag and press Enter.">
                        <input id="tags" name="tags" class="ax-tags" value="{{ $tagsVal }}">
                    </x-admin.field>
                </div>
            </x-admin.card>
        </div>
    </div>

    <div class="ax-actionbar">
        <span class="ax-actionbar__note" id="saveNote">{{ $post ? 'Last saved ' . optional($post->updated_at)->format('d M Y, h:i A') : 'Not saved yet' }}</span>
        <x-admin.button variant="ghost" :href="route('blogs')">Cancel</x-admin.button>
        <x-admin.button variant="secondary" id="btnDraft">{{ $isLive ? 'Move to draft' : 'Save as draft' }}</x-admin.button>
        <x-admin.button type="submit" icon="check" id="btnSave">{{ $post ? 'Save changes' : 'Publish post' }}</x-admin.button>
    </div>
</form>

<script src="https://cdn.jsdelivr.net/npm/@yaireo/tagify@4/dist/tagify.min.js"></script>
<script src="https://cdn.ckeditor.com/ckeditor5/34.2.0/classic/ckeditor.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var $ = function (id) { return document.getElementById(id); };
    var form = $('blogForm'), isNew = @json(! $post), isLive = @json($isLive), editor = null, dirty = false;
    var status = $('status'), file = $('header_image'), img = $('heroImg');
    var val = function (id) { return $(id).value.trim(); };

    function touch() { if (!dirty) { dirty = true; $('saveNote').textContent = 'You have unsaved changes'; } }
    form.addEventListener('input', touch); form.addEventListener('change', touch);
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

    /* web address follows the title for a new post only: on edit it would change a live link */
    var slugAuto = isNew && !val('page_slug');
    $('page_slug').addEventListener('input', function () { slugAuto = false; });
    $('page_title').addEventListener('input', function () {
        if (slugAuto) $('page_slug').value = this.value.toLowerCase().replace(/[^a-z0-9\s-]/g, '').trim().replace(/[\s-]+/g, '-');
    });

    /* Google preview, counters, checklist */
    function count(el, n, min, max) { el.textContent = n + ' / ' + min + '–' + max; el.classList.toggle('is-good', n >= min && n <= max); }
    function seo() {
        var title = val('meta_title') || val('page_title'), desc = val('meta_description') || val('excerpt'), slug = val('page_slug'), kw = val('focus_keyword').toLowerCase();
        $('serpTitle').textContent = title || 'Your post title';
        $('serpDesc').textContent = desc || 'Your description will show here.';
        $('serpSlug').textContent = slug || 'web-address';
        count($('titleCount'), title.length, 40, 65); count($('descCount'), desc.length, 110, 165);
        var r = {
            keyword: !!kw, title: !!kw && title.toLowerCase().indexOf(kw) > -1, slug: !!kw && slug.toLowerCase().indexOf(kw.replace(/\s+/g, '-')) > -1,
            titleLen: title.length >= 40 && title.length <= 65, descLen: desc.length >= 110 && desc.length <= 165, alt: !!val('image_alt')
        }, ok = 0;
        Object.keys(r).forEach(function (k) { if (r[k]) ok++; form.querySelector('[data-check="' + k + '"]').classList.toggle('is-ok', r[k]); });
        $('seoScore').textContent = ok + ' of 6 done';
        $('seoScore').className = 'ax-badge ax-badge--' + (ok >= 5 ? 'green' : ok >= 3 ? 'amber' : 'neutral');
    }
    form.addEventListener('input', seo); seo();
    form.querySelectorAll('[data-serp]').forEach(function (b) {
        b.addEventListener('click', function () {
            form.querySelectorAll('[data-serp]').forEach(function (x) { x.classList.toggle('is-active', x === b); x.setAttribute('aria-pressed', x === b); });
            $('serpBox').classList.toggle('is-mobile', b.dataset.serp === 'mobile');
        });
    });

    /* status */
    var help = {
        published: 'Live on the website. With a future date it goes live on that date.',
        draft: 'Only the admin team can see it.',
        scheduled: 'Hidden for now. It goes live by itself on the date below.'
    };
    function showStatus() {
        $('statusHelp').textContent = help[status.value];
        if (isNew) $('btnSave').lastChild.textContent = ({ published: 'Publish post', scheduled: 'Schedule post' })[status.value] || 'Save post';
    }
    status.addEventListener('change', function () { showStatus(); mark($('published_at'), ''); }); showStatus();
    $('published_at').addEventListener('input', function () { mark(this, ''); });

    /* header image */
    function showImage(src, picked) {
        img.hidden = !src; if (src) img.src = src; else img.removeAttribute('src');
        $('heroBox').classList.toggle('has-image', !!src);
        $('heroAct').hidden = !src; $('heroUndo').hidden = !picked;
    }
    function lost() { if (img.dataset.saved) { img.dataset.saved = ''; if (!file.files.length) showImage('', false); } } // saved file is gone from the server
    img.addEventListener('error', lost); if (img.dataset.saved && img.complete && !img.naturalWidth) lost();
    function pick() {
        var f = file.files[0], msg = !f ? '' : !/^image\/(jpeg|png|webp)$/.test(f.type) ? 'Choose a JPG, PNG or WebP image.' : f.size > 3072 * 1024 ? 'The image is larger than 3 MB.' : '';
        if (msg) { file.value = ''; f = null; }
        mark(file, msg);
        showImage(f ? URL.createObjectURL(f) : img.dataset.saved, !!f);
    }
    file.addEventListener('change', pick);
    $('heroChange').addEventListener('click', function () { file.click(); });
    $('heroUndo').addEventListener('click', function () { file.value = ''; pick(); });
    ['dragover', 'dragleave', 'drop'].forEach(function (n) {
        $('heroBox').addEventListener(n, function (e) {
            e.preventDefault(); this.classList.toggle('is-over', n === 'dragover');
            if (n === 'drop' && e.dataTransfer.files.length) { file.files = e.dataTransfer.files; touch(); pick(); }
        });
    });

    /* tags */
    if (window.Tagify) new Tagify($('tags')).on('add remove', touch);

    /* editor */
    function words() {
        var t = document.createElement('div'); t.innerHTML = $('editor').value.replace(/></g, '> <');
        var n = (t.textContent.match(/\S+/g) || []).length;
        $('wordCount').textContent = n.toLocaleString('en-IN') + ' words · about ' + Math.max(1, Math.ceil(n / 200)) + ' min read';
    }
    $('editor').addEventListener('input', words); words();
    if (window.ClassicEditor) {
        ClassicEditor.create($('editor'), {
            placeholder: 'Write the article here…',
            toolbar: { items: ['heading', '|', 'bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', 'outdent', 'indent', '|', 'blockQuote', 'insertTable', 'mediaEmbed', '|', 'undo', 'redo'] },
            heading: { options: [
                { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                { model: 'heading1', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading1' },
                { model: 'heading2', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading2' },
                { model: 'heading3', view: 'h4', title: 'Heading 4', class: 'ck-heading_heading3' }
            ] }
        }).then(function (ed) {
            editor = ed;
            ed.model.document.on('change:data', function () { $('editor').value = ed.getData(); touch(); words(); mark($('editor'), ''); });
        }).catch(function (e) { console.error(e); });
    }

    /* save */
    function mark(el, msg) {
        var field = el.closest('.ax-field'), box = el === file ? $('heroBox') : el.id === 'editor' ? $('editorBox') : el, old = field.querySelector('.ax-help--error');
        box.classList.toggle('is-invalid', !!msg);
        if (old) old.remove();
        if (msg) { var s = document.createElement('span'); s.className = 'ax-help ax-help--error'; s.textContent = msg; field.appendChild(s); }
        return !msg;
    }
    ['page_title', 'page_slug'].forEach(function (id) { $(id).addEventListener('input', function () { mark(this, ''); if (id === 'page_title' && slugAuto) mark($('page_slug'), ''); }); });
    function valid() {
        if (editor) $('editor').value = editor.getData();
        var bad = [];
        [['page_title', 'Write a title.'], ['page_slug', 'Write the web address.'], ['editor', 'Write the article.']].forEach(function (f) { if (!mark($(f[0]), val(f[0]) ? '' : f[1])) bad.push($(f[0])); });
        if (isNew && !mark(file, file.files.length ? '' : 'Choose a header image.')) bad.push(file);
        if (status.value === 'scheduled' && !mark($('published_at'), val('published_at') ? '' : 'Choose the date and time the post should go live.')) bad.push($('published_at'));
        if (!bad.length) return true;
        bad[0].closest('.ax-field').scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (window.axToast) axToast('error', 'Fill the highlighted fields first.');
        return false;
    }
    form.addEventListener('submit', function (e) { if (!valid()) { e.preventDefault(); return; } dirty = false; });
    $('btnDraft').addEventListener('click', function () {
        var was = status.value; status.value = 'draft'; // a draft needs no date
        var ok = valid(); status.value = was;
        if (!ok) return;
        var go = function () { status.value = 'draft'; form.requestSubmit(); };
        if (!isLive) return go();
        Swal.fire({ title: 'Take this post off the website?', text: 'Your changes are saved and the post becomes a draft.', icon: 'warning', showCancelButton: true,
            confirmButtonText: 'Move to draft', cancelButtonText: 'Cancel', reverseButtons: true, focusCancel: true }).then(function (r) { if (r.isConfirmed) go(); });
    });
});
</script>
@endsection
