@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
@php
    $published = $blogs->where('live_status', 'published')->count();
    $drafts = $blogs->where('live_status', 'draft')->count();
    $views = $blogs->sum('views_count');
@endphp

<x-admin.page-head title="Blog posts" subtitle="Write, schedule and track articles on the Libraro blog."
    :crumbs="['Dashboard' => route('home'), 'Blog posts' => route('blogs')]">
    <x-slot:actions>
        @can('has-permission', 'add-blogs')<x-admin.button icon="plus" :href="route('add-blog')">New post</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

<div class="ax-stack" style="gap:24px">
    <div class="ax-card ax-strip">
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="newspaper" /></span><div><p class="ax-caption">All posts</p><p class="ax-strip__val" data-ax-count="{{ $blogs->count() }}">{{ $blogs->count() }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-green"><x-admin.icon name="circle-check" /></span><div><p class="ax-caption">Published</p><p class="ax-strip__val" data-ax-count="{{ $published }}">{{ $published }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-amber"><x-admin.icon name="pencil" /></span><div><p class="ax-caption">Drafts</p><p class="ax-strip__val" data-ax-count="{{ $drafts }}">{{ $drafts }}</p></div></div>
        <div class="ax-strip__item"><span class="ax-tile ax-tile--sm ax-tone-teal"><x-admin.icon name="eye" /></span><div><p class="ax-caption">Total views</p><p class="ax-strip__val" data-ax-count="{{ (int) $views }}">{{ number_format($views) }}</p></div></div>
    </div>

    <x-admin.table-card id="tblBlogs" search="Search title or slug…" :total="$blogs->count()">
        <x-slot:filters>
            <select class="ax-select ax-input--sm" style="width:auto;border-radius:999px" data-ax-filter="#tblBlogs" data-col="status" aria-label="Status">
                <option value="">All status</option><option value="published">Published</option><option value="draft">Draft</option><option value="scheduled">Scheduled</option>
            </select>
        </x-slot:filters>
        <table class="ax-table" data-stack-sm id="tblBlogs" data-ax-table data-per-page="10" data-hide-sm="3 4">
            <thead>
                <tr>
                    <th data-sort="text">Post</th>
                    <th>Status</th>
                    <th data-sort="num" class="is-right">Views</th>
                    <th data-sort="date">Published</th>
                    <th class="is-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($blogs as $value)
                    @php $date = $value->published_at ?: ($value->live_status === 'scheduled' ? null : $value->created_at); @endphp
                    <tr data-status="{{ $value->live_status }}">
                        <td class="ax-col-main">
                            <div class="ax-cell">
                                <img class="ax-thumb" src="{{ $value->header_image_url }}" alt="" loading="lazy"
                                     onerror="this.onerror=null;this.src='https://placehold.co/120x80/18225f/ffffff?text=Blog';">
                                <div class="ax-min0">
                                    <p class="ax-name ax-clamp">{{ $value->page_title }}</p>
                                    <p class="ax-sub ax-mono ax-ellipsis">/blog/{{ $value->page_slug }}</p>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($value->live_status === 'published')
                                <x-admin.badge tone="green" dot>Published</x-admin.badge>
                            @elseif($value->live_status === 'draft')
                                <x-admin.badge tone="amber" dot>Draft</x-admin.badge>
                            @else
                                <x-admin.badge tone="blue" dot>Scheduled</x-admin.badge>
                            @endif
                            @if($value->is_featured)<x-admin.badge tone="brand" icon="star" style="margin-left:4px">Featured</x-admin.badge>@endif
                        </td>
                        <td class="is-right ax-num" data-v="{{ (int) $value->views_count }}">{{ number_format($value->views_count ?? 0) }}</td>
                        <td data-v="{{ optional($date)->toIso8601String() }}"><span class="ax-small" style="color:var(--ax-ink-2)">{{ $date ? $date->format($value->live_status === 'scheduled' ? 'd M Y, h:i A' : 'd M Y') : 'No date set' }}</span></td>
                        <td class="is-right">
                            <div class="ax-actions">
                                <x-admin.button variant="ghost" size="sm" icon="external-link" :href="route('blog-detail', ['slug' => $value->page_slug])" target="_blank" rel="noopener" title="Open public post" aria-label="Open {{ $value->page_title }} on the website" />
                                @can('has-permission', 'edit-blogs')<x-admin.button variant="ghost" size="sm" icon="pencil" :href="route('blog.edit', $value->id)" title="Edit post & SEO" aria-label="Edit {{ $value->page_title }}" />@endcan
                                @can('has-permission', 'delete-blogs')<form method="POST" action="{{ route('blog.destroy', $value->id) }}" style="margin:0"
                                      data-ax-confirm-title="Delete this post?" data-ax-confirm="“{{ $value->page_title }}” is removed from the website for good and its link stops working. To only hide it, move it to draft instead." data-ax-confirm-text="Yes, delete">
                                    @csrf @method('DELETE')
                                    <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete {{ $value->page_title }}" />
                                </form>@endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="ax-empty-row"><td colspan="5">
                        <x-admin.empty icon="newspaper" title="No blog posts yet" text="Write the first article to start bringing visitors from Google.">
                            @can('has-permission', 'add-blogs')<x-admin.button size="sm" icon="plus" :href="route('add-blog')">New post</x-admin.button>@endcan
                        </x-admin.empty>
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.table-card>
</div>
@endsection
