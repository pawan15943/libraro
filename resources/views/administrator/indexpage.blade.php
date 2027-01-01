@extends('layouts.admin')

@section('ax_hide_head', '1')
@section('ax_flash', '1')

@section('content')
<x-admin.page-head title="Website pages" subtitle="Static pages of the public website with their SEO settings."
    :crumbs="['Dashboard' => route('home'), 'Website pages' => route('page')]">
    <x-slot:actions>
        @can('has-permission', 'add-pages')<x-admin.button icon="plus" :href="route('add-page')">Create page</x-admin.button>@endcan
    </x-slot:actions>
</x-admin.page-head>

<x-admin.table-card id="tblPages" search="Search title, slug or route…" :total="$pages->count()">
    <table class="ax-table" data-stack-sm id="tblPages" data-ax-table data-per-page="15" data-hide-sm="2 4">
        <thead>
            <tr>
                <th data-sort="text">Page</th>
                <th data-sort="text">Route</th>
                <th>SEO</th>
                <th data-sort="date">Last updated</th>
                <th class="is-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pages as $page)
                @php $hasSeo = filled($page->meta_title) && filled($page->meta_description); @endphp
                <tr>
                    <td>
                        <div class="ax-cell">
                            <span class="ax-tile ax-tile--sm ax-tone-navy"><x-admin.icon name="file-text" /></span>
                            <div>
                                <p class="ax-name">{{ $page->page_title }}</p>
                                <p class="ax-sub ax-mono">/{{ ltrim($page->page_slug, '/') }}</p>
                            </div>
                        </div>
                    </td>
                    <td>@if($page->route)<span class="ax-mono">{{ $page->route }}</span>@else<span class="ax-muted">—</span>@endif</td>
                    <td>
                        @if($hasSeo)<x-admin.badge tone="green" dot>Complete</x-admin.badge>@else<x-admin.badge tone="amber" dot>Missing meta</x-admin.badge>@endif
                    </td>
                    <td data-v="{{ optional($page->updated_at ?? $page->created_at)->toIso8601String() }}">
                        <span class="ax-small" style="color:var(--ax-ink-2)">{{ optional($page->updated_at ?? $page->created_at)->format('d M Y') ?? '—' }}</span>
                    </td>
                    <td class="is-right">
                        <div class="ax-actions">
                            @can('has-permission', 'edit-pages')<x-admin.button variant="ghost" size="sm" icon="pencil" :href="route('page.edit', $page)" title="Edit page" aria-label="Edit {{ $page->page_title }}" />@endcan
                            @can('has-permission', 'delete-pages')<form method="POST" action="{{ route('page.destroy', $page->id) }}" style="margin:0"
                                  data-ax-confirm-title="Delete this page?" data-ax-confirm="“{{ $page->page_title }}” is deleted for good.{{ $page->route ? ' The website page itself stays open, but Google will see the default title and description instead of the ones saved here.' : '' }}" data-ax-confirm-text="Yes, delete">
                                @csrf @method('DELETE')
                                <x-admin.button type="submit" variant="ghost" size="sm" icon="trash-2" class="ax-btn--danger-ghost" title="Delete" aria-label="Delete {{ $page->page_title }}" />
                            </form>@endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr class="ax-empty-row"><td colspan="5">
                    <x-admin.empty icon="file-text" title="No pages yet" text="Create the first website page and its SEO settings.">
                        @can('has-permission', 'add-pages')<x-admin.button size="sm" icon="plus" :href="route('add-page')">Create page</x-admin.button>@endcan
                    </x-admin.empty>
                </td></tr>
            @endforelse
        </tbody>
    </table>
</x-admin.table-card>
@endsection
