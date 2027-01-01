@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
@php $editing = isset($page); @endphp

<x-admin.page-head :title="$editing ? 'Edit page' : 'Create page'"
    :subtitle="$editing ? 'Update the content and SEO of “' . $page->page_title . '”.' : 'Add a new page to the public website.'"
    :crumbs="['Dashboard' => route('home'), 'Website pages' => route('page'), ($editing ? 'Edit' : 'Create') => url()->current()]">
    <x-slot:actions>
        <x-admin.button variant="secondary" icon="chevron-left" :href="route('page')">Back to pages</x-admin.button>
    </x-slot:actions>
</x-admin.page-head>

<form action="{{ $editing ? route('page.store', $page->id) : route('page.store') }}" method="POST" enctype="multipart/form-data" class="ax-form" id="pageForm">
    @csrf

    <div class="ax-card">
        <x-admin.form-section title="Page content" description="Title, address and the body text visitors read.">
            <div class="ax-fgrid">
                <x-admin.field label="Page title" name="page_title" required class="is-full">
                    <input type="text" id="page_title" name="page_title" class="ax-input @error('page_title') is-invalid @enderror"
                           value="{{ old('page_title', $page->page_title ?? '') }}" onkeyup="generateSlug()" placeholder="e.g. About Libraro">
                </x-admin.field>
                <x-admin.field label="Page slug" name="page_slug" required :help="$editing ? 'Changing the slug changes the page URL — old links will stop working.' : 'Filled from the title; you can edit it.'">
                    <input id="page_slug" name="page_slug" class="ax-input @error('page_slug') is-invalid @enderror" value="{{ old('page_slug', $page->page_slug ?? '') }}" placeholder="about-libraro">
                </x-admin.field>
                <x-admin.field label="Page route" name="route" help="Laravel route name, if this page has one.">
                    <input id="route" name="route" class="ax-input @error('route') is-invalid @enderror" value="{{ old('route', $page->route ?? '') }}" placeholder="e.g. about">
                </x-admin.field>
                <x-admin.field label="Page content" name="page_content" required class="is-full">
                    <textarea id="page_content" name="page_content" class="ax-textarea @error('page_content') is-invalid @enderror" rows="10">{{ old('page_content', $page->page_content ?? '') }}</textarea>
                </x-admin.field>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="SEO" description="How this page appears on Google and when shared.">
            <div class="ax-fgrid">
                <x-admin.field label="Meta title" name="meta_title" class="is-full" help="Best between 40 and 65 characters.">
                    <input type="text" id="meta_title" name="meta_title" class="ax-input @error('meta_title') is-invalid @enderror" value="{{ old('meta_title', $page->meta_title ?? '') }}">
                </x-admin.field>
                <x-admin.field label="Meta description" name="meta_description" class="is-full" help="Best between 110 and 165 characters.">
                    <textarea id="meta_description" name="meta_description" rows="3" class="ax-textarea @error('meta_description') is-invalid @enderror">{{ old('meta_description', $page->meta_description ?? '') }}</textarea>
                </x-admin.field>
                <x-admin.field label="Meta keywords" name="meta_keyword" class="is-full">
                    <textarea id="meta_keyword" name="meta_keyword" rows="2" class="ax-textarea @error('meta_keyword') is-invalid @enderror" placeholder="Comma separated">{{ old('meta_keyword', $page->meta_keyword ?? '') }}</textarea>
                </x-admin.field>
                <x-admin.field label="Meta OG" name="meta_og">
                    <textarea id="meta_og" name="meta_og" rows="4" class="ax-textarea @error('meta_og') is-invalid @enderror">{{ old('meta_og', $page->meta_og ?? '') }}</textarea>
                </x-admin.field>
                <x-admin.field label="Schema" name="page_schema" for="page_schema" help="JSON-LD structured data.">
                    <textarea id="page_schema" name="page_schema" rows="4" class="ax-textarea ax-mono @error('page_schema') is-invalid @enderror">{{ old('page_schema', $page->page_schema ?? '') }}</textarea>
                </x-admin.field>
            </div>
        </x-admin.form-section>
    </div>

    <div class="ax-actionbar">
        <span class="ax-actionbar__note">Fields marked <span style="color:var(--ax-red)">*</span> are required.</span>
        <x-admin.button variant="secondary" :href="route('page')">Cancel</x-admin.button>
        <x-admin.button type="submit" icon="check">{{ $editing ? 'Save changes' : 'Create page' }}</x-admin.button>
    </div>
</form>

@push('styles')
<style>
    #pageForm .ck-editor__editable{min-height:240px}
    #pageForm .ck.ck-editor__main > .ck-editor__editable{border-radius:0 0 12px 12px}
    #pageForm .ck.ck-toolbar{border-radius:12px 12px 0 0;background:var(--ax-surface-2)}
</style>
@endpush

<script src="https://cdn.ckeditor.com/ckeditor5/34.2.0/classic/ckeditor.js"></script>
<script>
    ClassicEditor.create(document.querySelector('#page_content'))
        .catch(error => { console.error(error); });

    // Slug follows the title only while creating a page: on edit it would silently change a live URL.
    var axSlugAuto = {{ $editing ? 'false' : 'true' }};
    document.getElementById('page_slug').addEventListener('input', function () { axSlugAuto = false; });
    function generateSlug() {
        if (!axSlugAuto) return;
        var title = document.getElementById('page_title').value;
        var slug = title
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
        document.getElementById('page_slug').value = slug;
    }
</script>
@endsection
